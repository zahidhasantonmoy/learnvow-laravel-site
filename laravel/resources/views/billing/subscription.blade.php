@php
    $locale = app()->getLocale();
    $priceLabel = \App\Support\BnNumeral::formatPrice((int) $plan->price_poisha);
    $balanceLabel = \App\Support\BnNumeral::formatPrice((int) $balancePoisha);
    $canUsePremium = auth()->user()->canUsePremium();
@endphp

@extends('layouts.app', ['title' => __('billing.subscription.title').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <div>
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('billing.subscription.title') }}</h1>
            <p class="text-sm sm:text-base text-navy/80 mt-1">{{ __('billing.subscription.subtitle') }}</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-900 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- Status Summary Card --}}
        <section class="rounded-3xl bg-surface border border-border-warm p-6 space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <p class="text-xs font-bold uppercase text-navy/60">{{ __('billing.subscription.current_plan') }}</p>
                    <p class="text-xl font-bold text-brand-deep mt-0.5">{{ strtoupper(auth()->user()->plan) }}</p>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase text-navy/60">{{ __('billing.subscription.status_label') }}</p>
                    <p class="text-xl font-bold text-navy mt-0.5">{{ $subscription ? strtoupper($subscription->status) : 'NONE' }}</p>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase text-navy/60">{{ __('billing.subscription.ends_at_label') }}</p>
                    <p class="text-lg font-semibold text-navy mt-0.5">
                        {{ $subscription?->ends_at ? $subscription->ends_at->format('d M Y') : '—' }}
                    </p>
                </div>
            </div>

            @if ($trialDaysRemaining !== null)
                <div class="rounded-xl bg-brand-soft border border-brand/25 px-4 py-3 text-sm font-semibold text-brand-deep">
                    {{ __('billing.subscription.trial_countdown', ['days' => \App\Support\BnNumeral::convert($trialDaysRemaining)]) }}
                </div>
            @endif

            @if ($subscription && $subscription->status === 'grace' && $subscription->grace_ends_at)
                <div class="rounded-xl bg-amber-50 border border-amber-300 px-4 py-3 text-sm font-semibold text-amber-900">
                    {{ __('billing.subscription.grace_until_label') }}: {{ $subscription->grace_ends_at->format('d M Y H:i') }}
                </div>
            @endif

            @if ($subscription && $subscription->status === 'cancelled' && $subscription->ends_at?->isFuture())
                <div class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-900">
                    {{ __('billing.subscription.cancelled_notice', ['date' => $subscription->ends_at->format('d M Y')]) }}
                </div>
            @endif

            {{-- Start 7-Day Free Trial (strictly once per user) --}}
            @if (! $hasUsedTrial && ! $canUsePremium)
                <form method="POST" action="{{ route('subscription.trial') }}" class="pt-2 space-y-3">
                    @csrf
                    <label class="flex items-center gap-2.5 text-sm text-navy cursor-pointer">
                        <input type="checkbox" name="auto_renew_from_wallet" value="1" class="w-4 h-4 accent-brand">
                        <span>{{ __('billing.subscription.auto_renew_label') }}</span>
                    </label>
                    <button type="submit" class="min-h-12 px-6 rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold text-sm shadow-sm cursor-pointer">
                        {{ __('billing.subscription.start_trial_btn') }}
                    </button>
                </form>
            @elseif ($hasUsedTrial && ! $canUsePremium)
                <p class="text-xs text-navy/70">{{ __('billing.subscription.trial_used_note') }}</p>
            @endif

            {{-- Wallet Auto-Renew Consent Toggle & Cancel Button --}}
            @if ($subscription && in_array($subscription->status, ['trial', 'active', 'grace'], true))
                <div class="pt-4 border-t border-border-warm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <form method="POST" action="{{ route('subscription.auto_renew') }}" class="flex flex-wrap items-center gap-3">
                        @csrf
                        <label class="flex items-center gap-2 text-sm text-navy cursor-pointer">
                            <input type="checkbox" name="auto_renew_from_wallet" value="1" @checked($subscription->auto_renew_from_wallet) class="w-4 h-4 accent-brand">
                            <span>{{ __('billing.subscription.auto_renew_label') }}</span>
                        </label>
                        <button type="submit" class="min-h-11 px-4 rounded-xl border border-brand text-brand-deep bg-paper text-xs font-semibold cursor-pointer">
                            {{ __('billing.subscription.save_consent_btn') }}
                        </button>
                    </form>

                    <form method="POST" action="{{ route('subscription.cancel') }}">
                        @csrf
                        <button type="submit" class="min-h-11 px-4 rounded-xl border border-red-300 bg-red-50 text-red-800 text-xs font-semibold cursor-pointer">
                            {{ __('billing.subscription.cancel_btn') }}
                        </button>
                    </form>
                </div>
                <p class="text-xs text-navy/70">{{ __('billing.subscription.cancel_hint') }}</p>
            @endif
        </section>

        {{-- Renew LearnVow Premium (Account Balance or Manual TrxID) --}}
        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-5">
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('billing.subscription.renew_heading') }}</h2>

            @if ($balancePoisha >= (int) $plan->price_poisha)
                <form method="POST" action="{{ route('subscription.renew') }}" class="rounded-xl bg-paper-alt border border-border-warm p-4 flex flex-wrap items-center justify-between gap-3">
                    @csrf
                    <input type="hidden" name="payment_choice" value="wallet">
                    <div class="text-sm text-navy">
                        <strong>{{ __('billing.account_balance_label') }}:</strong> {{ $balanceLabel }}
                    </div>
                    <button type="submit" class="min-h-12 px-5 rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold text-sm cursor-pointer">
                        {{ __('billing.subscription.renew_wallet_btn') }}
                    </button>
                </form>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($manualAccounts as $acct)
                    <div class="rounded-xl bg-paper-alt border border-border-warm p-3.5">
                        <p class="text-xs font-bold uppercase text-brand-deep">{{ $locale === 'bn' ? ($acct['label_bn'] ?? $acct['label']) : $acct['label'] }}</p>
                        <p class="text-lg font-mono font-bold text-navy mt-0.5">{{ $acct['number'] }}</p>
                    </div>
                @endforeach
            </div>

            <form method="POST" action="{{ route('subscription.renew') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @csrf
                <input type="hidden" name="payment_choice" value="manual">
                <div>
                    <label for="sub_provider" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.provider_label') }}</label>
                    <select id="sub_provider" name="provider" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                        <option value="bkash">bKash (বিকাশ)</option>
                        <option value="nagad">Nagad (নগদ)</option>
                    </select>
                </div>
                <div>
                    <label for="sub_amount" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.amount_label') }}</label>
                    <input id="sub_amount" type="number" step="0.01" name="amount_bdt" value="{{ number_format($plan->price_poisha / 100, 2, '.', '') }}" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
                <div>
                    <label for="sub_trx_id" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.trx_id_label') }}</label>
                    <input id="sub_trx_id" type="text" name="trx_id" required placeholder="{{ __('billing.checkout.trx_id_placeholder') }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm font-mono uppercase">
                </div>
                <div>
                    <label for="sub_sender" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.sender_label') }}</label>
                    <input id="sub_sender" type="text" name="sender_number" value="{{ auth()->user()->phone }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="min-h-12 px-6 rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold text-sm cursor-pointer">
                        {{ __('billing.subscription.renew_manual_btn') }} ({{ $priceLabel }})
                    </button>
                </div>
            </form>
        </section>

        {{-- Subscription & Billing History --}}
        <section class="space-y-3">
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('billing.subscription.history_heading') }}</h2>
            @if ($events->isEmpty() && $orders->isEmpty())
                <div class="rounded-2xl bg-surface border border-border-warm p-5 text-sm text-navy/75">
                    {{ __('billing.subscription.history_empty') }}
                </div>
            @else
                <div class="rounded-2xl bg-surface border border-border-warm divide-y divide-border-warm">
                    @foreach ($events as $event)
                        <div class="px-5 py-3 flex items-center justify-between gap-2 text-sm">
                            <span class="font-semibold text-navy">{{ str_replace('_', ' ', $event->event_type) }}</span>
                            <span class="text-xs text-navy/70">{{ $event->occurred_at?->format('d M Y H:i') }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
