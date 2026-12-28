@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $covers = $book->coverUrls();
    $primaryTitle = $locale === 'bn' ? $book->title : ($book->title_en ?: $book->title);
    $secondaryTitle = $locale === 'bn' ? $book->title_en : ($book->title !== $primaryTitle ? $book->title : null);
    $authorName = $locale === 'bn'
        ? ($book->author?->pen_name ?? '')
        : ($book->author?->pen_name_en ?: ($book->author?->pen_name ?? ''));
    $description = $locale === 'bn'
        ? ($book->description ?: $book->description_en)
        : ($book->description_en ?: $book->description);
    $effectivePoisha = $book->effectivePricePoisha();
    $priceLabel = \App\Support\BnNumeral::formatPrice($effectivePoisha);
    // Locale-aware login that returns the Guest to this exact book page after signing in.
    $guestLoginUrl = url($localePrefix . '/login') . '?redirect=' . urlencode(request()->getRequestUri());
    $activePromo = $book->activePromotion();
    $pageTitle = $primaryTitle . ($authorName ? ' — ' . $authorName : '') . ' | ' . __('learnvow.brand');
    $metaDesc = \Illuminate\Support\Str::limit(strip_tags((string) ($description ?: $primaryTitle)), 155);
    $canonical = url($localePrefix . '/books/' . $book->slug);

    // Real published reviews ONLY for AggregateRating (never fake ratings).
    $publishedReviews = $book->reviews;
    $realReviewCount = $publishedReviews->count();
    $realRatingAvg = $realReviewCount > 0 ? round((float) $publishedReviews->avg('rating'), 2) : null;

    $bookJsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Book',
        'name' => $book->title,
        'alternateName' => $book->title_en ?: null,
        'url' => $canonical,
        'description' => $description,
        'isbn' => $book->isbn ?: null, // Real ISBN only — never fake
        'bookFormat' => 'https://schema.org/EBook',
        'inLanguage' => $book->language ?: 'bn',
        'numberOfPages' => $book->page_count ?: null,
        'datePublished' => $book->published_year ? (string) $book->published_year : ($book->published_at?->format('Y-m-d')),
        'image' => $covers['detail'] ?: null,
        'author' => $book->author ? [
            '@type' => 'Person',
            'name' => $book->author->pen_name,
            'url' => url($localePrefix . '/authors/' . $book->author->slug),
        ] : null,
        'offers' => [
            '@type' => 'Offer',
            'price' => number_format($effectivePoisha / 100, 2, '.', ''),
            'priceCurrency' => 'BDT',
            'availability' => 'https://schema.org/InStock',
            'url' => $canonical,
        ],
        'aggregateRating' => $realReviewCount > 0 ? [
            '@type' => 'AggregateRating',
            'ratingValue' => $realRatingAvg,
            'reviewCount' => $realReviewCount,
            'bestRating' => 5,
            'worstRating' => 1,
        ] : null,
    ], fn ($v) => $v !== null);

    $breadcrumbElements = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => __('catalog.breadcrumbs.home'), 'item' => url($localePrefix)],
        ['@type' => 'ListItem', 'position' => 2, 'name' => __('catalog.breadcrumbs.books'), 'item' => url($localePrefix . '/books')],
    ];
    if ($book->category) {
        $breadcrumbElements[] = [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => $locale === 'bn' ? $book->category->name : $book->category->name_en,
            'item' => url($localePrefix . '/categories/' . $book->category->slug),
        ];
    }
    $breadcrumbElements[] = [
        '@type' => 'ListItem',
        'position' => count($breadcrumbElements) + 1,
        'name' => $primaryTitle,
        'item' => $canonical,
    ];
    $breadcrumbJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $breadcrumbElements,
    ];
@endphp

@extends('layouts.app', [
    'title' => $pageTitle,
    'metaDescription' => $metaDesc,
    'canonical' => $canonical,
    'ogType' => 'book',
    'ogImage' => $covers['detail'] ?: url('/images/og-default.png'),
])

