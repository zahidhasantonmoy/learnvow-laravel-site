<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Collection as BookCollection;
use App\Models\CollectionBook;
use App\Models\ReadingProgress;
use App\Models\User;
use App\Models\UserBook;
use App\Models\Wishlist;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class LibraryEngagementService
{
    public function toggleWishlist(User $user, Book $book): bool
    {
        if ($user->isBlocked()) {
            throw new AuthorizationException('Account is blocked.');
        }

        $existing = Wishlist::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return false;
        }

        Wishlist::query()->create([
            'user_id' => $user->id,
            'book_id' => $book->id,
        ]);

        return true;
    }

    /**
     * @return EloquentCollection<int, Wishlist>
     */
    public function listWishlist(User $user): EloquentCollection
    {
        return Wishlist::query()
            ->where('user_id', $user->id)
            ->with(['book.author', 'book.category', 'book.media'])
            ->latest('id')
            ->get();
    }

    public function createCollection(
        User $user,
        string $name,
        ?string $description = null,
        bool $isPublic = false,
        string $type = 'shelf',
    ): BookCollection {
        if ($user->isBlocked()) {
            throw new AuthorizationException('Account is blocked.');
        }

        $baseSlug = Str::slug($name) ?: 'shelf';
        $slug = $baseSlug.'-'.strtolower(Str::random(5));

        return BookCollection::query()->create([
            'user_id' => $user->id,
            'name' => trim($name),
            'slug' => $slug,
            'description' => $description !== null ? trim($description) : null,
            'type' => in_array($type, ['shelf', 'series', 'curated'], true) ? $type : 'shelf',
            'is_public' => $isPublic,
        ]);
    }

    public function addBookToCollection(BookCollection $collection, User $user, Book $book): CollectionBook
    {
        if ($collection->user_id !== $user->id) {
            throw new AuthorizationException('You do not own this collection.');
        }

        $existing = CollectionBook::query()
            ->where('collection_id', $collection->id)
            ->where('book_id', $book->id)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $nextOrder = ((int) CollectionBook::query()->where('collection_id', $collection->id)->max('sort_order')) + 1;

        return CollectionBook::query()->create([
            'collection_id' => $collection->id,
            'book_id' => $book->id,
            'sort_order' => $nextOrder,
        ]);
    }

    public function removeBookFromCollection(BookCollection $collection, User $user, Book $book): void
    {
        if ($collection->user_id !== $user->id) {
            throw new AuthorizationException('You do not own this collection.');
        }

        CollectionBook::query()
            ->where('collection_id', $collection->id)
            ->where('book_id', $book->id)
            ->delete();
    }

    /**
     * Reorder books inside a user-owned shelf/collection cleanly.
     *
     * @param  list<int>  $orderedBookIds
     */
    public function reorderCollectionBooks(BookCollection $collection, User $user, array $orderedBookIds): BookCollection
    {
        if ($collection->user_id !== $user->id) {
            throw new AuthorizationException('You do not own this collection.');
        }

        DB::transaction(function () use ($collection, $orderedBookIds): void {
            $position = 1;
            $seen = [];

            foreach ($orderedBookIds as $bookId) {
                $id = (int) $bookId;
                if ($id <= 0 || isset($seen[$id])) {
                    continue;
                }
                $seen[$id] = true;

                CollectionBook::query()
                    ->where('collection_id', $collection->id)
                    ->where('book_id', $id)
                    ->update(['sort_order' => $position++]);
            }

            // Append any remaining books in this collection not listed in $orderedBookIds
            $remaining = CollectionBook::query()
                ->where('collection_id', $collection->id)
                ->whereNotIn('book_id', array_keys($seen))
                ->orderBy('sort_order')
                ->get();

            foreach ($remaining as $entry) {
                $entry->update(['sort_order' => $position++]);
            }
        });

        return $collection->fresh(['books.author', 'books.category']);
    }

    public function updateCollection(BookCollection $collection, User $user, array $attributes): BookCollection
    {
        if ($collection->user_id !== $user->id) {
            throw new AuthorizationException('You do not own this collection.');
        }

        $updates = [];
        if (array_key_exists('name', $attributes)) {
            $updates['name'] = trim((string) $attributes['name']);
        }
        if (array_key_exists('description', $attributes)) {
            $updates['description'] = $attributes['description'] !== null ? trim((string) $attributes['description']) : null;
        }
        if (array_key_exists('is_public', $attributes)) {
            $updates['is_public'] = (bool) $attributes['is_public'];
        }

        if ($updates !== []) {
            $collection->forceFill($updates)->save();
        }

        return $collection->fresh(['books.author', 'books.category']);
    }

    public function deleteCollection(BookCollection $collection, User $user): void
    {
        if ($collection->user_id !== $user->id) {
            throw new AuthorizationException('You do not own this collection.');
        }

        $collection->delete();
    }

    /**
     * Paginated My Library with tab filtering and reader-friendly enrichment.
     */
    public function paginatedLibrary(User $user, string $tab = 'all', int $perPage = 12): LengthAwarePaginator
    {
        $perPage = max(1, min(48, $perPage));

        $query = UserBook::query()
            ->where('user_id', $user->id)
            ->active()
            ->whereHas('book');

        if ($tab === 'owned') {
            $query->whereIn('source', ['owned', 'gift']);
        } elseif ($tab === 'premium') {
            $query->where(function ($builder): void {
                $builder->where('source', 'subscription')
                    ->orWhereHas('book', fn ($book) => $book->where('is_subscription_included', true));
            });
        } elseif ($tab === 'free') {
            $query->whereHas('book', function ($book): void {
                $book->where(function ($inner): void {
                    $inner->where('is_free', true)->orWhere('is_public_domain', true);
                });
            });
        } elseif ($tab === 'completed') {
            $query->whereIn(
                'book_id',
                ReadingProgress::query()
                    ->where('user_id', $user->id)
                    ->where('percent', '>=', 99)
                    ->select('book_id')
            );
        }

        $paginator = $query
            ->with([
                'book.author:id,pen_name,pen_name_en,slug',
                'book.media',
            ])
            ->orderByDesc('granted_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $progressByBook = ReadingProgress::query()
            ->where('user_id', $user->id)
            ->whereIn('book_id', $paginator->getCollection()->pluck('book_id')->all())
            ->get()
            ->keyBy('book_id');

        $paginator->through(function (UserBook $ub) use ($progressByBook): array {
            $progress = $progressByBook->get($ub->book_id);
            $progressPercent = $progress ? (float) $progress->percent : 0.0;

            return [
                'book_id' => $ub->book_id,
                'slug' => $ub->book->slug,
                'title' => $ub->book->title,
                'title_en' => $ub->book->title_en,
                'author' => $ub->book->author?->pen_name,
                'source' => $ub->source,
                'granted_at' => $ub->granted_at?->toIso8601String(),
                'expires_at' => $ub->expires_at?->toIso8601String(),
                'book_type' => $ub->book->book_type,
                'has_audiobook' => (bool) $ub->book->has_audiobook,
                'covers' => $ub->book->coverUrls(),
                'is_free' => (bool) $ub->book->is_free,
                'is_public_domain' => (bool) $ub->book->is_public_domain,
                'is_subscription_included' => (bool) $ub->book->is_subscription_included,
                'progress_percent' => $progressPercent,
                'completed' => $progressPercent >= 99.0,
                'progress' => $progress ? [
                    'percent' => (float) $progress->percent,
                    'chapter' => $progress->chapter,
                    'page' => (int) $progress->page,
                    'total_pages' => (int) $progress->total_pages,
                    'reading_seconds' => (int) $progress->reading_seconds,
                    'last_read_at' => $progress->last_read_at?->toIso8601String(),
                ] : null,
            ];
        });

        return $paginator;
    }

    /**
     * @return array{series_name: string, series_slug: string, books: EloquentCollection<int, Book>}
     */
    public function getSeriesBooks(string $seriesSlug): array
    {
        $books = Book::query()
            ->published()
            ->where('series_slug', $seriesSlug)
            ->with(['author', 'category', 'media'])
            ->orderBy('series_order')
            ->orderBy('id')
            ->get();

        if ($books->isEmpty()) {
            throw new NotFoundHttpException('Series not found.');
        }

        return [
            'series_name' => (string) ($books->first()->series_name ?: Str::headline($seriesSlug)),
            'series_slug' => $seriesSlug,
            'books' => $books,
        ];
    }
}
