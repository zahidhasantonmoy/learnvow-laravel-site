<?php

use App\Console\Commands\CatalogHealthCommand;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookFile;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use App\Support\ReaderAssets;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportAutoInjectedAssets\SupportAutoInjectedAssets;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

function auditReader(array $overrides = []): User
{
    $user = User::factory()->create(array_merge([
        'status' => 'active',
        'email_verified_at' => now(),
    ], $overrides));
    $user->assignRole('reader');

    return $user;
}

function auditBook(array $overrides = []): Book
{
    $owner = User::factory()->create();
    $author = Author::create([
        'user_id' => $owner->id,
        'pen_name' => 'অডিট লেখক',
        'pen_name_en' => 'Audit Author',
        'slug' => 'audit-author-' . uniqid(),
        'status' => 'approved',
        'type' => 'author',
    ]);
    $category = Category::create([
        'name' => 'কথাসাহিত্য',
        'name_en' => 'Fiction',
        'slug' => 'fiction-' . uniqid(),
    ]);

    return Book::create(array_merge([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'title' => 'অডিট বই',
        'title_en' => 'Audit Book',
        'slug' => 'audit-book-' . uniqid(),
        'language' => 'bn',
        'price_bdt' => 15000,
        'is_free' => false,
        'is_public_domain' => false,
        'is_subscription_included' => true,
        'sample_percent' => 10,
        'page_count' => 120,
        'status' => 'published',
        'published_at' => now(),
    ], $overrides));
}

// ---------------------------------------------------------------- BUG-01
it('BUG-01: splits the reader bundle so a book preloads only the engine its own format needs', function (): void {
    // The built entry must not statically pull in either engine, or the split is undone.
    $readerJs = file_get_contents(resource_path('js/reader.js'));
    expect($readerJs)->not->toContain("import ePub from 'epubjs'")
        ->and($readerJs)->not->toContain("import * as pdfjsLib from 'pdfjs-dist'")
        ->and($readerJs)->toContain("import('epubjs')")
        ->and($readerJs)->toContain("import('pdfjs-dist')");

    $reflowable = ReaderAssets::enginePreloads(false);
    $fixedLayout = ReaderAssets::enginePreloads(true);

    // With a real manifest the two sets must be disjoint; without one (no build yet) both
    // are empty and the page simply renders no hints, which is still correct.
    if ($reflowable !== [] || $fixedLayout !== []) {
        expect(implode(' ', $reflowable))->not->toContain('/pdf-')
            ->and(implode(' ', $fixedLayout))->not->toContain('jszip')
            ->and(array_intersect($reflowable, $fixedLayout))->toBe([]);
    }
});

it('BUG-01: serves a reflowable reader page without any pdf.js preload hint', function (): void {
    $book = auditBook(['is_free' => true, 'is_public_domain' => true, 'price_bdt' => 0]);
    Storage::fake('r2');
    Storage::disk('r2')->put("books/private/{$book->slug}/book.epub", 'PK-FAKE-EPUB');
    BookFile::create([
        'book_id' => $book->id,
        'type' => 'epub',
        'disk' => 'r2',
        'storage_path' => "books/private/{$book->slug}/book.epub",
        'size_bytes' => 12,
    ]);

    $response = $this->actingAs(auditReader())->get("/reader/{$book->slug}");

    $response->assertOk()->assertDontSee('pdf.worker', false);
});

// ---------------------------------------------------------------- BUG-02
it('BUG-02: fails catalogue health when every published book is free, and passes once one is sellable', function (): void {
    auditBook(['is_free' => true, 'is_public_domain' => true, 'price_bdt' => 0]);

    $command = app(CatalogHealthCommand::class);
    $allFree = $command->report();

    expect($allFree['counts']['published'])->toBe(1)
        ->and($allFree['counts']['sellable'])->toBe(0)
        ->and($allFree['failures'])->not->toBe([]);
    expect($allFree['failures'][0])->toContain('No sellable books');

    $this->artisan('learnvow:catalog-health')->assertExitCode(1);

    auditBook(); // priced, not free

    $withSellable = app(CatalogHealthCommand::class)->report();
    expect($withSellable['counts']['sellable'])->toBe(1)
        ->and($withSellable['failures'])->toBe([]);

    $this->artisan('learnvow:catalog-health')->assertExitCode(0);
});

