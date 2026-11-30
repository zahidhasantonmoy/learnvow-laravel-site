@php
    $quoteText = (string) ($card->highlight?->selected_text ?? '');
    $bookTitle = (string) ($card->book?->title ?? 'LearnVow');
    $authorName = (string) ($card->book?->author?->pen_name ?? 'LearnVow');
    $pageTitle = '“'.\Illuminate\Support\Str::limit($quoteText, 55).'” — '.$bookTitle.' | '.__('learnvow.brand');
    $metaDesc = \Illuminate\Support\Str::limit($quoteText.' — '.$bookTitle.' by '.$authorName, 155);
    $canonical = route('quotes.show', ['token' => $card->share_token]);
    $imageUrl = route('quotes.image', ['token' => $card->share_token]);
@endphp

@extends('layouts.app', [
    'title' => $pageTitle,
    'metaDescription' => $metaDesc,
    'canonical' => $canonical,
    'ogType' => 'article',
    'ogImage' => $imageUrl,
])

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-10 space-y-6">
        <div class="space-y-1">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('engagement.quotes.title') }}</h1>
            <p class="text-sm text-navy/75">{{ $bookTitle }} — {{ $authorName }}</p>
        </div>

        <figure class="rounded-3xl overflow-hidden border border-border-warm shadow-md bg-paper">
            <img src="{{ $imageUrl }}" alt="{{ $quoteText }} — {{ $bookTitle }}" width="1200" height="630" class="w-full h-auto">
        </figure>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ $imageUrl }}" download="learnvow-quote-{{ $card->share_token }}.svg" class="min-h-12 px-6 inline-flex items-center rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold">
                {{ __('engagement.quotes.download_btn') }}
            </a>
            @if ($card->book)
                <a href="{{ url('/'.app()->getLocale().'/books/'.$card->book->slug) }}" class="min-h-12 px-5 inline-flex items-center rounded-xl border border-brand text-brand-deep bg-surface text-sm font-semibold">
                    Explore Book →
                </a>
            @endif
        </div>
    </div>
@endsection
