@extends('layouts.app', ['title' => __('author.nav.my_books').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('author.nav.my_books') }}</h1>
            <a href="{{ route('author.books.create') }}" class="min-h-12 px-5 inline-flex items-center rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold shadow-sm">
                + {{ __('author.dashboard.new_book_btn') }}
            </a>
        </div>

        @include('author._nav')

        <form method="GET" action="{{ route('author.books.index') }}" class="flex flex-wrap items-center gap-3">
            <label for="status-filter" class="sr-only">{{ __('author.books.all_statuses') }}</label>
            <select id="status-filter" name="status" class="min-h-11 px-3.5 rounded-xl border border-border-warm bg-surface text-sm text-navy">
                <option value="">{{ __('author.books.all_statuses') }}</option>
                @foreach (['draft', 'in_review', 'published', 'rejected', 'taken_down'] as $st)
                    <option value="{{ $st }}" @selected($statusFilter === $st)>{{ __('author.statuses.'.$st) }}</option>
                @endforeach
            </select>
            <button type="submit" class="min-h-11 px-4 rounded-xl bg-brand text-white text-sm font-semibold cursor-pointer">{{ __('author.books.filter_btn') }}</button>
        </form>

        @if ($books->isEmpty())
            <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">
                {{ __('author.dashboard.no_books') }}
            </div>
        @else
            <div class="space-y-3">
                @foreach ($books as $book)
                    <article class="rounded-2xl bg-surface border border-border-warm p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-serif text-lg font-bold text-navy">{{ $book->title }}</h2>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase {{ match($book->status) { 'published' => 'bg-brand-soft text-brand-deep', 'in_review' => 'bg-amber-100 text-amber-900', 'rejected', 'taken_down' => 'bg-red-100 text-red-800', default => 'bg-surface-muted text-navy' } }}">
                                    {{ __('author.statuses.'.$book->status) }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full bg-paper-alt border border-border-warm text-xs font-semibold text-navy">
                                    {{ __('author.book_types.'.($book->book_type ?: 'ebook')) }}
                                </span>
                            </div>
                            <p class="text-xs text-navy/75">
                                {{ \App\Support\BnNumeral::formatBookPrice((int) $book->price_bdt, (bool) $book->is_free) }}
                                · {{ __('author.dashboard.chapters_count', ['count' => \App\Support\BnNumeral::convert($book->chapters_count)]) }}
                                · {{ __('author.books.reads_count', ['count' => \App\Support\BnNumeral::convert((int) $book->reads_count)]) }}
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
    </div>
@endsection