it('BUG-02: warns when a published book is priced yet flagged free, or has no readable file', function (): void {
    auditBook(); // sellable, keeps failures empty
    auditBook(['is_free' => true, 'price_bdt' => 19900]);

    $report = app(CatalogHealthCommand::class)->report();

    expect($report['counts']['priced_but_free'])->toBe(1)
        ->and($report['counts']['missing_file'])->toBe(2)
        ->and($report['failures'])->toBe([]);
    expect(implode(' ', $report['warnings']))
        ->toContain('flagged is_free')
        ->toContain('no book_files row');
});

// ---------------------------------------------------------------- BUG-03
it('BUG-03: answers GET /reports with the signed-in reader\'s own reports instead of 405', function (): void {
    $reader = auditReader();
    $other = auditReader();
    $book = auditBook();

    Report::create([
        'reporter_id' => $reader->id,
        'reportable_type' => Book::class,
        'reportable_id' => $book->id,
        'reason' => 'copyright',
        'details' => 'This book reproduces my copyrighted translation without permission.',
        'status' => 'in_review',
        'resolution_notes' => 'Escalated to the rights team.',
    ]);

    Report::create([
        'reporter_id' => $other->id,
        'reportable_type' => Book::class,
        'reportable_id' => $book->id,
        'reason' => 'abuse',
        'details' => 'Private detail belonging to a different reporter entirely.',
        'status' => 'open',
    ]);

    $response = $this->actingAs($reader)->get('/reports');

    $response->assertOk()
        ->assertSee('My Reports', false)
        ->assertSee('In Review', false)
        ->assertSee('Escalated to the rights team.', false)
        // One reader must never see another reader's report.
        ->assertDontSee('Private detail belonging to a different reporter entirely.', false);
});

it('BUG-03: shows an empty state on GET /reports and keeps the route behind auth', function (): void {
    $this->get('/reports')->assertRedirect();

    $this->actingAs(auditReader())->get('/reports')
        ->assertOk()
        ->assertSee('You have not filed any reports', false);
});

it('BUG-03: renders the reports list in Bengali with no raw translation keys', function (): void {
    // /reports is not locale-prefixed (like the rest of the account area), so Bengali comes
    // from the reader's own saved locale preference — never from IP.
    $reader = auditReader(['locale' => 'bn']);
    $book = auditBook();
    Report::create([
        'reporter_id' => $reader->id,
        'reportable_type' => Book::class,
        'reportable_id' => $book->id,
        'reason' => 'typo',
        'details' => 'তৃতীয় অধ্যায়ের ফরম্যাটিং ভেঙে গেছে, পড়া যাচ্ছে না।',
        'status' => 'action_taken',
    ]);

    $response = $this->actingAs($reader)->get('/reports');

    $response->assertOk()
        ->assertSee(__('engagement.report.index_title', [], 'bn'), false)
        ->assertSee(__('engagement.report.statuses.action_taken', [], 'bn'), false)
        ->assertSee(__('engagement.report.reasons.typo', [], 'bn'), false)
        ->assertDontSee('engagement.report.', false);
});

// ---------------------------------------------------------------- BUG-04
it('BUG-04: offers both a verify link and a one-tap resend in the unverified-email banner', function (): void {
    $unverified = auditReader(['email_verified_at' => null]);

    $response = $this->actingAs($unverified)->get('/en');

    $response->assertOk()
        ->assertSee(__('auth.email_banner.message'), false)
        ->assertSee(route('verification.notice'), false)
        ->assertSee(route('verification.send'), false)
        ->assertSee(__('auth.email_banner.resend_action'), false);
});

it('BUG-04: resends a fresh verification code straight from the banner', function (): void {
    $unverified = auditReader(['email_verified_at' => null]);

    $this->actingAs($unverified)
        ->from('/en')
        ->post(route('verification.send'))
        ->assertRedirect('/en')
        ->assertSessionHas('status');
});

it('BUG-04: hides the banner once the email is verified', function (): void {
    $this->actingAs(auditReader())->get('/en')
        ->assertOk()
        ->assertDontSee(__('auth.email_banner.resend_action'), false);
});

