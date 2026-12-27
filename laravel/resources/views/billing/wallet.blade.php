@php
    $locale = app()->getLocale();
    $balanceLabel = \App\Support\BnNumeral::formatMoney((int) $balancePoisha);
@endphp

@extends('layouts.app', ['title' => __('billing.wallet.title').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('billing.wallet.title') }}</h1>
                <p class="text-xs sm:text-sm text-navy/75 mt-1">{{ __('billing.no_cashout_notice') }}</p>
            </div>
            <a href="{{ route('gifts.redeem') }}" class="min-h-12 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface text-sm font-semibold text-navy hover:bg-surface-muted">
                {{ __('billing.wallet.redeem_gift_link') }}
            </a>
        </div>

        {{-- Balance Hero Card --}}
        <section class="rounded-3xl bg-brand-deep text-paper p-6 sm:p-8 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-md">
            <div>
                <p class="text-xs uppercase tracking-wider opacity-80">{{ __('billing.wallet.current_balance') }}</p>
                <p class="font-serif text-4xl font-bold mt-1">{{ $balanceLabel }}</p>
            </div>
            <a href="{{ route('subscription.show') }}" class="min-h-12 px-5 inline-flex items-center justify-center rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold">
                LearnVow Premium →
            </a>
        </section>

        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-900 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- Manual Preset Top-Up Form (৳50 / ৳100 / ৳200 / ৳500) --}}
        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-5">
            <div class="space-y-1">
                <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('billing.wallet.topup_heading') }}</h2>
                <p class="text-xs sm:text-sm text-navy/80">{{ __('billing.manual_launch_notice') }}</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($manualAccounts as $acct)
                    <div class="rounded-xl bg-paper-alt border border-border-warm p-3.5">
                        <p class="text-xs font-bold uppercase text-brand-deep">{{ $locale === 'bn' ? ($acct['label_bn'] ?? $acct['label']) : $acct['label'] }}</p>
                        <p class="text-lg font-mono font-bold text-navy mt-0.5">{{ $acct['number'] }}</p>
                    </div>
                @endforeach
            </div>

            @php
                $walletEmailUnverified = auth()->check() && ! empty(auth()->user()->email) && auth()->user()->email_verified_at === null;
            @endphp

            @if ($walletEmailUnverified)
                <div role="alert" class="rounded-xl bg-amber-50 border border-amber-200 px-4 py-3 text-sm text-amber-950 flex flex-wrap items-center justify-between gap-2">
                    <span>{{ __('auth.email_banner.message') }}</span>
                    <a href="{{ route('verification.notice') }}" class="font-bold text-brand-deep underline underline-offset-4 hover:text-brand shrink-0">
                        {{ __('auth.email_banner.verify_action') }} →
                    </a>
                </div>
            @endif

            <form method="POST" action="{{ route('wallet.topup') }}" class="space-y-4">
                @csrf
                <div>
                    <span class="block text-xs font-bold text-navy mb-2">{{ __('billing.wallet.select_amount') }}</span>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                        @foreach ($presetsPoisha as $preset)
                            <label class="min-h-12 px-4 py-3 rounded-xl border border-border-warm bg-paper has-[:checked]:border-brand has-[:checked]:bg-brand-soft/60 flex items-center justify-center gap-2 cursor-pointer font-bold text-navy">
                                <input type="radio" name="amount_poisha" value="{{ $preset }}" @checked((int) old('amount_poisha', 10000) === (int) $preset) class="accent-brand">
                                <span>{{ \App\Support\BnNumeral::formatPrice((int) $preset) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="topup_provider" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.provider_label') }}</label>
                        <select id="topup_provider" name="provider" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                            <option value="bkash" @selected(old('provider', 'bkash') === 'bkash')>bKash (বিকাশ)</option>
                            <option value="nagad" @selected(old('provider') === 'nagad')>Nagad (নগদ)</option>
                        </select>
                    </div>
                    <div>
                        <label for="topup_trx_id" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.trx_id_label') }}</label>
                        <input id="topup_trx_id" type="text" name="trx_id" value="{{ old('trx_id') }}" required placeholder="{{ __('billing.checkout.trx_id_placeholder') }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm font-mono uppercase">
                    </div>
                    <div>
                        <label for="topup_sender" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.sender_label') }}</label>
                        <input id="topup_sender" type="text" name="sender_number" value="{{ old('sender_number', auth()->user()->phone) }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                    </div>
                </div>

                <button type="submit" @disabled($walletEmailUnverified) class="min-h-12 px-6 rounded-xl bg-cta hover:bg-cta-hover disabled:opacity-50 disabled:cursor-not-allowed text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                    {{ __('billing.wallet.submit_topup') }}
                </button>
            </form>
        </section>

        {{-- Ledger History --}}
        <section class="space-y-3">
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('billing.wallet.ledger_heading') }}</h2>

            @if ($transactions->isEmpty())
                <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">
                    {{ __('billing.wallet.ledger_empty') }}
                </div>
            @else
                <div class="rounded-2xl bg-surface border border-border-warm overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-paper-alt border-b border-border-warm text-xs uppercase text-brand-deep">
                            <tr>
                                <th class="px-4 py-3">Date</th>
                                <th class="px-4 py-3">Type</th>
                                <th class="px-4 py-3">Reference</th>
                                <th class="px-4 py-3 text-right">Amount</th>
                                <th class="px-4 py-3 text-right">{{ __('billing.wallet.balance_after') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-warm">
                            @foreach ($transactions as $tx)
                                <tr>
                                    <td class="px-4 py-3 text-xs text-navy/75">{{ $tx->created_at?->format('d M Y H:i') }}</td>
                                    <td class="px-4 py-3 font-medium text-navy">{{ str_replace('_', ' ', $tx->type) }}</td>
                                    <td class="px-4 py-3 font-mono text-xs text-navy/80">{{ $tx->reference ?: '—' }}</td>
                                    <td class="px-4 py-3 text-right font-bold {{ $tx->amount_poisha >= 0 ? 'text-brand' : 'text-red-700' }}">
                                        {{ $tx->amount_poisha >= 0 ? '+' : '-' }}{{ \App\Support\BnNumeral::formatPrice(abs((int) $tx->amount_poisha)) }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-navy">
                                        {{ \App\Support\BnNumeral::formatPrice((int) $tx->balance_after_poisha) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
