@php
    $locale = app()->getLocale();
    $prefix = '/'.$locale;
@endphp

@extends('layouts.app', [
    'title' => $article['title'].' | '.__('learnvow.brand'),
    'metaDescription' => $article['excerpt'],
])

@section('content')
    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-6">
        <a href="{{ url($prefix.'/blog') }}" class="min-h-11 px-1 inline-flex items-center text-sm font-semibold text-brand hover:underline">
            ← {{ $locale === 'bn' ? 'সব নিবন্ধে ফিরুন' : 'Back to all articles' }}
        </a>

        <header class="space-y-2 border-b border-border-warm pb-5">
            <p class="text-xs font-bold uppercase text-brand">{{ $article['category'] }} · {{ \App\Support\BnNumeral::convert((string) $article['published_at']) }}</p>
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-brand-deep leading-tight">{{ $article['title'] }}</h1>
            <p class="text-base text-navy/80">{{ $article['excerpt'] }}</p>
        </header>

        <div class="space-y-4 text-base text-navy/90 leading-relaxed">
            @foreach ($article['paragraphs'] as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        </div>
    </article>
@endsection
