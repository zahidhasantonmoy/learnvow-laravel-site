<?php

namespace App\Console\Commands;

use App\Models\Author;
use App\Models\AuthorEarning;
use App\Services\AdminOperationsService;
use App\Services\AuthorEarningService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Monthly settlement of the LearnVow Premium author pool.
 *
 * Uses integer poisha only:
 *   pool = intdiv(net_subscription_revenue_poisha * default_author_share_pct, 100)
 * Creates reviewable `pending` AuthorEarning rows (`source = 'subscription_read'`)
 * and is idempotent per (author_id, period_month, source).
 */
class SettleSubscriptionPoolCommand extends Command
{
    protected $signature = 'author:settle-subscription-pool {--month= : Period month in YYYY-MM format (defaults to previous month)}';

    protected $description = 'Create reviewable pending subscription pool AuthorEarning rows for a calendar month.';

    public function handle(AuthorEarningService $earnings, AdminOperationsService $admin): int
    {
        $rawMonth = $this->option('month');
        $periodMonth = is_string($rawMonth) && preg_match('/^\d{4}-\d{2}$/', $rawMonth)
            ? $rawMonth
            : Carbon::now('Asia/Dhaka')->subMonthNoOverflow()->format('Y-m');

        $settings = $admin->currentSettings();
        $sharePct = max(0, min(100, (int) ($settings['default_author_share_pct'] ?? 80)));

        $created = 0;
        $skipped = 0;

        $authors = Author::query()
            ->where('status', 'approved')
            ->orderBy('id')
            ->get();

        foreach ($authors as $author) {
            $exists = AuthorEarning::query()
                ->where('author_id', $author->id)
                ->where('source', 'subscription_read')
                ->where('period_month', $periodMonth)
                ->exists();

            if ($exists) {
                $skipped++;

                continue;
            }

            $summary = $earnings->calculateSubscriptionPoolForAuthor($author, $periodMonth);
            $poolSharePoisha = (int) $summary['estimated_poisha'];

            if ($poolSharePoisha <= 0) {
                continue;
            }

            DB::transaction(function () use ($author, $periodMonth, $summary, $sharePct, $poolSharePoisha, &$created): void {
                // Re-check inside transaction for concurrency safety
                if (AuthorEarning::query()
                    ->where('author_id', $author->id)
                    ->where('source', 'subscription_read')
                    ->where('period_month', $periodMonth)
                    ->lockForUpdate()
                    ->exists()
                ) {
                    return;
                }

                AuthorEarning::query()->create([
                    'author_id' => $author->id,
                    'book_id' => null,
                    'order_item_id' => null,
                    'author_payout_id' => null,
                    'source' => 'subscription_read',
                    'period_month' => $periodMonth,
                    'gross_poisha' => (int) $summary['subscription_net_revenue_poisha'],
                    'fee_poisha' => 0,
                    'share_pct' => $sharePct,
                    'net_poisha' => $poolSharePoisha,
                    'reading_share_bps' => (int) $summary['share_bps'],
                    'status' => 'pending',
                ]);

                $created++;
            });
        }

        $this->info("Subscription pool settlement [{$periodMonth}]: created {$created}, skipped {$skipped}.");

        return self::SUCCESS;
    }
}
