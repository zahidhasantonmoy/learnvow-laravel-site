<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\BookFile;
use App\Models\Category;
use App\Models\User;
use App\Models\UserBook;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    Storage::fake('r2');
});

/**
 * A fixed-layout (PDF) book. Defaults to PAID + not public-domain — the case that
 * `PdfReaderStreamingTest` never covered, which is how the full-PDF leak stayed hidden.
 */
function guestAuditPdfBook(array $overrides = []): Book
{
    $author = Author::factory()->create(['status' => 'approved']);
    $category = Category::factory()->create();

    $book = Book::factory()->create(array_merge([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'published',
        'published_at' => now()->subDay(),
        'is_free' => false,
        'is_public_domain' => false,
        'is_subscription_included' => false,
        'price_bdt' => 15000,
        'sample_percent' => 10,
        'page_count' => 12,
        'sample_excerpt' => 'নমুনা অনুচ্ছেদ — গেস্ট পাঠকের জন্য উন্মুক্ত।',
    ], $overrides));

    Storage::disk('r2')->put("books/private/{$book->slug}/book.pdf", '%PDF-1.4-FAKE-CONTENT-1234567890');

    BookFile::factory()->create([
        'book_id' => $book->id,
        'type' => 'pdf',
        'disk' => 'r2',
        'storage_path' => "books/private/{$book->slug}/book.pdf",
        'size_bytes' => 32,
        'is_fixed_layout' => true,
        'is_active' => true,
    ]);

    return $book->fresh(['files', 'author']);
}

/** A reflowable paid book with chapters, sample boundary at chapter 1 of 5 (20%). */
function guestAuditEpubBook(array $overrides = [], int $chapterCount = 5): Book
{
    $author = Author::factory()->create(['status' => 'approved']);
    $category = Category::factory()->create();

    $book = Book::factory()->create(array_merge([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'published',
        'published_at' => now()->subDay(),
        'is_free' => false,
        'is_public_domain' => false,
        'is_subscription_included' => false,
        'price_bdt' => 15000,
        'sample_percent' => 20,
        'sample_excerpt' => 'নমুনা অনুচ্ছেদ — গেস্ট পাঠকের জন্য উন্মুক্ত।',
    ], $overrides));

    for ($i = 1; $i <= $chapterCount; $i++) {
        $html = "<h2>অধ্যায় {$i}</h2><p>বাংলা পাঠ — অধ্যায় নম্বর {$i}।</p>";

        BookChapter::factory()->create([
            'book_id' => $book->id,
            'chapter_number' => $i,
            'title' => "অধ্যায় {$i}",
            'title_en' => "Chapter {$i}",
            'slug' => "chapter-{$i}",
            'content_html' => $html,
            'word_count' => 400,
            'estimated_minutes' => 3,
            'size_bytes' => strlen($html),
            'is_sample' => $i === 1,
        ]);
    }

    return $book->fresh(['chapters', 'files', 'author']);
}

function guestAuditOwner(Book $book): User
{
    $reader = User::factory()->create(['status' => 'active', 'email_verified_at' => now()]);
    $reader->assignRole('reader');

    UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);

    return $reader;
}

// ---------------------------------------------------------------------------
// P0 — paid fixed-layout PDF must never leave the server for a Guest
// ---------------------------------------------------------------------------

it('refuses PDF metadata to a Guest for a paid fixed-layout book and hands out no signed URL', function (): void {
    $book = guestAuditPdfBook();

    $response = $this->getJson("/api/v1/books/{$book->slug}/pdf");

    $response->assertForbidden();
    expect(json_encode($response->json()))->not->toContain('pdf_url');
});

it('refuses to stream a paid PDF to a Guest even with a validly signed URL', function (): void {
    $book = guestAuditPdfBook();

    // The signature is genuine — only the entitlement is missing. This is the regression
    // test for the leak where uid=0 short-circuited every check and streamed the whole file.
    $signed = URL::temporarySignedRoute('api.v1.books.pdf.stream', now()->addMinutes(10), [
        'slug' => $book->slug,
        'uid' => 0,
    ]);

    $this->get($signed)->assertForbidden();
});

it('streams a paid PDF in full to its owner over both session and Sanctum token auth', function (): void {
    $book = guestAuditPdfBook();
    $owner = guestAuditOwner($book);

    // Cookie/session client (web reader).
    $meta = $this->actingAs($owner)->getJson("/api/v1/books/{$book->slug}/pdf")->assertOk();
    $signed = $meta->json('data.pdf_url');
    expect($signed)->toContain("/api/v1/books/{$book->slug}/pdf/stream");

    $full = $this->actingAs($owner)->get($signed);
    $full->assertOk();
    expect($full->streamedContent())->toBe('%PDF-1.4-FAKE-CONTENT-1234567890');

    // Bearer-token client (Flutter app) must NOT be treated as a Guest.
    Sanctum::actingAs($owner);
    $tokenMeta = $this->getJson("/api/v1/books/{$book->slug}/pdf")->assertOk();
    $this->get($tokenMeta->json('data.pdf_url'))->assertOk();
});

