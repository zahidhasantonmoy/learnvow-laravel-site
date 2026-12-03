<?php

namespace App\Console\Commands;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\BookFile;
use App\Models\Category;
use App\Models\User;
use App\Services\BookDetailsMarkdownParser;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Bulk-imports books uploaded to the private R2 bucket (books/{slug}/) into LearnVow.
 * Reads meta.json, *Book Details.md, license.json, and links book.pdf / book.epub privately.
 */
class ImportR2BooksCommand extends Command
{
    protected $signature = 'learnvow:import-r2-books
        {--disk=r2 : Filesystem disk holding private books}
        {--prefix=books : Prefix folder inside the private disk}
        {--covers-prefix=covers : Prefix folder inside the public covers bucket}
        {--dry-run : Parse and preview without writing to the database}';

    protected $description = 'Import books, metadata, and license_json from Cloudflare R2 private bucket into LearnVow';

    public function handle(BookDetailsMarkdownParser $parser): int
    {
        $diskName = (string) $this->option('disk');
        $prefix = trim((string) $this->option('prefix'), '/');
        $coversPrefix = trim((string) $this->option('covers-prefix'), '/');
        $dryRun = (bool) $this->option('dry-run');

        $disk = Storage::disk($diskName);
        $directories = $disk->directories($prefix);

        if ($directories === []) {
            $this->warn("No book folders found under {$diskName}:{$prefix}/");

            return self::SUCCESS;
        }

        $imported = 0;
        $skipped = 0;

        foreach ($directories as $dir) {
            $folderName = basename($dir);
            if (mb_strtolower($folderName) === 'reading list' || mb_strtolower($folderName) === 'reading-list') {
                $skipped++;
                continue;
            }

            $files = $disk->files($dir);
            $bookFilePath = $this->findFirstByExtension($files, ['epub', 'pdf']);
            $markdownPath = $this->findFirstByExtension($files, ['md']);
            $metaJsonPath = $this->findByBasename($files, 'meta.json');
            $licenseJsonPath = $this->findByBasename($files, 'license.json');

            if ($bookFilePath === null && $markdownPath === null) {
                $this->line("Skipping {$folderName} (no PDF/EPUB or Book Details.md found)");
                $skipped++;
                continue;
            }

            $meta = [];
            if ($metaJsonPath !== null) {
                $decoded = json_decode((string) $disk->get($metaJsonPath), true);
                if (is_array($decoded)) {
                    $meta = $decoded;
                }
            }

            $parsed = $markdownPath !== null
                ? $parser->parse((string) $disk->get($markdownPath))
                : [
                    'title' => null,
                    'subtitle' => null,
                    'author_name' => null,
                    'publisher' => null,
                    'published_year' => null,
                    'edition' => null,
                    'isbn' => null,
                    'language' => 'en',
                    'page_count' => null,
                    'format' => null,
                    'description' => null,
                    'sample_excerpt' => null,
                    'is_public_domain' => false,
                    'license_json' => [],
                ];

            $licenseOverride = [];
            if ($licenseJsonPath !== null) {
                $decodedLic = json_decode((string) $disk->get($licenseJsonPath), true);
                if (is_array($decodedLic)) {
                    $licenseOverride = $decodedLic;
                }
            }

            $slug = Str::slug((string) ($meta['slug'] ?? $folderName));
            if ($slug === '') {
                $skipped++;
                continue;
            }

            $title = (string) ($meta['title'] ?? $parsed['title'] ?? Str::title(str_replace('-', ' ', $slug)));
            $titleEn = (string) ($meta['title_en'] ?? $parsed['title'] ?? $title);
            $authorName = (string) ($meta['author_name'] ?? $parsed['author_name'] ?? 'LearnVow Classic Library');
            $categoryName = (string) ($meta['category_name'] ?? 'General');
            $isPublicDomain = (bool) ($meta['is_public_domain'] ?? $parsed['is_public_domain']);
            $priceBdt = (int) ($meta['price_bdt'] ?? 0);
            $isFree = array_key_exists('is_free', $meta) ? (bool) $meta['is_free'] : ($priceBdt === 0);
            $isSubIncluded = array_key_exists('is_subscription_included', $meta) ? (bool) $meta['is_subscription_included'] : (! $isFree);
            $hasCover = (bool) ($meta['has_cover'] ?? true);

            $licenseJson = array_merge($parsed['license_json'], $licenseOverride);

            if ($dryRun) {
                $this->info("[DRY-RUN] {$slug} | {$title} | Author: {$authorName} | Category: {$categoryName} | PD: ".($isPublicDomain ? 'yes' : 'no').' | Price: '.$priceBdt);
                $imported++;
                continue;
            }

            $categorySlug = Str::slug($categoryName) ?: 'general';
            $category = Category::query()->firstOrCreate(
                ['slug' => $categorySlug],
                [
                    'name' => $categoryName,
                    'name_en' => $categoryName,
                    'sort_order' => 50,
                ]
            );

            $author = $this->resolveAuthor($authorName);

            $book = Book::query()->updateOrCreate(
                ['slug' => $slug],
                [
                    'author_id' => $author->id,
                    'category_id' => $category->id,
                    'title' => $title,
                    'title_en' => $titleEn,
                    'subtitle' => $parsed['subtitle'],
                    'description' => $parsed['description'] ?: $title,
                    'description_en' => $parsed['description'] ?: $titleEn,
                    'sample_excerpt' => $parsed['sample_excerpt'],
                    'isbn' => $parsed['isbn'],
                    'language' => $parsed['language'],
                    'price_bdt' => $isFree ? 0 : $priceBdt,
                    'is_free' => $isFree,
                    'is_public_domain' => $isPublicDomain,
                    'is_subscription_included' => $isSubIncluded,
                    'sample_percent' => 10,
                    'page_count' => $parsed['page_count'],
                    'published_year' => $parsed['published_year'],
                    'publisher' => $parsed['publisher'],
                    'cover_public_path' => $hasCover ? "{$coversPrefix}/{$slug}" : null,
                    'license_json' => $licenseJson !== [] ? $licenseJson : null,
                    'status' => 'published',
                    'published_at' => now(),
                ]
            );

            if ($bookFilePath !== null) {
                $ext = strtolower(pathinfo($bookFilePath, PATHINFO_EXTENSION));
                $isPdf = $ext === 'pdf';

                BookFile::query()->updateOrCreate(
                    [
                        'book_id' => $book->id,
                        'type' => $isPdf ? 'pdf' : 'epub',
                    ],
                    [
                        'disk' => $diskName,
                        'storage_path' => $bookFilePath,
                        'original_filename' => basename($bookFilePath),
                        'mime_type' => $isPdf ? 'application/pdf' : 'application/epub+zip',
                        'size_bytes' => (int) ($disk->size($bookFilePath) ?: 0),
                        'is_fixed_layout' => $isPdf,
                        'is_active' => true,
                    ]
                );
            }

            // Ensure at least a Chapter 1 preview exists so web reader & SEO sample work cleanly
            if (! $book->chapters()->exists() && ! empty($book->description)) {
                $html = '<h2>'.e($book->title).'</h2><p>'.nl2br(e((string) $book->description)).'</p>';
                BookChapter::query()->create([
                    'book_id' => $book->id,
                    'chapter_number' => 1,
                    'slug' => 'chapter-1',
                    'title' => 'Overview & Preview',
                    'title_en' => 'Overview & Preview',
                    'content_disk' => $diskName,
                    'content_html' => $html,
                    'word_count' => max(1, str_word_count(strip_tags($html))),
                    'estimated_minutes' => 2,
                    'size_bytes' => strlen($html),
                    'is_sample' => true,
                ]);
            }

            $this->info("Imported: {$book->slug} ({$book->title})");
            $imported++;
        }

        $this->newLine();
        $this->info("Done! Imported/updated: {$imported}, Skipped: {$skipped}.");

        return self::SUCCESS;
    }

