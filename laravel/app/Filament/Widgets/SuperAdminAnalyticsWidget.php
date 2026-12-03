<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Services\AdminAnalyticsService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SuperAdminAnalyticsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected ?string $heading = 'Platform Executive Analytics';

    protected ?string $description = 'Super Admin overview: users, active Premium subscribers, channel revenue, reading minutes, and top catalog performance.';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin() && ! $user->isBlocked();
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $metrics = app(AdminAnalyticsService::class)->summary();
        $rev = $metrics['revenue_by_channel'];
        $topBook = $metrics['top_books']->first();

        return [
            Stat::make('Total Users', number_format($metrics['total_users']))
                ->description(number_format($metrics['active_users']).' active accounts')
                ->color('primary'),
            Stat::make('Active LearnVow Premium', number_format($metrics['active_premium_count']))
                ->description('Trial + active + grace subscribers')
                ->color('success'),
            Stat::make('Total Paid Revenue', '৳'.number_format($rev['total_poisha'] / 100, 2))
                ->description(sprintf(
                    'Books ৳%s · Sub ৳%s · Top-ups ৳%s',
                    number_format($rev['book_sales_poisha'] / 100, 0),
                    number_format($rev['subscription_poisha'] / 100, 0),
                    number_format($rev['topup_poisha'] / 100, 0),
                ))
                ->color('warning'),
            Stat::make('Total Reading Minutes', number_format($metrics['total_reading_minutes']).' min')
                ->description('Tracked across all reading progress records')
                ->color('info'),
            Stat::make('Top Book', $topBook?->title ?? 'No published books')
                ->description($topBook !== null ? number_format((int) $topBook->reads_count).' reads · '.($topBook->author?->pen_name ?? '') : '—')
                ->color('primary'),
        ];
    }
}
