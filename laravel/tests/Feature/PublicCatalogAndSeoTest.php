<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use App\Models\Follow;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserBook;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
});

it('renders server-side home rails for guests and busts cache when a new book is published', function () {
    $response = $this->get('/en');

    $response->assertOk()
        ->assertSee('Trending Now')
        ->assertSee('New This Week')
        ->assertSee('Bestsellers')
        ->assertSee('Free Books &amp; Public-Domain Classics', false)
        ->assertSee('Browse by Category')
        ->assertSee('Gitanjali')
        ->assertSee('An Afternoon in Dhaka');

    $author = Author::query()->firstOrFail();
    $category = Category::query()->firstOrFail();

    Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'title' => 'নতুন কাব্য সংকলন',
        'title_en' => 'Brand New Cache Bust Book',
        'slug' => 'brand-new-cache-bust-book',
        'status' => 'published',
        'published_at' => now()->addMinute(),
    ]);

    // BookObserver automatically busted the home cache on save
    $this->get('/en')
        ->assertOk()
        ->assertSee('Brand New Cache Bust Book');
});

it('finds Bengali titles via transliterated queries, supports Bengali queries, and suggests did-you-mean', function () {
    // Transliterated query -> Bengali title "গীতাঞ্জলি"
    $this->get('/bn/search?q=gitanjali')
        ->assertOk()
        ->assertSee('গীতাঞ্জলি')
        ->assertSee('<meta name="robots" content="noindex, follow">', false);

    // Transliterated author alias -> Tanvir's books
    $this->getJson('/api/v1/search?q=tanvir')
        ->assertOk()
        ->assertJsonFragment(['slug' => 'an-afternoon-in-dhaka']);

    // Phonetic Bengali query -> Bengali title
    $this->getJson('/api/v1/search?q='.urlencode('গীতাঞ্জলি'))
        ->assertOk()
        ->assertJsonFragment(['slug' => 'gitanjali']);

    // Transliterated Bangla-only title with no English title_en
    $author = Author::query()->firstOrFail();
    Book::factory()->create([
        'author_id' => $author->id,
        'title' => 'বৃষ্টিভেজা সন্ধ্যা',
        'title_en' => null,
        'slug' => 'rainy-evening-bn',
        'status' => 'published',
    ]);

    $this->getJson('/api/v1/search?q=brishtibheja')
        ->assertOk()
        ->assertJsonFragment(['slug' => 'rainy-evening-bn']);

    // Misspelled query returns "did you mean" suggestion
    $this->get('/en/search?q=gitanjli')
        ->assertOk()
        ->assertSee('Did you mean')
        ->assertSee('Gitanjali');

    $this->getJson('/api/v1/search?q=gitanjli')
        ->assertOk()
        ->assertJsonPath('meta.did_you_mean', 'Gitanjali');
});

it('applies all six sort options and free/paid/subscription filter chips accurately', function () {
    // Price ascending -> free (0) first, highest last
    $asc = $this->getJson('/api/v1/books?sort=price_asc&per_page=20')->assertOk()->json('data');
    $ascPrices = array_column($asc, 'price_bdt');
    $sortedAsc = $ascPrices;
    sort($sortedAsc);
    expect($ascPrices)->toBe($sortedAsc);

    // Price descending -> highest (25000) first
    $desc = $this->getJson('/api/v1/books?sort=price_desc&per_page=20')->assertOk()->json('data');
    $descPrices = array_column($desc, 'price_bdt');
    $sortedDesc = $descPrices;
    rsort($sortedDesc);
    expect($descPrices)->toBe($sortedDesc);
    expect($descPrices[0])->toBe(25000);

    // Rating sort -> 5.0 rated books come first
    $byRating = $this->getJson('/api/v1/books?sort=rating&per_page=20')->assertOk()->json('data');
    expect($byRating[0]['rating_avg'])->toBe(5);

    // Popularity sort -> highest reads_count first
    $byPop = $this->getJson('/api/v1/books?sort=popularity&per_page=20')->assertOk()->json('data');
    expect($byPop[0]['reads_count'])->toBeGreaterThanOrEqual($byPop[count($byPop) - 1]['reads_count']);

    // Title A-Z sort
    $byTitle = $this->getJson('/api/v1/books?sort=title_az&per_page=20')->assertOk()->json('data');
    expect($byTitle[0]['title_en'])->toBe('An Afternoon in Dhaka');

    // Filter chips
    $free = $this->getJson('/api/v1/books?filter=free&per_page=20')->assertOk()->json('data');
    expect(collect($free)->every(fn ($b) => $b['is_free'] === true))->toBeTrue();

    $paid = $this->getJson('/api/v1/books?filter=paid&per_page=20')->assertOk()->json('data');
    expect(collect($paid)->every(fn ($b) => $b['is_free'] === false))->toBeTrue();

    $sub = $this->getJson('/api/v1/books?filter=subscription&per_page=20')->assertOk()->json('data');
    expect(collect($sub)->every(fn ($b) => $b['is_subscription_included'] === true))->toBeTrue();

    // Filtered browse web view is noindex
    $this->get('/en/books?filter=free')
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false);
});

