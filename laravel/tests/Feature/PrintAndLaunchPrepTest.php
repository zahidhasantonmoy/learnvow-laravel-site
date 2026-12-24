<?php

use App\Filament\PrintPartner\Resources\AssignedPrintOrderResource;
use App\Jobs\GenerateWatermarkedPrintPdfJob;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\Category;
use App\Models\PdfDownload;
use App\Models\PrintEdition;
use App\Models\PrintOrder;
use App\Models\ReadingCircle;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\AdminOperationsService;
use App\Services\BillingService;
use App\Services\PrintService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

function makePhase10User(string $role = 'reader', array $overrides = []): User
{
    $user = User::factory()->create(array_merge([
        'status' => 'active',
        'plan' => 'free',
    ], $overrides));
    $user->syncRoles([$role]);

    return $user;
}

it('1a. computes transparent integer-poisha bd_pod pricing, supports COD and manual TrxID, and hides intl_pod in UI', function (): void {
    $buyer = makePhase10User('reader', ['name' => 'Print Buyer', 'email' => 'buyer@learnvow.test']);
    $authorUser = makePhase10User('reader');
    $authorUser->assignRole('author');
    $author = Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved', 'revenue_share_pct' => 80]);

    $book = Book::factory()->create([
        'author_id' => $author->id,
        'title' => 'Dhaka Print Edition',
        'status' => 'published',
        'is_free' => false,
        'price_bdt' => 15000,
        'page_count' => 200,
        'bd_pod' => true,
        'intl_pod' => true, // Exists in schema, MUST remain hidden in UI
        'print_pdf' => true,
    ]);

    PrintEdition::query()->create([
        'book_id' => $book->id,
        'edition_type' => 'bd_pod',
        'trim_size' => '5.5 x 8.5 in',
        'paper_type' => '80gsm Cream Offset',
        'binding' => 'paperback',
        'page_count' => 200,
        'price_poisha' => 35000,
        'is_active' => true,
    ]);

    $print = app(PrintService::class);

    // Transparent breakdown exact integer math: print_cost + shipping + author_share + platform_share === total
    $dhaka = $print->calculateBdPodBreakdown($book, 2, 'Dhaka');
    expect($dhaka['shipping_poisha'])->toBe(PrintService::SHIPPING_DHAKA_POISHA);
    expect($dhaka['print_cost_poisha'] + $dhaka['shipping_poisha'] + $dhaka['author_share_poisha'] + $dhaka['platform_share_poisha'])
        ->toBe($dhaka['total_poisha']);

    $sylhet = $print->calculateBdPodBreakdown($book, 1, 'Sylhet');
    expect($sylhet['shipping_poisha'])->toBe(PrintService::SHIPPING_OUTSIDE_POISHA);

    // UI hides intl_pod on both Print Checkout and Author Studio form
    $this->actingAs($buyer, 'web')
        ->get("/books/{$book->slug}/print")
        ->assertOk()
        ->assertSee('5.5 x 8.5 in')
        ->assertSee('80gsm Cream Offset')
        ->assertDontSee('intl_pod');

    $this->actingAs($authorUser, 'web')
        ->get('/author/books/create')
        ->assertOk()
        ->assertDontSee('name="intl_pod"', false);

    // Place COD bd_pod order via API
    $codRes = $this->actingAs($buyer, 'sanctum')
        ->postJson("/api/v1/books/{$book->slug}/print-order", [
            'quantity' => 1,
            'shipping_name' => 'Print Buyer',
            'shipping_phone' => '01711223344',
            'shipping_address' => 'House 10, Dhanmondi',
            'shipping_city' => 'Dhaka',
            'payment_method' => 'cod',
        ])
        ->assertCreated()
        ->assertJsonPath('data.type', 'bd_pod')
        ->assertJsonPath('data.payment_method', 'cod');

    expect($codRes->json('breakdown.print_cost_poisha') + $codRes->json('breakdown.shipping_poisha') + $codRes->json('breakdown.author_share_poisha') + $codRes->json('breakdown.platform_share_poisha'))
        ->toBe($codRes->json('breakdown.total_poisha'));

    // Place Manual TrxID bd_pod order via API
    $this->actingAs($buyer, 'sanctum')
        ->postJson("/api/v1/books/{$book->slug}/print-order", [
            'quantity' => 1,
            'shipping_name' => 'Print Buyer',
            'shipping_phone' => '01711223344',
            'shipping_address' => 'Road 5, Uttara',
            'shipping_city' => 'Dhaka',
            'payment_method' => 'manual',
            'provider' => 'bkash',
            'trx_id' => 'TRX-POD-9901',
        ])
        ->assertCreated()
        ->assertJsonPath('data.payment_method', 'manual');

    // Own print orders API returns only buyer's orders
    $this->actingAs($buyer, 'sanctum')
        ->getJson('/api/v1/print-orders')
        ->assertOk()
        ->assertJsonCount(2, 'data');
});

