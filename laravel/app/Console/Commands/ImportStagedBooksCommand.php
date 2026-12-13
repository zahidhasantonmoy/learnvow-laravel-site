<?php

namespace App\Console\Commands;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\BookFile;
use App\Models\Category;
use App\Models\ReadingCircle;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportStagedBooksCommand extends Command
{
    protected $signature = 'learnvow:import-books
        {--manifest= : Path to staged-books-manifest.json}
        {--cleanup-dummy : Unpublish and soft-delete [TEST]/[QA-TEST] books and demo clubs}';

    protected $description = 'Import verified Public Domain books from staged-books-manifest.json into LearnVow catalog & R2 book_files.';

    public function handle(): int
    {
        $manifestPath = $this->option('manifest') ?: database_path('seeders/data/staged-books-manifest.json');

        if (! is_file($manifestPath)) {
            $this->error("Manifest not found: {$manifestPath}");

            return self::FAILURE;
        }

        $raw = file_get_contents($manifestPath);
        $raw = is_string($raw) ? preg_replace('/^\xEF\xBB\xBF/', '', $raw) : '[]';
        $items = json_decode($raw ?: '[]', true);
        if (! is_array($items) || $items === []) {
            $this->error('Manifest is empty or invalid JSON.');

            return self::FAILURE;
        }

        if ($this->option('cleanup-dummy')) {
            $this->cleanupDummyCatalog();
        }

        $categories = Category::query()->pluck('id', 'slug')->all();
        $imported = 0;

        foreach ($items as $item) {
            if (! is_array($item) || empty($item['slug']) || empty($item['title'])) {
                continue;
            }

            DB::transaction(function () use ($item, $categories, &$imported): void {
                $slug = Str::slug((string) $item['slug']);
                $authorNameEn = trim((string) ($item['author_name_en'] ?? $item['author_name'] ?? 'Classic Author'));
                $authorNameBn = trim((string) ($item['author_name'] ?? $authorNameEn));
                $authorSlug = Str::slug($authorNameEn) ?: 'classic-author-'.substr(md5($authorNameBn), 0, 8);

                $author = Author::query()->where('slug', $authorSlug)->first();
                if ($author === null) {
                    $user = User::query()->firstOrCreate(
                        ['email' => "classic.{$authorSlug}@learnvow.internal"],
                        [
                            'name' => $authorNameEn,
                            'password' => Hash::make(Str::random(40)),
                            'status' => 'active',
                            'plan' => 'free',
                            'locale' => ($item['language'] ?? 'en') === 'bn' ? 'bn' : 'en',
                            'email_verified_at' => now(),
                        ],
                    );

                    if (! $user->hasRole('author')) {
                        $user->assignRole('author');
                    }

                    $author = Author::query()->create([
                        'user_id' => $user->id,
                        'pen_name' => $authorNameBn,
                        'pen_name_en' => $authorNameEn,
                        'slug' => $authorSlug,
                        'bio' => ! empty($item['author_death_year'])
                            ? "{$authorNameBn} (মৃ. {$item['author_death_year']}) — পাবলিক ডোমেইন ধ্রুপদী লেখক।"
                            : "{$authorNameBn} — পাবলিক ডোমেইন লেখক।",
                        'bio_en' => ! empty($item['author_death_year'])
                            ? "{$authorNameEn} (d. {$item['author_death_year']}) — Verified Public Domain author."
                            : "{$authorNameEn} — Verified Public Domain author.",
                        'type' => 'author',
                        'status' => 'approved',
                        'revenue_share_pct' => 80,
                        'approved_at' => now(),
                    ]);
                }

                $categorySlug = (string) ($item['category_slug'] ?? 'fiction');
                $categoryId = $categories[$categorySlug] ?? ($categories['fiction'] ?? null);

                $title = trim((string) $item['title']);
                $titleEn = trim((string) ($item['title_en'] ?? $title));
                $excerpt = trim((string) ($item['sample_excerpt'] ?? ''));
                $description = trim((string) ($item['description'] ?? ''));
                $descriptionEn = trim((string) ($item['description_en'] ?? $description));

                $book = Book::withTrashed()->updateOrCreate(
                    ['slug' => $slug],
                    [
                        'author_id' => $author->id,
                        'category_id' => $categoryId,
                        'title' => $title,
                        'title_en' => $titleEn,
                        'description' => $description !== '' ? $description : null,
                        'description_en' => $descriptionEn !== '' ? $descriptionEn : null,
                        'sample_excerpt' => $excerpt !== '' ? Str::limit($excerpt, 2000, '') : null,
                        'language' => ($item['language'] ?? 'en') === 'bn' ? 'bn' : 'en',
                        'price_bdt' => 0,
                        'is_free' => true,
                        'is_public_domain' => true,
                        'is_subscription_included' => true,
                        'book_type' => 'ebook',
                        'has_audiobook' => false,
                        'sample_percent' => 100,
                        'page_count' => isset($item['page_count']) && (int) $item['page_count'] > 0 ? (int) $item['page_count'] : null,
                        'published_year' => isset($item['published_year']) && (int) $item['published_year'] > 0 ? (int) $item['published_year'] : null,
                        'status' => 'published',
                        'published_at' => now(),
                        'cover_public_path' => "covers/{$slug}",
                        'deleted_at' => null,
                    ],
                );

                $fileName = (string) ($item['file_name'] ?? "pdf-{$slug}.pdf");
                $storagePath = "books/private/{$slug}/{$fileName}";

                BookFile::query()->updateOrCreate(
                    ['book_id' => $book->id, 'type' => 'pdf'],
                    [
                        'disk' => 'r2',
                        'storage_path' => $storagePath,
                        'original_filename' => $fileName,
                        'mime_type' => 'application/pdf',
                        'size_bytes' => (int) ($item['file_size_bytes'] ?? 0),
                        'is_fixed_layout' => true,
                        'is_active' => true,
                    ],
                );

                $chapterHtml = $excerpt !== ''
                    ? '<h2>'.e($title).'</h2><p>'.nl2br(e(Str::limit($excerpt, 2000, ''))).'</p>'
                    : '<h2>'.e($title).'</h2><p>'.e($description !== '' ? $description : $title).'</p>';

                BookChapter::query()->updateOrCreate(
                    ['book_id' => $book->id, 'chapter_number' => 1],
                    [
                        'title' => 'অধ্যায় ১',
                        'title_en' => 'Chapter 1',
                        'slug' => 'chapter-1',
                        'content_disk' => 'r2',
                        'content_html' => $chapterHtml,
                        'word_count' => max(1, str_word_count(strip_tags($chapterHtml))),
                        'estimated_minutes' => 3,
                        'size_bytes' => strlen($chapterHtml),
                        'is_sample' => true,
                    ],
                );

                $imported++;
            });
        }

        $this->info("Imported/updated {$imported} verified Public Domain books.");

        return self::SUCCESS;
    }

    private function cleanupDummyCatalog(): void
    {
        $dummyBooks = Book::query()
            ->where(function ($q): void {
                $q->where('title', 'like', '[TEST]%')
                    ->orWhere('title', 'like', '[QA-TEST]%')
                    ->orWhere('title_en', 'like', '[TEST]%')
                    ->orWhere('title_en', 'like', '[QA-TEST]%')
                    ->orWhere('slug', 'like', 'test-qa-%');
            })
            ->get();

        foreach ($dummyBooks as $dummy) {
            $dummy->forceFill(['status' => 'taken_down'])->save();
            $dummy->delete();
        }

        $dummyClubs = ReadingCircle::query()
            ->where('name', 'like', '[TEST]%')
            ->orWhere('name', 'like', '[QA-TEST]%')
            ->orWhere('slug', 'like', 'test-%')
            ->get();

        foreach ($dummyClubs as $club) {
            $club->delete();
        }

        $this->info("Cleaned up {$dummyBooks->count()} dummy book(s) and {$dummyClubs->count()} dummy club(s).");
    }
}
