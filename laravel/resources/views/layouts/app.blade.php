@php
    $locale = app()->getLocale();
    $currentPath = '/' . ltrim(request()->path(), '/');
    $pathWithoutLocale = preg_replace('#^/(en|bn)(/|$)#', '/', $currentPath) ?: '/';
    $pathSuffix = $pathWithoutLocale === '/' ? '' : $pathWithoutLocale;

    $isLocalePrefixedRoute = $pathWithoutLocale === '/'
        || preg_match('#^/(books|search|categories|authors|about|contact|help|faq|legal|royalty-policy|publishing-guide|blog|series|clubs|login|forgot-password|my-library|support|support-chat)(/|$)#', $pathWithoutLocale) === 1;
    $enUrl = $isLocalePrefixedRoute ? url('/en' . $pathSuffix) : url($pathWithoutLocale);
    $bnUrl = $isLocalePrefixedRoute ? url('/bn' . $pathSuffix) : url($pathWithoutLocale);
    $canonicalUrl = $canonical ?? ($locale === 'bn' ? $bnUrl : $enUrl);
    $pageTitle = $title ?? __('catalog.home_title');
    $pageDescription = $metaDescription ?? __('learnvow.meta_description');
    $ogType = $ogType ?? 'website';
    $ogImage = $ogImage ?? url('/images/og-default.png');
    $useBnDigits = \App\Support\BnNumeral::shouldUseBengali();
    $copyrightYear = ($locale === 'bn' || $useBnDigits) ? \App\Support\BnNumeral::convert((string) now()->year) : now()->year;
    $localePrefix = '/' . $locale;
    // Locale-aware login that returns a Guest to the page they came from after signing in.
    $guestLoginUrl = url($localePrefix . '/login') . '?redirect=' . urlencode(request()->getRequestUri());
    // Same page, register tab pre-selected — "Register" used to drop visitors on the OTP form.
    $guestRegisterUrl = $guestLoginUrl . '&tab=register';

    $orgJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'Organization',
        'name' => 'LearnVow',
        'alternateName' => 'শেখার অঙ্গীকার',
        'url' => url('/'),
    ];

    $websiteJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => 'LearnVow',
        'url' => url('/'),
        'inLanguage' => ['en', 'bn'],
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => url($localePrefix . '/search') . '?q={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0F5C73">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg">
    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="manifest" href="/manifest.webmanifest">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    {{-- hreflang only where /en and /bn are genuinely distinct URLs — never two languages on one URL. --}}
    @if ($isLocalePrefixedRoute)
        <link rel="alternate" hreflang="en" href="{{ $enUrl }}">
        <link rel="alternate" hreflang="bn" href="{{ $bnUrl }}">
        <link rel="alternate" hreflang="x-default" href="{{ $enUrl }}">
    @endif

    @if (!empty($noIndex))
        <meta name="robots" content="noindex, follow">
    @endif

    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="LearnVow">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:locale" content="{{ $locale === 'bn' ? 'bn_BD' : 'en_US' }}">
    <meta property="og:image" content="{{ $ogImage }}">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <script type="application/ld+json">{!! json_encode($orgJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <script type="application/ld+json">{!! json_encode($websiteJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @stack('jsonld')

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* Quiet Daylight (Direction 2 — DESIGN.md) live token overrides */
        :root {
            --color-paper: #F6F8FA;
            --color-paper-alt: #EDF2F6;
            --color-surface: #FFFFFF;
            --color-surface-muted: #EDF2F6;
            --color-border-warm: #DCE4EC;
            --color-brand: #0F5C73;
            --color-brand-deep: #0B4759;
            --color-brand-soft: #E6F3F7;
            --color-navy: #111827;
            --color-cta: #0F5C73;
            --color-cta-light: #5B6AD0;
            --color-cta-hover: #0B4759;
            --lv-secondary: #5B6AD0;
            --lv-secondary-soft: #EEF0FC;
            --lv-on-secondary-soft: #2A347A;
        }
        html, body, .bg-paper {
            background-color: #F6F8FA !important;
        }
    </style>
    {{-- Livewire is opt-in per page: nothing on the public site renders a Livewire
         component, and injecting its runtime everywhere cost ~610 KB of JS per page.
         A view that needs it does @extends('layouts.app', ['livewire' => true]) and then
         gets Alpine from Livewire instead of resources/js/bootstrap.js. --}}
    @if ($livewire ?? false)
        @livewireStyles
    @endif
</head>
<body class="bg-paper text-navy min-h-screen flex flex-col" x-data="{ mobileMenu: false }">
    {{-- Header --}}
    <header class="sticky top-0 z-40 border-b border-border-warm bg-surface/95 backdrop-blur">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-3 py-3">
                {{-- Brand --}}
                <a href="{{ url($localePrefix) }}" class="flex items-center gap-2.5 shrink-0 min-h-12">
                    <span class="w-9 h-9 rounded-xl bg-brand-soft text-brand flex items-center justify-center" aria-hidden="true">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M5 3.5A1.5 1.5 0 0 1 6.5 2H15l5 5v13.5a1.5 1.5 0 0 1-1.5 1.5h-12A1.5 1.5 0 0 1 5 20.5v-17Z" fill="#E6F3F7" stroke="#0F5C73" stroke-width="1.75" stroke-linejoin="round"/>
                            <path d="M15 2v4a1 1 0 0 0 1 1h4" stroke="#0F5C73" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M9 12.5l2.2 2.2L15.5 10" stroke="#0F5C73" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span class="flex flex-col leading-tight">
                        <span class="font-bold text-lg text-navy tracking-tight">{{ __('learnvow.brand') }}</span>
                        <span class="text-[11px] font-medium text-brand">{{ __('learnvow.tagline_bn') }}</span>
                    </span>
                </a>

                {{-- Desktop Search Bar --}}
                <form method="GET" action="{{ url($localePrefix . '/search') }}" role="search" class="hidden md:flex flex-1 max-w-md mx-2">
                    <label for="header-search" class="sr-only">{{ __('learnvow.nav.search_label') }}</label>
                    <div class="relative w-full flex">
                        <input
                            id="header-search"
                            type="search"
                            name="q"
                            value="{{ request('q') }}"
                            placeholder="{{ __('learnvow.nav.search_placeholder') }}"
                            class="w-full min-h-12 pl-4 pr-24 rounded-xl border border-border-warm bg-surface text-sm text-navy placeholder:text-navy/50 focus:outline-none focus:ring-2 focus:ring-brand"
                        >
                        <button type="submit" class="absolute right-1.5 top-1.5 bottom-1.5 px-4 rounded-lg bg-brand hover:bg-brand-deep text-white text-sm font-medium transition cursor-pointer">
                            {{ __('catalog.search.button') }}
                        </button>
                    </div>
                </form>

                {{-- Desktop Nav & Controls --}}
                <nav aria-label="Primary" class="hidden lg:flex items-center gap-1">
                    <a href="{{ url($localePrefix . '/books') }}" class="min-h-12 px-3 inline-flex items-center rounded-lg text-sm font-medium text-navy hover:bg-surface-muted transition">
                        {{ __('learnvow.nav.browse') }}
                    </a>
                    <a href="{{ url($localePrefix . '/books?filter=free') }}" class="min-h-12 px-3 inline-flex items-center rounded-lg text-sm font-medium text-navy hover:bg-surface-muted transition">
                        {{ __('learnvow.nav.free_books') }}
                    </a>
                    @if (\App\Support\FeatureFlag::enabled('reading_circles'))
                        <a href="{{ url($localePrefix . '/clubs') }}" class="min-h-12 px-3 inline-flex items-center rounded-lg text-sm font-medium text-navy hover:bg-surface-muted transition">
                            {{ __('engagement.clubs.title') }}
                        </a>
                    @endif
                    {{-- Guests get the public publishing guide; /become-author is auth-only. --}}
                    <a href="{{ auth()->check() ? route('author.apply') : url($localePrefix . '/publishing-guide') }}" class="min-h-12 px-3 inline-flex items-center rounded-lg text-sm font-medium text-navy hover:bg-surface-muted transition">
                        {{ __('learnvow.nav.publish') }}
                    </a>
                </nav>

                <div class="flex items-center gap-2 shrink-0">
                    {{-- Bengali Numeral Toggle --}}
                    <form method="POST" action="{{ route('locale.numerals') }}" class="hidden sm:inline-flex">
                        @csrf
                        <input type="hidden" name="bn_digits" value="{{ $useBnDigits ? '0' : '1' }}">
                        <input type="hidden" name="redirect" value="{{ request()->getRequestUri() }}">
                        <button
                            type="submit"
                            title="{{ __('catalog.book.numerals_toggle') }}"
                            aria-label="{{ __('catalog.book.numerals_toggle') }}"
                            class="min-h-12 px-3 rounded-xl border border-border-warm bg-surface hover:bg-surface-muted text-xs font-semibold text-navy transition cursor-pointer"
                        >
                            {{ $locale === 'bn' ? ($useBnDigits ? 'সংখ্যা: 123' : 'সংখ্যা: ১২৩') : ($useBnDigits ? 'Digits: 123' : 'Digits: ১২৩') }}
                        </button>
                    </form>

                    {{-- Language Toggle (EN / বাংলা) --}}
                    <form method="POST" action="{{ route('locale.switch') }}" class="inline-flex">
                        @csrf
                        <input type="hidden" name="locale" value="{{ $locale === 'bn' ? 'en' : 'bn' }}">
                        <input type="hidden" name="redirect" value="{{ request()->getRequestUri() }}">
                        <button
                            type="submit"
                            aria-label="{{ __('learnvow.nav.switch_language') }}"
                            class="min-h-12 px-3.5 rounded-xl border border-border-warm bg-surface hover:bg-surface-muted text-sm font-semibold text-brand-deep transition cursor-pointer"
                        >
                            {{ $locale === 'bn' ? __('learnvow.nav.language_en') : __('learnvow.nav.language_bn') }}
                        </button>
                    </form>

                    {{-- Auth Actions --}}
                    @auth
                        @if (\App\Support\FeatureFlag::enabled('notifications'))
                            @php
                                $unreadNotifs = auth()->user()->unreadNotifications()->count();
                            @endphp
                            <a href="{{ route('notifications.index') }}" aria-label="{{ __('engagement.notifications.title') }}" class="hidden sm:inline-flex min-h-12 px-3 items-center gap-1 rounded-xl border border-border-warm bg-surface hover:bg-surface-muted text-xs font-semibold text-navy transition">
                                <span>🔔</span>
                                @if ($unreadNotifs > 0)
                                    <span class="px-1.5 py-0.5 rounded-full bg-cta text-white text-[10px] font-bold">{{ $useBnDigits ? \App\Support\BnNumeral::convert($unreadNotifs) : $unreadNotifs }}</span>
                                @endif
                            </a>
                        @endif
                        <a href="{{ route('library.index') }}" class="hidden sm:inline-flex min-h-12 px-3 items-center rounded-xl border border-border-warm bg-surface hover:bg-surface-muted text-xs font-semibold text-brand-deep transition">
                            {{ $locale === 'bn' ? 'আমার লাইব্রেরি' : 'My Library' }}
                        </a>
                        <div class="relative hidden sm:block" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false">
                            <button
                                type="button"
                                @click="open = !open"
                                :aria-expanded="open.toString()"
                                class="min-h-12 px-3.5 rounded-xl bg-brand-deep text-paper text-xs font-semibold inline-flex items-center gap-1.5 hover:opacity-95 transition cursor-pointer"
                            >
                                <span class="max-w-[110px] truncate">{{ auth()->user()->name }}</span>
                                <span aria-hidden="true">▾</span>
                            </button>
                            <div
                                x-show="open"
                                x-cloak
                                class="absolute right-0 mt-2 w-60 rounded-2xl border border-border-warm bg-surface shadow-lg py-2 z-50 text-sm"
                            >
                                @if (auth()->user()->isApprovedAuthor())
                                    <a href="{{ route('author.dashboard') }}" class="block px-4 py-2.5 font-semibold text-brand-deep hover:bg-surface-muted">
                                        {{ __('author.studio_title') }}
                                    </a>
                                @endif
                                @if (auth()->user()->hasRole('print-partner'))
                                    <a href="{{ url('/print-partner') }}" class="block px-4 py-2.5 font-semibold text-brand-deep hover:bg-surface-muted">
                                        {{ $locale === 'bn' ? 'প্রিন্ট পার্টনার পোর্টাল' : 'Print Partner Portal' }}
                                    </a>
                                @endif
                                @if (auth()->user()->hasAnyRole(['super-admin', 'admin', 'support']))
                                    <a href="{{ url('/admin') }}" class="block px-4 py-2.5 font-semibold text-navy hover:bg-surface-muted">
                                        {{ $locale === 'bn' ? 'অ্যাডমিন প্যানেল' : 'Admin Panel' }}
                                    </a>
                                @endif
                                <a href="{{ route('wallet.index') }}" class="block px-4 py-2.5 text-navy hover:bg-surface-muted">
                                    {{ __('billing.account_balance_label') }}
                                </a>
                                <a href="{{ route('orders.index') }}" class="block px-4 py-2.5 text-navy hover:bg-surface-muted">
                                    {{ $locale === 'bn' ? 'আমার অর্ডার' : 'My Orders' }}
                                </a>
                                <a href="{{ route('print_orders.index') }}" class="block px-4 py-2.5 text-navy hover:bg-surface-muted">
                                    {{ $locale === 'bn' ? 'প্রিন্ট অর্ডার' : 'Print Orders' }}
                                </a>
                                <a href="{{ route('offline.library') }}" class="block px-4 py-2.5 text-navy hover:bg-surface-muted">
                                    {{ $locale === 'bn' ? 'অফলাইন লাইব্রেরি' : 'Offline Library' }}
                                </a>
                                @if (\App\Support\FeatureFlag::enabled('reading_insights'))
                                    <a href="{{ route('reading-stats.index') }}" class="block px-4 py-2.5 text-navy hover:bg-surface-muted">
                                        {{ __('engagement.insights.title') }}
                                    </a>
                                    <a href="{{ route('vocabulary.index') }}" class="block px-4 py-2.5 text-navy hover:bg-surface-muted">
                                        {{ __('engagement.vocabulary.title') }}
                                    </a>
                                @endif
                                @if (\App\Support\FeatureFlag::enabled('referrals'))
                                    <a href="{{ route('referrals.index') }}" class="block px-4 py-2.5 text-navy hover:bg-surface-muted">
                                        {{ __('engagement.referrals.title') }}
                                    </a>
                                @endif
                                @if (\App\Support\FeatureFlag::enabled('gifts'))
                                    <a href="{{ route('gifts.redeem') }}" class="block px-4 py-2.5 text-navy hover:bg-surface-muted">
                                        {{ __('billing.gift.redeem_title') }}
                                    </a>
                                @endif
                                <a href="{{ route('account.profile') }}" class="block px-4 py-2.5 text-navy hover:bg-surface-muted">
                                    {{ $locale === 'bn' ? 'প্রোফাইল ও প্রাইভেসি' : 'Profile & Privacy' }}
                                </a>
                                <a href="{{ route('account.devices.index') }}" class="block px-4 py-2.5 text-navy hover:bg-surface-muted">
                                    {{ __('drm.devices.manage_link') }}
                                </a>
                                <a href="{{ route('reports.index') }}" class="block px-4 py-2.5 text-navy hover:bg-surface-muted">
                                    {{ __('engagement.report.index_title') }}
                                </a>
                                <a href="{{ route('subscription.show') }}" class="block px-4 py-2.5 font-semibold text-brand-deep hover:bg-surface-muted">
                                    {{ $locale === 'bn' ? 'প্রিমিয়াম সাবস্ক্রিপশন' : 'LearnVow Premium' }}
                                </a>
                                <div class="my-1.5 border-t border-border-warm"></div>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-2.5 font-semibold text-red-700 hover:bg-red-50 cursor-pointer">
                                        {{ $locale === 'bn' ? 'লগ আউট' : 'Log out' }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <a href="{{ $guestLoginUrl }}" class="hidden sm:inline-flex min-h-12 px-4 items-center rounded-xl border border-border-warm bg-surface hover:bg-surface-muted text-sm font-semibold text-navy transition">
                            {{ __('learnvow.nav.login') }}
                        </a>
                        <a href="{{ $guestRegisterUrl }}" class="hidden sm:inline-flex min-h-12 px-4 items-center rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold shadow-sm transition">
                            {{ __('learnvow.nav.register') }}
                        </a>
                    @endauth

                    {{-- Mobile Menu Button --}}
                    <button
                        type="button"
                        @click="mobileMenu = !mobileMenu"
                        :aria-expanded="mobileMenu.toString()"
                        class="lg:hidden min-h-12 px-3 rounded-xl border border-border-warm bg-surface text-sm font-semibold text-navy inline-flex items-center gap-1.5 cursor-pointer"
                    >
                        <span x-text="mobileMenu ? '{{ __('learnvow.nav.close_menu') }}' : '{{ __('learnvow.nav.menu') }}'">{{ __('learnvow.nav.menu') }}</span>
                    </button>
                </div>
            </div>

            {{-- Mobile Search Bar --}}
            <form method="GET" action="{{ url($localePrefix . '/search') }}" role="search" class="md:hidden pb-3">
                <label for="mobile-search" class="sr-only">{{ __('learnvow.nav.search_label') }}</label>
                <div class="flex gap-2">
                    <input
                        id="mobile-search"
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="{{ __('learnvow.nav.search_placeholder') }}"
                        class="flex-1 min-h-12 px-3.5 rounded-xl border border-border-warm bg-surface text-sm text-navy"
                    >
                    <button type="submit" class="min-h-12 px-4 rounded-xl bg-brand text-white text-sm font-semibold">
                        {{ __('catalog.search.button') }}
                    </button>
                </div>
            </form>

            {{-- Mobile Nav Drawer --}}
            <div x-show="mobileMenu" x-cloak class="lg:hidden pb-4 pt-2 border-t border-border-warm space-y-2">
                <a href="{{ url($localePrefix) }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('learnvow.nav.home') }}</a>
                <a href="{{ url($localePrefix . '/books') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('learnvow.nav.browse') }}</a>
                <a href="{{ url($localePrefix . '/books?filter=free') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('learnvow.nav.free_books') }}</a>
                @if (\App\Support\FeatureFlag::enabled('reading_circles'))
                    <a href="{{ url($localePrefix . '/clubs') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('engagement.clubs.title') }}</a>
                @endif
                <a href="{{ auth()->check() ? route('author.apply') : url($localePrefix . '/publishing-guide') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('learnvow.nav.publish') }}</a>
                <form method="POST" action="{{ route('locale.numerals') }}" class="sm:hidden">
                    @csrf
                    <input type="hidden" name="bn_digits" value="{{ $useBnDigits ? '0' : '1' }}">
                    <input type="hidden" name="redirect" value="{{ request()->getRequestUri() }}">
                    <button type="submit" class="w-full text-left min-h-12 px-3 py-3 rounded-xl border border-border-warm bg-surface font-medium text-navy cursor-pointer">
                        {{ $useBnDigits ? ($locale === 'bn' ? 'সংখ্যা: 123' : 'Digits: 123') : ($locale === 'bn' ? 'সংখ্যা: ১২৩' : 'Digits: ১২৩') }}
                    </button>
                </form>
                @auth
                    @if (auth()->user()->isApprovedAuthor())
                        <a href="{{ route('author.dashboard') }}" class="block min-h-12 px-3 py-3 rounded-xl bg-brand-soft font-semibold text-brand-deep">{{ __('author.studio_title') }}</a>
                    @endif
                    @if (auth()->user()->hasRole('print-partner'))
                        <a href="{{ url('/print-partner') }}" class="block min-h-12 px-3 py-3 rounded-xl bg-brand-soft font-semibold text-brand-deep">{{ $locale === 'bn' ? 'প্রিন্ট পার্টনার পোর্টাল' : 'Print Partner Portal' }}</a>
                    @endif
                    <a href="{{ route('library.index') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-semibold text-brand-deep">{{ $locale === 'bn' ? 'আমার লাইব্রেরি' : 'My Library' }}</a>
                    <a href="{{ route('orders.index') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ $locale === 'bn' ? 'আমার অর্ডার' : 'My Orders' }}</a>
                    <a href="{{ route('account.profile') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ $locale === 'bn' ? 'প্রোফাইল ও সেটিংস' : 'Profile & Settings' }}</a>
                    <a href="{{ route('support.index') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ $locale === 'bn' ? 'সাপোর্ট টিকেট' : 'Support Tickets' }}</a>
                    <a href="{{ route('reports.index') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('engagement.report.index_title') }}</a>
                    @if (\App\Support\FeatureFlag::enabled('wishlist_collections'))
                        <a href="{{ route('wishlist.index') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('engagement.wishlist.title') }}</a>
                        <a href="{{ route('collections.index') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('engagement.collections.title') }}</a>
                    @endif
                    @if (\App\Support\FeatureFlag::enabled('reading_insights'))
                        <a href="{{ route('reading-stats.index') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('engagement.insights.title') }}</a>
                        <a href="{{ route('vocabulary.index') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('engagement.vocabulary.title') }}</a>
                    @endif
                    @if (\App\Support\FeatureFlag::enabled('referrals'))
                        <a href="{{ route('referrals.index') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('engagement.referrals.title') }}</a>
                    @endif
                    @if (\App\Support\FeatureFlag::enabled('notifications'))
                        <a href="{{ route('notifications.index') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('engagement.notifications.title') }}</a>
                    @endif
                    @if (\App\Support\FeatureFlag::enabled('gifts'))
                        <a href="{{ route('gifts.redeem') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('billing.gift.redeem_title') }}</a>
                    @endif
                    <a href="{{ route('wallet.index') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('billing.account_balance_label') }}</a>
                    <a href="{{ route('print_orders.index') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('launch.print.my_orders_title') }}</a>
                    <a href="{{ route('offline.library') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('launch.pwa.offline_library_title') }}</a>
                    <a href="{{ route('account.devices.index') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ __('drm.devices.manage_link') }}</a>
                    <a href="{{ route('subscription.show') }}" class="block min-h-12 px-3 py-3 rounded-xl hover:bg-surface-muted font-medium">{{ $locale === 'bn' ? 'লার্নভাউ প্রিমিয়াম' : 'LearnVow Premium' }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left min-h-12 px-3 py-3 rounded-xl border border-border-warm bg-surface font-semibold">{{ $locale === 'bn' ? 'লগ আউট' : 'Log out' }} ({{ auth()->user()->name }})</button>
                    </form>
                @else
                    <a href="{{ $guestLoginUrl }}" class="block text-center min-h-12 px-4 py-3 rounded-xl border border-border-warm bg-surface font-semibold text-navy">{{ __('learnvow.nav.login') }}</a>
                    <a href="{{ $guestRegisterUrl }}" class="block text-center min-h-12 px-4 py-3 rounded-xl bg-cta text-white font-semibold">{{ __('learnvow.nav.register') }}</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Unverified-email banner: both a link to the verification page AND a one-tap resend,
         so a buyer blocked at checkout can get a fresh code without hunting for the page. --}}
    @if (auth()->check() && ! empty(auth()->user()->email) && auth()->user()->email_verified_at === null && ! request()->routeIs('verification.*'))
        <div class="bg-amber-50 border-b border-amber-200 text-amber-950 text-xs sm:text-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
                <span class="py-1">{{ __('auth.email_banner.message') }}</span>
                <span class="flex flex-wrap items-center gap-x-4">
                    <a href="{{ route('verification.notice') }}" class="inline-flex items-center min-h-11 font-bold text-brand-deep underline hover:text-brand">
                        {{ __('auth.email_banner.verify_action') }} &rarr;
                    </a>
                    <form method="POST" action="{{ route('verification.send') }}" class="inline-flex">
                        @csrf
                        <button type="submit" class="inline-flex items-center min-h-11 font-bold text-brand-deep underline hover:text-brand cursor-pointer">
                            {{ __('auth.email_banner.resend_action') }}
                        </button>
                    </form>
                </span>
            </div>
        </div>
    @endif

    @if (session('status'))
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-4">
            <div role="status" class="rounded-xl bg-brand-soft border border-brand/25 px-4 py-3 text-sm font-medium text-brand-deep">
                {{ session('status') }}
            </div>
        </div>
    @endif

    {{-- Main Content --}}
    <main class="flex-1">
        @yield('content')
    </main>

    {{-- Footer --}}
    <footer class="mt-16 border-t border-border-warm bg-paper-alt text-navy">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="space-y-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-8 h-8 rounded-lg bg-brand-soft border border-brand/20 flex items-center justify-center shrink-0" aria-hidden="true">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none">
                                <path d="M5 3.5A1.5 1.5 0 0 1 6.5 2H15l5 5v13.5a1.5 1.5 0 0 1-1.5 1.5h-12A1.5 1.5 0 0 1 5 20.5v-17Z" fill="#E6F3F7" stroke="#0F5C73" stroke-width="1.75" stroke-linejoin="round"/>
                                <path d="M15 2v4a1 1 0 0 0 1 1h4" stroke="#0F5C73" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M9 12.5l2.2 2.2L15.5 10" stroke="#0F5C73" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                        <div>
                            <p class="font-bold text-brand-deep">{{ __('learnvow.brand') }}</p>
                            <p class="text-xs text-brand">{{ __('learnvow.tagline_bn') }}</p>
                        </div>
                    </div>
                    <p class="text-sm text-navy/80 leading-relaxed">{{ __('learnvow.footer.about') }}</p>
                    <div class="inline-flex items-center gap-2 rounded-lg bg-surface border border-border-warm px-3 py-2 text-xs font-medium text-navy">
                        <span>{{ __('learnvow.footer.manual_payment_note') }}</span>
                    </div>
                </div>

                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-brand-deep mb-3">{{ __('learnvow.footer.explore') }}</h2>
                    <ul class="lv-taplist space-y-1 text-sm">
                        <li><a href="{{ url($localePrefix . '/books') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ __('learnvow.nav.browse') }}</a></li>
                        <li><a href="{{ url($localePrefix . '/books?filter=free') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ __('learnvow.footer.links.free_books') }}</a></li>
                        <li><a href="{{ url($localePrefix . '/books?filter=subscription') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ \App\Support\BnNumeral::convert(__('learnvow.footer.links.premium')) }}</a></li>
                        <li><a href="{{ url($localePrefix . '/blog') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ $locale === 'bn' ? 'ব্লগ ও গাইড' : 'Blog & Guides' }}</a></li>
                        <li><a href="{{ url('/sitemap.xml') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ $locale === 'bn' ? 'এক্সএমএল সাইটম্যাপ' : 'XML Sitemap' }}</a></li>
                    </ul>
                </div>

                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-brand-deep mb-3">{{ __('learnvow.footer.for_authors') }}</h2>
                    <ul class="lv-taplist space-y-1 text-sm">
                        {{-- Author Studio is for approved authors only; everyone else gets the publishing guide. --}}
                        @if (auth()->check() && auth()->user()->isApprovedAuthor())
                            <li><a href="{{ route('author.dashboard') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ __('learnvow.footer.links.author_studio') }}</a></li>
                        @else
                            <li><a href="{{ auth()->check() ? route('author.apply') : url($localePrefix . '/publishing-guide') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ __('learnvow.nav.publish') }}</a></li>
                        @endif
                        <li><a href="{{ url($localePrefix . '/royalty-policy') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ \App\Support\BnNumeral::convert(__('learnvow.footer.links.royalty_policy')) }}</a></li>
                        <li><a href="{{ url($localePrefix . '/publishing-guide') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ __('learnvow.footer.links.publish_guide') }}</a></li>
                    </ul>
                </div>

                <div>
                    <h2 class="text-sm font-bold uppercase tracking-wider text-brand-deep mb-3">{{ __('learnvow.footer.support') }}</h2>
                    <ul class="lv-taplist space-y-1 text-sm">
                        <li><a href="{{ url($localePrefix . '/about') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ $locale === 'bn' ? 'আমাদের সম্পর্কে' : 'About LearnVow' }}</a></li>
                        <li><a href="{{ url($localePrefix . '/contact') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ $locale === 'bn' ? 'যোগাযোগ' : 'Contact Us' }}</a></li>
                        <li><a href="{{ url($localePrefix . '/help') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ __('launch.legal.help_faq_title') }}</a></li>
                        {{-- Support tickets need an account; Guests are sent to the public Help/FAQ. --}}
                        @auth
                            <li><a href="{{ route('support.index') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ $locale === 'bn' ? 'সাপোর্ট চ্যাট / টিকেট' : 'Support Chat & Tickets' }}</a></li>
                        @endauth
                        <li><a href="{{ url($localePrefix . '/legal/refund') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ __('launch.legal.refund_title') }}</a></li>
                        <li><a href="{{ url($localePrefix . '/legal/copyright') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ __('launch.legal.copyright_title') }}</a></li>
                        <li><a href="{{ url($localePrefix . '/legal/privacy') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ __('launch.legal.privacy_title') }}</a></li>
                        <li><a href="{{ url($localePrefix . '/legal/terms') }}" class="hover:text-brand underline-offset-4 hover:underline">{{ __('launch.legal.terms_title') }}</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-10 pt-6 border-t border-border-warm flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-navy/70">
                <p>{{ __('learnvow.footer.copyright', ['year' => $copyrightYear]) }}</p>
                <div class="lv-taplist flex items-center gap-3">
                    @if ($isLocalePrefixedRoute)
                        <a href="{{ $enUrl }}" class="font-semibold {{ $locale === 'en' ? 'text-brand-deep underline' : 'hover:text-brand' }}">English</a>
                        <span aria-hidden="true">·</span>
                        <a href="{{ $bnUrl }}" class="font-semibold {{ $locale === 'bn' ? 'text-brand-deep underline' : 'hover:text-brand' }}">বাংলা</a>
                    @else
                        <form method="POST" action="{{ route('locale.switch') }}" class="inline">
                            @csrf
                            <input type="hidden" name="locale" value="en">
                            <input type="hidden" name="redirect" value="{{ request()->getRequestUri() }}">
                            <button type="submit" class="font-semibold cursor-pointer {{ $locale === 'en' ? 'text-brand-deep underline' : 'hover:text-brand' }}">English</button>
                        </form>
                        <span aria-hidden="true">·</span>
                        <form method="POST" action="{{ route('locale.switch') }}" class="inline">
                            @csrf
                            <input type="hidden" name="locale" value="bn">
                            <input type="hidden" name="redirect" value="{{ request()->getRequestUri() }}">
                            <button type="submit" class="font-semibold cursor-pointer {{ $locale === 'bn' ? 'text-brand-deep underline' : 'hover:text-brand' }}">বাংলা</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </footer>

    @if ($livewire ?? false)
        @livewireScripts
    @endif
</body>
</html>
