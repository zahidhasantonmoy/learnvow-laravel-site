<?php

use App\Filament\PrintPartner\Resources\AssignedPrintOrderResource;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\AuthorEarning;
use App\Models\AuthorPayout;
use App\Models\Book;
use App\Models\BookFile;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PlatformSetting;
use App\Models\PrintOrder;
use App\Models\ReadingProgress;
use App\Models\Report;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\AdminAnalyticsService;
use App\Services\AdminOperationsService;
use App\Services\AuthorEarningService;
use App\Services\BillingService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    User::role('super-admin')->first()?->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
});

function makeUserWithRole(string $role, array $overrides = []): User
{
    $defaults = [
        'status' => 'active',
    ];

    if (in_array($role, ['admin', 'super-admin', 'support'], true) && ! array_key_exists('app_authentication_secret', $overrides)) {
        $defaults['app_authentication_secret'] = 'JBSWY3DPEHPK3PXP';
    }

    $user = User::factory()->create(array_merge($defaults, $overrides));

    $user->syncRoles([$role]);

    return $user;
}

it('allows Admin to access all Admin operational queues while blocking Super Admin-only screens and exports', function (): void {
    $admin = makeUserWithRole('admin', ['name' => 'Ops Admin']);

    foreach ([
        '/admin',
        '/admin/books',
        '/admin/authors',
        '/admin/payments',
        '/admin/orders',
        '/admin/print-orders',
        '/admin/coupons',
        '/admin/categories',
        '/admin/banners',
        '/admin/pages',
        '/admin/readers',
        '/admin/reports',
        '/admin/reviews',
        '/admin/support-tickets',
        '/admin/author-payouts',
    ] as $allowedUrl) {
        $this->actingAs($admin, 'web')
            ->get($allowedUrl)
            ->assertOk();
    }

    foreach ([
        '/admin/settings',
        '/admin/audit-logs',
        '/admin/users',
        '/admin/roles',
        '/admin/devices',
        '/admin/exports/orders',
        '/admin/exports/payouts',
        '/print-partner/assigned-print-orders',
    ] as $forbiddenUrl) {
        $this->actingAs($admin, 'web')
            ->get($forbiddenUrl)
            ->assertForbidden();
    }
});

it('blocks Admin at the service and policy layer from modifying settings/prices or approving payouts', function (): void {
    $admin = makeUserWithRole('admin');
    $authorUser = makeUserWithRole('reader');
    $authorUser->assignRole('author');
    $author = Author::factory()->create([
        'user_id' => $authorUser->id,
        'status' => 'approved',
        'bkash_number' => '01711000099',
    ]);

    AuthorEarning::query()->create([
        'author_id' => $author->id,
        'source' => 'sale',
        'period_month' => '2026-11',
        'gross_poisha' => 100000,
        'fee_poisha' => 0,
        'share_pct' => 80,
        'net_poisha' => 80000,
        'status' => 'available',
    ]);

    $payout = app(AuthorEarningService::class)->requestPayout($author, $authorUser, 80000);

    expect(fn () => app(AdminOperationsService::class)->updateSettings($admin, [
        'premium_monthly_poisha' => 14900,
        'default_author_share_pct' => 75,
    ]))->toThrow(AuthorizationException::class);

    expect(fn () => app(AuthorEarningService::class)->approvePayout($payout, $admin, 'Trying as admin'))
        ->toThrow(AuthorizationException::class);

    expect($payout->fresh()->status)->toBe('requested');
    expect(PlatformSetting::query()->count())->toBe(0);
});

