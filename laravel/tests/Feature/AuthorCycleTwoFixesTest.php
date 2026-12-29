<?php

use App\Http\Resources\BookResource;
use App\Models\AuditLog;
use App\Models\Author;
use App\Models\AuthorEarning;
use App\Models\AuthorPayout;
use App\Models\AuthorPromotion;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\BookFile;
use App\Models\Category;
use App\Models\GiftCode;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Models\UserBook;
use App\Notifications\LearnVowNotification;
use App\Services\AuthorEarningService;
use App\Services\AuthorStudioService;
use App\Services\BillingService;
use App\Services\EntitlementService;
use App\Services\PresignedUploadService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

function c2AuthorPair(string $bkash = '01711223344'): array
{
    $user = User::factory()->create(['status' => 'active']);
    $user->syncRoles(['reader', 'author']);

    $author = Author::factory()->create([
        'user_id' => $user->id,
        'status' => 'approved',
        'revenue_share_pct' => 80,
        'bkash_number' => $bkash,
    ]);

    return [$user, $author];
}

function makeTinyEpubBytes(): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'lv_c2_epub_');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
    $zip->addFromString('mimetype', 'application/epub+zip');
    $zip->close();
    $bytes = (string) file_get_contents($tmp);
    @unlink($tmp);

    return $bytes;
}

it('C2-AUTH-001: blocks self-gift order creation and self-redemption royalty bypass', function (): void {
    [$authorUser, $author] = c2AuthorPair();
    $otherReader = User::factory()->create(['status' => 'active']);
    $otherReader->syncRoles(['reader']);
    $book = Book::factory()->create([
        'author_id' => $author->id,
        'status' => 'published',
        'is_free' => false,
        'price_bdt' => 15000,
    ]);

    $billing = app(BillingService::class);

    // 1. Author cannot create a gift order for their own book.
    expect(fn () => $billing->createGiftOrder($authorUser, $book, '01799999999', 'Self gift'))
        ->toThrow(AuthorizationException::class);

    // 2. Even if a gift code exists with sender_user_id === recipient, self-redemption is blocked.
    $order = Order::query()->create([
        'order_number' => 'LV-SELFGIFT-1',
        'user_id' => $authorUser->id,
        'type' => 'gift',
        'subtotal_poisha' => 15000,
        'discount_poisha' => 0,
        'fee_poisha' => 0,
        'total_poisha' => 15000,
        'currency' => 'BDT',
        'status' => 'paid',
    ]);
    $gift = GiftCode::query()->create([
        'order_id' => $order->id,
        'book_id' => $book->id,
        'sender_user_id' => $authorUser->id,
        'recipient_contact' => '01799999999',
        'code' => 'LVGIFT-SELF-0001',
        'status' => 'active',
    ]);

    expect(fn () => $billing->redeemGiftCode($gift->code, $authorUser))
        ->toThrow(AuthorizationException::class);

    expect($gift->fresh()->status)->toBe('active');

    // Another reader CAN redeem a legitimate gift.
    $billing->redeemGiftCode($gift->code, $otherReader);
    expect($gift->fresh()->status)->toBe('redeemed');
});

it('C2-AUTH-002: prevents partial payout double-dip atomically across earning rows exceeding one payout', function (): void {
    [$authorUser, $author] = c2AuthorPair();
    $superAdmin = User::role('super-admin')->firstOrFail();
    $book = Book::factory()->create([
        'author_id' => $author->id,
        'status' => 'published',
        'price_bdt' => 75000,
    ]);

    // Single earning row of ৳600 (60000 poisha)
    AuthorEarning::query()->create([
        'author_id' => $author->id,
        'book_id' => $book->id,
        'source' => 'sale',
        'gross_poisha' => 75000,
        'fee_poisha' => 0,
        'share_pct' => 80,
        'net_poisha' => 60000,
        'status' => 'available',
    ]);

    $earningService = app(AuthorEarningService::class);
    expect($earningService->availableBalancePoisha($author))->toBe(60000);

    // Author requests partial payout of ৳500 (50000 poisha) -> ৳100 remains available
    $payout = $earningService->requestPayout($author, $authorUser, 50000);
    expect($earningService->availableBalancePoisha($author))->toBe(10000);

    // Super Admin approves & marks ৳500 paid -> remaining available MUST stay ৳100 (NOT jump back to ৳600!)
    $earningService->approvePayout($payout, $superAdmin, 'Verified partial payout');
    $earningService->markPayoutPaid($payout->fresh(), $superAdmin, 'BKASH-PARTIAL-01');

    expect($earningService->availableBalancePoisha($author))->toBe(10000);

    // Second ৳500 payout request MUST be rejected (exceeds remaining ৳100 balance).
    expect(fn () => $earningService->requestPayout($author, $authorUser, 50000))
        ->toThrow(ValidationException::class);
});