it('1b. queues GenerateWatermarkedPrintPdfJob when a print_pdf order is paid', function (): void {
    Queue::fake();

    $buyer = makePhase10User('reader');
    WalletTransaction::record($buyer, 'credit_topup', 100000, 'TOPUP-PDF-Q', 'Wallet balance');

    $book = Book::factory()->create([
        'status' => 'published',
        'is_free' => false,
        'price_bdt' => 15000,
        'print_pdf' => true,
    ]);

    $this->actingAs($buyer, 'sanctum')
        ->postJson("/api/v1/books/{$book->slug}/print-pdf", [
            'payment_method' => 'wallet',
        ])
        ->assertCreated();

    Queue::assertPushed(GenerateWatermarkedPrintPdfJob::class);
});

it('1c. generates a watermarked print-ready PDF on private R2 disk, hides path, and enforces download limits', function (): void {
    Storage::fake('r2');

    $buyer = makePhase10User('reader', ['name' => 'Licensed Reader']);
    $other = makePhase10User('reader', ['name' => 'Other User']);
    $admin = makePhase10User('admin');

    $book = Book::factory()->create([
        'title' => 'Watermarked Print Book',
        'title_en' => 'Watermarked Print Book',
        'status' => 'published',
        'is_free' => false,
        'price_bdt' => 15000,
        'print_pdf' => true,
    ]);
    BookChapter::factory()->create([
        'book_id' => $book->id,
        'chapter_number' => 1,
        'title' => 'Chapter 1',
        'content_html' => '<p>Licensed print content for personal use.</p>',
    ]);

    // Manual TrxID checkout -> PDF NOT created until Admin verifies payment
    $pdfOrderRes = $this->actingAs($buyer, 'sanctum')
        ->postJson("/api/v1/books/{$book->slug}/print-pdf", [
            'payment_method' => 'manual',
            'provider' => 'nagad',
            'trx_id' => 'TRX-PRINTPDF-55',
        ])
        ->assertCreated();

    expect(PdfDownload::query()->count())->toBe(0);

    $payment = \App\Models\Payment::query()->where('trx_id', 'TRX-PRINTPDF-55')->firstOrFail();
    app(BillingService::class)->approvePayment($payment, $admin, 'Verified print_pdf payment');

    $download = PdfDownload::query()->where('user_id', $buyer->id)->firstOrFail();
    expect($download->watermarked_path)->not->toBeNull();
    Storage::disk('r2')->assertExists($download->watermarked_path);

    // Serialized model NEVER exposes raw watermarked_path
    expect($download->toArray())->not->toHaveKey('watermarked_path');

    // Rendered watermarked PDF template stamps buyer name, order number, page numbering & personal-use license
    $renderedTemplate = view('print.watermarked-pdf', [
        'book' => $book,
        'buyerName' => $buyer->name,
        'orderNumber' => $download->order->order_number,
        'authorName' => 'Author',
        'watermarkToken' => $download->watermark_token,
        'issuedAt' => now()->toDateTimeString(),
        'chapters' => [['title' => 'Chapter 1', 'clean_text' => '<p>Hello</p>']],
    ])->render();

    expect($renderedTemplate)
        ->toContain('Personal use only')
        ->toContain('Licensed Reader')
        ->toContain($download->order->order_number)
        ->toContain('{PAGENO}');

    // Other user blocked from downloading
    $this->actingAs($other, 'sanctum')
        ->get("/api/v1/print-pdfs/{$download->id}/download")
        ->assertForbidden();

    // Buyer downloads up to max_downloads (3) cleanly, then 4th attempt is rejected
    for ($i = 1; $i <= 3; $i++) {
        $dlRes = $this->actingAs($buyer, 'sanctum')
            ->get("/api/v1/print-pdfs/{$download->id}/download");
        $dlRes->assertOk();
        expect((string) $dlRes->headers->get('content-type'))->toContain('application/pdf');
        expect(substr($dlRes->getContent(), 0, 5))->toBe('%PDF-');
    }

    $this->actingAs($buyer, 'sanctum')
        ->get("/api/v1/print-pdfs/{$download->id}/download")
        ->assertForbidden();

    expect(AuditLog::query()->where('action', 'print_pdf.generated')->exists())->toBeTrue();
    expect(AuditLog::query()->where('action', 'print_pdf.downloaded')->count())->toBe(3);
});

