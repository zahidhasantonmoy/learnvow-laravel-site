<?php

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\AuthorEarning;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\Category;
use App\Models\GiftCode;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\SubscriptionEvent;
use App\Models\User;
use App\Models\UserBook;
use App\Models\WalletTransaction;
use App\Services\BillingService;
use App\Services\EntitlementService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;

function createPublishedPaidBook(int $pricePoisha = 19999, bool $subIncluded = true): Book
{
    $author = Author::factory()->create([
        'status' => 'approved',
        'revenue_share_pct' => 80,
    ]);
    $category = Category::factory()->create();

    $book = Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'price_bdt' => $pricePoisha,
        'is_free' => false,
        'is_public_domain' => false,
        'is_subscription_included' => $subIncluded,
        'status' => 'published',
        'published_at' => now()->subDay(),
        'sample_percent' => 20,
    ]);

    for ($i = 1; $i <= 5; $i++) {
        BookChapter::factory()->create([
            'book_id' => $book->id,
            'chapter_number' => $i,
            'title' => "অধ্যায় {$i}",
            'is_sample' => $i === 1,
        ]);
    }

    return $book->fresh(['author', 'chapters']);
}

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('computes integer poisha splits with configurable fee, activates nothing on submission, and grants exactly one entitlement on admin approval with audit log', function (): void {
    config()->set('learnvow.payments.fee_bps.manual', 250); // 2.50% configurable fee

    $buyer = User::factory()->create(['status' => 'active', 'plan' => 'free']);
    $buyer->assignRole('reader');

    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole(['admin', 'reader']);

    $book = createPublishedPaidBook(19999); // Odd integer poisha -> zero float drift check

    $billing = app(BillingService::class);
    $order = $billing->createBookOrder($buyer, $book, 'manual');

    // Fee = intdiv(19999 * 250, 10000) = 499; Net = 19500; 80% = 15600; Platform = 3900
    expect($order->fee_poisha)->toBe(499);
    $item = $order->items->first();
    expect($item->gross_poisha)->toBe(19999)
        ->and($item->fee_poisha)->toBe(499)
        ->and($item->net_poisha)->toBe(19500)
        ->and($item->author_share)->toBe(15600)
        ->and($item->platform_share)->toBe(3900)
        ->and($item->author_share + $item->platform_share)->toBe($item->net_poisha);

    $payment = $billing->submitManualPayment(
        order: $order,
        user: $buyer,
        provider: 'bkash',
        trxId: ' bkash2026split01 ',
        amountPoisha: 19999,
        senderNumber: '01711112222',
    );

    expect($payment->method)->toBe('manual')
        ->and($payment->status)->toBe('submitted')
        ->and($payment->trx_id)->toBe('BKASH2026SPLIT01')
        ->and($payment->amount_mismatch)->toBeFalse()
        ->and($order->fresh()->status)->toBe('payment_submitted');

    // NOTHING activates on submission alone
    expect(UserBook::query()->where('user_id', $buyer->id)->where('book_id', $book->id)->exists())->toBeFalse();
    expect(AuthorEarning::query()->where('order_item_id', $item->id)->exists())->toBeFalse();

    // Reader cannot approve their own or anyone else's payment
    expect(fn () => $billing->approvePayment($payment, $buyer, 'Self approve'))
        ->toThrow(AuthorizationException::class);

    // Mandatory verification note enforced
    expect(fn () => $billing->approvePayment($payment, $admin, '   '))
        ->toThrow(ValidationException::class);

    // Admin approves with mandatory note
    $approved = $billing->approvePayment($payment, $admin, 'Matched bKash SMS #8821', '127.0.0.1', 'PestTest');

    expect($approved->status)->toBe('verified')
        ->and($approved->verified_by)->toBe($admin->id)
        ->and($approved->verification_note)->toBe('Matched bKash SMS #8821')
        ->and($order->fresh()->status)->toBe('paid');

    // Exactly ONE entitlement + ONE author earning row + audit_logs entry
    expect(UserBook::query()->where('user_id', $buyer->id)->where('book_id', $book->id)->count())->toBe(1);
    expect(app(EntitlementService::class)->userCanAccessBook($buyer, $book))->toBeTrue();

    $earning = AuthorEarning::query()->where('order_item_id', $item->id)->first();
    expect($earning)->not->toBeNull()
        ->and($earning->gross_poisha)->toBe(19999)
        ->and($earning->share_pct)->toBe(80)
        ->and($earning->net_poisha)->toBe(15600);

    expect(AuditLog::query()->where('action', 'payment.approved')->where('subject_id', $payment->id)->where('actor_id', $admin->id)->exists())->toBeTrue();

    // Double approval is rejected and NEVER creates duplicate entitlements
    expect(fn () => $billing->approvePayment($approved, $admin, 'Duplicate click'))
        ->toThrow(ValidationException::class);
    expect(UserBook::query()->where('user_id', $buyer->id)->where('book_id', $book->id)->count())->toBe(1);
});

