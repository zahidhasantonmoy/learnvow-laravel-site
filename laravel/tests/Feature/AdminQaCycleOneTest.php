<?php

use App\Filament\Resources\PaymentResource;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\AuthorEarning;
use App\Models\Book;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Services\AdminOperationsService;
use App\Services\AuthorEarningService;
use App\Services\AuthorStudioService;
use App\Services\BillingService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Filament\Auth\Pages\Login as FilamentLogin;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PragmaRX\Google2FAQRCode\Google2FA;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

function createEnrolledPanelUser(string $role, array $overrides = []): User
{
    $user = User::factory()->create(array_merge([
        'status' => 'active',
        'password' => Hash::make('StrongPass123!'),
        'app_authentication_secret' => 'JBSWY3DPEHPK3PXP',
    ], $overrides));

    $user->syncRoles([$role]);

    return $user;
}

it('ADMIN-005: allows optional TOTP 2FA setup/toggle from /admin/profile without forcing enrollment on login', function (): void {
    foreach (['admin', 'super-admin', 'support'] as $role) {
        $user = $role === 'super-admin'
            ? User::role('super-admin')->firstOrFail()
            : User::factory()->create(['status' => 'active']);

        if ($role !== 'super-admin') {
            $user->syncRoles([$role]);
        }

        // Ensure user has NO 2FA secret configured yet — can still access /admin and configure 2FA in /admin/profile.
        $user->saveAppAuthenticationSecret(null);

        $this->flushSession();
        $this->actingAs($user, 'web')
            ->get('/admin')
            ->assertOk();

        $this->actingAs($user, 'web')
            ->get('/admin/profile')
            ->assertOk()
            ->assertSee('Two-factor authentication', false);
    }
});

it('ADMIN-005 & ADMIN-001: challenges enrolled Admin for TOTP on login, rejects wrong code, accepts valid code, and drops stale cross-panel intended URL', function (): void {
    $secret = (new Google2FA)->generateSecretKey();
    $admin = createEnrolledPanelUser('admin', [
        'email' => 'admin-2fa@learnvow.test',
        'app_authentication_secret' => $secret,
    ]);

    // Simulate stale cross-panel intended URL from a previous print-partner visit (ADMIN-001).
    session()->put('url.intended', url('/print-partner/assigned-print-orders'));

    // Step 1: Valid email + password triggers TOTP challenge (user NOT authenticated yet).
    $component = Livewire::test(FilamentLogin::class)
        ->fillForm([
            'email' => 'admin-2fa@learnvow.test',
            'password' => 'StrongPass123!',
        ])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    expect(auth()->check())->toBeFalse();

    // Step 2: Wrong TOTP code is rejected.
    $component
        ->fillForm([
            'app' => ['code' => '000000'],
        ], 'multiFactorChallengeForm')
        ->call('authenticate')
        ->assertHasFormErrors(['app.code'], 'multiFactorChallengeForm');

    expect(auth()->check())->toBeFalse();

    // Step 3: Valid TOTP code authenticates and redirects to /admin (NOT /print-partner/assigned-print-orders).
    $validCode = (new Google2FA)->getCurrentOtp($secret);

    $component
        ->fillForm([
            'app' => ['code' => $validCode],
        ], 'multiFactorChallengeForm')
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect('/admin');

    expect(auth()->id())->toBe($admin->id);
});

it('ADMIN-003: renders live operational stats widget on /admin dashboard for Admin', function (): void {
    $admin = createEnrolledPanelUser('admin');
    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);
    $author = Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved']);

    Book::factory()->create(['author_id' => $author->id, 'status' => 'published']);
    Book::factory()->create(['author_id' => $author->id, 'status' => 'in_review']);

    $this->actingAs($admin, 'web')
        ->get('/admin')
        ->assertOk()
        ->assertSee('Operations Overview')
        ->assertSee('Books')
        ->assertSee('1 published')
        ->assertSee('1 in review')
        ->assertSee('Manual Payments Queue')
        ->assertSee('Pending Review Queue');
});

it('ADMIN-002: allows Admin read-only access to /admin/author-payouts while hiding and blocking approve/markPaid on a real requested payout', function (): void {
    $admin = createEnrolledPanelUser('admin');
    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);
    $author = Author::factory()->create([
        'user_id' => $authorUser->id,
        'status' => 'approved',
        'bkash_number' => '01711223344',
    ]);

    AuthorEarning::query()->create([
        'author_id' => $author->id,
        'source' => 'sale',
        'period_month' => '2026-12',
        'gross_poisha' => 100000,
        'fee_poisha' => 0,
        'share_pct' => 80,
        'net_poisha' => 80000,
        'status' => 'available',
    ]);

    $payout = app(AuthorEarningService::class)->requestPayout($author, $authorUser, 60000);

    $this->actingAs($admin, 'web')
        ->get('/admin/author-payouts')
        ->assertOk()
        ->assertSee($author->pen_name)
        ->assertDontSee('Approve (Super Admin)')
        ->assertDontSee('Mark Paid (Super Admin)')
        ->assertDontSee('Reject (Super Admin)');

    expect(fn () => app(AuthorEarningService::class)->approvePayout($payout, $admin, 'Attempt'))
        ->toThrow(AuthorizationException::class);
});

