<?php

use App\Models\AuditLog;
use App\Models\AudiobookProgress;
use App\Models\Author;
use App\Models\AuthorEarning;
use App\Models\AuthorPayout;
use App\Models\AuthorPromotion;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\BookFile;
use App\Models\Category;
use App\Models\Order;
use App\Models\ReadingProgress;
use App\Models\User;
use App\Services\AuthorEarningService;
use App\Services\AuthorStudioService;
use App\Services\BillingService;
use App\Services\EntitlementService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;

function createApprovedAuthorUser(string $penName = 'তানভীর আহমেদ', string $bkash = '01711998877'): array
{
    $user = User::factory()->create(['status' => 'active']);
    $user->assignRole(['reader', 'author']);

    $author = Author::factory()->create([
        'user_id' => $user->id,
        'pen_name' => $penName,
        'pen_name_en' => 'Author '.$user->id,
        'status' => 'approved',
        'revenue_share_pct' => 80,
        'bkash_number' => $bkash,
    ]);

    return [$user, $author];
}

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('restricts Author Studio strictly to approved authors and hides unpublished or in_review books until Admin approves', function (): void {
    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $pendingUser = User::factory()->create(['status' => 'active']);
    $pendingUser->assignRole('reader');
    Author::factory()->create(['user_id' => $pendingUser->id, 'status' => 'pending']);

    [$authorUser, $author] = createApprovedAuthorUser();
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole(['admin', 'reader']);

    // Plain reader & pending author are blocked from Author Studio (web & API)
    $this->actingAs($reader, 'web')->get('/author/dashboard')->assertForbidden();
    $this->actingAs($pendingUser, 'web')->get('/author/dashboard')->assertForbidden();

    Sanctum::actingAs($reader);
    $this->getJson('/api/v1/author/dashboard')->assertForbidden();

    // Approved author accesses dashboard and creates a book (cannot self-publish or change revenue_share_pct)
    $category = Category::factory()->create();
    Sanctum::actingAs($authorUser);

    $this->getJson('/api/v1/author/dashboard')->assertOk()
        ->assertJsonPath('author.revenue_share_pct', 80);

    $createRes = $this->postJson('/api/v1/author/books', [
        'title' => 'অপ্রকাশিত পাণ্ডুলিপি',
        'title_en' => 'Unpublished Manuscript',
        'description' => 'পরীক্ষামূলক বই',
        'sample_excerpt' => 'প্রথম অধ্যায়ের নমুনা পাঠ।',
        'category_id' => $category->id,
        'price_bdt' => 15000,
        'book_type' => 'ebook',
        'bd_pod' => true,
        'print_pdf' => true,
        'status' => 'published', // Ignored!
        'revenue_share_pct' => 95, // Ignored!
    ])->assertCreated();

    $book = Book::query()->findOrFail($createRes->json('data.id'));
    expect($book->status)->toBe('draft')
        ->and($author->fresh()->revenue_share_pct)->toBe(80);

    // Submit for Admin review -> status = in_review (explicit contract acceptance required)
    $this->postJson("/api/v1/author/books/{$book->id}/submit", [
        'accept_author_contract' => true,
    ])
        ->assertOk()
        ->assertJsonPath('data.status', 'in_review');

    // Unpublished / in_review book MUST BE INVISIBLE on public catalog, detail, API, search & sitemap
    $this->get("/en/books/{$book->slug}")->assertNotFound();
    $this->getJson("/api/v1/books/{$book->slug}")->assertNotFound();
    $this->getJson('/api/v1/books')->assertOk()->assertDontSee($book->slug);
    $this->get('/sitemap.xml')->assertOk()->assertDontSee($book->slug);

    // Author CANNOT approve their own book
    expect(fn () => app(AuthorStudioService::class)->approveBook($book, $authorUser))
        ->toThrow(AuthorizationException::class);

    // Admin sees Filament review queue (2FA enrolled) and approves book -> now published & publicly visible!
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'web')->get('/admin/books')->assertOk();
    app(AuthorStudioService::class)->approveBook($book, $admin, 'Clean EPUB verified');

    expect($book->fresh()->status)->toBe('published')
        ->and($book->fresh()->approved_by)->toBe($admin->id);

    $this->get("/en/books/{$book->slug}")->assertOk()->assertSee('Unpublished Manuscript');
    $this->get('/sitemap.xml')->assertOk()->assertSee($book->slug);
});

