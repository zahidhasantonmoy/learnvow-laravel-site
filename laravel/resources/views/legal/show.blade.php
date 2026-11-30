@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $canonical = url($localePrefix . '/legal/' . $slug);
    $pageTitle = $document['title'] . ' | ' . __('learnvow.brand');

    $breadcrumbJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('catalog.breadcrumbs.home'), 'item' => url($localePrefix)],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $document['title'], 'item' => $canonical],
        ],
    ];
@endphp

@extends('layouts.app', [
    'title' => $pageTitle,
    'metaDescription' => $document['meta'],
    'canonical' => $canonical,
])

@push('jsonld')
    <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-8">
        <header class="space-y-2 border-b border-border-warm pb-5">
            <p class="text-xs font-bold uppercase tracking-wider text-brand">LearnVow Policy · Updated {{ $document['updated'] }}</p>
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-brand-deep">{{ $document['title'] }}</h1>
            <p class="text-sm text-navy/80">{{ $document['meta'] }}</p>
        </header>

        <div class="space-y-6">
            @foreach ($document['sections'] as $section)
                <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-2">
                    <h2 class="font-serif text-xl font-bold text-brand-deep">{{ $section['heading'] }}</h2>
                    <p class="text-sm sm:text-base text-navy/90 leading-relaxed">{{ $section['body'] }}</p>
                </section>
            @endforeach
        </div>
    </article>
@endsection
