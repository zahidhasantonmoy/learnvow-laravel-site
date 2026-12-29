<?php

use App\Models\Author;
use App\Models\AuthorPromotion;
use App\Models\Book;
use App\Models\Category;
use App\Models\ReadingCircle;
use App\Models\User;
use App\Services\ReadingCircleService;
use App\Support\BnNumeral;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('C2-GUEST-002: blocks guests and non-members from viewing or joining private Reading Circles while allowing owner, members, and staff', function (): void {
    $owner = User::factory()->create(['status' => 'active']);
    $owner->syncRoles(['reader']);
    $stranger = User::factory()->create(['status' => 'active']);
    $stranger->syncRoles(['reader']);
    $admin = User::factory()->create(['status' => 'active']);
    $admin->syncRoles(['admin', 'reader']);

    $circle = app(ReadingCircleService::class)->createCircle(
        owner: $owner,
        name: 'Private Book Club',
        isPublic: false,
    );

    // Guest -> 403 on web and API
    $this->get("/en/clubs/{$circle->slug}")->assertForbidden();
    $this->getJson("/api/v1/clubs/{$circle->slug}")->assertForbidden();

    // Non-member -> 403 on view & join (web, API, and service)
    $this->actingAs($stranger, 'web')
        ->get("/en/clubs/{$circle->slug}")
        ->assertForbidden();

    Sanctum::actingAs($stranger);
    $this->getJson("/api/v1/clubs/{$circle->slug}")->assertForbidden();
    $this->postJson("/api/v1/clubs/{$circle->slug}/join")->assertForbidden();

    expect(fn () => app(ReadingCircleService::class)->joinCircle($circle, $stranger))
        ->toThrow(AuthorizationException::class);

    // Owner and Admin CAN view
    $this->actingAs($owner, 'web')
        ->get("/en/clubs/{$circle->slug}")
        ->assertOk()
        ->assertSee('Private Book Club');

    $this->actingAs($admin, 'web')
        ->get("/en/clubs/{$circle->slug}")
        ->assertOk();
});

it('C2-GUEST-003: applies throttle middleware on public catalog APIs and tighter throttle on in-book search', function (): void {
    $booksRoute = Route::getRoutes()->getByName('api.v1.books.index');
    $searchRoute = Route::getRoutes()->getByName('api.v1.books.inbook_search');
    $dictRoute = Route::getRoutes()->getByName('api.v1.dictionary.lookup');

    expect($booksRoute?->gatherMiddleware())->toContain('throttle:60,1')
        ->and($dictRoute?->gatherMiddleware())->toContain('throttle:60,1')
        ->and($searchRoute?->gatherMiddleware())->toContain('throttle:20,1');
});

it('C2-GUEST-004/005: configures www->apex 301 redirect, immutable hashed asset caching, and non-immutable sw.js in .htaccess', function (): void {
    $htaccess = (string) file_get_contents(public_path('.htaccess'));

    expect($htaccess)
        ->toContain('RewriteCond %{HTTP_HOST} ^www\.vynixcore\.top$ [NC]')
        ->toContain('RewriteRule ^ https://vynixcore.top%{REQUEST_URI} [R=301,L]')
        ->toContain('Cache-Control "public, max-age=31536000, immutable"')
        ->toContain('<Files "sw.js">')
        ->toContain('Cache-Control "no-cache, max-age=0, must-revalidate"');
});