it('limits Support role strictly to reports, reviews, and support conversations while blocking payments, orders, payouts, settings, and users', function (): void {
    $support = makeUserWithRole('support', ['name' => 'Support Agent']);

    foreach ([
        '/admin/reports',
        '/admin/reviews',
        '/admin/support-tickets',
    ] as $allowedUrl) {
        $this->actingAs($support, 'web')
            ->get($allowedUrl)
            ->assertOk();
    }

    foreach ([
        '/admin/payments',
        '/admin/orders',
        '/admin/author-payouts',
        '/admin/settings',
        '/admin/audit-logs',
        '/admin/users',
        '/admin/readers',
        '/admin/roles',
        '/admin/devices',
        '/admin/exports/orders',
        '/admin/exports/payouts',
        '/admin/coupons',
        '/admin/print-orders',
        '/admin/books',
        '/admin/authors',
    ] as $forbiddenUrl) {
        $this->actingAs($support, 'web')
            ->get($forbiddenUrl)
            ->assertForbidden();
    }
});

it('allows Support to hide/unhide reported books, moderate reviews, and reply to support tickets with full audit_logs', function (): void {
    $support = makeUserWithRole('support', ['name' => 'Mod Support']);
    $reader = makeUserWithRole('reader');
    $book = Book::factory()->create(['status' => 'published']);
    $review = Review::factory()->create([
        'book_id' => $book->id,
        'user_id' => $reader->id,
        'status' => 'published',
    ]);

    $report = Report::factory()->create([
        'reporter_id' => $reader->id,
        'reportable_type' => Book::class,
        'reportable_id' => $book->id,
        'reason' => 'copyright',
        'status' => 'open',
        'sla_due_at' => now()->addHours(24),
    ]);

    $ticket = SupportTicket::factory()->create([
        'user_id' => $reader->id,
        'status' => 'open',
    ]);

    $ops = app(AdminOperationsService::class);

    // 1. Hide reported book pending review
    $handled = $ops->handleReport($report, $support, 'hide_book', 'Temporarily hidden pending copyright verification');
    expect($handled->status)->toBe('action_taken');
    expect($handled->reviewed_by)->toBe($support->id);
    expect($book->fresh()->status)->toBe('taken_down');

    // 2. Restore / unhide book after verification
    $restored = $ops->handleReport($report->fresh(), $support, 'unhide_book', 'Rights confirmed; restoring book');
    expect($restored->status)->toBe('resolved');
    expect($book->fresh()->status)->toBe('published');

    // 3. Moderate review
    $moderated = $ops->moderateReview($review, $support, 'hidden', 'Contains abusive language');
    expect($moderated->status)->toBe('hidden');

    // 4. Reply to support ticket
    $reply = $ops->replyToSupportTicket($ticket, $support, 'We checked your account and restored access.', 'replied');
    expect($reply->sender_id)->toBe($support->id);
    expect($reply->sender_role)->toBe('support');
    expect($ticket->fresh()->status)->toBe('replied');
    expect($ticket->fresh()->last_replied_by)->toBe($support->id);

    // Every single action wrote to audit_logs
    foreach (['book.hidden', 'report.hide_book', 'book.unhidden', 'report.unhide_book', 'review.moderated', 'support.replied'] as $expectedAction) {
        expect(AuditLog::query()->where('action', $expectedAction)->where('actor_id', $support->id)->exists())
            ->toBeTrue("Missing audit_logs row for action [{$expectedAction}]");
    }
});

