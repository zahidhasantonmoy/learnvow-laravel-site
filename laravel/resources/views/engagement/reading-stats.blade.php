@extends('layouts.app', [
    'title' => __('engagement.insights.title').' | '.__('learnvow.brand'),
    'noIndex' => true,
])

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('engagement.insights.title') }}</h1>
            <a href="{{ route('vocabulary.index') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface text-sm font-semibold text-navy hover:bg-surface-muted">
                {{ __('engagement.vocabulary.title') }} →
            </a>
        </div>

        {{-- KPI Cards --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/65">{{ __('engagement.insights.streak_label') }}</p>
                <p class="text-3xl font-bold text-brand-deep mt-1">{{ \App\Support\BnNumeral::convert($stats['current_streak_days']) }}d</p>
                <p class="text-xs text-navy/70 mt-1">{{ __('engagement.insights.longest_streak') }}: {{ \App\Support\BnNumeral::convert($stats['longest_streak_days']) }}d</p>
            </div>
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/65">{{ __('engagement.insights.minutes_read') }}</p>
                <p class="text-3xl font-bold text-brand-deep mt-1">{{ \App\Support\BnNumeral::convert($stats['total_reading_minutes']) }}</p>
                <p class="text-xs text-navy/70 mt-1">Today: {{ \App\Support\BnNumeral::convert($stats['today_minutes']) }} / {{ \App\Support\BnNumeral::convert($stats['goal']->daily_minutes_target) }} min ({{ $stats['daily_progress_pct'] }}%)</p>
            </div>
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/65">{{ __('engagement.insights.books_completed') }}</p>
                <p class="text-3xl font-bold text-brand-deep mt-1">{{ \App\Support\BnNumeral::convert($stats['books_completed']) }}</p>
                <p class="text-xs text-navy/70 mt-1">Started: {{ \App\Support\BnNumeral::convert($stats['books_started']) }}</p>
            </div>
            <div class="rounded-2xl bg-surface border border-border-warm p-5">
                <p class="text-xs font-bold uppercase text-navy/65">{{ __('engagement.insights.yearly_target') }}</p>
                <p class="text-3xl font-bold text-brand-deep mt-1">{{ \App\Support\BnNumeral::convert($stats['books_completed']) }} / {{ \App\Support\BnNumeral::convert($stats['goal']->yearly_books_target) }}</p>
                <p class="text-xs text-navy/70 mt-1">{{ __('engagement.insights.weekly_target') }}: {{ \App\Support\BnNumeral::convert($stats['goal']->weekly_books_target) }}</p>
            </div>
        </section>

        {{-- Goal Settings Form --}}
        <form method="POST" action="{{ route('reading-stats.goal') }}" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="daily_minutes_target" class="block text-xs font-bold text-navy mb-1">{{ __('engagement.insights.daily_target') }}</label>
                    <input id="daily_minutes_target" type="number" min="5" max="600" name="daily_minutes_target" value="{{ old('daily_minutes_target', $stats['goal']->daily_minutes_target) }}" required class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                </div>
                <div>
                    <label for="weekly_books_target" class="block text-xs font-bold text-navy mb-1">{{ __('engagement.insights.weekly_target') }}</label>
                    <input id="weekly_books_target" type="number" min="1" max="30" name="weekly_books_target" value="{{ old('weekly_books_target', $stats['goal']->weekly_books_target) }}" required class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                </div>
                <div>
                    <label for="yearly_books_target" class="block text-xs font-bold text-navy mb-1">{{ __('engagement.insights.yearly_target') }}</label>
                    <input id="yearly_books_target" type="number" min="1" max="365" name="yearly_books_target" value="{{ old('yearly_books_target', $stats['goal']->yearly_books_target) }}" required class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                </div>
            </div>
            <button type="submit" class="min-h-12 px-6 rounded-xl bg-brand hover:bg-brand-deep text-white text-sm font-semibold cursor-pointer">
                {{ __('engagement.insights.save_goal_btn') }}
            </button>
        </form>

        {{-- For You v1 Rail --}}
        @if ($forYou->isNotEmpty())
            <section class="space-y-4">
                <div>
                    <h2 class="font-serif text-2xl font-bold text-brand-deep">{{ __('engagement.insights.for_you_title') }}</h2>
                    <p class="text-sm text-navy/75">{{ __('engagement.insights.for_you_sub') }}</p>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                    @foreach ($forYou as $book)
                        <x-book-card :book="$book" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
