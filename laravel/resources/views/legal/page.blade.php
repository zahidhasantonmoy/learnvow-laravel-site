@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $pageHeading = $locale === 'bn' ? ($page->title_bn ?: $page->title) : ($page->title ?: $page->title_bn);
    $pageBody = $locale === 'bn' ? ($page->body_bn ?: $page->body) : ($page->body ?: $page->body_bn);
    $metaDesc = $locale === 'bn'
        ? ($page->meta_description_bn ?: $page->meta_description)
        : ($page->meta_description ?: $page->meta_description_bn);
    $canonical = url($localePrefix . '/p/' . $page->slug);
    $updatedDate = ($page->published_at ?? $page->updated_at)?->format('Y-m-d') ?? now()->format('Y-m-d');
    $updatedDisplay = \App\Support\BnNumeral::convert($updatedDate);

    $breadcrumbJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('catalog.breadcrumbs.home'), 'item' => url($localePrefix)],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $pageHeading, 'item' => $canonical],
        ],
    ];
@endphp

@extends('layouts.app', [
    'title' => $pageHeading . ' | ' . __('learnvow.brand'),
    'metaDescription' => $metaDesc ?: $pageHeading,
    'canonical' => $canonical,
])

@push('jsonld')
    <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <article class="space-y-6">
            <header class="rounded-2xl bg-surface border border-border-warm p-6 sm:p-8 space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-brand">
                    {{ $locale === 'bn' ? 'লার্নভাউ · হালনাগাদ ' . $updatedDisplay : 'LearnVow · Updated ' . $updatedDisplay }}
                </p>
                <h1 class="font-serif text-3xl sm:text-4xl font-bold text-brand-deep">{{ $pageHeading }}</h1>
                @if ($metaDesc)
                    <p class="text-sm sm:text-base text-navy/80">{{ $metaDesc }}</p>
                @endif
            </header>

            <section class="rounded-2xl bg-surface border border-border-warm p-6 sm:p-8 text-sm sm:text-base text-navy/90 leading-relaxed whitespace-pre-line">
                {{ $pageBody }}
            </section>
        </article>
    </div>
@endsection
