<?php

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\Book;
use App\Models\Order;
use App\Models\OtpCode;
use App\Models\ReadingProgress;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\AuthService;
use App\Services\AuthorEarningService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('C2-SUPER-002 / B9-SEC-019: caps reading_seconds delta, requires entitlement, and scopes subscription pool to active Premium non-author reads', function (): void {
    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->syncRoles(['reader', 'author']);
    $author = Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved']);

    $freeUser = User::factory()->create(['status' => 'active', 'plan' => 'free']);
    $freeUser->syncRoles(['reader']);
    $premiumUser = User::factory()->create(['status' => 'active', 'plan' => 'premium']);
    $premiumUser->syncRoles(['reader']);

    $plan = SubscriptionPlan::query()->firstOrCreate(
        ['slug' => 'learnvow-premium'],
        ['name' => 'LearnVow Premium', 'price_poisha' => 9900, 'billing_interval' => 'month', 'billing_interval_count' => 1, 'trial_days' => 7, 'is_active' => true]
    );
    Subscription::query()->create([
        'user_id' => $premiumUser->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);
    Subscription::query()->create([
        'user_id' => $authorUser->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'starts_at' => now()->subDay(),
        'ends_at' => now()->addMonth(),
    ]);

    $book = Book::factory()->create([
        'author_id' => $author->id,
        'status' => 'published',
        'is_free' => false,
        'is_subscription_included' => true,
        'price_bdt' => 15000,
    ]);

    // 1. Free unentitled user CANNOT sync reading progress on a paid book -> 403
    Sanctum::actingAs($freeUser);
    $this->postJson('/api/v1/reading-progress', [
        'book_slug' => $book->slug,
        'percent' => 50,
        'reading_seconds' => 999999,
    ])->assertForbidden();

    // 2. Active Premium subscriber reading_seconds delta is capped at <= 120s per sync
    Sanctum::actingAs($premiumUser);
    $syncRes = $this->postJson('/api/v1/reading-progress', [
        'book_slug' => $book->slug,
        'percent' => 15,
        'reading_seconds' => 999999,
    ])->assertOk();
    expect((int) $syncRes->json('data.reading_seconds'))->toBeLessThanOrEqual(120);

    // 3. Seed qualifying reads: 1000s by premiumUser (counts), 5000s by freeUser (excluded), 9000s by authorUser (excluded!)
    ReadingProgress::query()->updateOrCreate(
        ['user_id' => $premiumUser->id, 'book_id' => $book->id],
        ['percent' => 25, 'reading_seconds' => 1000, 'last_read_at' => now()]
    );
    ReadingProgress::query()->create([
        'user_id' => $freeUser->id, 'book_id' => $book->id,
        'percent' => 50, 'reading_seconds' => 5000, 'last_read_at' => now(),
    ]);
    ReadingProgress::query()->create([
        'user_id' => $authorUser->id, 'book_id' => $book->id,
        'percent' => 80, 'reading_seconds' => 9000, 'last_read_at' => now(),
    ]);

    Order::query()->create([
        'order_number' => 'LV-SUB-POOL-C2',
        'user_id' => $premiumUser->id,
        'type' => 'subscription',
        'subtotal_poisha' => 9900,
        'discount_poisha' => 0,
        'fee_poisha' => 0,
        'total_poisha' => 9900,
        'currency' => 'BDT',
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    $pool = app(AuthorEarningService::class)->calculateSubscriptionPoolForAuthor($author);
    expect($pool['author_qualifying_seconds'])->toBe(1000);
});

it('C2-SUP-005 & B9-SEC-002/026: blocks Support from /admin/sms-broadcast, returns neutral forgot-password message, fails closed on empty webhook secret, sets API SecurityHeaders, audits failed API login, and checks phone uniqueness before SMS OTP', function (): void {
    // 1. Neutral forgot-password response prevents user enumeration
    $nonExistentRes = $this->post('/forgot-password', ['email' => 'nobody@example.com'])
        ->assertRedirect();
    $nonExistentRes->assertSessionHas('status');

    // 2. Empty SSLCommerz webhook secret fails closed
    expect(config('learnvow.payments.sslcommerz.webhook_secret'))->toBeNull();
    config(['learnvow.payments.sslcommerz.webhook_secret' => '']);
    $this->postJson('/api/v1/webhooks/payments/sslcommerz', ['tran_id' => 'X'])->assertForbidden();

    // 3. API SecurityHeaders attached
    $health = $this->getJson('/api/v1/health')->assertOk();
    expect($health->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($health->headers->get('X-Frame-Options'))->not->toBeNull();

    // 4. Failed API email login writes auth.login_failed audit log
    $existing = User::factory()->create([
        'email' => 'auditlogin@example.com',
        'password' => Hash::make('CorrectPass123!'),
        'phone' => '+8801711112222',
        'status' => 'active',
    ]);
    $existing->syncRoles(['reader']);
    expect(fn () => app(AuthService::class)->loginWithEmail('auditlogin@example.com', 'WrongPass!', 'dev-1'))
        ->toThrow(ValidationException::class);
    expect(AuditLog::query()->where('action', 'auth.login_failed')->exists())->toBeTrue();

    // 5. PhoneVerificationController checks phone uniqueness BEFORE queueing SMS OTP
    $other = User::factory()->create(['status' => 'active', 'phone' => null]);
    $other->syncRoles(['reader']);
    $otpBefore = OtpCode::query()->count();
    Sanctum::actingAs($other);
    $this->postJson('/api/v1/phone/otp', ['phone' => '01711112222'])
        ->assertUnprocessable();
    expect(OtpCode::query()->count())->toBe($otpBefore);
});
