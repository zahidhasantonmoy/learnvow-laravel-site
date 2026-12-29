<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\AuthorEarning;
use App\Models\Book;
use App\Models\Coupon;
use App\Models\GiftCode;
use App\Models\OfflineDownload;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PdfDownload;
use App\Models\PlatformSetting;
use App\Models\Subscription;
use App\Models\SubscriptionEvent;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserBook;
use App\Models\WalletTransaction;
use App\Notifications\BillingNotification;
use App\Services\Billing\Contracts\PaymentDriverInterface;
use App\Services\Billing\Drivers\ManualPaymentDriver;
use App\Services\Billing\Drivers\SslCommerzPaymentDriver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Single authoritative service for ALL LearnVow payment, wallet ledger,
 * gift checkout, refund, reconciliation, and LearnVow Premium lifecycle logic.
 *
 * All money math is strictly integer poisha (1 BDT = 100 poisha) — never floats.
 */
class BillingService
{
    /**
     * @var array<string, PaymentDriverInterface>
     */
    private array $drivers = [];

    public function __construct(
        private readonly EntitlementService $entitlements,
        ManualPaymentDriver $manualDriver,
        SslCommerzPaymentDriver $sslCommerzDriver,
        private readonly AdminOperationsService $admin,
    ) {
        $this->drivers[$manualDriver->name()] = $manualDriver;
        $this->drivers[$sslCommerzDriver->name()] = $sslCommerzDriver;
    }

    public function driver(?string $name = null): PaymentDriverInterface
    {
        $resolved = $name ?: (string) config('learnvow.payments.default_driver', 'manual');

        if (! isset($this->drivers[$resolved])) {
            throw new InvalidArgumentException("Unsupported payment driver [{$resolved}].");
        }

        return $this->drivers[$resolved];
    }

    public function registerDriver(PaymentDriverInterface $driver): void
    {
        $this->drivers[$driver->name()] = $driver;
    }

    /**
     * Compute configurable payment fee in integer poisha using basis points (100 bps = 1%).
     */
    public function calculateFeePoisha(int $grossPoisha, string $method = 'manual', ?int $feeBpsOverride = null): int
    {
        if ($grossPoisha <= 0) {
            return 0;
        }

        if ($feeBpsOverride !== null) {
            $feeBps = $feeBpsOverride;
        } elseif ($method === 'manual') {
            $feeBps = (int) ($this->admin->currentSettings()['manual_fee_bps'] ?? config('learnvow.payments.fee_bps.manual', 0));
        } else {
            $feeBps = (int) config("learnvow.payments.fee_bps.{$method}", 0);
        }
        $feeBps = max(0, min(5000, $feeBps));

        return intdiv($grossPoisha * $feeBps, 10000);
    }