it('changes book detail entitlement CTA buttons based on role, plan, and ownership', function () {
    $paidBook = Book::query()->where('slug', 'an-afternoon-in-dhaka')->firstOrFail();
    $freeBook = Book::query()->where('slug', 'gitanjali')->firstOrFail();

    // 1. Guest sees register / login prompt + sample excerpt
    $this->get('/en/books/'.$paidBook->slug)
        ->assertOk()
        ->assertSee('data-cta-mode="guest"', false)
        ->assertSee('Sign in to Buy')
        ->assertSee('Start 7-Day Free Trial')
        ->assertSee('Free Sample Preview');

    $this->get('/en/books/'.$freeBook->slug)
        ->assertOk()
        ->assertSee('data-cta-mode="guest"', false)
        ->assertSee('Create Free Account to Read');

    // 2. Free Reader (no entitlement) sees Buy + Gift + Premium CTAs on paid book
    $freeReader = User::query()->where('email', 'reader.free@learnvow.test')->firstOrFail();
    $this->actingAs($freeReader)
        ->get('/en/books/'.$paidBook->slug)
        ->assertOk()
        ->assertSee('data-cta-mode="needs_purchase"', false)
        ->assertSee('Buy Book')
        ->assertSee('Gift This Book')
        ->assertSee('Start 7-Day Free Trial');

    // 3. Pay-per-book Reader who bought the book sees Read Now (owned)
    $buyer = User::query()->where('email', 'reader.buyer@learnvow.test')->firstOrFail();
    $this->actingAs($buyer)
        ->get('/en/books/'.$paidBook->slug)
        ->assertOk()
        ->assertSee('data-cta-mode="owned"', false)
        ->assertSee('Read Now (In Your Library)');

    // 4. Active Premium Reader on subscription-included book sees Read with Premium
    $premiumReader = User::query()->where('email', 'reader.premium@learnvow.test')->firstOrFail();
    $this->actingAs($premiumReader)
        ->get('/en/books/'.$paidBook->slug)
        ->assertOk()
        ->assertSee('data-cta-mode="premium_read"', false)
        ->assertSee('Read with LearnVow Premium');

    // 5. Active Premium Reader on non-subscription book must buy it
    $nonSubBook = Book::factory()->create([
        'author_id' => $paidBook->author_id,
        'price_bdt' => 29900,
        'is_free' => false,
        'is_subscription_included' => false,
        'status' => 'published',
    ]);
    $this->actingAs($premiumReader)
        ->get('/en/books/'.$nonSubBook->slug)
        ->assertOk()
        ->assertSee('data-cta-mode="needs_purchase"', false)
        ->assertSee('Buy Book');

    // 6. Author viewing own book sees Preview (no Buy button)
    $authorOwner = $paidBook->author->user;
    $this->actingAs($authorOwner)
        ->get('/en/books/'.$paidBook->slug)
        ->assertOk()
        ->assertSee('data-cta-mode="own_book"', false)
        ->assertDontSee('data-action="buy-book"', false);

    // 7. Bengali numeral formatting option works on price
    $this->withCookie('learnvow_bn_digits', '1')
        ->get('/bn/books/'.$paidBook->slug)
        ->assertOk()
        ->assertSee('৳১৫০');
});

