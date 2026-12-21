@php
    $locale = app()->getLocale();
@endphp

@extends('layouts.app', [
    'title' => ($locale === 'bn' ? 'আমার লাইব্রেরি' : 'My Library').' | '.__('learnvow.brand'),
    'noIndex' => true,
])

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-serif text-3xl font-bold text-brand-deep">
                    {{ $locale === 'bn' ? 'আমার লাইব্রেরি' : 'My Library' }}
                </h1>
                <p class="text-sm text-navy/75 mt-1">
                    {{ $locale === 'bn'
                        ? 'আপনার কেনা বই, প্রিমিয়াম পড়া ও সর্বশেষ পড়ার অগ্রগতি এখানে সংরক্ষিত থাকে।'
                        : 'Your owned books, active LearnVow Premium reads, and synced reading progress.' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('wishlist.index') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface text-sm font-semibold text-navy hover:bg-paper-alt transition-colors">{{ $locale === 'bn' ? 'উইশলিস্ট' : 'Wishlist' }}</a>
                <a href="{{ route('collections.index') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface text-sm font-semibold text-navy hover:bg-paper-alt transition-colors">{{ $locale === 'bn' ? 'কালেকশন' : 'Collections' }}</a>
                <a href="{{ url('/'.$locale.'/books') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl bg-cta text-white text-sm font-semibold hover:bg-cta-hover transition-colors">{{ $locale === 'bn' ? 'বই দেখুন' : 'Browse Books' }}</a>
            </div>
        </div>

        @if ($entitlements->isEmpty())
            <div class="rounded-2xl bg-surface border border-border-warm p-8 text-center space-y-3">
                <p class="text-base font-semibold text-navy">
                    {{ $locale === 'bn' ? 'আপনার লাইব্রেরিতে এখনো কোনো বই নেই।' : 'Your library is empty right now.' }}
                </p>
                <p class="text-sm text-navy/75">
                    {{ $locale === 'bn' ? 'ফ্রি ক্লাসিক বই পড়ুন অথবা ক্যাটালগ থেকে আপনার পছন্দের বই বেছে নিন।' : 'Explore free classics or browse the catalogue to start reading.' }}
                </p>
                <a href="{{ url('/'.$locale.'/books?filter=free') }}" class="min-h-12 px-6 inline-flex items-center rounded-xl bg-brand text-white text-sm font-semibold">
                    {{ $locale === 'bn' ? 'ফ্রি বই দেখুন' : 'Browse Free Books' }}
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach ($entitlements as $entry)
                    @if ($entry->book)
                        @php
                            $prog = $progressByBook->get($entry->book->id);
                            $pct = $prog ? round((float) $prog->progress_percent) : 0;
                        @endphp
                        <article class="rounded-2xl bg-surface border border-border-warm p-5 flex flex-col justify-between gap-4">
                            <div class="space-y-1">
                                @php
                                $prog = $progressByBook->get($entry->book->id);
                                $pct = $prog ? round((float) $prog->progress_percent) : 0;
                                $sourceLabel = match($entry->source) {
                                    'owned' => $locale === 'bn' ? 'কেনা বই' : 'Owned',
                                    'subscription' => $locale === 'bn' ? 'সাবস্ক্রিপশন' : 'Subscription',
                                    default => ucfirst($entry->source),
                                };
                            @endphp
                            <span class="px-2.5 py-0.5 rounded-full bg-brand-soft text-brand-deep text-xs font-bold uppercase">{{ $sourceLabel }}</span>
                                <h2 class="font-serif text-lg font-bold text-navy pt-1">{{ $entry->book->title }}</h2>
                                <p class="text-xs text-navy/70">{{ $entry->book->author?->pen_name ?? '' }}</p>
                                <p class="text-xs text-brand-deep font-semibold pt-1">
                                    {{ $locale === 'bn' ? 'অগ্রগতি:' : 'Progress:' }} {{ \App\Support\BnNumeral::convert($pct) }}%
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('reader.show', $entry->book->slug) }}" class="min-h-11 px-4 inline-flex items-center rounded-xl bg-brand text-white text-xs font-semibold">
                                    {{ $pct > 0 ? ($locale === 'bn' ? 'পড়া চালিয়ে যান' : 'Continue Reading') : ($locale === 'bn' ? 'পড়া শুরু করুন' : 'Start Reading') }}
                                </a>
                                <a href="{{ url('/'.$locale.'/books/'.$entry->book->slug) }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-paper text-xs font-semibold text-navy">
                                    {{ $locale === 'bn' ? 'বিস্তারিত' : 'Details' }}
                                </a>
                            </div>
                        </article>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
@endsection
