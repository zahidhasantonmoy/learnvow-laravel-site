<?php

namespace App\Filament\Pages;

use App\Models\AuthorEarning;
use App\Models\Book;
use App\Models\Order;
use App\Models\ReadingProgress;
use App\Models\Subscription;
use App\Services\AdminOperationsService;
use App\Support\BnNumeral;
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
        $monthEnd = now()->endOfMonth();

        $settings = app(AdminOperationsService::class)->currentSettings();
        $sharePct = max(0, min(100, (int) ($settings['default_author_share_pct'] ?? 80)));

        $activeSubscriberIds = Subscription::query()
            ->whereIn('status', ['active', 'grace'])
            ->where(function ($q) use ($monthStart): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $monthStart);
            })
            ->pluck('user_id')
            ->unique()
            ->all();

        $activeSubscribers = Subscription::query()
            ->whereIn('status', ['active', 'trial', 'grace'])
            ->count();

        $subOrders = Order::query()
            ->where('type', 'subscription')
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$monthStart, $monthEnd])
            ->get(['total_poisha', 'fee_poisha']);

        $monthlyGrossPoisha = 0;
        $monthlyNetPoisha = 0;
        foreach ($subOrders as $order) {
            $gross = (int) $order->total_poisha;
            $fee = (int) $order->fee_poisha;
            $monthlyGrossPoisha += $gross;
            $monthlyNetPoisha += max(0, $gross - $fee);
        }

        $authorPoolPoisha = intdiv($monthlyNetPoisha * $sharePct, 100);

        $eligibleBookIds = Book::query()
            ->published()
            ->where('is_subscription_included', true)
            ->pluck('id');

        $qualifiedReads = ReadingProgress::query()
            ->whereIn('book_id', $eligibleBookIds->isNotEmpty() ? $eligibleBookIds : [0])
            ->whereIn('user_id', $activeSubscriberIds !== [] ? $activeSubscriberIds : [0])
            ->whereBetween('last_read_at', [$monthStart, $monthEnd])
            ->where(function ($q): void {
                $q->where('reading_seconds', '>=', 600)
                    ->orWhere('percent', '>=', 10);
            })
            ->count();

        $recentDistributions = AuthorEarning::query()
            ->where('source', 'subscription_read')
            ->with(['author:id,pen_name', 'book:id,title'])
            ->latest('id')
            ->limit(20)
            ->get();

        $monthNamesBn = [
            1 => 'জানুয়ারি',
            2 => 'ফেব্রুয়ারি',
            3 => 'মার্চ',
            4 => 'এপ্রিল',
            5 => 'মে',
            6 => 'জুন',
            7 => 'জুলাই',
            8 => 'আগস্ট',
            9 => 'সেপ্টেম্বর',
            10 => 'অক্টোবর',
            11 => 'নভেম্বর',
            12 => 'ডিসেম্বর',
        ];
        $now = now();
        $periodLabel = app()->getLocale() === 'bn'
            ? ($monthNamesBn[(int) $now->format('n')].' '.BnNumeral::convert($now->format('Y')))
            : $now->format('F Y');

        return [
            'activeSubscribers' => $activeSubscribers,
            'monthlyGrossPoisha' => $monthlyGrossPoisha,
            'monthlyNetPoisha' => $monthlyNetPoisha,
            'sharePct' => $sharePct,
            'authorPoolPoisha' => $authorPoolPoisha,
            'qualifiedReads' => $qualifiedReads,
            'recentDistributions' => $recentDistributions,
            'periodLabel' => $periodLabel,
        ];
    }
}
