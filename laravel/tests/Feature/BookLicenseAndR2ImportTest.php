<?php

use App\Models\Book;
use App\Models\BookFile;
use App\Services\BookDetailsMarkdownParser;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
});

const SAMPLE_BOOK_DETAILS_MD = <<<'MD'
# Book Details

## বইয়ের সাধারণ তথ্য
- **বইয়ের সম্পূর্ণ নাম:** Choosing a Vocation
- **সাবটাইটেল:** Not Available
- **লেখক:** Frank Parsons (1854–1908)
- **প্রকাশক:** Houghton Mifflin Company, Boston and New York
- **প্রকাশনার সাল:** 1909
- **সংস্করণ:** First edition, 1909
- **ISBN:** Not Available
- **ভাষা:** English
- **মোট পৃষ্ঠা:** 184
- **ফাইল ফরম্যাট:** PDF

## কপিরাইট ও ডাউনলোড তথ্য
- **কপিরাইট স্ট্যাটাস:** Public Domain — author died 1908; under the Bangladesh Copyright Act 2023 (life + 60 years) the work is in the public domain in Bangladesh.
- **লাইসেন্সের ধরন:** Public Domain
- **বইটি যেখান থেকে পাওয়া হয়েছে:** Internet Archive (archive.org) — open full-text scan
- **মূল ওয়েবসাইটের লিংক:** https://archive.org/details/choosingvocation00parsiala
- **Attribution শর্ত:** Public Domain — no attribution legally required; crediting the author is customary.

## বইয়ের বিষয়বস্তু
- **পরিচিতি:** পেশা বেছে নেওয়ার বিজ্ঞানের জনক ফ্রাঙ্ক পারসন্সের বিখ্যাত বই।
- **সারসংক্ষেপ:** পারসন্স তিন ধাপের পদ্ধতি দেন: প্রথমে নিজেকে জানা, তারপর পেশার জগৎ জানা, তারপর দুটোকে মিলিয়ে সিদ্ধান্ত নেওয়া।
- **বাংলাদেশের পাঠকদের জন্য উপযোগিতা:** বাংলাদেশের ছাত্র ও চাকরি-প্রত্যাশীদের জন্য আজও প্রাসঙ্গিক।

## যাচাই নোট (Verification notes — Day 5, 18:00, 26 November 2026)
Title page verified. Full text layer present. Frank Parsons died 1908.

---

## LearnVow লাইসেন্স সিদ্ধান্ত (২৯ নভেম্বর ২০২৬)

- **সিদ্ধান্ত:** ✅ LearnVow-এ ব্যবহার করা যাবে — Tier 1 (বাংলাদেশ ও আন্তর্জাতিক, দুই জায়গাতেই নিরাপদ)
- **লাইসেন্স:** Public Domain
- **বাণিজ্যিক ব্যবহার:** অনুমোদিত
- **পরিবর্তন (ডেরিভেটিভ):** অনুমোদিত
- **ShareAlike:** না
- **কৃতিত্ব (Attribution):** none required (PD)
- **বাংলাদেশে অবস্থা:** Public Domain in Bangladesh (life+60; latest contributor died 1908)
- **আন্তর্জাতিক অবস্থা:** Public Domain internationally (life+70; latest contributor died 1908)
- **উৎস:** https://archive.org/details/choosingvocation00parsiala
- **মন্তব্য:** Latest contributor died 1908.
MD;

test('BookDetailsMarkdownParser extracts book metadata and full license_json from Bangla Book Details markdown', function (): void {
    $parsed = app(BookDetailsMarkdownParser::class)->parse(SAMPLE_BOOK_DETAILS_MD);

    expect($parsed['title'])->toBe('Choosing a Vocation')
        ->and($parsed['subtitle'])->toBeNull()
        ->and($parsed['author_name'])->toBe('Frank Parsons (1854–1908)')
        ->and($parsed['publisher'])->toBe('Houghton Mifflin Company, Boston and New York')
        ->and($parsed['published_year'])->toBe(1909)
        ->and($parsed['page_count'])->toBe(184)
        ->and($parsed['language'])->toBe('en')
        ->and($parsed['is_public_domain'])->toBeTrue()
        ->and($parsed['license_json']['tier'])->toBe('Tier 1')
        ->and($parsed['license_json']['bd_status'])->toContain('life+60')
        ->and($parsed['license_json']['source_url'])->toBe('https://archive.org/details/choosingvocation00parsiala')
        ->and($parsed['license_json']['verification_notes'])->toContain('Title page verified');
});

