@php
    $locale = app()->getLocale();
    $prefix = '/'.$locale;
@endphp

@extends('layouts.app', [
    'title' => ($locale === 'bn' ? 'ব্লগ ও রিডিং গাইড' : 'Blog & Reading Guides').' | '.__('learnvow.brand'),
    'metaDescription' => $locale === 'bn'
        ? 'বাংলা ইবুক, অডিওবুক, লেখক রয়্যালটি ও পাঠ্যাভ্যাস নিয়ে LearnVow-এর অফিসিয়াল গাইড ও প্রবন্ধ।'
        : 'Official guides and articles from LearnVow on Bengali ebooks, audiobooks, 80% author royalties, and reading habits.',
])

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-10 space-y-8">
        <div class="space-y-2">
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-brand-deep">
                {{ $locale === 'bn' ? 'LearnVow ব্লগ ও গাইড' : 'LearnVow Blog & Guides' }}
            </h1>
            <p class="text-sm sm:text-base text-navy/80">
                {{ $locale === 'bn'
                    ? 'পাঠক ও লেখকদের জন্য বাংলাদেশের ডিজিটাল প্রকাশনা, অফলাইন রিডিং এবং রয়্যালটি গাইড।'
                    : 'Guides for readers and authors on digital publishing, offline Bengali reading, and transparent royalties in Bangladesh.' }}
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @foreach ($articles as $article)
                <article class="rounded-2xl bg-surface border border-border-warm p-6 flex flex-col justify-between gap-4 shadow-sm">
                    <div class="space-y-2">
                        <p class="text-xs font-bold uppercase text-brand">{{ $article['category'] }} · {{ $article['published_at'] }}</p>
                        <h2 class="font-serif text-xl font-bold text-navy">
                            <a href="{{ url($prefix.'/blog/'.$article['slug']) }}" class="hover:text-brand-deep hover:underline">
                                {{ $article['title'] }}
                            </a>
                        </h2>
                        <p class="text-sm text-navy/80 leading-relaxed">{{ $article['excerpt'] }}</p>
                    </div>
                    <a href="{{ url($prefix.'/blog/'.$article['slug']) }}" class="text-sm font-semibold text-brand hover:underline">
                        {{ $locale === 'bn' ? 'সম্পূর্ণ পড়ুন →' : 'Read article →' }}
                    </a>
                </article>
            @endforeach
        </div>
    </div>
@endsection
