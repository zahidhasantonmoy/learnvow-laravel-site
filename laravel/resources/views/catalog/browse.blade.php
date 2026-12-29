@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;

    if ($category) {
        $catName = $locale === 'bn' ? $category->name : $category->name_en;
        $heading = $catName;
        $catDescription = $locale === 'bn'
            ? ($category->description ?: $category->description_en)
            : ($category->description_en ?: $category->description);
        $metaDesc = $catDescription ?: __('catalog.category_description_fallback', ['category' => $catName]);
        $pageTitle = $catName . ' — ' . __('learnvow.brand');
        $canonical = url($localePrefix . '/categories/' . $category->slug);
        $baseAction = url($localePrefix . '/categories/' . $category->slug);
    } elseif ($query !== '') {
        $heading = __('catalog.search_title', ['query' => $query]);
        $metaDesc = __('catalog.browse_description');
        $pageTitle = $heading . ' — ' . __('learnvow.brand');
        $canonical = url($localePrefix . '/search');
        $baseAction = url($localePrefix . '/search');
    } else {
        $heading = __('catalog.browse_title');
        $metaDesc = __('catalog.browse_description');
        $pageTitle = $heading . ' — ' . __('learnvow.brand');
        $canonical = url($localePrefix . '/books');
        $baseAction = url($localePrefix . '/books');
    }

    $breadcrumbItems = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => __('catalog.breadcrumbs.home'), 'item' => url($localePrefix)],
        ['@type' => 'ListItem', 'position' => 2, 'name' => __('catalog.breadcrumbs.books'), 'item' => url($localePrefix . '/books')],
    ];
    if ($category) {
        $breadcrumbItems[] = [
            '@type' => 'ListItem',
            'position' => 3,
            'name' => $heading,
            'item' => url($localePrefix . '/categories/' . $category->slug),
        ];
    }

    $breadcrumbJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => $breadcrumbItems,
    ];

    $itemListJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => $heading,
        'numberOfItems' => $books->count(),
        'itemListElement' => $books->values()->map(fn ($b, $idx) => [
            '@type' => 'ListItem',
            'position' => $idx + 1,
            'url' => url($localePrefix . '/books/' . $b->slug),
            'name' => $locale === 'bn' ? $b->title : ($b->title_en ?: $b->title),
        ])->all(),
    ];
@endphp

@extends('layouts.app', [
    'title' => $pageTitle,
    'metaDescription' => $metaDesc,
    'canonical' => $canonical,
    'noIndex' => $shouldNoIndex,
])