    private function resolveAuthor(string $authorName): Author
    {
        $cleanName = trim(preg_replace('/\s*\([^)]*\)\s*/', '', $authorName) ?: $authorName);
        $slug = Str::slug($cleanName) ?: 'learnvow-author';

        $existing = Author::query()->where('slug', $slug)->first();
        if ($existing !== null) {
            return $existing;
        }

        $ownerUser = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'super-admin'))->first()
            ?? User::query()->firstOrCreate(
                ['email' => 'library@learnvow.com'],
                [
                    'name' => 'LearnVow Library',
                    'password' => Hash::make(Str::random(32)),
                    'status' => 'active',
                ]
            );

        return Author::query()->create([
            'user_id' => $ownerUser->id,
            'pen_name' => $cleanName,
            'pen_name_en' => $cleanName,
            'slug' => $slug,
            'type' => 'author',
            'revenue_share_pct' => 80,
            'status' => 'approved',
        ]);
    }

    /**
     * @param  list<string>  $files
     * @param  list<string>  $extensions
     */
    private function findFirstByExtension(array $files, array $extensions): ?string
    {
        foreach ($files as $file) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (in_array($ext, $extensions, true)) {
                return $file;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $files
     */
    private function findByBasename(array $files, string $basename): ?string
    {
        foreach ($files as $file) {
            if (strtolower(basename($file)) === strtolower($basename)) {
                return $file;
            }
        }

        return null;
    }
}
