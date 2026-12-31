<?php

namespace App\Observers;

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Services\Bot\BookSocialPublisherService;
use App\Support\BanglaTransliterator;
use App\Support\CatalogCache;

class BookObserver
{
    public function saving(Book $book): void
    {
        $author = $book->relationLoaded('author')
            ? $book->author
            : ($book->author_id ? Author::query()->find($book->author_id) : null);

        $category = $book->relationLoaded('category')
            ? $book->category
            : ($book->category_id ? Category::query()->find($book->category_id) : null);

        $book->search_aliases = BanglaTransliterator::buildAliasString([
            $book->title,
            $book->title_en,
            $book->subtitle,
            $book->slug,
            $author?->pen_name,
            $author?->pen_name_en,
            $author?->slug,
            $category?->name,
            $category?->name_en,
        ]);
    }

    public function saved(Book $book): void
    {
        CatalogCache::flush();

        if ($book->status === 'published' && ($book->wasRecentlyCreated || $book->wasChanged('status'))) {
            app(BookSocialPublisherService::class)->handleNewlyPublished($book);
        }
    }

    public function deleted(Book $book): void
    {
        CatalogCache::flush();
    }
}
