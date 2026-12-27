@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $primaryTitle = $locale === 'bn' ? $book->title : ($book->title_en ?: $book->title);
    $authorName = $locale === 'bn'
        ? ($book->author?->pen_name ?? '')
        : ($book->author?->pen_name_en ?: ($book->author?->pen_name ?? ''));
    $bookUrl = url($localePrefix . '/books/' . $book->slug);
    $canonical = url($localePrefix . '/books/' . $book->slug . '/license');
    $pageTitle = ($locale === 'bn' ? 'লাইসেন্স ও কপিরাইট: ' : 'License & Copyright: ') . $primaryTitle . ' | ' . __('learnvow.brand');
    $metaDesc = ($locale === 'bn'
        ? $primaryTitle . ' বইয়ের কপিরাইট স্ট্যাটাস, বাংলাদেশ ও আন্তর্জাতিক লাইসেন্স যাচাই তথ্য।'
        : 'Copyright status, Bangladesh & international licensing verification for ' . $primaryTitle . ' on LearnVow.');

    $translateLicenseValue = static function (?string $value) use ($locale): string {
        $text = (string) ($value ?? '');
        if ($text === '') {
            return '';
        }
        $bnToEn = [
            'LearnVow-এ ব্যবহার করা যাবে — Public Domain (DRM-Free)' => 'Approved for LearnVow — Public Domain (DRM-Free)',
            'অনুমোদিত' => 'Allowed',
            'অনুমোদিত নয় (ব্যক্তিগত পাঠের জন্য)' => 'Not allowed (personal reading only)',
            'অনুমোদিত নয়' => 'Not allowed',
            'না' => 'No',
            'হ্যাঁ' => 'Yes',
        ];
        $enToBn = [
            'Public Domain' => 'পাবলিক ডোমেইন',
            'Free Licensed Edition' => 'ফ্রি লাইসেন্সড সংস্করণ',
            'All Rights Reserved (Licensed on LearnVow)' => 'সর্বস্বত্ব সংরক্ষিত (লার্নভাউ-এ লাইসেন্সকৃত)',
            'Tier 1' => 'টিয়ার ১',
            'Standard' => 'স্ট্যান্ডার্ড',
            'Licensed for digital reading on LearnVow' => 'লার্নভাউ-এ ডিজিটাল পাঠের জন্য লাইসেন্সকৃত',
            'Public Domain in Bangladesh' => 'বাংলাদেশে পাবলিক ডোমেইন',
            'Copyright protected in Bangladesh' => 'বাংলাদেশে কপিরাইট দ্বারা সুরক্ষিত',
            'Public Domain internationally' => 'আন্তর্জাতিকভাবে পাবলিক ডোমেইন',
            'Copyright protected internationally' => 'আন্তর্জাতিকভাবে কপিরাইট দ্বারা সুরক্ষিত',
            'Public Domain under Bangladesh Copyright Act 2023 (life + 60 years).' => 'বাংলাদেশ কপিরাইট আইন ২০২৩ অনুযায়ী পাবলিক ডোমেইন (জীবনকাল + ৬০ বছর)।',
            'Copyright protected by the author/publisher. Licensed exclusively for authorized LearnVow readers.' => 'লেখক/প্রকাশক কর্তৃক কপিরাইট সুরক্ষিত। কেবল অনুমোদিত লার্নভাউ পাঠকদের জন্য লাইসেন্সকৃত।',
            'Public Domain — no attribution legally required; crediting the author is customary.' => 'পাবলিক ডোমেইন — আইনি বাধ্যবাধকতা না থাকলেও লেখকের কৃতিত্ব উল্লেখ করা প্রচলিত রীতি।',
            'Author attribution required.' => 'লেখকের কৃতিত্ব উল্লেখ করা বাধ্যতামূলক।',
        ];
        return $locale === 'bn' ? ($enToBn[$text] ?? $text) : ($bnToEn[$text] ?? $text);
    };

    $breadcrumbJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('catalog.breadcrumbs.home'), 'item' => url($localePrefix)],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $primaryTitle, 'item' => $bookUrl],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $locale === 'bn' ? 'লাইসেন্স ও কপিরাইট' : 'License & Copyright', 'item' => $canonical],
        ],
    ];
@endphp

@extends('layouts.app', [
    'title' => $pageTitle,
    'metaDescription' => $metaDesc,
    'canonical' => $canonical,
])