it('rejects duplicate TrxID with friendly error, flags original payment, logs audit event, and tracks amount mismatch', function (): void {
    $buyer1 = User::factory()->create(['status' => 'active']);
    $buyer1->assignRole('reader');
    $buyer2 = User::factory()->create(['status' => 'active']);
    $buyer2->assignRole('reader');
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole(['admin', 'reader']);

    $book = createPublishedPaidBook(15000);
    $billing = app(BillingService::class);

    $order1 = $billing->createBookOrder($buyer1, $book);
    $order2 = $billing->createBookOrder($buyer2, $book);

    Sanctum::actingAs($buyer1);
    $res1 = $this->postJson('/api/v1/payments/manual', [
        'order_id' => $order1->id,
        'provider' => 'nagad',
        'trx_id' => 'nagad-dup-7788',
        'amount_poisha' => 14000, // Deliberate mismatch vs 15000
    ])->assertCreated();

    $payment1 = Payment::query()->findOrFail($res1->json('data.id'));
    expect($payment1->amount_mismatch)->toBeTrue();

    // Second user attempts to reuse the exact same TrxID (different case/spaces)
    Sanctum::actingAs($buyer2);
    $this->postJson('/api/v1/payments/manual', [
        'order_id' => $order2->id,
        'provider' => 'nagad',
        'trx_id' => '  NAGAD-DUP-7788  ',
        'amount_poisha' => 15000,
    ])->assertStatus(422)
        ->assertJsonValidationErrors('trx_id');

    $payment1->refresh();
    expect($payment1->duplicate_trx_flagged)->toBeTrue()
        ->and($payment1->duplicate_attempts_count)->toBe(1)
        ->and(Payment::query()->where('trx_id', 'NAGAD-DUP-7788')->count())->toBe(1);

    expect(AuditLog::query()->where('action', 'payment.duplicate_trx_attempt')->where('subject_id', $payment1->id)->exists())->toBeTrue();

    // Admin rejects mismatched payment with mandatory note -> no entitlement granted
    $rejected = $billing->rejectPayment($payment1, $admin, 'Sent ৳140 instead of ৳150');
    expect($rejected->status)->toBe('rejected')
        ->and($rejected->rejection_reason)->toBe('Sent ৳140 instead of ৳150')
        ->and(UserBook::query()->where('user_id', $buyer1->id)->exists())->toBeFalse()
        ->and(AuditLog::query()->where('action', 'payment.rejected')->where('subject_id', $payment1->id)->exists())->toBeTrue();
});

