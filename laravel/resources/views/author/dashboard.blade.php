@extends('layouts.app', ['title' => __('author.studio_title').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('author.studio_title') }} — {{ $data['author']['pen_name'] }}</h1>
                <p class="text-sm text-navy/80 mt-1">{{ __('author.studio_subtitle') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3.5 py-2 rounded-full bg-brand-soft text-brand-deep text-xs font-bold">
                    {{ __('author.dashboard.revenue_share_badge', ['pct' => \App\Support\BnNumeral::convert($data['author']['revenue_share_pct'])]) }}
                </span>
                <a href="{{ route('author.books.create') }}" class="min-h-12 px-5 inline-flex items-center rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold shadow-sm">
                    + {{ __('author.dashboard.new_book_btn') }}
                </a>
            </div>
        </div>

        @include('author._nav')

        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/60">{{ __('author.dashboard.sales_today') }}</p>
                <p class="font-serif text-2xl font-bold text-brand-deep mt-1">{{ \App\Support\BnNumeral::formatMoney($data['sales_today']['net_poisha']) }}</p>
                <p class="text-xs text-navy/70 mt-1">{{ __('author.dashboard.sales_count', ['count' => \App\Support\BnNumeral::convert($data['sales_today']['count'])]) }}</p>
            </div>
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/60">{{ __('author.dashboard.sales_month') }}</p>
                <p class="font-serif text-2xl font-bold text-brand-deep mt-1">{{ \App\Support\BnNumeral::formatMoney($data['sales_month']['net_poisha']) }}</p>
                <p class="text-xs text-navy/70 mt-1">{{ __('author.dashboard.sales_count', ['count' => \App\Support\BnNumeral::convert($data['sales_month']['count'])]) }}</p>
            </div>
            <div class="rounded-2xl bg-brand-deep text-paper p-5">
                <p class="text-xs font-bold uppercase opacity-80">{{ __('author.dashboard.available_balance') }}</p>
                <p class="font-serif text-2xl font-bold mt-1">{{ \App\Support\BnNumeral::formatMoney($data['earnings']['available_poisha']) }}</p>
                <a href="{{ route('author.payouts') }}" class="text-xs underline mt-1 inline-block opacity-90">{{ __('author.nav.payouts') }} →</a>
            </div>
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/60">{{ __('author.dashboard.reading_share') }}</p>
                <p class="font-serif text-2xl font-bold text-navy mt-1">{{ $data['subscription_pool']['share_percent_display'] }}</p>
                <p class="text-xs text-navy/70 mt-1">
                    {{ __('author.dashboard.minutes_est', ['mins' => \App\Support\BnNumeral::convert($data['subscription_pool']['author_qualifying_minutes']), 'amount' => \App\Support\BnNumeral::formatMoney($data['subscription_pool']['estimated_poisha'])]) }}
                </p>
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="font-serif text-2xl font-bold text-brand-deep">{{ __('author.dashboard.my_books') }}</h2>

            @if ($data['books']->isEmpty())
                <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">
                    {{ __('author.dashboard.no_books') }}
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($data['books'] as $book)
                        <article class="rounded-2xl bg-surface border border-border-warm p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-serif text-lg font-bold text-navy">{{ $book->title }}</h3>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase {{ match($book->status) { 'published' => 'bg-brand-soft text-brand-deep', 'in_review' => 'bg-amber-100 text-amber-900', 'rejected', 'taken_down' => 'bg-red-100 text-red-800', default => 'bg-surface-muted text-navy' } }}">
                                        {{ __('author.statuses.'.$book->status) }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full bg-paper-alt border border-border-warm text-xs font-semibold text-navy">
                                        {{ __('author.book_types.'.($book->book_type ?: 'ebook')) }}
                                    </span>
                                    @if ($book->is_preorder && $book->release_at)
                                        <span class="px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-900 text-xs font-semibold">
                                            {{ __('author.books.preorder_label', ['date' => \App\Support\BnNumeral::convert($book->release_at->format('d M Y'))]) }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-navy/75">
                                    {{ \App\Support\BnNumeral::formatBookPrice((int) $book->price_bdt, (bool) $book->is_free) }}
                                    · {{ __('author.dashboard.chapters_count', ['count' => \App\Support\BnNumeral::convert($book->chapters_count)]) }}
                                    @if ($book->rejection_reason)
                                        · <span class="text-red-700 font-semibold">{{ $book->rejection_reason }}</span>
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('author.books.edit', $book) }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-paper text-xs font-semibold text-navy hover:bg-surface-muted">
                                    {{ __('author.dashboard.edit_btn') }}
                                </a>
                                @if (in_array($book->status, ['draft', 'rejected'], true))
                                    <form method="POST" action="{{ route('author.books.submit', $book) }}">
                                        @csrf
                                        <button type="submit" class="min-h-11 px-4 rounded-xl bg-brand hover:bg-brand-deep text-white text-xs font-semibold cursor-pointer">
                                            {{ __('author.dashboard.submit_review_btn') }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
@endsection
