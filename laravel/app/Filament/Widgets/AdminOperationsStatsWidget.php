<?php

namespace App\Filament\Widgets;

use App\Models\Author;
use App\Models\Book;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Report;
use App\Models\User;
use App\Support\BnNumeral;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AdminOperationsStatsWidget extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    public function getHeading(): ?string
    {
        return __('admin.ops.heading');
    }

    public function getDescription(): ?string
    {
        return __('admin.ops.description');
    }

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
        $pendingOrders = Order::query()->whereIn('status', ['pending', 'payment_submitted', 'cod_confirmed'])->count();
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
            Stat::make(__('admin.ops.books'), BnNumeral::convert(number_format($totalBooks)))
                ->description(__('admin.ops.books_desc', [
                    'published' => BnNumeral::convert(number_format($publishedBooks)),
                    'in_review' => BnNumeral::convert(number_format($inReviewBooks)),
                    'draft' => BnNumeral::convert(number_format($draftBooks)),
                ]))
                ->color($inReviewBooks > 0 ? 'warning' : 'success'),
            Stat::make(__('admin.ops.users'), BnNumeral::convert(number_format($totalUsers)))
                ->description(__('admin.ops.users_desc', [
                    'active' => BnNumeral::convert(number_format($activeUsers)),
                    'pending_authors' => BnNumeral::convert(number_format($pendingAuthors)),
                ]))
                ->color('primary'),
            Stat::make(__('admin.ops.orders'), __('admin.ops.orders_paid', ['count' => BnNumeral::convert(number_format($paidOrders))]))
                ->description(__('admin.ops.orders_desc', [
                    'pending' => BnNumeral::convert(number_format($pendingOrders)),
                    'refunded' => BnNumeral::convert(number_format($refundedOrders)),
                ]))
                ->color('info'),
            Stat::make(__('admin.ops.manual_payments'), BnNumeral::convert(number_format($submittedPayments)))
                ->description(__('admin.ops.manual_payments_desc', [
                    'verified' => BnNumeral::convert(number_format($verifiedPayments)),
                ]))
                ->color($submittedPayments > 0 ? 'warning' : 'success'),
            Stat::make(__('admin.ops.pending_queue'), BnNumeral::convert(number_format($totalPendingQueue)))
                ->description(__('admin.ops.pending_queue_desc', [
                    'books' => BnNumeral::convert(number_format($inReviewBooks)),
                    'authors' => BnNumeral::convert(number_format($pendingAuthors)),
                    'payments' => BnNumeral::convert(number_format($submittedPayments)),
                    'reports' => BnNumeral::convert(number_format($openReports)),
                ]))
                ->color($totalPendingQueue > 0 ? 'warning' : 'success'),
        ];
    }
}