// ---------------------------------------------------------------- BUG-05
it('BUG-05: gives footer, breadcrumb, language and pagination targets a 44px+ tap floor', function (): void {
    $css = file_get_contents(resource_path('css/design-tokens.css'));
    expect($css)->toContain('.lv-taplist a')->toContain('min-height: var(--lv-tap-min)');

    $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));
    // Three footer link columns plus the language switcher.
    expect(substr_count($layout, 'lv-taplist'))->toBe(4);

    $book = auditBook();
    $this->get("/en/books/{$book->slug}")->assertOk()->assertSee('lv-taplist', false);
    $this->get('/en/books')->assertOk()->assertSee('lv-taplist', false);
});

it('BUG-05: raises browse filter and category chips to the 48dp floor', function (): void {
    $browse = file_get_contents(resource_path('views/catalog/browse.blade.php'));

    expect($browse)->not->toContain('min-h-10 px-4 inline-flex')
        ->and($browse)->not->toContain('min-h-10 px-3.5 inline-flex')
        ->and(substr_count($browse, 'min-h-12 px-4 inline-flex'))->toBe(2)
        ->and(substr_count($browse, 'min-h-12 px-3.5 inline-flex'))->toBe(3);
});

// ---------------------------------------------------------------- BUG-06
it('BUG-06: keeps Livewire off public pages and ships Alpine instead', function (): void {
    $book = auditBook();

    foreach (['/en', '/bn', '/en/books', "/en/books/{$book->slug}"] as $path) {
        // Livewire auto-injects its assets into any HTML response once a component has
        // rendered, and it clears that flag on its own per-request 'flush-state' event. Pest
        // shares one PHP process across the suite, so a Filament test earlier in the run can
        // leave the flag set. Reset it here to assert what a real public request serves.
        SupportAutoInjectedAssets::$hasRenderedAComponentThisRequest = false;
        SupportAutoInjectedAssets::$forceAssetInjection = false;

        $html = $this->get($path)->assertOk()->getContent();

        expect($html)->not->toContain('livewire.js')
            ->and($html)->not->toContain('/livewire/livewire')
            ->and($html)->not->toContain('window.Livewire');
    }

    $bootstrap = file_get_contents(resource_path('js/bootstrap.js'));
    expect($bootstrap)->toContain("import Alpine from 'alpinejs'")
        // axios was loaded on every page and called from nowhere.
        ->and($bootstrap)->not->toContain('axios');
});

it('BUG-06: still lets a page opt into Livewire explicitly', function (): void {
    $layout = file_get_contents(resource_path('views/layouts/app.blade.php'));

    expect($layout)->toContain("@if (\$livewire ?? false)")
        ->and(substr_count($layout, '@livewireStyles'))->toBe(1)
        ->and(substr_count($layout, '@livewireScripts'))->toBe(1);
});

// ---------------------------------------------------------------- BUG-07
it('BUG-07: sizes cover images with srcset, lazy loading and per-size WebP quality', function (): void {
    $card = file_get_contents(resource_path('views/components/book-card.blade.php'));
    expect($card)->toContain('loading="lazy"')
        ->toContain('decoding="async"')
        ->toContain('srcset=')
        ->toContain('width="240"')
        ->toContain('height="360"');

    $model = file_get_contents(app_path('Models/Book.php'));
    expect($model)->toContain("addMediaConversion('thumb')->width(180)->format('webp')->quality(72)")
        ->toContain("addMediaConversion('card')->width(360)->format('webp')->quality(76)")
        ->toContain("addMediaConversion('detail')->width(720)->format('webp')->quality(82)");
});

// ---------------------------------------------------------------- BUG-09
it('BUG-09: opens the register form when a visitor arrives with ?tab=register', function (): void {
    $html = $this->get('/en/login?tab=register')->assertOk()->getContent();

    expect($html)->toContain('id="auth-panel-register" role="tabpanel" class="auth-tab-panel is-active')
        ->and($html)->not->toContain('id="auth-panel-otp" role="tabpanel" class="auth-tab-panel is-active');
});

it('BUG-09: still defaults to the OTP tab, and ignores an unknown tab value', function (): void {
    foreach (['/en/login', '/en/login?tab=nonsense'] as $path) {
        $html = $this->get($path)->assertOk()->getContent();
        expect($html)->toContain('id="auth-panel-otp" role="tabpanel" class="auth-tab-panel is-active');
    }
});

it('BUG-09: points the nav Register button at the register tab', function (): void {
    $html = $this->get('/en')->assertOk()->getContent();

    expect($html)->toContain('tab=register');
});
