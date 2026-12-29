<?php

use App\Models\Author;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\BookFile;
use App\Models\Category;
use App\Models\DictionaryEntry;
use App\Models\ReadingProgress;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserBook;
use Database\Seeders\DictionarySeeder;
use Database\Seeders\RolesAndSuperAdminSeeder;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;

function createBookWithChapters(array $bookOverrides = [], int $chapterCount = 5): Book
{
    $author = Author::factory()->create(['status' => 'approved']);
    $category = Category::factory()->create();

    $book = Book::factory()->create(array_merge([
        'author_id' => $author->id,
        'category_id' => $category->id,
        'status' => 'published',
        'published_at' => now()->subDays(2),
        'is_free' => false,
        'is_public_domain' => false,
        'is_subscription_included' => true,
        'price_bdt' => 19900,
        'sample_percent' => 20,
        'sample_excerpt' => 'নমুনা প্রথম অধ্যায়ের অনুচ্ছেদ — বাংলা পাঠকের জন্য উন্মুক্ত।',
    ], $bookOverrides));

    BookFile::factory()->create([
        'book_id' => $book->id,
        'type' => 'epub',
        'disk' => 'r2',
        'storage_path' => 'books/private/secret-master-'.$book->id.'.epub',
        'is_active' => true,
    ]);

    for ($i = 1; $i <= $chapterCount; $i++) {
        $marker = $i === 4 ? 'গোপনচতুর্থঅধ্যায়' : 'অঙ্গীকার';
        $html = "<h2>অধ্যায় {$i}: সূচনা</h2><p>বাংলা পাঠের {$marker} এবং নিরবচ্ছিন্ন অনুশীলন — অধ্যায় নম্বর {$i}।</p>";

        BookChapter::factory()->create([
            'book_id' => $book->id,
            'chapter_number' => $i,
            'title' => "অধ্যায় {$i}: সূচনা",
            'title_en' => "Chapter {$i}: Opening",
            'slug' => "chapter-{$i}",
            'content_disk' => 'r2',
            'content_path' => "books/private/chapters/book-{$book->id}-ch-{$i}.xhtml",
            'content_html' => $html,
            'word_count' => 500 + ($i * 50),
            'estimated_minutes' => 3 + $i,
            'size_bytes' => strlen($html),
            'is_sample' => $book->is_free || $i === 1,
        ]);
    }

    return $book->fresh(['chapters', 'files', 'author']);
}

beforeEach(function (): void {
    $this->seed(RolesAndSuperAdminSeeder::class);
    $this->seed(DictionarySeeder::class);
});

it('streams all chapters with a 15-minute signed URL to an entitled owner and rejects tampered signed URLs', function (): void {
    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');

    $book = createBookWithChapters();

    UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);

    Sanctum::actingAs($reader);

    $response = $this->getJson("/api/v1/books/{$book->slug}/chapters/4");

    $response->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertHeader('Content-Security-Policy')
        ->assertJsonPath('chapter.chapter_number', 4)
        ->assertJsonPath('chapter.mode', 'full')
        ->assertJsonPath('chapter.signed_url_ttl_minutes', 15);

    $signedUrl = $response->json('chapter.signed_url');
    expect($signedUrl)->toBeString()->toContain('signature=');

    // Fetch the signed single-chapter XHTML stream
    $streamRes = $this->get($signedUrl);
    $streamRes->assertOk()
        ->assertHeader('Content-Type', 'application/xhtml+xml; charset=UTF-8')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertSee('গোপনচতুর্থঅধ্যায়');

    // Tampering with signed URL fails with 403
    $tampered = $signedUrl.'tampered';
    $this->get($tampered)->assertForbidden();
});

it('returns 403 for non-entitled logged-in users on paid chapters and blocks non-subscription books for premium users', function (): void {
    $reader = User::factory()->create(['status' => 'active', 'plan' => 'free']);
    $reader->assignRole('reader');

    $paidBook = createBookWithChapters(['is_subscription_included' => true]);

    Sanctum::actingAs($reader);

    // C2-READER-010: Non-entitled logged-in user can read sample chapter 1 without ?mode=sample,
    // while chapter 2+ beyond sample_percent remains strictly 403.
    $this->getJson("/api/v1/books/{$paidBook->slug}/chapters/1")
        ->assertOk()
        ->assertJsonPath('chapter.mode', 'sample');

    $this->getJson("/api/v1/books/{$paidBook->slug}/chapters/2")
        ->assertForbidden();

    // Even in explicit sample mode, beyond sample_percent (20% of 5 = ch 1) is 403
    $this->getJson("/api/v1/books/{$paidBook->slug}/chapters/1?mode=sample")
        ->assertOk()
        ->assertJsonPath('chapter.mode', 'sample');

    $this->getJson("/api/v1/books/{$paidBook->slug}/chapters/2?mode=sample")
        ->assertForbidden();

    // Active Premium user STILL gets 403 on a paid book excluded from subscription
    $plan = SubscriptionPlan::factory()->create();
    Subscription::factory()->create([
        'user_id' => $reader->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'starts_at' => now()->subDays(2),
        'ends_at' => now()->addDays(28),
    ]);
    $reader->update(['plan' => 'premium']);

    $excludedBook = createBookWithChapters(['is_subscription_included' => false]);

    $this->getJson("/api/v1/books/{$excludedBook->slug}/chapters/3")
        ->assertForbidden();
});

