@extends('layouts.app', [
    'title' => __('engagement.vocabulary.quiz_title').' | '.__('learnvow.brand'),
    'noIndex' => true,
])

@section('content')
    <div class="max-w-2xl mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div class="flex items-center justify-between gap-3">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('engagement.vocabulary.quiz_title') }}</h1>
            <a href="{{ route('vocabulary.index') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy">
                ← {{ __('engagement.vocabulary.title') }}
            </a>
        </div>

        @if ($cards->isEmpty())
            <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">
                {{ __('engagement.vocabulary.empty') }}
            </div>
        @else
            @php
                $card = $cards->first();
            @endphp
            <section x-data="{ revealed: false }" class="rounded-3xl bg-surface border border-border-warm p-8 text-center space-y-6 shadow-sm">
                <p class="text-xs font-bold uppercase tracking-wider text-brand">Mastery {{ $card->mastery_level }} / 5</p>
                <h2 class="font-serif text-4xl font-bold text-brand-deep">{{ $card->word }}</h2>
                @if ($card->pronunciation)
                    <p class="text-sm text-navy/65">/{{ $card->pronunciation }}/</p>
                @endif

                <div x-show="!revealed">
                    <button type="button" @click="revealed = true" class="min-h-12 px-6 rounded-xl bg-brand text-white text-sm font-semibold cursor-pointer">
                        {{ __('engagement.vocabulary.reveal_btn') }}
                    </button>
                </div>

                <div x-show="revealed" x-cloak class="space-y-4 pt-4 border-t border-border-warm">
                    @if ($card->meaning_bn)
                        <p class="text-lg font-medium text-navy">{{ $card->meaning_bn }}</p>
                    @endif
                    @if ($card->meaning_en)
                        <p class="text-sm text-navy/80">{{ $card->meaning_en }}</p>
                    @endif

                    <div class="flex flex-wrap justify-center gap-3 pt-2">
                        <form method="POST" action="{{ route('vocabulary.quiz.answer', $card) }}">
                            @csrf
                            <input type="hidden" name="known" value="0">
                            <button type="submit" class="min-h-12 px-5 rounded-xl border border-amber-300 bg-amber-50 text-amber-900 text-sm font-semibold cursor-pointer">
                                {{ __('engagement.vocabulary.practice_again') }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('vocabulary.quiz.answer', $card) }}">
                            @csrf
                            <input type="hidden" name="known" value="1">
                            <button type="submit" class="min-h-12 px-5 rounded-xl bg-brand hover:bg-brand-deep text-white text-sm font-semibold cursor-pointer">
                                ✓ {{ __('engagement.vocabulary.knew_it') }}
                            </button>
                        </form>
                    </div>
                </div>
            </section>
        @endif
    </div>
@endsection
