<?php

use App\Http\Resources\AuthorResource;
use App\Http\Resources\BookFileResource;
use App\Http\Resources\BookResource;
use App\Http\Resources\BookSummaryResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\OfflineDownloadResource;
use App\Http\Resources\ReviewResource;
use App\Jobs\GenerateWatermarkedEpubJob;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\BookFile;
use App\Models\Category;
use App\Models\Device;
use App\Models\OfflineDownload;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserBook;
use App\Services\BillingService;
use App\Services\BookService;
use App\Services\DeviceService;
use App\Services\EntitlementService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

function createDrmTestBook(array $overrides = []): Book
{
    $author = Author::factory()->create(['status' => 'approved']);
    $category = Category::factory()->create();

    $book = Book::factory()->create(array_merge([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'published',
        'published_at' => now()->subDay(),
        'price_bdt' => 18000,
        'is_free' => false,
        'is_public_domain' => false,
        'is_subscription_included' => true,
        'sample_percent' => 20,
    ], $overrides));

    BookFile::factory()->create([
        'book_id' => $book->id,
        'type' => 'epub',
        'disk' => 'r2',
        'storage_path' => 'books/private/ultra-secret-master-'.$book->id.'.epub',
        'original_filename' => 'ultra-secret-master-'.$book->id.'.epub',
        'is_active' => true,
    ]);

    for ($i = 1; $i <= 5; $i++) {
        $html = "<h2>অধ্যায় {$i}</h2><p>শেখার অঙ্গীকার — অধ্যায় {$i} এর মূল পাঠ্যাংশ।</p>";
        BookChapter::factory()->create([
            'book_id' => $book->id,
            'chapter_number' => $i,
            'title' => "অধ্যায় {$i}",
            'content_disk' => 'r2',
            'content_path' => "books/private/chapters/secret-ch-{$book->id}-{$i}.xhtml",
            'content_html' => $html,
            'size_bytes' => strlen($html),
            'is_sample' => $book->is_free || $i === 1,
        ]);
    }

    return $book->fresh(['author', 'category', 'files', 'chapters']);
}

/**
 * Inspect a ZIP/EPUB binary string using PHP ZipArchive.
 *
 * @return array<string, string>
 */
function inspectEpubZipEntries(string $binary): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'lv_test_epub_');
    file_put_contents($tmp, $binary);

    $zip = new ZipArchive();
    $opened = $zip->open($tmp);
    expect($opened)->toBeTrue();

    $entries = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        $entries[$name] = (string) $zip->getFromIndex($i);
    }

    $zip->close();
    @unlink($tmp);

    return $entries;
}

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('uses EntitlementService::resolve as single authority returning none, sample, owned, or premium across CTA, streaming, and downloads', function (): void {
    $entitlements = app(EntitlementService::class);
    $bookService = app(BookService::class);

    $paidBook = createDrmTestBook(['is_subscription_included' => true]);
    $freeBook = createDrmTestBook(['is_free' => true, 'is_public_domain' => true, 'price_bdt' => 0]);
    $draftBook = createDrmTestBook(['status' => 'draft']);

    $reader = User::factory()->create(['status' => 'active', 'plan' => 'free']);
    $reader->assignRole('reader');

    $banned = User::factory()->create(['status' => 'banned', 'plan' => 'premium']);
    $banned->assignRole('reader');

    // Guest -> sample on paid, owned on free, none on draft
    expect($entitlements->resolve(null, $paidBook))->toBe('sample')
        ->and($entitlements->resolve(null, $freeBook))->toBe('owned')
        ->and($entitlements->resolve(null, $draftBook))->toBe('none');

    // Banned user -> ALWAYS none (even on free book or if they own a book!)
    UserBook::query()->create([
        'user_id' => $banned->id,
        'book_id' => $paidBook->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);
    expect($entitlements->resolve($banned, $paidBook))->toBe('none')
        ->and($entitlements->resolve($banned, $freeBook))->toBe('none')
        ->and($bookService->resolveReaderCtaState($banned, $paidBook)['mode'])->toBe('blocked');

    // Active reader without entitlement -> sample
    expect($entitlements->resolve($reader, $paidBook))->toBe('sample')
        ->and($bookService->resolveReaderCtaState($reader, $paidBook)['entitlement'])->toBe('sample');

    // Active Premium -> premium
    $plan = SubscriptionPlan::factory()->create();
    $sub = Subscription::factory()->create([
        'user_id' => $reader->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addDays(29),
    ]);
    expect($entitlements->resolve($reader, $paidBook))->toBe('premium')
        ->and($bookService->resolveReaderCtaState($reader, $paidBook)['entitlement'])->toBe('premium')
        ->and($bookService->resolveReaderCtaState($reader, $paidBook)['primary_action'])->toBe('read_premium');

    // Expire subscription in DB without mutating user->plan -> immediately resolves to sample!
    $sub->update(['status' => 'expired', 'ends_at' => now()->subMinute()]);
    expect($entitlements->resolve($reader, $paidBook))->toBe('sample');

    // Grant direct ownership -> owned
    UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $paidBook->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);
    expect($entitlements->resolve($reader, $paidBook))->toBe('owned')
        ->and($bookService->resolveReaderCtaState($reader, $paidBook)['entitlement'])->toBe('owned')
        ->and($bookService->resolveReaderCtaState($reader, $paidBook)['primary_action'])->toBe('read_owned');
});