it('blocks subscription-sourced books when premium expires while keeping owned books accessible', function (): void {
    $reader = User::factory()->create(['status' => 'active', 'plan' => 'premium']);
    $reader->assignRole('reader');

    $plan = SubscriptionPlan::factory()->create();
    $subscription = Subscription::factory()->create([
        'user_id' => $reader->id,
        'subscription_plan_id' => $plan->id,
        'status' => 'active',
        'starts_at' => now()->subDays(10),
        'ends_at' => now()->addDays(20),
    ]);

    $ownedBook = createBookWithChapters(['title' => 'কেনা বই', 'is_subscription_included' => true]);
    $subBook = createBookWithChapters(['title' => 'প্রিমিয়াম বই', 'is_subscription_included' => true]);

    UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $ownedBook->id,
        'source' => 'owned',
        'granted_at' => now()->subDays(10),
    ]);

    UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $subBook->id,
        'source' => 'subscription',
        'subscription_id' => $subscription->id,
        'granted_at' => now()->subDays(10),
        'expires_at' => now()->addDays(20),
    ]);

    Sanctum::actingAs($reader);

    // While Premium is active, both books stream all chapters
    $this->getJson("/api/v1/books/{$ownedBook->slug}/chapters/5")->assertOk()->assertJsonPath('chapter.mode', 'full');
    $activeSubRes = $this->getJson("/api/v1/books/{$subBook->slug}/chapters/5")->assertOk()->assertJsonPath('chapter.mode', 'full');
    $previouslySignedUrl = $activeSubRes->json('chapter.signed_url');

    // Expire the subscription (grace period also over)
    $subscription->update([
        'status' => 'expired',
        'ends_at' => now()->subDays(5),
        'grace_ends_at' => now()->subDays(2),
    ]);
    $reader->update(['plan' => 'free']);

    // Subscription-sourced book is NOW blocked (both API and previously issued signed URL!)
    $this->getJson("/api/v1/books/{$subBook->slug}/chapters/5")->assertForbidden();
    $this->get($previouslySignedUrl)->assertForbidden();

    // Owned book remains accessible forever
    $this->getJson("/api/v1/books/{$ownedBook->slug}/chapters/5")
        ->assertOk()
        ->assertJsonPath('chapter.mode', 'full');
});

it('lets guests read only up to sample_percent on paid books and all chapters on free books', function (): void {
    $paid20 = createBookWithChapters(['sample_percent' => 20], 5); // floor(5 * 20 / 100) = 1 chapter
    $paid40 = createBookWithChapters(['sample_percent' => 40], 5); // floor(5 * 40 / 100) = 2 chapters
    $freeBook = createBookWithChapters(['is_free' => true, 'price_bdt' => 0], 5);

    // Paid 20% sample: ch 1 allowed, ch 2 blocked
    $this->getJson("/api/v1/books/{$paid20->slug}/chapters/1")
        ->assertOk()
        ->assertJsonPath('chapter.mode', 'sample');

    $this->getJson("/api/v1/books/{$paid20->slug}/chapters/2")
        ->assertForbidden()
        ->assertJsonPath('error', 'sample_limit_reached');

    // Paid 40% sample: ch 1 & 2 allowed, ch 3 blocked
    $this->getJson("/api/v1/books/{$paid40->slug}/chapters/2")
        ->assertOk()
        ->assertJsonPath('chapter.mode', 'sample');

    $this->getJson("/api/v1/books/{$paid40->slug}/chapters/3")
        ->assertForbidden();

    // Free book: all 5 chapters open to guests
    $this->getJson("/api/v1/books/{$freeBook->slug}/chapters/5")
        ->assertOk()
        ->assertJsonPath('chapter.mode', 'free');
});

