@php
    $locale = app()->getLocale();
    $prefix = '/' . $locale;
    $articleList = array_values($articles);
    $featured = $articleList[0] ?? null;
    $remaining = array_slice($articleList, 1);
    $categories = array_values(array_unique(array_map(fn ($a) => (string) ($a['category'] ?? ''), $articleList)));
@endphp

@extends('layouts.app', [
    'title' => ($locale === 'bn' ? 'ব্লগ ও রিডিং গাইড' : 'Blog & Reading Guides') . ' | ' . __('learnvow.brand'),
    'metaDescription' => $locale === 'bn'
        ? 'বাংলা ইবুক, অডিওবুক, লেখক রয়্যালটি ও পাঠ্যাভ্যাস নিয়ে লার্নভাউ-এর অফিসিয়াল গাইড ও প্রবন্ধ।'
        : 'Official guides and articles from LearnVow on Bengali ebooks, audiobooks, 80% author royalties, and reading habits.',
])

@section('content')
    <div x-data="{ topic: 'all' }" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <div class="space-y-4">
            <div class="space-y-1.5">
                <h1 class="font-serif text-3xl sm:text-4xl font-bold text-brand-deep">
                    {{ $locale === 'bn' ? 'লার্নভাউ ব্লগ ও গাইড' : 'LearnVow Journal & Guides' }}
                </h1>
                <p class="text-sm sm:text-base text-navy/80 max-w-2xl">
                    {{ $locale === 'bn'
                        ? 'পাঠক ও লেখকদের জন্য বাংলাদেশের ডিজিটাল প্রকাশনা, অফলাইন রিডিং এবং রয়্যালটি গাইড।'
                        : 'Guides for readers and authors on digital publishing, offline Bengali reading, and transparent royalties in Bangladesh.' }}
                </p>
            </div>

            @if (count($categories) > 1)
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        @click="topic = 'all'"
                        :class="topic === 'all' ? 'bg-brand text-white border-brand' : 'bg-surface text-navy border-border-warm hover:bg-paper-alt'"
                        class="min-h-10 px-4 rounded-full border text-xs sm:text-sm font-semibold transition cursor-pointer"
                    >
                        {{ $locale === 'bn' ? 'সব বিষয়' : 'All Topics' }}
                    </button>
                    @foreach ($categories as $cat)
                        <button
                            type="button"
                            @click="topic = @js($cat)"
                            :class="topic === @js($cat) ? 'bg-brand text-white border-brand' : 'bg-surface text-navy border-border-warm hover:bg-paper-alt'"
                            class="min-h-10 px-4 rounded-full border text-xs sm:text-sm font-semibold transition cursor-pointer"
                        >
                            {{ $cat }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($featured)
            <article
                x-show="topic === 'all' || topic === @js($featured['category'])"
                class="rounded-2xl bg-surface border border-border-warm p-6 sm:p-8 lg:p-10 shadow-xs space-y-4"
            >
                <div class="flex flex-wrap items-center gap-2 text-xs font-bold uppercase text-brand">
                    <span class="px-2.5 py-1 rounded-full bg-brand-soft text-brand-deep">{{ $featured['category'] }}</span>
                    <span class="text-navy/60 font-medium normal-case">{{ \App\Support\BnNumeral::convert((string) $featured['published_at']) }}</span>
                </div>
                <h2 class="font-serif text-2xl sm:text-3xl font-bold text-navy leading-snug">
                    <a href="{{ url($prefix . '/blog/' . $featured['slug']) }}" class="hover:text-brand-deep hover:underline">
                        {{ $featured['title'] }}
                    </a>
                </h2>
                <p class="text-sm sm:text-base text-navy/80 leading-relaxed max-w-3xl">{{ $featured['excerpt'] }}</p>
                <a href="{{ url($prefix . '/blog/' . $featured['slug']) }}" class="min-h-11 px-5 inline-flex items-center rounded-full bg-brand hover:bg-brand-deep text-white text-sm font-semibold transition">
                    {{ $locale === 'bn' ? 'সম্পূর্ণ পড়ুন →' : 'Read featured article →' }}
                </a>
            </article>
        @endif

        @if (! empty($remaining))
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($remaining as $article)
                    <article
                        x-show="topic === 'all' || topic === @js($article['category'])"
                        class="rounded-2xl bg-surface border border-border-warm p-6 flex flex-col justify-between gap-4 shadow-xs"
                    >
                        <div class="space-y-2.5">
                            <p class="text-xs font-bold uppercase text-brand">
                                {{ $article['category'] }} · <span class="font-medium normal-case text-navy/65">{{ \App\Support\BnNumeral::convert((string) $article['published_at']) }}</span>
                            </p>
                            <h2 class="font-serif text-xl font-bold text-navy leading-snug">
                                <a href="{{ url($prefix . '/blog/' . $article['slug']) }}" class="hover:text-brand-deep hover:underline">
                                    {{ $article['title'] }}
                                </a>
                            </h2>
                            <p class="text-sm text-navy/80 leading-relaxed">{{ $article['excerpt'] }}</p>
                        </div>
                        <a href="{{ url($prefix . '/blog/' . $article['slug']) }}" class="min-h-10 inline-flex items-center text-sm font-semibold text-brand hover:underline">
                            {{ $locale === 'bn' ? 'সম্পূর্ণ পড়ুন →' : 'Read article →' }}
                        </a>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
