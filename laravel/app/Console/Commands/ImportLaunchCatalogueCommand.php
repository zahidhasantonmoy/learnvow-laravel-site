<?php

namespace App\Console\Commands;

use App\Models\Author;
use App\Models\Book;
use App\Models\BookChapter;
use App\Models\BookFile;
use App\Models\Category;
use App\Models\PrintEdition;
use App\Models\User;
use App\Support\BanglaTransliterator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Bulk-import command for the 100-book LearnVow launch catalogue
 * (public-domain classics + owner commissioned collection) from CSV + EPUB paths in R2.
 */
class ImportLaunchCatalogueCommand extends Command
{
    protected $signature = 'catalog:import-launch
        {csv : Path to the launch catalogue CSV file}
        {--disk=r2 : Storage disk containing the EPUB files (default: r2)}
        {--verify-files : Fail row if EPUB object is missing on the target disk}
        {--dry-run : Validate CSV rows without writing to the database}';

    protected $description = 'Bulk-import the 100-book launch catalogue (public-domain classics + owner collection) from CSV and R2 EPUBs';

    public function handle(): int
    {
        $csvPath = (string) $this->argument('csv');
        if (! is_file($csvPath) || ! is_readable($csvPath)) {
            $this->error("CSV file not found or unreadable: {$csvPath}");

            return self::FAILURE;
        }

        $diskName = (string) $this->option('disk');
        $verifyFiles = (bool) $this->option('verify-files');
        $dryRun = (bool) $this->option('dry-run');

        $handle = fopen($csvPath, 'rb');
        if ($handle === false) {
            $this->error("Unable to open CSV file: {$csvPath}");

            return self::FAILURE;
        }

        $headers = fgetcsv($handle);
        if (! is_array($headers) || $headers === []) {
            fclose($handle);
            $this->error('CSV header row is missing.');

            return self::FAILURE;
        }

        $headers = array_map(static fn ($h): string => trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h)), $headers);
        $requiredCols = ['slug', 'title', 'author_name', 'category_slug'];
        foreach ($requiredCols as $col) {
            if (! in_array($col, $headers, true)) {
                fclose($handle);
                $this->error("Missing required CSV column: {$col}");

                return self::FAILURE;
            }
        }

        $ownerUser = User::query()->role('super-admin')->first() ?? User::query()->first();
        if ($ownerUser === null && ! $dryRun) {
            fclose($handle);
            $this->error('No Super Admin user exists. Run RolesAndSuperAdminSeeder first.');

            return self::FAILURE;
        }

        $imported = 0;
        $updated = 0;
        $skipped = 0;
        $rowNum = 1;

        while (($values = fgetcsv($handle)) !== false) {
            $rowNum++;
            if ($values === [null] || count(array_filter($values, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $row = [];
            foreach ($headers as $idx => $key) {
                $row[$key] = isset($values[$idx]) ? trim((string) $values[$idx]) : '';
            }

            $slug = Str::slug($row['slug'] ?: ($row['title_en'] ?? '') ?: $row['title']);
            if ($slug === '' || $row['title'] === '' || $row['author_name'] === '') {
                $this->warn("Row {$rowNum}: skipped (missing slug, title, or author_name).");
                $skipped++;

                continue;
            }

            $epubPath = $row['epub_r2_path'] ?? '';
            if ($verifyFiles && $epubPath !== '' && ! Storage::disk($diskName)->exists($epubPath)) {
                $this->warn("Row {$rowNum} [{$slug}]: skipped (EPUB missing on disk [{$diskName}]: {$epubPath}).");
                $skipped++;

                continue;
            }

            if ($dryRun) {
                $imported++;

                continue;
            }

            $wasExisting = Book::query()->where('slug', $slug)->exists();

            DB::transaction(function () use ($row, $slug, $epubPath, $diskName, $ownerUser): void {
                $catSlug = Str::slug($row['category_slug'] ?? '') ?: 'literature';
                $category = Category::query()->firstOrCreate(
                    ['slug' => $catSlug],
                    [
                        'name' => ($row['category_name'] ?? '') ?: Str::headline($catSlug),
                        'name_en' => Str::headline($catSlug),
                        'is_active' => true,
                    ]
                );

                $authorSlug = Str::slug($row['author_slug'] ?? '') ?: Str::slug($row['author_name']);
                $author = Author::query()->where('slug', $authorSlug)->first();
                if ($author === null) {
                    $authorUser = User::query()->firstOrCreate(
                        ['email' => "catalog-author+{$authorSlug}@learnvow.com"],
                        [
                            'name' => ($row['author_name_en'] ?? '') ?: $row['author_name'],
                            'password' => null,
                            'locale' => 'bn',
                            'country' => 'BD',
                            'plan' => 'free',
                            'status' => 'active',
                        ]
                    );
                    if (! $authorUser->hasRole('reader')) {
                        $authorUser->assignRole('reader');
                    }
                    if (! $authorUser->hasRole('author')) {
                        $authorUser->assignRole('author');
                    }

                    $author = Author::query()->create([
                        'user_id' => $authorUser->id,
                        'slug' => $authorSlug,
                        'pen_name' => $row['author_name'],
                        'pen_name_en' => ($row['author_name_en'] ?? '') ?: $row['author_name'],
                        'type' => ($row['source_collection'] ?? '') === 'owner_collection' ? 'publisher' : 'author',
                        'revenue_share_pct' => (int) config('learnvow.money.author_share_pct', 80),
                        'status' => 'approved',
                        'approved_by' => $ownerUser->id,
                        'approved_at' => now(),
                    ]);
                }

                $isPublicDomain = $this->toBool($row['is_public_domain'] ?? '0');
                $isFree = $isPublicDomain || $this->toBool($row['is_free'] ?? '0');
                $pricePoisha = $isFree ? 0 : (int) (($row['price_bdt'] ?? '') ?: 15000);
                $bdPod = $this->toBool($row['bd_pod'] ?? '0');
                $printPdf = $this->toBool($row['print_pdf'] ?? '0');
                $pageCount = max(1, (int) (($row['page_count'] ?? '') ?: 160));
                $sampleExcerpt = ($row['sample_excerpt'] ?? '') ?: "Sample excerpt of {$row['title']} by {$row['author_name']}.";
                $aliases = trim(implode(' ', array_filter([
                    $row['title'],
                    $row['title_en'] ?? '',
                    $row['author_name'],
                    BanglaTransliterator::toLatin($row['title']),
                    BanglaTransliterator::toLatin($row['author_name']),
                ])));

                $book = Book::query()->updateOrCreate(
                    ['slug' => $slug],
                    [
                        'author_id' => $author->id,
                        'category_id' => $category->id,
                        'title' => $row['title'],
                        'title_en' => ($row['title_en'] ?? '') ?: null,
                        'description' => ($row['description'] ?? '') ?: $sampleExcerpt,
                        'description_en' => ($row['description_en'] ?? '') ?: null,
                        'sample_excerpt' => $sampleExcerpt,
                        'search_aliases' => $aliases,
                        'language' => ($row['language'] ?? '') ?: 'bn',
                        'price_bdt' => $pricePoisha,
                        'is_free' => $isFree,
                        'is_public_domain' => $isPublicDomain,
                        'is_subscription_included' => $isFree ? false : $this->toBool($row['is_subscription_included'] ?? '1'),
                        'book_type' => 'ebook',
                        'sample_percent' => $isFree ? 100 : max(5, min(50, (int) (($row['sample_percent'] ?? '') ?: 10))),
                        'page_count' => $pageCount,
                        'status' => 'published',
                        'approved_by' => $ownerUser->id,
                        'published_at' => now(),
                        'bd_pod' => $bdPod,
                        'intl_pod' => false,
                        'print_pdf' => $printPdf,
                        'series_name' => ($row['series_name'] ?? '') !== '' ? $row['series_name'] : null,
                        'series_slug' => ($row['series_slug'] ?? '') !== '' ? Str::slug($row['series_slug']) : null,
                        'series_order' => ($row['series_order'] ?? '') !== '' ? (int) $row['series_order'] : null,
                        'author_contract_accepted_at' => now(),
                        'author_contract_version' => ($row['contract_ref'] ?? '') ?: ($isPublicDomain ? 'public-domain' : 'v1.0-2026'),
                    ]
                );

                if ($epubPath !== '') {
                    BookFile::query()->updateOrCreate(
                        ['book_id' => $book->id, 'type' => 'epub'],
                        [
                            'disk' => $diskName,
                            'storage_path' => $epubPath,
                            'mime_type' => 'application/epub+zip',
                            'size_bytes' => Storage::disk($diskName)->exists($epubPath)
                                ? (int) Storage::disk($diskName)->size($epubPath)
                                : 102400,
                            'is_active' => true,
                        ]
                    );
                }

                BookChapter::query()->firstOrCreate(
                    ['book_id' => $book->id, 'chapter_number' => 1],
                    [
                        'title' => 'অধ্যায় ১',
                        'title_en' => 'Chapter 1',
                        'slug' => 'chapter-1',
                        'content_disk' => $diskName,
                        'content_html' => '<h2>'.e($book->title).'</h2><p>'.nl2br(e($sampleExcerpt)).'</p>',
                        'word_count' => max(20, str_word_count(strip_tags($sampleExcerpt))),
                        'estimated_minutes' => 5,
                        'size_bytes' => strlen($sampleExcerpt),
                        'is_sample' => true,
                    ]
                );

                if ($bdPod) {
                    PrintEdition::query()->firstOrCreate(
                        ['book_id' => $book->id, 'edition_type' => 'bd_pod'],
                        [
                            'print_file_disk' => $diskName,
                            'trim_size' => '5.5 x 8.5 in (Demy)',
                            'paper_type' => '80gsm Cream Offset',
                            'binding' => 'paperback',
                            'page_count' => $pageCount,
                            'price_poisha' => max(32000, $pricePoisha + 18000),
                            'is_active' => true,
                        ]
                    );
                }

                if ($printPdf) {
                    PrintEdition::query()->firstOrCreate(
                        ['book_id' => $book->id, 'edition_type' => 'print_pdf'],
                        [
                            'print_file_disk' => $diskName,
                            'trim_size' => 'A4 Print-Ready PDF',
                            'paper_type' => '300 DPI Licensed Personal Copy',
                            'binding' => 'pdf',
                            'page_count' => $pageCount,
                            'price_poisha' => max(30000, $pricePoisha * 2),
                            'is_active' => true,
                        ]
                    );
                }
            });

            if ($wasExisting) {
                $updated++;
            } else {
                $imported++;
            }
        }

        fclose($handle);

        $modeLabel = $dryRun ? 'DRY-RUN' : 'IMPORT COMPLETE';
        $this->info("[{$modeLabel}] Imported: {$imported}, Updated: {$updated}, Skipped: {$skipped}");

        return self::SUCCESS;
    }

    private function toBool(string $val): bool
    {
        return in_array(strtolower(trim($val)), ['1', 'true', 'yes', 'y'], true);
    }
}
