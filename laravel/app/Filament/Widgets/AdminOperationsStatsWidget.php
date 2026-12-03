<?php

namespace App\Filament\Widgets;

use App\Models\Author;
use App\Models\Book;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Report;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminOperationsStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected ?string $heading = 'Operations Overview';

    protected ?string $description = 'Live counts for catalogue books, users, orders, manual payments, and pending review queues.';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && ! $user->isBlocked()
            && $user->hasAnyRole(['admin', 'super-admin']);
    }

    /**
     * @return array<Stat>
     */
    protected function getStats(): array
    {
        $publishedBooks = Book::query()->where('status', 'published')->count();
        $inReviewBooks = Book::query()->where('status', 'in_review')->count();
        $draftBooks = Book::query()->where('status', 'draft')->count();
        $totalBooks = Book::query()->count();

        $totalUsers = User::query()->count();
        $activeUsers = User::query()->where('status', 'active')->count();
        $pendingAuthors = Author::query()->where('status', 'pending')->count();

        $paidOrders = Order::query()->where('status', 'paid')->count();
        $pendingOrders = Order::query()->whereIn('status', ['pending', 'payment_submitted'])->count();
        $refundedOrders = Order::query()->where('status', 'refunded')->count();

        $submittedPayments = Payment::query()
            ->where('method', 'manual')
            ->where('status', 'submitted')
            ->count();
        $verifiedPayments = Payment::query()
            ->where('method', 'manual')
            ->where('status', 'verified')
            ->count();

        $openReports = Report::query()->whereIn('status', ['open', 'in_review'])->count();
        $totalPendingQueue = $inReviewBooks + $pendingAuthors + $submittedPayments + $openReports;

        return [
            Stat::make('Books', number_format($totalBooks))
                ->description(sprintf(
                    '%s published · %s in review · %s draft',
                    number_format($publishedBooks),
                    number_format($inReviewBooks),
                    number_format($draftBooks),
                ))
                ->color($inReviewBooks > 0 ? 'warning' : 'success'),
            Stat::make('Users', number_format($totalUsers))
                ->description(sprintf(
                    '%s active · %s pending authors',
                    number_format($activeUsers),
                    number_format($pendingAuthors),
                ))
                ->color('primary'),
            Stat::make('Orders', number_format($paidOrders).' paid')
                ->description(sprintf(
                    '%s pending · %s refunded',
                    number_format($pendingOrders),
                    number_format($refundedOrders),
                ))
                ->color('info'),
            Stat::make('Manual Payments Queue', number_format($submittedPayments))
                ->description(sprintf('%s verified manual payments', number_format($verifiedPayments)))
                ->color($submittedPayments > 0 ? 'warning' : 'success'),
            Stat::make('Pending Review Queue', number_format($totalPendingQueue))
                ->description(sprintf(
                    '%s books · %s authors · %s reports',
                    number_format($inReviewBooks),
                    number_format($pendingAuthors),
                    number_format($openReports),
                ))
                ->color($totalPendingQueue > 0 ? 'warning' : 'success'),
        ];
    }
}