it('handles gift checkout, issues a gift code only on approval, and redeems once onto recipient library', function (): void {
    $sender = User::factory()->create(['status' => 'active']);
    $sender->assignRole('reader');
    $recipient = User::factory()->create(['status' => 'active']);
    $recipient->assignRole('reader');
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole(['admin', 'reader']);

    $book = createPublishedPaidBook(18000);
    $billing = app(BillingService::class);

    $giftOrder = $billing->createGiftOrder($sender, $book, '01755667788', 'Happy Birthday!');
    $payment = $billing->submitManualPayment($giftOrder, $sender, 'bkash', 'GIFTTRX202601', 18000);

    // Before approval: NO gift code and NO book entitlement for sender or recipient
    expect(GiftCode::query()->where('order_id', $giftOrder->id)->exists())->toBeFalse();
    expect(UserBook::query()->where('book_id', $book->id)->exists())->toBeFalse();

    $billing->approvePayment($payment, $admin, 'Gift payment verified');

    $giftCode = GiftCode::query()->where('order_id', $giftOrder->id)->first();
    expect($giftCode)->not->toBeNull()
        ->and($giftCode->status)->toBe('active')
        ->and($giftCode->code)->toStartWith('LVGIFT-')
        ->and($giftCode->message)->toBe('Happy Birthday!');

    // Sender does NOT receive the gifted book
    expect(UserBook::query()->where('user_id', $sender->id)->where('book_id', $book->id)->exists())->toBeFalse();

    // Recipient redeems gift code via API
    Sanctum::actingAs($recipient);
    $this->postJson('/api/v1/gifts/redeem', ['code' => $giftCode->code])
        ->assertOk()
        ->assertJsonPath('data.status', 'redeemed');

    expect(UserBook::query()->where('user_id', $recipient->id)->where('book_id', $book->id)->where('source', 'gift')->count())->toBe(1);
    expect(app(EntitlementService::class)->userCanAccessBook($recipient, $book))->toBeTrue();

    // Cannot redeem the same gift code twice
    $this->postJson('/api/v1/gifts/redeem', ['code' => $giftCode->code])
        ->assertStatus(422)
        ->assertJsonValidationErrors('code');
});

it('maintains Account Balance wallet ledger in exact integer poisha, validates top-up presets, supports one-tap buy, and labels UI অ্যাকাউন্ট ব্যালেন্স', function (): void {
    $reader = User::factory()->create(['status' => 'active', 'locale' => 'bn']);
    $reader->assignRole('reader');
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole(['admin', 'reader']);

    $book1 = createPublishedPaidBook(15000);
    $book2 = createPublishedPaidBook(12000);

    $billing = app(BillingService::class);

    // Reject non-preset top-up amount (৳75 = 7500)
    expect(fn () => $billing->createWalletTopupOrder($reader, 7500))
        ->toThrow(ValidationException::class);

    // Preset ৳200 (20000 poisha) manual top-up: balance stays 0 until admin approves
    $topupOrder = $billing->createWalletTopupOrder($reader, 20000);
    $topupPayment = $billing->submitManualPayment($topupOrder, $reader, 'bkash', 'TOPUP2026001', 20000);
    expect($reader->walletBalancePoisha())->toBe(0);

    $billing->approvePayment($topupPayment, $admin, 'Top-up SMS confirmed');
    expect($reader->walletBalancePoisha())->toBe(20000)->toBeInt();

    // One-tap buy of ৳150 book from Account Balance -> 20000 - 15000 = 5000 exact integer poisha
    $bookOrder = $billing->createBookOrder($reader, $book1, 'wallet');
    $billing->payOrderWithWallet($bookOrder, $reader);

    expect($reader->walletBalancePoisha())->toBe(5000)->toBeInt();
    expect(UserBook::query()->where('user_id', $reader->id)->where('book_id', $book1->id)->count())->toBe(1);

    // Insufficient balance rejected cleanly (5000 < 12000) without mutating ledger
    $bookOrder2 = $billing->createBookOrder($reader, $book2, 'wallet');
    expect(fn () => $billing->payOrderWithWallet($bookOrder2, $reader))
        ->toThrow(ValidationException::class);
    expect($reader->walletBalancePoisha())->toBe(5000);

    // Integer-only poisha precision check (no floating point 0.1+0.2 drift)
    WalletTransaction::record($reader, 'adjustment', -1666, 'ADJ-1', 'Precision test 1');
    WalletTransaction::record($reader, 'adjustment', -1667, 'ADJ-2', 'Precision test 2');
    WalletTransaction::record($reader, 'adjustment', -1667, 'ADJ-3', 'Precision test 3');
    expect($reader->walletBalancePoisha())->toBe(0)->toBeInt();

    // Bengali UI displays "অ্যাকাউন্ট ব্যালেন্স" (never "wallet" label) and no cash-out notice
    $this->actingAs($reader, 'web')
        ->get('/wallet')
        ->assertOk()
        ->assertSee('অ্যাকাউন্ট ব্যালেন্স')
        ->assertSee('ক্যাশ-আউট সুবিধা নেই')
        ->assertSee('<meta name="robots" content="noindex, follow">', false);
});

