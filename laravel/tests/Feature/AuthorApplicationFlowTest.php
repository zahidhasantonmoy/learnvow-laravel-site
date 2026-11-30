<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\User;
use App\Models\UserBook;
use App\Services\AuthorApplicationService;
use App\Services\EntitlementService;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('transitions a reader from pending to approved author on the exact same account while keeping library and plan', function () {
    Storage::fake('r2');

    $admin = User::factory()->create();
    $admin->assignRole(['admin', 'reader']);

    $reader = User::factory()->create([
        'plan' => 'premium',
        'status' => 'active',
    ]);
    $reader->assignRole('reader');

    $ownedBook = Book::factory()->create(['is_free' => false, 'price_bdt' => 15000]);
    UserBook::factory()->create([
        'user_id' => $reader->id,
        'book_id' => $ownedBook->id,
        'source' => 'owned',
    ]);

    // Step 1: Reader submits "Become an Author" form with ID document upload
    $this->actingAs($reader)
        ->get('/become-author')
        ->assertOk();

    $response = $this->actingAs($reader)->post('/become-author', [
        'pen_name' => 'আহমেদ কবির',
        'pen_name_en' => 'Ahmed Kabir',
        'bio' => 'Writer of modern Bangla essays and technology guides for university students.',
        'bkash_number' => '01755998877',
        'nid_number' => '19920102030405060',
        'id_document' => UploadedFile::fake()->create('nid-card.pdf', 250, 'application/pdf'),
    ]);

    $response->assertRedirect('/become-author');

    $author = Author::query()->where('user_id', $reader->id)->firstOrFail();
    expect($author->status)->toBe('pending');
    expect($author->revenue_share_pct)->toBe(80);
    expect($author->id_document_disk)->toBe('r2');
    Storage::disk('r2')->assertExists($author->id_document_path);

    // Sensitive fields are encrypted in DB and hidden from serialization
    $rawAuthor = DB::table('authors')->where('id', $author->id)->first();
    expect($rawAuthor->bkash_number)->not->toBe('01755998877');
    expect($author->toArray())->not->toHaveKeys(['bkash_number', 'nid_number', 'id_document_path']);

    // While pending: can read owned library, CANNOT publish, does NOT have `author` role yet
    $reader->refresh();
    expect($reader->hasRole('reader'))->toBeTrue();
    expect($reader->hasRole('author'))->toBeFalse();
    expect($reader->can('publish', Book::class))->toBeFalse();
    expect(app(EntitlementService::class)->userCanAccessBook($reader, $ownedBook))->toBeTrue();

    // Reader cannot self-approve
    expect(fn () => app(AuthorApplicationService::class)->approve($author, $reader))
        ->toThrow(AuthorizationException::class);

    // Step 2: Admin approves -> `author` role attached as an ADD-ON on the SAME account
    $approved = app(AuthorApplicationService::class)->approve($author, $admin);
    expect($approved->status)->toBe('approved');
    expect($approved->approved_by)->toBe($admin->id);

    $reader->refresh();
    expect($reader->id)->toBe($approved->user_id);
    expect($reader->hasRole('reader'))->toBeTrue();
    expect($reader->hasRole('author'))->toBeTrue();
    expect($reader->plan)->toBe('premium');
    expect($reader->userBooks()->where('book_id', $ownedBook->id)->exists())->toBeTrue();
    expect($reader->can('publish', Book::class))->toBeTrue();
    expect(app(EntitlementService::class)->userCanAccessBook($reader, $ownedBook))->toBeTrue();
});
