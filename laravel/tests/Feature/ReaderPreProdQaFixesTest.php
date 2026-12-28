<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\BookFile;
use App\Models\Category;
use App\Models\Collection as BookCollection;
use App\Models\User;
use App\Models\Wishlist;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

it('BUG-1: escapes </script> and HTML tags inside JSON-LD on search and catalog pages', function (): void {
    $payload = '</script><script>alert(1)</script>';

    $response = $this->get('/en/books?q='.urlencode($payload));

    $response->assertOk();
    $html = $response->getContent();

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->and($html)->not->toContain('</script><script>')
        ->and($html)->toContain('\u003C/script\u003E')
        ->and($html)->toContain('\u003Cscript\u003Ealert');
});

it('BUG-2: defines toBnDigits in reader.js and exposes dictionary drawer toggle for fixed-layout PDF reader', function (): void {
    $readerJs = file_get_contents(resource_path('js/reader.js'));
    expect($readerJs)->toContain('function toBnDigits(');

    $author = Author::factory()->create(['status' => 'approved']);
    $category = Category::factory()->create(['is_active' => true]);
    $book = Book::factory()->create([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'language' => 'bn',
        'is_free' => true,
        'is_public_domain' => true,
        'status' => 'published',
        'slug' => 'qa-bn-pdf-book',
    ]);
    BookFile::query()->create([
        'book_id' => $book->id,
        'disk' => 'r2',
        'storage_path' => 'books/qa-bn-pdf-book/book.pdf',
        'type' => 'pdf',
        'is_fixed_layout' => true,
    ]);

    $this->get('/reader/qa-bn-pdf-book')
        ->assertOk()
        ->assertSee('data-toggle-drawer="drawer-dictionary"', false);
});

it('BUG-3: preserves active Reader session on GET /print-partner/login and signs out only on POST switch-account', function (): void {
    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $this->actingAs($reader, 'web')
        ->get('/print-partner/login')
        ->assertForbidden()
        ->assertSee('Signed in as a different role')
        ->assertSee('Return to LearnVow');

    expect(auth()->check())->toBeTrue();

    $this->actingAs($reader, 'web')
        ->post('/print-partner/switch-account')
        ->assertRedirect('/print-partner/login');

    expect(auth()->check())->toBeFalse();
});

it('BUG-4: keeps Register tab active after mismatched password confirmation and duplicate email errors', function (): void {
    // Mismatched confirmation
    $resp = $this->from('/en/login?tab=register')->post('/register', [
        'auth_tab' => 'register',
        'name' => 'QA Tester',
        'email' => 'qa-mismatch@learnvow.test',
        'password' => 'StrongPass123',
        'password_confirmation' => 'DifferentPass123',
    ]);

    $resp->assertRedirect('/en/login?tab=register')
        ->assertSessionHasErrors('password');

    $html = $this->get('/en/login?tab=register')->assertOk()->getContent();
    expect($html)->toContain('id="auth-panel-register" role="tabpanel" class="auth-tab-panel is-active"');

    // Duplicate email
    User::factory()->create(['email' => 'existing-qa@learnvow.test']);
    $dup = $this->from('/en/login?tab=register')->post('/register', [
        'auth_tab' => 'register',
        'name' => 'QA Duplicate',
        'email' => 'existing-qa@learnvow.test',
        'password' => 'StrongPass123',
        'password_confirmation' => 'StrongPass123',
    ]);

    $dup->assertRedirect('/en/login?tab=register')
        ->assertSessionHasErrors('email');

    $dupHtml = $this->get('/en/login?tab=register')->assertOk()->getContent();
    expect($dupHtml)->toContain('id="auth-panel-register" role="tabpanel" class="auth-tab-panel is-active"');
});

it('BUG-6 & BUG-7: converts home prices in Bengali numeral mode, fixes guest CTAs, singular collection count, delete shelf, wishlist label, referral copy button, and unverified wallet notice', function (): void {
    // Home Bengali numeral mode converts ৳99 -> ৳৯৯ and uses locale-aware guest links
    $home = $this->withCookie('learnvow_bn_digits', '1')->get('/en');
    $home->assertOk()
        ->assertSee('৳৯৯')
        ->assertSee('/en/login?redirect='.urlencode('/en').'&amp;tab=register', false)
        ->assertSee('/en/publishing-guide');

    // Reader UX fixes
    $reader = User::factory()->create([
        'status' => 'active',
        'email_verified_at' => null,
    ]);
    $reader->assignRole('reader');

    $other = User::factory()->create(['status' => 'active']);
    $other->assignRole('reader');

    $book = Book::factory()->create(['status' => 'published', 'is_free' => true]);

    $shelf = BookCollection::query()->create(['user_id' => $reader->id, 'name' => 'My One-Book Shelf', 'slug' => 'my-one-book-shelf']);
    $shelf->books()->attach($book->id, ['sort_order' => 1]);

    $otherShelf = BookCollection::query()->create(['user_id' => $other->id, 'name' => 'Other User Shelf', 'slug' => 'other-user-shelf']);

    Wishlist::query()->create(['user_id' => $reader->id, 'book_id' => $book->id]);

    // Collections: singular "1 book" and Delete Shelf button
    $this->withCookie('learnvow_bn_digits', '0')
        ->actingAs($reader, 'web')
        ->get('/collections')
        ->assertOk()
        ->assertSee('1 book')
        ->assertDontSee('1 books')
        ->assertSee('Delete Shelf');

    // Cannot delete another user's shelf
    $this->actingAs($reader, 'web')
        ->delete("/collections/{$otherShelf->id}")
        ->assertForbidden();

    // Can delete own shelf
    $this->actingAs($reader, 'web')
        ->delete("/collections/{$shelf->id}")
        ->assertRedirect('/collections');

    expect(BookCollection::query()->find($shelf->id))->toBeNull();

    // Wishlist: clear Remove from Wishlist label
    $this->actingAs($reader, 'web')
        ->get('/wishlist')
        ->assertOk()
        ->assertSee('Remove from Wishlist');

    // Referrals: Copy Link button present
    $this->actingAs($reader, 'web')
        ->get('/referrals')
        ->assertOk()
        ->assertSee('copy-invite-btn', false)
        ->assertSee('Copy Link');

    // Wallet: unverified email notice and disabled submit button
    $this->actingAs($reader, 'web')
        ->get('/wallet')
        ->assertOk()
        ->assertSee('Verify now')
        ->assertSee('disabled', false);
});