@push('jsonld')
    <script type="application/ld+json">{!! json_encode($bookJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10">
        {{-- Breadcrumbs --}}
        <nav aria-label="Breadcrumb" class="text-xs sm:text-sm text-navy/70">
            <ol class="lv-taplist flex flex-wrap items-center gap-1.5">
                <li><a href="{{ url($localePrefix) }}" class="hover:text-brand">{{ __('catalog.breadcrumbs.home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ url($localePrefix . '/books') }}" class="hover:text-brand">{{ __('catalog.breadcrumbs.books') }}</a></li>
                @if ($book->category)
                    <li aria-hidden="true">/</li>
                    <li>
                        <a href="{{ url($localePrefix . '/categories/' . $book->category->slug) }}" class="hover:text-brand">
                            {{ $locale === 'bn' ? $book->category->name : $book->category->name_en }}
                        </a>
                    </li>
                @endif
                <li aria-hidden="true">/</li>
                <li class="font-semibold text-brand-deep" aria-current="page">{{ $primaryTitle }}</li>
            </ol>
        </nav>

        {{-- Main Book Detail Card --}}
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            {{-- Cover Column --}}
            <div class="lg:col-span-4 max-w-xs mx-auto lg:max-w-none w-full">
                <div class="aspect-[2/3] rounded-2xl overflow-hidden border border-border-warm shadow-md bg-paper-alt">
                    @if ($covers['detail'])
                        <img
                            src="{{ $covers['detail'] }}"
                            srcset="{{ $covers['thumb'] }} 180w, {{ $covers['card'] }} 360w, {{ $covers['detail'] }} 720w"
                            sizes="(max-width: 1024px) 320px, 360px"
                            alt="{{ $book->title }} — {{ $authorName }}"
                            width="360"
                            height="540"
                            fetchpriority="high"
                            class="w-full h-full object-cover"
                        >
                    @else
                        <div class="w-full h-full bg-gradient-to-br from-brand-deep to-brand text-paper p-6 flex flex-col justify-between">
                            <span class="text-xs {{ $locale === 'bn' ? '' : 'uppercase tracking-widest' }} opacity-80">{{ $locale === 'bn' ? ($book->category?->name ?? 'লার্নভাউ') : ($book->category?->name_en ?? 'LearnVow') }}</span>
                            <div class="my-auto space-y-2">
                                <p class="font-serif text-2xl sm:text-3xl font-bold leading-snug">{{ $primaryTitle }}</p>
                                @if ($secondaryTitle)
                                    <p class="text-sm opacity-85">{{ $secondaryTitle }}</p>
                                @endif
                            </div>
                            <p class="text-sm border-t border-white/25 pt-3 opacity-90">{{ $authorName }}</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Metadata & Entitlement CTAs --}}
            <div class="lg:col-span-8 space-y-6">
                <div class="space-y-2">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($book->is_public_domain)
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-brand-soft text-brand-deep">{{ __('catalog.book.public_domain') }}</span>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-brand-soft border border-brand/25 text-brand-deep">{{ __('drm.drm_free_badge') }}</span>
                        @elseif ($book->is_free)
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-brand-soft text-brand-deep">{{ __('catalog.book.free') }}</span>
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-brand-soft border border-brand/25 text-brand-deep">{{ __('drm.drm_free_badge') }}</span>
                        @elseif ($book->is_subscription_included)
                            <span class="px-3 py-1 rounded-full text-xs font-semibold" style="background-color: #EEF0FB; color: #3E4BB3;">{{ __('catalog.book.in_premium') }}</span>
                        @else
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-surface-muted text-navy">{{ __('catalog.book.not_in_premium') }}</span>
                        @endif

                        @if ($book->has_audiobook)
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-surface border border-border-warm text-navy">{{ __('catalog.book.audiobook_included') }}</span>
                        @endif

                        @if (\App\Support\FeatureFlag::enabled('wishlist_collections') && $book->series_slug && $book->series_name)
                            <a href="{{ url($localePrefix . '/series/' . $book->series_slug) }}" class="min-h-9 inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border transition" style="background-color: #EEF0FB; border-color: rgba(91, 106, 208, 0.35); color: #3E4BB3;">
                                {{ __('engagement.series.badge', ['order' => \App\Support\BnNumeral::convert($book->series_order ?: 1), 'name' => $book->series_name]) }}
                            </a>
                        @endif

                        @if ($book->bd_pod || $book->print_pdf)
                            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-surface border border-border-warm text-navy">{{ __('catalog.book.print_available') }}</span>
                        @endif

                        <a href="{{ url($localePrefix . '/books/' . $book->slug . '/license') }}" class="min-h-9 inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-surface border border-brand/30 text-brand-deep hover:bg-brand-soft transition">
                            {{ $locale === 'bn' ? 'লাইসেন্স ও কপিরাইট' : 'License & Copyright' }}
                        </a>
                    </div>

                    <h1 class="font-serif text-3xl sm:text-4xl font-bold text-brand-deep leading-tight">
                        {{ $primaryTitle }}
                    </h1>

                    @if ($secondaryTitle)
                        <p class="text-lg text-navy/75 font-serif">{{ $secondaryTitle }}</p>
                    @endif

                    @if ($book->author)
                        <p class="text-base text-navy/85">
                            {{ __('catalog.book.by') }}
                            <a href="{{ url($localePrefix . '/authors/' . $book->author->slug) }}" class="font-bold text-brand hover:underline">
                                {{ $authorName }}
                            </a>
                        </p>
                    @endif
                </div>

                {{-- Meta Chips --}}
                <dl class="flex flex-wrap gap-4 text-sm text-navy/80 border-y border-border-warm py-3">
                    <div>
                        <dt class="sr-only">{{ $locale === 'bn' ? 'মূল্য' : 'Price' }}</dt>
                        <dd class="text-2xl font-bold text-brand-deep">{{ $priceLabel }}</dd>
                    </div>
                    @if ($book->page_count)
                        <div class="flex items-center">
                            <dd>{{ __('catalog.book.pages', ['count' => \App\Support\BnNumeral::convert($book->page_count)]) }}</dd>
                        </div>
                    @endif
                    <div class="flex items-center">
                        <dd>{{ $book->language === 'en' ? __('catalog.book.language_en') : __('catalog.book.language_bn') }}</dd>
                    </div>
                    @if ($realReviewCount > 0)
                        <div class="flex items-center font-semibold text-navy">
                            <dd>★ {{ \App\Support\BnNumeral::convert(number_format($realRatingAvg, 1)) }} ({{ \App\Support\BnNumeral::convert($realReviewCount) }})</dd>
                        </div>
                    @endif
                </dl>

                {{-- Role + Plan + Entitlement Action Panel --}}
                <div class="rounded-2xl bg-surface border border-border-warm p-5 space-y-4" data-cta-mode="{{ $cta['mode'] }}">
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($cta['primary_action'] === 'register_free')
                            <a href="{{ $guestLoginUrl . '&tab=register' }}" class="min-h-12 px-6 inline-flex items-center justify-center rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold shadow-sm transition">
                                {{ __('catalog.cta.register_free') }}
                            </a>
                        @elseif ($cta['primary_action'] === 'login_to_buy')
                            <a href="{{ $guestLoginUrl }}" class="min-h-12 px-6 inline-flex items-center justify-center rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold shadow-sm transition">
                                {{ __('catalog.cta.login_to_buy', ['price' => $priceLabel]) }}
                            </a>
                        @elseif ($cta['primary_action'] === 'read_free')
                            <a href="{{ route('reader.show', ['slug' => $book->slug]) }}" class="min-h-12 px-6 inline-flex items-center justify-center rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold shadow-sm transition">
                                {{ __('catalog.cta.read_free') }}
                            </a>
                        @elseif ($cta['primary_action'] === 'read_owned')
                            <a href="{{ route('reader.show', ['slug' => $book->slug]) }}" class="min-h-12 px-6 inline-flex items-center justify-center rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold shadow-sm transition">
                                {{ __('catalog.cta.read_owned') }}
                            </a>
                        @elseif ($cta['primary_action'] === 'read_premium')
                            <a href="{{ route('reader.show', ['slug' => $book->slug]) }}" class="min-h-12 px-6 inline-flex items-center justify-center rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold shadow-sm transition">
                                {{ __('catalog.cta.read_premium') }}
                            </a>
                        @elseif ($cta['primary_action'] === 'read_own')
                            <a href="{{ route('reader.show', ['slug' => $book->slug]) }}" class="min-h-12 px-6 inline-flex items-center justify-center rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold shadow-sm transition">
                                {{ __('catalog.cta.read_own') }}
                            </a>
                        @elseif ($cta['primary_action'] === 'buy')
                            <a href="{{ route('checkout.book', ['slug' => $book->slug]) }}" data-action="buy-book" class="min-h-12 px-6 inline-flex items-center justify-center rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold shadow-sm transition">
                                {{ __('catalog.cta.buy_now', ['price' => $priceLabel]) }}
                            </a>
                        @else
                            <span class="min-h-12 px-5 inline-flex items-center rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-semibold">
                                {{ __('catalog.cta.blocked') }}
                            </span>
                        @endif

                        {{-- Secondary Buy-to-Own for Premium Readers --}}
                        @if ($cta['mode'] === 'premium_read' && $cta['show_buy'])
                            <a href="{{ route('checkout.book', ['slug' => $book->slug]) }}" data-action="buy-to-own" class="min-h-12 px-5 inline-flex items-center justify-center rounded-xl border border-brand text-brand-deep bg-paper hover:bg-brand-soft text-sm font-semibold transition">
                                {{ __('catalog.cta.buy_to_own', ['price' => $priceLabel]) }}
                            </a>
                        @endif

                        {{-- Premium Trial CTA when user does not have Premium --}}
                        @if ($cta['show_premium_cta'])
                            <a href="{{ auth()->check() ? route('subscription.show') : $guestLoginUrl }}" data-action="start-premium" class="min-h-12 px-5 inline-flex items-center justify-center rounded-xl border border-brand text-brand-deep bg-brand-soft/60 hover:bg-brand-soft text-sm font-semibold transition">
                                {{ __('catalog.cta.start_premium') }}
                            </a>
                        @endif

                        {{-- Gift CTA --}}
                        @if ($cta['show_gift'] && \App\Support\FeatureFlag::enabled('gifts'))
                            <a href="{{ auth()->check() ? route('checkout.book', ['slug' => $book->slug, 'mode' => 'gift']) : $guestLoginUrl }}" data-action="gift-book" class="min-h-12 px-4 inline-flex items-center justify-center rounded-xl border border-border-warm bg-paper-alt hover:bg-surface-muted text-sm font-semibold text-navy transition">
                                {{ __('catalog.cta.gift_book') }}
                            </a>
                        @endif

                        {{-- Wishlist Toggle --}}
                        @auth
                            @if (\App\Support\FeatureFlag::enabled('wishlist_collections'))
                                <form method="POST" action="{{ route('wishlist.toggle', ['slug' => $book->slug]) }}">
                                    @csrf
                                    <button type="submit" data-action="toggle-wishlist" class="min-h-12 px-4 inline-flex items-center justify-center rounded-xl border text-sm font-semibold transition cursor-pointer {{ ! empty($isWishlisted) ? 'border-brand bg-brand-soft text-brand-deep' : 'border-border-warm bg-paper text-navy hover:bg-surface-muted' }}">
                                        {{ ! empty($isWishlisted) ? '♥ '.__('engagement.wishlist.remove') : '♡ '.__('engagement.wishlist.add') }}
                                    </button>
                                </form>
                            @endif
                        @else
                            @if (\App\Support\FeatureFlag::enabled('wishlist_collections'))
                                <a href="{{ $guestLoginUrl }}" data-action="guest-wishlist" class="min-h-12 px-4 inline-flex items-center justify-center rounded-xl border border-border-warm bg-paper hover:bg-surface-muted text-sm font-semibold text-navy transition">
                                    ♡ {{ $locale === 'bn' ? 'উইশলিস্টে রাখতে লগইন' : 'Save to Wishlist' }}
                                </a>
                            @endif
                        @endauth

                        {{-- Audiobook Player CTA --}}
                        @if (\App\Support\FeatureFlag::enabled('tts_audiobook') && ($book->has_audiobook || in_array($book->book_type, ['audiobook', 'both'], true)))
                            <a href="{{ route('audiobook.show', ['slug' => $book->slug]) }}" data-action="open-audiobook" class="min-h-12 px-4 inline-flex items-center justify-center rounded-xl border border-brand bg-brand-soft/50 text-brand-deep text-sm font-semibold hover:bg-brand-soft transition">
                                🎧 {{ __('engagement.audiobook.open_player') }}
                            </a>
                        @endif

                        {{-- Print / Licensed PDF CTA (bd_pod & print_pdf only; intl_pod hidden at launch) --}}
                        @if ($book->bd_pod || $book->print_pdf)
                            <a href="{{ auth()->check() ? route('print.show', ['slug' => $book->slug]) : $guestLoginUrl }}" data-action="order-print" class="min-h-12 px-4 inline-flex items-center justify-center rounded-xl border border-border-warm bg-paper hover:bg-surface-muted text-sm font-semibold text-navy transition">
                                🖨 {{ __('launch.print.order_print_cta') }}
                            </a>
                        @endif

                        {{-- DRM-Free Direct EPUB Download for Free / Public-Domain Books --}}
                        @if ($book->is_free || $book->is_public_domain)
                            <a href="{{ route('books.download_free', ['slug' => $book->slug]) }}" data-action="download-drm-free" class="min-h-12 px-5 inline-flex items-center justify-center rounded-xl border border-brand text-brand-deep bg-paper hover:bg-brand-soft text-sm font-semibold transition">
                                {{ __('drm.drm_free_download_btn') }}
                            </a>
                        @endif
                    </div>

                    @if ($book->is_free || $book->is_public_domain)
                        <p class="text-xs text-brand-deep font-medium">{{ __('drm.drm_free_notice') }}</p>
                    @endif

                    @if ($cta['show_register_prompt'])
                        <p class="text-xs text-navy/75">{{ __('catalog.cta.guest_note') }}</p>
                    @elseif ($cta['mode'] === 'owned')
                        <p class="text-xs text-brand-deep font-medium">{{ __('catalog.cta.owned_note') }}</p>
                    @endif
                </div>

                {{-- Description --}}
                <div class="space-y-2">
                    <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('catalog.book.about_title') }}</h2>
                    <p class="text-base text-navy/90 leading-relaxed whitespace-pre-line">{{ $description }}</p>

                    @if ($book->tags->isNotEmpty())
                        <div class="flex flex-wrap gap-2 pt-2">
                            @foreach ($book->tags as $tag)
                                <span class="px-3 py-1 rounded-full bg-surface-muted text-xs font-medium text-navy">
                                    #{{ $locale === 'bn' ? $tag->name : ($tag->name_en ?: $tag->name) }}
                                </span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- Public Sample Chapter Preview (GEO Asset — Server-Rendered in Initial HTML) --}}
        <section id="sample-preview" aria-labelledby="sample-heading" class="rounded-3xl bg-paper-alt border border-border-warm p-6 sm:p-8 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="sample-heading" class="font-serif text-2xl font-bold text-brand-deep">{{ __('catalog.book.sample_title') }}</h2>
                <span class="px-3 py-1 rounded-full bg-brand-soft text-brand-deep text-xs font-semibold">
                    {{ __('catalog.book.sample_percent_badge', ['percent' => \App\Support\BnNumeral::convert($book->sample_percent)]) }}
                </span>
            </div>
            <div class="font-serif text-base sm:text-lg leading-8 text-navy/95 max-w-3xl space-y-4 whitespace-pre-line">
                {{ $book->sample_excerpt ?: __('catalog.book.sample_fallback') }}
            </div>
            <div class="pt-2">
                <a href="{{ route('reader.show', ['slug' => $book->slug]) }}" class="min-h-12 px-5 inline-flex items-center justify-center rounded-xl border border-brand text-brand-deep bg-surface hover:bg-brand-soft text-sm font-semibold transition">
                    {{ __('reader.open_sample_reader') }} →
                </a>
            </div>
        </section>

        {{-- Real Reader Reviews --}}
        <section aria-labelledby="reviews-heading" class="space-y-4">
            <h2 id="reviews-heading" class="font-serif text-2xl font-bold text-brand-deep">{{ __('catalog.book.reviews_title') }}</h2>

            @auth
                @if (\App\Support\FeatureFlag::enabled('reviews'))
                    @if (! empty($canReview))
                        <form method="POST" action="{{ route('books.reviews.store', ['slug' => $book->slug]) }}" class="rounded-2xl bg-surface border border-border-warm p-5 space-y-4">
                            @csrf
                            <h3 class="font-serif text-lg font-bold text-brand-deep">{{ __('engagement.reviews.write_heading') }}</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="review-rating" class="block text-xs font-bold text-navy mb-1">{{ __('engagement.reviews.rating_label') }}</label>
                                    <select id="review-rating" name="rating" required class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                                        @for ($stars = 5; $stars >= 1; $stars--)
                                            <option value="{{ $stars }}">{{ str_repeat('★', $stars) }} ({{ $stars }}/5)</option>
                                        @endfor
                                    </select>
                                </div>
                                <div>
                                    <label for="review-title" class="block text-xs font-bold text-navy mb-1">{{ __('engagement.reviews.title_label') }}</label>
                                    <input id="review-title" type="text" name="title" maxlength="191" class="w-full min-h-12 px-3 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                                </div>
                            </div>
                            <div>
                                <label for="review-body" class="block text-xs font-bold text-navy mb-1">{{ __('engagement.reviews.body_label') }}</label>
                                <textarea id="review-body" name="body" rows="3" maxlength="3000" class="w-full px-3 py-2 rounded-xl border border-border-warm bg-paper text-sm text-navy"></textarea>
                            </div>
                            <button type="submit" class="min-h-11 px-5 rounded-xl bg-brand hover:bg-brand-deep text-white text-sm font-semibold cursor-pointer">
                                {{ __('engagement.reviews.submit_btn') }}
                            </button>
                        </form>
                    @elseif (! empty($userReview))
                        <div class="rounded-2xl bg-paper-alt border border-border-warm px-4 py-3 text-xs text-navy/80">
                            {{ __('engagement.reviews.already_reviewed') }} (Status: <strong class="uppercase">{{ $userReview->status }}</strong>)
                        </div>
                    @endif
                @endif
            @endauth

            @if ($publishedReviews->isEmpty())
                <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">
                    {{ __('catalog.book.reviews_empty') }}
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach ($publishedReviews as $review)
                        <article class="rounded-2xl bg-surface border border-border-warm p-5 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-navy">{{ $review->user?->name ?? 'Reader' }}</span>
                                <span class="text-sm font-bold text-brand-deep">★ {{ \App\Support\BnNumeral::convert($review->rating) }}/{{ \App\Support\BnNumeral::convert(5) }}</span>
                            </div>
                            @if ($review->title)
                                <h3 class="font-serif font-bold text-base text-navy">{{ $review->title }}</h3>
                            @endif
                            <p class="text-sm text-navy/85 leading-relaxed">{{ $review->body }}</p>
                            @if ($review->is_verified_purchase)
                                <p class="text-xs font-semibold text-brand">{{ __('catalog.book.verified_purchase') }}</p>
                            @endif
                            @if ($review->author_reply)
                                <div class="mt-3 rounded-xl bg-paper-alt border border-border-warm p-3 text-xs sm:text-sm text-navy/90">
                                    <p class="font-bold text-brand-deep mb-1">{{ __('catalog.book.author_reply_label') }}:</p>
                                    <p>{{ $review->author_reply }}</p>
                                </div>
                            @elseif (auth()->check() && \App\Support\FeatureFlag::enabled('reviews') && auth()->user()->can('reply', $review))
                                <form method="POST" action="{{ route('reviews.reply', $review) }}" class="mt-3 pt-3 border-t border-border-warm space-y-2">
                                    @csrf
                                    <textarea name="author_reply" rows="2" required maxlength="2000" placeholder="{{ __('engagement.reviews.reply_btn') }}…" class="w-full px-3 py-2 rounded-xl border border-border-warm bg-paper text-xs text-navy"></textarea>
                                    <button type="submit" class="min-h-12 px-4 rounded-lg bg-brand text-white text-xs font-semibold cursor-pointer">
                                        {{ __('engagement.reviews.reply_btn') }}
                                    </button>
                                </form>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Related Books --}}
        @if ($related->isNotEmpty())
            <section aria-labelledby="related-heading" class="space-y-4">
                <h2 id="related-heading" class="font-serif text-2xl font-bold text-brand-deep">{{ __('catalog.book.related_title') }}</h2>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    @foreach ($related as $relBook)
                        <x-book-card :book="$relBook" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