it('2. scopes Print Partner panel to assigned bd_pod orders and dispatches email/in-app notifications at every status change', function (): void {
    $admin = makePhase10User('admin');
    $partner = makePhase10User('print-partner', ['name' => 'Press Partner', 'email' => 'press@learnvow.test']);
    $buyer = makePhase10User('reader', ['name' => 'Print Reader', 'email' => 'reader-print@learnvow.test']);

    $book = Book::factory()->create(['status' => 'published', 'bd_pod' => true, 'print_pdf' => true, 'price_bdt' => 15000]);
    $podOrder = app(PrintService::class)->createBdPodOrder($buyer, $book, [
        'quantity' => 1,
        'shipping_name' => 'Print Reader',
        'shipping_phone' => '01755556666',
        'shipping_address' => 'Banani, Dhaka',
        'shipping_city' => 'Dhaka',
        'payment_method' => 'cod',
    ]);

    // Assign to partner -> notifies partner AND buyer
    $ops = app(AdminOperationsService::class);
    $assigned = $ops->assignPrintPartner($podOrder, $admin, $partner->id);

    expect($partner->notifications()->where('data->event', 'print_order_assigned')->exists())->toBeTrue();

    // Partner steps through printing -> shipped -> delivered -> buyer gets notification at EVERY status change
    $ops->updatePrintOrderStatus($assigned, $partner, 'printing', null, null, 'On offset press');
    $ops->updatePrintOrderStatus($assigned->fresh(), $partner, 'shipped', 'PATHAO-7788', 'Pathao', 'Dispatched');
    $ops->updatePrintOrderStatus($assigned->fresh(), $partner, 'delivered', 'PATHAO-7788', 'Pathao', 'Delivered');

    // 1 placed + 1 assigned/received + 3 status updates = 5 buyer notifications
    expect($buyer->notifications()->where('data->event', 'print_order_status')->count())->toBe(5);

    // Scoped partner query returns only bd_pod orders assigned to this partner
    $this->actingAs($partner, 'web');
    $scopedTypes = AssignedPrintOrderResource::getEloquentQuery()->pluck('type')->all();
    expect($scopedTypes)->toBe(['bd_pod']);
});

it('3. serves PWA offline library with downloaded-chapter manager, data-saver toggle, WiFi-only toggle, and updated service worker', function (): void {
    $reader = makePhase10User('reader');

    $this->actingAs($reader, 'web')
        ->get('/offline-library')
        ->assertOk()
        ->assertSee('noindex')
        ->assertSee('toggle-data-saver')
        ->assertSee('toggle-wifi-only')
        ->assertSee('btn-clear-all-offline')
        ->assertSee('offline-books-list');

    $sw = file_get_contents(public_path('sw.js'));
    expect($sw)
        ->toContain('/offline-library')
        ->toContain('learnvow-offline-chapters-v1');
});

