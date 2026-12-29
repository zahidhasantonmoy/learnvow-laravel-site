@extends('layouts.app', [
    'title' => __('catalog.home_title'),
    'metaDescription' => __('learnvow.meta_description'),
])

@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $premiumMonthlySetting = \App\Models\PlatformSetting::query()->where('key', 'premium_monthly_poisha')->value('value');
    $premiumMonthlyPoisha = (int) ($premiumMonthlySetting ?? config('learnvow.money.premium_monthly_poisha', 9900));
    $premiumMonthlyBdt = intdiv(max(0, $premiumMonthlyPoisha), 100);
    $premiumPriceDisplay = '৳'.\App\Support\BnNumeral::convert((string) $premiumMonthlyBdt);
    $guestRegisterUrl = url($localePrefix.'/login').'?redirect='.urlencode(request()->getRequestUri()).'&tab=register';
    $guestPublishUrl = url($localePrefix.'/publishing-guide');
@endphp

@section('content')
    {{-- Hero — Stitch LV-001 Quiet Daylight 12-col Grid (8-col Editorial + 4-col Periwinkle Premium Card) --}}
    <section class="border-b border-border-warm bg-gradient-to-b from-paper-alt to-paper">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 lg:py-14">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
                <div class="lg:col-span-8 rounded-2xl bg-surface border border-border-warm p-6 sm:p-8 lg:p-10 shadow-sm flex flex-col justify-between space-y-6">
                    <div class="space-y-4">
                        <p class="inline-flex items-center gap-2 rounded-full bg-brand-soft border border-brand/20 px-3.5 py-1 text-xs font-semibold text-brand-deep">
                            <span>{{ __('learnvow.hero.badge') }}</span>
                        </p>

                        <h1 class="font-serif text-3xl sm:text-4xl lg:text-5xl font-bold text-brand-deep leading-tight">
                            {{ __('learnvow.hero.title') }}
                        </h1>

                        <p class="text-base sm:text-lg text-navy/85 leading-relaxed max-w-2xl">
                            {{ \App\Support\BnNumeral::convert(__('learnvow.hero.subtitle')) }}
                        </p>
                    </div>

                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center gap-3">
                            <a href="{{ auth()->check() ? url($localePrefix . '/books?filter=subscription') : $guestRegisterUrl }}" class="min-h-12 px-6 inline-flex items-center justify-center rounded-full bg-cta hover:bg-cta-hover text-white font-semibold shadow-sm transition">
                                {{ \App\Support\BnNumeral::convert(__('learnvow.hero.cta_primary')) }}
                            </a>
                            <a href="{{ url($localePrefix . '/books?filter=free') }}" class="min-h-12 px-6 inline-flex items-center justify-center rounded-full border border-border-warm text-brand-deep bg-surface hover:bg-brand-soft font-semibold transition">
                                {{ __('learnvow.hero.cta_secondary') }}
                            </a>
                        </div>

                        <div class="flex flex-wrap pt-1 text-xs sm:text-sm text-navy/80" style="column-gap: 1.25rem; row-gap: 0.5rem;">
                            <span>✓ {{ __('learnvow.hero.trust_bkash') }}</span>
                            <span>✓ {{ __('learnvow.hero.trust_fonts') }}</span>
                            <span>✓ {{ __('learnvow.hero.trust_sync') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Right 4-col LearnVow Premium Periwinkle Accent Card --}}
                <aside class="lg:col-span-4 rounded-2xl border p-6 sm:p-7 shadow-sm flex flex-col justify-between space-y-5" style="background-color: #EEF0FB; border-color: rgba(91, 106, 208, 0.28);">
                    <div class="space-y-3">
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-bold" style="background-color: #5B6AD0; color: #FFFFFF;">
                            {{ $locale === 'bn' ? 'লার্নভাউ প্রিমিয়াম' : 'LearnVow Premium' }}
                        </span>

                        <div class="flex items-baseline gap-1.5 pt-1">
                            <span class="font-serif text-4xl font-bold text-navy">{{ $premiumPriceDisplay }}</span>
                            <span class="text-sm font-medium text-navy/75">{{ $locale === 'bn' ? '/মাস' : '/month' }}</span>
                        </div>

                        <p class="text-sm font-semibold" style="color: #3E4BB3;">
                            {{ \App\Support\BnNumeral::convert($locale === 'bn' ? '৭ দিনের ফ্রি ট্রায়াল — যেকোনো সময় বাতিল করুন' : '7-day free trial — cancel anytime') }}
                        </p>

                        <ul class="space-y-2 pt-2 text-sm text-navy/85">
                            <li class="flex items-start gap-2">
                                <span style="color: #5B6AD0;" aria-hidden="true">✓</span>
                                <span>{{ $locale === 'bn' ? 'হাজারো বাংলা ও ইংরেজি ই-বুক আনলিমিটেড পড়ুন' : 'Unlimited reading across Premium Bangla & English ebooks' }}</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span style="color: #5B6AD0;" aria-hidden="true">✓</span>
                                <span>{{ $locale === 'bn' ? 'সম্পূর্ণ বিজ্ঞাপনমুক্ত ও অফলাইন রিডার সিঙ্ক' : '100% ad-free experience with offline reader sync' }}</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <span style="color: #5B6AD0;" aria-hidden="true">✓</span>
                                <span>{{ $locale === 'bn' ? 'বিকাশ বা নগদে সহজ পেমেন্ট, লেখকরা পান ৮০% রয়্যালটি পুল' : 'Easy bKash/Nagad payment; 80% net pool supports authors' }}</span>
                            </li>
                        </ul>
                    </div>

                    <a href="{{ auth()->check() ? route('subscription.show') : $guestRegisterUrl }}" class="min-h-12 w-full px-5 inline-flex items-center justify-center rounded-full text-sm font-semibold text-white shadow-sm transition hover:opacity-95" style="background-color: #5B6AD0;">
                        {{ \App\Support\BnNumeral::convert($locale === 'bn' ? '৭ দিনের ফ্রি ট্রায়াল শুরু করুন →' : 'Start 7-Day Free Trial →') }}
                    </a>
                </aside>
            </div>
        </div>
    </section>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12 py-10">
        {{-- Active Hero Banners (Admin-scheduled home_hero slot) --}}
        @if (isset($banners) && $banners->isNotEmpty())
            <x-banner-strip :banners="$banners" placement="home_hero" />
        @endif

        {{-- Continue Reading Rail (Authenticated Readers — READER-008) --}}
        @if (isset($continueReading) && $continueReading->isNotEmpty())
            <section aria-labelledby="rail-continue-reading">
                <div class="flex items-end justify-between gap-4 mb-5">
                    <div>
                        <h2 id="rail-continue-reading" class="font-serif text-2xl font-bold text-brand-deep">
                            {{ $locale === 'bn' ? 'পড়া চালিয়ে যান' : 'Continue Reading' }}
                        </h2>
                        <p class="text-sm text-navy/75 mt-1">
                            {{ $locale === 'bn' ? 'যেখান থেকে শেষ করেছিলেন ঠিক সেখান থেকেই শুরু করুন।' : 'Pick up right where you left off across devices.' }}
                        </p>
                    </div>
                    <a href="{{ route('library.index') }}" class="min-h-12 px-3 inline-flex items-center text-sm font-semibold text-brand hover:underline shrink-0">
                        {{ $locale === 'bn' ? 'আমার লাইব্রেরি →' : 'My Library →' }}
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach ($continueReading as $prog)
                        @if ($prog->book)
                            <article class="rounded-2xl bg-surface border border-border-warm p-4 flex items-center justify-between gap-4 shadow-sm">
                                <div class="min-w-0">
                                    <h3 class="font-serif font-bold text-navy truncate" title="{{ $prog->book->title }}">{{ $prog->book->title }}</h3>
                                    <p class="text-xs text-navy/70 mt-0.5">
                                        @php
                                            $pctVal = round((float) $prog->percent);
                                            $chVal = (int) ($prog->chapter ?: 1);
                                        @endphp
                                        {{ \App\Support\BnNumeral::convert((string) $pctVal) }}% · {{ $locale === 'bn' ? 'অধ্যায় '.\App\Support\BnNumeral::convert((string) $chVal) : 'Ch. '.$chVal }}
                                    </p>
                                </div>
                                <a href="{{ route('reader.show', $prog->book->slug) }}" class="min-h-11 px-4 inline-flex items-center rounded-xl bg-brand hover:bg-brand-deep text-white text-xs font-semibold shrink-0">
                                    {{ $locale === 'bn' ? 'পড়ুন →' : 'Resume →' }}
                                </a>
                            </article>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        {{-- For You v1 Rail (Authenticated Readers, Rules-Based — No ML) --}}
        @if (\App\Support\FeatureFlag::enabled('reading_insights') && isset($forYou) && $forYou->isNotEmpty())
            <section aria-labelledby="rail-for-you">
                <div class="flex items-end justify-between gap-4 mb-5">
                    <div>
                        <h2 id="rail-for-you" class="font-serif text-2xl font-bold text-brand-deep">{{ __('engagement.insights.for_you_title') }}</h2>
                        <p class="text-sm text-navy/75 mt-1">{{ __('engagement.insights.for_you_sub') }}</p>
                    </div>
                    <a href="{{ route('reading-stats.index') }}" class="min-h-12 px-3 inline-flex items-center text-sm font-semibold text-brand hover:underline shrink-0">
                        {{ __('engagement.insights.title') }} →
                    </a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                    @foreach ($forYou as $book)
                        <x-book-card :book="$book" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Trending Now Rail --}}
        <section aria-labelledby="rail-trending">
            <div class="flex items-end justify-between gap-4 mb-5">
                <div>
                    <h2 id="rail-trending" class="font-serif text-2xl font-bold text-brand-deep">{{ __('catalog.rails.trending') }}</h2>
                    <p class="text-sm text-navy/75 mt-1">{{ __('catalog.rails.trending_sub') }}</p>
                </div>
                <a href="{{ url($localePrefix . '/books?sort=popularity') }}" class="min-h-12 px-3 inline-flex items-center text-sm font-semibold text-brand hover:underline shrink-0">
                    {{ __('catalog.rails.view_all') }} →
                </a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                @foreach ($trending as $book)
                    <x-book-card :book="$book" />
                @endforeach
            </div>
        </section>

        {{-- New This Week Rail --}}
        <section aria-labelledby="rail-new">
            <div class="flex items-end justify-between gap-4 mb-5">
                <div>
                    <h2 id="rail-new" class="font-serif text-2xl font-bold text-brand-deep">{{ __('catalog.rails.new_this_week') }}</h2>
                    <p class="text-sm text-navy/75 mt-1">{{ __('catalog.rails.new_this_week_sub') }}</p>
                </div>
                <a href="{{ url($localePrefix . '/books?sort=newest') }}" class="min-h-12 px-3 inline-flex items-center text-sm font-semibold text-brand hover:underline shrink-0">
                    {{ __('catalog.rails.view_all') }} →
                </a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                @foreach ($newThisWeek as $book)
                    <x-book-card :book="$book" />
                @endforeach
            </div>
        </section>

        {{-- Bestsellers Rail (shown only when paid books exist) --}}
        @if ($bestsellers->isNotEmpty())
            <section aria-labelledby="rail-bestsellers">
                <div class="flex items-end justify-between gap-4 mb-5">
                    <div>
                        <h2 id="rail-bestsellers" class="font-serif text-2xl font-bold text-brand-deep">{{ __('catalog.rails.bestsellers') }}</h2>
                        <p class="text-sm text-navy/75 mt-1">{{ __('catalog.rails.bestsellers_sub') }}</p>
                    </div>
                    <a href="{{ url($localePrefix . '/books?filter=paid&sort=popularity') }}" class="min-h-12 px-3 inline-flex items-center text-sm font-semibold text-brand hover:underline shrink-0">
                        {{ __('catalog.rails.view_all') }} →
                    </a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                    @foreach ($bestsellers as $book)
                        <x-book-card :book="$book" />
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Free Books & Public-Domain Classics Rail --}}
        <section aria-labelledby="rail-free" class="rounded-3xl bg-paper-alt border border-border-warm p-5 sm:p-8">
            <div class="flex items-end justify-between gap-4 mb-5">
                <div>
                    <h2 id="rail-free" class="font-serif text-2xl font-bold text-brand-deep">{{ __('catalog.rails.free_books') }}</h2>
                    <p class="text-sm text-navy/75 mt-1">{{ \App\Support\BnNumeral::convert(__('catalog.rails.free_books_sub')) }}</p>
                </div>
                <a href="{{ url($localePrefix . '/books?filter=free') }}" class="min-h-12 px-3 inline-flex items-center text-sm font-semibold text-brand hover:underline shrink-0">
                    {{ __('catalog.rails.view_all') }} →
                </a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                @foreach ($freeBooks as $book)
                    <x-book-card :book="$book" />
                @endforeach
            </div>
        </section>

        {{-- Active Mid-Page Banners (Admin-scheduled home_mid slot) --}}
        @if (isset($midBanners) && $midBanners->isNotEmpty())
            <x-banner-strip :banners="$midBanners" placement="home_mid" />
        @endif

        {{-- Categories Grid --}}
        <section aria-labelledby="rail-categories">
            <h2 id="rail-categories" class="font-serif text-2xl font-bold text-brand-deep mb-5">{{ __('catalog.rails.categories') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach ($categories as $category)
                    @php
                        $catName = $locale === 'bn' ? $category->name : $category->name_en;
                        $catDesc = $locale === 'bn' ? ($category->description ?: $category->description_en) : ($category->description_en ?: $category->description);
                    @endphp
                    <a href="{{ url($localePrefix . '/categories/' . $category->slug) }}" class="rounded-2xl bg-surface border border-border-warm p-5 hover:border-brand transition flex flex-col justify-between gap-2 shadow-xs">
                        <div class="flex items-center justify-between gap-2">
                            <h3 class="font-serif font-bold text-lg text-brand-deep">{{ $catName }}</h3>
                            <span class="px-2.5 py-0.5 rounded-full bg-brand-soft text-brand-deep text-xs font-semibold">
                                {{ \App\Support\BnNumeral::convert($category->published_books_count) }}
                            </span>
                        </div>
                        @if ($catDesc)
                            <p class="text-sm text-navy/75 line-clamp-2">{{ $catDesc }}</p>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Premium & Author Dual Callout --}}
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-3xl bg-brand-deep text-paper p-6 sm:p-8 flex flex-col justify-between gap-5">
                <div class="space-y-2">
                    <h2 class="font-serif text-2xl font-bold">{{ \App\Support\BnNumeral::convert(__('learnvow.sections.premium_title')) }}</h2>
                    <p class="text-sm sm:text-base text-paper/85">{{ \App\Support\BnNumeral::convert(__('learnvow.sections.premium_subtitle')) }}</p>
                </div>
                <div>
                    <a href="{{ auth()->check() ? url($localePrefix . '/books?filter=subscription') : $guestRegisterUrl }}" class="min-h-12 px-6 inline-flex items-center rounded-xl bg-cta hover:bg-cta-hover text-white font-semibold transition">
                        {{ \App\Support\BnNumeral::convert(__('learnvow.hero.cta_primary')) }}
                    </a>
                </div>
            </div>

            <div class="rounded-3xl bg-surface border border-border-warm p-6 sm:p-8 flex flex-col justify-between gap-5">
                <div class="space-y-2">
                    <h2 class="font-serif text-2xl font-bold text-navy">{{ __('learnvow.sections.author_title') }}</h2>
                    <p class="text-sm sm:text-base text-navy/80">{{ \App\Support\BnNumeral::convert(__('learnvow.sections.author_subtitle')) }}</p>
                </div>
                <div>
                    <a href="{{ auth()->check() ? route('author.apply') : $guestPublishUrl }}" class="min-h-12 px-6 inline-flex items-center rounded-xl bg-brand hover:bg-brand-deep text-white font-semibold transition">
                        {{ __('learnvow.sections.author_cta') }}
                    </a>
                </div>
            </div>
        </section>
    </div>
@endsection
