@extends('layouts.app', ['title' => __('author.nav.pool').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('author.earnings.pool_heading') }}</h1>
            <span class="px-3 py-1 rounded-full bg-brand-deep text-paper text-xs font-bold">
                {{ __('author.earnings.pool_rule_badge') }}
            </span>
        </div>

        @include('author._nav')

        <form method="GET" action="{{ route('author.pool') }}" class="flex flex-wrap items-center gap-3">
            <label for="month" class="text-xs font-bold text-navy">Month:</label>
            <input id="month" type="month" name="month" value="{{ $month }}" class="min-h-11 px-3 rounded-xl border border-border-warm bg-surface text-sm">
            <button type="submit" class="min-h-11 px-4 rounded-xl bg-brand text-white text-sm font-semibold cursor-pointer">View Month</button>
        </form>

        <section class="rounded-3xl bg-paper-alt border border-border-warm p-6 space-y-5">
            <p class="text-sm text-navy/85 leading-relaxed">{{ __('author.earnings.pool_rule_body') }}</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-2xl bg-surface border border-border-warm p-4">
                    <p class="text-xs font-bold uppercase text-navy/60">{{ __('author.earnings.my_minutes') }}</p>
                    <p class="font-serif text-2xl font-bold text-navy mt-1">{{ \App\Support\BnNumeral::convert($poolSummary['author_qualifying_minutes']) }} min</p>
                </div>
                <div class="rounded-2xl bg-surface border border-border-warm p-4">
                    <p class="text-xs font-bold uppercase text-navy/60">{{ __('author.earnings.my_share_pct') }}</p>
                    <p class="font-serif text-2xl font-bold text-brand-deep mt-1">{{ $poolSummary['share_percent_display'] }}</p>
                </div>
                <div class="rounded-2xl bg-surface border border-border-warm p-4">
                    <p class="text-xs font-bold uppercase text-navy/60">{{ __('author.earnings.estimated_amount') }}</p>
                    <p class="font-serif text-2xl font-bold text-brand-deep mt-1">{{ \App\Support\BnNumeral::formatMoney($poolSummary['estimated_poisha']) }}</p>
                </div>
                <div class="rounded-2xl bg-surface border border-border-warm p-4">
                    <p class="text-xs font-bold uppercase text-navy/60">{{ __('author.earnings.pool_total') }}</p>
                    <p class="font-serif text-2xl font-bold text-navy mt-1">{{ \App\Support\BnNumeral::formatMoney($poolSummary['author_pool_poisha']) }}</p>
                </div>
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="font-serif text-2xl font-bold text-brand-deep">{{ __('author.earnings.pool_ledger_heading') }}</h2>
            @if ($poolLedger->isEmpty())
                <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">{{ __('author.earnings.pool_ledger_empty') }}</div>
            @else
                <div class="rounded-2xl bg-surface border border-border-warm overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-paper-alt border-b border-border-warm text-xs uppercase text-brand-deep">
                            <tr>
                                <th class="px-4 py-3">Month</th>
                                <th class="px-4 py-3">Book</th>
                                <th class="px-4 py-3 text-right">Pool Gross</th>
                                <th class="px-4 py-3 text-right">Share %</th>
                                <th class="px-4 py-3 text-right">Net Earned</th>
                                <th class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-warm">
                            @foreach ($poolLedger as $row)
                                <tr>
                                    <td class="px-4 py-3 font-mono text-xs">{{ $row->period_month }}</td>
                                    <td class="px-4 py-3 font-semibold text-navy">{{ $row->book?->title ?? '—' }}</td>
                                    <td class="px-4 py-3 text-right">{{ \App\Support\BnNumeral::formatMoney($row->gross_poisha) }}</td>
                                    <td class="px-4 py-3 text-right">{{ $row->share_pct }}%</td>
                                    <td class="px-4 py-3 text-right font-bold text-brand-deep">{{ \App\Support\BnNumeral::formatMoney($row->net_poisha) }}</td>
                                    <td class="px-4 py-3 text-xs font-bold uppercase">{{ $row->status }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
