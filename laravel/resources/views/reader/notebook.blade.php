@php
    $locale = app()->getLocale();
    $colorStyles = [
        'yellow' => 'border-l-4 border-l-amber-400 bg-amber-50/70',
        'green' => 'border-l-4 border-l-emerald-500 bg-emerald-50/70',
        'blue' => 'border-l-4 border-l-sky-500 bg-sky-50/70',
        'pink' => 'border-l-4 border-l-pink-500 bg-pink-50/70',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="theme-color" content="#1B5E3B">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>{{ $book->title }} — {{ __('reader.notebook_title') }} | {{ __('learnvow.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-paper text-navy min-h-screen">
    <header class="border-b border-border-warm bg-paper-alt px-4 py-3">
        <div class="max-w-4xl mx-auto flex items-center justify-between gap-3">
            <div>
                <h1 class="font-serif text-xl font-bold text-brand-deep">{{ __('reader.notebook_view.heading') }} — {{ $book->title }}</h1>
                @if ($progress)
                    <p class="text-xs text-navy/75">
                        {{ __('reader.page_progress', ['page' => \App\Support\BnNumeral::convert($progress->page ?? 1), 'total' => \App\Support\BnNumeral::convert($progress->total_pages ?? 100)]) }}
                        ({{ \App\Support\BnNumeral::convert(round((float) $progress->percent)) }}%)
                    </p>
                @endif
            </div>
            <a href="{{ route('reader.show', ['slug' => $book->slug]) }}" class="min-h-12 px-4 inline-flex items-center rounded-xl bg-brand text-white text-sm font-semibold">
                ← {{ __('reader.notebook_view.back_to_reader') }}
            </a>
        </div>
    </header>

    <main class="max-w-4xl mx-auto px-4 py-8 space-y-10">
        {{-- Highlights & Notes Section --}}
        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="font-serif text-2xl font-bold text-brand-deep">{{ __('reader.notebook_view.highlights_tab') }}</h2>
                <div class="flex flex-wrap gap-1.5" role="group" aria-label="Filter highlights by color">
                    @foreach (['all' => __('reader.notebook_view.filter_all'), 'yellow' => 'Yellow', 'green' => 'Green', 'blue' => 'Blue', 'pink' => 'Pink'] as $key => $label)
                        <button
                            type="button"
                            data-color-filter="{{ $key }}"
                            aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}"
                            class="min-h-10 px-3 rounded-full border text-xs font-semibold cursor-pointer {{ $key === 'all' ? 'bg-brand-deep text-paper border-brand-deep' : 'bg-surface text-navy border-border-warm' }}"
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            @if ($highlights->isEmpty())
                <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">
                    {{ __('reader.notebook_view.empty_highlights') }}
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($highlights as $highlight)
                        <article
                            data-highlight-color="{{ $highlight->color }}"
                            class="rounded-2xl border border-border-warm p-5 space-y-2 {{ $colorStyles[$highlight->color] ?? 'bg-surface' }}"
                        >
                            <div class="flex items-center justify-between gap-2 text-xs text-navy/70">
                                <span class="font-semibold">{{ $highlight->chapter ?: $book->title }}</span>
                                <a href="{{ route('reader.show', ['slug' => $book->slug, 'cfi' => $highlight->cfi_range]) }}" class="font-semibold text-brand-deep hover:underline">
                                    {{ __('reader.notebook_view.jump_to_cfi') }} →
                                </a>
                            </div>
                            <blockquote class="font-serif text-base text-navy leading-relaxed">
                                “{{ $highlight->selected_text }}”
                            </blockquote>
                            @if ($highlight->note)
                                <p class="text-sm text-navy/85 pt-2 border-t border-border-warm/80">{{ $highlight->note }}</p>
                            @endif
                            @if (\App\Support\FeatureFlag::enabled('quote_cards'))
                                <div class="pt-2">
                                    @if ($highlight->quoteCard && $highlight->quoteCard->status === 'ready')
                                        <a href="{{ route('quotes.show', ['token' => $highlight->quoteCard->share_token]) }}" class="inline-flex items-center min-h-10 px-3.5 rounded-lg bg-brand text-white text-xs font-semibold">
                                            {{ __('engagement.quotes.view_btn') }} →
                                        </a>
                                    @else
                                        <form method="POST" action="{{ route('quotes.create', $highlight) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center min-h-10 px-3.5 rounded-lg border border-brand text-brand-deep bg-paper text-xs font-semibold cursor-pointer">
                                                ✦ {{ __('engagement.quotes.create_btn') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Bookmarks Section --}}
        <section class="space-y-4">
            <h2 class="font-serif text-2xl font-bold text-brand-deep">{{ __('reader.notebook_view.bookmarks_tab') }}</h2>

            @if ($bookmarks->isEmpty())
                <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">
                    {{ __('reader.notebook_view.empty_bookmarks') }}
                </div>
            @else
                <ul class="space-y-2.5">
                    @foreach ($bookmarks as $bookmark)
                        <li class="rounded-2xl bg-surface border border-border-warm p-4 flex items-center justify-between gap-3">
                            <div>
                                <p class="font-semibold text-sm text-navy">{{ $bookmark->label ?: $bookmark->chapter }}</p>
                                <p class="text-xs text-navy/65">{{ $bookmark->chapter }} @if ($bookmark->page) · p. {{ \App\Support\BnNumeral::convert($bookmark->page) }} @endif</p>
                            </div>
                            <a href="{{ route('reader.show', ['slug' => $book->slug, 'cfi' => $bookmark->cfi]) }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-brand text-brand-deep text-xs font-semibold">
                                {{ __('reader.notebook_view.jump_to_cfi') }} →
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </main>

    <script>
        document.querySelectorAll('[data-color-filter]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const selected = btn.getAttribute('data-color-filter');
                document.querySelectorAll('[data-color-filter]').forEach((b) => {
                    const active = b.getAttribute('data-color-filter') === selected;
                    b.setAttribute('aria-pressed', active ? 'true' : 'false');
                    b.classList.toggle('bg-brand-deep', active);
                    b.classList.toggle('text-paper', active);
                    b.classList.toggle('border-brand-deep', active);
                    b.classList.toggle('bg-surface', !active);
                    b.classList.toggle('text-navy', !active);
                    b.classList.toggle('border-border-warm', !active);
                });
                document.querySelectorAll('[data-highlight-color]').forEach((card) => {
                    const matches = selected === 'all' || card.getAttribute('data-highlight-color') === selected;
                    card.classList.toggle('hidden', !matches);
                });
            });
        });
    </script>
</body>
</html>