@push('jsonld')
    <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <script type="application/ld+json">{!! json_encode($itemListJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        {{-- Breadcrumbs --}}
        <nav aria-label="Breadcrumb" class="text-xs sm:text-sm text-navy/70">
            <ol class="lv-taplist flex flex-wrap items-center gap-1.5">
                <li><a href="{{ url($localePrefix) }}" class="hover:text-brand">{{ __('catalog.breadcrumbs.home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ url($localePrefix . '/books') }}" class="hover:text-brand">{{ __('catalog.breadcrumbs.books') }}</a></li>
                @if ($category)
                    <li aria-hidden="true">/</li>
                    <li class="font-semibold text-brand-deep" aria-current="page">{{ $heading }}</li>
                @elseif ($query !== '')
                    <li aria-hidden="true">/</li>
                    <li class="font-semibold text-brand-deep" aria-current="page">{{ $locale === 'bn' ? 'অনুসন্ধান' : 'Search' }}</li>
                @endif
            </ol>
        </nav>

        {{-- Page Heading & Category SEO Intro --}}
        <div class="space-y-2">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ $heading }}</h1>
            @if ($category)
                <p class="text-sm sm:text-base text-navy/80 max-w-3xl leading-relaxed">{{ $metaDesc }}</p>
            @endif
        </div>

        {{-- Active Catalog Top Banners (Admin-scheduled catalog_top slot) --}}
        @if (isset($catalogBanners) && $catalogBanners->isNotEmpty())
            <x-banner-strip :banners="$catalogBanners" placement="catalog_top" />
        @endif

        {{-- Search, Filters & Sort Controls --}}
        <form method="GET" action="{{ $baseAction }}" class="bg-surface border border-border-warm rounded-2xl p-4 sm:p-5 space-y-4">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="flex-1">
                    <label for="browse-query" class="sr-only">{{ __('learnvow.nav.search_label') }}</label>
                    <input
                        id="browse-query"
                        type="search"
                        name="q"
                        value="{{ $query }}"
                        placeholder="{{ __('catalog.search.placeholder') }}"
                        class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-sm text-navy"
                    >
                </div>

                <div class="sm:w-56">
                    <label for="browse-sort" class="sr-only">{{ __('catalog.sorts.label') }}</label>
                    <select id="browse-sort" name="sort" onchange="this.form.submit()" class="w-full min-h-12 px-3.5 rounded-xl border border-border-warm bg-paper text-sm font-medium text-navy">
                        @foreach (['popularity', 'newest', 'rating', 'price_asc', 'price_desc', 'title_az'] as $sortOption)
                            <option value="{{ $sortOption }}" @selected($sort === $sortOption)>
                                {{ __('catalog.sorts.' . $sortOption) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                @if ($filter)
                    <input type="hidden" name="filter" value="{{ $filter }}">
                @endif

                <button type="submit" class="min-h-12 px-6 rounded-xl bg-brand hover:bg-brand-deep text-white text-sm font-semibold transition cursor-pointer">
                    {{ __('catalog.search.button') }}
                </button>
            </div>

            {{-- Filter Chips --}}
            <div class="flex flex-wrap items-center gap-2">
                @php
                    $chipQuery = array_filter(['q' => $query ?: null, 'sort' => $sort !== 'popularity' ? $sort : null]);
                @endphp
                <a href="{{ $baseAction . ($chipQuery ? '?' . http_build_query($chipQuery) : '') }}"
                   class="min-h-12 px-4 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold border transition {{ $filter === null ? 'bg-brand-deep text-paper border-brand-deep' : 'bg-paper text-navy border-border-warm hover:bg-surface-muted' }}">
                    {{ __('catalog.filters.all') }}
                </a>
                @foreach (['free', 'paid', 'subscription'] as $chip)
                    @php
                        $urlWithChip = $baseAction . '?' . http_build_query(array_merge($chipQuery, ['filter' => $chip]));
                    @endphp
                    <a href="{{ $urlWithChip }}"
                       class="min-h-12 px-4 inline-flex items-center rounded-full text-xs sm:text-sm font-semibold border transition {{ $filter === $chip ? 'bg-brand-deep text-paper border-brand-deep' : 'bg-paper text-navy border-border-warm hover:bg-surface-muted' }}">
                        {{ __('catalog.filters.' . $chip) }}
                    </a>
                @endforeach
            </div>

            {{-- Category Pills --}}
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-border-warm/80">
                <a href="{{ url($localePrefix . '/books') }}"
                   class="min-h-12 px-3.5 inline-flex items-center rounded-lg text-xs font-semibold {{ $category === null ? 'bg-brand-soft text-brand-deep' : 'text-navy/75 hover:bg-surface-muted' }}">
                    {{ __('catalog.filters.category_all') }}
                </a>
                @foreach ($categories as $cat)
                    <a href="{{ url($localePrefix . '/categories/' . $cat->slug) }}"
                       class="min-h-12 px-3.5 inline-flex items-center rounded-lg text-xs font-semibold {{ $category?->id === $cat->id ? 'bg-brand-soft text-brand-deep' : 'text-navy/75 hover:bg-surface-muted' }}">
                        {{ $locale === 'bn' ? $cat->name : $cat->name_en }}
                        ({{ \App\Support\BnNumeral::convert($cat->published_books_count) }})
                    </a>
                @endforeach
            </div>
        </form>

        @if ($didYouMean)
            <div class="rounded-2xl border px-4 py-3 text-sm" style="background-color: #EEF0FB; border-color: rgba(91, 106, 208, 0.35); color: #3E4BB3;">
                {{ __('catalog.search.did_you_mean') }}:
                <a href="{{ url($localePrefix . '/search?q=' . urlencode($didYouMean)) }}" class="font-bold underline text-brand-deep">
                    {{ $didYouMean }}
                </a>?
            </div>
        @endif

        <p class="text-sm text-navy/75">
            {{ trans_choice('catalog.search.results_count', $books->total(), ['count' => \App\Support\BnNumeral::convert((string) $books->total())]) }}
        </p>

        @if ($books->isEmpty())
            <div class="rounded-2xl bg-surface border border-border-warm p-10 text-center space-y-4">
                <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('catalog.search.empty_title') }}</h2>
                <p class="text-sm text-navy/75 max-w-md mx-auto">{{ __('catalog.search.empty_body') }}</p>
                <div class="flex flex-wrap justify-center gap-2 pt-1">
                    <a href="{{ url($localePrefix . '/books') }}" class="min-h-11 px-5 inline-flex items-center rounded-full bg-brand text-white text-sm font-semibold">
                        {{ __('catalog.filters.clear') }}
                    </a>
                    <a href="{{ url($localePrefix . '/books?filter=free') }}" class="min-h-11 px-5 inline-flex items-center rounded-full border border-border-warm bg-paper-alt text-brand-deep text-sm font-semibold">
                        {{ $locale === 'bn' ? 'ফ্রি বই দেখুন' : 'Browse Free Classics' }}
                    </a>
                </div>
                @if ($categories->isNotEmpty())
                    <div class="flex flex-wrap justify-center gap-2 pt-3 border-t border-border-warm">
                        @foreach ($categories->take(5) as $cat)
                            <a href="{{ url($localePrefix . '/categories/' . $cat->slug) }}" class="min-h-12 px-3.5 inline-flex items-center rounded-full bg-paper-alt hover:bg-brand-soft text-xs font-semibold text-navy">
                                {{ $locale === 'bn' ? $cat->name : $cat->name_en }}
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                @foreach ($books as $book)
                    <x-book-card :book="$book" />
                @endforeach
            </div>

            <div class="lv-taplist pt-4">
                {{ $books->links() }}
            </div>
        @endif
    </div>
@endsection
