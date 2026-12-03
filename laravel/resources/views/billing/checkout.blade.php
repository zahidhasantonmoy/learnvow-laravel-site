@php
    $locale = app()->getLocale();
    $priceLabel = \App\Support\BnNumeral::formatBookPrice((int) $book->price_bdt, (bool) $book->is_free);
    $balanceLabel = \App\Support\BnNumeral::formatMoney((int) $balancePoisha);
    $hasEnoughBalance = $balancePoisha >= (int) $book->price_bdt;
    $pageTitle = ($isGift ? __('billing.checkout.gift_title') : __('billing.checkout.title')).' — '.$book->title.' | '.__('learnvow.brand');
@endphp

@extends('layouts.app', ['title' => $pageTitle, 'noIndex' => true])

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex items-center justify-between gap-3">
            <h1 class="font-serif text-2xl sm:text-3xl font-bold text-brand-deep">
                {{ $isGift ? __('billing.checkout.gift_heading') : __('billing.checkout.buy_heading') }}
            </h1>
            <div class="flex gap-2">
                <a href="{{ route('checkout.book', ['slug' => $book->slug]) }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl border text-xs font-semibold {{ ! $isGift ? 'bg-brand-deep text-paper border-brand-deep' : 'bg-surface text-navy border-border-warm' }}">
                    {{ __('billing.checkout.title') }}
                </a>
                <a href="{{ route('checkout.book', ['slug' => $book->slug, 'mode' => 'gift']) }}" class="min-h-11 px-3.5 inline-flex items-center rounded-xl border text-xs font-semibold {{ $isGift ? 'bg-brand-deep text-paper border-brand-deep' : 'bg-surface text-navy border-border-warm' }}">
                    {{ __('billing.checkout.gift_title') }}
                </a>
            </div>
        </div>

        {{-- Book Summary Card --}}
        <section class="rounded-2xl bg-surface border border-border-warm p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="font-serif text-xl font-bold text-navy">{{ $book->title }}</p>
                <p class="text-sm text-navy/75">{{ $book->author?->pen_name }}</p>
            </div>
            <div class="sm:text-right">
                <p class="text-xs uppercase font-semibold text-navy/65">{{ __('billing.checkout.book_price') }}</p>
                <p class="text-2xl font-bold text-brand-deep">{{ $priceLabel }}</p>
            </div>
        </section>

        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-900 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        {{-- Option A: One-Tap Pay with Account Balance ("অ্যাকাউন্ট ব্যালেন্স") --}}
        <section class="rounded-2xl bg-paper-alt border border-border-warm p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-serif text-lg font-bold text-brand-deep">{{ __('billing.checkout.your_balance') }}</h2>
                    <p class="text-xl font-bold text-navy">{{ $balanceLabel }}</p>
                </div>
                @if (! $hasEnoughBalance)
                    <a href="{{ route('wallet.index') }}" class="min-h-12 px-4 inline-flex items-center rounded-xl border border-brand text-brand-deep bg-surface text-sm font-semibold">
                        {{ __('billing.checkout.insufficient_balance_cta') }} →
                    </a>
                @endif
            </div>

            @if ($hasEnoughBalance)
                <form method="POST" action="{{ route('checkout.book.store', ['slug' => $book->slug]) }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="mode" value="{{ $isGift ? 'gift' : 'buy' }}">
                    <input type="hidden" name="payment_choice" value="wallet">

                    @if ($isGift)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="wallet_recipient" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.recipient_contact_label') }}</label>
                                <input id="wallet_recipient" type="text" name="recipient_contact" value="{{ old('recipient_contact') }}" required placeholder="{{ __('billing.checkout.recipient_contact_placeholder') }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-surface text-sm">
                            </div>
                            <div>
                                <label for="wallet_gift_msg" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.gift_message_label') }}</label>
                                <input id="wallet_gift_msg" type="text" name="gift_message" value="{{ old('gift_message') }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-surface text-sm">
                            </div>
                        </div>
                    @elseif (\App\Support\FeatureFlag::enabled('coupons_v2'))
                        <div>
                            <label for="wallet_coupon_code" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.coupon_label') }}</label>
                            <input id="wallet_coupon_code" type="text" name="coupon_code" value="{{ old('coupon_code') }}" placeholder="LEARNVOW15" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-surface text-sm uppercase">
                        </div>
                    @endif

                    <button type="submit" class="w-full min-h-12 px-5 rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                        {{ __('billing.checkout.pay_with_balance') }} ({{ $priceLabel }})
                    </button>
                </form>
            @endif
        </section>

        {{-- Option B: Manual bKash / Nagad Send Money TrxID Submission --}}
        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-5">
            <div class="space-y-1.5">
                <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('billing.checkout.manual_section') }}</h2>
                <p class="text-xs sm:text-sm text-navy/80">{{ __('billing.manual_launch_notice') }}</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($manualAccounts as $key => $acct)
                    <div class="rounded-xl bg-paper-alt border border-border-warm p-3.5">
                        <p class="text-xs font-bold uppercase text-brand-deep">{{ $locale === 'bn' ? ($acct['label_bn'] ?? $acct['label']) : $acct['label'] }}</p>
                        <p class="text-lg font-mono font-bold text-navy mt-0.5">{{ $acct['number'] }}</p>
                    </div>
                @endforeach
            </div>

            <form method="POST" action="{{ route('checkout.book.store', ['slug' => $book->slug]) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="mode" value="{{ $isGift ? 'gift' : 'buy' }}">
                <input type="hidden" name="payment_choice" value="manual">

                @if ($isGift)
                    <div class="rounded-xl bg-brand-soft/40 border border-brand/20 p-4 space-y-3">
                        <p class="text-xs font-semibold text-brand-deep">{{ __('billing.checkout.gift_note') }}</p>
                        <div>
                            <label for="recipient_contact" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.recipient_contact_label') }}</label>
                            <input id="recipient_contact" type="text" name="recipient_contact" value="{{ old('recipient_contact') }}" required placeholder="{{ __('billing.checkout.recipient_contact_placeholder') }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-surface text-sm">
                        </div>
                        <div>
                            <label for="gift_message" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.gift_message_label') }}</label>
                            <textarea id="gift_message" name="gift_message" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-border-warm bg-surface text-sm">{{ old('gift_message') }}</textarea>
                        </div>
                    </div>
                @elseif (\App\Support\FeatureFlag::enabled('coupons_v2'))
                    <div>
                        <label for="coupon_code" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.coupon_label') }}</label>
                        <input id="coupon_code" type="text" name="coupon_code" value="{{ old('coupon_code') }}" placeholder="LEARNVOW15" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm uppercase">
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="provider" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.provider_label') }}</label>
                        <select id="provider" name="provider" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                            <option value="bkash" @selected(old('provider', 'bkash') === 'bkash')>bKash (বিকাশ)</option>
                            <option value="nagad" @selected(old('provider') === 'nagad')>Nagad (নগদ)</option>
                        </select>
                    </div>
                    <div>
                        <label for="amount_bdt" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.amount_label') }}</label>
                        <input id="amount_bdt" type="number" step="0.01" min="1" name="amount_bdt" value="{{ old('amount_bdt', number_format($book->price_bdt / 100, 2, '.', '')) }}" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="trx_id" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.trx_id_label') }}</label>
                        <input id="trx_id" type="text" name="trx_id" value="{{ old('trx_id') }}" required placeholder="{{ __('billing.checkout.trx_id_placeholder') }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm font-mono uppercase text-navy">
                    </div>
                    <div>
                        <label for="sender_number" class="block text-xs font-bold text-navy mb-1">{{ __('billing.checkout.sender_label') }}</label>
                        <input id="sender_number" type="text" name="sender_number" value="{{ old('sender_number', auth()->user()->phone) }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                    </div>
                </div>

                <button type="submit" class="w-full min-h-12 px-6 rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                    {{ __('billing.checkout.submit_manual') }}
                </button>
            </form>
        </section>
    </div>
@endsection
