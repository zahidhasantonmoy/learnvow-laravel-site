<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Services\AdminAnalyticsService;
use App\Support\BnNumeral;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SuperAdminAnalyticsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    public function getHeading(): ?string
    {
        return __('admin.analytics.heading');
    }

    public function getDescription(): ?string
    {
        return __('admin.analytics.description');
    }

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

        $totalUsers = BnNumeral::convert(number_format($metrics['total_users']));
        $activeUsers = BnNumeral::convert(number_format($metrics['active_users']));
        $activePremium = BnNumeral::convert(number_format($metrics['active_premium_count']));
        $totalRev = BnNumeral::formatMoney((int) $rev['total_poisha']);
        $readingMinutes = BnNumeral::convert(number_format($metrics['total_reading_minutes']));

        return [
            Stat::make(__('admin.analytics.total_users'), $totalUsers)
                ->description(__('admin.analytics.active_accounts', ['count' => $activeUsers]))
                ->color('primary'),
            Stat::make(__('admin.analytics.active_premium'), $activePremium)
                ->description(__('admin.analytics.premium_desc'))
                ->color('info'),
            Stat::make(__('admin.analytics.total_revenue'), $totalRev)
                ->description(__('admin.analytics.channel_breakdown', [
                    'books' => BnNumeral::formatPrice((int) ($rev['book_sales_poisha'] ?? 0)),
                    'sub' => BnNumeral::formatPrice((int) ($rev['subscription_poisha'] ?? 0)),
                    'print' => BnNumeral::formatPrice((int) (($rev['print_poisha'] ?? 0) + ($rev['print_pdf_poisha'] ?? 0))),
                    'topup' => BnNumeral::formatPrice((int) ($rev['topup_poisha'] ?? 0)),
                ]))
                ->color('success'),
            Stat::make(
                __('admin.analytics.reading_minutes'),
                __('admin.analytics.reading_minutes_unit', ['count' => $readingMinutes])
            )
                ->description(__('admin.analytics.reading_minutes_desc'))
                ->color('primary'),
            Stat::make(__('admin.analytics.top_book'), $topBook?->title ?? __('admin.analytics.no_published_books'))
                ->description($topBook !== null
                    ? __('admin.analytics.reads_count', ['count' => BnNumeral::convert(number_format((int) $topBook->reads_count))]).' · '.($topBook->author?->pen_name ?? '')
                    : '—')
                ->color('info'),
        ];
    }
}
