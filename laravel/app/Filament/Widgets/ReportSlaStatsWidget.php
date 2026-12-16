<?php

namespace App\Filament\Widgets;

use App\Models\Report;
use App\Support\BnNumeral;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ReportSlaStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->can('viewAny', Report::class) ?? false;
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $openCount = Report::query()->whereIn('status', ['open', 'in_review'])->count();
        $urgentCount = Report::query()
            ->whereIn('status', ['open', 'in_review'])
            ->where('sla_due_at', '<=', now()->addHours(12))
            ->count();
        $resolvedCount = Report::query()->whereIn('status', ['resolved', 'action_taken', 'dismissed'])->count();

        return [
            Stat::make(__('support.reports.kpi_open'), BnNumeral::convert($openCount))
                ->color('warning'),
            Stat::make(__('support.reports.kpi_urgent'), BnNumeral::convert($urgentCount))
                ->color($urgentCount > 0 ? 'danger' : 'success'),
            Stat::make(__('support.reports.kpi_resolved'), BnNumeral::convert($resolvedCount))
                ->color('success'),
        ];
    }
}
