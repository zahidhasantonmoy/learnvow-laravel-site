@extends('layouts.app', [
    'title' => __('engagement.collections.title').' | '.__('learnvow.brand'),
    'noIndex' => true,
])

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('engagement.collections.title') }}</h1>
            <a href="{{ route('wishlist.index') }}" class="min-h-11 px-4 inline-flex items-center rounded-xl border border-border-warm bg-surface text-sm font-semibold text-navy hover:bg-surface-muted">
                {{ __('engagement.wishlist.title') }}
            </a>
        </div>

        {{-- Create New Collection / Shelf --}}
        <form method="POST" action="{{ route('collections.store') }}" class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
            @csrf
            <h2 class="font-serif text-xl font-bold text-brand-deep">{{ __('engagement.collections.create_heading') }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="collection-name" class="block text-xs font-bold text-navy mb-1">{{ __('engagement.collections.name_label') }}</label>
                    <input id="collection-name" type="text" name="name" required maxlength="120" value="{{ old('name') }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                </div>
                <div>
                    <label for="collection-desc" class="block text-xs font-bold text-navy mb-1">{{ __('engagement.collections.description_label') }}</label>
                    <input id="collection-desc" type="text" name="description" maxlength="500" value="{{ old('description') }}" class="w-full min-h-12 px-4 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                </div>
            </div>
            <button type="submit" class="min-h-12 px-6 rounded-xl bg-brand hover:bg-brand-deep text-white text-sm font-semibold cursor-pointer">
                {{ __('engagement.collections.create_btn') }}
            </button>
        </form>

        {{-- User Shelves --}}
        @if ($collections->isEmpty())
            <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">
                {{ __('engagement.collections.empty') }}
            </div>
        @else
            <div class="space-y-6">
                @foreach ($collections as $collection)
                    <section class="rounded-2xl bg-surface border border-border-warm p-6 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h2 class="font-serif text-xl font-bold text-brand-deep">{{ $collection->name }}</h2>
                                @if ($collection->description)
                                    <p class="text-sm text-navy/75">{{ $collection->description }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                @php
                                    $bookCount = $collection->books->count();
                                    $countLabel = app()->getLocale() === 'bn'
                                        ? \App\Support\BnNumeral::convert((string) $bookCount).'টি বই'
                                        : \App\Support\BnNumeral::convert((string) $bookCount).' '.($bookCount === 1 ? 'book' : 'books');
                                @endphp
                                <span class="px-3 py-1 rounded-full bg-brand-soft text-brand-deep text-xs font-semibold">
                                    {{ $countLabel }}
                                </span>
                                <form method="POST" action="{{ route('collections.destroy', $collection) }}" onsubmit="return confirm('{{ __('engagement.collections.delete_confirm') }}')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="min-h-11 px-3 rounded-xl border border-red-200 bg-red-50 hover:bg-red-100 text-red-800 text-xs font-semibold cursor-pointer">
                                        {{ __('engagement.collections.delete_btn') }}
                                    </button>
                                </form>
                            </div>
                        </div>

                        {{-- Add Book to Shelf --}}
                        <form method="POST" action="{{ route('collections.books.add', $collection) }}" class="flex flex-wrap gap-2">
                            @csrf
                            <select name="book_id" required class="flex-1 min-w-52 min-h-11 px-3 rounded-xl border border-border-warm bg-paper text-sm text-navy">
                                <option value="">{{ app()->getLocale() === 'bn' ? 'একটি বই বেছে নিন…' : 'Select a book…' }}</option>
                                @foreach ($availableBooks as $bk)
                                    <option value="{{ $bk->id }}">{{ $bk->title }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="min-h-11 px-4 rounded-xl bg-cta hover:bg-cta-hover text-white text-xs font-semibold cursor-pointer">
                                + {{ __('engagement.collections.add_book_btn') }}
                            </button>
                        </form>

                        {{-- Shelf Books with Reorder Controls --}}
                        @if ($collection->books->isNotEmpty())
                            @php
                                $ids = $collection->books->pluck('id')->values()->all();
                            @endphp
                            <ul class="divide-y divide-border-warm">
                                @foreach ($collection->books as $idx => $book)
                                    @php
                                        $upIds = $ids;
                                        if ($idx > 0) {
                                            [$upIds[$idx - 1], $upIds[$idx]] = [$upIds[$idx], $upIds[$idx - 1]];
                                        }
                                        $downIds = $ids;
                                        if ($idx < count($ids) - 1) {
                                            [$downIds[$idx + 1], $downIds[$idx]] = [$downIds[$idx], $downIds[$idx + 1]];
                                        }
                                    @endphp
                                    <li class="py-3 flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <span class="text-xs font-mono text-navy/60 mr-2">#{{ \App\Support\BnNumeral::convert((string) ($idx + 1)) }}</span>
                                            <a href="{{ url('/'.app()->getLocale().'/books/'.$book->slug) }}" class="font-serif font-bold text-navy hover:text-brand">{{ $book->title }}</a>
                                            @if ($book->author)
                                                <span class="text-xs text-navy/70 ml-1">— {{ $book->author->pen_name }}</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            @if ($idx > 0)
                                                <form method="POST" action="{{ route('collections.reorder', $collection) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    @foreach ($upIds as $id)
                                                        <input type="hidden" name="book_ids[]" value="{{ $id }}">
                                                    @endforeach
                                                    <button type="submit" class="min-h-12 px-2.5 rounded-lg border border-border-warm bg-paper text-xs font-semibold cursor-pointer">↑ {{ __('engagement.collections.move_up') }}</button>
                                                </form>
                                            @endif
                                            @if ($idx < count($ids) - 1)
                                                <form method="POST" action="{{ route('collections.reorder', $collection) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    @foreach ($downIds as $id)
                                                        <input type="hidden" name="book_ids[]" value="{{ $id }}">
                                                    @endforeach
                                                    <button type="submit" class="min-h-12 px-2.5 rounded-lg border border-border-warm bg-paper text-xs font-semibold cursor-pointer">↓ {{ __('engagement.collections.move_down') }}</button>
                                                </form>
                                            @endif
                                            <form method="POST" action="{{ route('collections.books.remove', [$collection, $book]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="min-h-12 px-2.5 rounded-lg border border-red-200 bg-red-50 text-red-800 text-xs font-semibold cursor-pointer">✕</button>
                                            </form>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @endforeach
            </div>
        @endif
    </div>
@endsection