it('never exposes raw EPUB paths or private storage paths in any catalog, reader, TOC, or chapter response', function (): void {
    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');
    $book = createBookWithChapters();

    UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);

    Sanctum::actingAs($reader);

    $toc = $this->getJson("/api/v1/books/{$book->slug}/chapters")->assertOk();
    $ch = $this->getJson("/api/v1/books/{$book->slug}/chapters/1")->assertOk();
    $stream = $this->get($ch->json('chapter.signed_url'))->assertOk();
    $apiBook = $this->getJson("/api/v1/books/{$book->slug}")->assertOk();
    $webReader = $this->actingAs($reader, 'web')->get("/reader/{$book->slug}")->assertOk();

    foreach ([$toc->getContent(), $ch->getContent(), $stream->getContent(), $apiBook->getContent(), $webReader->getContent()] as $body) {
        expect($body)->not->toContain('books/private/')
            ->not->toContain('.epub')
            ->not->toContain('storage_path')
            ->not->toContain('content_path');
    }
});

it('syncs CFI reading progress idempotently across devices and persists bookmarks, 4-color highlights, notes, and notebook view', function (): void {
    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');
    $otherReader = User::factory()->create(['status' => 'active']);
    $otherReader->assignRole('reader');

    $book = createBookWithChapters();
    UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);

    Sanctum::actingAs($reader);

    // Device 1 upserts progress
    $this->postJson('/api/v1/reading-progress', [
        'book_slug' => $book->slug,
        'cfi' => 'epubcfi(/6/4!/4/2/10:0)',
        'percent' => 35.5,
        'chapter' => 'অধ্যায় ২: সূচনা',
        'page' => 64,
        'total_pages' => 180,
        'reading_seconds' => 420,
        'device_id' => 'android-pixel-1',
    ])->assertOk()->assertJsonPath('data.page', 64);

    // Device 2 updates same user+book row idempotently
    $this->postJson('/api/v1/reading-progress', [
        'book_slug' => $book->slug,
        'cfi' => 'epubcfi(/6/8!/4/2/14:0)',
        'percent' => 72.0,
        'chapter' => 'অধ্যায় ৪: সূচনা',
        'page' => 130,
        'total_pages' => 180,
        'reading_seconds' => 980,
        'device_id' => 'web-chrome-2',
    ])->assertOk()->assertJsonPath('data.device_id', 'web-chrome-2');

    expect(ReadingProgress::query()->where('user_id', $reader->id)->where('book_id', $book->id)->count())->toBe(1);

    $this->getJson("/api/v1/reading-progress/{$book->slug}")
        ->assertOk()
        ->assertJsonPath('data.cfi', 'epubcfi(/6/8!/4/2/14:0)')
        ->assertJsonPath('data.reading_seconds', 135); // 120s cap on first sync + 15s elapsed guard on immediate second sync

    // Bookmark CRUD
    $bm = $this->postJson('/api/v1/bookmarks', [
        'book_slug' => $book->slug,
        'cfi' => 'epubcfi(/6/4!/4/2/10:0)',
        'chapter' => 'অধ্যায় ২: সূচনা',
        'page' => 64,
        'label' => 'গুরুত্বপূর্ণ অংশ',
    ])->assertCreated();
    $bmId = $bm->json('data.id');

    $this->getJson("/api/v1/bookmarks?book_slug={$book->slug}")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    // Highlight + note CRUD (4 colors)
    $hl = $this->postJson('/api/v1/highlights', [
        'book_slug' => $book->slug,
        'cfi_range' => 'epubcfi(/6/4!/4/2,/1:0,/1:45)',
        'selected_text' => 'বাংলা পাঠের অঙ্গীকার এবং নিরবচ্ছিন্ন অনুশীলন',
        'color' => 'green',
        'note' => 'পরীক্ষার আগে আবার পড়তে হবে',
        'chapter' => 'অধ্যায় ২: সূচনা',
    ])->assertCreated();
    $hlId = $hl->json('data.id');

    $this->patchJson("/api/v1/highlights/{$hlId}", [
        'color' => 'blue',
        'note' => 'আপডেট করা নোট',
    ])->assertOk()->assertJsonPath('data.color', 'blue');

    $this->getJson("/api/v1/notes?book_slug={$book->slug}")
        ->assertOk()
        ->assertJsonCount(1, 'bookmarks')
        ->assertJsonCount(1, 'highlights');

    // Web Notebook view renders highlights, notes, and bookmarks with noindex headers
    $this->actingAs($reader, 'web')
        ->get("/reader/{$book->slug}/notebook")
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertSee('বাংলা পাঠের অঙ্গীকার')
        ->assertSee('আপডেট করা নোট')
        ->assertSee('গুরুত্বপূর্ণ অংশ');

    // Another user cannot delete reader's bookmark or highlight
    Sanctum::actingAs($otherReader);
    $this->deleteJson("/api/v1/bookmarks/{$bmId}")->assertForbidden();
    $this->deleteJson("/api/v1/highlights/{$hlId}")->assertForbidden();

    // Owner can delete their own bookmark & highlight
    Sanctum::actingAs($reader);
    $this->deleteJson("/api/v1/bookmarks/{$bmId}")->assertOk();
    $this->deleteJson("/api/v1/highlights/{$hlId}")->assertOk();
});