it('still serves a free public-domain PDF to a Guest', function (): void {
    $book = guestAuditPdfBook([
        'is_free' => true,
        'is_public_domain' => true,
        'price_bdt' => 0,
    ]);

    $meta = $this->getJson("/api/v1/books/{$book->slug}/pdf")->assertOk();
    $this->get($meta->json('data.pdf_url'))->assertOk();
});

it('does not reveal whether an unpublished slug exists when a Guest asks for its PDF', function (): void {
    $book = guestAuditPdfBook(['status' => 'draft', 'published_at' => null]);

    $this->getJson("/api/v1/books/{$book->slug}/pdf")->assertNotFound();
    $this->getJson('/api/v1/books/this-slug-does-not-exist/pdf')->assertNotFound();
});

// ---------------------------------------------------------------------------
// P1 — a signed URL is not a bearer token
// ---------------------------------------------------------------------------

it('refuses a signed full-chapter URL minted for another user when the request carries no session', function (): void {
    $book = guestAuditEpubBook();
    $owner = guestAuditOwner($book);

    $signed = URL::temporarySignedRoute('api.v1.chapters.stream', now()->addMinutes(10), [
        'slug' => $book->slug,
        'chapter' => $book->chapters->firstWhere('chapter_number', 4)->id,
        'mode' => 'full',
        'uid' => $owner->id,
    ]);

    // No session, no token: the leaked link must not resurrect the owner's entitlement.
    $this->get($signed)->assertForbidden();

    // The rightful owner, with their own session, still gets it.
    $this->actingAs($owner)->get($signed)->assertOk();
});

it('refuses a signed offline EPUB download URL replayed without the grantee session', function (): void {
    $book = guestAuditEpubBook();
    $owner = guestAuditOwner($book);

    $grant = \App\Models\OfflineDownload::factory()->create([
        'user_id' => $owner->id,
        'book_id' => $book->id,
        'status' => 'ready',
    ]);

    $signed = URL::temporarySignedRoute('api.v1.offline_downloads.file', now()->addMinutes(10), [
        'offlineDownload' => $grant->id,
        'uid' => $owner->id,
    ]);

    $this->get($signed)->assertForbidden();
});

// ---------------------------------------------------------------------------
// Guest entitlement boundary (locking in behaviour that was already correct)
// ---------------------------------------------------------------------------

it('lets a Guest read the sample chapter but not beyond the sample boundary', function (): void {
    $book = guestAuditEpubBook();

    $this->getJson("/api/v1/books/{$book->slug}/chapters/1")
        ->assertOk()
        ->assertJsonPath('chapter.mode', 'sample');

    $this->getJson("/api/v1/books/{$book->slug}/chapters/4")
        ->assertForbidden()
        ->assertJsonPath('error', 'sample_limit_reached');
});

it('refuses a DRM-free EPUB download of a paid book to a Guest but allows a free one', function (): void {
    $paid = guestAuditEpubBook();
    $this->get("/books/{$paid->slug}/download-free")->assertForbidden();

    $free = guestAuditEpubBook(['is_free' => true, 'price_bdt' => 0]);
    $this->get("/books/{$free->slug}/download-free")->assertOk();
});

// ---------------------------------------------------------------------------
// P1 — anonymous pages must not be shared-cacheable while they set a session cookie
// ---------------------------------------------------------------------------

it('never marks an anonymous catalog response publicly cacheable while it sets a cookie', function (): void {
    $response = $this->get('/');
    $response->assertOk();

    $cacheControl = (string) $response->headers->get('Cache-Control');
    $setsCookie = count($response->headers->getCookies()) > 0;

    if ($setsCookie) {
        expect($cacheControl)->not->toContain('public')
            ->and($cacheControl)->toContain('private');
    }

    expect((string) $response->headers->get('Vary'))->toContain('Cookie');
});

// ---------------------------------------------------------------------------
// P2 — Guest funnel: locale-aware login that returns to where they were
// ---------------------------------------------------------------------------

it('returns a Guest to the page they came from after login', function (): void {
    $book = guestAuditEpubBook();
    $target = "/bn/books/{$book->slug}";

    $this->get('/bn/login?redirect='.urlencode($target))->assertOk();

    expect(session('url.intended'))->toBe($target);
});

