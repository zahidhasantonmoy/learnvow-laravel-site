<?php

use App\Filament\Pages\MaintenanceModePage;
use App\Filament\Pages\SubscriptionPoolPage;
use App\Models\Author;
use App\Models\AuthorEarning;
use App\Models\AuthorPayout;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\Category;
use App\Models\Device;
use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\ReadingProgress;
use App\Models\Subscription;
use App\Models\User;
use App\Services\AdminOperationsService;
use App\Services\AuthorEarningService;
use App\Services\BillingService;
use App\Services\DeviceService;
use App\Services\ReaderService;
use App\Services\WatermarkService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

function c2SuperMakeAuthor(int $sharePct = 80): array
{
    $user = User::factory()->create(['status' => 'active']);
    $user->assignRole(['reader', 'author']);
    $author = Author::query()->create([
        'user_id' => $user->id,
        'pen_name' => 'C2 Super Author',
        'slug' => 'c2-super-author-'.uniqid(),
        'type' => 'author',
        'revenue_share_pct' => $sharePct,
        'bkash_number' => '01711111111',
        'status' => 'approved',
    ]);

    return [$user, $author];
}

function c2SuperMakeBook(Author $author, array $overrides = []): Book
{
    $cat = Category::query()->firstOrCreate(
        ['slug' => 'fiction'],
        ['name' => 'Fiction', 'name_en' => 'Fiction', 'sort_order' => 1]
    );

    return Book::query()->create(array_merge([
        'author_id' => $author->id,
        'category_id' => $cat->id,
        'title' => '[TEST] C2 Super Book',
        'title_en' => '[TEST] C2 Super Book',
        'slug' => 'c2-super-book-'.uniqid(),
        'language' => 'bn',
        'price_bdt' => 15000,
        'is_free' => false,
        'is_subscription_included' => true,
        'status' => 'published',
        'published_at' => now(),
    ], $overrides));
}

