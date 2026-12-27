@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $pageTitle = $circle->name . ' — ' . __('engagement.clubs.title') . ' | ' . __('learnvow.brand');
    $metaDesc = \Illuminate\Support\Str::limit((string) ($circle->description ?: __('engagement.clubs.meta_desc')), 155);
    $canonical = url($localePrefix . '/clubs/' . $circle->slug);

    $breadcrumbJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => __('catalog.breadcrumbs.home'), 'item' => url($localePrefix)],
            ['@type' => 'ListItem', 'position' => 2, 'name' => __('engagement.clubs.title'), 'item' => url($localePrefix . '/clubs')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $circle->name, 'item' => $canonical],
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
    @php
        $memberCountDisplay = \App\Support\BnNumeral::convert($circle->members_count);
        $memberLabel = $locale === 'bn'
            ? $memberCountDisplay . ' জন সদস্য'
            : $circle->members_count . ' ' . ($circle->members_count === 1 ? 'member' : 'members');
        $clubBookTitle = $circle->book
            ? ($locale === 'bn' ? $circle->book->title : ($circle->book->title_en ?: $circle->book->title))
            : null;
        $clubBookAltTitle = ($circle->book && $circle->book->title !== $clubBookTitle)
            ? $circle->book->title
            : null;
        $clubAuthorName = $circle->book?->author
            ? ($locale === 'bn' ? $circle->book->author->pen_name : ($circle->book->author->pen_name_en ?: $circle->book->author->pen_name))
            : null;
    @endphp
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <nav aria-label="Breadcrumb" class="text-xs sm:text-sm text-navy/70">
            <ol class="lv-taplist flex flex-wrap items-center gap-1.5">
                <li><a href="{{ url($localePrefix) }}" class="hover:text-brand">{{ __('catalog.breadcrumbs.home') }}</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ url($localePrefix . '/clubs') }}" class="hover:text-brand">{{ __('engagement.clubs.title') }}</a></li>
                <li aria-hidden="true">/</li>
                <li class="font-semibold text-brand-deep" aria-current="page">{{ $circle->name }}</li>
            </ol>
        </nav>

        <section class="rounded-2xl bg-surface border border-border-warm p-6 sm:p-8 space-y-4 shadow-xs">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-1.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-brand">{{ __('engagement.clubs.title') }}</p>
                    <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ $circle->name }}</h1>
                    <p class="text-xs text-navy/70">{{ $locale === 'bn' ? 'সঞ্চালক:' : 'Hosted by' }} {{ $circle->owner?->name }} · {{ $memberLabel }}</p>
                </div>

                @auth
                    @if ($isMember)
                        @if ($circle->owner_id !== auth()->id())
                            <form method="POST" action="{{ route('clubs.leave', ['slug' => $circle->slug]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="min-h-11 px-4 rounded-xl border border-border-warm bg-paper text-xs font-semibold text-navy cursor-pointer">
                                    {{ __('engagement.clubs.leave_btn') }}
                                </button>
                            </form>
                        @endif
                    @else
                        <form method="POST" action="{{ route('clubs.join', ['slug' => $circle->slug]) }}">
                            @csrf
                            <button type="submit" class="min-h-12 px-5 rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold cursor-pointer">
                                {{ __('engagement.clubs.join_btn') }}
                            </button>
                        </form>
                    @endif
                @else
                    <a href="{{ url($localePrefix . '/login') }}" class="min-h-12 px-5 inline-flex items-center rounded-full bg-cta text-white text-sm font-semibold">
                        {{ __('engagement.clubs.join_btn') }}
                    </a>
                @endauth
            </div>

            @if ($circle->description)
                <p class="text-sm text-navy/85 leading-relaxed">{{ $circle->description }}</p>
            @endif

            @if ($circle->book)
                <div class="rounded-2xl bg-paper-alt border border-border-warm p-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xs uppercase font-bold text-brand">{{ __('engagement.clubs.book_label') }}</p>
                        <p class="font-serif text-lg font-bold text-navy">{{ $clubBookTitle }}</p>
                        @if ($clubBookAltTitle)
                            <p class="text-xs text-navy/65">{{ $clubBookAltTitle }}</p>
                        @endif
                        @if ($clubAuthorName)
                            <p class="text-xs text-navy/70">{{ $clubAuthorName }}</p>
                        @endif
                    </div>
                    <a href="{{ url($localePrefix . '/books/' . $circle->book->slug) }}" class="min-h-11 px-4 inline-flex items-center rounded-full bg-brand text-white text-xs font-semibold">
                        {{ $locale === 'bn' ? 'বই দেখুন →' : 'View Book →' }}
                    </a>
                </div>
            @endif
        </section>

        <section class="space-y-5">
            <h2 class="font-serif text-2xl font-bold text-brand-deep">{{ __('engagement.clubs.discussion_heading') }}</h2>

            @auth
                @if ($isMember)
                    <form method="POST" action="{{ route('clubs.posts.store', ['slug' => $circle->slug]) }}" class="rounded-2xl bg-surface border border-border-warm p-5 space-y-3">
                        @csrf
                        <textarea name="body" rows="3" required maxlength="3000" placeholder="{{ __('engagement.clubs.post_placeholder') }}" class="w-full px-4 py-3 rounded-xl border border-border-warm bg-paper text-sm text-navy"></textarea>
                        <button type="submit" class="min-h-11 px-5 rounded-xl bg-brand hover:bg-brand-deep text-white text-sm font-semibold cursor-pointer">
                            {{ __('engagement.clubs.post_btn') }}
                        </button>
                    </form>
                @endif
            @endauth

            <div class="space-y-4">
                @foreach ($posts as $post)
                    <article class="rounded-2xl bg-surface border border-border-warm p-5 space-y-3 {{ $post->status !== 'published' ? 'opacity-70' : '' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-navy/70">
                            <span class="font-bold text-navy">{{ $post->user?->name ?? ($locale === 'bn' ? 'সদস্য' : 'Member') }}</span>
                            <div class="flex items-center gap-2">
                                <span>{{ \App\Support\BnNumeral::convert((string) $post->created_at?->diffForHumans()) }}</span>
                                @if ($post->status !== 'published')
                                    <span class="px-2 py-0.5 rounded-full font-semibold uppercase" style="background-color: #EEF0FB; color: #3E4BB3;">{{ $post->status }}</span>
                                @endif
                            </div>
                        </div>
                        <p class="text-sm text-navy/90 whitespace-pre-line">{{ $post->body }}</p>

                        @if ($canModerate)
                            <div class="flex gap-2 pt-2 border-t border-border-warm">
                                @if ($post->status === 'published')
                                    <form method="POST" action="{{ route('clubs.posts.moderate', ['slug' => $circle->slug, 'post' => $post->id]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="hidden">
                                        <button type="submit" class="min-h-12 px-3.5 rounded-lg border border-border-warm bg-paper-alt text-navy text-xs font-semibold cursor-pointer">
                                            {{ __('engagement.clubs.hide_post') }}
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('clubs.posts.moderate', ['slug' => $circle->slug, 'post' => $post->id]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="published">
                                        <button type="submit" class="min-h-12 px-3.5 rounded-lg border border-brand/30 bg-brand-soft text-brand-deep text-xs font-semibold cursor-pointer">
                                            {{ __('engagement.clubs.unhide_post') }}
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    </div>
@endsection
