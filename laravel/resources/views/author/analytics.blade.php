@extends('layouts.app', ['title' => __('author.nav.analytics').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('author.nav.analytics') }}</h1>

        @include('author._nav')

        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/60">Total Reads</p>
                <p class="font-serif text-2xl font-bold text-brand-deep mt-1">{{ \App\Support\BnNumeral::convert($totals['reads']) }}</p>
            </div>
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/60">Lifetime Net Earnings</p>
                <p class="font-serif text-2xl font-bold text-brand-deep mt-1">{{ \App\Support\BnNumeral::formatMoney($totals['net_poisha']) }}</p>
            </div>
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/60">Total Reviews</p>
                <p class="font-serif text-2xl font-bold text-navy mt-1">{{ \App\Support\BnNumeral::convert($totals['reviews']) }}</p>
            </div>
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/60">Followers</p>
                <p class="font-serif text-2xl font-bold text-navy mt-1">{{ \App\Support\BnNumeral::convert($totals['followers']) }}</p>
            </div>
        </section>

        <section class="rounded-2xl bg-surface border border-border-warm overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-paper-alt border-b border-border-warm text-xs uppercase text-brand-deep">
                    <tr>
                        <th class="px-4 py-3">Book</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Reads</th>
                        <th class="px-4 py-3 text-right">Rating</th>
                        <th class="px-4 py-3 text-right">Net Earned</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border-warm">
                    @forelse ($bookStats as $row)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-navy">{{ $row['book']->title }}</td>
                            <td class="px-4 py-3 text-xs uppercase font-bold">{{ $row['book']->status }}</td>
                            <td class="px-4 py-3 text-right">{{ \App\Support\BnNumeral::convert((int) $row['book']->reads_count) }}</td>
                            <td class="px-4 py-3 text-right">{{ number_format((float) $row['book']->rating_avg, 1) }} ({{ $row['book']->rating_count }})</td>
                            <td class="px-4 py-3 text-right font-bold text-brand-deep">{{ \App\Support\BnNumeral::formatMoney($row['net_poisha']) }}</td>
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
