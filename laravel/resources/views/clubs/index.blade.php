@php
    $locale = app()->getLocale();
    $localePrefix = '/' . $locale;
    $pageTitle = __('engagement.clubs.title') . ' | ' . __('learnvow.brand');
    $metaDesc = __('engagement.clubs.meta_desc');
    $canonical = url($localePrefix . '/clubs');

    $itemListJsonLd = [
        '@context' => 'https://schema.org',
        '@type' => 'ItemList',
        'name' => __('engagement.clubs.title'),
        'itemListElement' => $circles->values()->map(fn ($c, $i) => [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $c->name,
            'url' => url($localePrefix . '/clubs/' . $c->slug),
        ])->all(),
    ];
@endphp

@extends('layouts.app', [
    'title' => $pageTitle,
    'metaDescription' => $metaDesc,
    'canonical' => $canonical,
])

@push('jsonld')
    <script type="application/ld+json">{!! json_encode($itemListJsonLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <div class="space-y-1">
            <h1 class="font-serif text-3xl sm:text-4xl font-bold text-brand-deep">{{ __('engagement.clubs.title') }}</h1>
            <p class="text-sm text-navy/75">{{ $metaDesc }}</p>
        </div>

        @auth
            <form method="POST" action="{{ route('clubs.store') }}" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
                @csrf
                <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('engagement.clubs.create_heading') }}</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="club-name" class="block text-xs font-bold text-navy mb-1">{{ __('engagement.clubs.name_label') }}</label>
                        <input id="club-name" type="text" name="name" required maxlength="160" value="{{ old('name') }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                    </div>
                    <div>
                        <label for="club-book" class="block text-xs font-bold text-navy mb-1">{{ __('engagement.clubs.book_label') }}</label>
                        <select id="club-book" name="book_id" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                            <option value="">{{ $locale === 'bn' ? 'একটি বই বেছে নিন (ঐচ্ছিক)…' : 'Choose a club book (optional)…' }}</option>
                            @foreach ($books as $bk)
                                <option value="{{ $bk->id }}">{{ $locale === 'bn' ? $bk->title : ($bk->title_en ?: $bk->title) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="club-desc" class="block text-xs font-bold text-navy mb-1">{{ __('engagement.clubs.description_label') }}</label>
                    <textarea id="club-desc" name="description" rows="2" class="w-full px-4 py-2.5 rounded-xl border border-border-warm bg-paper text-sm text-navy">{{ old('description') }}</textarea>
                </div>
                <button type="submit" class="min-h-12 px-6 rounded-xl bg-brand hover:bg-brand-deep text-white text-sm font-semibold cursor-pointer">
                    {{ __('engagement.clubs.create_btn') }}
                </button>
            </form>
        @else
            <div class="rounded-2xl bg-surface border border-border-warm p-5 flex flex-wrap items-center justify-between gap-4">
                <p class="text-sm text-navy/80">
                    {{ $locale === 'bn'
                        ? 'যেকোনো রিডিং সার্কেলে যোগ দিতে, আলোচনা লিখতে বা নতুন সার্কেল শুরু করতে সাইন ইন করুন।'
                        : 'Sign in or create a free account to join discussions or start a new Reading Circle.' }}
                </p>
                <a href="{{ url($localePrefix . '/login') . '?redirect=' . urlencode(request()->getRequestUri()) . '&tab=register' }}" class="min-h-12 px-5 inline-flex items-center justify-center rounded-xl bg-cta hover:bg-cta-hover text-white text-sm font-semibold shrink-0 transition">
                    {{ $locale === 'bn' ? 'যোগ দিতে লগইন / সাইনআপ করুন' : 'Sign in to Join or Start a Circle' }}
                </a>
            </div>
        @endauth

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($circles as $circle)
                @php
                    $memberCountDisplay = \App\Support\BnNumeral::convert($circle->members_count);
                    $memberLabel = $locale === 'bn'
                        ? $memberCountDisplay . ' জন সদস্য'
                        : $circle->members_count . ' ' . ($circle->members_count === 1 ? 'member' : 'members');
                    $circleBookTitle = $circle->book
                        ? ($locale === 'bn' ? $circle->book->title : ($circle->book->title_en ?: $circle->book->title))
                        : null;
                @endphp
                <a href="{{ url($localePrefix . '/clubs/' . $circle->slug) }}" class="rounded-2xl bg-surface border border-border-warm p-6 hover:border-brand transition flex flex-col justify-between gap-4 shadow-xs">
                    <div class="space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ $circle->name }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full bg-brand-soft text-brand-deep text-xs font-semibold shrink-0">
                                {{ $memberLabel }}
                            </span>
                        </div>
                        @if ($circleBookTitle)
                            <p class="text-xs font-semibold text-brand">{{ $locale === 'bn' ? 'পঠিত বই:' : 'Reading:' }} {{ $circleBookTitle }}</p>
                        @endif
                        @if ($circle->description)
                            <p class="text-sm text-navy/80 line-clamp-2">{{ $circle->description }}</p>
                        @endif
                    </div>
                    <p class="text-xs text-navy/65">{{ $locale === 'bn' ? 'সঞ্চালক:' : 'Hosted by' }} {{ $circle->owner?->name ?? 'LearnVow Reader' }}</p>
                </a>
            @endforeach
        </div>

        {{ $circles->links() }}
    </div>
@endsection
