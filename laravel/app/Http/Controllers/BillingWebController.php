<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\GiftCode;
use App\Models\Order;
use App\Models\Subscription;
use App\Models\SubscriptionEvent;
use App\Models\UserBook;
use App\Models\WalletTransaction;
use App\Services\BillingService;
use App\Services\InvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BillingWebController extends Controller
{
    public function __construct(
        private readonly BillingService $billing,
        private readonly InvoiceService $invoices,
    ) {}

    public function showBookCheckout(Request $request, string $slug): View|RedirectResponse
    {
        $book = Book::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->with('author')
            ->firstOrFail();

        abort_if($book->is_free, 404);

        $user = $request->user();
        $isGift = $request->query('mode') === 'gift';

        // Block already-owned non-gift checkout at GET time with friendly redirect (READER-010).
        if (! $isGift) {
            $alreadyOwned = UserBook::query()
                ->where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->whereIn('source', ['owned', 'purchase', 'gift', 'admin_grant'])
                ->active()
                ->exists();

            if ($alreadyOwned) {
                return redirect()
                    ->route('library.index')
                    ->with('status', 'This book is already in your library.');
            }
        }

        return view('billing.checkout', [
            'book' => $book,
            'isGift' => $isGift,
            'balancePoisha' => $user->walletBalancePoisha(),
            'manualAccounts' => app(\App\Services\AdminOperationsService::class)->manualAccounts(),
            'noIndex' => true,
        ]);
    }

    public function listOrders(Request $request): View
    {
        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->with(['items.book', 'payments'])
            ->latest('id')
            ->limit(50)
            ->get();

        return view('billing.orders', [
            'orders' => $orders,
            'noIndex' => true,
        ]);
    }

    public function fixTrx(Request $request, Order $order): RedirectResponse
    {
        Gate::authorize('view', $order);

        $validated = $request->validate([
            'provider' => ['required', 'in:bkash,nagad'],
            'trx_id' => ['required', 'string', 'max:100'],
            'amount_bdt' => ['required', 'numeric', 'min:1'],
            'sender_number' => ['nullable', 'string', 'max:32'],
        ]);

        $amountPoisha = $this->bdtStringToPoisha((string) $validated['amount_bdt']);

        $this->billing->replaceManualPaymentTrx(
            order: $order,
            user: $request->user(),
            provider: (string) $validated['provider'],
            trxId: (string) $validated['trx_id'],
            amountPoisha: $amountPoisha,
            senderNumber: $validated['sender_number'] ?? null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('status', 'Corrected TrxID submitted. Previous submission was superseded.');
    }

    public function processBookCheckout(Request $request, string $slug): RedirectResponse
    {
        $book = Book::query()
            ->where('slug', $slug)
            ->where('status', 'published')
            ->with('author')
            ->firstOrFail();

        $user = $request->user();
        $mode = $request->input('mode', 'buy');
        $paymentChoice = $request->input('payment_choice', 'manual');

        if ($mode === 'gift') {
            $validated = $request->validate([
                'recipient_contact' => ['required', 'string', 'max:120'],
                'gift_message' => ['nullable', 'string', 'max:500'],
                'payment_choice' => ['required', 'in:manual,wallet'],
                'provider' => ['required_if:payment_choice,manual', 'nullable', 'in:bkash,nagad'],
                'trx_id' => ['required_if:payment_choice,manual', 'nullable', 'string', 'max:100'],
                'amount_bdt' => ['required_if:payment_choice,manual', 'nullable', 'numeric', 'min:1'],
                'sender_number' => ['nullable', 'string', 'max:32'],
            ]);

            $order = $this->billing->createGiftOrder(
                sender: $user,
                book: $book,
                recipientContact: (string) $validated['recipient_contact'],
                message: $validated['gift_message'] ?? null,
                paymentMethod: $paymentChoice === 'wallet' ? 'wallet' : 'manual',
            );
        } else {
            $validated = $request->validate([
                'coupon_code' => ['nullable', 'string', 'max:64'],
                'payment_choice' => ['required', 'in:manual,wallet'],
                'provider' => ['required_if:payment_choice,manual', 'nullable', 'in:bkash,nagad'],
                'trx_id' => ['required_if:payment_choice,manual', 'nullable', 'string', 'max:100'],
                'amount_bdt' => ['required_if:payment_choice,manual', 'nullable', 'numeric', 'min:1'],
                'sender_number' => ['nullable', 'string', 'max:32'],
            ]);

            $couponCode = \App\Support\FeatureFlag::enabled('coupons_v2')
                ? ($validated['coupon_code'] ?? null)
                : null;

            $order = $this->billing->createBookOrder(
                buyer: $user,
                book: $book,
                paymentMethod: $paymentChoice === 'wallet' ? 'wallet' : 'manual',
                couponCode: $couponCode,
            );
        }

        if ($paymentChoice === 'wallet') {
            $this->billing->payOrderWithWallet($order, $user, $request->ip(), $request->userAgent());

            return redirect()
                ->route('orders.show', $order)
                ->with('status', __('billing.flash.wallet_paid'));
        }

        $amountPoisha = $this->bdtStringToPoisha((string) $validated['amount_bdt']);
        $this->billing->submitManualPayment(
            order: $order,
            user: $user,
            provider: (string) $validated['provider'],
            trxId: (string) $validated['trx_id'],
            amountPoisha: $amountPoisha,
            senderNumber: $validated['sender_number'] ?? null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('status', __('billing.flash.payment_submitted'));
    }

    public function showOrder(Request $request, Order $order): View
    {
        Gate::authorize('view', $order);
        $order->load(['items.book', 'payments', 'giftCode']);

        return view('billing.order-show', [
            'order' => $order,
            'payment' => $order->payments->sortByDesc('id')->first(),
            'noIndex' => true,
        ]);
    }

    public function downloadInvoice(Request $request, Order $order): Response
    {
        Gate::authorize('downloadInvoice', $order);

        return $this->invoices->downloadResponse($order);
    }

    public function showWallet(Request $request): View
    {
        $user = $request->user();

        return view('billing.wallet', [
            'balancePoisha' => $user->walletBalancePoisha(),
            'presetsPoisha' => config('learnvow.money.wallet_topup_presets_poisha', [5000, 10000, 20000, 50000]),
            'manualAccounts' => app(\App\Services\AdminOperationsService::class)->manualAccounts(),
            'transactions' => WalletTransaction::query()
                ->where('user_id', $user->id)
                ->latest('id')
                ->limit(30)
                ->get(),
            'pendingTopups' => Order::query()
                ->where('user_id', $user->id)
                ->where('type', 'wallet_topup')
                ->whereIn('status', ['pending', 'payment_submitted'])
                ->with('latestPayment')
                ->latest('id')
                ->limit(10)
                ->get(),
            'noIndex' => true,
        ]);
    }

    public function submitWalletTopup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'amount_poisha' => ['required', 'integer'],
            'provider' => ['required', 'in:bkash,nagad'],
            'trx_id' => ['required', 'string', 'max:100'],
            'sender_number' => ['nullable', 'string', 'max:32'],
        ]);

        $user = $request->user();
        $order = $this->billing->createWalletTopupOrder($user, (int) $validated['amount_poisha']);

        $this->billing->submitManualPayment(
            order: $order,
            user: $user,
            provider: (string) $validated['provider'],
            trxId: (string) $validated['trx_id'],
            amountPoisha: (int) $validated['amount_poisha'],
            senderNumber: $validated['sender_number'] ?? null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return redirect()
            ->route('wallet.index')
            ->with('status', __('billing.flash.topup_submitted'));
    }

    public function showRedeemGift(Request $request): View
    {
        $user = $request->user();

        $sentGifts = GiftCode::query()
            ->where('sender_user_id', $user->id)
            ->with(['book', 'redeemedBy'])
            ->latest('id')
            ->get();

        $receivedGifts = GiftCode::query()
            ->where('redeemed_by_user_id', $user->id)
            ->with(['book', 'sender'])
            ->latest('redeemed_at')
            ->get();

        return view('billing.gift-redeem', [
            'sentGifts' => $sentGifts,
            'receivedGifts' => $receivedGifts,
            'noIndex' => true,
        ]);
    }

    public function redeemGift(Request $request): RedirectResponse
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

        return redirect()
            ->route('reader.show', ['slug' => $gift->book->slug])
            ->with('status', __('billing.gift.redeem_success'));
    }

    public function showSubscription(Request $request): View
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

        return view('billing.subscription', [
            'plan' => $plan,
            'subscription' => $subscription,
            'hasUsedTrial' => $this->billing->hasUsedFreeTrial($user),
            'trialDaysRemaining' => $trialDaysRemaining,
            'balancePoisha' => $user->walletBalancePoisha(),
            'manualAccounts' => app(\App\Services\AdminOperationsService::class)->manualAccounts(),
            'events' => SubscriptionEvent::query()
                ->where('user_id', $user->id)
                ->latest('occurred_at')
                ->limit(25)
                ->get(),
            'orders' => Order::query()
                ->where('user_id', $user->id)
                ->where('type', 'subscription')
                ->with('latestPayment')
                ->latest('id')
                ->limit(10)
                ->get(),
            'noIndex' => true,
        ]);
    }

    public function startTrial(Request $request): RedirectResponse
    {
        $this->billing->startFreeTrial(
            user: $request->user(),
            autoRenewFromWallet: $request->boolean('auto_renew_from_wallet'),
        );

        return redirect()
            ->route('subscription.show')
            ->with('status', __('billing.flash.trial_started'));
    }

    public function renewSubscription(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'payment_choice' => ['required', 'in:manual,wallet'],
            'provider' => ['required_if:payment_choice,manual', 'nullable', 'in:bkash,nagad'],
            'trx_id' => ['required_if:payment_choice,manual', 'nullable', 'string', 'max:100'],
            'amount_bdt' => ['required_if:payment_choice,manual', 'nullable', 'numeric', 'min:1'],
            'sender_number' => ['nullable', 'string', 'max:32'],
        ]);

        $user = $request->user();
        $plan = $this->billing->defaultPremiumPlan();

        if ($validated['payment_choice'] === 'wallet') {
            $order = $this->billing->createSubscriptionOrder($user, $plan, 'wallet');
            $this->billing->payOrderWithWallet($order, $user, $request->ip(), $request->userAgent());

            return redirect()
                ->route('subscription.show')
                ->with('status', __('billing.flash.wallet_paid'));
        }

        $order = $this->billing->createSubscriptionOrder($user, $plan, 'manual');
        $amountPoisha = $this->bdtStringToPoisha((string) $validated['amount_bdt']);
        $this->billing->submitManualPayment(
            order: $order,
            user: $user,
            provider: (string) $validated['provider'],
            trxId: (string) $validated['trx_id'],
            amountPoisha: $amountPoisha,
            senderNumber: $validated['sender_number'] ?? null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return redirect()
            ->route('subscription.show')
            ->with('status', __('billing.flash.payment_submitted'));
    }

    public function updateAutoRenew(Request $request): RedirectResponse
    {
        $user = $request->user();
        $subscription = Subscription::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->firstOrFail();

        $this->billing->setWalletAutoRenewConsent(
            subscription: $subscription,
            user: $user,
            consent: $request->boolean('auto_renew_from_wallet'),
        );

        return redirect()
            ->route('subscription.show')
            ->with('status', __('billing.flash.consent_updated'));
    }

    public function cancelSubscription(Request $request): RedirectResponse
    {
        $user = $request->user();
        $subscription = Subscription::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['trial', 'active', 'grace'])
            ->latest('id')
            ->firstOrFail();

        $this->billing->cancelSubscription(
            subscription: $subscription,
            user: $user,
            reason: $request->input('reason'),
        );

        return redirect()
            ->route('subscription.show')
            ->with('status', __('billing.flash.subscription_cancelled'));
    }

    /**
     * Parse decimal BDT string into exact integer poisha without float arithmetic.
     */
    private function bdtStringToPoisha(string $raw): int
    {
        $clean = preg_replace('/[^0-9.]/', '', trim($raw)) ?? '0';
        $parts = explode('.', $clean, 2);
        $taka = (int) ($parts[0] ?: 0);
        $poishaStr = isset($parts[1]) ? str_pad(substr($parts[1], 0, 2), 2, '0') : '00';

        return ($taka * 100) + (int) $poishaStr;
    }
}