it('4. passes full SEO/GEO audit: robots.txt, llms.txt, expanded sitemap, FAQPage JSON-LD, and noindex routes', function (): void {
    $reader = makePhase10User('reader');
    $book = Book::factory()->create([
        'status' => 'published',
        'is_free' => true,
        'series_name' => 'Classic Anthology',
        'series_slug' => 'classic-anthology',
        'series_order' => 1,
    ]);
    $circle = ReadingCircle::query()->create([
        'owner_id' => $reader->id,
        'book_id' => $book->id,
        'name' => 'SEO Book Club',
        'slug' => 'seo-book-club',
        'is_public' => true,
        'status' => 'active',
    ]);

    // robots.txt policy verification
    $robots = file_get_contents(public_path('robots.txt'));
    foreach (['OAI-SearchBot', 'PerplexityBot', 'ClaudeBot', 'Google-Extended'] as $allowedBot) {
        expect($robots)->toContain("User-agent: {$allowedBot}");
    }
    foreach (['GPTBot', 'CCBot', 'Bytespider'] as $blockedBot) {
        expect($robots)->toContain("User-agent: {$blockedBot}\nDisallow: /");
    }
    foreach (['/reader/', '/audiobook/', '/checkout/', '/wallet/', '/account/', '/admin/', '/print-partner/', '/api/'] as $privatePath) {
        expect($robots)->toContain("Disallow: {$privatePath}");
    }

    // llms.txt bonus file
    $llms = $this->get('/llms.txt');
    $llms->assertOk();
    expect((string) $llms->headers->get('content-type'))->toContain('text/plain');
    expect($llms->getContent())
        ->toContain('LearnVow')
        ->toContain('OAI-SearchBot')
        ->toContain('/sitemap.xml');

    // Dynamic XML sitemap includes books, legal pages, help FAQ, series, and public clubs with hreflang
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('/en/books/'.$book->slug, false)
        ->assertSee('/bn/books/'.$book->slug, false)
        ->assertSee('/en/help', false)
        ->assertSee('/en/legal/refund', false)
        ->assertSee('/en/series/classic-anthology', false)
        ->assertSee('/en/clubs/'.$circle->slug, false)
        ->assertSee('hreflang="x-default"', false);

    // Help / FAQ page with real FAQPage JSON-LD
    $this->get('/en/help')
        ->assertOk()
        ->assertSee('"@type":"FAQPage"', false)
        ->assertSee('"@type":"BreadcrumbList"', false)
        ->assertSee('rel="canonical"', false);

    // noindex audit on private & filtered search routes
    $this->get('/en/books?filter=free')->assertOk()->assertSee('noindex', false);
    $this->get('/en/search?q=bangla')->assertOk()->assertSee('noindex', false);
    $this->actingAs($reader, 'web')->get('/wallet')->assertOk()->assertSee('noindex', false);
    $this->actingAs($reader, 'web')->get('/account/devices')->assertOk()->assertSee('noindex', false);
    $this->actingAs($reader, 'web')->get('/print-orders')->assertOk()->assertSee('noindex', false);
});

it('5. serves all 4 bilingual legal pages linked from footer and enforces Author Publishing Contract acknowledgement on publish', function (): void {
    // Footer links present on home page
    $this->get('/en')
        ->assertOk()
        ->assertSee('/en/legal/privacy')
        ->assertSee('/en/legal/terms')
        ->assertSee('/en/legal/refund')
        ->assertSee('/en/legal/copyright')
        ->assertSee('/en/help');

    foreach (['privacy', 'terms', 'refund', 'copyright'] as $slug) {
        $this->get("/en/legal/{$slug}")
            ->assertOk()
            ->assertSee('rel="canonical"', false)
            ->assertSee('"@type":"BreadcrumbList"', false);

        $this->get("/bn/legal/{$slug}")->assertOk();
    }

    // Author Publishing Contract acknowledgement required when submitting for review on web
    $authorUser = makePhase10User('reader');
    $authorUser->assignRole('author');
    Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved']);
    $category = Category::factory()->create(['is_active' => true]);

    // Missing accept_author_contract on submit_for_review=1 -> validation error
    $this->actingAs($authorUser, 'web')
        ->post('/author/books', [
            'title' => 'চুক্তি ছাড়া বই',
            'category_id' => $category->id,
            'book_type' => 'ebook',
            'price_bdt_decimal' => '150.00',
            'submit_for_review' => '1',
            'accept_author_contract' => '0',
        ])
        ->assertSessionHasErrors('accept_author_contract');

    // Checked accept_author_contract=1 -> succeeds & stamps contract timestamp + version
    $this->actingAs($authorUser, 'web')
        ->post('/author/books', [
            'title' => 'চুক্তিসহ বই',
            'category_id' => $category->id,
            'book_type' => 'ebook',
            'price_bdt_decimal' => '150.00',
            'submit_for_review' => '1',
            'accept_author_contract' => '1',
        ])
        ->assertRedirect();

    $created = Book::query()->where('title', 'চুক্তিসহ বই')->firstOrFail();
    expect($created->status)->toBe('in_review');
    expect($created->author_contract_accepted_at)->not->toBeNull();
    expect($created->author_contract_version)->toBe('v1.0-2026');
});