it('enforces once-only 7-day free trial and preserves full Premium access until ends_at after cancel', function (): void {
    $reader = User::factory()->create(['status' => 'active', 'plan' => 'free']);
    $reader->assignRole('reader');

    $premiumBook = createPublishedPaidBook(20000, subIncluded: true);

    Sanctum::actingAs($reader);

    // Start 7-day free trial
    $this->postJson('/api/v1/subscriptions', ['action' => 'trial'])
        ->assertCreated()
        ->assertJsonPath('subscription.status', 'trial');

    expect($reader->fresh()->canUsePremium())->toBeTrue();
    $this->getJson("/api/v1/books/{$premiumBook->slug}/chapters/4")->assertOk();

    // Cancel subscription -> status = cancelled, auto_renew = false, access STILL active until ends_at
    $this->postJson('/api/v1/subscriptions/cancel', ['reason' => 'Testing cancel'])
        ->assertOk()
        ->assertJsonPath('subscription.status', 'cancelled')
        ->assertJsonPath('can_use_premium', true);

    expect($reader->fresh()->canUsePremium())->toBeTrue();
    $this->getJson("/api/v1/books/{$premiumBook->slug}/chapters/4")->assertOk();

    // Once ends_at passes, daily lifecycle job downgrades to Free and blocks Premium-only book
    $sub = Subscription::query()->where('user_id', $reader->id)->firstOrFail();
    $sub->update(['ends_at' => now()->subMinute()]);

    $summary = app(BillingService::class)->processDailySubscriptionLifecycle();
    expect($summary['downgraded_to_free'])->toBe(1);

    expect($sub->fresh()->status)->toBe('expired')
        ->and($reader->fresh()->plan)->toBe('free')
        ->and($reader->fresh()->canUsePremium())->toBeFalse();

    $this->getJson("/api/v1/books/{$premiumBook->slug}/chapters/4")->assertForbidden();

    // Attempting a SECOND free trial is strictly rejected (once per user!)
    $this->postJson('/api/v1/subscriptions', ['action' => 'trial'])
        ->assertStatus(422)
        ->assertJsonValidationErrors('subscription');
});