it('restricts in-book search to authorized chapters and supports Bengali dictionary lookup with inflection fallback', function (): void {
    $book = createBookWithChapters(['sample_percent' => 20], 5);

    // Guest cannot discover locked chapter 4 text via in-book search
    $this->getJson("/api/v1/books/{$book->slug}/search?q=".urlencode('গোপনচতুর্থঅধ্যায়'))
        ->assertOk()
        ->assertJsonPath('count', 0);

    // Guest CAN find text in sample chapter 1
    $this->getJson("/api/v1/books/{$book->slug}/search?q=".urlencode('অঙ্গীকার'))
        ->assertOk()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('matches.0.chapter_number', 1);

    // Entitled reader finds text in chapter 4
    $reader = User::factory()->create(['status' => 'active']);
    $reader->assignRole('reader');
    UserBook::query()->create([
        'user_id' => $reader->id,
        'book_id' => $book->id,
        'source' => 'owned',
        'granted_at' => now(),
    ]);

    Sanctum::actingAs($reader);
    $this->getJson("/api/v1/books/{$book->slug}/search?q=".urlencode('গোপনচতুর্থঅধ্যায়'))
        ->assertOk()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('matches.0.chapter_number', 4);

    // Bengali dictionary exact lookup + inflection suffix fallback
    expect(DictionaryEntry::query()->count())->toBeGreaterThanOrEqual(15);

    $this->getJson('/api/v1/dictionary?word='.urlencode('কোলাহল'))
        ->assertOk()
        ->assertJsonPath('found', true)
        ->assertJsonPath('entry.word', 'কোলাহল')
        ->assertJsonStructure(['entry' => ['word', 'pronunciation', 'meaning_bn', 'meaning_en']]);

    // Inflected form মনোযোগের -> resolves to মনোযোগ
    $this->getJson('/api/v1/dictionary?word='.urlencode('মনোযোগের'))
        ->assertOk()
        ->assertJsonPath('found', true)
        ->assertJsonPath('entry.word', 'মনোযোগ');

    $this->getJson('/api/v1/dictionary?word='.urlencode('অজানাশব্দ৯৯৯'))
        ->assertOk()
        ->assertJsonPath('found', false);
});

it('serves reader shell with paid copy protection, CSP/noindex headers, GEO sample preview, PWA manifest/SW, and robots.txt block', function (): void {
    $book = createBookWithChapters(['is_free' => false]);

    // Web reader shell for paid book
    $this->get("/reader/{$book->slug}")
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive')
        ->assertHeader('Content-Security-Policy')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertSee('data-paid-book="true"', false)
        ->assertSee('select-none', false)
        ->assertSee('data-offline-size-kb=', false)
        ->assertSee('rel="manifest" href="/manifest.webmanifest"', false)
        ->assertSee('Noto Serif Bengali')
        ->assertSee('Literata');

    // Public book detail page keeps server-side GEO sample excerpt AND links into /reader/{slug}
    $this->get("/en/books/{$book->slug}")
        ->assertOk()
        ->assertSee($book->sample_excerpt)
        ->assertSee("/reader/{$book->slug}", false);

    // PWA manifest, service worker, and robots.txt rules
    $manifestPath = public_path('manifest.webmanifest');
    $swPath = public_path('sw.js');
    $robotsPath = public_path('robots.txt');

    expect(File::exists($manifestPath))->toBeTrue();
    expect(File::exists($swPath))->toBeTrue();
    expect(File::exists($robotsPath))->toBeTrue();

    $manifest = json_decode(File::get($manifestPath), true);
    expect($manifest)->toBeArray()
        ->and($manifest['name'] ?? null)->toContain('LearnVow')
        ->and($manifest['display'] ?? null)->toBe('standalone');

    expect(File::get($swPath))->toContain('learnvow-offline-chapters-v1');
    expect(File::get($robotsPath))->toContain('Disallow: /reader/');
});