it('6. passes performance budget: public cache headers, primary HTML well under 1 MB, and bounded query count (zero N+1)', function (): void {
    $category = Category::factory()->create(['is_active' => true]);
    $author = Author::factory()->create(['status' => 'approved']);
    $books = Book::factory()->count(12)->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'published',
    ]);

    // Guest catalog pages stay browser-cacheable for Core Web Vitals, but NOT shared-cacheable
    // while they carry a session cookie + CSRF token — a CDN would otherwise replay one
    // visitor's session to the next. See PublicCacheHeaders.
    DB::flushQueryLog();
    DB::enableQueryLog();
    $homeRes = $this->get('/en');
    $homeQueries = count(DB::getQueryLog());
    DB::disableQueryLog();

    $homeRes->assertOk();
    expect((string) $homeRes->headers->get('cache-control'))->toContain('max-age=60');
    expect(strlen($homeRes->getContent()))->toBeLessThan(250 * 1024);
    expect($homeQueries)->toBeLessThanOrEqual(20);

    // Book detail page: public cache header, < 250KB HTML, bounded query count
    DB::flushQueryLog();
    DB::enableQueryLog();
    $detailRes = $this->get('/en/books/'.$books->first()->slug);
    $detailQueries = count(DB::getQueryLog());
    DB::disableQueryLog();

    $detailRes->assertOk();
    expect((string) $detailRes->headers->get('cache-control'))->toContain('max-age=60');
    expect(strlen($detailRes->getContent()))->toBeLessThan(250 * 1024);
    expect($detailQueries)->toBeLessThanOrEqual(18);
});

it('7. bulk-imports the launch catalogue CSV + R2 EPUB references idempotently with dry-run support', function (): void {
    Storage::fake('r2');
    Storage::disk('r2')->put('books/classics/gitanjali.epub', 'fake-epub-bytes');
    Storage::disk('r2')->put('books/classics/srikanta-1.epub', 'fake-epub-bytes');
    Storage::disk('r2')->put('books/originals/dhaka-startup-handbook.epub', 'fake-epub-bytes');

    $csvPath = database_path('data/launch-catalogue-template.csv');

    // Dry-run validates without inserting
    $this->artisan('catalog:import-launch', [
        'csv' => $csvPath,
        '--disk' => 'r2',
        '--verify-files' => true,
        '--dry-run' => true,
    ])->assertSuccessful();

    expect(Book::query()->where('slug', 'gitanjali-classic')->exists())->toBeFalse();

    // Real import creates all 3 books, files, chapters, and print editions
    $this->artisan('catalog:import-launch', [
        'csv' => $csvPath,
        '--disk' => 'r2',
        '--verify-files' => true,
    ])->assertSuccessful();

    $classic = Book::query()->where('slug', 'gitanjali-classic')->firstOrFail();
    $original = Book::query()->where('slug', 'dhaka-startup-handbook')->firstOrFail();

    expect($classic->is_public_domain)->toBeTrue();
    expect($classic->is_free)->toBeTrue();
    expect($original->price_bdt)->toBe(18000);
    expect($original->bd_pod)->toBeTrue();
    expect($original->print_pdf)->toBeTrue();
    expect($original->author_contract_version)->toBe('LV-COMM-2026-001');
    expect($original->files()->where('type', 'epub')->exists())->toBeTrue();
    expect($original->printEditions()->count())->toBe(2);

    // Re-running is 100% idempotent (no duplicate slugs)
    $this->artisan('catalog:import-launch', [
        'csv' => $csvPath,
        '--disk' => 'r2',
        '--verify-files' => true,
    ])->assertSuccessful();

    expect(Book::query()->where('slug', 'dhaka-startup-handbook')->count())->toBe(1);
});
