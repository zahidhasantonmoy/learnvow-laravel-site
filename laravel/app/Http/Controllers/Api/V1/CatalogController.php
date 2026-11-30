<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AuthorResource;
use App\Http\Resources\BookResource;
use App\Http\Resources\BookSummaryResource;
use App\Http\Resources\CategoryResource;
use App\Services\BookService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogController extends Controller
{
    public function __construct(
        private readonly BookService $books,
    ) {}

    public function books(Request $request): AnonymousResourceCollection
    {
        $result = $this->books->browse([
            'category' => $request->query('category'),
            'filter' => $request->query('filter'),
            'sort' => $request->query('sort'),
            'per_page' => (int) $request->query('per_page', 12),
        ]);

        return BookSummaryResource::collection($result['books'])->additional([
            'meta' => [
                'filter' => $result['filter'],
                'sort' => $result['sort'],
            ],
        ]);
    }

    public function book(string $slug): BookResource
    {
        return new BookResource($this->books->getPublishedBookBySlug($slug));
    }

    public function search(Request $request): AnonymousResourceCollection
    {
        $result = $this->books->browse([
            'q' => $request->query('q'),
            'category' => $request->query('category'),
            'filter' => $request->query('filter'),
            'sort' => $request->query('sort'),
            'per_page' => (int) $request->query('per_page', 12),
        ]);

        return BookSummaryResource::collection($result['books'])->additional([
            'meta' => [
                'query' => $result['query'],
                'filter' => $result['filter'],
                'sort' => $result['sort'],
                'did_you_mean' => $result['didYouMean'],
            ],
        ]);
    }

    public function categories(): AnonymousResourceCollection
    {
        return CategoryResource::collection($this->books->getActiveCategories());
    }

    public function author(string $slug): AuthorResource
    {
        return new AuthorResource($this->books->getApprovedAuthorBySlug($slug));
    }
}
