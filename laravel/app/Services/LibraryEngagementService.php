<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Collection as BookCollection;
use App\Models\CollectionBook;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Auth\Access\AuthorizationException;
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
