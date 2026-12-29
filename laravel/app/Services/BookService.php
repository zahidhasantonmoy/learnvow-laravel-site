<?php

namespace App\Services;

use App\Models\Author;
use App\Models\Banner;
use App\Models\Book;
use App\Models\Category;
use App\Models\Follow;
use App\Models\Page;
use App\Models\User;
use App\Models\UserBook;
use App\Support\BanglaTransliterator;
use App\Support\CatalogCache;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class BookService
{
    public const VALID_SORTS = [
        'popularity',
        'newest',
        'rating',
        'price_asc',
        'price_desc',
        'title_az',
    ];

    public const VALID_FILTERS = [
        'free',
        'paid',
        'subscription',
    ];

    public function __construct(
        private readonly EntitlementService $entitlements,
    ) {}

    /**
     * Cached Home page rails (Redis tag-based in production; auto-busted on book publish/update).
     *
     * @return array<string, mixed>
     */
    public function getHomeRails(): array
    {
        return CatalogCache::remember(
            [CatalogCache::TAG_CATALOG, CatalogCache::TAG_HOME],
            'learnvow:home:rails',
            600,
            function (): array {
                $base = fn (): Builder => Book::query()
                    ->published()
                    ->with(['author:id,pen_name,pen_name_en,slug,type', 'category:id,name,name_en,slug', 'media']);

                $trending = $base()->orderByDesc('reads_count')->orderByDesc('rating_avg')->orderByDesc('id')->limit(6)->get();
                $trendingIds = $trending->pluck('id')->all();

                $newThisWeekQuery = $base()->orderByDesc('published_at')->orderByDesc('id');
                if ($trendingIds !== [] && (clone $newThisWeekQuery)->whereNotIn('id', $trendingIds)->count() >= 6) {
                    $newThisWeekQuery->whereNotIn('id', $trendingIds);
                }
                $newThisWeek = $newThisWeekQuery->limit(6)->get();
                $shownIds = array_values(array_unique(array_merge($trendingIds, $newThisWeek->pluck('id')->all())));

                $bestsellers = $base()
                    ->where('is_free', false)
                    ->orderByDesc('reads_count')
                    ->orderByDesc('rating_count')
                    ->limit(6)
                    ->get();

                $freeBooksQuery = $base()
                    ->where('is_free', true)
                    ->orderByDesc('is_public_domain')
                    ->orderByDesc('reads_count')
                    ->orderByRaw("CASE WHEN language = 'bn' THEN 0 ELSE 1 END")
                    ->orderByDesc('id');
                if ($shownIds !== [] && (clone $freeBooksQuery)->whereNotIn('id', $shownIds)->count() >= 6) {
                    $freeBooksQuery->whereNotIn('id', $shownIds);
                }
                $freeBooks = $freeBooksQuery->limit(6)->get();

                // Load active promotions ONCE across all unique paid home-rail books (1 query total, zero N+1).
                $allHomeRails = [$trending, $newThisWeek, $bestsellers, $freeBooks];
                $paidBookIds = [];
                foreach ($allHomeRails as $rail) {
                    foreach ($rail as $railBook) {
                        if (! $railBook->is_free && ! $railBook->is_public_domain) {
                            $paidBookIds[$railBook->id] = $railBook->id;
                        }
                    }
                }
                $promosByBook = $paidBookIds !== []
                    ? \App\Models\AuthorPromotion::query()
                        ->whereIn('book_id', array_values($paidBookIds))
                        ->currentlyRunning()
                        ->get()
                        ->groupBy('book_id')
                    : collect();
                foreach ($allHomeRails as $rail) {
                    foreach ($rail as $railBook) {
                        $railBook->setRelation('promotions', $promosByBook->get($railBook->id, collect()));
                    }
                }

                return [
                    'banners' => $this->queryActiveBanners('home_hero'),
                    'midBanners' => $this->queryActiveBanners('home_mid'),
                    'trending' => $trending,
                    'newThisWeek' => $newThisWeek,
                    'bestsellers' => $bestsellers,
                    'freeBooks' => $freeBooks,
                    'categories' => $this->getActiveCategories(),
                ];
            }
        );
    }

    /**
     * Fetch active, schedule-eligible banners for a placement slot.
     *
     * @return Collection<int, Banner>
     */
    public function getActiveBanners(string $placement): Collection
    {
        return CatalogCache::remember(
            [CatalogCache::TAG_CATALOG],
            'learnvow:banners:'.$placement,
            300,
            fn (): Collection => $this->queryActiveBanners($placement),
        );
    }

    /**
     * @return Collection<int, Banner>
     */
    private function queryActiveBanners(string $placement): Collection
    {
        $now = now();

        return Banner::query()
            ->where('placement', $placement)
            ->where('is_active', true)
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $query) use ($now): void {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now);
            })
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @return Collection<int, Category>
     */
    public function getActiveCategories(): Collection
    {
        return CatalogCache::remember(
            [CatalogCache::TAG_CATALOG, CatalogCache::TAG_CATEGORIES],
            'learnvow:categories:active',
            900,
            function (): Collection {
                return Category::query()
                    ->where('is_active', true)
                    ->withCount(['books as published_books_count' => fn (Builder $q) => $q->where('status', 'published')])
                    ->orderBy('sort_order')
                    ->get();
            }
        );
    }

    /**
     * Browse & Scout search with Bengali/transliterated matching, filter chips, 6 sorts, and "Did you mean?".
     *
     * @param  array{q?: ?string, category?: ?string, filter?: ?string, sort?: ?string, per_page?: int}  $params
     * @return array{
     *     books: LengthAwarePaginator,
     *     query: string,
     *     category: ?Category,
     *     filter: ?string,
     *     sort: string,
     *     didYouMean: ?string,
     *     isFilteredSearch: bool
     * }
     */
    public function browse(array $params = []): array
    {
        $queryText = trim((string) ($params['q'] ?? ''));
        $categorySlug = isset($params['category']) && trim((string) $params['category']) !== ''
            ? trim((string) $params['category'])
            : null;
        $filter = isset($params['filter']) && in_array($params['filter'], self::VALID_FILTERS, true)
            ? $params['filter']
            : null;
        $sort = isset($params['sort']) && in_array($params['sort'], self::VALID_SORTS, true)
            ? $params['sort']
            : 'popularity';
        $perPage = min(max((int) ($params['per_page'] ?? 12), 1), 48);

        $category = $categorySlug !== null
            ? Category::query()->where('slug', $categorySlug)->where('is_active', true)->first()
            : null;

        $matchedIds = null;
        if ($queryText !== '') {
            $matchedIds = $this->runScoutSearchIds($queryText);
        }

        $eloquent = Book::query()
            ->published()
            ->with(['author:id,pen_name,pen_name_en,slug,type', 'category:id,name,name_en,slug', 'tags:id,name,name_en,slug', 'promotions', 'media']);

        if ($matchedIds !== null) {
            if ($matchedIds === []) {
                $eloquent->whereRaw('1 = 0');
            } else {
                $eloquent->whereIn('books.id', $matchedIds);
            }
        }

        if ($category !== null) {
            $eloquent->where('category_id', $category->id);
        } elseif ($categorySlug !== null) {
            $eloquent->whereRaw('1 = 0');
        }

        $this->applyFilter($eloquent, $filter);
        $this->applySort($eloquent, $sort);

        $books = $eloquent->paginate($perPage)->withQueryString();

        $didYouMean = ($queryText !== '' && $books->total() === 0)
            ? $this->suggestDidYouMean($queryText)
            : null;

        $isFilteredSearch = $queryText !== ''
            || $filter !== null
            || ($sort !== 'popularity' && isset($params['sort']))
            || (isset($params['page']) && (int) $params['page'] > 1);

        return [
            'books' => $books,
            'query' => $queryText,
            'category' => $category,
            'filter' => $filter,
            'sort' => $sort,
            'didYouMean' => $didYouMean,
            'isFilteredSearch' => $isFilteredSearch,
        ];
    }

    public function getPublishedBookBySlug(string $slug): Book
    {
        return Book::query()
            ->published()
            ->where('slug', $slug)
            ->with([
                'author:id,user_id,pen_name,pen_name_en,slug,bio,bio_en,type,website_url,social_links',
                'category:id,name,name_en,slug',
                'tags:id,name,name_en,slug',
                'files' => fn ($q) => $q->where('is_active', true),
                'reviews' => fn ($q) => $q->where('status', 'published')->with('user:id,name')->latest(),
                'promotions' => fn ($q) => $q->currentlyRunning(),
                'media',
            ])
            ->firstOrFail();
    }

    /**
     * @return Collection<int, Book>
     */
    public function getRelatedBooks(Book $book, int $limit = 4): Collection
    {
        return Book::query()
            ->published()
            ->where('id', '!=', $book->id)
            ->where(function (Builder $q) use ($book): void {
                if ($book->category_id !== null) {
                    $q->where('category_id', $book->category_id);
                }
                $q->orWhere('author_id', $book->author_id);
            })
            ->with([
                'author:id,pen_name,pen_name_en,slug',
                'category:id,name,name_en,slug',
                'promotions' => fn ($q) => $q->currentlyRunning(),
                'media',
            ])
            ->orderByDesc('reads_count')
            ->limit($limit)
            ->get();
    }

    /**
     * Compute deterministic CTA state using EntitlementService::resolve() as the single authority.
     *
     * @return array{
     *     mode: string,
     *     entitlement: string,
     *     is_drm_free: bool,
     *     can_read: bool,
     *     show_buy: bool,
     *     show_gift: bool,
     *     show_premium_cta: bool,
     *     show_register_prompt: bool,
     *     is_own_book: bool,
     *     primary_action: string
     * }
     */
    public function resolveReaderCtaState(?User $user, Book $book): array
    {
        $access = $this->entitlements->resolve($user, $book);
        $isDrmFree = $book->is_free || $book->is_public_domain;

        // Guest (not logged in)
        if ($user === null) {
            return [
                'mode' => 'guest',
                'entitlement' => $access,
                'is_drm_free' => $isDrmFree,
                'can_read' => $isDrmFree,
                'show_buy' => ! $isDrmFree,
                'show_gift' => ! $isDrmFree,
                'show_premium_cta' => ! $isDrmFree && $book->is_subscription_included,
                'show_register_prompt' => true,
                'is_own_book' => false,
                'primary_action' => $isDrmFree ? 'register_free' : 'login_to_buy',
            ];
        }

        // Blocked user (banned/suspended) — EntitlementService::resolve() returns 'none'
        if ($access === EntitlementService::ACCESS_NONE) {
            return [
                'mode' => 'blocked',
                'entitlement' => $access,
                'is_drm_free' => $isDrmFree,
                'can_read' => false,
                'show_buy' => false,
                'show_gift' => false,
                'show_premium_cta' => false,
                'show_register_prompt' => false,
                'is_own_book' => false,
                'primary_action' => 'blocked',
            ];
        }

        // Author viewing own book (Edge Case 4: cannot buy own book)
        if ($book->author?->user_id === $user->id) {
            return [
                'mode' => 'own_book',
                'entitlement' => $access,
                'is_drm_free' => $isDrmFree,
                'can_read' => true,
                'show_buy' => false,
                'show_gift' => false,
                'show_premium_cta' => false,
                'show_register_prompt' => false,
                'is_own_book' => true,
                'primary_action' => 'read_own',
            ];
        }

        // Free / public-domain book (DRM-free by design)
        if ($isDrmFree) {
            return [
                'mode' => 'free_book',
                'entitlement' => $access,
                'is_drm_free' => true,
                'can_read' => true,
                'show_buy' => false,
                'show_gift' => false,
                'show_premium_cta' => false,
                'show_register_prompt' => false,
                'is_own_book' => false,
                'primary_action' => 'read_free',
            ];
        }

        // Owned or gifted entitlement
        if ($access === EntitlementService::ACCESS_OWNED) {
            return [
                'mode' => 'owned',
                'entitlement' => $access,
                'is_drm_free' => false,
                'can_read' => true,
                'show_buy' => false,
                'show_gift' => true,
                'show_premium_cta' => false,
                'show_register_prompt' => false,
                'is_own_book' => false,
                'primary_action' => 'read_owned',
            ];
        }

        // Active Premium + book included in subscription
        if ($access === EntitlementService::ACCESS_PREMIUM) {
            return [
                'mode' => 'premium_read',
                'entitlement' => $access,
                'is_drm_free' => false,
                'can_read' => true,
                'show_buy' => true,
                'show_gift' => true,
                'show_premium_cta' => false,
                'show_register_prompt' => false,
                'is_own_book' => false,
                'primary_action' => 'read_premium',
            ];
        }

        // Suspended author's books stop selling (Edge Case 6); existing owners above already returned 'owned'.
        if ($book->isAuthorSuspended()) {
            return [
                'mode' => 'blocked',
                'entitlement' => $access,
                'is_drm_free' => false,
                'can_read' => false,
                'show_buy' => false,
                'show_gift' => false,
                'show_premium_cta' => false,
                'show_register_prompt' => false,
                'is_own_book' => false,
                'primary_action' => 'blocked',
            ];
        }

        // Logged-in Reader without entitlement for paid book (access === 'sample')
        return [
            'mode' => 'needs_purchase',
            'entitlement' => $access,
            'is_drm_free' => false,
            'can_read' => false,
            'show_buy' => true,
            'show_gift' => true,
            'show_premium_cta' => $book->is_subscription_included && ! $user->canUsePremium(),
            'show_register_prompt' => false,
            'is_own_book' => false,
            'primary_action' => 'buy',
        ];
    }

    public function getApprovedAuthorBySlug(string $slug): Author
    {
        return Author::query()
            ->where('slug', $slug)
            ->where('status', 'approved')
            ->with([
                'books' => fn ($q) => $q->where('status', 'published')
                    ->with(['category:id,name,name_en,slug', 'media'])
                    ->orderByDesc('published_at'),
            ])
            ->withCount('followers')
            ->firstOrFail();
    }

    /**
     * Toggle author follow + new-book alert preference for a logged-in user.
     */
    public function toggleFollow(User $user, Author $author): bool
    {
        $existing = Follow::query()
            ->where('user_id', $user->id)
            ->where('author_id', $author->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();

            return false;
        }

        Follow::query()->create([
            'user_id' => $user->id,
            'author_id' => $author->id,
            'notify_new_books' => true,
        ]);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function getSitemapEntities(): array
    {
        return [
            'books' => Book::query()->published()->select(['slug', 'updated_at'])->orderByDesc('updated_at')->get(),
            'authors' => Author::query()->where('status', 'approved')->select(['slug', 'updated_at'])->orderBy('slug')->get(),
            'categories' => Category::query()
                ->where('is_active', true)
                ->whereHas('books', fn (Builder $q) => $q->where('status', 'published'))
                ->select(['slug', 'updated_at'])
                ->orderBy('sort_order')
                ->get(),
            'pages' => Page::query()->where('is_published', true)->select(['slug', 'updated_at'])->orderBy('slug')->get(),
            'series' => Book::query()
                ->published()
                ->whereNotNull('series_slug')
                ->select('series_slug')
                ->distinct()
                ->pluck('series_slug'),
            'clubs' => \App\Models\ReadingCircle::query()
                ->where('status', 'active')
                ->where('is_public', true)
                ->select(['slug', 'updated_at'])
                ->orderByDesc('updated_at')
                ->get(),
        ];
    }

    /**
     * Execute Laravel Scout search across original query and transliterated query tokens.
     *
     * @return array<int, int>
     */
    private function runScoutSearchIds(string $queryText): array
    {
        $terms = [$queryText];

        $transliterated = BanglaTransliterator::toLatin($queryText);
        if ($transliterated !== '' && mb_strtolower($transliterated) !== mb_strtolower($queryText)) {
            $terms[] = $transliterated;
        }

        $ids = [];
        foreach (array_unique($terms) as $term) {
            $found = Book::search($term)
                ->query(fn (Builder $q) => $q->where('status', 'published'))
                ->keys()
                ->all();

            foreach ($found as $id) {
                $ids[(int) $id] = (int) $id;
            }
        }

        // Multi-word fallback: if phrase search matched nothing, intersect individual token matches
        if ($ids === [] && str_contains($queryText, ' ')) {
            $words = array_values(array_filter(preg_split('/\s+/', $queryText) ?: [], fn (string $w) => mb_strlen($w) >= 2));
            foreach ($words as $word) {
                $wordIds = Book::search($word)
                    ->query(fn (Builder $q) => $q->where('status', 'published'))
                    ->keys()
                    ->map(fn ($id) => (int) $id)
                    ->all();

                foreach ($wordIds as $id) {
                    $ids[$id] = $id;
                }
            }
        }

        return array_values($ids);
    }

    private function applyFilter(Builder $query, ?string $filter): void
    {
        match ($filter) {
            'free' => $query->where('is_free', true),
            'paid' => $query->where('is_free', false),
            'subscription' => $query->where('is_subscription_included', true),
            default => null,
        };
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'price_asc' => $query->orderBy('price_bdt')->orderByDesc('reads_count')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('price_bdt')->orderByDesc('reads_count')->orderByDesc('id'),
            'rating' => $query->orderByDesc('rating_avg')->orderByDesc('rating_count')->orderByDesc('id'),
            'newest' => $query->orderByDesc('published_at')->orderByDesc('id'),
            'title_az' => $query->orderByRaw('COALESCE(NULLIF(title_en, ""), title) ASC')->orderBy('id'),
            default => $query->orderByDesc('reads_count')->orderByDesc('rating_avg')->orderByDesc('id'),
        };
    }

    /**
     * Basic Levenshtein "Did you mean?" suggestion over published titles & approved authors.
     */
    private function suggestDidYouMean(string $queryText): ?string
    {
        $needle = mb_strtolower(trim($queryText));
        if (mb_strlen($needle) < 3) {
            return null;
        }

        $candidates = [];
        Book::query()
            ->published()
            ->select(['title', 'title_en', 'slug'])
            ->get()
            ->each(function (Book $book) use (&$candidates): void {
                if ($book->title_en) {
                    $candidates[] = $book->title_en;
                }
                $candidates[] = $book->title;
                $candidates[] = str_replace('-', ' ', $book->slug);
            });

        Author::query()
            ->where('status', 'approved')
            ->select(['pen_name', 'pen_name_en'])
            ->get()
            ->each(function (Author $author) use (&$candidates): void {
                if ($author->pen_name_en) {
                    $candidates[] = $author->pen_name_en;
                }
                $candidates[] = $author->pen_name;
            });

        $bestMatch = null;
        $bestScore = PHP_INT_MAX;
        $needleLatin = BanglaTransliterator::toLatin($needle) ?: $needle;

        foreach (array_unique($candidates) as $candidate) {
            $candLower = mb_strtolower($candidate);
            $candLatin = BanglaTransliterator::toLatin($candLower) ?: $candLower;

            $distFull = min(
                levenshtein(substr($needle, 0, 255), substr($candLower, 0, 255)),
                levenshtein(substr($needleLatin, 0, 255), substr($candLatin, 0, 255))
            );

            $distWords = PHP_INT_MAX;
            foreach (preg_split('/\s+/', $candLatin) ?: [] as $word) {
                if (strlen($word) >= 3) {
                    $distWords = min($distWords, levenshtein(substr($needleLatin, 0, 255), substr($word, 0, 255)));
                }
            }

            $distance = min($distFull, $distWords);
            $maxAllowed = max(2, (int) floor(strlen($needleLatin) * 0.4));

            if ($distance > 0 && $distance <= $maxAllowed && $distance < $bestScore) {
                $bestScore = $distance;
                $bestMatch = $candidate;
            }
        }

        return $bestMatch;
    }
}