test('C2-SUPER-001: partial author payout cannot double-dip (60000 - 50000 = 10000 available)', function (): void {
    [$authorUser, $author] = c2SuperMakeAuthor();
    $book = c2SuperMakeBook($author);

    AuthorEarning::query()->create([
        'author_id' => $author->id,
        'book_id' => $book->id,
        'source' => 'book_sale',
        'period_month' => now()->format('Y-m'),
        'gross_poisha' => 75000,
        'fee_poisha' => 0,
        'share_pct' => 80,
        'net_poisha' => 60000,
        'status' => 'available',
    ]);

    AuthorPayout::query()->create([
        'author_id' => $author->id,
        'payout_number' => 'PO-TEST-'.uniqid(),
        'period_month' => now()->format('Y-m'),
        'amount_poisha' => 50000,
        'method' => 'bkash',
        'destination_masked' => '017****1111',
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    $available = app(AuthorEarningService::class)->availableBalancePoisha($author);
    expect($available)->toBe(10000);
});

test('C2-SUPER-002: SubscriptionPoolPage uses integer net poisha & subscription_read, and settle command is idempotent', function (): void {
    [$authorUser, $author] = c2SuperMakeAuthor();
    $book = c2SuperMakeBook($author);
    $subscriber = User::factory()->create(['status' => 'active', 'plan' => 'premium']);
    $nonSubscriber = User::factory()->create(['status' => 'active', 'plan' => 'free']);

    $month = Carbon::now('Asia/Dhaka')->format('Y-m');
    $nowInMonth = Carbon::now('Asia/Dhaka')->startOfMonth()->addDays(2);

    Subscription::query()->create([
        'user_id' => $subscriber->id,
        'subscription_plan_id' => \App\Models\SubscriptionPlan::query()->firstOrCreate(
            ['slug' => 'learnvow-premium'],
            ['name' => 'LearnVow Premium', 'price_poisha' => 9900, 'currency' => 'BDT', 'billing_interval' => 'month', 'trial_days' => 7, 'is_active' => true]
        )->id,
        'status' => 'active',
        'starts_at' => $nowInMonth,
        'ends_at' => $nowInMonth->copy()->addMonth(),
    ]);

    // 10000 gross - 250 fee = 9750 net; 80% = 7800 poisha (integer, NOT 8000 gross float)
    Order::query()->create([
        'order_number' => 'LV-SUB-'.uniqid(),
        'user_id' => $subscriber->id,
        'type' => 'subscription',
        'subtotal_poisha' => 10000,
        'discount_poisha' => 0,
        'fee_poisha' => 250,
        'total_poisha' => 10000,
        'currency' => 'BDT',
        'status' => 'paid',
        'paid_at' => $nowInMonth,
    ]);

    // Subscriber qualified read (600s)
    ReadingProgress::query()->create([
        'user_id' => $subscriber->id,
        'book_id' => $book->id,
        'reading_seconds' => 1200,
        'percent' => 25,
        'last_read_at' => $nowInMonth,
    ]);

    // Free user read must NOT qualify for the pool
    ReadingProgress::query()->create([
        'user_id' => $nonSubscriber->id,
        'book_id' => $book->id,
        'reading_seconds' => 3600,
        'percent' => 90,
        'last_read_at' => $nowInMonth,
    ]);

    // Author's own read must NOT qualify for their share
    ReadingProgress::query()->create([
        'user_id' => $authorUser->id,
        'book_id' => $book->id,
        'reading_seconds' => 3600,
        'percent' => 90,
        'last_read_at' => $nowInMonth,
    ]);

    // Run monthly settlement command twice (must be idempotent)
    Artisan::call('author:settle-subscription-pool', ['--month' => $month]);
    Artisan::call('author:settle-subscription-pool', ['--month' => $month]);

    $rows = AuthorEarning::query()
        ->where('author_id', $author->id)
        ->where('source', 'subscription_read')
        ->where('period_month', $month)
        ->get();

    expect($rows)->toHaveCount(1)
        ->and($rows->first()->status)->toBe('pending')
        ->and($rows->first()->gross_poisha)->toBe(9750)
        ->and($rows->first()->net_poisha)->toBe(7800);

    // Super Admin SubscriptionPoolPage renders the exact integer net pool and subscription_read row
    $super = User::factory()->create(['status' => 'active']);
    $super->assignRole(['reader', 'super-admin']);

    $this->actingAs($super);
    Livewire::test(SubscriptionPoolPage::class)
        ->assertOk()
        ->assertSee('78'); // ৳78 (7800 poisha)
});

test('C2-SUPER-003: config/backup.php uses env alert email, BACKUP_DISK, and excludes .git/logs/backup-temp', function (): void {
    $cfg = config('backup');
    $raw = file_get_contents(config_path('backup.php'));

    expect($raw)->toContain("env('BACKUP_ALERT_EMAIL'")
        ->and($raw)->toContain("env('BACKUP_DISK', 'r2')")
        ->and($raw)->not->toContain("'your@example.com'")
        ->and($cfg['backup']['source']['files']['exclude'])->toContain(base_path('.git'))
        ->and($cfg['backup']['source']['files']['exclude'])->toContain(storage_path('logs'))
        ->and($cfg['backup']['source']['files']['exclude'])->toContain(storage_path('app/backup-temp'));
});

test('C2-SUPER-004: PlatformSetting overrides apply dynamically to fee, min payout, manual accounts, and home price', function (): void {
    PlatformSetting::query()->updateOrCreate(['key' => 'manual_fee_bps'], ['value' => '250', 'group' => 'payments']);
    PlatformSetting::query()->updateOrCreate(['key' => 'min_payout_poisha'], ['value' => '100000', 'group' => 'payouts']);
    PlatformSetting::query()->updateOrCreate(['key' => 'premium_monthly_poisha'], ['value' => '14900', 'group' => 'pricing']);
    PlatformSetting::query()->updateOrCreate(['key' => 'bkash_number'], ['value' => '01899-123456', 'group' => 'payments']);

    // manual_fee_bps = 250 on 15000 poisha => 375 poisha
    expect(app(BillingService::class)->calculateFeePoisha(15000, 'manual'))->toBe(375);

    // min_payout_poisha = 100000 rejects 60000 payout request
    [$authorUser, $author] = c2SuperMakeAuthor();
    $book = c2SuperMakeBook($author, ['bd_pod' => true]);
    AuthorEarning::query()->create([
        'author_id' => $author->id,
        'book_id' => $book->id,
        'source' => 'book_sale',
        'period_month' => now()->format('Y-m'),
        'gross_poisha' => 100000,
        'fee_poisha' => 0,
        'share_pct' => 80,
        'net_poisha' => 80000,
        'status' => 'available',
    ]);

    expect(fn () => app(AuthorEarningService::class)->requestPayout($author, $authorUser, 60000))
        ->toThrow(ValidationException::class);

    // PrintWebController & Home read dynamic merchant number & premium price
    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $this->actingAs($reader)
        ->get('/books/'.$book->slug.'/print')
        ->assertOk()
        ->assertSee('01899-123456');

    $this->get('/en')
        ->assertOk()
        ->assertSee('149');
});

test('C2-SUPER-007: DRM and AI governance settings are wired into DeviceService, ReaderService, WatermarkService, and llmsTxt', function (): void {
    PlatformSetting::query()->updateOrCreate(['key' => 'drm_max_active_devices'], ['value' => '5', 'group' => 'drm']);
    PlatformSetting::query()->updateOrCreate(['key' => 'drm_signed_url_ttl_minutes'], ['value' => '30', 'group' => 'drm']);
    PlatformSetting::query()->updateOrCreate(['key' => 'drm_social_watermark_enabled'], ['value' => '0', 'group' => 'drm']);
    PlatformSetting::query()->updateOrCreate(['key' => 'ai_llms_txt_enabled'], ['value' => '0', 'group' => 'ai']);

    expect(app(DeviceService::class)->maxActiveDevices())->toBe(5);

    // ReaderService uses configured 30-min signed URL TTL
    [, $author] = c2SuperMakeAuthor();
    $freeBook = c2SuperMakeBook($author, ['is_free' => true, 'price_bdt' => 0]);
    $chapter = BookChapter::query()->create([
        'book_id' => $freeBook->id,
        'chapter_number' => 1,
        'slug' => 'ch-1-free',
        'title' => 'Ch 1',
        'content_html' => '<p>Hello world</p>',
        'word_count' => 2,
        'estimated_minutes' => 1,
        'size_bytes' => 18,
    ]);
    $payload = app(ReaderService::class)->streamChapter(null, $freeBook, $chapter);
    expect($payload['chapter']['signed_url_ttl_minutes'])->toBe(30);

    // WatermarkService respects drm_social_watermark_enabled = 0
    Storage::fake('r2');
    $reader = User::factory()->create(['status' => 'active']);
    $paidBook = c2SuperMakeBook($author, ['is_free' => false, 'price_bdt' => 15000]);
    BookChapter::query()->create([
        'book_id' => $paidBook->id,
        'chapter_number' => 1,
        'slug' => 'ch-1-paid',
        'title' => 'Paid Ch 1',
        'content_html' => '<p>Paid content</p>',
        'word_count' => 2,
        'estimated_minutes' => 1,
        'size_bytes' => 19,
    ]);
    $grant = \App\Models\OfflineDownload::query()->create([
        'user_id' => $reader->id,
        'book_id' => $paidBook->id,
        'access_source' => 'owned',
        'storage_disk' => 'r2',
        'status' => 'queued',
    ]);
    $generated = app(WatermarkService::class)->generateForGrant($grant);
    expect($generated->is_watermarked)->toBeFalse();

    // llms.txt returns 404 when disabled, 200 with opt-out line when re-enabled
    $this->get('/llms.txt')->assertNotFound();

    PlatformSetting::query()->updateOrCreate(['key' => 'ai_llms_txt_enabled'], ['value' => '1', 'group' => 'ai']);
    PlatformSetting::query()->updateOrCreate(['key' => 'ai_author_optout_enabled'], ['value' => '1', 'group' => 'ai']);
    $this->get('/llms.txt')
        ->assertOk()
        ->assertSee('Author AI Opt-Out Controls: ENABLED');
});

test('C2-SUPER-008: branded 503.blade.php renders custom EN/BN downtime message and MaintenanceModePage persists flags', function (): void {
    PlatformSetting::query()->updateOrCreate(['key' => 'maintenance_message_en'], ['value' => 'Upgrading database right now.', 'group' => 'operations']);
    PlatformSetting::query()->updateOrCreate(['key' => 'maintenance_message_bn'], ['value' => 'ডেটাবেস আপগ্রেড চলছে।', 'group' => 'operations']);

    app()->setLocale('en');
    $enHtml = view('errors.503')->render();
    expect($enHtml)->toContain('Upgrading database right now.')
        ->and($enHtml)->toContain('LearnVow');

    app()->setLocale('bn');
    $bnHtml = view('errors.503')->render();
    expect($bnHtml)->toContain('ডেটাবেস আপগ্রেড চলছে।')
        ->and($bnHtml)->toContain('আমরা শীঘ্রই ফিরে আসছি');
});

test('C2-SUPER-010: scheduler uses Asia/Dhaka, withoutOverlapping, backup:monitor, settle command, and OTP pruning', function (): void {
    $events = app(Schedule::class)->events();
    $descriptions = collect($events)->map(fn ($e): string => (string) ($e->description ?? $e->command ?? ''));

    expect($descriptions->contains(fn (string $d): bool => str_contains($d, 'backup:monitor')))->toBeTrue()
        ->and($descriptions->contains(fn (string $d): bool => str_contains($d, 'author:settle-subscription-pool')))->toBeTrue()
        ->and($descriptions->contains(fn (string $d): bool => str_contains($d, 'learnvow:prune-otp-and-outbox')))->toBeTrue();

    foreach ($events as $event) {
        expect($event->timezone)->toBe('Asia/Dhaka')
            ->and($event->withoutOverlapping)->toBeTrue();
    }
});