it('blocks Print Partner from the Admin panel and isolates their /print-partner panel strictly to their own assigned print orders', function (): void {
    $partnerA = makeUserWithRole('print-partner', ['name' => 'Dhaka Print Press']);
    $partnerB = makeUserWithRole('print-partner', ['name' => 'Chattogram Print Hub']);
    $buyer = makeUserWithRole('reader');
    $bookA = Book::factory()->create(['title' => 'Alpha Print Book']);
    $bookB = Book::factory()->create(['title' => 'Beta Confidential Book']);
    $bookUnassigned = Book::factory()->create(['title' => 'Unassigned Print Book']);

    $orderA = Order::factory()->create(['user_id' => $buyer->id, 'order_number' => 'LV-PRT-ALPHA', 'type' => 'print', 'status' => 'paid']);
    $orderB = Order::factory()->create(['user_id' => $buyer->id, 'order_number' => 'LV-PRT-BETA', 'type' => 'print', 'status' => 'paid']);
    $orderUnassigned = Order::factory()->create(['user_id' => $buyer->id, 'order_number' => 'LV-PRT-UNASSIGNED', 'type' => 'print', 'status' => 'paid']);

    $printOrderA = PrintOrder::factory()->create([
        'order_id' => $orderA->id,
        'user_id' => $buyer->id,
        'book_id' => $bookA->id,
        'assigned_partner_id' => $partnerA->id,
        'status' => 'received',
    ]);
    $printOrderB = PrintOrder::factory()->create([
        'order_id' => $orderB->id,
        'user_id' => $buyer->id,
        'book_id' => $bookB->id,
        'assigned_partner_id' => $partnerB->id,
        'status' => 'received',
    ]);
    $printOrderUnassigned = PrintOrder::factory()->create([
        'order_id' => $orderUnassigned->id,
        'user_id' => $buyer->id,
        'book_id' => $bookUnassigned->id,
        'assigned_partner_id' => null,
        'status' => 'pending',
    ]);

    // Blocked from /admin completely
    $this->actingAs($partnerA, 'web')
        ->get('/admin')
        ->assertForbidden();

    $this->actingAs($partnerA, 'web')
        ->get('/admin/payments')
        ->assertForbidden();

    // Allowed into separate /print-partner panel and sees ONLY their own order
    $response = $this->actingAs($partnerA, 'web')
        ->get('/print-partner/assigned-print-orders');

    $response->assertOk()
        ->assertSee('LV-PRT-ALPHA')
        ->assertDontSee('LV-PRT-BETA')
        ->assertDontSee('LV-PRT-UNASSIGNED');

    // Eloquent query scope strictly isolates Partner A's records
    $scopedIds = AssignedPrintOrderResource::getEloquentQuery()->pluck('id')->all();
    expect($scopedIds)->toBe([$printOrderA->id]);
    expect($scopedIds)->not->toContain($printOrderB->id);
    expect($scopedIds)->not->toContain($printOrderUnassigned->id);
});

it('runs Print Partner fulfillment pipeline with tracking notes and blocks cross-partner updates while writing audit_logs', function (): void {
    $admin = makeUserWithRole('admin');
    $partnerA = makeUserWithRole('print-partner', ['name' => 'Partner A']);
    $partnerB = makeUserWithRole('print-partner', ['name' => 'Partner B']);
    $buyer = makeUserWithRole('reader');
    $book = Book::factory()->create();
    $order = Order::factory()->create(['user_id' => $buyer->id, 'type' => 'print', 'status' => 'paid']);

    $printOrder = PrintOrder::factory()->create([
        'order_id' => $order->id,
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'assigned_partner_id' => null,
        'status' => 'pending',
    ]);

    $ops = app(AdminOperationsService::class);

    // Admin assigns order to Partner A -> transitions pending -> received + audit log
    $assigned = $ops->assignPrintPartner($printOrder, $admin, $partnerA->id);
    expect($assigned->assigned_partner_id)->toBe($partnerA->id);
    expect($assigned->status)->toBe('received');

    // Partner B is blocked from updating Partner A's order
    expect(fn () => $ops->updatePrintOrderStatus($assigned, $partnerB, 'printing'))
        ->toThrow(AuthorizationException::class);

    // Partner A steps through printing -> shipped -> delivered with tracking notes
    $printing = $ops->updatePrintOrderStatus($assigned, $partnerA, 'printing', null, null, 'Plates ready, printing 50 copies');
    expect($printing->status)->toBe('printing');
    expect($printing->tracking_notes)->toBe('Plates ready, printing 50 copies');

    $shipped = $ops->updatePrintOrderStatus($printing, $partnerA, 'shipped', 'STDF-88412', 'Steadfast', 'Picked up from Mirpur hub');
    expect($shipped->status)->toBe('shipped');
    expect($shipped->tracking_number)->toBe('STDF-88412');
    expect($shipped->courier)->toBe('Steadfast');
    expect($shipped->shipped_at)->not->toBeNull();

    $delivered = $ops->updatePrintOrderStatus($shipped, $partnerA, 'delivered', 'STDF-88412', 'Steadfast', 'Signed by recipient');
    expect($delivered->status)->toBe('delivered');
    expect($delivered->delivered_at)->not->toBeNull();

    expect(AuditLog::query()->where('action', 'print_order.assigned')->where('actor_id', $admin->id)->exists())->toBeTrue();
    expect(AuditLog::query()->where('action', 'print_order.status_updated')->where('actor_id', $partnerA->id)->count())->toBe(3);
});

