@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $canonical = url($localePrefix . '/legal/' . $slug);
    $pageTitle = $document['title'] . ' | ' . __('learnvow.brand');
    $updatedDisplay = \App\Support\BnNumeral::convert((string) $document['updated']);
    $policyLinks = [
        ['slug' => 'privacy', 'url' => url($localePrefix . '/legal/privacy'), 'label' => $locale === 'bn' ? 'গোপনীয়তা নীতি' : 'Privacy Policy'],
        ['slug' => 'terms', 'url' => url($localePrefix . '/legal/terms'), 'label' => $locale === 'bn' ? 'ব্যবহারের শর্তাবলি' : 'Terms of Service'],
        ['slug' => 'refund', 'url' => url($localePrefix . '/legal/refund'), 'label' => $locale === 'bn' ? '৭ দিনের রিফান্ড নীতি' : '7-Day Refund Policy'],
        ['slug' => 'copyright', 'url' => url($localePrefix . '/legal/copyright'), 'label' => $locale === 'bn' ? 'কপিরাইট ও টেকডাউন' : 'Copyright & Takedown'],
        ['slug' => 'royalty', 'url' => url($localePrefix . '/royalty-policy'), 'label' => $locale === 'bn' ? '৮০% লেখক রয়্যালটি নীতি' : '80% Author Royalty Policy'],
        ['slug' => 'publishing', 'url' => url($localePrefix . '/publishing-guide'), 'label' => $locale === 'bn' ? 'প্রকাশনা গাইড' : 'Publishing Guide'],
    ];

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
    <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <aside class="lg:col-span-3 lg:sticky lg:top-24 rounded-2xl bg-surface border border-border-warm p-4 space-y-1">
            <p class="px-3 py-1.5 text-xs font-bold uppercase tracking-wider text-navy/60">
                {{ $locale === 'bn' ? 'নীতিমালা ও গাইড' : 'Policies & Guides' }}
            </p>
            <nav aria-label="{{ $locale === 'bn' ? 'নীতিমালা নেভিগেশন' : 'Policy navigation' }}" class="space-y-1">
                @foreach ($policyLinks as $item)
                    @php
                        $isActive = request()->fullUrlIs($item['url']) || $slug === $item['slug'];
                    @endphp
                    <a
                        href="{{ $item['url'] }}"
                        class="min-h-11 px-3 flex items-center rounded-xl text-sm font-medium transition {{ $isActive ? 'bg-brand-soft text-brand-deep font-semibold' : 'text-navy/80 hover:bg-paper-alt hover:text-brand-deep' }}"
                    >
                        {{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
        </aside>

        <article class="lg:col-span-9 space-y-6">
            <header class="rounded-2xl bg-surface border border-border-warm p-6 sm:p-8 space-y-2">
                <p class="text-xs font-bold uppercase tracking-wider text-brand">
                    {{ $locale === 'bn' ? 'লার্নভাউ নীতিমালা · হালনাগাদ ' . $updatedDisplay : 'LearnVow Policy · Updated ' . $updatedDisplay }}
                </p>
                <h1 class="font-serif text-3xl sm:text-4xl font-bold text-brand-deep">{{ $document['title'] }}</h1>
                <p class="text-sm sm:text-base text-navy/80">{{ $document['meta'] }}</p>
            </header>

            <div class="space-y-4">
                @foreach ($document['sections'] as $section)
                    <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-2">
                        <h2 class="font-serif text-xl font-bold text-brand-deep">{{ $section['heading'] }}</h2>
                        <p class="text-sm sm:text-base text-navy/90 leading-relaxed">{{ $section['body'] }}</p>
                    </section>
                @endforeach
            </div>
        </article>
    </div>
@endsection