it('C2-AUTH-003: queues published books back to in_review on substantive edit or asset replacement while keeping buyer access', function (): void {
    Storage::fake('r2');

    [$authorUser, $author] = c2AuthorPair();
    $buyer = User::factory()->create(['status' => 'active']);
    $buyer->syncRoles(['reader']);
    $category = Category::factory()->create(['is_active' => true]);

    $book = Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'title' => 'Original Title',
        'status' => 'published',
        'is_free' => false,
        'price_bdt' => 15000,
        'is_preorder' => false,
    ]);

    UserBook::query()->create([
        'user_id' => $buyer->id,
        'book_id' => $book->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);

    $studio = app(AuthorStudioService::class);

    // 1. Live price/title edit sends published book back to in_review + audit log
    $updated = $studio->saveBook($author, [
        'title' => 'Tampered Title',
        'price_bdt' => 50000,
        'is_preorder' => true,
        'release_at' => now()->addMonth()->toDateTimeString(),
    ], $book);

    expect($updated->status)->toBe('in_review')
        ->and(AuditLog::query()->where('action', 'book.published_edit_queued_for_review')->where('subject_id', $book->id)->exists())->toBeTrue()
        ->and(app(EntitlementService::class)->userCanAccessBook($buyer, $updated))->toBeTrue();

    // 2. Re-publish, then replace EPUB asset -> returns to in_review + audit log
    $updated->forceFill(['status' => 'published'])->save();
    $uploads = app(PresignedUploadService::class);
    $presign = $uploads->issuePresignedPut($author, $updated, [
        'asset_type' => 'epub',
        'filename' => 'replacement.epub',
        'mime_type' => 'application/epub+zip',
        'size_bytes' => 1024,
    ]);
    $uploads->receiveLocalFallbackPut($presign['upload_token'], makeTinyEpubBytes());
    $confirm = $uploads->confirmUploadedAsset($author, $updated, $presign['upload_token']);

    expect($confirm['status'])->toBe('in_review')
        ->and($updated->fresh()->status)->toBe('in_review')
        ->and(AuditLog::query()->where('action', 'book.published_asset_replaced_queued_for_review')->where('subject_id', $book->id)->exists())->toBeTrue();
});

it('C2-AUTH-004: strips reviewer email and phone from POST /api/v1/reviews/{id}/reply', function (): void {
    [$authorUser, $author] = c2AuthorPair();
    $reviewer = User::factory()->create([
        'name' => 'Secret Reviewer',
        'email' => 'secret.reviewer@example.com',
        'phone' => '+8801712345678',
        'status' => 'active',
    ]);
    $reviewer->syncRoles(['reader']);
    $book = Book::factory()->create([
        'author_id' => $author->id,
        'status' => 'published',
    ]);
    $review = Review::query()->create([
        'user_id' => $reviewer->id,
        'book_id' => $book->id,
        'rating' => 5,
        'body' => 'Great read!',
        'status' => 'published',
    ]);

    Sanctum::actingAs($authorUser);
    $res = $this->postJson("/api/v1/reviews/{$review->id}/reply", [
        'author_reply' => 'Thank you very much!',
    ])->assertOk()
        ->assertJsonPath('data.author_reply', 'Thank you very much!')
        ->assertJsonPath('data.user.name', 'Secret Reviewer')
        ->assertJsonMissingPath('data.user.email')
        ->assertJsonMissingPath('data.user.phone');

    expect($res->getContent())
        ->not->toContain('secret.reviewer@example.com')
        ->not->toContain('+8801712345678');
});