it('iterates ALL API resources and live API endpoints asserting raw EPUB and private paths NEVER appear', function (): void {
    Storage::fake('r2');

    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $book = createDrmTestBook();
    $review = Review::factory()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'status' => 'published',
    ]);
    $grant = OfflineDownload::factory()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'storage_path' => 'watermarked-epubs/ultra-secret-buyer-copy.epub',
        'status' => 'ready',
    ]);

    UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);

    // 1. Dynamically discover EVERY JsonResource class under app/Http/Resources/
    $resourceFiles = collect(File::files(app_path('Http/Resources')))
        ->map(fn ($file) => 'App\\Http\\Resources\\'.pathinfo($file->getFilename(), PATHINFO_FILENAME))
        ->sort()
        ->values()
        ->all();

    $request = Request::create('/api/v1/books/'.$book->slug, 'GET');
    $request->setUserResolver(fn () => $reader);

    $book->load(['author.books', 'category', 'tags', 'files', 'reviews.user']);

    $resourceInstances = [
        AuthorResource::class => new AuthorResource($book->author),
        BookFileResource::class => new BookFileResource($book->files->first()),
        BookResource::class => new BookResource($book),
        BookSummaryResource::class => new BookSummaryResource($book),
        CategoryResource::class => new CategoryResource($book->category),
        OfflineDownloadResource::class => new OfflineDownloadResource($grant),
        ReviewResource::class => new ReviewResource($review->load('user')),
    ];

    // Ensure EVERY single resource file on disk is covered by this security audit
    expect(array_keys($resourceInstances))->toEqualCanonicalizing($resourceFiles);

    $forbiddenSnippets = [
        'books/private/',
        'watermarked-epubs/',
        'ultra-secret-master',
        'ultra-secret-buyer-copy',
        '.epub',
        'storage_path',
        'content_path',
        'original_filename',
    ];

    foreach ($resourceInstances as $class => $resource) {
        $json = json_encode($resource->toArray($request), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        foreach ($forbiddenSnippets as $needle) {
            expect($json)->not->toContain($needle, "Leaked [{$needle}] in {$class}");
        }
    }

    // 2. Also audit live API HTTP responses
    Sanctum::actingAs($reader);
    $endpoints = [
        $this->getJson('/api/v1/books')->assertOk()->getContent(),
        $this->getJson("/api/v1/books/{$book->slug}")->assertOk()->getContent(),
        $this->getJson("/api/v1/books/{$book->slug}/chapters")->assertOk()->getContent(),
        $this->getJson("/api/v1/books/{$book->slug}/chapters/1")->assertOk()->getContent(),
        $this->getJson("/api/v1/authors/{$book->author->slug}")->assertOk()->getContent(),
        $this->getJson('/api/v1/categories')->assertOk()->getContent(),
        $this->getJson('/api/v1/offline-downloads')->assertOk()->getContent(),
        $this->postJson("/api/v1/books/{$book->slug}/offline-download")->assertOk()->getContent(),
    ];

    foreach ($endpoints as $body) {
        foreach ($forbiddenSnippets as $needle) {
            expect($body)->not->toContain($needle);
        }
    }
});

