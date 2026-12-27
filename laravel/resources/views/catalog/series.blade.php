@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $pageTitle = __('engagement.series.heading', ['name' => $seriesName]) . ' | ' . __('learnvow.brand');
    $metaDesc = __('engagement.series.meta_desc', ['name' => $seriesName]);
    $canonical = url($localePrefix . '/series/' . $seriesSlug);

    $itemListJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => $seriesName,
        'itemListElement' => $books->values()->map(fn ($b, $i) => [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'url' => url($localePrefix . '/books/' . $b->slug),
            'name' => $b->title,
        ])->all(),
    ];

    $breadcrumbJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('catalog.breadcrumbs.home'), 'item' => url($localePrefix)],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __('catalog.breadcrumbs.books'), 'item' => url($localePrefix . '/books')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $seriesName, 'item' => $canonical],
        ],
    ];
@endphp

@extends('layouts.app', [
    'title' => $pageTitle,
    'metaDescription' => $metaDesc,
    'canonical' => $canonical,
])

@push('jsonld')
    <script type="application/ld+json">{!! json_encode($itemListJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <nav aria-label="Breadcrumb" class="text-xs sm:text-sm text-navy/70">
            <ol class="lv-taplist flex flex-wrap items-center gap-1.5">
                <li><a href="{{ url($localePrefix) }}" class="hover:text-brand">{{ __('catalog.breadcrumbs.home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ url($localePrefix . '/books') }}" class="hover:text-brand">{{ __('catalog.breadcrumbs.books') }}</a></li>
                <li aria-hidden="true">/</li>
                <li class="font-semibold text-brand-deep" aria-current="page">{{ $seriesName }}</li>
            </ol>
        </nav>

        <div class="space-y-2">
            <p class="text-xs font-bold uppercase tracking-wider text-brand">{{ $locale === 'bn' ? 'বই সিরিজ' : 'Book Series' }}</p>
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-brand-deep">{{ $seriesName }}</h1>
            <p class="text-sm text-navy/75">{{ $locale === 'bn' ? 'এই সিরিজের সব বই সঠিক পাঠক্রমে সাজানো হয়েছে।' : 'All volumes in this series ordered for reading.' }}</p>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            @foreach ($books as $book)
                <div class="space-y-1.5">
                    @if ($book->series_order)
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-brand-soft text-brand-deep text-xs font-bold">
                            {{ __('engagement.series.part_label', ['order' => \App\Support\BnNumeral::convert($book->series_order)]) }}
                        </span>
                    @endif
                    <x-book-card :book="$book" />
                </div>
            @endforeach
        </div>
    </div>
@endsection
