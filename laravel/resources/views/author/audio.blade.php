@extends('layouts.app', ['title' => __('author.nav.audio').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('author.nav.audio') }} — {{ __('author.audio.heading_suffix') }}</h1>
                <p class="text-sm text-navy/75 mt-1">{{ __('author.audio.subtitle') }}</p>
            </div>
            <a href="{{ route('author.books.create') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl bg-cta text-white text-sm font-semibold">
                + {{ __('author.audio.new_btn') }}
            </a>
        </div>

        @include('author._nav')

        @if ($audioBooks->isEmpty())
            <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75 space-y-2">
                <p>{{ __('author.audio.empty') }}</p>
            </div>
        @else
            <div class="space-y-5">
                @foreach ($audioBooks as $book)
                    <section class="rounded-2xl bg-surface border border-border-warm p-5 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="font-serif text-xl font-bold text-navy">{{ $book->title }}</h2>
                                <p class="text-xs text-navy/70">{{ __('author.book_types.'.($book->book_type ?: 'ebook')) }} · {{ __('author.statuses.'.$book->status) }} · {{ __('author.audio.chapters_count', ['count' => \App\Support\BnNumeral::convert($book->chapters->count())]) }}</p>
                            </div>
                            <a href="{{ route('author.books.edit', $book) }}#r2-uploads" class="min-h-11 px-4 inline-flex items-center rounded-xl bg-brand text-white text-xs font-semibold">
                                {{ __('author.audio.upload_btn') }}
                            </a>
                        </div>

                        @if ($book->chapters->isEmpty())
                            <p class="text-xs text-navy/70">{{ __('author.audio.no_chapters') }}</p>
                        @else
                            <div class="divide-y divide-border-warm rounded-xl border border-border-warm bg-paper">
                                @foreach ($book->chapters as $chapter)
                                    <div class="p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-semibold text-navy">{{ __('author.audio.chapter_label', ['num' => \App\Support\BnNumeral::convert($chapter->chapter_number), 'title' => $chapter->title]) }}</p>
                                            <p class="text-xs text-navy/70">
                                                {{ __('author.audio.duration', ['duration' => $chapter->audio_duration_seconds ? \App\Support\BnNumeral::convert(gmdate('i:s', (int) $chapter->audio_duration_seconds)) : '—']) }}
                                                · {{ $chapter->audio_path ? __('author.audio.attached') : __('author.audio.no_file') }}
                                            </p>
                                        </div>
                                        @if ($chapter->audio_path)
                                            <audio controls preload="none" class="h-9 max-w-xs">
                                                <source src="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('api.v1.audiobook.stream', now()->addMinutes(15), ['slug' => $book->slug, 'chapter' => $chapter->chapter_number]) }}">
                                                {{ __('author.audio.unsupported') }}
                                            </audio>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </section>
                @endforeach
            </div>
        @endif
    </div>
@endsection