it('blocks expired premium users and banned users from streaming chapters and offline downloads', function (): void {
    Storage::fake('r2');

    $paidBook = createDrmTestBook(['is_subscription_included' => true]);
    $freeBook = createDrmTestBook(['is_free' => true, 'is_public_domain' => true, 'price_bdt' => 0]);

    // 1. Expired Premium user
    $premUser = User::factory()->create(['status' => 'active', 'plan' => 'premium']);
    $premUser->assignRole('reader');
    $plan = SubscriptionPlan::factory()->create();
    $sub = Subscription::factory()->create([
        'user_id' => $premUser->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'starts_at' => now()->subDays(5),
        'ends_at' => now()->addDays(25),
    ]);

    Sanctum::actingAs($premUser);
    $activeRes = $this->getJson("/api/v1/books/{$paidBook->slug}/chapters/4")->assertOk();
    $signedChapterUrl = $activeRes->json('chapter.signed_url');
    $dlRes = $this->postJson("/api/v1/books/{$paidBook->slug}/offline-download")->assertOk();
    $signedDownloadUrl = $dlRes->json('signed_url');

    // Expire subscription
    $sub->update(['status' => 'expired', 'ends_at' => now()->subMinute()]);

    $this->getJson("/api/v1/books/{$paidBook->slug}/chapters/4")->assertForbidden();
    $this->get($signedChapterUrl)->assertForbidden();
    $this->postJson("/api/v1/books/{$paidBook->slug}/offline-download")->assertForbidden();
    $this->get($signedDownloadUrl)->assertForbidden();

    // 2. Banned user CANNOT stream even an owned paid book OR a free book
    $banned = User::factory()->create(['status' => 'banned', 'plan' => 'pay_per_book']);
    $banned->assignRole('reader');
    UserBook::query()->create([
        'user_id' => $banned->id,
        'book_id' => $paidBook->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);

    Sanctum::actingAs($banned);
    $this->getJson("/api/v1/books/{$paidBook->slug}/chapters/1")->assertForbidden();
    $this->getJson("/api/v1/books/{$freeBook->slug}/chapters/1")->assertForbidden();
    $this->postJson("/api/v1/books/{$paidBook->slug}/offline-download")->assertForbidden();
    $this->get("/api/v1/books/{$freeBook->slug}/download-free")->assertForbidden();
});

it('enforces the 3-device limit on streaming and offline downloads, rejects 4th device, supports user device screen and Super Admin revocation', function (): void {
    Storage::fake('r2');

    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');
    $superAdmin = User::role('super-admin')->firstOrFail();

    $book = createDrmTestBook();
    UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);

    Sanctum::actingAs($reader);

    // Register 3 active devices via streaming
    foreach (['dev-1', 'dev-2', 'dev-3'] as $devId) {
        $this->withHeader('X-Device-Id', $devId)
            ->getJson("/api/v1/books/{$book->slug}/chapters/2")
            ->assertOk();
    }

    expect(Device::query()->where('user_id', $reader->id)->whereNull('revoked_at')->count())->toBe(3);

    // 4th device REJECTED on chapter streaming AND offline download!
    $this->withHeader('X-Device-Id', 'dev-4')
        ->getJson("/api/v1/books/{$book->slug}/chapters/2")
        ->assertForbidden()
        ->assertJsonPath('error', 'device_limit_exceeded');

    $this->withHeader('X-Device-Id', 'dev-4')
        ->postJson("/api/v1/books/{$book->slug}/offline-download")
        ->assertForbidden()
        ->assertJsonPath('error', 'device_limit_exceeded');

    // Stripping X-Device-Id once 3 active devices exist is ALSO rejected
    $this->getJson("/api/v1/books/{$book->slug}/chapters/2")
        ->assertForbidden()
        ->assertJsonPath('error', 'device_limit_exceeded');

    // User manages devices on /account/devices and removes dev-3
    $dev3 = Device::query()->where('user_id', $reader->id)->where('device_id', 'dev-3')->firstOrFail();
    $this->actingAs($reader, 'web')
        ->get('/account/devices')
        ->assertOk()
        ->assertSee('dev-1')
        ->assertSee('dev-3');

    $this->actingAs($reader, 'web')
        ->delete("/account/devices/{$dev3->id}")
        ->assertRedirect('/account/devices');

    // Revoked dev-3 is immediately rejected, while dev-4 can now take the freed slot!
    Sanctum::actingAs($reader);
    $this->withHeader('X-Device-Id', 'dev-3')
        ->getJson("/api/v1/books/{$book->slug}/chapters/2")
        ->assertForbidden()
        ->assertJsonPath('error', 'device_revoked');

    $this->withHeader('X-Device-Id', 'dev-4')
        ->getJson("/api/v1/books/{$book->slug}/chapters/2")
        ->assertOk();

    // Super Admin revokes dev-1 -> dev-1 is immediately blocked from streaming & offline download
    $dev1 = Device::query()->where('user_id', $reader->id)->where('device_id', 'dev-1')->firstOrFail();
    app(DeviceService::class)->revoke($dev1, $superAdmin, '127.0.0.1', 'Filament');

    $this->withHeader('X-Device-Id', 'dev-1')
        ->getJson("/api/v1/books/{$book->slug}/chapters/2")
        ->assertForbidden()
        ->assertJsonPath('error', 'device_revoked');
});

