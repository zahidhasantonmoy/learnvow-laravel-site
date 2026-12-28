<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\Category;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('hides Bestsellers rail when no paid books exist and shows it when a paid book exists', function (): void {
    $author = Author::factory()->create(['status' => 'approved']);
    $category = Category::factory()->create(['is_active' => true]);

    Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'published',
        'is_free' => true,
        'price_bdt' => 0,
    ]);

    $this->get('/en')
        ->assertOk()
        ->assertDontSee('id="rail-bestsellers"', false);

    Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'published',
        'is_free' => false,
        'price_bdt' => 15000,
    ]);

    // Flush home rails cache
    \Illuminate\Support\Facades\Cache::flush();

    $this->get('/en')
        ->assertOk()
        ->assertSee('id="rail-bestsellers"', false);
});

it('converts all ৳99 prices on home page in Bengali numeral mode and keeps ?redirect= on gated links', function (): void {
    $author = Author::factory()->create(['status' => 'approved', 'slug' => 'qa-author']);
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'published',
        'is_free' => true,
        'slug' => 'qa-book',
    ]);

    $home = $this->withCookie('learnvow_bn_digits', '1')->get('/en');
    $home->assertOk()
        ->assertSee('৳৯৯')
        ->assertSee('/en/login?redirect='.urlencode('/en').'&amp;tab=register', false);

    $body = \Illuminate\Support\Str::after($home->getContent(), '<body');
    expect($body)->not->toContain('৳99');

    $this->get('/en/authors/qa-author')
        ->assertOk()
        ->assertSee('/en/login?redirect='.urlencode('/en/authors/qa-author'), false);

    $this->get('/en/books/qa-book')
        ->assertOk()
        ->assertSee('/en/login?redirect='.urlencode('/en/books/qa-book').'&amp;tab=register', false)
        ->assertSee('Save to Wishlist');

    $this->get('/en/clubs')
        ->assertOk()
        ->assertSee('Sign in to Join or Start a Circle');

    $this->get('/en/login?tab=register')
        ->assertOk()
        ->assertSee('Create your free LearnVow Reader account in seconds');
});

it('serves bilingual /about and /contact pages and validates/accepts contact form submissions', function (): void {
    $this->get('/about')->assertOk()->assertSee('About LearnVow');
    $this->get('/bn/about')->assertOk()->assertSee('LearnVow সম্পর্কে');
    $this->get('/contact')->assertOk()->assertSee('Contact Us');
    $this->get('/bn/contact')->assertOk()->assertSee('যোগাযোগ করুন');

    $this->from('/contact')->post('/contact', [
        'name' => '',
        'email' => 'not-an-email',
        'subject' => '',
        'message' => 'short',
    ])->assertRedirect('/contact')
        ->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

    $this->from('/contact')->post('/contact', [
        'name' => 'QA Visitor',
        'email' => 'visitor@example.com',
        'subject' => 'Question about reading',
        'message' => 'Hello, I have a question about LearnVow books and accounts.',
    ])->assertRedirect('/contact')
        ->assertSessionHas('status');

    // Honeypot silently accepts without error
    $this->from('/contact')->post('/contact', [
        'website' => 'https://spam.example.com',
        'name' => 'Bot',
        'email' => 'bot@example.com',
        'subject' => 'Spam',
        'message' => 'Spam message here.',
    ])->assertRedirect('/contact')
        ->assertSessionHas('status');
});

it('ships a non-empty favicon.ico, favicon.svg, and icon link tags in layout', function (): void {
    $icoPath = public_path('favicon.ico');
    $svgPath = public_path('favicon.svg');

    expect(is_file($icoPath))->toBeTrue()
        ->and(filesize($icoPath))->toBeGreaterThan(0)
        ->and(is_file($svgPath))->toBeTrue();

    $this->get('/en')
        ->assertOk()
        ->assertSee('href="/favicon.svg"', false)
        ->assertSee('href="/favicon.ico"', false);
});