it('ignores an off-site or auth-loop redirect target on the login page', function (): void {
    $this->get('/bn/login?redirect='.urlencode('//evil.example.com/phish'))->assertOk();
    expect(session('url.intended'))->toBeNull();

    $this->get('/bn/login?redirect='.urlencode('https://evil.example.com'))->assertOk();
    expect(session('url.intended'))->toBeNull();

    $this->get('/bn/login?redirect='.urlencode('/bn/login'))->assertOk();
    expect(session('url.intended'))->toBeNull();
});

it('points every Guest CTA on a Bengali book page at the Bengali login with a return target', function (): void {
    $book = guestAuditEpubBook(['bd_pod' => true, 'is_subscription_included' => true]);

    $response = $this->get("/bn/books/{$book->slug}")->assertOk();
    $html = $response->getContent();

    expect($html)->toContain('/bn/login?redirect=')
        ->and($html)->not->toContain('href="/login"');
});

it('sends a Guest to public pages instead of auth-only dead ends', function (): void {
    $html = $this->get('/bn')->assertOk()->getContent();

    // "Publish" and the author/support footer links must not point at auth-only routes.
    expect($html)->not->toContain('href="/become-author"')
        ->and($html)->not->toContain('href="/author/dashboard"')
        ->and($html)->not->toContain('href="/support"')
        ->and($html)->toContain('/bn/publishing-guide');
});

it('redirects a Guest away from the offline library', function (): void {
    $this->get('/offline-library')->assertRedirect('/login');
});

// ---------------------------------------------------------------------------
// P2 — Guest reader chrome
// ---------------------------------------------------------------------------

it('shows a Guest the sample badge and an in-place sign-in prompt in the reader', function (): void {
    $book = guestAuditEpubBook();

    $response = $this->get("/reader/{$book->slug}")->assertOk();

    $response->assertSee('id="reader-signin-prompt"', false)
        ->assertSee('"isAuthenticated":false', false)
        ->assertSee(__('reader.sample_mode_badge'), false);

    // The prompt must link to the locale-aware login, never a bare /login.
    expect($response->getContent())->toContain('/login?redirect=');
});

it('shows a Guest the purchase panel instead of a PDF viewer for a paid fixed-layout book', function (): void {
    $book = guestAuditPdfBook();

    $response = $this->get("/reader/{$book->slug}")->assertOk();

    $response->assertSee('"pdfSampleLocked":true', false)
        ->assertSee(__('reader.locked_chapter_title'), false);
});

it('does not apply copy-protection chrome to a public-domain book', function (): void {
    $book = guestAuditEpubBook([
        'is_free' => false,
        'is_public_domain' => true,
        'price_bdt' => 0,
    ]);

    $response = $this->get("/reader/{$book->slug}")->assertOk();

    $response->assertSee('data-paid-book="false"', false)
        ->assertDontSee(__('reader.copy_disabled_notice'), false);
});

// ---------------------------------------------------------------------------
// P3 — robots.txt
// ---------------------------------------------------------------------------

it('blocks private paths in robots.txt while still allowing the AI answer crawlers', function (): void {
    // robots.txt is a static file in public/, not a route.
    $robots = str_replace("\r\n", "\n", (string) file_get_contents(public_path('robots.txt')));

    foreach (['/author/', '/orders/', '/my-library', '/offline-library', '/support'] as $path) {
        expect($robots)->toContain("Disallow: {$path}");
    }

    foreach (['OAI-SearchBot', 'PerplexityBot', 'ClaudeBot', 'Google-Extended'] as $bot) {
        expect($robots)->toContain("User-agent: {$bot}\nAllow: /");
    }

    foreach (['GPTBot', 'CCBot', 'Bytespider'] as $bot) {
        expect($robots)->toContain("User-agent: {$bot}\nDisallow: /");
    }
});

// ---------------------------------------------------------------------------
// SEO — structured data must match the page a Guest sees
// ---------------------------------------------------------------------------

it('advertises the promotional price a Guest actually sees in Book JSON-LD', function (): void {
    $book = guestAuditEpubBook(['price_bdt' => 20000]);

    $html = $this->get("/bn/books/{$book->slug}")->assertOk()->getContent();

    expect($html)->toContain('"price":"'.number_format($book->effectivePricePoisha() / 100, 2, '.', '').'"');
});

it('falls back to a shareable Open Graph image, never a favicon', function (): void {
    $book = guestAuditEpubBook();

    $html = $this->get("/bn/books/{$book->slug}")->assertOk()->getContent();

    expect($html)->not->toContain('og:image" content="'.url('/favicon.ico'));
});
