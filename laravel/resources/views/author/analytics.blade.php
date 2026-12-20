@extends('layouts.app', ['title' => __('author.nav.analytics').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('author.nav.analytics') }}</h1>

        @include('author._nav')

        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/60">{{ __('author.analytics.total_reads') }}</p>
                <p class="font-serif text-2xl font-bold text-brand-deep mt-1">{{ \App\Support\BnNumeral::convert($totals['reads']) }}</p>
            </div>
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/60">{{ __('author.analytics.lifetime_net') }}</p>
                <p class="font-serif text-2xl font-bold text-brand-deep mt-1">{{ \App\Support\BnNumeral::formatMoney($totals['net_poisha']) }}</p>
            </div>
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/60">{{ __('author.analytics.total_reviews') }}</p>
                <p class="font-serif text-2xl font-bold text-navy mt-1">{{ \App\Support\BnNumeral::convert($totals['reviews']) }}</p>
            </div>
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/60">{{ __('author.analytics.followers') }}</p>
                <p class="font-serif text-2xl font-bold text-navy mt-1">{{ \App\Support\BnNumeral::convert($totals['followers']) }}</p>
            </div>
        </section>

        <section class="rounded-2xl bg-surface border border-border-warm overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-paper-alt border-b border-border-warm text-xs uppercase text-brand-deep">
                    <tr>
                        <th class="px-3 py-2.5 sm:px-4 sm:py-3">{{ __('author.analytics.col_book') }}</th>
                        <th class="px-3 py-2.5 sm:px-4 sm:py-3">{{ __('author.analytics.col_status') }}</th>
                        <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-right">{{ __('author.analytics.col_reads') }}</th>
                        <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-right">{{ __('author.analytics.col_rating') }}</th>
                        <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-right">{{ __('author.analytics.col_net_earned') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-warm">
                    @forelse ($bookStats as $row)
                        <tr>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3 font-semibold text-navy">{{ $row['book']->title }}</td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3 text-xs font-bold">{{ __('author.statuses.'.$row['book']->status) }}</td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3 text-right">{{ \App\Support\BnNumeral::convert((int) $row['book']->reads_count) }}</td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3 text-right">{{ \App\Support\BnNumeral::convert(number_format((float) $row['book']->rating_avg, 1)) }} ({{ \App\Support\BnNumeral::convert((int) $row['book']->rating_count) }})</td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3 text-right font-bold text-brand-deep">{{ \App\Support\BnNumeral::formatMoney($row['net_poisha']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-6 text-center text-navy/70">{{ __('author.dashboard.no_books') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
@endsection
