@extends('layouts.app', ['title' => __('author.earnings.title').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('author.earnings.title') }}</h1>
            <span class="px-4 py-2 rounded-full bg-brand-soft text-brand-deep text-xs font-bold">
                {{ __('author.dashboard.revenue_share_badge', ['pct' => \App\Support\BnNumeral::convert($author->revenue_share_pct)]) }}
            </span>
        </div>

        @include('author._nav')

        <section class="rounded-3xl bg-paper-alt border border-border-warm p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-serif text-2xl font-bold text-brand-deep">{{ __('author.earnings.pool_heading') }}</h2>
                <span class="px-3 py-1 rounded-full bg-brand-deep text-paper text-xs font-bold">
                    {{ __('author.earnings.pool_rule_badge') }}
                </span>
            </div>

            <p class="text-sm text-navy/85 leading-relaxed">{{ __('author.earnings.pool_rule_body') }}</p>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-2xl bg-surface border border-border-warm p-4">
                    <p class="text-xs font-bold uppercase text-navy/60">{{ __('author.earnings.my_minutes') }}</p>
                    <p class="font-serif text-2xl font-bold text-navy mt-1">{{ \App\Support\BnNumeral::convert($poolSummary['author_qualifying_minutes']) }} {{ __('author.earnings_table.min_unit') }}</p>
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
            <h2 class="font-serif text-2xl font-bold text-brand-deep">{{ __('author.earnings.sale_ledger_heading') }}</h2>
            @if ($saleLedger->isEmpty())
                <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">{{ __('author.earnings.sale_ledger_empty') }}</div>
            @else
                <div class="rounded-2xl bg-surface border border-border-warm overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="bg-paper-alt border-b border-border-warm text-xs uppercase text-brand-deep">
                            <tr>
                                <th class="px-4 py-3">{{ __('author.earnings_table.col_book') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('author.earnings_table.col_gross') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('author.earnings_table.col_fee') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('author.earnings_table.col_share_pct') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('author.earnings_table.col_author_net') }}</th>
                                <th class="px-4 py-3">{{ __('author.earnings_table.col_status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-warm">
                            @foreach ($saleLedger as $row)
                                <tr>
                                    <td class="px-4 py-3 font-semibold text-navy">{{ $row->book?->title ?? '—' }}</td>
                                    <td class="px-4 py-3 text-right">{{ \App\Support\BnNumeral::formatMoney($row->gross_poisha) }}</td>
                                    <td class="px-4 py-3 text-right text-navy/70">{{ \App\Support\BnNumeral::formatMoney($row->fee_poisha) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">{{ \App\Support\BnNumeral::convert($row->share_pct) }}%</td>
                                    <td class="px-4 py-3 text-right font-bold text-brand-deep">{{ \App\Support\BnNumeral::formatMoney($row->net_poisha) }}</td>
                                    <td class="px-4 py-3 text-xs font-bold">{{ __('author.earning_statuses.'.$row->status) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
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
                                <th class="px-4 py-3">{{ __('author.earnings_table.col_month') }}</th>
                                <th class="px-4 py-3">{{ __('author.earnings_table.col_book') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('author.earnings_table.col_pool_gross') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('author.earnings_table.col_share_pct') }}</th>
                                <th class="px-4 py-3 text-right">{{ __('author.earnings_table.col_net_earned') }}</th>
                                <th class="px-4 py-3">{{ __('author.earnings_table.col_status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-warm">
                            @foreach ($poolLedger as $row)
                                <tr>
                                    <td class="px-4 py-3 font-mono text-xs">{{ \App\Support\BnNumeral::convert($row->period_month) }}</td>
                                    <td class="px-4 py-3 font-semibold text-navy">{{ $row->book?->title ?? '—' }}</td>
                                    <td class="px-4 py-3 text-right">{{ \App\Support\BnNumeral::formatMoney($row->gross_poisha) }}</td>
                                    <td class="px-4 py-3 text-right">{{ \App\Support\BnNumeral::convert($row->share_pct) }}%</td>
                                    <td class="px-4 py-3 text-right font-bold text-brand-deep">{{ \App\Support\BnNumeral::formatMoney($row->net_poisha) }}</td>
                                    <td class="px-4 py-3 text-xs font-bold">{{ __('author.earning_statuses.'.$row->status) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