@push('jsonld')
    <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        {{-- Breadcrumb --}}
        <nav aria-label="Breadcrumb" class="lv-taplist text-xs text-navy/70 flex flex-wrap items-center gap-1.5">
            <a href="{{ url($localePrefix) }}" class="hover:text-brand hover:underline">{{ __('catalog.breadcrumbs.home') }}</a>
            <span aria-hidden="true">/</span>
            <a href="{{ $bookUrl }}" class="hover:text-brand hover:underline">{{ $primaryTitle }}</a>
            <span aria-hidden="true">/</span>
            <span class="font-semibold text-navy">{{ $locale === 'bn' ? 'লাইসেন্স ও কপিরাইট' : 'License & Copyright' }}</span>
        </nav>

        {{-- Header Card --}}
        <header class="rounded-2xl bg-surface border border-border-warm p-6 sm:p-8 space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-brand-soft text-brand-deep">
                    {{ $translateLicenseValue($license['license_type']) }}
                </span>
                @if (! empty($license['tier']))
                    <span class="px-3 py-1 rounded-full text-xs font-semibold bg-paper-alt border border-border-warm text-navy">
                        {{ $translateLicenseValue($license['tier']) }}
                    </span>
                @endif
                @if ($book->is_public_domain || $book->is_free)
                    <span class="px-3 py-1 rounded-full text-xs font-semibold border" style="background-color: #EEF0FB; border-color: rgba(91, 106, 208, 0.3); color: #3E4BB3;">
                        {{ __('drm.drm_free_badge') }}
                    </span>
                @endif
            </div>

            <div>
                <h1 class="font-serif text-2xl sm:text-3xl font-bold text-brand-deep">
                    {{ $locale === 'bn' ? 'লাইসেন্স ও কপিরাইট তথ্য' : 'License & Copyright Information' }}
                </h1>
                <p class="text-base font-serif text-navy mt-1">
                    <a href="{{ $bookUrl }}" class="hover:text-brand hover:underline font-semibold">{{ $primaryTitle }}</a>
                    @if ($authorName)
                        <span class="text-navy/70"> — {{ $authorName }}</span>
                    @endif
                </p>
            </div>

            @if (! empty($license['decision']))
                <div class="rounded-xl bg-brand-soft/60 border border-brand/25 px-4 py-3 text-sm font-semibold text-brand-deep">
                    {{ $translateLicenseValue($license['decision']) }}
                </div>
            @endif
        </header>

        <section class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="rounded-2xl bg-surface border border-border-warm p-5 space-y-2">
                <h2 class="text-xs font-bold uppercase tracking-wider text-brand-deep">
                    {{ $locale === 'bn' ? 'বাংলাদেশে কপিরাইট অবস্থা' : 'Bangladesh Copyright Status' }}
                </h2>
                <p class="text-sm text-navy/90 leading-relaxed">{{ $translateLicenseValue($license['bd_status']) }}</p>
            </div>

            <div class="rounded-2xl bg-surface border border-border-warm p-5 space-y-2">
                <h2 class="text-xs font-bold uppercase tracking-wider text-brand-deep">
                    {{ $locale === 'bn' ? 'আন্তর্জাতিক কপিরাইট অবস্থা' : 'International Copyright Status' }}
                </h2>
                <p class="text-sm text-navy/90 leading-relaxed">{{ $translateLicenseValue($license['intl_status']) }}</p>
            </div>
        </section>

        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            <h2 class="font-serif text-xl font-bold text-brand-deep">
                {{ $locale === 'bn' ? 'ব্যবহারের শর্তাবলি ও অনুমতি' : 'Permissions & Usage Terms' }}
            </h2>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="rounded-xl bg-paper-alt border border-border-warm p-4">
                    <dt class="text-xs font-semibold uppercase text-navy/65">{{ $locale === 'bn' ? 'বাণিজ্যিক ব্যবহার' : 'Commercial Use' }}</dt>
                    <dd class="font-semibold text-navy mt-1">{{ $translateLicenseValue($license['commercial_use']) }}</dd>
                </div>
                <div class="rounded-xl bg-paper-alt border border-border-warm p-4">
                    <dt class="text-xs font-semibold uppercase text-navy/65">{{ $locale === 'bn' ? 'পরিবর্তন (ডেরিভেটিভ)' : 'Derivative Works' }}</dt>
                    <dd class="font-semibold text-navy mt-1">{{ $translateLicenseValue($license['derivative']) }}</dd>
                </div>
                <div class="rounded-xl bg-paper-alt border border-border-warm p-4">
                    <dt class="text-xs font-semibold uppercase text-navy/65">{{ $locale === 'bn' ? 'শেয়ারঅ্যালাইক শর্ত' : 'ShareAlike Required' }}</dt>
                    <dd class="font-semibold text-navy mt-1">{{ $translateLicenseValue($license['share_alike']) }}</dd>
                </div>
                <div class="rounded-xl bg-paper-alt border border-border-warm p-4">
                    <dt class="text-xs font-semibold uppercase text-navy/65">{{ $locale === 'bn' ? 'কৃতিত্ব উল্লেখ' : 'Attribution' }}</dt>
                    <dd class="font-semibold text-navy mt-1">{{ $translateLicenseValue($license['attribution']) }}</dd>
                </div>
            </dl>

            @if (! empty($license['copyright_status']))
                <p class="text-sm text-navy/85 leading-relaxed pt-2 border-t border-border-warm">
                    {{ $translateLicenseValue($license['copyright_status']) }}
                </p>
            @endif
        </section>

        {{-- Edition, Source & Verification Notes --}}
        <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            <h2 class="font-serif text-xl font-bold text-brand-deep">
                {{ $locale === 'bn' ? 'সংস্করণ, উৎস ও যাচাই নোট' : 'Edition, Source & Verification Notes' }}
            </h2>

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm text-navy/85">
                @if (! empty($license['publisher']))
                    <div>
                        <dt class="text-xs font-semibold text-navy/60">{{ $locale === 'bn' ? 'প্রকাশক' : 'Publisher' }}</dt>
                        <dd>{{ $license['publisher'] }}</dd>
                    </div>
                @endif
                @if (! empty($license['published_year']))
                    <div>
                        <dt class="text-xs font-semibold text-navy/60">{{ $locale === 'bn' ? 'প্রকাশনার সাল' : 'Publication Year' }}</dt>
                        <dd>{{ \App\Support\BnNumeral::convert($license['published_year']) }}</dd>
                    </div>
                @endif
                @if (! empty($license['edition']))
                    <div>
                        <dt class="text-xs font-semibold text-navy/60">{{ $locale === 'bn' ? 'সংস্করণ' : 'Edition' }}</dt>
                        <dd>{{ $license['edition'] }}</dd>
                    </div>
                @endif
                @if (! empty($license['source_name']))
                    <div>
                        <dt class="text-xs font-semibold text-navy/60">{{ $locale === 'bn' ? 'উৎস' : 'Source' }}</dt>
                        <dd>{{ $license['source_name'] }}</dd>
                    </div>
                @endif
                @if (! empty($license['source_url']) && filter_var($license['source_url'], FILTER_VALIDATE_URL))
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-semibold text-navy/60">{{ $locale === 'bn' ? 'মূল ওয়েবসাইটের লিংক' : 'Original Source URL' }}</dt>
                        <dd>
                            <a href="{{ $license['source_url'] }}" target="_blank" rel="noopener noreferrer" class="text-brand font-semibold hover:underline break-all">
                                {{ $license['source_url'] }}
                            </a>
                        </dd>
                    </div>
                @endif
            </dl>

            @if (! empty($license['verification_notes']))
                <div class="rounded-xl bg-paper-alt border border-border-warm p-4 space-y-1">
                    <p class="text-xs font-bold uppercase text-brand-deep">
                        {{ $locale === 'bn' ? 'যাচাই নোট' : 'Verification Notes' }}
                        @if (! empty($license['verified_at']))
                            <span class="font-normal text-navy/65">({{ $license['verified_at'] }})</span>
                        @endif
                    </p>
                    <p class="text-xs sm:text-sm text-navy/85 leading-relaxed">{{ $license['verification_notes'] }}</p>
                </div>
            @endif

            @if (! empty($license['notes']))
                <p class="text-xs text-navy/75">{{ $license['notes'] }}</p>
            @endif
        </section>

        {{-- Copyright Notice / 48h Takedown CTA --}}
        <footer class="rounded-2xl bg-paper-alt border border-border-warm p-6 flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <p class="text-sm font-semibold text-brand-deep">
                    {{ $locale === 'bn' ? 'কপিরাইট সংক্রান্ত কোনো আপত্তি আছে?' : 'Have a copyright concern or takedown request?' }}
                </p>
                <p class="text-xs text-navy/75">
                    {{ $locale === 'bn' ? 'আমরা ৪৮ ঘণ্টার মধ্যে প্রতিটি কপিরাইট রিপোর্ট যাচাই ও ব্যবস্থা নিই।' : 'We review and act on all copyright takedown notices within 48 hours.' }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ $bookUrl }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface hover:bg-surface-muted text-xs font-semibold text-navy">
                    ← {{ $locale === 'bn' ? 'বইয়ের পাতায় ফিরুন' : 'Back to Book' }}
                </a>
                <a href="{{ url($localePrefix . '/legal/copyright') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl bg-brand hover:bg-brand-deep text-white text-xs font-semibold">
                    {{ $locale === 'bn' ? 'কপিরাইট নীতিমালা ও রিপোর্ট' : 'Copyright Policy & Report' }}
                </a>
            </div>
        </footer>
    </div>
@endsection