it('executes daily subscription lifecycle: wallet auto-renew with consent, 3d/1d reminders, 3-day grace, and expiry keeping owned books intact', function (): void {
    $billing = app(BillingService::class);
    $plan = $billing->defaultPremiumPlan();

    // Scenario A: Wallet auto-renew when consented + sufficient balance (20000 >= 9900)
    $autoUser = User::factory()->create(['status' => 'active', 'plan' => 'premium']);
    $autoUser->assignRole('reader');
    WalletTransaction::record($autoUser, 'credit_topup', 20000, 'TOPUP-AUTO', 'Preloaded balance');

    $autoSub = Subscription::factory()->create([
        'user_id' => $autoUser->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'auto_renew_from_wallet' => true,
        'starts_at' => now()->subMonth(),
        'ends_at' => now()->subHour(),
    ]);

    $resultA = $billing->processDailySubscriptionLifecycle();
    expect($resultA['wallet_renewed'])->toBe(1)
        ->and($autoUser->walletBalancePoisha())->toBe(10100) // 20000 - 9900 exact poisha
        ->and($autoSub->fresh()->status)->toBe('active')
        ->and($autoSub->fresh()->ends_at->isFuture())->toBeTrue();

    // Scenario B: Reminders (3d & 1d) -> 3-day Grace -> Downgrade to Free (owned book kept, premium-only blocked!)
    $reader = User::factory()->create(['status' => 'active', 'plan' => 'premium']);
    $reader->assignRole('reader');

    $ownedBook = createPublishedPaidBook(14000, subIncluded: true);
    $premiumOnlyBook = createPublishedPaidBook(16000, subIncluded: true);

    UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $ownedBook->id,
        'source' => 'owned',
        'granted_at' => now()->subDays(10),
    ]);

    $sub = Subscription::factory()->create([
        'user_id' => $reader->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'auto_renew_from_wallet' => false,
        'starts_at' => now()->subDays(28),
        'ends_at' => now()->addHours(48), // Inside 3-day reminder window
    ]);

    // 3-day reminder (idempotent — second run does not duplicate)
    $r3 = $billing->processDailySubscriptionLifecycle(now());
    expect($r3['reminders_3d'])->toBe(1);
    $r3Repeat = $billing->processDailySubscriptionLifecycle(now());
    expect($r3Repeat['reminders_3d'])->toBe(0);

    // 1-day reminder (at ends_at - 12h)
    $r1 = $billing->processDailySubscriptionLifecycle($sub->ends_at->copy()->subHours(12));
    expect($r1['reminders_1d'])->toBe(1);

    // Past ends_at -> enters 3-day grace period
    $rGrace = $billing->processDailySubscriptionLifecycle($sub->ends_at->copy()->addHour());
    expect($rGrace['entered_grace'])->toBe(1)
        ->and($sub->fresh()->status)->toBe('grace')
        ->and($reader->fresh()->canUsePremium())->toBeTrue();

    // Past grace_ends_at -> downgraded to pay_per_book (reader still owns $ownedBook!)
    $rExpire = $billing->processDailySubscriptionLifecycle($sub->fresh()->grace_ends_at->copy()->addHour());
    expect($rExpire['downgraded_to_free'])->toBe(1)
        ->and($sub->fresh()->status)->toBe('expired')
        ->and($reader->fresh()->plan)->toBe('pay_per_book');

    // Verify entitlements & chapter streaming: OWNED book stays accessible, PREMIUM-ONLY book is blocked!
    Sanctum::actingAs($reader->fresh());
    $this->getJson("/api/v1/books/{$ownedBook->slug}/chapters/5")->assertOk();
    $this->getJson("/api/v1/books/{$premiumOnlyBook->slug}/chapters/5")->assertForbidden();

    expect(SubscriptionEvent::query()->where('subscription_id', $sub->id)->pluck('event_type')->all())
        ->toContain('reminder_3d', 'reminder_1d', 'entered_grace', 'downgraded_to_free');
});

