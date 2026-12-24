<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\BookFile;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

uses(RefreshDatabase::class);

function createPdfBook(array $overrides = []): Book
{
    $user = User::factory()->create();
    $author = Author::create([
        'user_id' => $user->id,
        'pen_name' => 'Test Author',
        'slug' => 'test-author-' . uniqid(),
        'status' => 'approved',
        'type' => 'author',
    ]);
    $category = Category::create([
        'name' => 'কথাসাহিত্য',
        'name_en' => 'Fiction',
        'slug' => 'fiction-' . uniqid(),
    ]);

    $book = Book::create(array_merge([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'title' => 'Sample PDF Book',
        'title_en' => 'Sample PDF Book',
        'slug' => 'sample-pdf-' . uniqid(),
        'language' => 'bn',
        'price_bdt' => 0,
        'is_free' => true,
        'is_public_domain' => true,
        'sample_percent' => 10,
        'page_count' => 12,
        'status' => 'published',
    ], $overrides));

    Storage::fake('r2');
    Storage::disk('r2')->put("books/private/{$book->slug}/book.pdf", '%PDF-1.4-FAKE-CONTENT-1234567890');

    BookFile::create([
        'book_id' => $book->id,
        'type' => 'pdf',
        'disk' => 'r2',
        'storage_path' => "books/private/{$book->slug}/book.pdf",
        'size_bytes' => 30,
        'is_fixed_layout' => true,
    ]);

    return $book;
}

test('pdf meta returns signed url without exposing raw storage path', function () {
    $book = createPdfBook();

    $response = $this->getJson("/api/v1/books/{$book->slug}/pdf");

    $response->assertOk()
        ->assertJsonPath('data.is_fixed_layout', true)
        ->assertJsonPath('data.page_count', 12);

    $pdfUrl = $response->json('data.pdf_url');
    expect($pdfUrl)->toContain("/api/v1/books/{$book->slug}/pdf/stream")
        ->and($pdfUrl)->toContain('signature=')
        ->and(json_encode($response->json()))->not->toContain("books/private/{$book->slug}/book.pdf");
});

test('signed pdf stream serves full pdf and supports http range 206 partial content', function () {
    $book = createPdfBook();

    $meta = $this->getJson("/api/v1/books/{$book->slug}/pdf")->assertOk();
    $signedUrl = $meta->json('data.pdf_url');

    $full = $this->get($signedUrl);
    $full->assertOk();
    expect($full->headers->get('Content-Type'))->toBe('application/pdf')
        ->and($full->headers->get('Accept-Ranges'))->toBe('bytes')
        ->and($full->streamedContent())->toBe('%PDF-1.4-FAKE-CONTENT-1234567890');

    $partial = $this->withHeaders(['Range' => 'bytes=0-8'])->get($signedUrl);
    $partial->assertStatus(206);
    expect($partial->headers->get('Content-Range'))->toBe('bytes 0-8/32')
        ->and($partial->headers->get('Content-Length'))->toBe('9')
        ->and($partial->streamedContent())->toBe('%PDF-1.4-');
});

test('tampered signature or mismatched user cannot stream pdf', function () {
    $book = createPdfBook();
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $signedForOwner = URL::temporarySignedRoute('api.v1.books.pdf.stream', now()->addMinutes(10), [
        'slug' => $book->slug,
        'uid' => $owner->id,
    ]);

    $this->actingAs($other)->get($signedForOwner)->assertForbidden();

    $this->get("/api/v1/books/{$book->slug}/pdf/stream?signature=invalid")
        ->assertForbidden();
});

test('reader page enables fixed layout pdf viewer for pdf books', function () {
    $book = createPdfBook();

    $response = $this->get("/reader/{$book->slug}");

    $response->assertOk()
        ->assertSee('id="pdf-viewer"', false)
        ->assertSee('id="pdf-canvas"', false)
        ->assertSee('"isFixedLayout":true', false);
});

// --- Paid fixed-layout counterparts -----------------------------------------
// The tests above all use a free + public-domain book. That blind spot hid a leak where a
// Guest could pull the whole PDF of a PAID book, so every one of them now has a paid twin.

test('pdf meta refuses a paid book without a full entitlement', function () {
    $book = createPdfBook(['is_free' => false, 'is_public_domain' => false, 'price_bdt' => 15000]);

    $this->getJson("/api/v1/books/{$book->slug}/pdf")->assertForbidden();

    $reader = User::factory()->create(['status' => 'active']);
    $this->actingAs($reader)->getJson("/api/v1/books/{$book->slug}/pdf")->assertForbidden();
});

test('signed pdf stream refuses a paid book without a full entitlement', function () {
    $book = createPdfBook(['is_free' => false, 'is_public_domain' => false, 'price_bdt' => 15000]);

    $guestSigned = URL::temporarySignedRoute('api.v1.books.pdf.stream', now()->addMinutes(10), [
        'slug' => $book->slug,
        'uid' => 0,
    ]);
    $this->get($guestSigned)->assertForbidden();

    $reader = User::factory()->create(['status' => 'active']);
    $readerSigned = URL::temporarySignedRoute('api.v1.books.pdf.stream', now()->addMinutes(10), [
        'slug' => $book->slug,
        'uid' => $reader->id,
    ]);
    $this->actingAs($reader)->get($readerSigned)->assertForbidden();
});

test('signed pdf stream serves a paid book to its owner, including range requests', function () {
    $book = createPdfBook(['is_free' => false, 'is_public_domain' => false, 'price_bdt' => 15000]);

    $owner = User::factory()->create(['status' => 'active']);
    \App\Models\UserBook::query()->create([
        'user_id' => $owner->id,
        'book_id' => $book->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);

    $signedUrl = $this->actingAs($owner)
        ->getJson("/api/v1/books/{$book->slug}/pdf")
        ->assertOk()
        ->json('data.pdf_url');

    $full = $this->actingAs($owner)->get($signedUrl);
    $full->assertOk();
    expect($full->streamedContent())->toBe('%PDF-1.4-FAKE-CONTENT-1234567890');

    $partial = $this->actingAs($owner)->withHeaders(['Range' => 'bytes=0-8'])->get($signedUrl);
    $partial->assertStatus(206);
    expect($partial->streamedContent())->toBe('%PDF-1.4-');
});
