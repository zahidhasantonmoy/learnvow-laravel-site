@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $isPaid = ! $book->is_free;
    $isFixedLayout = $book->files()->where('type', 'pdf')->exists();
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
        'canSaveVocabulary' => auth()->check() && \App\Support\FeatureFlag::enabled('reading_insights'),
        'ttsEnabled' => \App\Support\FeatureFlag::enabled('tts_audiobook'),
        'canDownloadOffline' => $tocData['can_download_offline'],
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
    <meta name="theme-color" content="#1B5E3B">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>{{ $book->title }} — {{ __('reader.title_suffix') }} | {{ __('learnvow.brand') }}</title>
    @vite(['resources/css/app.css', 'resources/js/reader.js'])
</head>
<body class="bg-paper text-navy {{ $isFixedLayout ? 'h-dvh overflow-hidden' : 'min-h-screen overflow-x-hidden' }}">
    <div id="reader-shell" class="{{ $isFixedLayout ? 'h-dvh overflow-hidden' : 'min-h-screen' }} flex flex-col transition-colors duration-200" data-paid-book="{{ $isPaid ? 'true' : 'false' }}">
        {{-- Top Toolbar --}}
        <header id="reader-header" class="sticky top-0 z-30 border-b border-border-warm bg-paper/95 backdrop-blur px-2.5 sm:px-6 py-2 transition-colors duration-200">
            <div class="max-w-5xl mx-auto flex flex-wrap items-center justify-between gap-1.5 sm:gap-2">
                <div class="flex items-center gap-2 min-w-0 max-w-full sm:max-w-[55%]">
                    <a href="{{ url($localePrefix . '/books/' . $book->slug) }}" class="min-h-9 sm:min-h-11 px-2.5 sm:px-3 inline-flex items-center rounded-xl border border-border-warm bg-surface text-xs sm:text-sm font-semibold text-navy hover:bg-surface-muted shrink-0">
                        ← <span class="hidden sm:inline ml-1">{{ __('reader.back_to_book') }}</span>
                    </a>
                    <div class="min-w-0">
                        <h1 class="font-serif font-bold text-xs sm:text-base text-brand-deep truncate">{{ $book->title }}</h1>
                        <div class="flex items-center gap-1.5 text-[10px] sm:text-[11px] text-navy/70">
                            <span id="reader-chapter-title" class="truncate"></span>
                            @if ($sampleMode)
                                <span class="px-1.5 py-0.5 rounded-full bg-amber-100 text-amber-900 font-semibold shrink-0">{{ __('reader.sample_mode_badge') }}</span>
                            @endif
                            @if ($tocData['is_fixed_layout'])
                                <span class="hidden sm:inline px-2 py-0.5 rounded-full bg-surface-muted text-navy font-semibold shrink-0">{{ __('reader.fixed_layout_badge') }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-1 sm:gap-1.5">
                    @if (! $isFixedLayout || count($tocData['chapters']) > 1)
                        <button type="button" data-toggle-drawer="drawer-toc" class="min-h-9 sm:min-h-11 px-2.5 sm:px-3 rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer">{{ __('reader.toc') }}</button>
                    @endif
                    @unless ($isFixedLayout)
                        <button type="button" data-toggle-drawer="drawer-search" class="min-h-9 sm:min-h-11 px-2.5 sm:px-3 rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer">{{ __('reader.search') }}</button>
                        <button type="button" data-toggle-drawer="drawer-dictionary" class="min-h-9 sm:min-h-11 px-2.5 sm:px-3 rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer">{{ __('reader.dictionary') }}</button>
                    @endunless
                    @if (\App\Support\FeatureFlag::enabled('tts_audiobook') && ! $isFixedLayout)
                        <button type="button" data-toggle-drawer="drawer-tts" class="min-h-9 sm:min-h-11 px-2.5 sm:px-3 rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer">🔊 {{ __('engagement.tts.play') }}</button>
                    @endif
                    @if (\App\Support\FeatureFlag::enabled('tts_audiobook') && ($book->has_audiobook || in_array($book->book_type, ['audiobook', 'both'], true)))
                        <a href="{{ route('audiobook.show', ['slug' => $book->slug]) }}" class="min-h-9 sm:min-h-11 px-2.5 sm:px-3 inline-flex items-center rounded-xl border border-brand bg-brand-soft/60 text-xs font-semibold text-brand-deep">🎧 <span class="hidden sm:inline ml-1">{{ __('engagement.audiobook.title') }}</span></a>
                    @endif
                    <button type="button" id="btn-save-bookmark" class="min-h-9 sm:min-h-11 px-2.5 sm:px-3 rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer">★ <span class="hidden sm:inline">{{ __('reader.bookmark') }}</span></button>
                    @unless ($isFixedLayout)
                        <button type="button" data-toggle-drawer="drawer-highlight" class="min-h-9 sm:min-h-11 px-2.5 sm:px-3 rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer">{{ __('reader.highlight') }}</button>
                    @endunless
                    @auth
                        <a href="{{ route('reader.notebook', ['slug' => $book->slug]) }}" class="min-h-9 sm:min-h-11 px-2.5 sm:px-3 inline-flex items-center rounded-xl border border-border-warm bg-surface text-xs font-semibold text-brand-deep">{{ __('reader.notebook') }}</a>
                    @endauth
                    @unless ($isFixedLayout)
                        <button type="button" data-toggle-drawer="drawer-offline" class="min-h-9 sm:min-h-11 px-2.5 sm:px-3 rounded-xl border border-border-warm bg-surface text-xs font-semibold text-navy cursor-pointer">{{ __('reader.offline') }}</button>
                    @endunless
                    <button type="button" data-toggle-drawer="drawer-settings" class="min-h-9 sm:min-h-11 px-3 sm:px-3.5 rounded-xl bg-brand text-white text-xs font-bold cursor-pointer">Aa <span class="hidden sm:inline">{{ __('reader.settings') }}</span></button>
                </div>
            </div>
        </header>

        {{-- Main Reading Stage --}}
        <main id="reader-stage" class="flex-1 {{ $isFixedLayout ? 'min-h-0 flex flex-col max-w-6xl px-1.5 sm:px-4 py-1.5 sm:py-2' : 'max-w-4xl px-3 sm:px-6 py-6' }} w-full mx-auto relative {{ $isPaid ? 'select-none' : '' }}">
            @if ($isPaid)
                <p class="text-[11px] text-navy/60 mb-1.5 shrink-0">{{ __('reader.copy_disabled_notice') }}</p>
            @endif

            {{-- Floating Focus Exit Pill --}}
            <button type="button" id="btn-pdf-exit-focus" class="hidden fixed top-3 right-3 z-50 min-h-9 px-3 rounded-full bg-navy/85 text-white text-xs font-semibold shadow-lg backdrop-blur cursor-pointer hover:bg-navy">
                ✕ {{ $locale === 'bn' ? 'সাধারণ ভিউ' : 'Exit Focus' }}
            </button>

            {{-- Fixed-Layout PDF.js Toolbar & Canvas Container --}}
            <div id="pdf-viewer" class="{{ $isFixedLayout ? 'flex-1 min-h-0 flex flex-col' : 'hidden' }} w-full rounded-xl sm:rounded-2xl border border-border-warm/60 overflow-hidden">
                <div id="pdf-toolbar" class="shrink-0 flex flex-wrap items-center justify-between gap-1.5 px-2 sm:px-3 py-1.5 border-b border-border-warm/60 bg-paper-soft/80 text-xs transition-colors duration-200">
                    <div class="flex items-center gap-1">
                        <button type="button" id="btn-pdf-zoom-out" class="min-h-[34px] min-w-[32px] px-2 rounded-lg border border-border-warm bg-white/90 text-navy hover:bg-white font-semibold cursor-pointer" aria-label="Zoom out">−</button>
                        <button type="button" id="btn-pdf-fit-page" class="min-h-[34px] px-2 rounded-lg border border-brand bg-brand/10 text-brand-deep hover:bg-white font-semibold cursor-pointer" title="Fit whole page in screen">Fit Page</button>
                        <button type="button" id="btn-pdf-zoom-fit" class="min-h-[34px] px-2 rounded-lg border border-border-warm bg-white/90 text-navy hover:bg-white font-medium cursor-pointer" title="Fit width">Fit Width</button>
                        <button type="button" id="btn-pdf-zoom-in" class="min-h-[34px] min-w-[32px] px-2 rounded-lg border border-border-warm bg-white/90 text-navy hover:bg-white font-semibold cursor-pointer" aria-label="Zoom in">+</button>
                        <span id="pdf-zoom-label" class="hidden sm:inline-block px-1.5 text-[11px] font-semibold opacity-80">Page</span>
                    </div>
                    <div class="flex items-center gap-1">
                        <button type="button" id="btn-pdf-mode-single" class="min-h-[34px] px-2 rounded-lg border border-brand bg-brand text-white font-semibold cursor-pointer" title="Single page">1P</button>
                        <button type="button" id="btn-pdf-mode-spread" class="hidden md:inline-flex items-center min-h-[34px] px-2 rounded-lg border border-border-warm bg-white/90 text-navy hover:bg-white font-medium cursor-pointer" title="Two-page book spread">2P</button>
                        <button type="button" id="btn-pdf-mode-scroll" class="min-h-[34px] px-2 rounded-lg border border-border-warm bg-white/90 text-navy hover:bg-white font-medium cursor-pointer" title="Continuous vertical scroll">Scroll</button>
                    </div>
                    <div class="flex items-center gap-1">
                        <label for="pdf-page-input" class="sr-only">Page</label>
                        <input type="number" id="pdf-page-input" min="1" value="{{ $initialPdfPage }}" class="w-12 sm:w-14 min-h-[34px] px-1 rounded-lg border border-border-warm bg-white text-center text-xs font-medium text-navy" />
                        <span id="pdf-page-total" class="text-[11px] opacity-75">/ {{ $estimatedTotalPages ?? ($book->page_count ?: 1) }}</span>
                        <button type="button" id="btn-pdf-page-go" class="min-h-[34px] px-2.5 rounded-lg bg-brand text-white font-medium hover:opacity-90 cursor-pointer">Go</button>
                        <button type="button" id="btn-pdf-focus" class="min-h-[34px] min-w-[34px] px-2 rounded-lg border border-border-warm bg-white/90 text-navy hover:bg-white font-semibold cursor-pointer" title="Focus / Fullscreen (F)" aria-label="Toggle fullscreen focus">⛶</button>
                    </div>
                </div>
                <div id="pdf-canvas-wrap" class="flex-1 min-h-0 relative w-full overflow-auto p-1.5 sm:p-3 flex justify-center items-start">
                    <div id="pdf-loading-bar" class="absolute inset-x-4 top-6 z-10 mx-auto max-w-sm rounded-xl border border-border-warm bg-paper/95 p-4 text-center shadow-md space-y-2">
                        <p id="pdf-loading-text" class="text-xs font-semibold text-navy">{{ $locale === 'bn' ? 'বই লোড হচ্ছে…' : 'Loading PDF…' }}</p>
                        <div class="w-full h-2 rounded-full bg-surface-muted overflow-hidden">
                            <div id="pdf-loading-fill" class="h-full bg-brand transition-all duration-200" style="width: 8%"></div>
                        </div>
                    </div>
                    <div id="pdf-single-stage" class="flex items-start justify-center gap-3">
                        <canvas id="pdf-canvas" class="shadow-md rounded bg-white transition-[filter] duration-200"></canvas>
                        <canvas id="pdf-canvas-right" class="hidden shadow-md rounded bg-white transition-[filter] duration-200"></canvas>
                    </div>
                    <div id="pdf-scroll-stage" class="hidden flex-col items-center gap-3 w-full"></div>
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
            <div id="reader-locked-panel" class="hidden mt-6 rounded-2xl bg-surface border border-border-warm p-6 sm:p-8 text-center space-y-4 shadow-sm">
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
                    <button type="button" id="btn-prev-chapter" class="min-h-10 sm:min-h-11 px-3 sm:px-4 rounded-xl border border-border-warm bg-surface font-semibold text-navy cursor-pointer whitespace-nowrap">← <span class="hidden sm:inline">{{ __('reader.prev_chapter') }}</span></button>
                    <div class="text-center space-y-0.5 min-w-0">
                        <p id="reader-progress-text" class="font-semibold text-navy truncate"></p>
                        <p class="text-[10px] sm:text-[11px] opacity-75 truncate">
                            <span id="reader-time-left"></span>
                            <span aria-hidden="true"> · </span>
                            <span id="reader-sync-badge">{{ auth()->check() ? __('reader.synced') : __('reader.guest_sync_note') }}</span>
                        </p>
                    </div>
                    <button type="button" id="btn-next-chapter" class="min-h-10 sm:min-h-11 px-3 sm:px-4 rounded-xl border border-border-warm bg-surface font-semibold text-navy cursor-pointer whitespace-nowrap"><span class="hidden sm:inline">{{ __('reader.next_chapter') }} </span>→</button>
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
                        <span class="text-xs shrink-0 {{ $ch['unlocked'] ? 'text-brand' : 'text-amber-700 font-semibold' }}">
                            {{ $ch['unlocked'] ? \App\Support\BnNumeral::convert($ch['estimated_minutes']) . 'm' : '🔒' }}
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
                        <option value="1.5">1.5</option>
                        <option value="1.8">1.8</option>
                        <option value="2.0">2.0</option>
                        <option value="2.2">2.2</option>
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
    </aside>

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
                <label class="block text-xs font-bold uppercase text-navy/70 mb-1">{{ __('reader.highlight_panel.selected_text') }}</label>
                <textarea name="selected_text" rows="3" required class="w-full px-3 py-2 rounded-xl border border-border-warm bg-paper text-sm text-navy"></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-navy/70 mb-1">{{ __('reader.highlight_panel.color') }}</label>
                <select name="color" aria-label="Highlight color" class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                    <option value="yellow">Yellow</option>
                    <option value="green">Green</option>
                    <option value="blue">Blue</option>
                    <option value="pink">Pink</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold uppercase text-navy/70 mb-1">{{ __('reader.highlight_panel.note') }}</label>
                <textarea name="note" rows="3" class="w-full px-3 py-2 rounded-xl border border-border-warm bg-paper text-sm text-navy"></textarea>
            </div>
            <button type="submit" class="w-full min-h-12 rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold text-sm cursor-pointer">{{ __('reader.highlight_panel.save') }}</button>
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
            <a href="{{ route('offline.library') }}" class="w-full min-h-11 inline-flex items-center justify-center rounded-xl border border-brand text-brand-deep bg-paper text-xs font-semibold">
                {{ __('launch.pwa.offline_library_title') }} →
            </a>
            <p id="offline-status" class="text-xs text-brand-deep font-medium"></p>
        @else
            <p class="text-sm text-navy/80">{{ __('reader.offline_panel.entitlement_required') }}</p>
        @endif
    </aside>

    <script id="learnvow-reader-config" type="application/json">{!! json_encode($readerConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
</body>
</html>
