@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    // Public-domain books are DRM-free by design — they must never get copy-disabled chrome.
    $isPaid = ! $book->is_free && ! $book->is_public_domain;
    $embed = (bool) ($embed ?? request()->boolean('embed'));
    $isFixedLayout = $book->files()->where('type', 'pdf')->exists();
    // A paid fixed-layout PDF cannot be page-sliced into a sample, so a Guest or an
    // unentitled Reader sees the purchase panel instead of a viewer that cannot load.
    $pdfSampleLocked = $isFixedLayout && $sampleMode;
    $signInUrl = url('/' . app()->getLocale() . '/login')
        . '?redirect=' . urlencode('/reader/' . $book->slug);
    $initialPdfPage = 1;
    if (is_string($initialCfi ?? null) && preg_match('/^pdf-page-(\d+)$/', $initialCfi, $m)) {
        $initialPdfPage = max(1, (int) $m[1]);
    }
    $readerConfig = [
        'bookSlug' => $book->slug,
        'bookTitle' => $book->title,
        'language' => $book->language ?: 'bn',
        'isPaid' => $isPaid,
        'sampleMode' => $sampleMode,
        'isAuthenticated' => auth()->check(),
        'signInUrl' => $signInUrl,
        'pdfSampleLocked' => $pdfSampleLocked,
        'canSaveVocabulary' => auth()->check() && \App\Support\FeatureFlag::enabled('reading_insights'),
        'ttsEnabled' => \App\Support\FeatureFlag::enabled('tts_audiobook'),
        'canDownloadOffline' => $tocData['can_download_offline'],
        'embed' => $embed,
        'isFixedLayout' => $isFixedLayout,
        'initialPdfPage' => $initialPdfPage,
        'totalPages' => $estimatedTotalPages ?? ($book->page_count ?: max(1, count($tocData['chapters']))),
        'initialChapterNumber' => $initialChapterNumber,
        'initialCfi' => $initialCfi,
        'initialReadingSeconds' => $notebook['progress']?->reading_seconds ?? 0,
        'chapters' => $tocData['chapters'],
        'i18n' => [
            'pageProgress' => __('reader.page_progress'),
            'timeLeft' => __('reader.time_left'),
            'synced' => __('reader.synced'),
            'syncOfflineQueued' => __('reader.sync_offline_queued'),
            'noMatches' => __('reader.search_panel.no_matches'),
            'dictNotFound' => __('reader.dictionary_panel.not_found'),
            'meaningBn' => __('reader.dictionary_panel.meaning_bn'),
            'meaningEn' => __('reader.dictionary_panel.meaning_en'),
            'offlineReady' => __('reader.offline_panel.ready'),
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <meta name="theme-color" content="#0F5C73">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>{{ $book->title }} — {{ __('reader.title_suffix') }} | {{ __('learnvow.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/reader.js'])
    {{-- The reader engines are code-split; preload only the one this book needs (see App\Support\ReaderAssets). --}}
    @unless ($pdfSampleLocked)
        @foreach (\App\Support\ReaderAssets::enginePreloads($isFixedLayout) as $engineModule)
            <link rel="modulepreload" href="{{ $engineModule }}">
        @endforeach
    @endunless
    <style>
        :root {
            --color-brand: #0F5C73;
            --color-brand-deep: #0B4759;
            --color-brand-soft: #E6F3F7;
            --color-cta: #0F5C73;
            --color-cta-hover: #0B4759;
            --color-paper: #F6F8FA;
            --color-paper-alt: #EDF2F6;
            --color-surface: #FFFFFF;
            --color-navy: #111827;
            --color-border-warm: #DCE4EC;
        }
        .bg-brand, .bg-cta { background-color: #0F5C73 !important; }
        .bg-brand-deep, .bg-cta-hover { background-color: #0B4759 !important; }
        .bg-brand-soft { background-color: #E6F3F7 !important; }
        .text-brand { color: #0F5C73 !important; }
        .text-brand-deep { color: #0B4759 !important; }
        .border-brand { border-color: #0F5C73 !important; }
        .accent-brand { accent-color: #0F5C73 !important; }
        body, #reader-shell, #reader-header, #reader-footer { background-color: #F6F8FA; color: #111827; }
        .bg-surface { background-color: #FFFFFF; }
        .border-border-warm { border-color: #DCE4EC; }
        @if ($embed)
        .reader-public-chrome, #reader-locked-panel, #reader-signin-prompt { display: none !important; }
        @endif
    </style>
</head>
<body data-embed="{{ $embed ? 'true' : 'false' }}" class="bg-paper text-navy {{ $isFixedLayout ? 'h-dvh overflow-hidden' : 'min-h-screen overflow-x-hidden' }}">
    <div id="reader-shell" data-reader-embed="{{ $embed ? 'true' : 'false' }}" class="{{ $isFixedLayout ? 'h-dvh overflow-hidden' : 'min-h-screen' }} flex flex-col transition-colors duration-200" data-paid-book="{{ $isPaid ? 'true' : 'false' }}">
        <header id="reader-header" class="sticky top-0 z-30 border-b border-border-warm bg-surface/95 backdrop-blur px-2.5 sm:px-5 py-2 transition-all duration-200">
            <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2 min-w-0 max-w-[65%] sm:max-w-[34%]">
                    <a href="{{ url($localePrefix . '/books/' . $book->slug) }}" class="reader-public-chrome min-h-12 min-w-12 px-2.5 inline-flex items-center justify-center rounded-lg border border-border-warm bg-surface text-xs font-semibold text-navy hover:bg-paper-alt shrink-0" title="{{ __('reader.back_to_book') }}" aria-label="{{ __('reader.back_to_book') }}">
                        ← <span class="hidden lg:inline ml-1">{{ __('reader.back_to_book') }}</span>
                    </a>
                    <div class="min-w-0">
                        <h1 class="font-serif font-bold text-xs sm:text-sm text-brand-deep truncate">{{ $book->title }}</h1>
                        <div class="flex items-center gap-1 text-[10px] text-navy/70">
                            <span id="reader-chapter-title" class="truncate"></span>
                            @if ($sampleMode)
                                <span class="px-1.5 py-0.5 rounded-full font-semibold shrink-0" style="background-color: #EEF0FB; color: #3E4BB3;">{{ __('reader.sample_mode_badge') }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                @if ($isFixedLayout)
                    {{-- Unified Slim PDF Controls --}}
                    <div id="pdf-toolbar" class="flex flex-wrap items-center gap-1 text-xs">
                        <button type="button" id="btn-pdf-zoom-out" class="min-h-11 min-w-11 sm:min-h-8 sm:min-w-7 px-1.5 rounded-lg border border-border-warm bg-surface text-navy font-semibold cursor-pointer" aria-label="Zoom out">−</button>
                        <span id="pdf-zoom-label" class="px-1 text-[11px] font-semibold opacity-80 min-w-[38px] text-center">100%</span>
                        <button type="button" id="btn-pdf-zoom-in" class="min-h-11 min-w-11 sm:min-h-8 sm:min-w-7 px-1.5 rounded-lg border border-border-warm bg-surface text-navy font-semibold cursor-pointer" aria-label="Zoom in">+</button>

                        <button type="button" id="btn-pdf-mode-scroll" class="min-h-11 sm:min-h-8 px-2.5 sm:px-2 rounded-lg border border-brand bg-brand text-white font-semibold cursor-pointer" title="Continuous scroll">Scroll</button>
                        <button type="button" id="btn-pdf-mode-single" class="hidden sm:inline-flex items-center min-h-8 px-2 rounded-lg border border-border-warm bg-surface text-navy font-medium cursor-pointer" title="Single page (Fit Page)">1P</button>
                        <button type="button" id="btn-pdf-mode-spread" class="hidden md:inline-flex items-center min-h-8 px-2 rounded-lg border border-border-warm bg-surface text-navy font-medium cursor-pointer" title="Two-page book spread">2P</button>

                        <button type="button" id="btn-pdf-fit-page" class="hidden sm:inline-flex items-center min-h-8 px-2 rounded-lg border border-border-warm bg-surface text-navy font-medium cursor-pointer" title="Fit whole page">Fit</button>
                        <button type="button" id="btn-pdf-zoom-fit" class="hidden lg:inline-flex items-center min-h-8 px-2 rounded-lg border border-border-warm bg-surface text-navy font-medium cursor-pointer" title="Fit width">Width</button>

                        <div class="hidden sm:flex items-center gap-1 ml-0.5">
                            <label for="pdf-page-input" class="sr-only">Page</label>
                            <input type="number" id="pdf-page-input" min="1" value="{{ $initialPdfPage }}" class="w-12 min-h-8 px-1 rounded-lg border border-border-warm bg-white text-center text-xs font-medium text-navy" />
                            <span id="pdf-page-total" class="text-[11px] opacity-75">/ {{ \App\Support\BnNumeral::convert($estimatedTotalPages ?? ($book->page_count ?: 1)) }}</span>
                            <button type="button" id="btn-pdf-page-go" class="min-h-8 px-2 rounded-lg bg-brand text-white font-medium cursor-pointer">Go</button>
                        </div>

                        <button type="button" id="btn-pdf-pin" class="hidden sm:inline-flex min-h-8 min-w-8 px-1.5 items-center justify-center rounded-lg border border-border-warm bg-surface text-navy cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand" title="Pin toolbar (disable auto-hide)" aria-label="Pin toolbar" aria-pressed="false">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 17v5"/><path d="M9 10.76a2 2 0 0 1-1.11 1.79l-1.78.9A2 2 0 0 0 5 15.24V16a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-.76a2 2 0 0 0-1.11-1.79l-1.78-.9A2 2 0 0 1 15 10.76V7a1 1 0 0 1 1-1 2 2 0 0 0 0-4H8a2 2 0 0 0 0 4 1 1 0 0 1 1 1z"/></svg>
                        </button>
                        <button type="button" id="btn-pdf-focus" class="hidden sm:inline-flex min-h-8 min-w-8 px-1.5 items-center justify-center rounded-lg border border-border-warm bg-surface text-navy cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand" title="Fullscreen Focus (F)" aria-label="Toggle fullscreen focus">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
                        </button>
                    </div>
                @endif

                <div class="flex flex-wrap items-center justify-end gap-1.5 max-w-full">
                    @if (! $isFixedLayout || count($tocData['chapters']) > 1)
                        <button type="button" data-toggle-drawer="drawer-toc" class="min-h-12 px-2.5 rounded-lg border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer">{{ __('reader.toc') }}</button>
                    @endif
                    @unless ($isFixedLayout)
                        <button type="button" data-toggle-drawer="drawer-search" class="min-h-12 px-2.5 rounded-lg border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer">{{ __('reader.search') }}</button>
                    @endunless
                    <button type="button" data-toggle-drawer="drawer-dictionary" class="hidden sm:inline-flex items-center min-h-12 px-2.5 rounded-lg border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer">{{ __('reader.dictionary') }}</button>
                    @if (\App\Support\FeatureFlag::enabled('tts_audiobook') && ! $isFixedLayout)
                        <button type="button" data-toggle-drawer="drawer-tts" class="hidden sm:inline-flex items-center min-h-12 px-2.5 rounded-lg border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer">{{ __('engagement.tts.play') }}</button>
                    @endif
                    @if (\App\Support\FeatureFlag::enabled('tts_audiobook') && ($book->has_audiobook || in_array($book->book_type, ['audiobook', 'both'], true)))
                        <a href="{{ route('audiobook.show', ['slug' => $book->slug]) }}" class="reader-public-chrome min-h-12 px-2.5 inline-flex items-center rounded-lg border border-brand bg-brand-soft text-xs font-semibold text-brand-deep">{{ $locale === 'bn' ? 'অডিও' : 'Audio' }}</a>
                    @endif
                    <button type="button" id="btn-save-bookmark" class="min-h-12 min-w-12 px-2 rounded-lg border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer" title="{{ __('reader.bookmark') }}" aria-label="{{ __('reader.bookmark') }}">★</button>
                    @if ($isFixedLayout)
                        <button type="button" data-toggle-drawer="drawer-bookmarks" class="hidden sm:inline-flex min-h-12 px-2.5 items-center rounded-lg border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer" title="Bookmarked pages">{{ $locale === 'bn' ? 'বুকমার্ক' : 'Saved' }}</button>
                    @endif
                    @unless ($isFixedLayout)
                        <button type="button" data-toggle-drawer="drawer-highlight" class="min-h-12 px-2.5 rounded-lg border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer">{{ __('reader.highlight') }}</button>
                    @endunless
                    @auth
                        <a href="{{ route('reader.notebook', ['slug' => $book->slug]) }}" class="reader-public-chrome hidden sm:inline-flex min-h-12 px-2.5 items-center rounded-lg border border-border-warm bg-surface text-xs font-semibold text-brand-deep">{{ __('reader.notebook') }}</a>
                    @endauth
                    <button type="button" data-toggle-drawer="drawer-offline" class="hidden md:inline-flex min-h-12 px-2.5 items-center rounded-lg border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer">{{ __('reader.offline') }}</button>
                    <button type="button" data-toggle-drawer="drawer-settings" class="min-h-12 min-w-12 px-3 rounded-lg bg-brand text-white text-xs font-bold cursor-pointer">Aa</button>
                </div>
            </div>
        </header>

        {{-- Main Reading Stage --}}
        <main id="reader-stage" class="flex-1 {{ $isFixedLayout ? 'min-h-0 flex flex-col w-full max-w-none px-0 py-0' : 'w-full max-w-4xl px-3 sm:px-6 py-6' }} mx-auto relative {{ $isPaid ? 'select-none' : '' }}">
            @if ($isPaid)
                <p class="text-[11px] text-navy/60 px-3 pt-1 shrink-0">{{ __('reader.copy_disabled_notice') }}</p>
            @endif

            {{-- Floating Focus Exit Pill & Auto-Hide Page Indicator --}}
            <button type="button" id="btn-pdf-exit-focus" class="hidden fixed top-3 right-3 z-50 min-h-9 px-3 rounded-full bg-navy/85 text-white text-xs font-semibold shadow-lg backdrop-blur cursor-pointer hover:bg-navy">
                ✕ {{ $locale === 'bn' ? 'বার দেখান' : 'Show Controls' }}
            </button>
            <div id="pdf-floating-pill" class="hidden fixed bottom-3 left-3 z-40 px-3 py-1 rounded-full bg-navy/80 text-white text-[11px] font-semibold shadow-md backdrop-blur pointer-events-none"></div>

            {{-- Fixed-Layout PDF.js Container (Zero Nested Borders, Edge-to-Edge on Mobile) --}}
            <div id="pdf-viewer" class="{{ $isFixedLayout && ! $pdfSampleLocked ? 'flex-1 min-h-0 flex flex-col' : 'hidden' }} w-full overflow-hidden">
                <div id="pdf-canvas-wrap" class="flex-1 min-h-0 relative w-full overflow-auto px-0 py-1 sm:px-6 sm:py-4 flex justify-center items-start bg-[#EDF2F6]">
                    <div id="pdf-loading-bar" class="absolute inset-x-4 top-6 z-10 mx-auto max-w-sm rounded-xl border border-border-warm bg-paper/95 p-4 text-center shadow-md space-y-2">
                        <p id="pdf-loading-text" class="text-xs font-semibold text-navy">{{ $locale === 'bn' ? 'বই লোড হচ্ছে…' : 'Loading PDF…' }}</p>
                        <div class="w-full h-2 rounded-full bg-surface-muted overflow-hidden">
                            <div id="pdf-loading-fill" class="h-full bg-brand transition-all duration-200" style="width: 8%"></div>
                        </div>
                    </div>
                    <div id="pdf-single-stage" class="hidden items-start justify-center gap-4">
                        <canvas id="pdf-canvas" class="shadow-md sm:rounded bg-white transition-[filter] duration-200"></canvas>
                        <canvas id="pdf-canvas-right" class="hidden shadow-md sm:rounded bg-white transition-[filter] duration-200"></canvas>
                    </div>
                    <div id="pdf-scroll-stage" class="flex flex-col items-center gap-2 sm:gap-4 w-full"></div>
                </div>
                <div id="pdf-status-msg" class="hidden shrink-0 px-4 py-2 text-center text-xs text-red-700 bg-red-50 border-t border-red-200"></div>
            </div>

            {{-- epub.js Rendition Container --}}
            <div id="epub-viewer" class="{{ $isFixedLayout ? 'hidden ' : '' }}w-full min-h-[60vh] rounded-2xl border border-border-warm/60 overflow-hidden">
                <div id="reader-loading-skeleton" class="p-8 space-y-4 animate-pulse" aria-live="polite">
                    <div class="h-6 w-2/5 rounded bg-border-warm/60"></div>
                    <div class="h-4 w-full rounded bg-border-warm/40"></div>
                    <div class="h-4 w-11/12 rounded bg-border-warm/40"></div>
                    <div class="h-4 w-4/5 rounded bg-border-warm/40"></div>
                    <p class="text-xs text-navy/60 pt-2">{{ $locale === 'bn' ? 'অধ্যায় লোড হচ্ছে…' : 'Loading chapter…' }}</p>
                </div>
            </div>

            {{-- Accessible Fallback Chapter Surface --}}
            <article id="chapter-fallback" class="hidden font-serif leading-8 space-y-4 py-4"></article>

            {{-- Sample Limit / Locked Paywall Notice --}}
            {{-- Sign-in prompt for Guests who tap Bookmark / Highlight (no silent redirect). --}}
            <div id="reader-signin-prompt" class="reader-public-chrome hidden mt-6 rounded-2xl bg-brand-soft border border-brand/25 p-5 sm:p-6 text-center space-y-3">
                <p class="text-sm sm:text-base font-semibold text-brand-deep">{{ __('reader.guest_sync_note') }}</p>
                <a href="{{ $signInUrl }}" class="min-h-12 px-6 inline-flex items-center justify-center rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold">
                    {{ __('learnvow.nav.login') }} / {{ __('learnvow.nav.register') }}
                </a>
            </div>

            <div id="reader-locked-panel" class="reader-public-chrome {{ $pdfSampleLocked ? '' : 'hidden' }} mt-6 rounded-2xl bg-surface border border-border-warm p-6 sm:p-8 text-center space-y-4 shadow-sm">
                <h2 class="font-serif text-2xl font-bold text-brand-deep">{{ __('reader.locked_chapter_title') }}</h2>
                <p class="text-sm sm:text-base text-navy/80 max-w-lg mx-auto">{{ __('reader.locked_chapter_body') }}</p>
                <a href="{{ url($localePrefix . '/books/' . $book->slug) }}" class="min-h-12 px-6 inline-flex items-center rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold">
                    {{ __('reader.unlock_cta') }}
                </a>
            </div>
        </main>

        {{-- Bottom Progress & Chapter Bar --}}
        <footer id="reader-footer" class="shrink-0 sticky bottom-0 z-20 border-t border-border-warm bg-paper/95 backdrop-blur px-2.5 sm:px-6 py-1.5 sm:py-2.5 transition-colors duration-200">
            <div class="max-w-4xl mx-auto space-y-1">
                @if ($isFixedLayout)
                    <div class="flex items-center gap-2">
                        <label for="pdf-page-slider" class="sr-only">Page scrubber</label>
                        <input type="range" id="pdf-page-slider" min="1" max="{{ $estimatedTotalPages ?? ($book->page_count ?: 1) }}" value="{{ $initialPdfPage }}" class="w-full h-2 accent-brand cursor-pointer" />
                    </div>
                @else
                    <div class="w-full h-1.5 sm:h-2 rounded-full bg-surface-muted overflow-hidden">
                        <div id="reader-progress-bar" class="h-full bg-brand transition-all duration-300" style="width: 5%"></div>
                    </div>
                @endif
                <div class="grid grid-cols-[auto_1fr_auto] items-center gap-2 text-xs text-navy/80">
                    <button type="button" id="btn-prev-chapter" class="min-h-12 sm:min-h-11 px-3 sm:px-4 rounded-xl border border-border-warm bg-surface font-semibold text-navy cursor-pointer whitespace-nowrap">← <span class="hidden sm:inline">{{ __('reader.prev_chapter') }}</span></button>
                    <div class="text-center space-y-0.5 min-w-0">
                        <p id="reader-progress-text" class="font-semibold text-navy truncate"></p>
                        <p class="text-[10px] sm:text-[11px] opacity-75 truncate">
                            <span id="reader-time-left"></span>
                            <span aria-hidden="true"> · </span>
                            <span id="reader-sync-badge">{{ auth()->check() ? __('reader.synced') : __('reader.guest_sync_note') }}</span>
                        </p>
                    </div>
                    <button type="button" id="btn-next-chapter" class="min-h-12 sm:min-h-11 px-3 sm:px-4 rounded-xl border border-border-warm bg-surface font-semibold text-navy cursor-pointer whitespace-nowrap"><span class="hidden sm:inline">{{ __('reader.next_chapter') }} </span>→</button>
                </div>
            </div>
        </footer>
    </div>

    {{-- TOC Drawer --}}
    <aside id="drawer-toc" data-reader-drawer class="hidden fixed inset-y-0 right-0 z-50 w-full max-w-sm bg-surface border-l border-border-warm shadow-xl p-5 overflow-y-auto space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-serif text-lg font-bold text-brand-deep">{{ __('reader.toc') }}</h2>
            <button type="button" data-close-drawers class="min-h-11 px-3 rounded-lg border border-border-warm text-sm cursor-pointer">✕</button>
        </div>
        <ul class="space-y-2">
            @foreach ($tocData['chapters'] as $ch)
                <li>
                    <button type="button" data-toc-chapter="{{ $ch['chapter_number'] }}" class="w-full text-left min-h-12 px-3.5 py-2.5 rounded-xl border border-border-warm hover:bg-brand-soft/40 flex items-center justify-between gap-2 cursor-pointer">
                        <span class="text-sm font-medium text-navy">{{ $ch['title'] }}</span>
                        <span class="text-xs shrink-0 {{ $ch['unlocked'] ? 'text-brand' : 'text-navy/60 font-semibold' }}">
                            {{ $ch['unlocked'] ? \App\Support\BnNumeral::convert($ch['estimated_minutes']) . ($locale === 'bn' ? ' মিনিট' : 'm') : ($locale === 'bn' ? 'লকড' : 'Locked') }}
                        </span>
                    </button>
                </li>
            @endforeach
        </ul>
    </aside>

    {{-- Reader Settings Drawer --}}
    <aside id="drawer-settings" data-reader-drawer class="hidden fixed inset-y-0 right-0 z-50 w-full max-w-sm bg-surface border-l border-border-warm shadow-xl p-5 overflow-y-auto space-y-5">
        <div class="flex items-center justify-between">
            <h2 class="font-serif text-lg font-bold text-brand-deep">{{ __('reader.settings_panel.title') }}</h2>
            <button type="button" data-close-drawers class="min-h-11 px-3 rounded-lg border border-border-warm text-sm cursor-pointer">✕</button>
        </div>

        @unless ($isFixedLayout)
            <div class="space-y-2">
                <p class="text-xs font-bold uppercase text-navy/70">{{ __('reader.settings_panel.layout_mode') }}</p>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" data-mode-btn="paginated" class="min-h-12 rounded-xl border border-border-warm text-sm font-semibold cursor-pointer">{{ __('reader.settings_panel.paginated') }}</button>
                    <button type="button" data-mode-btn="scroll" class="min-h-12 rounded-xl border border-border-warm text-sm font-semibold cursor-pointer">{{ __('reader.settings_panel.scroll') }}</button>
                </div>
            </div>
        @endunless

        <div class="space-y-2">
            <p class="text-xs font-bold uppercase text-navy/70">{{ __('reader.settings_panel.theme') }}</p>
            <div class="grid grid-cols-4 gap-2">
                <button type="button" data-theme-btn="paper" class="min-h-12 rounded-xl border border-border-warm bg-[#FDF8EE] text-[#14304A] text-xs font-semibold cursor-pointer">{{ __('reader.settings_panel.theme_paper') }}</button>
                <button type="button" data-theme-btn="sepia" class="min-h-12 rounded-xl border border-border-warm bg-[#F4ECD8] text-[#3B2F23] text-xs font-semibold cursor-pointer">{{ __('reader.settings_panel.theme_sepia') }}</button>
                <button type="button" data-theme-btn="night" class="min-h-12 rounded-xl border border-border-warm bg-[#111820] text-[#E5E7EB] text-xs font-semibold cursor-pointer">{{ __('reader.settings_panel.theme_night') }}</button>
                <button type="button" data-theme-btn="white" class="min-h-12 rounded-xl border border-border-warm bg-white text-gray-900 text-xs font-semibold cursor-pointer">{{ __('reader.settings_panel.theme_white') }}</button>
            </div>
        </div>

        @unless ($isFixedLayout)
            <div class="space-y-1.5">
                <label for="setting-font-family" class="block text-xs font-bold uppercase text-navy/70">{{ __('reader.settings_panel.font_family') }}</label>
                <select id="setting-font-family" class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                    <option value="Noto Serif Bengali">Noto Serif Bengali (বাংলা সেরিফ)</option>
                    <option value="Hind Siliguri">Hind Siliguri (বাংলা স্যান্স)</option>
                    <option value="Noto Sans Bengali">Noto Sans Bengali (নোটো বাংলা)</option>
                    <option value="Literata">Literata (English Serif)</option>
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="setting-size-step" class="block text-xs font-bold uppercase text-navy/70">{{ __('reader.settings_panel.font_size') }}</label>
                <input id="setting-size-step" type="range" min="1" max="5" step="1" value="3" class="w-full accent-brand">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="setting-line-height" class="block text-xs font-bold uppercase text-navy/70 mb-1">{{ __('reader.settings_panel.line_height') }}</label>
                    <select id="setting-line-height" class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                        <option value="1.5">{{ \App\Support\BnNumeral::convert('1.5') }}</option>
                        <option value="1.8">{{ \App\Support\BnNumeral::convert('1.8') }}</option>
                        <option value="2.0">{{ \App\Support\BnNumeral::convert('2.0') }}</option>
                        <option value="2.2">{{ \App\Support\BnNumeral::convert('2.2') }}</option>
                    </select>
                </div>
                <div>
                    <label for="setting-margin" class="block text-xs font-bold uppercase text-navy/70 mb-1">{{ __('reader.settings_panel.margins') }}</label>
                    <select id="setting-margin" class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                        <option value="compact">{{ __('reader.settings_panel.margin_compact') }}</option>
                        <option value="comfortable">{{ __('reader.settings_panel.margin_comfortable') }}</option>
                        <option value="wide">{{ __('reader.settings_panel.margin_wide') }}</option>
                    </select>
                </div>
            </div>
        @endunless

        <div class="space-y-1.5">
            <label for="setting-brightness" class="block text-xs font-bold uppercase text-navy/70">{{ __('reader.settings_panel.brightness') }}</label>
            <input id="setting-brightness" type="range" min="60" max="100" step="5" value="100" class="w-full accent-brand">
        </div>

        @unless ($isFixedLayout)
            <div class="space-y-2 pt-3 border-t border-border-warm md:hidden">
                <p class="text-xs font-bold uppercase text-navy/70">{{ $locale === 'bn' ? 'অতিরিক্ত টুলস' : 'More Tools' }}</p>
                <div class="grid grid-cols-2 gap-2">
                    <button type="button" data-toggle-drawer="drawer-dictionary" class="min-h-11 px-3 rounded-xl border border-border-warm bg-paper text-xs font-semibold text-navy cursor-pointer">{{ __('reader.dictionary') }}</button>
                    @if (\App\Support\FeatureFlag::enabled('tts_audiobook'))
                        <button type="button" data-toggle-drawer="drawer-tts" class="min-h-11 px-3 rounded-xl border border-border-warm bg-paper text-xs font-semibold text-navy cursor-pointer">{{ __('engagement.tts.play') }}</button>
                    @endif
                    <button type="button" data-toggle-drawer="drawer-offline" class="min-h-11 px-3 rounded-xl border border-border-warm bg-paper text-xs font-semibold text-navy cursor-pointer col-span-2">{{ __('reader.offline') }}</button>
                </div>
            </div>
        @endunless

        @if ($isFixedLayout)
            <div class="space-y-2.5 pt-2 border-t border-border-warm">
                <p class="text-xs font-bold uppercase text-navy/70">{{ $locale === 'bn' ? 'স্ক্যানড PDF আরামদায়ক সেটিংস' : 'Scanned PDF Comfort' }}</p>
                <button type="button" id="btn-pdf-trim" aria-pressed="false" class="w-full min-h-11 px-3 rounded-xl border border-border-warm bg-paper text-left text-xs font-semibold text-navy flex items-center justify-between cursor-pointer">
                    <span>{{ $locale === 'bn' ? 'সাদা বর্ডার ক্রপ (Trim Margins)' : 'Smart Margin Trim (+18% text)' }}</span>
                    <span id="pdf-trim-state" class="text-[11px] opacity-75">OFF</span>
                </button>
                <button type="button" id="btn-pdf-contrast" aria-pressed="false" class="w-full min-h-11 px-3 rounded-xl border border-border-warm bg-paper text-left text-xs font-semibold text-navy flex items-center justify-between cursor-pointer">
                    <span>{{ $locale === 'bn' ? 'স্পষ্ট কালি (Crisp Ink Contrast)' : 'Crisp Ink Contrast Boost' }}</span>
                    <span id="pdf-contrast-state" class="text-[11px] opacity-75">OFF</span>
                </button>
                <div class="grid grid-cols-2 gap-2 pt-1 sm:hidden">
                    <button type="button" data-toggle-drawer="drawer-bookmarks" class="min-h-11 px-3 rounded-xl border border-border-warm bg-paper text-xs font-semibold text-navy cursor-pointer">★ {{ $locale === 'bn' ? 'বুকমার্ক' : 'Saved Pages' }}</button>
                    <button type="button" data-toggle-drawer="drawer-offline" class="min-h-11 px-3 rounded-xl border border-border-warm bg-paper text-xs font-semibold text-navy cursor-pointer">{{ __('reader.offline') }}</button>
                </div>
            </div>
        @endif
    </aside>

    @if ($isFixedLayout)
        {{-- Bookmarked Pages Drawer --}}
        <aside id="drawer-bookmarks" data-reader-drawer class="hidden fixed inset-y-0 right-0 z-50 w-full max-w-sm bg-surface border-l border-border-warm shadow-xl p-5 overflow-y-auto space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-serif text-lg font-bold text-brand-deep">★ {{ $locale === 'bn' ? 'বুকমার্ক করা পেজ' : 'Bookmarked Pages' }}</h2>
                <button type="button" data-close-drawers class="min-h-11 px-3 rounded-lg border border-border-warm text-sm cursor-pointer">✕</button>
            </div>
            <ul id="pdf-bookmarks-list" class="space-y-2 text-xs">
                @forelse (($notebook['bookmarks'] ?? []) as $bm)
                    @php
                        $bmPage = null;
                        if (is_string($bm['cfi'] ?? null) && preg_match('/^pdf-page-(\d+)$/', $bm['cfi'], $m)) {
                            $bmPage = (int) $m[1];
                        }
                    @endphp
                    @if ($bmPage)
                        <li>
                            <button type="button" data-jump-pdf-page="{{ $bmPage }}" class="w-full text-left min-h-11 px-3.5 py-2.5 rounded-xl border border-border-warm hover:bg-brand-soft/40 flex items-center justify-between gap-2 cursor-pointer">
                                <span class="font-semibold text-navy">{{ $locale === 'bn' ? 'পেজ ' : 'Page ' }}{{ $bmPage }}</span>
                                <span class="text-[11px] opacity-70">{{ $bm['created_at'] ?? '' }}</span>
                            </button>
                        </li>
                    @endif
                @empty
                    <li class="text-navy/60 py-4 text-center">{{ $locale === 'bn' ? 'এখনো কোনো পেজ বুকমার্ক করা হয়নি। ★ বাটনে চাপুন।' : 'No bookmarked pages yet. Tap ★ to save a page.' }}</li>
                @endforelse
            </ul>
        </aside>
    @endif

    {{-- In-Book Search Drawer --}}
    <aside id="drawer-search" data-reader-drawer class="hidden fixed inset-y-0 right-0 z-50 w-full max-w-sm bg-surface border-l border-border-warm shadow-xl p-5 overflow-y-auto space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-serif text-lg font-bold text-brand-deep">{{ __('reader.search_panel.title') }}</h2>
            <button type="button" data-close-drawers class="min-h-11 px-3 rounded-lg border border-border-warm text-sm cursor-pointer">✕</button>
        </div>
        <form id="inbook-search-form" class="flex gap-2">
            <input id="inbook-search-input" type="search" required aria-label="{{ __('reader.search_panel.placeholder') }}" placeholder="{{ __('reader.search_panel.placeholder') }}" class="flex-1 min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm text-navy">
            <button type="submit" class="min-h-12 px-4 rounded-xl bg-brand text-white text-sm font-semibold cursor-pointer">{{ __('reader.search_panel.button') }}</button>
        </form>
        <div id="inbook-search-results" class="space-y-2"></div>
    </aside>

    {{-- Bengali Dictionary Drawer --}}
    <aside id="drawer-dictionary" data-reader-drawer class="hidden fixed inset-y-0 right-0 z-50 w-full max-w-sm bg-surface border-l border-border-warm shadow-xl p-5 overflow-y-auto space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-serif text-lg font-bold text-brand-deep">{{ __('reader.dictionary_panel.title') }}</h2>
            <button type="button" data-close-drawers class="min-h-11 px-3 rounded-lg border border-border-warm text-sm cursor-pointer">✕</button>
        </div>
        <p class="text-xs text-navy/75">{{ __('reader.dictionary_panel.hint') }}</p>
        <form id="dict-search-form" class="flex gap-2">
            <input id="dict-word-input" type="search" required aria-label="{{ __('reader.dictionary_panel.placeholder') }}" placeholder="{{ __('reader.dictionary_panel.placeholder') }}" class="flex-1 min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm text-navy">
            <button type="submit" class="min-h-12 px-4 rounded-xl bg-brand text-white text-sm font-semibold cursor-pointer">{{ __('reader.dictionary_panel.lookup') }}</button>
        </form>
        <div id="dict-result" class="rounded-xl bg-paper-alt border border-border-warm p-4 text-sm text-navy"></div>
    </aside>

    @if (\App\Support\FeatureFlag::enabled('tts_audiobook'))
        {{-- Browser SpeechSynthesis TTS Drawer --}}
        <aside id="drawer-tts" data-reader-drawer class="hidden fixed inset-y-0 right-0 z-50 w-full max-w-sm bg-surface border-l border-border-warm shadow-xl p-5 overflow-y-auto space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-serif text-lg font-bold text-brand-deep">{{ __('engagement.tts.title') }}</h2>
                <button type="button" data-close-drawers class="min-h-11 px-3 rounded-lg border border-border-warm text-sm cursor-pointer">✕</button>
            </div>
            <div class="space-y-2">
                <label for="tts-rate" class="block text-xs font-bold uppercase text-navy/70">{{ __('engagement.tts.speed') }}</label>
                <select id="tts-rate" class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                    <option value="0.75">0.75x</option>
                    <option value="1" selected>1.0x</option>
                    <option value="1.25">1.25x</option>
                    <option value="1.5">1.5x</option>
                    <option value="2">2.0x</option>
                </select>
            </div>
            <div class="grid grid-cols-3 gap-2">
                <button type="button" id="btn-tts-play" class="min-h-12 rounded-xl bg-brand text-white text-xs font-bold cursor-pointer">▶ {{ __('engagement.tts.play') }}</button>
                <button type="button" id="btn-tts-pause" class="min-h-12 rounded-xl border border-border-warm bg-paper text-navy text-xs font-semibold cursor-pointer">⏸ {{ __('engagement.tts.pause') }}</button>
                <button type="button" id="btn-tts-stop" class="min-h-12 rounded-xl border border-border-warm bg-paper text-navy text-xs font-semibold cursor-pointer">■ {{ __('engagement.tts.stop') }}</button>
            </div>
            <p id="tts-status" class="text-xs text-navy/75"></p>
        </aside>
    @endif

    {{-- Highlight & Note Drawer --}}
    <aside id="drawer-highlight" data-reader-drawer class="hidden fixed inset-y-0 right-0 z-50 w-full max-w-sm bg-surface border-l border-border-warm shadow-xl p-5 overflow-y-auto space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-serif text-lg font-bold text-brand-deep">{{ __('reader.highlight_panel.title') }}</h2>
            <button type="button" data-close-drawers class="min-h-11 px-3 rounded-lg border border-border-warm text-sm cursor-pointer">✕</button>
        </div>
        <form id="highlight-form" class="space-y-3">
            <div>
                <label for="highlight-selected-text" class="block text-xs font-bold uppercase text-navy/70 mb-1">{{ __('reader.highlight_panel.selected_text') }}</label>
                <textarea id="highlight-selected-text" name="selected_text" rows="3" required class="w-full px-3 py-2 rounded-xl border border-border-warm bg-paper text-sm text-navy"></textarea>
            </div>
            <div>
                <label for="highlight-color-select" class="block text-xs font-bold uppercase text-navy/70 mb-1">{{ __('reader.highlight_panel.color') }}</label>
                <select id="highlight-color-select" name="color" class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                    <option value="yellow">{{ $locale === 'bn' ? 'হলুদ' : 'Yellow' }}</option>
                    <option value="green">{{ $locale === 'bn' ? 'সবুজ' : 'Green' }}</option>
                    <option value="blue">{{ $locale === 'bn' ? 'নীল' : 'Blue' }}</option>
                    <option value="pink">{{ $locale === 'bn' ? 'গোলাপি' : 'Pink' }}</option>
                </select>
            </div>
            <div>
                <label for="highlight-note-text" class="block text-xs font-bold uppercase text-navy/70 mb-1">{{ __('reader.highlight_panel.note') }}</label>
                <textarea id="highlight-note-text" name="note" rows="3" class="w-full px-3 py-2 rounded-xl border border-border-warm bg-paper text-sm text-navy"></textarea>
            </div>
            <button type="submit" class="w-full min-h-12 rounded-full bg-cta hover:bg-cta-hover text-white font-semibold text-sm cursor-pointer">{{ __('reader.highlight_panel.save') }}</button>
        </form>
    </aside>

    {{-- Offline Download (PWA Cache Storage) Drawer --}}
    <aside id="drawer-offline" data-reader-drawer class="hidden fixed inset-y-0 right-0 z-50 w-full max-w-sm bg-surface border-l border-border-warm shadow-xl p-5 overflow-y-auto space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="font-serif text-lg font-bold text-brand-deep">{{ __('reader.offline_panel.title') }}</h2>
            <button type="button" data-close-drawers class="min-h-11 px-3 rounded-lg border border-border-warm text-sm cursor-pointer">✕</button>
        </div>
        <div class="rounded-xl bg-paper-alt border border-border-warm p-4 text-sm space-y-2">
            <p class="text-xs font-bold uppercase text-navy/70">{{ __('reader.offline_panel.size_label') }}</p>
            <p class="text-lg font-bold text-brand-deep" data-offline-size-kb="{{ $tocData['offline_size_kb'] }}">
                {{ \App\Support\BnNumeral::convert($tocData['offline_size_kb']) }} KB
            </p>
        </div>
        @if ($book->is_free || $book->is_public_domain)
            <p class="text-xs font-medium text-brand-deep">{{ __('drm.drm_free_notice') }}</p>
            <a href="{{ route('books.download_free', ['slug' => $book->slug]) }}" class="w-full min-h-12 inline-flex items-center justify-center rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold text-sm">
                {{ __('drm.drm_free_download_btn') }}
            </a>
        @endif

        @if ($tocData['can_download_offline'])
            @if (! $book->is_free && ! $book->is_public_domain)
                <p class="text-xs text-navy/75">{{ __('drm.social_drm_notice') }}</p>
            @endif
            <button type="button" id="btn-download-offline" class="w-full min-h-12 rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold text-sm cursor-pointer">
                {{ __('reader.offline_panel.download_btn') }}
            </button>
            <button type="button" id="btn-remove-offline" class="w-full min-h-12 rounded-xl border border-border-warm bg-paper text-navy font-semibold text-sm cursor-pointer">
                {{ __('reader.offline_panel.remove_btn') }}
            </button>
            <a href="{{ route('offline.library') }}" class="reader-public-chrome w-full min-h-11 inline-flex items-center justify-center rounded-xl border border-brand text-brand-deep bg-paper text-xs font-semibold">
                {{ __('launch.pwa.offline_library_title') }} →
            </a>
            <p id="offline-status" class="text-xs text-brand-deep font-medium"></p>
        @else
            <p class="text-sm text-navy/80">{{ __('reader.offline_panel.entitlement_required') }}</p>
        @endif
    </aside>

    <script id="learnvow-reader-config" type="application/json">{!! json_encode($readerConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
</body>
</html>