test('learnvow:import-r2-books imports books, skips Reading List, links private PDF, and renders /books/{slug}/license & public covers', function (): void {
    Storage::fake('r2');
    Config::set('filesystems.disks.r2_public.url', 'https://pub-429451d0f2504af18cbd10ca08b2cc0b.r2.dev');

    Storage::disk('r2')->put('books/choosing-a-vocation/book.pdf', '%PDF-1.4 sample content');
    Storage::disk('r2')->put('books/choosing-a-vocation/book-details.md', SAMPLE_BOOK_DETAILS_MD);
    Storage::disk('r2')->put('books/choosing-a-vocation/meta.json', json_encode([
        'slug' => 'choosing-a-vocation',
        'category_name' => 'Career Development & Job Preparation',
        'has_cover' => true,
        'is_free' => true,
        'price_bdt' => 0,
    ]));

    // Reading List should be skipped automatically
    Storage::disk('r2')->put('books/Reading List/Deep Learning.md', '# Reading List');

    $this->artisan('learnvow:import-r2-books', ['--disk' => 'r2'])
        ->assertSuccessful();

    $book = Book::query()->where('slug', 'choosing-a-vocation')->first();
    expect($book)->not->toBeNull()
        ->and($book->title)->toBe('Choosing a Vocation')
        ->and($book->is_public_domain)->toBeTrue()
        ->and($book->is_free)->toBeTrue()
        ->and($book->page_count)->toBe(184)
        ->and($book->published_year)->toBe(1909)
        ->and($book->coverUrls()['card'])->toBe('https://pub-429451d0f2504af18cbd10ca08b2cc0b.r2.dev/covers/choosing-a-vocation/card.webp');

    $file = BookFile::query()->where('book_id', $book->id)->first();
    expect($file)->not->toBeNull()
        ->and($file->disk)->toBe('r2')
        ->and($file->type)->toBe('pdf')
        ->and($file->is_fixed_layout)->toBeTrue();

    // Book detail page links to /license and does NOT leak raw private storage_path
    $this->get('/en/books/choosing-a-vocation')
        ->assertOk()
        ->assertSee('/en/books/choosing-a-vocation/license')
        ->assertDontSee('books/choosing-a-vocation/book.pdf');

    // Public EN & BN license pages render full verified copyright & source details
    $this->get('/en/books/choosing-a-vocation/license')
        ->assertOk()
        ->assertSee('Choosing a Vocation')
        ->assertSee('Public Domain')
        ->assertSee('Tier 1')
        ->assertSee('https://archive.org/details/choosingvocation00parsiala')
        ->assertSee('Title page verified')
        ->assertDontSee('books/choosing-a-vocation/book.pdf');

    $this->get('/bn/books/choosing-a-vocation/license')
        ->assertOk()
        ->assertSee('লাইসেন্স ও কপিরাইট তথ্য')
        ->assertSee('বাংলাদেশে কপিরাইট অবস্থা');
});

test('Book::coverUrls() prefers local public covers when files exist on disk even when R2_PUBLIC_URL is set', function (): void {
    Config::set('filesystems.disks.r2_public.url', 'https://pub-429451d0f2504af18cbd10ca08b2cc0b.r2.dev');

    $slug = 'tmp-local-cover-test-'.uniqid();
    $dir = public_path("covers/{$slug}");

    try {
        mkdir($dir, 0755, true);
        file_put_contents("{$dir}/card.webp", 'fake-webp');

        $book = Book::factory()->make([
            'slug' => $slug,
            'cover_public_path' => "covers/{$slug}",
        ]);

        expect($book->coverUrls())->toBe([
            'thumb' => url("covers/{$slug}/thumb.webp"),
            'card' => url("covers/{$slug}/card.webp"),
            'detail' => url("covers/{$slug}/detail.webp"),
        ]);
    } finally {
        if (is_file("{$dir}/card.webp")) {
            unlink("{$dir}/card.webp");
        }
        if (is_dir($dir)) {
            rmdir($dir);
        }
    }

    // Without local files, falls back to configured r2_public.url
    $remoteOnly = Book::factory()->make([
        'slug' => $slug,
        'cover_public_path' => "covers/{$slug}",
    ]);

    expect($remoteOnly->coverUrls()['card'])
        ->toBe("https://pub-429451d0f2504af18cbd10ca08b2cc0b.r2.dev/covers/{$slug}/card.webp");
});
