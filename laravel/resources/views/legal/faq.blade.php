@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $canonical = url($localePrefix . '/help');
    $pageTitle = __('launch.legal.help_faq_title') . ' | ' . __('learnvow.brand');
    $metaDesc = $locale === 'bn'
        ? 'LearnVow পেমেন্ট (বিকাশ/নগদ), LearnVow Premium, ৭ দিনের রিফান্ড, লেখক রয়্যালটি ও প্রিন্ট সংক্রান্ত সাধারণ প্রশ্নের উত্তর।'
        : 'Answers to common questions about LearnVow bKash/Nagad checkout, Premium ৳99/month, 7-day refunds, 80% author royalties, and local print.';

    $faqJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'FAQPage',
        'mainEntity' => array_map(fn (array $item): array => [
            '@type' => 'Question',
            'name' => $item['q'],
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $item['a'],
            ],
        ], $faqs),
    ];

    $breadcrumbJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('catalog.breadcrumbs.home'), 'item' => url($localePrefix)],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __('launch.legal.help_faq_title'), 'item' => $canonical],
        ],
    ];
@endphp

@extends('layouts.app', [
    'title' => $pageTitle,
    'metaDescription' => $metaDesc,
    'canonical' => $canonical,
])

@push('jsonld')
    <script type="application/ld+json">{!! json_encode($faqJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
    <div class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-8">
        <header class="space-y-2">
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-brand-deep">{{ __('launch.legal.help_faq_title') }}</h1>
            <p class="text-sm text-navy/80">{{ $metaDesc }}</p>
        </header>

        <div class="space-y-4">
            @foreach ($faqs as $faq)
                <details open class="rounded-2xl bg-surface border border-border-warm p-5 space-y-2">
                    <summary class="font-serif text-lg font-bold text-brand-deep cursor-pointer">{{ $faq['q'] }}</summary>
                    <p class="text-sm sm:text-base text-navy/85 leading-relaxed pt-1">{{ $faq['a'] }}</p>
                </details>
            @endforeach
        </div>
    </div>
@endsection
