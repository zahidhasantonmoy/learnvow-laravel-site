@extends('layouts.app', [
    'title' => __('engagement.wishlist.title').' | '.__('learnvow.brand'),
    'noIndex' => true,
])

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('engagement.wishlist.title') }}</h1>
            <a href="{{ route('collections.index') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface text-sm font-semibold text-navy hover:bg-surface-muted">
                {{ __('engagement.collections.title') }} →
            </a>
        </div>

        @if ($items->isEmpty())
            <div class="rounded-2xl bg-surface border border-border-warm p-8 text-center space-y-3">
                <p class="text-sm text-navy/75">{{ __('engagement.wishlist.empty') }}</p>
                <a href="{{ route('books.index') }}" class="min-h-12 px-5 inline-flex items-center rounded-xl bg-brand text-white text-sm font-semibold">
                    {{ __('learnvow.nav.browse') }}
                </a>
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                @foreach ($items as $item)
                    @if ($item->book)
                        <div class="space-y-2">
                            <x-book-card :book="$item->book" />
                            <form method="POST" action="{{ route('wishlist.toggle', ['slug' => $item->book->slug]) }}">
                                @csrf
                                <button type="submit" class="w-full min-h-12 rounded-xl border border-border-warm bg-surface hover:bg-surface-muted text-xs font-semibold text-navy cursor-pointer">
                                    ✕ {{ __('engagement.wishlist.remove_action') }}
                                </button>
                            </form>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
@endsection
