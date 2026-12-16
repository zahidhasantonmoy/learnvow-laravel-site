<?php

namespace App\Filament\PrintPartner\Widgets;

use App\Models\PrintOrder;
use App\Support\BnNumeral;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AssignedPrintQueueStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $partnerId = auth()->id() ?? 0;

        $counts = PrintOrder::query()
            ->where('type', 'bd_pod')
            ->where('assigned_partner_id', $partnerId)
            ->whereIn('status', ['received', 'printing', 'ready', 'shipped'])
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            Stat::make(__('print_partner.kpi.received'), BnNumeral::convert((int) ($counts['received'] ?? 0)))
                ->color('gray'),
            Stat::make(__('print_partner.kpi.printing'), BnNumeral::convert((int) ($counts['printing'] ?? 0)))
                ->color('warning'),
            Stat::make(__('print_partner.kpi.ready'), BnNumeral::convert((int) ($counts['ready'] ?? 0)))
                ->color('primary'),
            Stat::make(__('print_partner.kpi.shipped'), BnNumeral::convert((int) ($counts['shipped'] ?? 0)))
                ->color('info'),
        ];
    }
}
