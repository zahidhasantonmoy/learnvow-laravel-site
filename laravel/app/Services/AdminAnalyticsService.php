<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Order;
use App\Models\ReadingProgress;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Super Admin executive analytics service.
 * All revenue figures are strictly integer poisha (1 BDT = 100 poisha).
 */
class AdminAnalyticsService
{
    /**
     * @return array{
     *     total_users: int,
     *     active_users: int,
     *     active_premium_count: int,
     *     revenue_by_channel: array{
     *         book_sales_poisha: int,
     *         subscription_poisha: int,
     *         topup_poisha: int,
     *         print_poisha: int,
     *         total_poisha: int,
     *     },
     *     total_reading_minutes: int,
     *     top_books: Collection<int, Book>,
     * }
     */
    public function summary(): array
    {
        $totalUsers = User::query()->count();
        $activeUsers = User::query()->where('status', 'active')->count();

        $activePremiumCount = Subscription::query()
            ->whereIn('status', ['trial', 'active', 'grace'])
            ->where(function ($query): void {
                $query->where('ends_at', '>=', now())
                    ->orWhere('grace_ends_at', '>=', now());
            })
            ->distinct('user_id')
            ->count('user_id');

        $paidByType = Order::query()
            ->where('status', 'paid')
            ->selectRaw('type, COALESCE(SUM(total_poisha), 0) as sum_poisha')
            ->groupBy('type')
            ->pluck('sum_poisha', 'type')
            ->all();

        $bookSalesPoisha = (int) ($paidByType['book'] ?? 0) + (int) ($paidByType['gift'] ?? 0);
        $subscriptionPoisha = (int) ($paidByType['subscription'] ?? 0);
        $topupPoisha = (int) ($paidByType['wallet_topup'] ?? 0);
        $printPoisha = (int) ($paidByType['print'] ?? 0);
        $totalPoisha = $bookSalesPoisha + $subscriptionPoisha + $topupPoisha + $printPoisha;

        $totalReadingSeconds = (int) ReadingProgress::query()->sum('reading_seconds');
        $totalReadingMinutes = intdiv($totalReadingSeconds, 60);

        $topBooks = Book::query()
            ->with('author')
            ->where('status', 'published')
            ->orderByDesc('reads_count')
            ->orderByDesc('rating_avg')
            ->limit(5)
            ->get();

        return [
            'total_users' => $totalUsers,
            'active_users' => $activeUsers,
            'active_premium_count' => $activePremiumCount,
            'revenue_by_channel' => [
                'book_sales_poisha' => $bookSalesPoisha,
                'subscription_poisha' => $subscriptionPoisha,
                'topup_poisha' => $topupPoisha,
                'print_poisha' => $printPoisha,
                'total_poisha' => $totalPoisha,
            ],
            'total_reading_minutes' => $totalReadingMinutes,
            'top_books' => $topBooks,
        ];
    }
}