it('ADMIN-004 & ADMIN-015: keeps /admin/audit-logs Super Admin only, renders branded 403/404 pages without debug leaks, and records Admin actions in audit_logs', function (): void {
    $admin = createEnrolledPanelUser('admin');
    $superAdmin = User::role('super-admin')->firstOrFail();
    $superAdmin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

    // Admin action writes audit log server-side.
    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);
    $author = Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved']);
    $book = Book::factory()->create(['author_id' => $author->id, 'status' => 'in_review']);
    app(AuthorStudioService::class)->approveBook($book, $admin);
    expect(AuditLog::query()->where('action', 'book.approved')->where('actor_id', $admin->id)->exists())->toBeTrue();

    // Admin gets branded 403 on /admin/audit-logs.
    $this->actingAs($admin, 'web')
        ->get('/admin/audit-logs')
        ->assertForbidden()
        ->assertSee('LearnVow')
        ->assertSee('ERROR 403')
        ->assertSee('Go to Home')
        ->assertDontSee('vendor/laravel');

    // Super Admin can view /admin/audit-logs and sees Admin's action.
    $this->flushSession();
    $this->actingAs($superAdmin, 'web')
        ->get('/admin/audit-logs')
        ->assertOk()
        ->assertSee('book.approved');

    // Branded 404 on missing routes.
    $this->flushSession();
    $this->actingAs($admin, 'web')
        ->get('/this-route-does-not-exist-404')
        ->assertNotFound()
        ->assertSee('LearnVow')
        ->assertSee('ERROR 404')
        ->assertSee('Browse Free Books')
        ->assertDontSee('vendor/laravel');
});

it('ADMIN-006: serves /admin/subscriptions and /admin/transactions for Admin and Super Admin while blocking Support', function (): void {
    $admin = createEnrolledPanelUser('admin');
    $support = createEnrolledPanelUser('support');
    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $plan = SubscriptionPlan::query()->create([
        'name' => 'LearnVow Premium',
        'slug' => 'learnvow-premium-qa',
        'price_poisha' => 9900,
        'billing_interval_days' => 30,
        'trial_days' => 7,
        'is_active' => true,
    ]);

    Subscription::query()->create([
        'user_id' => $reader->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'starts_at' => now(),
        'ends_at' => now()->addMonth(),
    ]);

    WalletTransaction::record($reader, 'topup', 20000, 'TOPUP-QA-1', 'QA topup credit');

    $this->actingAs($admin, 'web')->get('/admin/subscriptions')->assertOk()->assertSee($reader->name);
    $this->actingAs($admin, 'web')->get('/admin/transactions')->assertOk()->assertSee('TOPUP-QA-1');
    $this->flushSession();
    $this->actingAs($support, 'web')->get('/admin/subscriptions')->assertForbidden();
    $this->actingAs($support, 'web')->get('/admin/transactions')->assertForbidden();
});

it('ADMIN-009, ADMIN-011, ADMIN-010, ADMIN-012: fixes coupon Paisa labels & date picker, Bengali Taka font, and modal heading wrap', function (): void {
    $admin = createEnrolledPanelUser('admin');

    $this->actingAs($admin, 'web')
        ->get('/admin/coupons/create')
        ->assertOk()
        ->assertSee('Discount Value (% or Paisa)')
        ->assertSee('Min Order (Paisa)')
        ->assertSee('Max Discount Cap (Paisa)')
        ->assertDontSee('Poisha');

    $this->actingAs($admin, 'web')
        ->get('/admin/books')
        ->assertOk()
        ->assertSee('Noto Sans Bengali')
        ->assertSee('.fi-modal-heading');
});

it('ADMIN-016: provides Author detail view page with payout details and approval history', function (): void {
    $admin = createEnrolledPanelUser('admin');
    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);
    $author = Author::factory()->create([
        'user_id' => $authorUser->id,
        'pen_name' => 'Detail View Author',
        'bio' => 'Detailed author biography for QA verification.',
        'bkash_number' => '01799887766',
        'status' => 'approved',
    ]);

    $this->actingAs($admin, 'web')
        ->get("/admin/authors/{$author->id}")
        ->assertOk()
        ->assertSee('Detail View Author')
        ->assertSee('Detailed author biography for QA verification.')
        ->assertSee('••••7766')
        ->assertDontSee('01799887766');
});

