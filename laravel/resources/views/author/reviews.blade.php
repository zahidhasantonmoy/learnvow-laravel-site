@extends('layouts.app', ['title' => __('author.nav.reviews').' | '.__('learnvow.brand'), 'noIndex' => true])

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 py-8 space-y-6">
        <h1 class="font-serif text-3xl font-bold text-brand-deep">{{ __('author.nav.reviews') }}</h1>

        @include('author._nav')

        @if ($reviews->isEmpty())
            <div class="rounded-2xl bg-surface border border-border-warm p-6 text-sm text-navy/75">
                No reader reviews on your books yet.
            </div>
        @else
            <div class="space-y-4">
                @foreach ($reviews as $review)
                    <article class="rounded-2xl bg-surface border border-border-warm p-5 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="font-semibold text-navy">{{ $review->book?->title ?? 'Book' }}</p>
                                <p class="text-xs text-navy/70">By {{ $review->user?->name ?? 'Reader' }} · {{ $review->rating }}/5 ★ · {{ $review->created_at?->diffForHumans() }}</p>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full text-xs uppercase bg-paper-alt border border-border-warm">{{ $review->status }}</span>
                        </div>
                        <p class="text-sm text-navy/90">{{ $review->body }}</p>

                        @if ($review->author_reply)
                            <div class="rounded-xl bg-brand-soft/60 border border-brand/20 p-3 text-xs text-brand-deep">
                                <p class="font-bold">Your Reply:</p>
                                <p class="mt-1">{{ $review->author_reply }}</p>
                            </div>
                        @elseif (\App\Support\FeatureFlag::enabled('reviews'))
                            <form method="POST" action="{{ route('reviews.reply', $review) }}" class="space-y-2 pt-2">
                                @csrf
                                <textarea name="author_reply" rows="2" required placeholder="Write a public author reply..." class="w-full px-3 py-2 rounded-xl border border-border-warm bg-paper text-sm"></textarea>
                                <button type="submit" class="min-h-10 px-4 rounded-xl bg-brand text-white text-xs font-semibold cursor-pointer">Post Reply</button>
                            </form>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