it('refunds orders with entitlement reversal & negative wallet ledger entry, generates DomPDF invoices, enforces webhook signatures, and runs reconciliation', function (): void {
    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');
    $otherReader = User::factory()->create(['status' => 'active']);
    $otherReader->assignRole('reader');
    $admin = User::factory()->create(['status' => 'active']);
    $admin->assignRole(['admin', 'reader']);

    $book = createPublishedPaidBook(17000);
    $billing = app(BillingService::class);

    // 1. Paid book order -> DomPDF invoice -> Refund reverses entitlement & author earning
    $bookOrder = $billing->createBookOrder($reader, $book);
    $bookPayment = $billing->submitManualPayment($bookOrder, $reader, 'bkash', 'REFUNDTRX001', 17000);
    $billing->approvePayment($bookPayment, $admin, 'Verified for refund test');

    // Invoice PDF authorized for owner, forbidden for other reader
    $invoiceRes = $this->actingAs($reader, 'web')->get("/orders/{$bookOrder->id}/invoice");
    $invoiceRes->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect($invoiceRes->getContent())->toStartWith('%PDF');

    $this->actingAs($otherReader, 'web')->get("/orders/{$bookOrder->id}/invoice")->assertForbidden();

    // Admin refunds book order -> entitlement revoked + author earning reversed + audit logged
    $billing->refundOrder($bookOrder, $admin, 'Customer requested refund within 24h');
    expect($bookOrder->fresh()->status)->toBe('refunded')
        ->and($bookPayment->fresh()->status)->toBe('refunded')
        ->and(app(EntitlementService::class)->userCanAccessBook($reader, $book))->toBeFalse()
        ->and(AuthorEarning::query()->whereIn('order_item_id', $bookOrder->items->pluck('id'))->value('status'))->toBe('reversed')
        ->and(AuditLog::query()->where('action', 'order.refunded')->where('subject_id', $bookOrder->id)->exists())->toBeTrue();

    // 2. Paid wallet top-up order -> Refund records NEGATIVE wallet ledger entry (-10000 poisha)
    $topupOrder = $billing->createWalletTopupOrder($reader, 10000);
    $topupPayment = $billing->submitManualPayment($topupOrder, $reader, 'nagad', 'REFUNDTOPUP01', 10000);
    $billing->approvePayment($topupPayment, $admin, 'Verified top-up');
    expect($reader->walletBalancePoisha())->toBe(10000);

    $billing->refundOrder($topupOrder, $admin, 'Returned top-up via original Nagad');
    expect($reader->walletBalancePoisha())->toBe(0);
    expect(WalletTransaction::query()
        ->where('user_id', $reader->id)
        ->where('type', 'debit_refund_reversal')
        ->where('amount_poisha', -10000)
        ->exists())->toBeTrue();

    // 3. Signature-verified SSLCommerz webhook stub (fails closed when secret is unset)
    $payload = json_encode(['tran_id' => 'LV-TEST-1', 'status' => 'VALID']);
    config(['learnvow.payments.sslcommerz.webhook_secret' => '']);
    $this->postJson('/api/v1/webhooks/payments/sslcommerz', ['tran_id' => 'LV-TEST-1'])
        ->assertForbidden();

    $secret = 'test-sslcommerz-webhook-secret';
    config(['learnvow.payments.sslcommerz.webhook_secret' => $secret]);
    $validSig = hash_hmac('sha256', $payload, $secret);

    $this->postJson('/api/v1/webhooks/payments/sslcommerz', ['tran_id' => 'LV-TEST-1'])
        ->assertForbidden();

    $this->call(
        'POST',
        '/api/v1/webhooks/payments/sslcommerz',
        [],
        [],
        [],
        [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_LEARNVOW_SIGNATURE' => $validSig,
        ],
        $payload
    )->assertOk()
        ->assertJsonPath('driver', 'sslcommerz')
        ->assertJsonPath('status', 'stub_acknowledged');

    // 4. Daily reconciliation command succeeds and records audit log
    expect(Artisan::call('billing:reconcile-manual-payments'))->toBe(0);
    expect(AuditLog::query()->where('action', 'billing.daily_reconciliation')->exists())->toBeTrue();

    // 5. Filament payment & order admin queues accessible to Admin (2FA enrolled), forbidden to Reader
    $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
    $this->actingAs($admin, 'web')->get('/admin/payments')->assertOk();
    $this->actingAs($admin, 'web')->get('/admin/orders')->assertOk();
});

it('forbids regular readers from accessing Filament payment verification and order refund screens', function (): void {
    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $this->actingAs($reader, 'web')->get('/admin/payments')->assertForbidden();
    $this->actingAs($reader, 'web')->get('/admin/orders')->assertForbidden();
});
