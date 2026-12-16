<?php

namespace App\Filament\PrintPartner\Widgets;

use App\Models\PrintOrder;
use App\Support\BnNumeral;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CompletedPrintStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $partnerId = auth()->id() ?? 0;

        $base = PrintOrder::query()
            ->where('type', 'bd_pod')
            ->where('assigned_partner_id', $partnerId)
            ->where('status', 'delivered');

        $deliveredCount = (clone $base)->count();
        $totalCopies = (int) (clone $base)->sum('quantity');
        $totalSettlement = (int) (clone $base)->sum('partner_cost_poisha');

        return [
            Stat::make(__('print_partner.kpi.delivered_orders'), BnNumeral::convert(number_format($deliveredCount)))
                ->color('success'),
            Stat::make(__('print_partner.kpi.total_copies'), BnNumeral::convert(number_format($totalCopies)))
                ->color('primary'),
            Stat::make(__('print_partner.kpi.total_settlement'), BnNumeral::formatMoney($totalSettlement))
                ->color('info'),
        ];
    }
}
