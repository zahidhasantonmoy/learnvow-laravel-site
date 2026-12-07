@extends('layouts.app', [
    'title' => __('engagement.vocabulary.title').' | '.__('learnvow.brand'),
    'noIndex' => true,
])

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('engagement.vocabulary.title') }}</h1>
            <a href="{{ route('vocabulary.quiz') }}" class="min-h-12 px-5 inline-flex items-center rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold">
                {{ __('engagement.vocabulary.start_quiz') }} →
            </a>
        </div>

        <form method="POST" action="{{ route('vocabulary.store') }}" class="rounded-2xl bg-surface border border-border-warm p-5 flex flex-wrap gap-3">
            @csrf
            <input type="text" name="word" required placeholder="{{ app()->getLocale() === 'bn' ? 'বাংলা বা ইংরেজি শব্দ লিখুন…' : 'Enter Bengali or English word…' }}" class="flex-1 min-w-44 min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-sm text-navy">
            <input type="text" name="meaning_bn" placeholder="{{ app()->getLocale() === 'bn' ? 'অর্থ (ঐচ্ছিক)…' : 'Meaning (optional)…' }}" class="flex-1 min-w-44 min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-sm text-navy">
            <button type="submit" class="min-h-12 px-5 rounded-xl bg-brand hover:bg-brand-deep text-white text-sm font-semibold cursor-pointer">
                + {{ __('engagement.vocabulary.save_btn') }}
            </button>
        </form>

        @if ($entries->isEmpty())
            <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">
                {{ __('engagement.vocabulary.empty') }}
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach ($entries as $entry)
                    <article class="rounded-2xl bg-surface border border-border-warm p-5 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ $entry->word }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full bg-brand-soft text-brand-deep text-xs font-semibold">
                                Mastery {{ $entry->mastery_level }}/5
                            </span>
                        </div>
                        @if ($entry->pronunciation)
                            <p class="text-xs text-navy/65">/{{ $entry->pronunciation }}/</p>
                        @endif
                        @if ($entry->meaning_bn)
                            <p class="text-sm text-navy">{{ $entry->meaning_bn }}</p>
                        @endif
                        @if ($entry->meaning_en)
                            <p class="text-xs text-navy/75">{{ $entry->meaning_en }}</p>
                        @endif
                        @if ($entry->book)
                            <p class="text-[11px] text-navy/60 pt-1">From: {{ $entry->book->title }}</p>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
