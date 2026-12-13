<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\BookFile;
use App\Models\Category;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    Category::query()->create(['name' => 'গল্প ও উপন্যাস', 'name_en' => 'Fiction', 'slug' => 'fiction', 'is_active' => true, 'sort_order' => 1]);
    Category::query()->create(['name' => 'ইতিহাস', 'name_en' => 'History', 'slug' => 'history', 'is_active' => true, 'sort_order' => 2]);
    Category::query()->create(['name' => 'ইসলামিক', 'name_en' => 'Islamic', 'slug' => 'islamic', 'is_active' => true, 'sort_order' => 3]);
    Category::query()->create(['name' => 'একাডেমিক', 'name_en' => 'Academic', 'slug' => 'academic', 'is_active' => true, 'sort_order' => 4]);
    Category::query()->create(['name' => 'আত্মোন্নয়ন', 'name_en' => 'Self-Help', 'slug' => 'self-help', 'is_active' => true, 'sort_order' => 5]);
    Category::query()->create(['name' => 'প্রযুক্তি', 'name_en' => 'Technology', 'slug' => 'technology', 'is_active' => true, 'sort_order' => 6]);
});

it('imports all 184 staged books idempotently, configures R2 BookFile and cover_public_path, and cleans up dummy books', function (): void {
    $dummy = Book::factory()->create([
        'title' => '[TEST] পরীক্ষামূলক বই',
        'title_en' => '[TEST] QA Test Book',
        'slug' => 'test-qa-test-book-author-run-3',
        'status' => 'published',
    ]);

    $this->artisan('learnvow:import-books', ['--cleanup-dummy' => true])
        ->assertSuccessful();

    expect(Book::query()->where('status', 'published')->count())->toBe(184);
    expect(Book::query()->find($dummy->id))->toBeNull();
    expect(Book::withTrashed()->find($dummy->id)?->status)->toBe('taken_down');

    $adarsha = Book::query()->where('slug', 'adarsha-hindu-hotela')->firstOrFail();
    expect($adarsha->is_free)->toBeTrue()
        ->and($adarsha->is_public_domain)->toBeTrue()
        ->and($adarsha->cover_public_path)->toBe('covers/adarsha-hindu-hotela')
        ->and($adarsha->author->pen_name)->toBe('বিভূতিভূষণ বন্দ্যোপাধ্যায়');

    $file = BookFile::query()->where('book_id', $adarsha->id)->firstOrFail();
    expect($file->disk)->toBe('r2')
        ->and($file->storage_path)->toBe('books/private/adarsha-hindu-hotela/pdf-adarsha-hindu-hotela.pdf')
        ->and($file->is_fixed_layout)->toBeTrue();

    // Idempotent second run
    $authorCountBefore = Author::query()->count();
    $this->artisan('learnvow:import-books')->assertSuccessful();
    expect(Book::query()->where('status', 'published')->count())->toBe(184)
        ->and(Author::query()->count())->toBe($authorCountBefore);
});