    public function generateOrderNumber(): string
    {
        do {
            $number = 'LV-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (Order::query()->where('order_number', $number)->exists());

        return $number;
    }

    /**
     * Create a pending book purchase order with author_share & platform_share computed in integer poisha.
     */
    public function createBookOrder(
        User $buyer,
        Book $book,
        string $paymentMethod = 'manual',
        ?string $couponCode = null,
        ?int $feeBpsOverride = null,
    ): Order {
        if (Gate::forUser($buyer)->denies('buy', $book)) {
            throw new AuthorizationException(__('billing.errors.cannot_buy_book'));
        }

        $alreadyOwned = UserBook::query()
            ->where('user_id', $buyer->id)
            ->where('book_id', $book->id)
            ->whereIn('source', ['owned', 'gift'])
            ->active()
            ->exists();

        if ($alreadyOwned) {
            throw ValidationException::withMessages([
                'book' => __('billing.errors.already_owned'),
            ]);
        }

        // Prevent duplicate pending/payment_submitted orders for the same buyer + book (READER-018).
        $existingPendingOrder = Order::query()
            ->where('user_id', $buyer->id)
            ->where('type', 'book')
            ->whereIn('status', ['pending', 'payment_submitted'])
            ->whereHas('items', fn ($q) => $q->where('book_id', $book->id))
            ->with(['items.book', 'payments'])
            ->latest('id')
            ->first();

        if ($existingPendingOrder !== null && ($couponCode === null || trim($couponCode) === '')) {
            return $existingPendingOrder;
        }

        $book->loadMissing('author');

        if ($book->isAuthorSuspended()) {
            throw new AuthorizationException(__('billing.errors.cannot_buy_book'));
        }

        $subtotalPoisha = $book->effectivePricePoisha();

        return DB::transaction(function () use (
            $buyer,
            $book,
            $couponCode,
            $paymentMethod,
            $feeBpsOverride,
            $subtotalPoisha
        ): Order {
            [$coupon, $discountPoisha] = $this->resolveCouponDiscount($buyer, $couponCode, $subtotalPoisha, $book, lockForUpdate: true);
            $grossPoisha = max(0, $subtotalPoisha - $discountPoisha);
            $feePoisha = $this->calculateFeePoisha($grossPoisha, $paymentMethod, $feeBpsOverride);
            $defaultSharePct = (int) ($this->admin->currentSettings()['default_author_share_pct'] ?? config('learnvow.money.author_share_pct', 80));
            $sharePct = (int) ($book->author?->revenue_share_pct ?? $defaultSharePct);
            $split = OrderItem::splitPoisha($grossPoisha, $feePoisha, $sharePct);

            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $buyer->id,
                'type' => 'book',
                'coupon_id' => $coupon?->id,
                'subtotal_poisha' => $subtotalPoisha,
                'discount_poisha' => $discountPoisha,
                'fee_poisha' => $feePoisha,
                'total_poisha' => $grossPoisha,
                'currency' => (string) config('learnvow.money.currency', 'BDT'),
                'status' => 'pending',
            ]);

            OrderItem::query()->create([
                'order_id' => $order->id,
                'book_id' => $book->id,
                'item_type' => 'ebook',
                'title_snapshot' => $book->title,
                'quantity' => 1,
                'unit_price_poisha' => $subtotalPoisha,
                'gross_poisha' => $grossPoisha,
                'fee_poisha' => $feePoisha,
                'net_poisha' => $split['net_poisha'],
                'author_share_pct' => $sharePct,
                'author_share' => $split['author_share'],
                'platform_share' => $split['platform_share'],
            ]);

            if ($coupon !== null) {
                $coupon->increment('used_count');
            }

            return $order->load(['items', 'coupon']);
        });
    }

    /**
     * Create a pending gift order with recipient phone/email and message.
     * Gift code is ONLY generated once payment is approved (or paid via account balance).
     */
    public function createGiftOrder(
        User $sender,
        Book $book,
        string $recipientContact,
        ?string $message = null,
        string $paymentMethod = 'manual',
        ?int $feeBpsOverride = null,
    ): Order {
        if ($sender->isBlocked() || $book->status !== 'published' || $book->is_free || $book->isAuthorSuspended()) {
            throw new AuthorizationException(__('billing.errors.cannot_gift_book'));
        }

        $cleanContact = trim($recipientContact);
        if ($cleanContact === '') {
            throw ValidationException::withMessages([
                'recipient_contact' => __('billing.errors.recipient_required'),
            ]);
        }

        $book->loadMissing('author');

        if ($book->author?->user_id !== null && (int) $book->author->user_id === (int) $sender->id) {
            throw new AuthorizationException(__('billing.errors.cannot_gift_own_book'));
        }

        $grossPoisha = $book->effectivePricePoisha();
        $feePoisha = $this->calculateFeePoisha($grossPoisha, $paymentMethod, $feeBpsOverride);
        $defaultSharePct = (int) ($this->admin->currentSettings()['default_author_share_pct'] ?? config('learnvow.money.author_share_pct', 80));
        $sharePct = (int) ($book->author?->revenue_share_pct ?? $defaultSharePct);
        $split = OrderItem::splitPoisha($grossPoisha, $feePoisha, $sharePct);

        return DB::transaction(function () use (
            $sender,
            $book,
            $cleanContact,
            $message,
            $grossPoisha,
            $feePoisha,
            $sharePct,
            $split
        ): Order {
            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $sender->id,
                'type' => 'gift',
                'recipient_user_id' => null, // Always issued as a redeemable GiftCode on approval
                'recipient_contact' => $cleanContact,
                'gift_message' => $message !== null ? trim($message) : null,
                'subtotal_poisha' => $grossPoisha,
                'discount_poisha' => 0,
                'fee_poisha' => $feePoisha,
                'total_poisha' => $grossPoisha,
                'currency' => (string) config('learnvow.money.currency', 'BDT'),
                'status' => 'pending',
            ]);

            OrderItem::query()->create([
                'order_id' => $order->id,
                'book_id' => $book->id,
                'item_type' => 'ebook',
                'title_snapshot' => $book->title,
                'quantity' => 1,
                'unit_price_poisha' => $grossPoisha,
                'gross_poisha' => $grossPoisha,
                'fee_poisha' => $feePoisha,
                'net_poisha' => $split['net_poisha'],
                'author_share_pct' => $sharePct,
                'author_share' => $split['author_share'],
                'platform_share' => $split['platform_share'],
            ]);

            return $order->load('items');
        });
    }

    /**
     * Create a preset Account Balance ("অ্যাকাউন্ট ব্যালেন্স") top-up order (৳50/100/200/500).
     */
    public function createWalletTopupOrder(User $user, int $amountPoisha): Order
    {
        if ($user->isBlocked()) {
            throw new AuthorizationException(__('billing.errors.account_blocked'));
        }

        $presets = (array) config('learnvow.money.wallet_topup_presets_poisha', [5000, 10000, 20000, 50000]);
        if (! in_array($amountPoisha, $presets, true)) {
            throw ValidationException::withMessages([
                'amount_poisha' => __('billing.errors.invalid_topup_preset'),
            ]);
        }

        $feePoisha = $this->calculateFeePoisha($amountPoisha, 'manual');

        return Order::query()->create([
            'order_number' => $this->generateOrderNumber(),
            'user_id' => $user->id,
            'type' => 'wallet_topup',
            'subtotal_poisha' => $amountPoisha,
            'discount_poisha' => 0,
            'fee_poisha' => $feePoisha,
            'total_poisha' => $amountPoisha,
            'currency' => (string) config('learnvow.money.currency', 'BDT'),
            'status' => 'pending',
        ]);
    }

    /**
     * Create a manual LearnVow Premium renewal order (৳99/month = 9900 poisha).
     */
    public function createSubscriptionOrder(User $user, ?SubscriptionPlan $plan = null, string $paymentMethod = 'manual'): Order
    {
        if ($user->isBlocked()) {
            throw new AuthorizationException(__('billing.errors.account_blocked'));
        }

        $plan ??= $this->defaultPremiumPlan();
        $grossPoisha = (int) $plan->price_poisha;
        $feePoisha = $this->calculateFeePoisha($grossPoisha, $paymentMethod);
        $sharePct = (int) ($this->admin->currentSettings()['default_author_share_pct'] ?? config('learnvow.money.author_share_pct', 80));
        $split = OrderItem::splitPoisha($grossPoisha, $feePoisha, $sharePct);

        return DB::transaction(function () use ($user, $plan, $grossPoisha, $feePoisha, $sharePct, $split): Order {
            $order = Order::query()->create([
                'order_number' => $this->generateOrderNumber(),
                'user_id' => $user->id,
                'type' => 'subscription',
                'subtotal_poisha' => $grossPoisha,
                'discount_poisha' => 0,
                'fee_poisha' => $feePoisha,
                'total_poisha' => $grossPoisha,
                'currency' => $plan->currency ?: 'BDT',
                'status' => 'pending',
                'notes' => "Plan: {$plan->slug}",
            ]);

            OrderItem::query()->create([
                'order_id' => $order->id,
                'book_id' => null,
                'item_type' => 'subscription',
                'title_snapshot' => $plan->name,
                'quantity' => 1,
                'unit_price_poisha' => $grossPoisha,
                'gross_poisha' => $grossPoisha,
                'fee_poisha' => $feePoisha,
                'net_poisha' => $split['net_poisha'],
                'author_share_pct' => $sharePct,
                'author_share' => $split['author_share'],
                'platform_share' => $split['platform_share'],
            ]);

            return $order->load('items');
        });
    }

    /**
     * Submit manual bKash/Nagad TrxID payment.
     * Nothing activates on submission — Admin verification is mandatory.
     */
    public function submitManualPayment(
        Order $order,
        User $user,
        string $provider,
        string $trxId,
        int $amountPoisha,
        ?string $senderNumber = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Payment {
        if ($order->user_id !== $user->id) {
            throw new AuthorizationException(__('billing.errors.unauthorized_order'));
        }

        if ($order->status === 'paid' || $order->status === 'refunded') {
            throw ValidationException::withMessages([
                'order' => __('billing.errors.order_not_payable'),
            ]);
        }

        $payment = $this->driver('manual')->initiatePayment($order, [
            'provider' => $provider,
            'trx_id' => $trxId,
            'amount_poisha' => $amountPoisha,
            'sender_number' => $senderNumber,
            'ip' => $ip,
            'user_agent' => $userAgent,
        ]);

        // If the bKash/Nagad SMS already arrived in mfs_sms_logs before user submitted TrxID, auto-verify immediately.
        return app(SmsGatewayService::class)->tryAutoMatchSubmittedPayment($payment, $ip, $userAgent) ?? $payment;
    }

    /**
     * One-tap purchase from Account Balance ("অ্যাকাউন্ট ব্যালেন্স").
     * Debits wallet ledger atomically and activates entitlement / gift code / subscription immediately.
     */
    public function payOrderWithWallet(
        Order $order,
        User $user,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Payment {
        if ($order->user_id !== $user->id) {
            throw new AuthorizationException(__('billing.errors.unauthorized_order'));
        }

        if ($order->type === 'wallet_topup') {
            throw ValidationException::withMessages([
                'payment' => __('billing.errors.cannot_topup_with_balance'),
            ]);
        }

        if ($order->status === 'paid' || $order->status === 'refunded') {
            throw ValidationException::withMessages([
                'order' => __('billing.errors.order_not_payable'),
            ]);
        }

        return DB::transaction(function () use ($order, $user, $ip, $userAgent): Payment {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->status === 'paid') {
                throw ValidationException::withMessages([
                    'order' => __('billing.errors.order_not_payable'),
                ]);
            }

            $balancePoisha = (int) WalletTransaction::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->sum('amount_poisha');

            if ($balancePoisha < (int) $lockedOrder->total_poisha) {
                throw ValidationException::withMessages([
                    'wallet' => __('billing.errors.insufficient_balance'),
                ]);
            }

            // Recompute 0-fee split when paying from Account Balance
            if ($lockedOrder->fee_poisha !== 0) {
                $lockedOrder->fee_poisha = 0;
                $lockedOrder->save();

                foreach ($lockedOrder->items()->get() as $item) {
                    $split = OrderItem::splitPoisha($item->gross_poisha, 0, $item->author_share_pct);
                    $item->update([
                        'fee_poisha' => 0,
                        'net_poisha' => $split['net_poisha'],
                        'author_share' => $split['author_share'],
                        'platform_share' => $split['platform_share'],
                    ]);
                }
            }

            $txType = $lockedOrder->type === 'subscription' ? 'debit_subscription_renew' : 'debit_purchase';
            WalletTransaction::record(
                user: $user,
                type: $txType,
                amountPoisha: -((int) $lockedOrder->total_poisha),
                reference: $lockedOrder->order_number,
                description: "Paid order {$lockedOrder->order_number} from account balance",
                referenceModel: $lockedOrder,
                actor: $user,
            );

            $payment = Payment::query()->create([
                'order_id' => $lockedOrder->id,
                'user_id' => $user->id,
                'method' => 'wallet',
                'provider' => 'wallet',
                'trx_id' => null,
                'amount_poisha' => (int) $lockedOrder->total_poisha,
                'fee_poisha' => 0,
                'currency' => $lockedOrder->currency ?: 'BDT',
                'status' => 'verified',
                'verified_by' => null,
                'verified_at' => now(),
                'verification_note' => 'Settled from account balance',
                'meta' => ['driver' => 'wallet'],
            ]);

            $this->activatePaidOrder($lockedOrder, $payment);

            AuditLog::query()->create([
                'actor_id' => $user->id,
                'action' => 'payment.wallet_settled',
                'subject_type' => Payment::class,
                'subject_id' => $payment->id,
                'before' => ['order_status' => 'pending'],
                'after' => [
                    'order_id' => $lockedOrder->id,
                    'order_status' => 'paid',
                    'amount_poisha' => (int) $lockedOrder->total_poisha,
                ],
                'ip_address' => $ip,
                'user_agent' => $userAgent,
            ]);

            return $payment->fresh(['order', 'order.giftCode']);
        });
    }

    /**
     * Customer-facing TrxID correction (READER-006 / X76): voids any prior submitted manual payment
     * on the same pending/payment_submitted order and records the corrected TrxID with an audit entry.
     */
    public function replaceManualPaymentTrx(
        Order $order,
        User $user,
        string $provider,
        string $trxId,
        int $amountPoisha,
        ?string $senderNumber = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Payment {
        if ($order->user_id !== $user->id) {
            throw new AuthorizationException('You cannot modify another user’s order payment.');
        }

        if (! in_array($order->status, ['pending', 'payment_submitted'], true)) {
            throw ValidationException::withMessages([
                'order' => 'Only pending or payment-submitted orders can update their TrxID.',
            ]);
        }

        $previousPayments = Payment::query()
            ->where('order_id', $order->id)
            ->where('method', 'manual')
            ->whereIn('status', ['submitted', 'pending'])
            ->get();

        $oldTrxIds = [];
        foreach ($previousPayments as $prev) {
            $oldTrxIds[] = $prev->trx_id;
            $prev->forceFill([
                'status' => 'rejected',
                'rejection_reason' => 'Superseded by customer TrxID correction',
            ])->save();
        }

        $order->forceFill(['status' => 'pending'])->save();

        $replacement = $this->submitManualPayment(
            order: $order->fresh(),
            user: $user,
            provider: $provider,
            trxId: $trxId,
            amountPoisha: $amountPoisha,
            senderNumber: $senderNumber,
            ip: $ip,
            userAgent: $userAgent,
        );

        AuditLog::query()->create([
            'actor_id' => $user->id,
            'action' => 'payment.trx_corrected',
            'subject_type' => Payment::class,
            'subject_id' => $replacement->id,
            'before' => ['superseded_trx_ids' => $oldTrxIds],
            'after' => ['order_id' => $order->id, 'new_trx_id' => $replacement->trx_id, 'amount_poisha' => $replacement->amount_poisha],
            'ip_address' => $ip,
            'user_agent' => $userAgent,
        ]);

        return $replacement;
    }

    /**
     * Admin/Super Admin approves a manual payment with mandatory verification note.
     * Writes to audit_logs and activates entitlement / gift code / wallet credit / subscription.
     */
    public function approvePayment(
        Payment $payment,
        User $admin,
        string $note,
        ?string $ip = null,
        ?string $userAgent = null,
        bool $allowAmountMismatch = false,
    ): Payment {
        if (Gate::forUser($admin)->denies('verify', $payment)) {
            throw new AuthorizationException(__('billing.errors.unauthorized_verification'));
        }

        $cleanNote = trim($note);
        if ($cleanNote === '') {
            throw ValidationException::withMessages([
                'note' => __('billing.errors.verification_note_required'),
            ]);
        }

        return DB::transaction(function () use ($payment, $admin, $cleanNote, $ip, $userAgent, $allowAmountMismatch): Payment {
            $locked = Payment::query()
                ->whereKey($payment->id)
                ->with(['order.items.book.author', 'order.user'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isPendingVerification()) {
                throw ValidationException::withMessages([
                    'payment' => __('billing.errors.payment_already_processed'),
                ]);
            }

            if ($locked->amount_mismatch && ! $allowAmountMismatch) {
                throw ValidationException::withMessages([
                    'confirm_amount_mismatch' => __('admin.payments.mismatch_override_required'),
                ]);
            }

            $before = [
                'status' => $locked->status,
                'order_status' => $locked->order?->status,
                'verified_by' => $locked->verified_by,
            ];

            $locked->forceFill([
                'status' => 'verified',
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'verification_note' => $cleanNote,
                'rejection_reason' => null,
            ])->save();

            $this->activatePaidOrder($locked->order, $locked, $admin);

            AuditLog::query()->create([
                'actor_id' => $admin->id,
                'action' => 'payment.approved',
                'subject_type' => Payment::class,
                'subject_id' => $locked->id,
                'before' => $before,
                'after' => [
                    'status' => 'verified',
                    'order_status' => 'paid',
                    'trx_id' => $locked->trx_id,
                    'amount_poisha' => $locked->amount_poisha,
                    'verification_note' => $cleanNote,
                    'amount_mismatch_override' => (bool) ($locked->amount_mismatch && $allowAmountMismatch),
                ],
                'ip_address' => $ip,
                'user_agent' => $userAgent,
            ]);

            $locked->order->user?->notify(new BillingNotification(
                event: 'payment_approved',
                title: 'Payment Verified — Order '.$locked->order->order_number,
                body: 'Your manual payment (TrxID: '.$locked->trx_id.') has been approved.',
                data: [
                    'order_id' => $locked->order->id,
                    'order_number' => $locked->order->order_number,
                    'payment_id' => $locked->id,
                ],
            ));

            return $locked->fresh(['order', 'order.giftCode', 'verifier']);
        });
    }

    /**
     * Admin/Super Admin rejects a manual payment with mandatory reason.
     * Writes to audit_logs; never activates any entitlement.
     */
    public function rejectPayment(
        Payment $payment,
        User $admin,
        string $note,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Payment {
        if (Gate::forUser($admin)->denies('verify', $payment)) {
            throw new AuthorizationException(__('billing.errors.unauthorized_verification'));
        }

        $cleanNote = trim($note);
        if ($cleanNote === '') {
            throw ValidationException::withMessages([
                'note' => __('billing.errors.rejection_note_required'),
            ]);
        }

        return DB::transaction(function () use ($payment, $admin, $cleanNote, $ip, $userAgent): Payment {
            $locked = Payment::query()
                ->whereKey($payment->id)
                ->with(['order.user'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isPendingVerification()) {
                throw ValidationException::withMessages([
                    'payment' => __('billing.errors.payment_already_processed'),
                ]);
            }

            $before = [
                'status' => $locked->status,
                'order_status' => $locked->order?->status,
            ];

            $locked->forceFill([
                'status' => 'rejected',
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'verification_note' => $cleanNote,
                'rejection_reason' => $cleanNote,
            ])->save();

            if ($locked->order !== null && $locked->order->status === 'payment_submitted') {
                $locked->order->forceFill([
                    'status' => 'pending',
                    'notes' => trim(($locked->order->notes ? $locked->order->notes."\n" : '')."Payment rejected: {$cleanNote}"),
                ])->save();
            }

            AuditLog::query()->create([
                'actor_id' => $admin->id,
                'action' => 'payment.rejected',
                'subject_type' => Payment::class,
                'subject_id' => $locked->id,
                'before' => $before,
                'after' => [
                    'status' => 'rejected',
                    'trx_id' => $locked->trx_id,
                    'rejection_reason' => $cleanNote,
                ],
                'ip_address' => $ip,
                'user_agent' => $userAgent,
            ]);

            $locked->order?->user?->notify(new BillingNotification(
                event: 'payment_rejected',
                title: 'Payment Rejected — Order '.$locked->order->order_number,
                body: 'Reason: '.$cleanNote,
                data: [
                    'order_id' => $locked->order->id,
                    'payment_id' => $locked->id,
                    'reason' => $cleanNote,
                ],
            ));

            return $locked->fresh(['order', 'verifier']);
        });
    }

    /**
     * Redeem an approved GiftCode onto the recipient's reader account.
     */
    public function redeemGiftCode(
        string $rawCode,
        User $recipient,
        ?string $ip = null,
        ?string $userAgent = null,
    ): GiftCode {
        if ($recipient->isBlocked()) {
            throw new AuthorizationException(__('billing.errors.account_blocked'));
        }

        $code = strtoupper(trim($rawCode));

        return DB::transaction(function () use ($code, $recipient, $ip, $userAgent): GiftCode {
            $gift = GiftCode::query()
                ->where('code', $code)
                ->with(['order', 'book'])
                ->lockForUpdate()
                ->first();

            if ($gift === null || $gift->status !== 'active') {
                throw ValidationException::withMessages([
                    'code' => __('billing.errors.invalid_gift_code'),
                ]);
            }

            if ((int) $gift->sender_user_id === (int) $recipient->id) {
                throw new AuthorizationException(__('billing.errors.cannot_redeem_own_gift'));
            }

            UserBook::query()->updateOrCreate(
                [
                    'user_id' => $recipient->id,
                    'book_id' => $gift->book_id,
                    'source' => 'gift',
                ],
                [
                    'order_id' => $gift->order_id,
                    'granted_by_user_id' => $gift->sender_user_id,
                    'granted_at' => now(),
                    'expires_at' => null,
                    'revoked_at' => null,
                ]
            );

            $gift->forceFill([
                'status' => 'redeemed',
                'recipient_user_id' => $recipient->id,
                'redeemed_by_user_id' => $recipient->id,
                'redeemed_at' => now(),
            ])->save();

            AuditLog::query()->create([
                'actor_id' => $recipient->id,
                'action' => 'gift.redeemed',
                'subject_type' => GiftCode::class,
                'subject_id' => $gift->id,
                'before' => ['status' => 'active'],
                'after' => ['status' => 'redeemed', 'redeemed_by_user_id' => $recipient->id, 'book_id' => $gift->book_id],
                'ip_address' => $ip,
                'user_agent' => $userAgent,
            ]);

            return $gift->fresh(['book', 'sender:id,name']);
        });
    }

    /**
     * Admin/Super Admin refunds a paid order:
     * - Reverses entitlements, gift codes, subscription activation, and author earnings.
     * - Records a negative wallet ledger entry when refunding a wallet_topup (returned via original bKash/Nagad),
     *   or credits back to account balance when the order was originally paid from wallet.
     * - Logs every refund in audit_logs.
     */
    public function refundOrder(
        Order $order,
        User $admin,
        string $reason,
        ?string $ip = null,
        ?string $userAgent = null,
        bool $allowNegativeBalance = false,
    ): Order {
        if (Gate::forUser($admin)->denies('refund', $order)) {
            throw new AuthorizationException(__('billing.errors.unauthorized_refund'));
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reason' => __('billing.errors.refund_reason_required'),
            ]);
        }

        return DB::transaction(function () use ($order, $admin, $cleanReason, $ip, $userAgent, $allowNegativeBalance): Order {
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->with(['items', 'payments', 'user', 'giftCode'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->status !== 'paid') {
                throw ValidationException::withMessages([
                    'order' => __('billing.errors.order_not_refundable'),
                ]);
            }

            $refundWindowDays = (int) (PlatformSetting::query()
                ->where('key', 'refund_window_days')
                ->value('value') ?? config('learnvow.payments.refund_window_days', 7));

            if (
                $refundWindowDays > 0
                && $lockedOrder->paid_at !== null
                && $lockedOrder->paid_at->lt(now()->subDays($refundWindowDays))
                && ! $admin->isSuperAdmin()
            ) {
                throw ValidationException::withMessages([
                    'order' => "Refunds are only allowed within {$refundWindowDays} days of payment. Contact a Super Admin for an audited policy override.",
                ]);
            }

            $before = [
                'status' => $lockedOrder->status,
                'total_poisha' => $lockedOrder->total_poisha,
            ];

            // Check Account Balance BEFORE posting wallet_topup reversal so balance cannot go negative accidentally.
            $negativeBalanceOverride = false;
            if ($lockedOrder->type === 'wallet_topup') {
                $currentBalance = (int) WalletTransaction::query()
                    ->where('user_id', $lockedOrder->user_id)
                    ->lockForUpdate()
                    ->sum('amount_poisha');

                if ($currentBalance < (int) $lockedOrder->total_poisha) {
                    if (! ($allowNegativeBalance && $admin->isSuperAdmin())) {
                        throw ValidationException::withMessages([
                            'order' => __('admin.orders.topup_refund_insufficient_balance'),
                        ]);
                    }
                    $negativeBalanceOverride = true;
                }
            }

            $verifiedPayment = $lockedOrder->payments->firstWhere('status', 'verified');
            if ($verifiedPayment !== null) {
                if ($verifiedPayment->method === 'manual') {
                    $this->driver('manual')->refund($verifiedPayment, $cleanReason);
                } else {
                    $verifiedPayment->forceFill([
                        'status' => 'refunded',
                        'verification_note' => trim(($verifiedPayment->verification_note ? $verifiedPayment->verification_note.' | ' : '')."Refunded: {$cleanReason}"),
                    ])->save();
                }
            }

            // 1. Revoke book & gift entitlements + any offline download grants for this order
            UserBook::query()
                ->where('order_id', $lockedOrder->id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            OfflineDownload::query()
                ->where('order_id', $lockedOrder->id)
                ->whereNull('revoked_at')
                ->update([
                    'status' => 'revoked',
                    'revoked_at' => now(),
                    'revoked_reason' => "Order refunded: {$cleanReason}",
                ]);

            PdfDownload::query()
                ->where('order_id', $lockedOrder->id)
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                    'revoked_reason' => "Order refunded: {$cleanReason}",
                ]);

            // Release coupon usage slot when a coupon-discounted order is refunded.
            if ($lockedOrder->coupon_id !== null) {
                Coupon::query()
                    ->whereKey($lockedOrder->coupon_id)
                    ->where('used_count', '>', 0)
                    ->decrement('used_count');
            }

            // 2. Revoke any gift code generated from this order
            GiftCode::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', '!=', 'revoked')
                ->update([
                    'status' => 'revoked',
                    'revoked_at' => now(),
                ]);

            // 3. Reverse author sale earnings
            $itemIds = $lockedOrder->items->pluck('id')->all();
            if ($itemIds !== []) {
                AuthorEarning::query()
                    ->whereIn('order_item_id', $itemIds)
                    ->update(['status' => 'reversed']);
            }

            // 4. Reverse subscription if subscription order
            if ($lockedOrder->type === 'subscription' && $verifiedPayment !== null) {
                $subscription = Subscription::query()
                    ->where('user_id', $lockedOrder->user_id)
                    ->where('latest_payment_id', $verifiedPayment->id)
                    ->first();

                if ($subscription !== null) {
                    $subscription->forceFill([
                        'status' => 'expired',
                        'ends_at' => now(),
                        'grace_ends_at' => null,
                        'auto_renew_from_wallet' => false,
                    ])->save();

                    SubscriptionEvent::query()->create([
                        'subscription_id' => $subscription->id,
                        'user_id' => $lockedOrder->user_id,
                        'event_type' => 'refunded',
                        'payload' => ['order_id' => $lockedOrder->id, 'reason' => $cleanReason],
                        'occurred_at' => now(),
                    ]);

                    $this->syncUserPlan($lockedOrder->user);
                }
            }

            // 5. Wallet ledger reversal where applicable
            $walletTxId = null;
            if ($lockedOrder->type === 'wallet_topup') {
                // Top-up money is refunded via original bKash/Nagad method -> record negative wallet ledger entry.
                $tx = WalletTransaction::record(
                    user: $lockedOrder->user,
                    type: 'debit_refund_reversal',
                    amountPoisha: -((int) $lockedOrder->total_poisha),
                    reference: $lockedOrder->order_number,
                    description: "Top-up refund reversal ({$lockedOrder->order_number}): {$cleanReason}",
                    referenceModel: $lockedOrder,
                    actor: $admin,
                );
                $walletTxId = $tx->id;
            } elseif ($verifiedPayment !== null && $verifiedPayment->method === 'wallet') {
                // Order originally paid from Account Balance -> refund back to Account Balance.
                $tx = WalletTransaction::record(
                    user: $lockedOrder->user,
                    type: 'credit_refund',
                    amountPoisha: (int) $lockedOrder->total_poisha,
                    reference: $lockedOrder->order_number,
                    description: "Order refund to account balance ({$lockedOrder->order_number}): {$cleanReason}",
                    referenceModel: $lockedOrder,
                    actor: $admin,
                );
                $walletTxId = $tx->id;
            }

            $lockedOrder->forceFill([
                'status' => 'refunded',
                'refunded_at' => now(),
                'refund_reason' => $cleanReason,
            ])->save();

            AuditLog::query()->create([
                'actor_id' => $admin->id,
                'action' => 'order.refunded',
                'subject_type' => Order::class,
                'subject_id' => $lockedOrder->id,
                'before' => $before,
                'after' => [
                    'status' => 'refunded',
                    'refund_reason' => $cleanReason,
                    'wallet_transaction_id' => $walletTxId,
                    'negative_balance_override' => $negativeBalanceOverride,
                ],
                'ip_address' => $ip,
                'user_agent' => $userAgent,
            ]);

            $lockedOrder->user?->notify(new BillingNotification(
                event: 'order_refunded',
                title: 'Order Refunded — '.$lockedOrder->order_number,
                body: 'Your order has been refunded via original payment method. Reason: '.$cleanReason,
                data: ['order_id' => $lockedOrder->id, 'reason' => $cleanReason],
            ));

            return $lockedOrder->fresh(['items', 'payments', 'giftCode']);
        });
    }

    /**
     * Start the 7-day LearnVow Premium free trial — strictly ONCE per user.
     */
    public function startFreeTrial(
        User $user,
        ?SubscriptionPlan $plan = null,
        bool $autoRenewFromWallet = false,
    ): Subscription {
        if ($user->isBlocked()) {
            throw new AuthorizationException(__('billing.errors.account_blocked'));
        }

        if ($this->hasUsedFreeTrial($user)) {
            throw ValidationException::withMessages([
                'subscription' => __('billing.errors.trial_already_used'),
            ]);
        }

        if ($user->canUsePremium()) {
            throw ValidationException::withMessages([
                'subscription' => __('billing.errors.already_premium'),
            ]);
        }

        $plan ??= $this->defaultPremiumPlan();
        $trialDays = max(1, (int) ($plan->trial_days ?: config('learnvow.money.trial_days', 7)));
        $now = now();
        $trialEndsAt = $now->copy()->addDays($trialDays);

        return DB::transaction(function () use ($user, $plan, $autoRenewFromWallet, $now, $trialEndsAt): Subscription {
            $subscription = Subscription::query()->create([
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'status' => 'trial',
                'auto_renew_from_wallet' => $autoRenewFromWallet,
                'trial_ends_at' => $trialEndsAt,
                'starts_at' => $now,
                'ends_at' => $trialEndsAt,
                'grace_ends_at' => null,
                'cancelled_at' => null,
            ]);

            SubscriptionEvent::query()->create([
                'subscription_id' => $subscription->id,
                'user_id' => $user->id,
                'event_type' => 'trial_started',
                'payload' => [
                    'trial_days' => $plan->trial_days,
                    'trial_ends_at' => $trialEndsAt->toIso8601String(),
                    'auto_renew_from_wallet' => $autoRenewFromWallet,
                ],
                'occurred_at' => $now,
            ]);

            $user->forceFill(['plan' => 'premium'])->save();

            return $subscription->fresh('plan');
        });
    }

    public function hasUsedFreeTrial(User $user): bool
    {
        return Subscription::query()
            ->where('user_id', $user->id)
            ->whereNotNull('trial_ends_at')
            ->exists()
            || SubscriptionEvent::query()
                ->where('user_id', $user->id)
                ->where('event_type', 'trial_started')
                ->exists();
    }

    /**
     * Store explicit user consent for Account Balance auto-renewal of LearnVow Premium.
     */
    public function setWalletAutoRenewConsent(Subscription $subscription, User $user, bool $consent): Subscription
    {
        if ($subscription->user_id !== $user->id) {
            throw new AuthorizationException(__('billing.errors.unauthorized_subscription'));
        }

        $subscription->forceFill([
            'auto_renew_from_wallet' => $consent,
        ])->save();

        SubscriptionEvent::query()->create([
            'subscription_id' => $subscription->id,
            'user_id' => $user->id,
            'event_type' => $consent ? 'wallet_auto_renew_enabled' : 'wallet_auto_renew_disabled',
            'payload' => ['auto_renew_from_wallet' => $consent],
            'occurred_at' => now(),
        ]);

        return $subscription->fresh('plan');
    }

    /**
     * Cancel LearnVow Premium — disables auto-renewal while preserving full access until ends_at.
     */
    public function cancelSubscription(Subscription $subscription, User $user, ?string $reason = null): Subscription
    {
        if ($subscription->user_id !== $user->id) {
            throw new AuthorizationException(__('billing.errors.unauthorized_subscription'));
        }

        if (! in_array($subscription->status, ['trial', 'active', 'grace'], true)) {
            throw ValidationException::withMessages([
                'subscription' => __('billing.errors.subscription_not_cancellable'),
            ]);
        }

        $subscription->forceFill([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'auto_renew_from_wallet' => false,
        ])->save();

        SubscriptionEvent::query()->create([
            'subscription_id' => $subscription->id,
            'user_id' => $user->id,
            'event_type' => 'cancelled',
            'payload' => [
                'reason' => $reason,
                'access_until' => $subscription->ends_at?->toIso8601String(),
            ],
            'occurred_at' => now(),
        ]);

        return $subscription->fresh('plan');
    }

    /**
     * Daily scheduled job for LearnVow Premium lifecycle:
     * (a) Wallet auto-renewal if user consented + has sufficient balance
     * (b) Reminders at 3 days and 1 day before ends_at
     * (c) 3-day grace period when ends_at passes without renewal
     * (d) Downgrade to Free when grace expires or cancelled ends_at passes — bought books unaffected
     *
     * @return array{wallet_renewed: int, reminders_3d: int, reminders_1d: int, entered_grace: int, downgraded_to_free: int}
     */
    public function processDailySubscriptionLifecycle(?Carbon $now = null): array
    {
        $now ??= now();
        $summary = [
            'wallet_renewed' => 0,
            'reminders_3d' => 0,
            'reminders_1d' => 0,
            'entered_grace' => 0,
            'downgraded_to_free' => 0,
        ];

        $subscriptions = Subscription::query()
            ->whereIn('status', ['trial', 'active', 'grace', 'cancelled'])
            ->with(['user', 'plan'])
            ->get();

        foreach ($subscriptions as $subscription) {
            $user = $subscription->user;
            $plan = $subscription->plan ?? $this->defaultPremiumPlan();
            if ($user === null || $subscription->ends_at === null) {
                continue;
            }

            // 1. Cancelled subscriptions expire cleanly once ends_at passes (no grace, no auto-renew).
            if ($subscription->status === 'cancelled') {
                if ($subscription->ends_at->lessThanOrEqualTo($now)) {
                    $this->downgradeSubscriptionToFree($subscription, $now, 'cancelled_period_ended');
                    $summary['downgraded_to_free']++;
                }

                continue;
            }

            // 2. Grace subscriptions: allow wallet auto-renew if user topped up + consented; else expire once grace_ends_at passes.
            if ($subscription->status === 'grace') {
                if ($this->attemptWalletAutoRenew($subscription, $user, $plan, $now)) {
                    $summary['wallet_renewed']++;

                    continue;
                }

                $graceEndsAt = $subscription->grace_ends_at ?? $subscription->ends_at->copy()->addDays($plan->grace_days ?: 3);
                if ($graceEndsAt->lessThanOrEqualTo($now)) {
                    $this->downgradeSubscriptionToFree($subscription, $now, 'grace_expired');
                    $summary['downgraded_to_free']++;
                }

                continue;
            }

            // 3. Active / trial subscriptions whose ends_at has arrived or passed
            if ($subscription->ends_at->lessThanOrEqualTo($now)) {
                if ($this->attemptWalletAutoRenew($subscription, $user, $plan, $now)) {
                    $summary['wallet_renewed']++;

                    continue;
                }

                // Enter 3-day grace period
                $graceDays = max(1, (int) ($plan->grace_days ?: config('learnvow.money.grace_days', 3)));
                $graceEndsAt = $subscription->ends_at->copy()->addDays($graceDays);

                $subscription->forceFill([
                    'status' => 'grace',
                    'grace_ends_at' => $graceEndsAt,
                ])->save();

                SubscriptionEvent::query()->create([
                    'subscription_id' => $subscription->id,
                    'user_id' => $user->id,
                    'event_type' => 'entered_grace',
                    'payload' => ['grace_ends_at' => $graceEndsAt->toIso8601String()],
                    'occurred_at' => $now,
                ]);

                $user->notify(new BillingNotification(
                    event: 'subscription_grace',
                    title: 'LearnVow Premium — 3-Day Grace Period',
                    body: 'Renew via bKash/Nagad or top up your account balance before '.$graceEndsAt->format('d M Y').' to keep Premium access.',
                    data: ['subscription_id' => $subscription->id, 'grace_ends_at' => $graceEndsAt->toIso8601String()],
                ));

                $summary['entered_grace']++;

                continue;
            }

            // 4. Upcoming expiry reminders at 3 days and 1 day before ends_at (idempotent per renewal cycle)
            $hoursRemaining = $now->diffInHours($subscription->ends_at, false);

            if ($hoursRemaining > 24 && $hoursRemaining <= 72) {
                if ($this->sendRenewalReminderOnce($subscription, $user, 'reminder_3d', 3, $now)) {
                    $summary['reminders_3d']++;
                }
            } elseif ($hoursRemaining > 0 && $hoursRemaining <= 24) {
                if ($this->sendRenewalReminderOnce($subscription, $user, 'reminder_1d', 1, $now)) {
                    $summary['reminders_1d']++;
                }
            }
        }

        return $summary;
    }

    /**
     * Signature-verified payment gateway webhook entry point (stub at launch).
     *
     * @return array<string, mixed>
     */
    public function handleGatewayWebhook(string $driverName, Request $request): array
    {
        $driver = $this->driver($driverName);

        if (! $driver->verifyWebhookSignature($request)) {
            throw new AuthorizationException('Invalid payment webhook signature.');
        }

        $result = $driver->handleWebhook($request);

        AuditLog::query()->create([
            'actor_id' => null,
            'action' => 'payment.webhook_received',
            'subject_type' => Payment::class,
            'subject_id' => null,
            'before' => null,
            'after' => [
                'driver' => $driver->name(),
                'result' => $result,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return $result;
    }

    /**
     * Daily reconciliation comparing manual payments, orders, entitlements, and wallet credits.
     *
     * @return array<string, mixed>
     */
    public function reconcileManualPayments(?Carbon $date = null): array
    {
        $targetDate = ($date ?? now())->copy();
        $start = $targetDate->copy()->startOfDay();
        $end = $targetDate->copy()->endOfDay();

        $payments = Payment::query()
            ->where('method', 'manual')
            ->whereBetween('created_at', [$start, $end])
            ->with(['order.items', 'order.giftCode'])
            ->get();

        $anomalies = [];
        $verifiedTotalPoisha = 0;
        $submittedCount = 0;
        $verifiedCount = 0;
        $rejectedCount = 0;
        $duplicateFlaggedCount = 0;

        foreach ($payments as $payment) {
            if ($payment->isPendingVerification()) {
                $submittedCount++;
            } elseif ($payment->status === 'verified') {
                $verifiedCount++;
                $verifiedTotalPoisha += (int) $payment->amount_poisha;
            } elseif ($payment->status === 'rejected') {
                $rejectedCount++;
            }

            if ($payment->duplicate_trx_flagged) {
                $duplicateFlaggedCount++;
                $anomalies[] = [
                    'type' => 'duplicate_trx_attempts',
                    'payment_id' => $payment->id,
                    'trx_id' => $payment->trx_id,
                    'attempts' => $payment->duplicate_attempts_count,
                ];
            }

            if ($payment->amount_mismatch || ($payment->order && $payment->amount_poisha !== $payment->order->total_poisha)) {
                $anomalies[] = [
                    'type' => 'amount_mismatch',
                    'payment_id' => $payment->id,
                    'trx_id' => $payment->trx_id,
                    'submitted_poisha' => $payment->amount_poisha,
                    'expected_poisha' => $payment->order?->total_poisha,
                ];
            }

            if ($payment->status === 'verified' && $payment->order !== null) {
                if (! in_array($payment->order->status, ['paid', 'refunded'], true)) {
                    $anomalies[] = [
                        'type' => 'verified_payment_unpaid_order',
                        'payment_id' => $payment->id,
                        'order_id' => $payment->order->id,
                    ];
                }

                if ($payment->order->status === 'paid' && $payment->order->type === 'book') {
                    $hasEntitlement = UserBook::query()->where('order_id', $payment->order->id)->exists();
                    if (! $hasEntitlement) {
                        $anomalies[] = [
                            'type' => 'missing_book_entitlement',
                            'payment_id' => $payment->id,
                            'order_id' => $payment->order->id,
                        ];
                    }
                }

                if ($payment->order->status === 'paid' && $payment->order->type === 'wallet_topup') {
                    $hasCredit = WalletTransaction::query()
                        ->where('reference_type', Order::class)
                        ->where('reference_id', $payment->order->id)
                        ->where('type', 'credit_topup')
                        ->exists();

                    if (! $hasCredit) {
                        $anomalies[] = [
                            'type' => 'missing_wallet_credit',
                            'payment_id' => $payment->id,
                            'order_id' => $payment->order->id,
                        ];
                    }
                }
            }
        }

        $report = [
            'date' => $targetDate->toDateString(),
            'total_manual_payments' => $payments->count(),
            'submitted_count' => $submittedCount,
            'verified_count' => $verifiedCount,
            'rejected_count' => $rejectedCount,
            'verified_total_poisha' => $verifiedTotalPoisha,
            'duplicate_flagged_count' => $duplicateFlaggedCount,
            'anomaly_count' => count($anomalies),
            'anomalies' => $anomalies,
        ];

        AuditLog::query()->create([
            'actor_id' => null,
            'action' => 'billing.daily_reconciliation',
            'subject_type' => Payment::class,
            'subject_id' => null,
            'before' => null,
            'after' => $report,
        ]);

        return $report;
    }

    public function defaultPremiumPlan(): SubscriptionPlan
    {
        $settings = $this->admin->currentSettings();

        $plan = SubscriptionPlan::query()
            ->whereIn('slug', ['learnvow-premium-monthly', 'learnvow-premium'])
            ->orderByRaw("CASE WHEN slug = 'learnvow-premium-monthly' THEN 0 ELSE 1 END")
            ->first();

        if ($plan === null) {
            return SubscriptionPlan::query()->create([
                'slug' => 'learnvow-premium-monthly',
                'name' => 'LearnVow Premium',
                'name_bn' => 'লার্নভাউ প্রিমিয়াম',
                'description' => 'Read all subscription-included ebooks and listen to audiobooks ad-free for ৳99/month with a 7-day free trial.',
                'price_poisha' => (int) $settings['premium_monthly_poisha'],
                'currency' => (string) config('learnvow.money.currency', 'BDT'),
                'billing_interval' => 'month',
                'billing_interval_count' => 1,
                'trial_days' => (int) $settings['trial_days'],
                'grace_days' => (int) $settings['grace_days'],
                'is_active' => true,
                'features' => ['all_paid_ebooks', 'all_audiobooks', 'ad_free', 'sync_3_devices'],
            ]);
        }

        $dirty = false;
        if ((int) $plan->price_poisha !== (int) $settings['premium_monthly_poisha']) {
            $plan->price_poisha = (int) $settings['premium_monthly_poisha'];
            $dirty = true;
        }
        if ((int) $plan->trial_days !== (int) $settings['trial_days']) {
            $plan->trial_days = (int) $settings['trial_days'];
            $dirty = true;
        }
        if ((int) $plan->grace_days !== (int) $settings['grace_days']) {
            $plan->grace_days = (int) $settings['grace_days'];
            $dirty = true;
        }

        if ($dirty) {
            $plan->save();
        }

        return $plan->fresh();
    }

    /**
     * Activate entitlements / gift code / wallet credit / subscription once an order transitions to paid.
     */
    private function activatePaidOrder(Order $order, Payment $payment, ?User $actor = null): void
    {
        $order->forceFill([
            'status' => 'paid',
            'paid_at' => now(),
        ])->save();

        // Ensure book entitlements exist (OrderObserver handles paid book orders; idempotent updateOrCreate guarantees 1 row)
        if ($order->type === 'book') {
            $this->entitlements->grantForPaidOrder($order);
            $this->recordSaleAuthorEarnings($order);

            if ($order->user !== null && $order->user->plan === 'free') {
                $order->user->forceFill(['plan' => 'pay_per_book'])->save();
            }

            return;
        }

        if ($order->type === 'gift') {
            $item = $order->items()->first();
            if ($item !== null && $item->book_id !== null) {
                $isDirectRecipient = $order->recipient_user_id !== null;
                GiftCode::query()->firstOrCreate(
                    ['order_id' => $order->id],
                    [
                        'code' => GiftCode::generateUniqueCode(),
                        'book_id' => $item->book_id,
                        'sender_user_id' => $order->user_id,
                        'recipient_user_id' => $order->recipient_user_id,
                        'recipient_contact' => (string) ($order->recipient_contact ?: ''),
                        'message' => $order->gift_message,
                        'status' => $isDirectRecipient ? 'redeemed' : 'active',
                        'redeemed_by_user_id' => $isDirectRecipient ? $order->recipient_user_id : null,
                        'redeemed_at' => $isDirectRecipient ? now() : null,
                    ]
                );
            }

            $this->recordSaleAuthorEarnings($order);

            return;
        }

        if ($order->type === 'wallet_topup' && $order->user !== null) {
            $alreadyCredited = WalletTransaction::query()
                ->where('reference_type', Order::class)
                ->where('reference_id', $order->id)
                ->where('type', 'credit_topup')
                ->exists();

            if (! $alreadyCredited) {
                WalletTransaction::record(
                    user: $order->user,
                    type: 'credit_topup',
                    amountPoisha: (int) $order->total_poisha,
                    reference: $payment->trx_id ?: $order->order_number,
                    description: "Account balance top-up ({$order->order_number})",
                    referenceModel: $order,
                    actor: $actor,
                );
            }

            return;
        }

        if ($order->type === 'subscription' && $order->user !== null) {
            $plan = $this->defaultPremiumPlan();
            $this->activateOrExtendSubscription($order->user, $plan, $payment, now());

            return;
        }

        if ($order->type === 'print_pdf') {
            $this->recordSaleAuthorEarnings($order);
            app(PrintService::class)->provisionPrintPdfDownload($order);

            return;
        }

        if ($order->type === 'print') {
            $this->recordSaleAuthorEarnings($order);
        }
    }

    public function recordSaleAuthorEarnings(Order $order): void
    {
        $items = $order->items()->with('book')->get();
        foreach ($items as $item) {
            if ($item->book === null) {
                continue;
            }

            AuthorEarning::query()->firstOrCreate(
                ['order_item_id' => $item->id],
                [
                    'author_id' => $item->book->author_id,
                    'book_id' => $item->book_id,
                    'source' => 'sale',
                    'period_month' => now()->format('Y-m'),
                    'gross_poisha' => $item->gross_poisha,
                    'fee_poisha' => $item->fee_poisha,
                    'share_pct' => $item->author_share_pct,
                    'net_poisha' => $item->author_share,
                    'status' => 'available',
                ]
            );
        }
    }

    private function activateOrExtendSubscription(
        User $user,
        SubscriptionPlan $plan,
        Payment $payment,
        Carbon $now,
        string $eventType = 'activated',
    ): Subscription {
        $subscription = Subscription::query()
            ->where('user_id', $user->id)
            ->where('subscription_plan_id', $plan->id)
            ->latest('id')
            ->first();

        $intervalCount = max(1, (int) ($plan->billing_interval_count ?: 1));

        if ($subscription === null) {
            $endsAt = $now->copy()->addMonths($intervalCount);
            $subscription = Subscription::query()->create([
                'user_id' => $user->id,
                'subscription_plan_id' => $plan->id,
                'status' => 'active',
                'auto_renew_from_wallet' => false,
                'starts_at' => $now,
                'ends_at' => $endsAt,
                'grace_ends_at' => null,
                'cancelled_at' => null,
                'latest_payment_id' => $payment->id,
            ]);
        } else {
            $baseDate = ($subscription->ends_at !== null && $subscription->ends_at->isFuture())
                ? $subscription->ends_at->copy()
                : $now->copy();

            $newEndsAt = $baseDate->addMonths($intervalCount);
            $subscription->forceFill([
                'status' => 'active',
                'starts_at' => $subscription->starts_at ?? $now,
                'ends_at' => $newEndsAt,
                'grace_ends_at' => null,
                'cancelled_at' => null,
                'latest_payment_id' => $payment->id,
            ])->save();

            if ($eventType === 'activated') {
                $eventType = 'renewed';
            }
        }

        SubscriptionEvent::query()->create([
            'subscription_id' => $subscription->id,
            'user_id' => $user->id,
            'event_type' => $eventType,
            'payload' => [
                'payment_id' => $payment->id,
                'method' => $payment->method,
                'ends_at' => $subscription->ends_at?->toIso8601String(),
            ],
            'occurred_at' => $now,
        ]);

        $user->forceFill(['plan' => 'premium'])->save();

        return $subscription;
    }

    private function attemptWalletAutoRenew(
        Subscription $subscription,
        User $user,
        SubscriptionPlan $plan,
        Carbon $now,
    ): bool {
        if (! $subscription->auto_renew_from_wallet || $user->isBlocked()) {
            return false;
        }

        $pricePoisha = (int) $plan->price_poisha;

        return DB::transaction(function () use ($subscription, $user, $plan, $pricePoisha, $now): bool {
            $balance = (int) WalletTransaction::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->sum('amount_poisha');

            if ($balance < $pricePoisha) {
                return false;
            }

            $order = $this->createSubscriptionOrder($user, $plan, 'wallet');

            WalletTransaction::record(
                user: $user,
                type: 'debit_subscription_renew',
                amountPoisha: -$pricePoisha,
                reference: $order->order_number,
                description: "LearnVow Premium auto-renewal ({$order->order_number})",
                referenceModel: $order,
                actor: $user,
            );

            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'user_id' => $user->id,
                'method' => 'wallet',
                'provider' => 'wallet',
                'trx_id' => null,
                'amount_poisha' => $pricePoisha,
                'fee_poisha' => 0,
                'currency' => $plan->currency ?: 'BDT',
                'status' => 'verified',
                'verified_at' => $now,
                'verification_note' => 'Auto-renewed from account balance with stored user consent',
                'meta' => ['driver' => 'wallet', 'auto_renew' => true],
            ]);

            $order->forceFill([
                'status' => 'paid',
                'paid_at' => $now,
            ])->save();

            $this->activateOrExtendSubscription($user, $plan, $payment, $now, 'renewed_from_wallet');

            $user->notify(new BillingNotification(
                event: 'subscription_renewed',
                title: 'LearnVow Premium Auto-Renewed',
                body: 'Your LearnVow Premium plan was renewed from your account balance.',
                data: ['order_id' => $order->id, 'subscription_id' => $subscription->id],
            ));

            return true;
        });
    }

    private function sendRenewalReminderOnce(
        Subscription $subscription,
        User $user,
        string $eventType,
        int $daysLeft,
        Carbon $now,
    ): bool {
        $cycleKey = $subscription->ends_at?->toDateString();

        $alreadySent = SubscriptionEvent::query()
            ->where('subscription_id', $subscription->id)
            ->where('event_type', $eventType)
            ->get()
            ->contains(fn (SubscriptionEvent $ev): bool => ($ev->payload['cycle_ends_on'] ?? null) === $cycleKey);

        if ($alreadySent) {
            return false;
        }

        SubscriptionEvent::query()->create([
            'subscription_id' => $subscription->id,
            'user_id' => $user->id,
            'event_type' => $eventType,
            'payload' => [
                'days_left' => $daysLeft,
                'cycle_ends_on' => $cycleKey,
            ],
            'occurred_at' => $now,
        ]);

        $premiumBdt = intdiv(max(0, (int) ($this->admin->currentSettings()['premium_monthly_poisha'] ?? 9900)), 100);
        $user->notify(new BillingNotification(
            event: $eventType,
            title: "LearnVow Premium expires in {$daysLeft} day(s)",
            body: "Renew via bKash/Nagad or keep ৳{$premiumBdt} in your account balance with auto-renew enabled.",
            data: ['subscription_id' => $subscription->id, 'days_left' => $daysLeft],
        ));

        return true;
    }

    private function downgradeSubscriptionToFree(Subscription $subscription, Carbon $now, string $reason): void
    {
        $subscription->forceFill([
            'status' => 'expired',
            'grace_ends_at' => null,
            'auto_renew_from_wallet' => false,
        ])->save();

        SubscriptionEvent::query()->create([
            'subscription_id' => $subscription->id,
            'user_id' => $subscription->user_id,
            'event_type' => 'downgraded_to_free',
            'payload' => ['reason' => $reason],
            'occurred_at' => $now,
        ]);

        // Recompute plan from live entitlements so buyers with owned books downgrade to pay_per_book, not free.
        if ($subscription->user !== null) {
            $this->syncUserPlan($subscription->user);
            $subscription->user->notify(new BillingNotification(
                event: 'subscription_expired',
                title: 'LearnVow Premium Ended — Switched to Free Plan',
                body: 'Your subscription has ended. Any books you bought remain permanently in your library.',
                data: ['subscription_id' => $subscription->id, 'reason' => $reason],
            ));
        }
    }

    private function syncUserPlan(User $user): void
    {
        if ($user->canUsePremium()) {
            $user->forceFill(['plan' => 'premium'])->save();

            return;
        }

        $hasOwned = UserBook::query()
            ->where('user_id', $user->id)
            ->whereIn('source', ['owned', 'gift'])
            ->active()
            ->exists();

        $user->forceFill(['plan' => $hasOwned ? 'pay_per_book' : 'free'])->save();
    }

    /**
     * Validate a coupon against a specific book and return discount preview in integer poisha.
     *
     * @return array{coupon_code: string, type: string, value: int, subtotal_poisha: int, discount_poisha: int, final_poisha: int}
     */
    public function previewCouponForBook(User $buyer, Book $book, string $couponCode): array
    {
        $subtotalPoisha = $book->effectivePricePoisha();
        [$coupon, $discountPoisha] = $this->resolveCouponDiscount($buyer, $couponCode, $subtotalPoisha, $book);

        return [
            'coupon_code' => (string) $coupon->code,
            'type' => (string) $coupon->type,
            'value' => (int) $coupon->value,
            'subtotal_poisha' => $subtotalPoisha,
            'discount_poisha' => $discountPoisha,
            'final_poisha' => max(0, $subtotalPoisha - $discountPoisha),
        ];
    }

    /**
     * @return array{0: ?Coupon, 1: int}
     */
    private function resolveCouponDiscount(User $buyer, ?string $couponCode, int $subtotalPoisha, ?Book $book = null, bool $lockForUpdate = false): array
    {
        if ($couponCode === null || trim($couponCode) === '') {
            return [null, 0];
        }

        $couponQuery = Coupon::query()
            ->where('code', strtoupper(trim($couponCode)))
            ->where('is_active', true);

        if ($lockForUpdate) {
            $couponQuery->lockForUpdate();
        }

        $coupon = $couponQuery->first();

        if ($coupon === null) {
            throw ValidationException::withMessages([
                'coupon_code' => __('billing.errors.invalid_coupon'),
            ]);
        }

        if ($coupon->book_id !== null && ($book === null || (int) $coupon->book_id !== (int) $book->id)) {
            throw ValidationException::withMessages([
                'coupon_code' => __('billing.errors.invalid_coupon'),
            ]);
        }

        if (($coupon->starts_at && $coupon->starts_at->isFuture()) || ($coupon->expires_at && $coupon->expires_at->isPast())) {
            throw ValidationException::withMessages([
                'coupon_code' => __('billing.errors.invalid_coupon'),
            ]);
        }

        if ($coupon->usage_limit !== null && $coupon->used_count >= $coupon->usage_limit) {
            throw ValidationException::withMessages([
                'coupon_code' => __('billing.errors.invalid_coupon'),
            ]);
        }

        if ($subtotalPoisha < (int) $coupon->min_order_poisha) {
            throw ValidationException::withMessages([
                'coupon_code' => __('billing.errors.coupon_min_order'),
            ]);
        }

        $usedByUser = Order::query()
            ->where('user_id', $buyer->id)
            ->where('coupon_id', $coupon->id)
            ->whereIn('status', ['pending', 'payment_submitted', 'paid'])
            ->count();

        if ($usedByUser >= (int) $coupon->per_user_limit) {
            throw ValidationException::withMessages([
                'coupon_code' => __('billing.errors.coupon_already_used'),
            ]);
        }

        $discount = $coupon->type === 'percent'
            ? intdiv($subtotalPoisha * (int) $coupon->value, 100)
            : (int) $coupon->value;

        if ($coupon->max_discount_poisha !== null) {
            $discount = min($discount, (int) $coupon->max_discount_poisha);
        }

        $discount = max(0, min($subtotalPoisha, $discount));

        return [$coupon, $discount];
    }
}
