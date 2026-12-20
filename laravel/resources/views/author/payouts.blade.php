@extends('layouts.app', ['title' => __('author.payouts.title').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('author.payouts.title') }}</h1>

        @include('author._nav')

        @if ($errors->any())
            <div role="alert" class="rounded-2xl bg-red-50 border border-red-200 p-4 text-sm text-red-900 space-y-1">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @php
            $rawBkash = (string) ($author->bkash_number ?? '');
            $maskedBkash = strlen($rawBkash) >= 6
                ? substr($rawBkash, 0, 3).'•••••'.substr($rawBkash, -3)
                : ($rawBkash !== '' ? '••••' : __('author.payouts.not_set'));
            $minPayoutPoisha = (int) (app(\App\Services\AdminOperationsService::class)->currentSettings()['min_payout_poisha'] ?? 50000);
            $payoutProgressPct = $minPayoutPoisha > 0 ? min(100, (int) round(($availablePoisha / $minPayoutPoisha) * 100)) : 100;
            $remainingPoisha = max(0, $minPayoutPoisha - $availablePoisha);
        @endphp

        <section class="rounded-3xl bg-brand-deep text-paper p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="w-full space-y-2">
                <p class="text-xs uppercase opacity-80">{{ __('author.payouts.available_label') }}</p>
                <p class="font-serif text-4xl font-bold">{{ \App\Support\BnNumeral::formatMoney($availablePoisha) }}</p>
                <div class="max-w-md space-y-1">
                    <div class="flex justify-between text-xs opacity-90">
                        <span>{{ __('author.payouts.progress_of_min', ['pct' => \App\Support\BnNumeral::convert($payoutProgressPct), 'min' => \App\Support\BnNumeral::formatMoney($minPayoutPoisha)]) }}</span>
                        <span>{{ $remainingPoisha === 0 ? __('author.payouts.eligible') : __('author.payouts.to_go', ['amount' => \App\Support\BnNumeral::formatMoney($remainingPoisha)]) }}</span>
                    </div>
                    <div class="h-2.5 w-full rounded-full bg-paper/20 overflow-hidden">
                        <div class="h-full rounded-full bg-cta transition-all" style="width: {{ $payoutProgressPct }}%"></div>
                    </div>
                </div>
                <p class="text-xs opacity-85">{{ __('author.payouts.min_notice') }}</p>
                <p class="text-xs opacity-90">
                    {{ __('author.payouts.bkash_account_label') }} <strong class="font-mono">{{ $maskedBkash }}</strong>
                    · <a href="{{ route('author.settings') }}" class="underline">{{ __('author.payouts.manage_settings') }}</a>
                </p>
            </div>
        </section>

        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            <div>
                <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('author.payouts.bkash_heading') }}</h2>
                <p class="text-xs text-navy/75 mt-1">{{ __('author.payouts.bkash_current', ['number' => $maskedBkash]) }}</p>
            </div>
            <form method="POST" action="{{ route('author.settings.bkash') }}" class="space-y-3">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="bkash_number" class="block text-xs font-bold text-navy mb-1">{{ __('author.payouts.new_bkash') }} <span class="text-red-600">*</span></label>
                        <input id="bkash_number" type="tel" name="bkash_number" placeholder="017XXXXXXXX" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                    </div>
                    <div>
                        <label for="bkash_number_confirmation" class="block text-xs font-bold text-navy mb-1">{{ __('author.payouts.confirm_bkash') }} <span class="text-red-600">*</span></label>
                        <input id="bkash_number_confirmation" type="tel" name="bkash_number_confirmation" placeholder="017XXXXXXXX" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs text-navy cursor-pointer">
                    <input type="checkbox" name="confirm_bkash_change" value="1" required class="accent-brand">
                    <span>{{ __('author.payouts.confirm_bkash_check') }}</span>
                </label>
                <button type="submit" class="min-h-11 px-5 rounded-xl border border-brand text-brand-deep bg-paper hover:bg-brand-soft text-xs font-semibold cursor-pointer">
                    {{ __('author.payouts.update_bkash_btn') }}
                </button>
            </form>
        </section>

        <form method="POST" action="{{ route('author.payouts.request') }}" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="amount_bdt" class="block text-xs font-bold text-navy mb-1">{{ __('author.payouts.amount_label') }}</label>
                    <input id="amount_bdt" type="number" step="0.01" min="500" name="amount_bdt" value="{{ old('amount_bdt', $availablePoisha >= $minPayoutPoisha ? number_format($availablePoisha / 100, 2, '.', '') : '500.00') }}" required class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
                <div>
                    <label for="notes" class="block text-xs font-bold text-navy mb-1">{{ __('author.payouts.notes_label') }}</label>
                    <input id="notes" type="text" name="notes" value="{{ old('notes') }}" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm">
                </div>
            </div>
            <button type="submit" class="min-h-12 px-6 rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold shadow-sm cursor-pointer">
                {{ __('author.payouts.request_btn') }}
            </button>
        </form>

        <section class="space-y-3">
            <h2 class="font-serif text-2xl font-bold text-brand-deep">{{ __('author.payouts.history_heading') }}</h2>
            @if ($payouts->isEmpty())
                <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">{{ __('author.payouts.history_empty') }}</div>
            @else
                <div class="space-y-3">
                    @foreach ($payouts as $payout)
                        <div class="rounded-2xl bg-surface border border-border-warm p-5 flex flex-wrap items-center justify-between gap-4">
                            <div class="space-y-1">
                                <p class="font-bold text-navy">
                                    {{ \App\Support\BnNumeral::formatMoney($payout->amount_poisha) }}
                                    <span class="ml-2 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-paper-alt border border-border-warm">{{ __('author.payout_statuses.'.$payout->status) }}</span>
                                </p>
                                <p class="text-xs text-navy/75">
                                    {{ __('author.payouts.month_label', ['month' => \App\Support\BnNumeral::convert($payout->period_month)]) }} · {{ __('author.payouts.method_bkash') }}
                                    @if ($payout->trx_reference) · {{ __('author.payouts.trx_ref_label') }} <span class="font-mono font-semibold">{{ $payout->trx_reference }}</span> @endif
                                </p>
                            </div>
                            <a href="{{ route('author.payouts.statement', $payout) }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-brand text-brand-deep bg-paper text-xs font-semibold">
                                {{ __('author.payouts.download_statement') }}
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
