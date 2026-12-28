<?php

namespace App\Filament\Widgets;

use App\Models\SupportTicket;
use App\Support\BnNumeral;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SupportTicketStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->can('viewAny', SupportTicket::class) ?? false;
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $counts = SupportTicket::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            Stat::make(__('support.tickets.kpi_open'), BnNumeral::convert((int) ($counts['open'] ?? 0)))
                ->color('warning'),
            Stat::make(__('support.tickets.kpi_in_progress'), BnNumeral::convert((int) ($counts['in_progress'] ?? 0) + (int) ($counts['replied'] ?? 0)))
                ->color('primary'),
            Stat::make(__('support.tickets.kpi_escalated'), BnNumeral::convert((int) ($counts['escalated'] ?? 0)))
                ->color('danger'),
            Stat::make(__('support.tickets.kpi_resolved'), BnNumeral::convert((int) ($counts['resolved'] ?? 0)))
                ->color('success'),
        ];
    }
}