it('allows Super Admin to access settings, audit logs, and download audited Excel finance exports', function (): void {
    $superAdmin = User::query()->role('super-admin')->firstOrFail();

    SubscriptionPlan::query()->updateOrCreate(
        ['slug' => 'learnvow-premium'],
        [
            'name' => 'LearnVow Premium',
            'price_poisha' => 9900,
            'currency' => 'BDT',
            'billing_cycle' => 'monthly',
            'trial_days' => 7,
            'is_active' => true,
        ]
    );

    Order::factory()->create([
        'user_id' => $superAdmin->id,
        'type' => 'book',
        'status' => 'paid',
        'subtotal_poisha' => 25000,
        'total_poisha' => 25000,
    ]);

    foreach (['/admin', '/admin/settings', '/admin/audit-logs', '/admin/users', '/admin/roles'] as $url) {
        $this->actingAs($superAdmin, 'web')
            ->get($url)
            ->assertOk();
    }

    // Super Admin updates settings & subscription price -> persisted, plan synced, audited
    $updated = app(AdminOperationsService::class)->updateSettings($superAdmin, [
        'premium_monthly_poisha' => 11900,
        'default_author_share_pct' => 82,
        'manual_fee_bps' => 150,
        'trial_days' => 14,
        'grace_days' => 5,
        'min_payout_poisha' => 60000,
        'bkash_number' => '01799-111111',
        'nagad_number' => '01899-222222',
    ]);

    expect($updated['premium_monthly_poisha'])->toBe(11900);
    expect(SubscriptionPlan::query()->where('slug', 'learnvow-premium')->value('price_poisha'))->toBe(11900);
    expect(SubscriptionPlan::query()->where('slug', 'learnvow-premium')->value('trial_days'))->toBe(14);
    expect(AuditLog::query()->where('action', 'settings.updated')->where('actor_id', $superAdmin->id)->exists())->toBeTrue();

    // Super Admin Excel finance exports (.xlsx)
    $ordersExport = $this->actingAs($superAdmin, 'web')->get('/admin/exports/orders');
    $ordersExport->assertOk();
    expect((string) $ordersExport->headers->get('content-disposition'))->toContain('.xlsx');

    $payoutsExport = $this->actingAs($superAdmin, 'web')->get('/admin/exports/payouts');
    $payoutsExport->assertOk();
    expect((string) $payoutsExport->headers->get('content-disposition'))->toContain('.xlsx');

    expect(AuditLog::query()->where('action', 'finance.exported')->where('actor_id', $superAdmin->id)->count())->toBe(2);
});