it('dispatches GenerateWatermarkedEpubJob onto the queue for paid offline download requests', function (): void {
    Queue::fake();
    Storage::fake('r2');

    $buyer = User::factory()->create(['status' => 'active']);
    $buyer->assignRole('reader');
    $book = createDrmTestBook(['price_bdt' => 20000]);

    UserBook::query()->create([
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);

    Sanctum::actingAs($buyer);

    $this->withHeader('X-Device-Id', 'wm-queue-dev-1')
        ->postJson("/api/v1/books/{$book->slug}/offline-download")
        ->assertStatus(202)
        ->assertJsonPath('data.status', 'queued')
        ->assertJsonPath('cached', false);

    Queue::assertPushed(GenerateWatermarkedEpubJob::class);
});

it('generates cached Social-DRM watermarked EPUB with metadata, ex-libris, and chapter footers, logs audits, and revokes on refund', function (): void {
    Storage::fake('r2');

    $buyer = User::factory()->create([
        'name' => 'Farhana Yasmin',
        'email' => 'farhana@learnvow.test',
        'status' => 'active',
    ]);
    $buyer->assignRole('reader');
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole(['admin', 'reader']);

    $book = createDrmTestBook(['price_bdt' => 20000]);

    // Purchase via BillingService so a real Order number exists
    $billing = app(BillingService::class);
    $order = $billing->createBookOrder($buyer, $book);
    $payment = $billing->submitManualPayment($order, $buyer, 'bkash', 'WMTRX202601', 20000);
    $billing->approvePayment($payment, $admin, 'Verified for watermark test');

    Sanctum::actingAs($buyer);

    $firstRes = $this->withHeader('X-Device-Id', 'wm-dev-1')
        ->postJson("/api/v1/books/{$book->slug}/offline-download")
        ->assertOk()
        ->assertJsonPath('cached', false)
        ->assertJsonPath('data.status', 'ready')
        ->assertJsonPath('data.is_watermarked', true);

    $grantId = $firstRes->json('data.id');
    $token = $firstRes->json('data.watermark_token');
    $signedUrl = $firstRes->json('signed_url');

    expect($token)->toStartWith('LVWM-')
        ->and($signedUrl)->toContain('signature=');

    // 2. Second request for the exact same user+book hits cache (cached: true, same grant & token!)
    $secondRes = $this->withHeader('X-Device-Id', 'wm-dev-1')
        ->postJson("/api/v1/books/{$book->slug}/offline-download")
        ->assertOk()
        ->assertJsonPath('cached', true)
        ->assertJsonPath('data.id', $grantId)
        ->assertJsonPath('data.watermark_token', $token);

    // 3. Download signed watermarked EPUB and inspect real ZIP entries
    $downloadRes = $this->withHeader('X-Device-Id', 'wm-dev-1')->get($signedUrl);
    $downloadRes->assertOk()
        ->assertHeader('Content-Type', 'application/epub+zip')
        ->assertHeader('X-LearnVow-DRM', 'social-watermark')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

    $entries = inspectEpubZipEntries($downloadRes->getContent());

    expect($entries['mimetype'] ?? null)->toBe('application/epub+zip');
    expect($entries)->toHaveKeys(['META-INF/container.xml', 'OEBPS/content.opf', 'OEBPS/ex-libris.xhtml', 'OEBPS/chapter-1.xhtml', 'OEBPS/chapter-5.xhtml']);

    // EPUB metadata contains buyer name, email, order ID, and token
    expect($entries['OEBPS/content.opf'])
        ->toContain('Farhana Yasmin')
        ->toContain('farhana@learnvow.test')
        ->toContain($order->order_number)
        ->toContain($token);

    // Visible Ex-Libris page contains buyer name, email, and order ID
    expect($entries['OEBPS/ex-libris.xhtml'])
        ->toContain('Ex Libris')
        ->toContain('Farhana Yasmin')
        ->toContain('farhana@learnvow.test')
        ->toContain($order->order_number);

    // Per-chapter footer present in every chapter
    expect($entries['OEBPS/chapter-1.xhtml'])
        ->toContain('learnvow-watermark-footer')
        ->toContain('Farhana Yasmin')
        ->toContain($order->order_number);
    expect($entries['OEBPS/chapter-5.xhtml'])
        ->toContain('learnvow-watermark-footer')
        ->toContain('farhana@learnvow.test');

    // Tracked like pdf_downloads + audit logs recorded for BOTH generation and download
    $grant = OfflineDownload::query()->findOrFail($grantId);
    expect($grant->download_count)->toBe(1)
        ->and($grant->last_downloaded_at)->not->toBeNull();

    expect(AuditLog::query()->where('action', 'drm.watermark_generated')->where('subject_id', $grantId)->exists())->toBeTrue();
    expect(AuditLog::query()->where('action', 'drm.offline_downloaded')->where('subject_id', $grantId)->exists())->toBeTrue();

    // 4. Refunding the order revokes the offline download grant
    $billing->refundOrder($order, $admin, 'Refunded after download');
    expect($grant->fresh()->status)->toBe('revoked');
    $this->withHeader('X-Device-Id', 'wm-dev-1')->get($signedUrl)->assertForbidden();
});

it('allows unwatermarked DRM-free download of free and public-domain books with clear labels and rejects paid books', function (): void {
    $freeBook = createDrmTestBook(['is_free' => true, 'is_public_domain' => true, 'price_bdt' => 0]);
    $paidBook = createDrmTestBook(['is_free' => false, 'is_public_domain' => false, 'price_bdt' => 15000]);

    // Clearly labeled on public book detail page
    $this->get("/en/books/{$freeBook->slug}")
        ->assertOk()
        ->assertSee('DRM-Free · Free / Public Domain')
        ->assertSee('Download DRM-Free EPUB (No Watermark)');

    // Guest downloads clean EPUB directly with zero watermark
    $res = $this->get("/books/{$freeBook->slug}/download-free");
    $res->assertOk()
        ->assertHeader('Content-Type', 'application/epub+zip')
        ->assertHeader('X-LearnVow-DRM', 'none');

    $entries = inspectEpubZipEntries($res->getContent());
    expect($entries['mimetype'] ?? null)->toBe('application/epub+zip');
    expect($entries)->not->toHaveKey('OEBPS/ex-libris.xhtml');
    expect($entries['OEBPS/content.opf'])
        ->toContain('learnvow:drm-free')
        ->not->toContain('learnvow:buyer-name');
    expect($entries['OEBPS/chapter-1.xhtml'])
        ->not->toContain('learnvow-watermark-footer');

    // Paid book rejected on free-download endpoint
    $this->get("/books/{$paidBook->slug}/download-free")->assertForbidden();
    $this->get("/api/v1/books/{$paidBook->slug}/download-free")->assertForbidden();
});

it('enforces both per-user and per-IP rate limits on download and chapter endpoints', function (): void {
    $freeBook = createDrmTestBook(['is_free' => true, 'is_public_domain' => true, 'price_bdt' => 0]);

    // 1. Per-user download limit (6/min) triggers even when client IP rotates!
    $user = User::factory()->create(['status' => 'active']);
    $user->assignRole('reader');
    Sanctum::actingAs($user);

    for ($i = 1; $i <= 6; $i++) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.1.{$i}"])
            ->get("/api/v1/books/{$freeBook->slug}/download-free")
            ->assertOk();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.99'])
        ->get("/api/v1/books/{$freeBook->slug}/download-free")
        ->assertStatus(429);

    // 2. Per-IP download limit (10/min) triggers on guest requests from same IP
    for ($i = 1; $i <= 10; $i++) {
        $this->app['auth']->forgetGuards();
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
            ->get("/books/{$freeBook->slug}/download-free")
            ->assertOk();
    }

    $this->app['auth']->forgetGuards();
    $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
        ->get("/books/{$freeBook->slug}/download-free")
        ->assertStatus(429);
});
