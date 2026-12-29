<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\BookResource;
use App\Models\Book;
use App\Models\Collection as BookCollection;
use App\Models\Follow;
use App\Models\Highlight;
use App\Models\QuoteCard;
use App\Models\ReadingCircle;
use App\Models\ReadingCirclePost;
use App\Models\Review;
use App\Models\VocabularyEntry;
use App\Services\BookService;
use App\Services\LibraryEngagementService;
use App\Services\QuoteCardService;
use App\Services\ReadingCircleService;
use App\Services\ReadingInsightsService;
use App\Services\ReferralService;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EngagementController extends Controller
{
    public function __construct(
        private readonly LibraryEngagementService $library,
        private readonly ReviewService $reviews,
        private readonly ReadingInsightsService $insights,
        private readonly ReferralService $referrals,
        private readonly QuoteCardService $quoteCards,
        private readonly ReadingCircleService $circles,
        private readonly BookService $books,
    ) {}

    // 2. Wishlist, Collections & Series
    public function listWishlist(Request $request): JsonResponse
    {
        $items = $this->library->listWishlist($request->user());

        return response()->json([
            'data' => $items->map(fn ($w) => [
                'id' => $w->id,
                'book' => $w->book ? new BookResource($w->book) : null,
                'added_at' => $w->created_at?->toIso8601String(),
            ])->values(),
        ]);
    }

    public function toggleWishlist(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_slug' => ['required', 'string', 'exists:books,slug'],
        ]);

        $book = Book::query()->published()->where('slug', $validated['book_slug'])->firstOrFail();
        $saved = $this->library->toggleWishlist($request->user(), $book);

        return response()->json(['wishlisted' => $saved, 'book_slug' => $book->slug]);
    }

    public function listCollections(Request $request): JsonResponse
    {
        $collections = BookCollection::query()
            ->where('user_id', $request->user()->id)
            ->with(['books.author', 'books.category'])
            ->latest('id')
            ->get();

        return response()->json(['data' => $collections]);
    }

    public function storeCollection(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        $collection = $this->library->createCollection(
            user: $request->user(),
            name: (string) $validated['name'],
            description: $validated['description'] ?? null,
            isPublic: (bool) ($validated['is_public'] ?? false),
        );

        return response()->json(['data' => $collection], 201);
    }

    public function updateCollection(Request $request, BookCollection $collection): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_public' => ['sometimes', 'boolean'],
        ]);

        $updated = $this->library->updateCollection($collection, $request->user(), $validated);

        return response()->json(['data' => $updated]);
    }

    public function destroyCollection(Request $request, BookCollection $collection): JsonResponse
    {
        $this->library->deleteCollection($collection, $request->user());

        return response()->json(['deleted' => true]);
    }

    public function addCollectionBook(Request $request, BookCollection $collection): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', 'exists:books,id'],
        ]);

        $book = Book::query()->published()->findOrFail((int) $validated['book_id']);
        $item = $this->library->addBookToCollection($collection, $request->user(), $book);

        return response()->json(['data' => $item], 201);
    }

    public function reorderCollection(Request $request, BookCollection $collection): JsonResponse
    {
        $validated = $request->validate([
            'book_ids' => ['required', 'array', 'min:1'],
            'book_ids.*' => ['integer'],
        ]);

        $updated = $this->library->reorderCollectionBooks(
            collection: $collection,
            user: $request->user(),
            orderedBookIds: array_map('intval', $validated['book_ids']),
        );

        return response()->json(['data' => $updated]);
    }

    public function removeCollectionBook(Request $request, BookCollection $collection, Book $book): JsonResponse
    {
        $this->library->removeBookFromCollection($collection, $request->user(), $book);

        return response()->json(['removed' => true]);
    }

    public function showSeries(string $slug): JsonResponse
    {
        $data = $this->library->getSeriesBooks($slug);

        return response()->json([
            'series_name' => $data['series_name'],
            'series_slug' => $data['series_slug'],
            'books' => BookResource::collection($data['books']),
        ]);
    }

    // 3. Reviews & Author Replies
    public function storeReview(Request $request, string $slug): JsonResponse
    {
        $book = Book::query()->published()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:191'],
            'body' => ['nullable', 'string', 'max:3000'],
        ]);

        $review = $this->reviews->submitReview(
            user: $request->user(),
            book: $book,
            rating: (int) $validated['rating'],
            title: $validated['title'] ?? null,
            body: $validated['body'] ?? null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json(['data' => $review], 201);
    }

    public function replyReview(Request $request, Review $review): JsonResponse
    {
        $validated = $request->validate([
            'author_reply' => ['required', 'string', 'max:2000'],
        ]);

        $updated = $this->reviews->replyToReview(
            review: $review,
            authorUser: $request->user(),
            reply: (string) $validated['author_reply'],
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'data' => [
                'id' => $updated->id,
                'book_id' => $updated->book_id,
                'rating' => $updated->rating,
                'title' => $updated->title,
                'body' => $updated->body,
                'is_verified_purchase' => $updated->is_verified_purchase,
                'author_reply' => $updated->author_reply,
                'author_replied_at' => $updated->author_replied_at?->toIso8601String(),
                'reviewer_name' => $updated->user?->name,
                'user' => $updated->user ? ['id' => $updated->user->id, 'name' => $updated->user->name] : null,
                'book' => $updated->book ? [
                    'id' => $updated->book->id,
                    'title' => $updated->book->title,
                    'title_en' => $updated->book->title_en,
                    'slug' => $updated->book->slug,
                ] : null,
                'created_at' => $updated->created_at?->toIso8601String(),
            ],
        ]);
    }

    // 4. Reading Goals, Streaks, Stats, For You v1, Vocabulary & Flashcards
    public function readingStats(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->insights->statsForUser($request->user())]);
    }

    public function updateGoal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'daily_minutes_target' => ['required', 'integer', 'min:5', 'max:600'],
            'weekly_books_target' => ['required', 'integer', 'min:1', 'max:30'],
            'yearly_books_target' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $goal = $this->insights->updateGoal(
            user: $request->user(),
            dailyMinutesTarget: (int) $validated['daily_minutes_target'],
            weeklyBooksTarget: (int) $validated['weekly_books_target'],
            yearlyBooksTarget: (int) $validated['yearly_books_target'],
        );

        return response()->json(['data' => $goal]);
    }

    public function forYou(Request $request): JsonResponse
    {
        $books = $this->insights->forYouRecommendations($request->user(), 10);

        return response()->json(['data' => BookResource::collection($books)]);
    }

    public function listVocabulary(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->insights->listVocabulary($request->user())]);
    }

    public function storeVocabulary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'word' => ['required', 'string', 'max:120'],
            'book_slug' => ['nullable', 'string', 'exists:books,slug'],
            'context_sentence' => ['nullable', 'string', 'max:500'],
            'meaning' => ['nullable', 'string', 'max:500'],
            'meaning_bn' => ['nullable', 'string', 'max:500'],
            'meaning_en' => ['nullable', 'string', 'max:500'],
            'pronunciation' => ['nullable', 'string', 'max:191'],
        ]);

        $book = ! empty($validated['book_slug'])
            ? Book::query()->where('slug', $validated['book_slug'])->first()
            : null;

        $entry = $this->insights->saveVocabularyWord(
            user: $request->user(),
            word: (string) $validated['word'],
            book: $book,
            contextSentence: $validated['context_sentence'] ?? null,
            meaningBn: $validated['meaning_bn'] ?? $validated['meaning'] ?? null,
            meaningEn: $validated['meaning_en'] ?? null,
            pronunciation: $validated['pronunciation'] ?? null,
        );

        return response()->json(['data' => $entry], 201);
    }

    public function quizFlashcards(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->insights->quizFlashcards($request->user(), 10)]);
    }

    public function reviewFlashcard(Request $request, VocabularyEntry $entry): JsonResponse
    {
        $validated = $request->validate([
            'known' => ['required', 'boolean'],
        ]);

        $updated = $this->insights->recordFlashcardReview($entry, $request->user(), (bool) $validated['known']);

        return response()->json(['data' => $updated]);
    }

    public function destroyVocabulary(Request $request, VocabularyEntry $entry): JsonResponse
    {
        $this->insights->deleteVocabularyEntry($entry, $request->user());

        return response()->json(['deleted' => true]);
    }

    // 5. Referrals
    public function referralDashboard(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->referrals->dashboardForUser($request->user())]);
    }

    // 6. Notifications
    public function listNotifications(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
            'data' => $user->notifications()->latest()->limit(50)->get(),
        ]);
    }

    public function markNotificationRead(Request $request, string $id): JsonResponse
    {
        $notification = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $notification->markAsRead();

        return response()->json(['read' => true, 'id' => $notification->id]);
    }

    public function markAllNotificationsRead(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json(['read_all' => true]);
    }

    // 7. Quote Cards
    public function createQuoteCard(Request $request, Highlight $highlight): JsonResponse
    {
        $card = $this->quoteCards->requestCard($request->user(), $highlight);

        return response()->json([
            'data' => [
                'id' => $card->id,
                'status' => $card->status,
                'share_token' => $card->share_token,
                'share_url' => route('quotes.show', ['token' => $card->share_token]),
                'image_url' => $card->imageUrl(),
            ],
        ], 201);
    }

    public function showQuoteCard(string $token): JsonResponse
    {
        $card = QuoteCard::query()
            ->where('share_token', $token)
            ->with(['highlight', 'book:id,title,slug'])
            ->firstOrFail();

        return response()->json([
            'data' => [
                'id' => $card->id,
                'status' => $card->status,
                'share_token' => $card->share_token,
                'quote' => $card->highlight?->selected_text,
                'book' => $card->book,
                'image_url' => $card->imageUrl(),
            ],
        ]);
    }

    // 9. Author Follow & Reading Circles
    public function toggleAuthorFollow(Request $request, string $slug): JsonResponse
    {
        $author = $this->books->getApprovedAuthorBySlug($slug);
        $following = $this->books->toggleFollow($request->user(), $author);

        return response()->json(['following' => $following, 'author_slug' => $author->slug]);
    }

    public function listFollowing(Request $request): JsonResponse
    {
        $follows = Follow::query()
            ->where('user_id', $request->user()->id)
            ->with('author:id,pen_name,pen_name_en,slug')
            ->latest('id')
            ->get();

        return response()->json(['data' => $follows]);
    }

    public function listClubs(): JsonResponse
    {
        $circles = ReadingCircle::query()
            ->where('status', 'active')
            ->where('is_public', true)
            ->with(['owner:id,name', 'book:id,title,slug'])
            ->withCount('members')
            ->latest('id')
            ->paginate(15);

        return response()->json($circles);
    }

    public function showClub(Request $request, string $slug): JsonResponse
    {
        $circle = ReadingCircle::query()
            ->where('slug', $slug)
            ->where('status', 'active')
            ->with(['owner:id,name', 'book:id,title,slug'])
            ->withCount('members')
            ->firstOrFail();

        $user = $request->user('sanctum') ?? $request->user();
        if (! $this->circles->canView($circle, $user)) {
            abort(403, 'This reading circle is private.');
        }

        $posts = $circle->posts()
            ->where('status', 'published')
            ->with('user:id,name')
            ->latest('id')
            ->limit(50)
            ->get();

        return response()->json(['data' => $circle, 'posts' => $posts]);
    }

    public function createClub(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'book_id' => ['nullable', 'integer', 'exists:books,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_public' => ['nullable', 'boolean'],
        ]);

        $book = ! empty($validated['book_id']) ? Book::query()->find((int) $validated['book_id']) : null;

        $circle = $this->circles->createCircle(
            owner: $request->user(),
            name: (string) $validated['name'],
            book: $book,
            description: $validated['description'] ?? null,
            isPublic: (bool) ($validated['is_public'] ?? true),
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json([
            'data' => [
                'id' => $circle->id,
                'name' => $circle->name,
                'slug' => $circle->slug,
                'description' => $circle->description,
                'book_id' => $circle->book_id,
                'is_public' => (bool) $circle->is_public,
                'status' => $circle->status,
                'owner' => [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                ],
                'created_at' => $circle->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function joinClub(Request $request, string $slug): JsonResponse
    {
        $circle = ReadingCircle::query()->where('slug', $slug)->firstOrFail();
        $member = $this->circles->joinCircle($circle, $request->user());

        return response()->json(['data' => $member]);
    }

    public function leaveClub(Request $request, string $slug): JsonResponse
    {
        $circle = ReadingCircle::query()->where('slug', $slug)->firstOrFail();
        $this->circles->leaveCircle($circle, $request->user());

        return response()->json(['left' => true]);
    }

    public function createClubPost(Request $request, string $slug): JsonResponse
    {
        $circle = ReadingCircle::query()->where('slug', $slug)->firstOrFail();
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:3000'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $post = $this->circles->postMessage(
            circle: $circle,
            user: $request->user(),
            body: (string) $validated['body'],
            parentId: isset($validated['parent_id']) ? (int) $validated['parent_id'] : null,
        );

        return response()->json([
            'data' => [
                'id' => $post->id,
                'reading_circle_id' => $post->reading_circle_id,
                'parent_id' => $post->parent_id,
                'body' => $post->body,
                'status' => $post->status,
                'user' => [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                ],
                'created_at' => $post->created_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function moderateClubPost(Request $request, string $slug, ReadingCirclePost $post): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:published,hidden,removed'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $updated = $this->circles->moderatePost(
            post: $post,
            actor: $request->user(),
            status: (string) $validated['status'],
            reason: $validated['reason'] ?? null,
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return response()->json(['data' => $updated]);
    }
}