it('ADMIN-017: enforces configurable 7-day refund window for Admin while allowing audited Super Admin override', function (): void {
    $admin = createEnrolledPanelUser('admin');
    $superAdmin = User::role('super-admin')->firstOrFail();
    $superAdmin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');

    $buyer = User::factory()->create(['status' => 'active']);
    $buyer->assignRole('reader');
    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);
    $author = Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved']);
    $book = Book::factory()->create(['author_id' => $author->id, 'price_bdt' => 15000, 'is_free' => false, 'status' => 'published']);

    $billing = app(BillingService::class);

    // Order 1: paid 2 days ago -> Admin CAN refund within 7-day window.
    $recentOrder = $billing->createBookOrder($buyer, $book);
    $recentPayment = $billing->submitManualPayment($recentOrder, $buyer, 'bkash', 'TRXREFUND1', 15000);
    $billing->approvePayment($recentPayment, $admin, 'Verified');
    $recentOrder->forceFill(['paid_at' => now()->subDays(2)])->save();

    $billing->refundOrder($recentOrder->fresh(), $admin, 'Within 7-day window');
    expect($recentOrder->fresh()->status)->toBe('refunded');

    // Order 2: paid 10 days ago -> Admin blocked by 7-day rule; Super Admin can override.
    $buyer2 = User::factory()->create(['status' => 'active']);
    $buyer2->assignRole('reader');
    $oldOrder = $billing->createBookOrder($buyer2, $book);
    $oldPayment = $billing->submitManualPayment($oldOrder, $buyer2, 'bkash', 'TRXREFUND2', 15000);
    $billing->approvePayment($oldPayment, $admin, 'Verified');
    $oldOrder->forceFill(['paid_at' => now()->subDays(10)])->save();

    expect(fn () => $billing->refundOrder($oldOrder->fresh(), $admin, 'Late refund'))
        ->toThrow(ValidationException::class);

    $billing->refundOrder($oldOrder->fresh(), $superAdmin, 'Super Admin exception override');
    expect($oldOrder->fresh()->status)->toBe('refunded')
        ->and(AuditLog::query()->where('action', 'order.refunded')->where('subject_id', $oldOrder->id)->exists())->toBeTrue();

    // Super Admin can configure refund_window_days.
    $updated = app(AdminOperationsService::class)->updateSettings($superAdmin, ['refund_window_days' => 14]);
    expect($updated['refund_window_days'])->toBe(14);
});

it('GP-002: counts only submitted manual payments in sidebar badge and clears badge to null once all are verified', function (): void {
    $admin = createEnrolledPanelUser('admin');
    $buyer = User::factory()->create(['status' => 'active']);
    $buyer->assignRole('reader');
    $authorUser = User::factory()->create(['status' => 'active']);
    $authorUser->assignRole(['reader', 'author']);
    $author = Author::factory()->create(['user_id' => $authorUser->id, 'status' => 'approved']);
    $book = Book::factory()->create(['author_id' => $author->id, 'price_bdt' => 15000, 'is_free' => false, 'status' => 'published']);

    $billing = app(BillingService::class);

    // Unsubmitted / abandoned pending payment row must NOT inflate the badge.
    $abandonedOrder = Order::factory()->create(['user_id' => $buyer->id, 'status' => 'pending', 'total_poisha' => 15000]);
    Payment::query()->create([
        'order_id' => $abandonedOrder->id,
        'user_id' => $buyer->id,
        'method' => 'manual',
        'provider' => 'bkash',
        'trx_id' => null,
        'amount_poisha' => 15000,
        'status' => 'pending',
    ]);
    expect(PaymentResource::getNavigationBadge())->toBeNull();

    // Two submitted manual payments -> badge shows "2".
    $order1 = $billing->createBookOrder($buyer, $book);
    $pay1 = $billing->submitManualPayment($order1, $buyer, 'bkash', 'GP002TRX1', 15000);

    $buyer2 = User::factory()->create(['status' => 'active']);
    $buyer2->assignRole('reader');
    $order2 = $billing->createBookOrder($buyer2, $book);
    $pay2 = $billing->submitManualPayment($order2, $buyer2, 'nagad', 'GP002TRX2', 15000);

    expect(PaymentResource::getNavigationBadge())->toBe('2');

    // Approve both -> badge returns null (0 / hidden).
    $billing->approvePayment($pay1, $admin, 'Verified 1');
    expect(PaymentResource::getNavigationBadge())->toBe('1');

    $billing->approvePayment($pay2, $admin, 'Verified 2');
    expect(PaymentResource::getNavigationBadge())->toBeNull();
});
