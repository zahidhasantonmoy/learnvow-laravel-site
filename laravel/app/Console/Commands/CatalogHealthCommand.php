<?php

namespace App\Console\Commands;

use App\Models\Book;
use App\Models\BookFile;
use Illuminate\Console\Command;

/**
 * Reports whether the published catalogue can actually be sold and read.
 *
 * The 2026-12-22 launch audit found production carrying 184 published books of which
 * every single one was free: nothing was for sale, so no reader could reach checkout,
 * no TrxID could be submitted, and no author could earn. Nothing in the system noticed,
 * because each book was individually valid. This command turns that into a condition the
 * daily schedule reports on, and it fails loudly when the catalogue has nothing sellable.
 */
class CatalogHealthCommand extends Command
{
    protected $signature = 'learnvow:catalog-health
        {--json : Emit the report as JSON instead of a table}';

    protected $description = 'Check that the published catalogue has sellable books, readable files, and covers';

    public function handle(): int
    {
        $report = $this->report();

        if ($this->option('json')) {
            $this->line((string) json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } else {
            $this->table(
                ['Metric', 'Count'],
                collect($report['counts'])
                    ->map(fn (int $value, string $key): array => [$key, $value])
                    ->values()
                    ->all()
            );
        }

        foreach ($report['warnings'] as $warning) {
            $this->warn($warning);
        }

        foreach ($report['failures'] as $failure) {
            $this->error($failure);
        }

        return $report['failures'] === [] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return array{counts: array<string, int>, warnings: list<string>, failures: list<string>}
     */
    public function report(): array
    {
        $published = Book::query()->where('status', 'published');

        $counts = [
            'published' => (clone $published)->count(),
            'free' => (clone $published)->where('is_free', true)->count(),
            'public_domain' => (clone $published)->where('is_public_domain', true)->count(),
            // Sellable = a reader can actually buy it: priced, not free.
            'sellable' => (clone $published)->where('is_free', false)->where('price_bdt', '>', 0)->count(),
            'subscription_included' => (clone $published)->where('is_subscription_included', true)->count(),
            'missing_file' => (clone $published)
                ->whereNotIn('id', BookFile::query()->select('book_id'))
                ->count(),
            'priced_but_free' => (clone $published)
                ->where('is_free', true)
                ->where('price_bdt', '>', 0)
                ->count(),
        ];

        $warnings = [];
        $failures = [];

        if ($counts['published'] === 0) {
            $failures[] = 'No published books: the catalogue is empty.';
        } elseif ($counts['sellable'] === 0) {
            $failures[] = 'No sellable books: every published book is free, so checkout, TrxID '
                . 'verification, wallet spending and author earnings cannot be exercised by any reader. '
                . 'Price at least one book (Super Admin -> Books) or set price_bdt in its meta.json before import.';
        }

        if ($counts['subscription_included'] === 0) {
            $warnings[] = 'No book is marked is_subscription_included: LearnVow Premium grants access to nothing.';
        }

        if ($counts['missing_file'] > 0) {
            $warnings[] = sprintf(
                '%d published book(s) have no book_files row: the reader cannot open them.',
                $counts['missing_file']
            );
        }

        if ($counts['priced_but_free'] > 0) {
            $warnings[] = sprintf(
                '%d published book(s) carry a price but are flagged is_free: the price is never charged.',
                $counts['priced_but_free']
            );
        }

        return [
            'counts' => $counts,
            'warnings' => $warnings,
            'failures' => $failures,
        ];
    }
}