it('C2-AUTH-005: requires real R2 object, validates magic bytes, deletes spoofed uploads, and stores real SHA-256', function (): void {
    Storage::fake('r2');

    [$authorUser, $author] = c2AuthorPair();
    $book = Book::factory()->create([
        'author_id' => $author->id,
        'status' => 'draft',
    ]);
    $uploads = app(PresignedUploadService::class);

    // 1. Missing object in R2 fails cleanly
    $missing = $uploads->issuePresignedPut($author, $book, [
        'asset_type' => 'pdf',
        'filename' => 'ghost.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 500,
    ]);
    expect(fn () => $uploads->confirmUploadedAsset($author, $book, $missing['upload_token']))
        ->toThrow(ValidationException::class);

    // 2. Spoofed PHP payload claiming to be PDF fails magic-byte check & is deleted from R2
    $spoof = $uploads->issuePresignedPut($author, $book, [
        'asset_type' => 'pdf',
        'filename' => 'evil.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => 500,
    ]);
    $uploads->receiveLocalFallbackPut($spoof['upload_token'], '<?php system("id"); ?>');
    expect(fn () => $uploads->confirmUploadedAsset($author, $book, $spoof['upload_token']))
        ->toThrow(ValidationException::class);
    expect(BookFile::query()->where('book_id', $book->id)->exists())->toBeFalse();

    // 3. Valid PDF passes magic bytes and stores exact SHA-256 of real bytes
    $pdfBytes = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n%%EOF\n";
    $valid = $uploads->issuePresignedPut($author, $book, [
        'asset_type' => 'pdf',
        'filename' => 'real.pdf',
        'mime_type' => 'application/pdf',
        'size_bytes' => strlen($pdfBytes),
    ]);
    $uploads->receiveLocalFallbackPut($valid['upload_token'], $pdfBytes);
    $confirm = $uploads->confirmUploadedAsset($author, $book, $valid['upload_token']);

    $bookFile = BookFile::query()->findOrFail($confirm['book_file_id']);
    expect($bookFile->checksum_sha256)->toBe(hash('sha256', $pdfBytes));
});

it('C2-AUTH-006: requires explicit contract acceptance via API and notifies author on approve and reject', function (): void {
    Notification::fake();

    [$authorUser, $author] = c2AuthorPair();
    $admin = User::factory()->create(['status' => 'active']);
    $admin->syncRoles(['admin', 'reader']);

    $book = Book::factory()->create([
        'author_id' => $author->id,
        'status' => 'draft',
        'author_contract_accepted_at' => null,
    ]);

    Sanctum::actingAs($authorUser);

    // Omitting accept_author_contract fails!
    $this->postJson("/api/v1/author/books/{$book->id}/submit")->assertUnprocessable();
    expect($book->fresh()->status)->toBe('draft');

    // Explicit acceptance succeeds
    $this->postJson("/api/v1/author/books/{$book->id}/submit", [
        'accept_author_contract' => true,
    ])->assertOk();
    expect($book->fresh()->status)->toBe('in_review')
        ->and($book->fresh()->author_contract_accepted_at)->not->toBeNull();

    $studio = app(AuthorStudioService::class);

    // Reject notifies author with exact rejection_reason
    $studio->rejectBook($book->fresh(), $admin, 'Missing Table of Contents in chapter 2');
    Notification::assertSentTo(
        $authorUser,
        LearnVowNotification::class,
        fn (LearnVowNotification $n): bool => $n->event === 'book_rejected'
            && str_contains($n->body, 'Missing Table of Contents in chapter 2')
    );

    // Approve notifies author
    $book->forceFill(['status' => 'in_review'])->save();
    $studio->approveBook($book->fresh(), $admin, 'TOC fixed and verified');
    Notification::assertSentTo(
        $authorUser,
        LearnVowNotification::class,
        fn (LearnVowNotification $n): bool => $n->event === 'book_approved'
    );
});

