@extends('layouts.app', ['title' => __('author.nav.audio').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('author.nav.audio') }} — Audiobook Chapters &amp; Preview</h1>
                <p class="text-sm text-navy/75 mt-1">Manage per-chapter audiobook files (MP3/M4A/M4B/OGG/AAC up to 200 MB via Direct-to-R2) and preview uploaded chapters.</p>
            </div>
            <a href="{{ route('author.books.create') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl bg-cta text-white text-sm font-semibold">
                + New Audiobook
            </a>
        </div>

        @include('author._nav')

        @if ($audioBooks->isEmpty())
            <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75 space-y-2">
                <p>No audiobooks yet. Create a book with format <strong>Audiobook Only</strong> or <strong>eBook + Audiobook</strong> to upload chapter audio files.</p>
            </div>
        @else
            <div class="space-y-5">
                @foreach ($audioBooks as $book)
                    <section class="rounded-2xl bg-surface border border-border-warm p-5 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="font-serif text-xl font-bold text-navy">{{ $book->title }}</h2>
                                <p class="text-xs text-navy/70">{{ strtoupper($book->book_type) }} · {{ strtoupper($book->status) }} · {{ $book->chapters->count() }} chapters</p>
                            </div>
                            <a href="{{ route('author.books.edit', $book) }}#r2-uploads" class="min-h-11 px-4 inline-flex items-center rounded-xl bg-brand text-white text-xs font-semibold">
                                Upload Chapter Audio (R2) →
                            </a>
                        </div>

                        @if ($book->chapters->isEmpty())
                            <p class="text-xs text-navy/70">No chapters uploaded yet. Use the Direct-to-R2 upload tool on the Edit page to add MP3/M4A chapter audio.</p>
                        @else
                            <div class="divide-y divide-border-warm rounded-xl border border-border-warm bg-paper">
                                @foreach ($book->chapters as $chapter)
                                    <div class="p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div>
                                            <p class="text-sm font-semibold text-navy">Ch. {{ $chapter->chapter_number }}: {{ $chapter->title }}</p>
                                            <p class="text-xs text-navy/70">
                                                Duration: {{ $chapter->audio_duration_seconds ? gmdate('i:s', (int) $chapter->audio_duration_seconds) : '—' }}
                                                · {{ $chapter->audio_path ? 'Audio attached' : 'No audio file yet' }}
                                            </p>
                                        </div>
                                        @if ($chapter->audio_path)
                                            <audio controls preload="none" class="h-9 max-w-xs">
                                                <source src="{{ \Illuminate\Support\Facades\URL::temporarySignedRoute('api.v1.audiobook.stream', now()->addMinutes(15), ['slug' => $book->slug, 'chapter' => $chapter->chapter_number]) }}">
                                                Your browser does not support audio playback.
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
