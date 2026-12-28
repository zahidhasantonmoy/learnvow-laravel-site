@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $displayName = $locale === 'bn' ? $author->pen_name : ($author->pen_name_en ?: $author->pen_name);
    $alternateName = $locale === 'bn' ? $author->pen_name_en : ($author->pen_name !== $displayName ? $author->pen_name : null);
    $bio = $locale === 'bn' ? ($author->bio ?: $author->bio_en) : ($author->bio_en ?: $author->bio);
    $canonical = url($localePrefix . '/authors/' . $author->slug);
    $pageTitle = $displayName . ' — ' . __('learnvow.brand');
    $metaDesc = \Illuminate\Support\Str::limit(strip_tags((string) ($bio ?: $displayName)), 155);

    $sameAs = array_values(array_unique(array_filter(array_merge(
        $author->website_url ? [$author->website_url] : [],
        is_array($author->social_links) ? array_values($author->social_links) : []
    ))));

    $personJsonLd = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Person',
        'name' => $author->pen_name,
        'alternateName' => $author->pen_name_en ?: null,
        'description' => $bio,
        'url' => $canonical,
        'sameAs' => $sameAs !== [] ? $sameAs : null,
    ], fn ($v) => $v !== null);

    $itemListJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => __('catalog.author.books_heading', ['name' => $displayName]),
        'numberOfItems' => $author->books->count(),
        'itemListElement' => $author->books->values()->map(fn ($b, $idx) => [
            '@type' => 'ListItem',
            'position' => $idx + 1,
            'url' => url($localePrefix . '/books/' . $b->slug),
            'name' => $locale === 'bn' ? $b->title : ($b->title_en ?: $b->title),
        ])->all(),
    ];

    $breadcrumbJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('catalog.breadcrumbs.home'), 'item' => url($localePrefix)],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __('catalog.breadcrumbs.authors'), 'item' => url($localePrefix . '/books')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $displayName, 'item' => $canonical],
        ],
    ];
@endphp

@extends('layouts.app', [
    'title' => $pageTitle,
    'metaDescription' => $metaDesc,
    'canonical' => $canonical,
    'ogType' => 'profile',
])

@push('jsonld')
    <script type="application/ld+json">{!! json_encode($personJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <script type="application/ld+json">{!! json_encode($itemListJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10">
        {{-- Breadcrumbs --}}
        <nav aria-label="Breadcrumb" class="text-xs sm:text-sm text-navy/70">
            <ol class="lv-taplist flex flex-wrap items-center gap-1.5">
                <li><a href="{{ url($localePrefix) }}" class="hover:text-brand">{{ __('catalog.breadcrumbs.home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ url($localePrefix . '/books') }}" class="hover:text-brand">{{ __('catalog.breadcrumbs.authors') }}</a></li>
                <li aria-hidden="true">/</li>
                <li class="font-semibold text-brand-deep" aria-current="page">{{ $displayName }}</li>
            </ol>
        </nav>

        {{-- Author Header --}}
        <section class="rounded-3xl bg-surface border border-border-warm p-6 sm:p-8 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-3 max-w-2xl">
                <span class="inline-flex px-3 py-1 rounded-full bg-brand-soft text-brand-deep text-xs font-semibold">
                    {{ $author->type === 'publisher' ? __('catalog.author.publisher_badge') : __('catalog.author.author_badge') }}
                </span>

                <h1 class="font-serif text-3xl sm:text-4xl font-bold text-brand-deep">{{ $displayName }}</h1>

                @if ($alternateName)
                    <p class="text-base text-navy/70 font-serif">{{ $alternateName }}</p>
                @endif

                @if ($bio)
                    <p class="text-sm sm:text-base text-navy/85 leading-relaxed">{{ $bio }}</p>
                @endif

                <div class="flex flex-wrap items-center gap-4 text-xs sm:text-sm font-medium text-navy/80 pt-1">
                    <span>{{ __('catalog.author.books_count', ['count' => \App\Support\BnNumeral::convert($author->books->count())]) }}</span>
                    <span aria-hidden="true">·</span>
                    <span>{{ __('catalog.author.followers', ['count' => \App\Support\BnNumeral::convert($author->followers_count)]) }}</span>
                    @if ($author->website_url)
                        <span aria-hidden="true">·</span>
                        <a href="{{ $author->website_url }}" target="_blank" rel="noopener noreferrer" class="text-brand hover:underline">
                            {{ __('catalog.author.website') }}
                        </a>
                    @endif
                </div>
            </div>

            <div class="shrink-0">
                @auth
                    <form method="POST" action="{{ route('author.follow', ['slug' => $author->slug]) }}">
                        @csrf
                        <button
                            type="submit"
                            class="min-h-12 px-6 rounded-xl font-semibold text-sm transition cursor-pointer {{ $isFollowing ? 'bg-brand-soft text-brand-deep border border-brand' : 'bg-cta hover:bg-cta-hover text-white shadow-sm' }}"
                        >
                            {{ $isFollowing ? __('catalog.author.following') : __('catalog.author.follow') }}
                        </button>
                    </form>
                @else
                    <a href="{{ url($localePrefix . '/login') . '?redirect=' . urlencode(request()->getRequestUri()) }}" class="min-h-12 px-6 inline-flex items-center justify-center rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold text-sm shadow-sm transition">
                        {{ __('catalog.author.login_to_follow') }}
                    </a>
                @endauth
            </div>
        </section>

        {{-- Author's Published Books --}}
        <section aria-labelledby="author-books-heading" class="space-y-5">
            <h2 id="author-books-heading" class="font-serif text-2xl font-bold text-brand-deep">
                {{ __('catalog.author.books_heading', ['name' => $displayName]) }}
            </h2>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                @foreach ($author->books as $book)
                    @php $book->setRelation('author', $author); @endphp
                    <x-book-card :book="$book" />
                @endforeach
            </div>
        </section>
    </div>
@endsection
