@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $canonical = url($localePrefix . '/help');
    $pageTitle = __('launch.legal.help_faq_title') . ' | ' . __('learnvow.brand');
    $metaDesc = $locale === 'bn'
        ? 'লার্নভাউ পেমেন্ট (বিকাশ/নগদ), লার্নভাউ প্রিমিয়াম, ৭ দিনের রিফান্ড, লেখক রয়্যালটি ও প্রিন্ট সংক্রান্ত সাধারণ প্রশ্নের উত্তর।'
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
    <script type="application/ld+json">{!! json_encode($faqJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    <div
        x-data="{ q: '' }"
        class="max-w-4xl mx-auto px-4 sm:px-6 py-10 space-y-8"
    >
        <header class="rounded-2xl bg-paper-alt border border-border-warm p-6 sm:p-8 space-y-4">
            <div class="space-y-1.5">
                <h1 class="font-serif text-3xl sm:text-4xl font-bold text-brand-deep">{{ __('launch.legal.help_faq_title') }}</h1>
                <p class="text-sm sm:text-base text-navy/80 max-w-2xl">{{ $metaDesc }}</p>
            </div>

            <div class="max-w-xl">
                <label for="faq-search" class="sr-only">{{ $locale === 'bn' ? 'প্রশ্ন খুঁজুন' : 'Search FAQs' }}</label>
                <input
                    id="faq-search"
                    type="search"
                    x-model="q"
                    placeholder="{{ $locale === 'bn' ? 'বিকাশ TrxID, প্রিমিয়াম, অফলাইন রিডার, প্রিন্ট…' : 'Search bKash TrxID, Premium, offline reader, print…' }}"
                    class="w-full min-h-12 px-4 rounded-full border border-border-warm bg-surface text-sm text-navy focus:outline-none focus:ring-2 focus:ring-brand"
                >
            </div>
        </header>

        <div class="space-y-3">
            @foreach ($faqs as $faq)
                <details
                    open
                    data-faq-text="{{ \Illuminate\Support\Str::lower($faq['q'] . ' ' . $faq['a']) }}"
                    x-show="q.trim() === '' || $el.dataset.faqText.includes(q.trim().toLowerCase())"
                    class="rounded-2xl bg-surface border border-border-warm p-5 space-y-2 shadow-xs"
                >
                    <summary class="font-serif text-lg font-bold text-brand-deep cursor-pointer min-h-12 flex items-center">{{ $faq['q'] }}</summary>
                    <p class="text-sm sm:text-base text-navy/85 leading-relaxed pt-1">{{ $faq['a'] }}</p>
                </details>
            @endforeach
        </div>

        <section class="rounded-2xl bg-surface border border-border-warm p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-serif text-lg font-bold text-brand-deep">
                    {{ $locale === 'bn' ? 'আরও সাহায্য দরকার?' : 'Still need help?' }}
                </h2>
                <p class="text-sm text-navy/75 mt-1">
                    {{ $locale === 'bn'
                        ? 'আপনার অর্ডার, TrxID বা অ্যাকাউন্ট সংক্রান্ত সমস্যার জন্য সাপোর্ট টিকেট খুলুন।'
                        : 'Open a support ticket for order, TrxID, or account assistance.' }}
                </p>
            </div>
            <a href="{{ url($localePrefix . '/support') }}" class="min-h-12 px-5 inline-flex items-center rounded-full bg-brand hover:bg-brand-deep text-white text-sm font-semibold transition">
                {{ $locale === 'bn' ? 'সাপোর্ট টিকেট খুলুন →' : 'Open a Support Ticket →' }}
            </a>
        </section>
    </div>
@endsection