it('C2-AUTH-008: preserves omitted print flags on partial saveBook updates', function (): void {
    [$authorUser, $author] = c2AuthorPair();
    $book = Book::factory()->create([
        'author_id' => $author->id,
        'status' => 'draft',
        'bd_pod' => true,
        'intl_pod' => true,
        'print_pdf' => true,
        'price_bdt' => 20000,
        'is_free' => false,
    ]);

    $updated = app(AuthorStudioService::class)->saveBook($author, [
        'title' => 'Updated Subtitle Only',
    ], $book);

    expect($updated->bd_pod)->toBeTrue()
        ->and($updated->intl_pod)->toBeTrue()
        ->and($updated->print_pdf)->toBeTrue();
});

it('C2-AUTH-009: normalizes +8801 bKash numbers on updateBkash and streams audio Range requests', function (): void {
    Storage::fake('r2');

    [$authorUser, $author] = c2AuthorPair('01711111111');

    // +8801... normalizes to 01812345678
    $this->actingAs($authorUser, 'web')
        ->put('/author/settings/bkash', [
            'bkash_number' => '+8801812345678',
            'bkash_number_confirmation' => '01812345678',
            'confirm_bkash_change' => '1',
        ])
        ->assertRedirect();

    expect($author->fresh()->bkash_number)->toBe('01812345678');

    // Invalid number returns localized Bengali message under /bn
    $this->actingAs($authorUser, 'web')
        ->withCookie('learnvow_locale', 'bn')
        ->put('/author/settings/bkash', [
            'bkash_number' => '12345',
            'bkash_number_confirmation' => '12345',
            'confirm_bkash_change' => '1',
        ])
        ->assertSessionHasErrors('bkash_number');

    // Streaming audio byte-range works with StreamedResponse
    $book = Book::factory()->create([
        'author_id' => $author->id,
        'status' => 'published',
        'is_free' => true,
        'book_type' => 'audiobook',
        'has_audiobook' => true,
    ]);
    $audioBytes = "ID3\x03\x00\x00\x00\x00\x00\x000123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ";
    $path = 'books/private/test-stream.mp3';
    Storage::disk('r2')->put($path, $audioBytes);

    $chapter = BookChapter::query()->create([
        'book_id' => $book->id,
        'chapter_number' => 1,
        'title' => 'Chapter 1',
        'slug' => 'chapter-1',
        'audio_disk' => 'r2',
        'audio_path' => $path,
        'audio_duration_seconds' => 60,
        'is_sample' => true,
    ]);

    $url = URL::temporarySignedRoute('api.v1.audiobook.stream', now()->addMinutes(10), [
        'slug' => $book->slug,
        'chapter' => $chapter->id,
        'uid' => 0,
    ]);

    $res = $this->withHeaders(['Range' => 'bytes=10-19'])->get($url);
    $res->assertStatus(206)
        ->assertHeader('Content-Range', 'bytes 10-19/'.strlen($audioBytes))
        ->assertHeader('Content-Length', '10');
    expect($res->streamedContent())->toBe('0123456789');
});

it('C2-AUTH-010: validates promotion ends_at after starts_at and renders promo discount on book-card and BookResource', function (): void {
    [$authorUser, $author] = c2AuthorPair();
    $book = Book::factory()->create([
        'author_id' => $author->id,
        'status' => 'published',
        'is_free' => false,
        'price_bdt' => 20000,
    ]);

    // ends_at <= starts_at fails controller validation
    $this->actingAs($authorUser, 'web')
        ->post('/author/promotions', [
            'book_id' => $book->id,
            'type' => 'discount',
            'discount_percent' => 20,
            'starts_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])
        ->assertSessionHasErrors('ends_at');

    // Active 25% discount renders on book-card and BookResource API
    AuthorPromotion::query()->create([
        'author_id' => $author->id,
        'book_id' => $book->id,
        'type' => 'discount',
        'discount_percent' => 25,
        'promo_price_poisha' => 15000,
        'starts_at' => now()->subHour(),
        'ends_at' => now()->addDay(),
        'status' => 'active',
    ]);

    $book = $book->fresh(['author', 'category', 'promotions']);

    $cardHtml = view('components.book-card', ['book' => $book])->render();
    expect($cardHtml)->toContain('৳150')->toContain('৳200')->toContain('-25%');

    $resource = (new BookResource($book))->toArray(Request::create('/api/v1/books/'.$book->slug));
    expect($resource['effective_price_bdt'])->toBe(15000)
        ->and($resource['active_promotion']['discount_percent'])->toBe(25);
});