it('renders author public page with Person JSON-LD and allows logged-in users to follow for new-book alerts', function () {
    $author = Author::query()->where('slug', 'tanvir-ahmed')->firstOrFail();

    $this->get('/en/authors/'.$author->slug)
        ->assertOk()
        ->assertSee('Tanvir Ahmed')
        ->assertSee('"@type":"Person"', false)
        ->assertSee('"sameAs"', false)
        ->assertSee('Sign in to Follow Author');

    $reader = User::factory()->create();
    $reader->assignRole('reader');

    $this->actingAs($reader)
        ->post('/authors/'.$author->slug.'/follow')
        ->assertRedirect();

    $follow = Follow::query()
        ->where('user_id', $reader->id)
        ->where('author_id', $author->id)
        ->first();

    expect($follow)->not->toBeNull();
    expect($follow->notify_new_books)->toBeTrue();

    // Toggling again unfollows cleanly
    $this->actingAs($reader)
        ->post('/authors/'.$author->slug.'/follow')
        ->assertRedirect();

    expect(Follow::query()->where('user_id', $reader->id)->where('author_id', $author->id)->exists())->toBeFalse();
});

it('renders complete SEO meta tags, JSON-LD without fake ISBN/ratings, and dynamic XML sitemap on every public page', function () {
    $publicPages = [
        '/en',
        '/bn',
        '/en/books',
        '/en/categories/bangla-literature',
        '/en/books/an-afternoon-in-dhaka',
        '/bn/books/gitanjali',
        '/en/authors/tanvir-ahmed',
    ];

    foreach ($publicPages as $url) {
        $html = $this->get($url)->assertOk()->getContent();

        expect($html)->toContain('<title>');
        expect($html)->toContain('<meta name="description"');
        expect($html)->toContain('<link rel="canonical"');
        expect($html)->toContain('hreflang="en"');
        expect($html)->toContain('hreflang="bn"');
        expect($html)->toContain('hreflang="x-default"');
        expect($html)->toContain('property="og:title"');
        expect($html)->toContain('name="twitter:card"');
        expect($html)->toContain('"@type":"Organization"');
        expect($html)->toContain('"@type":"WebSite"');
        // Single H1 per public page
        expect(preg_match_all('/<h1\b/i', $html))->toBe(1);
    }

    // Book with 1 real review has AggregateRating and NO fake ISBN
    $reviewedBookHtml = $this->get('/en/books/an-afternoon-in-dhaka')->assertOk()->getContent();
    expect($reviewedBookHtml)
        ->toContain('"@type":"Book"')
        ->toContain('"@type":"BreadcrumbList"')
        ->toContain('"aggregateRating"')
        ->not->toContain('"isbn"');

    // Book with 0 reviews MUST NOT emit AggregateRating
    $unreviewedBookHtml = $this->get('/en/books/gitanjali')->assertOk()->getContent();
    expect($unreviewedBookHtml)
        ->toContain('"@type":"Book"')
        ->not->toContain('"aggregateRating"')
        ->not->toContain('"isbn"');

    // Category page has ItemList + BreadcrumbList
    $categoryHtml = $this->get('/en/categories/bangla-literature')->assertOk()->getContent();
    expect($categoryHtml)
        ->toContain('"@type":"ItemList"')
        ->toContain('"@type":"BreadcrumbList"');

    // Dynamic XML Sitemap includes books, authors, categories and omits drafts
    Book::factory()->draft()->create(['slug' => 'secret-draft-book']);

    $sitemap = $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->getContent();

    expect($sitemap)
        ->toContain('<urlset')
        ->toContain('/en/books/gitanjali')
        ->toContain('/bn/books/gitanjali')
        ->toContain('/en/authors/tanvir-ahmed')
        ->toContain('/en/categories/bangla-literature')
        ->not->toContain('secret-draft-book');
});

it('serves public catalog API v1 resources without exposing raw storage paths or encrypted author fields', function () {
    $this->getJson('/api/v1/categories')
        ->assertOk()
        ->assertJsonCount(5, 'data');

    $bookJson = $this->getJson('/api/v1/books/an-afternoon-in-dhaka')
        ->assertOk()
        ->assertJsonPath('data.slug', 'an-afternoon-in-dhaka')
        ->assertJsonPath('data.price_bdt', 15000)
        ->getContent();

    expect($bookJson)
        ->not->toContain('storage_path')
        ->not->toContain('books/private/')
        ->not->toContain('original_filename')
        ->not->toContain('bkash_number')
        ->not->toContain('nid_number')
        ->not->toContain('bank_account_number');

    $authorJson = $this->getJson('/api/v1/authors/tanvir-ahmed')
        ->assertOk()
        ->assertJsonPath('data.slug', 'tanvir-ahmed')
        ->getContent();

    expect($authorJson)
        ->not->toContain('bkash_number')
        ->not->toContain('nid_number')
        ->not->toContain('bank_account_number')
        ->not->toContain('id_document_path');
});
