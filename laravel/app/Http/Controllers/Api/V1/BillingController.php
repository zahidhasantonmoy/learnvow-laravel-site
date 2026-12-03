<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\GiftCode;
use App\Models\Order;
use App\Models\ReadingProgress;
use App\Models\Subscription;
use App\Models\SubscriptionEvent;
use App\Models\UserBook;
use App\Models\WalletTransaction;
use App\Services\BillingService;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BillingController extends Controller
{
    public function __construct(
        private readonly BillingService $billing,
        private readonly InvoiceService $invoices,
    ) {}

    public function createOrder(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:book,gift,wallet_topup,subscription'],
            'book_slug' => ['required_if:type,book,gift', 'nullable', 'string', 'exists:books,slug'],
            'coupon_code' => ['nullable', 'string', 'max:64'],
            'recipient_contact' => ['required_if:type,gift', 'nullable', 'string', 'max:120'],
            'gift_message' => ['nullable', 'string', 'max:500'],
            'amount_poisha' => ['required_if:type,wallet_topup', 'nullable', 'integer'],
            'payment_method' => ['nullable', 'in:manual,wallet'],
        ]);

        $user = $request->user();
        $method = (string) ($validated['payment_method'] ?? 'manual');

        $order = match ($validated['type']) {
            'book' => $this->billing->createBookOrder(
                buyer: $user,
                book: Book::query()->where('slug', $validated['book_slug'])->firstOrFail(),
                paymentMethod: $method,
                couponCode: $validated['coupon_code'] ?? null,
            ),
            'gift' => $this->billing->createGiftOrder(
                sender: $user,
                book: Book::query()->where('slug', $validated['book_slug'])->firstOrFail(),
                recipientContact: (string) $validated['recipient_contact'],
                message: $validated['gift_message'] ?? null,
                paymentMethod: $method,
            ),
            'wallet_topup' => $this->billing->createWalletTopupOrder(
                user: $user,
                amountPoisha: (int) $validated['amount_poisha'],
            ),
            'subscription' => $this->billing->createSubscriptionOrder(
                user: $user,
                paymentMethod: $method,
            ),
        };

        return response()->json([
            'data' => $order->load('items'),
            'manual_accounts' => config('learnvow.payments.manual_accounts', []),
        ], 201);
    }

    public function submitManualPayment(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'provider' => ['required', 'in:bkash,nagad'],
            'trx_id' => ['required', 'string', 'max:100'],
            'amount_poisha' => ['required', 'integer', 'min:1'],
            'sender_number' => ['nullable', 'string', 'max:32'],
        ]);

        $order = Order::query()->findOrFail((int) $validated['order_id']);

        $payment = $this->billing->submitManualPayment(
            order: $order,
            user: $request->user(),
            provider: (string) $validated['provider'],
            trxId: (string) $validated['trx_id'],
            amountPoisha: (int) $validated['amount_poisha'],
            senderNumber: $validated['sender_number'] ?? null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'data' => $payment->load('order'),
            'message' => __('billing.flash.payment_submitted'),
        ], 201);
    }

    public function payWithWallet(Request $request, Order $order): JsonResponse
    {
        $payment = $this->billing->payOrderWithWallet(
            order: $order,
            user: $request->user(),
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'data' => $payment->load(['order', 'order.giftCode']),
            'balance_poisha' => $request->user()->walletBalancePoisha(),
        ]);
    }

    public function giftBook(Request $request, string $slug): JsonResponse
    {
        $validated = $request->validate([
            'recipient_contact' => ['required', 'string', 'max:120'],
            'message' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['nullable', 'in:manual,wallet'],
        ]);

        $book = Book::query()->where('slug', $slug)->firstOrFail();
        $method = (string) ($validated['payment_method'] ?? 'manual');

        $order = $this->billing->createGiftOrder(
            sender: $request->user(),
            book: $book,
            recipientContact: (string) $validated['recipient_contact'],
            message: $validated['message'] ?? null,
            paymentMethod: $method,
        );

        if ($method === 'wallet') {
            $payment = $this->billing->payOrderWithWallet($order, $request->user(), $request->ip(), $request->userAgent());

            return response()->json([
                'data' => $order->fresh(['items', 'giftCode']),
                'payment' => $payment,
            ], 201);
        }

        return response()->json([
            'data' => $order->load('items'),
            'manual_accounts' => config('learnvow.payments.manual_accounts', []),
        ], 201);
    }

    public function redeemGift(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        $gift = $this->billing->redeemGiftCode(
            rawCode: (string) $validated['code'],
            recipient: $request->user(),
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'data' => $gift,
            'message' => __('billing.gift.redeem_success'),
        ]);
    }

    public function giftHistory(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'sent' => GiftCode::query()
                ->where('sender_user_id', $user->id)
                ->with(['book:id,title,slug', 'redeemedBy:id,name'])
                ->latest('id')
                ->get(),
            'received' => GiftCode::query()
                ->where('redeemed_by_user_id', $user->id)
                ->with(['book:id,title,slug', 'sender:id,name'])
                ->latest('redeemed_at')
                ->get(),
        ]);
    }

    public function validateCoupon(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_slug' => ['required', 'string', 'exists:books,slug'],
            'coupon_code' => ['required', 'string', 'max:64'],
        ]);

        $book = Book::query()->where('slug', $validated['book_slug'])->where('status', 'published')->firstOrFail();

        return response()->json([
            'data' => $this->billing->previewCouponForBook($request->user(), $book, (string) $validated['coupon_code']),
        ]);
    }

    public function invoice(Request $request, Order $order): Response
    {
        Gate::authorize('downloadInvoice', $order);

        return $this->invoices->downloadResponse($order);
    }

    public function myLibrary(Request $request): JsonResponse
    {
        $user = $request->user();

        $entitlements = UserBook::query()
            ->where('user_id', $user->id)
            ->active()
            ->with(['book' => fn ($q) => $q->with('author:id,pen_name,pen_name_en,slug')])
            ->latest('granted_at')
            ->get();

        $progressByBook = ReadingProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('book_id', $entitlements->pluck('book_id')->all())
            ->get()
            ->keyBy('book_id');

        $data = $entitlements
            ->filter(fn (UserBook $ub) => $ub->book !== null)
            ->map(function (UserBook $ub) use ($progressByBook): array {
                $progress = $progressByBook->get($ub->book_id);

                return [
                    'book_id' => $ub->book_id,
                    'slug' => $ub->book->slug,
                    'title' => $ub->book->title,
                    'title_en' => $ub->book->title_en,
                    'author' => $ub->book->author?->pen_name,
                    'source' => $ub->source,
                    'granted_at' => $ub->granted_at?->toIso8601String(),
                    'progress' => $progress ? [
                        'percent' => (float) $progress->percent,
                        'chapter' => $progress->chapter,
                        'page' => (int) $progress->page,
                        'total_pages' => (int) $progress->total_pages,
                        'reading_seconds' => (int) $progress->reading_seconds,
                        'last_read_at' => $progress->last_read_at?->toIso8601String(),
                    ] : null,
                ];
            })
            ->values();

        return response()->json([
            'data' => $data,
            'meta' => ['total' => $data->count()],
        ]);
    }

    public function listOrders(Request $request): JsonResponse
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with(['items.book:id,title,title_en,slug', 'payments'])
            ->latest('id')
            ->limit(50)
            ->get();

        return response()->json([
            'data' => $orders,
        ]);
    }

    public function fixTrx(Request $request, Order $order): JsonResponse
    {
        $validated = $request->validate([
            'provider' => ['required', 'in:bkash,nagad'],
            'trx_id' => ['required', 'string', 'max:100'],
            'amount_poisha' => ['required', 'integer', 'min:1'],
            'sender_number' => ['nullable', 'string', 'max:32'],
        ]);

        $payment = $this->billing->replaceManualPaymentTrx(
            order: $order,
            user: $request->user(),
            provider: (string) $validated['provider'],
            trxId: (string) $validated['trx_id'],
            amountPoisha: (int) $validated['amount_poisha'],
            senderNumber: $validated['sender_number'] ?? null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'data' => $payment->load('order'),
            'message' => __('billing.flash.payment_submitted'),
        ], 201);
    }

    public function wallet(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'label' => __('billing.account_balance_label'),
            'balance_poisha' => $user->walletBalancePoisha(),
            'currency' => config('learnvow.money.currency', 'BDT'),
            'cashout_allowed' => false,
            'topup_presets_poisha' => config('learnvow.money.wallet_topup_presets_poisha', [5000, 10000, 20000, 50000]),
            'pending_topups' => Order::query()
                ->where('user_id', $user->id)
                ->where('type', 'wallet_topup')
                ->whereIn('status', ['pending', 'payment_submitted'])
                ->with('payments')
                ->latest('id')
                ->limit(10)
                ->get(),
            'transactions' => WalletTransaction::query()
                ->where('user_id', $user->id)
                ->latest('id')
                ->limit(50)
                ->get(),
        ]);
    }

    public function walletTopup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'amount_poisha' => ['required', 'integer'],
            'provider' => ['required', 'in:bkash,nagad'],
            'trx_id' => ['required', 'string', 'max:100'],
            'sender_number' => ['nullable', 'string', 'max:32'],
        ]);

        $user = $request->user();
        $order = $this->billing->createWalletTopupOrder($user, (int) $validated['amount_poisha']);
        $payment = $this->billing->submitManualPayment(
            order: $order,
            user: $user,
            provider: (string) $validated['provider'],
            trxId: (string) $validated['trx_id'],
            amountPoisha: (int) $validated['amount_poisha'],
            senderNumber: $validated['sender_number'] ?? null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'order' => $order,
            'payment' => $payment,
            'message' => __('billing.flash.topup_submitted'),
        ], 201);
    }

    public function subscriptionStatus(Request $request): JsonResponse
    {
        $user = $request->user();
        $plan = $this->billing->defaultPremiumPlan();
        $subscription = Subscription::query()
            ->where('user_id', $user->id)
            ->with('plan')
            ->latest('id')
            ->first();

        $trialDaysRemaining = null;
        if ($subscription !== null && $subscription->status === 'trial' && $subscription->trial_ends_at?->isFuture()) {
            $trialDaysRemaining = max(1, (int) ceil(now()->diffInHours($subscription->trial_ends_at) / 24));
        }

        return response()->json([
            'plan' => $plan,
            'user_plan' => $user->plan,
            'can_use_premium' => $user->canUsePremium(),
            'has_used_trial' => $this->billing->hasUsedFreeTrial($user),
            'trial_days_remaining' => $trialDaysRemaining,
            'subscription' => $subscription,
            'events' => SubscriptionEvent::query()
                ->where('user_id', $user->id)
                ->latest('occurred_at')
                ->limit(25)
                ->get(),
        ]);
    }

    public function createSubscription(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:trial,renew'],
            'auto_renew_from_wallet' => ['nullable', 'boolean'],
            'payment_method' => ['nullable', 'in:manual,wallet'],
        ]);

        $user = $request->user();

        if ($validated['action'] === 'trial') {
            $subscription = $this->billing->startFreeTrial(
                user: $user,
                autoRenewFromWallet: (bool) ($validated['auto_renew_from_wallet'] ?? false),
            );

            return response()->json(['subscription' => $subscription], 201);
        }

        $method = (string) ($validated['payment_method'] ?? 'manual');
        $order = $this->billing->createSubscriptionOrder($user, null, $method);

        if ($method === 'wallet') {
            $payment = $this->billing->payOrderWithWallet($order, $user, $request->ip(), $request->userAgent());

            return response()->json([
                'order' => $order->fresh(),
                'payment' => $payment,
                'subscription' => $user->activeSubscription()->first(),
            ], 201);
        }

        return response()->json([
            'order' => $order,
            'manual_accounts' => config('learnvow.payments.manual_accounts', []),
        ], 201);
    }

    public function toggleAutoRenew(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'auto_renew_from_wallet' => ['required', 'boolean'],
        ]);

        $subscription = Subscription::query()
            ->where('user_id', $request->user()->id)
            ->latest('id')
            ->firstOrFail();

        $updated = $this->billing->setWalletAutoRenewConsent(
            subscription: $subscription,
            user: $request->user(),
            consent: (bool) $validated['auto_renew_from_wallet'],
        );

        return response()->json(['subscription' => $updated]);
    }

    public function cancelSubscription(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $subscription = Subscription::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['trial', 'active', 'grace'])
            ->latest('id')
            ->firstOrFail();

        $updated = $this->billing->cancelSubscription(
            subscription: $subscription,
            user: $request->user(),
            reason: $validated['reason'] ?? null,
        );

        return response()->json([
            'subscription' => $updated,
            'can_use_premium' => $request->user()->fresh()->canUsePremium(),
        ]);
    }
}