it('issues presigned PUT URLs for direct-to-R2 uploads and supports audiobook chapter streaming + playback sync', function (): void {
    Storage::fake('r2');

    [$authorUser, $author] = createApprovedAuthorUser();
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole(['admin', 'reader']);
    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $book = app(AuthorStudioService::class)->saveBook($author, [
        'title' => 'অডিও ও ইবুক গল্প',
        'title_en' => 'Audio and Ebook Story',
        'book_type' => 'both',
        'price_bdt' => 18000,
    ]);

    Sanctum::actingAs($authorUser);

    // 1. Presign & upload EPUB directly via PUT without leaking storage_path
    $presignEpub = $this->postJson("/api/v1/author/books/{$book->id}/presign-upload", [
        'asset_type' => 'epub',
        'filename' => 'manuscript.epub',
        'mime_type' => 'application/epub+zip',
        'size_bytes' => 50000,
    ])->assertOk();

    expect($presignEpub->json('method'))->toBe('PUT')
        ->and($presignEpub->getContent())->not->toContain('books/private/');

    $epubTmp = tempnam(sys_get_temp_dir(), 'lv_epub_');
    $zip = new ZipArchive();
    $zip->open($epubTmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('mimetype', 'application/epub+zip');
    $zip->close();
    $epubBytes = (string) file_get_contents($epubTmp);
    @unlink($epubTmp);

    $this->call('PUT', $presignEpub->json('upload_url'), [], [], [], ['CONTENT_TYPE' => 'application/epub+zip'], $epubBytes)
        ->assertOk();

    $this->postJson("/api/v1/author/books/{$book->id}/confirm-upload", [
        'upload_token' => $presignEpub->json('upload_token'),
    ])->assertOk()->assertJsonPath('confirmed', true);

    expect(BookFile::query()->where('book_id', $book->id)->where('type', 'epub')->where('is_active', true)->exists())->toBeTrue();

    // 2. Presign & upload per-chapter Audiobook MP3
    $presignAudio = $this->postJson("/api/v1/author/books/{$book->id}/presign-upload", [
        'asset_type' => 'audio',
        'filename' => 'chapter-1.mp3',
        'mime_type' => 'audio/mpeg',
        'size_bytes' => 120000,
        'chapter_number' => 1,
        'chapter_title' => 'অধ্যায় ১ — অডিও',
        'duration_seconds' => 420,
    ])->assertOk();

    $this->call('PUT', $presignAudio->json('upload_url'), [], [], [], ['CONTENT_TYPE' => 'audio/mpeg'], "ID3\x03\x00\x00\x00\x00\x00\x00FAKE-MP3-AUDIO-STREAM")
        ->assertOk();

    $confirmAudio = $this->postJson("/api/v1/author/books/{$book->id}/confirm-upload", [
        'upload_token' => $presignAudio->json('upload_token'),
    ])->assertOk();

    $chapterId = $confirmAudio->json('chapter_id');
    expect($book->fresh()->has_audiobook)->toBeTrue();

    // Approve book so reader can stream sample/owned audio and sync playback progress
    app(AuthorStudioService::class)->approveBook($book, $admin);

    Sanctum::actingAs($reader);
    $audioChapters = $this->getJson("/api/v1/books/{$book->slug}/audiobook/chapters")->assertOk();
    expect($audioChapters->getContent())->not->toContain('books/private/')->not->toContain('audio_path');

    $signedAudioUrl = $audioChapters->json('chapters.0.signed_audio_url');
    expect($signedAudioUrl)->toContain('signature=');

    $streamRes = $this->get($signedAudioUrl)
        ->assertOk()
        ->assertHeader('Content-Type', 'audio/mpeg');
    expect($streamRes->streamedContent())->toContain('FAKE-MP3-AUDIO-STREAM');

    // Playback position sync (idempotent upsert across devices)
    $this->postJson('/api/v1/audiobook-progress', [
        'book_slug' => $book->slug,
        'chapter_id' => $chapterId,
        'position_seconds' => 145,
        'duration_seconds' => 420,
        'playback_rate' => 1.25,
        'listened_seconds' => 200,
        'device_id' => 'phone-1',
    ])->assertOk()->assertJsonPath('data.position_seconds', 145);

    $this->postJson('/api/v1/audiobook-progress', [
        'book_slug' => $book->slug,
        'chapter_id' => $chapterId,
        'position_seconds' => 310,
        'duration_seconds' => 420,
        'playback_rate' => 1.5,
        'listened_seconds' => 350,
        'device_id' => 'web-2',
    ])->assertOk()->assertJsonPath('data.position_seconds', 310);

    expect(AudiobookProgress::query()->where('user_id', $reader->id)->where('book_id', $book->id)->count())->toBe(1);
    $this->getJson("/api/v1/audiobook-progress/{$book->slug}")
        ->assertOk()
        ->assertJsonPath('data.device_id', 'web-2');
});

it('blocks author self-buy at checkout, matches 80% earnings math to order_items, isolates author sales, and computes subscription pool per APPROVED 2026-11-17 rule', function (): void {
    config()->set('learnvow.payments.fee_bps.manual', 200); // 2% fee

    [$authorAUser, $authorA] = createApprovedAuthorUser('লেখক ক', '01711000111');
    [$authorBUser, $authorB] = createApprovedAuthorUser('লেখক খ', '01711000222');

    $buyer = User::factory()->create(['status' => 'active']);
    $buyer->assignRole('reader');
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole(['admin', 'reader']);

    $bookA = Book::factory()->create([
        'author_id' => $authorA->id,
        'price_bdt' => 25000, // ৳250
        'is_free' => false,
        'is_subscription_included' => true,
        'status' => 'published',
    ]);
    $bookB = Book::factory()->create([
        'author_id' => $authorB->id,
        'price_bdt' => 15000,
        'is_free' => false,
        'is_subscription_included' => true,
        'status' => 'published',
    ]);

    // 1. Self-buy BLOCKED on API, web checkout, and BillingService!
    Sanctum::actingAs($authorAUser);
    $this->postJson('/api/v1/orders', [
        'type' => 'book',
        'book_slug' => $bookA->slug,
    ])->assertForbidden();

    $this->actingAs($authorAUser, 'web')
        ->post("/checkout/books/{$bookA->slug}", [
            'mode' => 'buy',
            'payment_choice' => 'manual',
            'provider' => 'bkash',
            'trx_id' => 'SELFBUY001',
            'amount_bdt' => '250.00',
        ])->assertForbidden();

    // 2. Real buyer buys Book A -> fee=500, net=24500, author_share = 80% = 19600, platform_share = 4900
    $billing = app(BillingService::class);
    $orderA = $billing->createBookOrder($buyer, $bookA, 'manual');
    $payA = $billing->submitManualPayment($orderA, $buyer, 'bkash', 'EARNTRX001', 25000);
    $billing->approvePayment($payA, $admin, 'Verified sale');

    $itemA = $orderA->items()->firstOrFail();
    $earningA = AuthorEarning::query()->where('order_item_id', $itemA->id)->firstOrFail();

    expect($itemA->fee_poisha)->toBe(500)
        ->and($itemA->net_poisha)->toBe(24500)
        ->and($itemA->author_share)->toBe(19600)
        ->and($itemA->platform_share)->toBe(4900)
        ->and($earningA->gross_poisha)->toBe(25000)
        ->and($earningA->share_pct)->toBe(80)
        ->and($earningA->net_poisha)->toBe($itemA->author_share);

    // Author B buys/sells separate book -> Author A sees ONLY own sales!
    $orderB = $billing->createBookOrder($buyer, $bookB, 'manual');
    $payB = $billing->submitManualPayment($orderB, $buyer, 'nagad', 'EARNTRX002', 15000);
    $billing->approvePayment($payB, $admin, 'Verified B');

    Sanctum::actingAs($authorAUser);
    $earningsApi = $this->getJson('/api/v1/author/earnings')->assertOk();
    expect($earningsApi->json('sale_ledger'))->toHaveCount(1)
        ->and($earningsApi->json('sale_ledger.0.book_id'))->toBe($bookA->id)
        ->and($earningsApi->json('sale_ledger.0.net_poisha'))->toBe(19600);

    // 3. Subscription Author Pool (APPROVED 2026-11-17): 80% of net monthly subscription revenue split by qualifying reading time
    $subPlan = \App\Models\SubscriptionPlan::query()->firstOrCreate(
        ['slug' => 'learnvow-premium'],
        ['name' => 'LearnVow Premium', 'price_poisha' => 9900, 'billing_interval' => 'month', 'billing_interval_count' => 1, 'trial_days' => 7, 'is_active' => true]
    );
    \App\Models\Subscription::query()->create([
        'user_id' => $buyer->id,
        'subscription_plan_id' => $subPlan->id,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    Order::factory()->paid()->create([
        'user_id' => $buyer->id,
        'type' => 'subscription',
        'subtotal_poisha' => 9900,
        'fee_poisha' => 0,
        'total_poisha' => 9900,
        'paid_at' => now(),
    ]);

    // Reader qualifies on Book A (1200s = 20m) and Book B (600s = 10m); non-qualifying read on Book B (120s, 2%) excluded!
    ReadingProgress::upsertForUserBook($buyer->id, $bookA->id, ['percent' => 15, 'reading_seconds' => 1200, 'last_read_at' => now()]);
    ReadingProgress::upsertForUserBook($buyer->id, $bookB->id, ['percent' => 12, 'reading_seconds' => 600, 'last_read_at' => now()]);
    $otherReader = User::factory()->create();
    ReadingProgress::upsertForUserBook($otherReader->id, $bookB->id, ['percent' => 2, 'reading_seconds' => 120, 'last_read_at' => now()]);

    // Pool = 80% of 9900 = 7920; Author A share = 1200 / 1800 = 66.66% -> intdiv(7920 * 1200, 1800) = 5280
    $poolRes = $this->getJson('/api/v1/author/reading-shares')->assertOk();
    expect($poolRes->json('pool.pool_rule_approved_date'))->toBe('2026-11-17')
        ->and($poolRes->json('pool.author_pool_poisha'))->toBe(7920)
        ->and($poolRes->json('pool.author_qualifying_minutes'))->toBe(20)
        ->and($poolRes->json('pool.estimated_poisha'))->toBe(5280);

    // Web Earnings page shows approved 2026-11-17 rule & separate ledgers
    $this->actingAs($authorAUser, 'web')
        ->get('/author/earnings')
        ->assertOk()
        ->assertSee('APPROVED 2026-11-17')
        ->assertSee('80%');
});

it('rejects payouts below ৳500, lets Admin view requests, restricts approval & mark-paid strictly to Super Admin, and generates PDF statement', function (): void {
    [$authorUser, $author] = createApprovedAuthorUser('লেখক পেআউট', '01711889900');
    [$otherAuthorUser, $otherAuthor] = createApprovedAuthorUser('অন্য লেখক', '01711009988');
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole(['admin', 'reader']);
    $superAdmin = User::role('super-admin')->firstOrFail();

    $book = Book::factory()->create(['author_id' => $author->id, 'status' => 'published']);

    // Balance ৳499 (49900 poisha) -> below minimum ৳500 (50000) -> REJECTED!
    AuthorEarning::factory()->create([
        'author_id' => $author->id,
        'book_id' => $book->id,
        'source' => 'sale',
        'gross_poisha' => 62375,
        'fee_poisha' => 0,
        'share_pct' => 80,
        'net_poisha' => 49900,
        'status' => 'available',
    ]);

    Sanctum::actingAs($authorUser);
    $this->postJson('/api/v1/author/payouts', ['amount_poisha' => 49900])
        ->assertStatus(422)
        ->assertJsonValidationErrors('amount_poisha');

    // Add ৳101 (10100 poisha) -> available balance now ৳600 (60000) -> request ৳600 succeeds
    AuthorEarning::factory()->create([
        'author_id' => $author->id,
        'book_id' => $book->id,
        'source' => 'sale',
        'gross_poisha' => 12625,
        'fee_poisha' => 0,
        'share_pct' => 80,
        'net_poisha' => 10100,
        'status' => 'available',
    ]);

    $payoutRes = $this->postJson('/api/v1/author/payouts', ['amount_poisha' => 60000])
        ->assertCreated()
        ->assertJsonPath('data.status', 'requested');

    $payout = AuthorPayout::query()->findOrFail($payoutRes->json('data.id'));

    // Admin SEES payout request in Filament, but CANNOT approve or mark paid!
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'web')->get('/admin/author-payouts')->assertOk();

    $earningService = app(AuthorEarningService::class);
    expect(fn () => $earningService->approvePayout($payout, $admin))
        ->toThrow(AuthorizationException::class);
    expect(fn () => $earningService->markPayoutPaid($payout, $admin, 'ADMIN-FAKE-REF'))
        ->toThrow(AuthorizationException::class);

    // Super Admin approves AND marks paid with bKash reference -> earnings settled to `paid` + audit logs
    $earningService->approvePayout($payout, $superAdmin, 'Verified monthly ledger');
    expect($payout->fresh()->status)->toBe('approved');

    $paid = $earningService->markPayoutPaid($payout->fresh(), $superAdmin, 'BKASH-DISB-202601');
    expect($paid->status)->toBe('paid')
        ->and($paid->trx_reference)->toBe('BKASH-DISB-202601')
        ->and($earningService->availableBalancePoisha($author))->toBe(0)
        ->and(AuthorEarning::query()->where('author_id', $author->id)->where('status', 'paid')->count())->toBe(2)
        ->and(AuditLog::query()->where('action', 'payout.paid')->where('subject_id', $payout->id)->exists())->toBeTrue();

    // Author downloads own PDF payout statement; other author gets 403!
    $pdfRes = $this->actingAs($authorUser, 'web')->get("/author/payouts/{$payout->id}/statement");
    $pdfRes->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($pdfRes->getContent())->toStartWith('%PDF');

    $this->actingAs($otherAuthorUser, 'web')->get("/author/payouts/{$payout->id}/statement")->assertForbidden();
});

it('stops sales when an author is suspended while keeping existing buyers access intact, and enforces promotions (S12) and pre-orders (S14)', function (): void {
    [$authorUser, $author] = createApprovedAuthorUser();
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole(['admin', 'reader']);
    $superAdmin = User::role('super-admin')->firstOrFail();

    $buyer1 = User::factory()->create(['status' => 'active']);
    $buyer1->assignRole('reader');
    $buyer2 = User::factory()->create(['status' => 'active']);
    $buyer2->assignRole('reader');

    $book = Book::factory()->create([
        'author_id' => $author->id,
        'price_bdt' => 20000,
        'is_free' => false,
        'status' => 'published',
        'sample_percent' => 20,
    ]);
    for ($i = 1; $i <= 5; $i++) {
        BookChapter::factory()->create(['book_id' => $book->id, 'chapter_number' => $i, 'is_sample' => $i === 1]);
    }

    // 1. S12 Promotion: 50% discount window adjusts effective checkout price (20000 -> 10000) and is visible to Admin in Filament
    $studio = app(AuthorStudioService::class);
    $promo = $studio->createPromotion($author, $book, [
        'type' => 'discount',
        'discount_percent' => 50,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDays(2),
    ]);

    expect($book->fresh()->effectivePricePoisha())->toBe(10000);
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'web')->get('/admin/author-promotions')->assertOk();

    // Buyer 1 buys at promotional price ৳100 (10000 poisha)
    $billing = app(BillingService::class);
    $order1 = $billing->createBookOrder($buyer1, $book);
    expect($order1->total_poisha)->toBe(10000);
    $pay1 = $billing->submitManualPayment($order1, $buyer1, 'bkash', 'PROMOTRX01', 10000);
    $billing->approvePayment($pay1, $admin, 'Approved promo purchase');

    // 2. S14 Pre-Order: buyer orders now via manual flow, access locked until release_at, then unlocks automatically!
    $preorderBook = Book::factory()->create([
        'author_id' => $author->id,
        'price_bdt' => 16000,
        'is_free' => false,
        'status' => 'published',
        'is_preorder' => true,
        'release_at' => now()->addDays(5),
        'sample_percent' => 20,
    ]);
    for ($i = 1; $i <= 5; $i++) {
        BookChapter::factory()->create(['book_id' => $preorderBook->id, 'chapter_number' => $i, 'is_sample' => $i === 1]);
    }

    $preOrder = $billing->createBookOrder($buyer1, $preorderBook);
    $prePay = $billing->submitManualPayment($preOrder, $buyer1, 'nagad', 'PREORDERTRX01', 16000);
    $billing->approvePayment($prePay, $admin, 'Pre-order verified');

    // Before release_at -> chapter 4 is locked (403); on/after release_at -> automatically unlocked (200)!
    Sanctum::actingAs($buyer1);
    $this->getJson("/api/v1/books/{$preorderBook->slug}/chapters/4")->assertForbidden();

    $preorderBook->update(['release_at' => now()->subMinute()]);
    $this->getJson("/api/v1/books/{$preorderBook->slug}/chapters/4")->assertOk();

    // 3. Suspended author: new sales STOP immediately, existing Buyer 1 KEEPS full access!
    $studio->suspendAuthor($author, $superAdmin, 'Policy violation under review');

    expect(fn () => $billing->createBookOrder($buyer2, $book->fresh()))
        ->toThrow(AuthorizationException::class);

    expect(app(EntitlementService::class)->resolve($buyer1, $book->fresh()))->toBe('owned');
    $this->getJson("/api/v1/books/{$book->slug}/chapters/4")->assertOk();
});