it('computes accurate Super Admin executive analytics in integer poisha across revenue channels, active premium, top books, and reading minutes', function (): void {
    $reader1 = makeUserWithRole('reader');
    $reader2 = makeUserWithRole('reader');

    $plan = SubscriptionPlan::query()->updateOrCreate(
        ['slug' => 'learnvow-premium'],
        [
            'name' => 'LearnVow Premium',
            'price_poisha' => 9900,
            'currency' => 'BDT',
            'billing_cycle' => 'monthly',
            'trial_days' => 7,
            'is_active' => true,
        ]
    );

    Subscription::factory()->create([
        'user_id' => $reader1->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'starts_at' => now()->subDays(5),
        'ends_at' => now()->addDays(25),
    ]);

    Order::factory()->create(['user_id' => $reader1->id, 'type' => 'book', 'status' => 'paid', 'subtotal_poisha' => 30000, 'total_poisha' => 30000]);
    Order::factory()->create(['user_id' => $reader2->id, 'type' => 'gift', 'status' => 'paid', 'subtotal_poisha' => 15000, 'total_poisha' => 15000]);
    Order::factory()->create(['user_id' => $reader1->id, 'type' => 'subscription', 'status' => 'paid', 'subtotal_poisha' => 9900, 'total_poisha' => 9900]);
    Order::factory()->create(['user_id' => $reader2->id, 'type' => 'wallet_topup', 'status' => 'paid', 'subtotal_poisha' => 20000, 'total_poisha' => 20000]);
    // Unpaid order MUST NOT count in revenue
    Order::factory()->create(['user_id' => $reader2->id, 'type' => 'book', 'status' => 'pending', 'subtotal_poisha' => 99900, 'total_poisha' => 99900]);

    $topBook = Book::factory()->create(['title' => 'Most Read Bangla Classic', 'status' => 'published', 'reads_count' => 450]);
    $secondBook = Book::factory()->create(['title' => 'Second Book', 'status' => 'published', 'reads_count' => 120]);

    ReadingProgress::query()->create([
        'user_id' => $reader1->id,
        'book_id' => $topBook->id,
        'percent' => 45,
        'reading_seconds' => 3600,
    ]);
    ReadingProgress::query()->create([
        'user_id' => $reader2->id,
        'book_id' => $secondBook->id,
        'percent' => 20,
        'reading_seconds' => 1800,
    ]);

    $metrics = app(AdminAnalyticsService::class)->summary();

    expect($metrics['active_premium_count'])->toBe(1);
    expect($metrics['revenue_by_channel']['book_sales_poisha'])->toBe(45000);
    expect($metrics['revenue_by_channel']['subscription_poisha'])->toBe(9900);
    expect($metrics['revenue_by_channel']['topup_poisha'])->toBe(20000);
    expect($metrics['revenue_by_channel']['total_poisha'])->toBe(74900);
    expect($metrics['total_reading_minutes'])->toBe(90);
    expect($metrics['top_books']->first()->id)->toBe($topBook->id);
});

it('enforces per-book coupon scoping and keeps private EPUB storage paths hidden in the Admin book metadata preview', function (): void {
    $buyer = makeUserWithRole('reader');
    $bookA = Book::factory()->create(['status' => 'published', 'is_free' => false, 'price_bdt' => 20000]);
    $bookB = Book::factory()->create(['status' => 'published', 'is_free' => false, 'price_bdt' => 20000]);

    BookFile::factory()->create([
        'book_id' => $bookA->id,
        'type' => 'epub',
        'disk' => 'r2',
        'storage_path' => 'private/super-secret-path/book-a-raw.epub',
        'mime_type' => 'application/epub+zip',
        'size_bytes' => 204800,
        'is_active' => true,
    ]);

    Coupon::query()->create([
        'code' => 'ONLYBOOKA',
        'type' => 'percent',
        'value' => 25,
        'book_id' => $bookA->id,
        'min_order_poisha' => 0,
        'per_user_limit' => 2,
        'is_active' => true,
    ]);

    $billing = app(BillingService::class);

    // Valid on Book A -> 25% off 20000 = 5000 discount -> total 15000 poisha
    $orderA = $billing->createBookOrder($buyer, $bookA, 'manual', 'ONLYBOOKA');
    expect($orderA->discount_poisha)->toBe(5000);
    expect($orderA->total_poisha)->toBe(15000);

    // Rejected on Book B because coupon is scoped to Book A
    expect(fn () => $billing->createBookOrder($buyer, $bookB, 'manual', 'ONLYBOOKA'))
        ->toThrow(ValidationException::class);

    // Rendered book preview modal MUST show file metadata while NEVER exposing storage_path
    $bookA->load(['author', 'category', 'files']);
    $html = view('filament.modals.book-preview', [
        'book' => $bookA,
        'files' => $bookA->files,
        'chapterCount' => 0,
    ])->render();

    expect($html)
        ->toContain('application/epub+zip')
        ->toContain('200.0 KB')
        ->not->toContain('private/super-secret-path/book-a-raw.epub');
});
