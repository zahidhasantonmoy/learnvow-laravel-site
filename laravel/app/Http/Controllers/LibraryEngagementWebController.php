<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Collection as BookCollection;
use App\Models\ReadingProgress;
use App\Models\Review;
use App\Models\UserBook;
use App\Services\LibraryEngagementService;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LibraryEngagementWebController extends Controller
{
    public function __construct(
        private readonly LibraryEngagementService $library,
        private readonly ReviewService $reviews,
    ) {}

    public function library(Request $request): View
    {
        $user = $request->user();
        $entitlements = UserBook::query()
            ->where('user_id', $user->id)
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->with(['book.author'])
            ->latest('id')
            ->get();

        $progressByBook = ReadingProgress::query()
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('book_id');

        return view('reader.library', [
            'entitlements' => $entitlements,
            'progressByBook' => $progressByBook,
            'noIndex' => true,
        ]);
    }

    public function wishlist(Request $request): View
    {
        return view('engagement.wishlist', [
            'items' => $this->library->listWishlist($request->user()),
        ]);
    }

    public function toggleWishlist(Request $request, string $slug): RedirectResponse
    {
        $book = Book::query()->published()->where('slug', $slug)->firstOrFail();
        $saved = $this->library->toggleWishlist($request->user(), $book);

        return back()->with('status', $saved ? __('engagement.wishlist.added_flash') : __('engagement.wishlist.removed_flash'));
    }

    public function collections(Request $request): View
    {
        $user = $request->user();
        $collections = BookCollection::query()
            ->where('user_id', $user->id)
            ->with(['books.author', 'books.category'])
            ->latest('id')
            ->get();

        $availableBooks = Book::query()
            ->published()
            ->orderBy('title')
            ->limit(100)
            ->get(['id', 'title', 'slug']);

        return view('engagement.collections', [
            'collections' => $collections,
            'availableBooks' => $availableBooks,
        ]);
    }

    public function storeCollection(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        $this->library->createCollection(
            user: $request->user(),
            name: (string) $validated['name'],
            description: $validated['description'] ?? null,
            isPublic: (bool) ($validated['is_public'] ?? false),
        );

        return redirect()
            ->route('collections.index')
            ->with('status', __('engagement.collections.created_flash'));
    }

    public function addBookToCollection(Request $request, BookCollection $collection): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
        ]);

        $book = Book::query()->published()->findOrFail((int) $validated['book_id']);
        $this->library->addBookToCollection($collection, $request->user(), $book);

        return back()->with('status', __('engagement.collections.updated_flash'));
    }

    public function removeBookFromCollection(Request $request, BookCollection $collection, Book $book): RedirectResponse
    {
        $this->library->removeBookFromCollection($collection, $request->user(), $book);

        return back()->with('status', __('engagement.collections.updated_flash'));
    }

    public function reorderCollection(Request $request, BookCollection $collection): RedirectResponse
    {
        $validated = $request->validate([
            'book_ids' => ['required', 'array', 'min:1'],
            'book_ids.*' => ['integer'],
        ]);

        $this->library->reorderCollectionBooks(
            collection: $collection,
            user: $request->user(),
            orderedBookIds: array_map('intval', $validated['book_ids']),
        );

        return back()->with('status', __('engagement.collections.updated_flash'));
    }

    public function destroyCollection(Request $request, BookCollection $collection): RedirectResponse
    {
        $this->library->deleteCollection($collection, $request->user());

        return redirect()
            ->route('collections.index')
            ->with('status', __('engagement.collections.deleted_flash'));
    }

    public function series(Request $request, ?string $locale = null, ?string $slug = null): View
    {
        $resolvedSlug = $slug ?? $locale ?? '';
        $data = $this->library->getSeriesBooks($resolvedSlug);

        return view('catalog.series', [
            'seriesName' => $data['series_name'],
            'seriesSlug' => $data['series_slug'],
            'books' => $data['books'],
        ]);
    }

    public function storeReview(Request $request, string $slug): RedirectResponse
    {
        $book = Book::query()->published()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:191'],
            'body' => ['nullable', 'string', 'max:3000'],
        ]);

        $this->reviews->submitReview(
            user: $request->user(),
            book: $book,
            rating: (int) $validated['rating'],
            title: $validated['title'] ?? null,
            body: $validated['body'] ?? null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return back()->with('status', __('engagement.reviews.submitted_flash'));
    }

    public function replyToReview(Request $request, Review $review): RedirectResponse
    {
        $validated = $request->validate([
            'author_reply' => ['required', 'string', 'max:2000'],
        ]);

        $this->reviews->replyToReview(
            review: $review,
            authorUser: $request->user(),
            reply: (string) $validated['author_reply'],
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return back()->with('status', __('engagement.reviews.reply_saved_flash'));
    }
}
