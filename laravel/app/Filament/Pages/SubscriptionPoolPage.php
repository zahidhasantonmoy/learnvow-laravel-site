<?php

namespace App\Filament\Pages;

use App\Models\AuthorEarning;
use App\Models\Order;
use App\Models\ReadingProgress;
use App\Models\Subscription;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

class SubscriptionPoolPage extends Page
{
    protected static ?string $slug = 'pool';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-chart-pie';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.subscription-pool';

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.governance');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.nav.subscription_pool');
    }

    public function getTitle(): string
    {
        return __('admin.pool.title');
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && Gate::forUser($user)->allows('settings.manage');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $monthStart = now()->startOfMonth();

        $activeSubscribers = Subscription::query()
            ->whereIn('status', ['active', 'trial', 'grace'])
            ->count();

        $monthlyGrossPoisha = (int) Order::query()
            ->where('type', 'subscription')
            ->where('status', 'paid')
            ->where('paid_at', '>=', $monthStart)
            ->sum('total_poisha');

        $authorPoolPoisha = (int) floor($monthlyGrossPoisha * 0.80);

        $qualifiedReads = ReadingProgress::query()
            ->where('last_read_at', '>=', $monthStart)
            ->where(function ($q): void {
                $q->where('reading_seconds', '>=', 600)
                    ->orWhere('percent', '>=', 10);
            })
            ->count();

        $recentDistributions = AuthorEarning::query()
            ->where('source', 'subscription_pool')
            ->with(['author:id,pen_name', 'book:id,title'])
            ->latest('id')
            ->limit(20)
            ->get();

        return [
            'activeSubscribers' => $activeSubscribers,
            'monthlyGrossPoisha' => $monthlyGrossPoisha,
            'authorPoolPoisha' => $authorPoolPoisha,
            'qualifiedReads' => $qualifiedReads,
            'recentDistributions' => $recentDistributions,
            'periodLabel' => now()->format('F Y'),
        ];
    }
}