it('C2-GUEST-006: keeps pagination deterministic across tied sort columns and shows Promo badge + effective price on book cards', function (): void {
    $author = Author::factory()->create(['status' => 'approved', 'pen_name_en' => 'Girish Chandra Ghosh']);
    $category = Category::factory()->create(['is_active' => true]);

    $b1 = Book::factory()->create(['author_id' => $author->id, 'category_id' => $category->id, 'status' => 'published', 'price_bdt' => 15000, 'reads_count' => 10, 'rating_avg' => 4.5, 'rating_count' => 2]);
    $b2 = Book::factory()->create(['author_id' => $author->id, 'category_id' => $category->id, 'status' => 'published', 'price_bdt' => 15000, 'reads_count' => 10, 'rating_avg' => 4.5, 'rating_count' => 2]);
    $b3 = Book::factory()->create(['author_id' => $author->id, 'category_id' => $category->id, 'status' => 'published', 'price_bdt' => 15000, 'reads_count' => 10, 'rating_avg' => 4.5, 'rating_count' => 2]);

    $page1 = $this->getJson('/api/v1/books?sort=popularity&per_page=2&page=1')->assertOk()->json('data');
    $page2 = $this->getJson('/api/v1/books?sort=popularity&per_page=2&page=2')->assertOk()->json('data');

    $ids = array_merge(array_column($page1, 'id'), array_column($page2, 'id'));
    expect($ids)->toBe([$b3->id, $b2->id, $b1->id])
        ->and(count($ids))->toBe(count(array_unique($ids)));

    AuthorPromotion::query()->create([
        'author_id' => $author->id,
        'book_id' => $b1->id,
        'type' => 'discount',
        'discount_percent' => 20,
        'promo_price_poisha' => 12000,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDay(),
        'status' => 'active',
    ]);

    $cardHtml = view('components.book-card', ['book' => $b1->fresh(['author', 'category', 'promotions'])])->render();
    expect($cardHtml)
        ->toContain('Promo')
        ->toContain('৳120')
        ->toContain('৳150')
        ->toContain('line-clamp-2 break-words')
        ->not->toContain('mt-1 truncate');
});

it('C2-GUEST-007/008: localizes BN pagination & 404 year, fixes singular/plural count, caches sitemap with blog/guides, and updates robots.txt', function (): void {
    // 1. BN pagination numerals
    app()->setLocale('bn');
    $paginator = new LengthAwarePaginator(
        items: collect(range(1, 12)),
        total: 36,
        perPage: 12,
        currentPage: 1,
        options: ['path' => '/bn/books'],
    );
    $paginationHtml = view('vendor.pagination.tailwind', [
        'paginator' => $paginator,
        'elements' => [[1 => '/bn/books?page=1', 2 => '/bn/books?page=2', 3 => '/bn/books?page=3']],
    ])->render();
    expect($paginationHtml)
        ->toContain(BnNumeral::convert('36'))
        ->toContain('দেখানো হচ্ছে')
        ->toContain('পরবর্তী');

    // 2. 404 page uses LearnVow brand & Bengali year under /bn
    $this->get('/bn/non-existent-page-xyz-c2')
        ->assertNotFound()
        ->assertSee('LearnVow')
        ->assertSee(BnNumeral::convert((string) date('Y')));

    // 3. Singular/plural results count ("1 book found" vs "2 books found")
    $author = Author::factory()->create(['status' => 'approved']);
    $category = Category::factory()->create(['is_active' => true]);
    $uniqueBook = Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'title' => 'Unique Singular Match',
        'title_en' => 'Unique Singular Match',
        'status' => 'published',
    ]);
    $this->get('/en/search?q=Unique+Singular+Match')
        ->assertOk()
        ->assertSee('1 book found')
        ->assertDontSee('1 books found');

    // Duplicate English subtitle identical to title is suppressed on book-card
    $card = view('components.book-card', ['book' => $uniqueBook->fresh(['author', 'category', 'promotions'])])->render();
    expect(substr_count($card, 'Unique Singular Match'))->toBeLessThanOrEqual(3); // title attribute + link + fallback/alt (no extra duplicate <p>)

    // 4. Sitemap Cache-Control + blog/policy/guide entries
    $sitemapRes = $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('/en/blog')
        ->assertSee('/en/blog/how-learnvow-80-percent-royalty-works')
        ->assertSee('/en/royalty-policy')
        ->assertSee('/en/publishing-guide');
    expect((string) $sitemapRes->headers->get('Cache-Control'))->toContain('max-age=3600');

    // 5. robots.txt blocks private/search/auth routes
    $robots = (string) file_get_contents(public_path('robots.txt'));
    foreach (['/search', '/en/my-library', '/bn/my-library', '/login', '/forgot-password', '/reset-password/', '/reports'] as $path) {
        expect($robots)->toContain('Disallow: '.$path);
    }
});

it('C2-GUEST-009: standardizes email domain to vynixcore.top across about, contact, and copyright pages', function (): void {
    foreach (['/en/about', '/en/contact', '/en/legal/copyright', '/bn/legal/copyright'] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertDontSee('copyright@learnvow.com')
            ->assertSee('vynixcore.top');
    }
});
