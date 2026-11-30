<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Follow;
use App\Services\BookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(
        private readonly BookService $books,
    ) {}

    public function home(): View
    {
        $rails = $this->books->getHomeRails();

        return view('catalog.home', $rails);
    }

    public function browse(Request $request): View
    {
        $result = $this->books->browse([
            'q' => $request->query('q'),
            'category' => $request->query('category'),
            'filter' => $request->query('filter'),
            'sort' => $request->query('sort'),
            'page' => $request->query('page'),
            'per_page' => 12,
        ]);

        $isSearchRoute = $request->routeIs('search', 'search.localized');

        return view('catalog.browse', [
            ...$result,
            'categories' => $this->books->getActiveCategories(),
            'isSearchRoute' => $isSearchRoute,
            'shouldNoIndex' => $result['isFilteredSearch'] || $isSearchRoute,
        ]);
    }

    public function category(Request $request, ?string $locale = null, ?string $slug = null): View
    {
        $resolvedSlug = $slug ?? $locale ?? '';
        $category = Category::query()
            ->where('slug', $resolvedSlug)
            ->where('is_active', true)
            ->firstOrFail();

        $result = $this->books->browse([
            'q' => $request->query('q'),
            'category' => $category->slug,
            'filter' => $request->query('filter'),
            'sort' => $request->query('sort'),
            'page' => $request->query('page'),
            'per_page' => 12,
        ]);

        // Empty category pages or filtered variants should not be indexed.
        $shouldNoIndex = $result['isFilteredSearch'] || $result['books']->total() === 0;

        return view('catalog.browse', [
            ...$result,
            'category' => $category,
            'categories' => $this->books->getActiveCategories(),
            'isSearchRoute' => false,
            'shouldNoIndex' => $shouldNoIndex,
        ]);
    }

    public function book(Request $request, ?string $locale = null, ?string $slug = null): View
    {
        $resolvedSlug = $slug ?? $locale ?? '';
        $book = $this->books->getPublishedBookBySlug($resolvedSlug);
        $cta = $this->books->resolveReaderCtaState($request->user(), $book);
        $related = $this->books->getRelatedBooks($book);

        return view('catalog.book-detail', [
            'book' => $book,
            'cta' => $cta,
            'related' => $related,
        ]);
    }

    public function author(Request $request, ?string $locale = null, ?string $slug = null): View
    {
        $resolvedSlug = $slug ?? $locale ?? '';
        $author = $this->books->getApprovedAuthorBySlug($resolvedSlug);
        $isFollowing = $request->user() !== null
            && Follow::query()
                ->where('user_id', $request->user()->id)
                ->where('author_id', $author->id)
                ->exists();

        return view('catalog.author', [
            'author' => $author,
            'isFollowing' => $isFollowing,
        ]);
    }

    public function toggleFollow(Request $request, string $slug): RedirectResponse
    {
        $author = $this->books->getApprovedAuthorBySlug($slug);
        $following = $this->books->toggleFollow($request->user(), $author);

        $displayName = app()->getLocale() === 'bn'
            ? $author->pen_name
            : ($author->pen_name_en ?: $author->pen_name);

        return back()->with('status', $following
            ? __('catalog.author.followed_notice', ['name' => $displayName])
            : __('catalog.author.unfollowed_notice', ['name' => $displayName])
        );
    }
}
