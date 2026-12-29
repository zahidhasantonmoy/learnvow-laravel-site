<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Author;
use App\Models\AuthorEarning;
use App\Models\AuthorPayout;
use App\Models\Book;
use App\Models\Order;
use App\Models\ReadingProgress;
use App\Models\User;
use App\Notifications\LearnVowNotification;
use App\Support\FeatureFlag;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Author royalty & payout service — pure integer poisha math.
 *
 * - Per-book sale: 80% of net (price minus payment fee) matching order_items.
 * - Subscription author pool (APPROVED 2026-11-17): 80% of net monthly subscription
 *   revenue divided by qualifying reading time (>= 10 min OR >= 10% of the book).
 * - Monthly bKash payouts: minimum ৳500 (50000 poisha); Admin sees requests;
 *   ONLY Super Admin approves and marks paid with transaction reference.
 */
class AuthorEarningService
{
    /**
     * Per-book sale earnings ledger strictly scoped to this author (zero reader PII).
     *
     * @return Collection<int, AuthorEarning>
     */
    public function getSaleLedger(Author $author): Collection
    {
        return AuthorEarning::query()
            ->where('author_id', $author->id)
            ->where('source', 'sale')
            ->with(['book:id,title,title_en,slug'])
            ->latest('id')
            ->get();
    }

    /**
     * Subscription-read earnings ledger strictly scoped to this author.
     *
     * @return Collection<int, AuthorEarning>
     */
    public function getSubscriptionReadLedger(Author $author): Collection
    {
        return AuthorEarning::query()
            ->where('author_id', $author->id)
            ->where('source', 'subscription_read')
            ->with(['book:id,title,title_en,slug'])
            ->latest('id')
            ->get();
    }

    /**
     * Compute Subscription Author Pool (APPROVED 2026-11-17) metrics for a month in integer poisha.
     *
     * @return array{
     *     period_month: string,
     *     pool_rule_approved_date: string,
     *     subscription_net_revenue_poisha: int,
     *     author_pool_poisha: int,
     *     platform_qualifying_seconds: int,
     *     author_qualifying_seconds: int,
     *     author_qualifying_minutes: int,
     *     share_bps: int,
     *     share_percent_display: string,
     *     estimated_poisha: int
     * }
     */
    public function calculateSubscriptionPoolForAuthor(Author $author, ?string $periodMonth = null): array
    {
        $periodMonth ??= now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m', $periodMonth)->startOfMonth();
        $end = $start->copy()->endOfMonth();

        // 1. Net subscription revenue for the month (paid subscription orders minus payment fee)
        $subOrders = Order::query()
            ->where('type', 'subscription')
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$start, $end])
            ->get(['total_poisha', 'fee_poisha']);

        $netSubRevenuePoisha = 0;
        foreach ($subOrders as $order) {
            $netSubRevenuePoisha += max(0, (int) $order->total_poisha - (int) $order->fee_poisha);
        }

        $poolSharePct = max(0, min(100, (int) (app(AdminOperationsService::class)->currentSettings()['default_author_share_pct'] ?? config('learnvow.money.author_share_pct', 80))));
        $authorPoolPoisha = intdiv($netSubRevenuePoisha * $poolSharePct, 100);

        // 2. Qualifying reads: >= 10 minutes (600s) OR >= 10% of the book on published subscription-included books
        $eligibleBookIds = Book::query()
            ->published()
            ->where('is_subscription_included', true)
            ->pluck('id');

        $authorBookIds = Book::query()
            ->where('author_id', $author->id)
            ->published()
            ->where('is_subscription_included', true)
            ->pluck('id');

        $activeSubscriberIds = \App\Models\Subscription::query()
            ->whereIn('status', ['active', 'grace'])
            ->where(function ($q) use ($start): void {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', $start);
            })
            ->pluck('user_id')
            ->unique()
            ->all();

        $qualifyingBase = ReadingProgress::query()
            ->whereIn('book_id', $eligibleBookIds)
            ->whereIn('user_id', $activeSubscriberIds !== [] ? $activeSubscriberIds : [0])
            ->whereBetween('last_read_at', [$start, $end])
            ->where(function ($q): void {
                $q->where('reading_seconds', '>=', 600)
                    ->orWhere('percent', '>=', 10.0);
            });

        $platformSeconds = (int) (clone $qualifyingBase)->sum('reading_seconds');
        $authorSeconds = $authorBookIds->isEmpty()
            ? 0
            : (int) (clone $qualifyingBase)
                ->whereIn('book_id', $authorBookIds)
                ->where('user_id', '!=', (int) $author->user_id)
                ->sum('reading_seconds');

        $shareBps = $platformSeconds > 0
            ? intdiv($authorSeconds * 10000, $platformSeconds)
            : 0;

        $estimatedPoisha = $platformSeconds > 0
            ? intdiv($authorPoolPoisha * $authorSeconds, $platformSeconds)
            : 0;

        $sharePctWhole = intdiv($shareBps, 100);
        $sharePctFrac = str_pad((string) ($shareBps % 100), 2, '0', STR_PAD_LEFT);

        return [
            'period_month' => $periodMonth,
            'pool_rule_approved_date' => '2026-11-17',
            'subscription_net_revenue_poisha' => $netSubRevenuePoisha,
            'author_pool_poisha' => $authorPoolPoisha,
            'platform_qualifying_seconds' => $platformSeconds,
            'author_qualifying_seconds' => $authorSeconds,
            'author_qualifying_minutes' => intdiv($authorSeconds, 60),
            'share_bps' => $shareBps,
            'share_percent_display' => "{$sharePctWhole}.{$sharePctFrac}%",
            'estimated_poisha' => $estimatedPoisha,
        ];
    }

    /**
     * Exact available balance for payout in integer poisha.
     * Uses total non-reversed earnings minus all committed (requested/approved/paid) payouts
     * so partial payouts can NEVER double-dip even when an earning row exceeds a single payout.
     */
    public function availableBalancePoisha(Author $author, bool $lockForUpdate = false): int
    {
        $earningsQuery = AuthorEarning::query()
            ->where('author_id', $author->id)
            ->whereIn('status', ['available', 'paid']);

        $payoutsQuery = AuthorPayout::query()
            ->where('author_id', $author->id)
            ->whereIn('status', ['requested', 'approved', 'paid']);

        if ($lockForUpdate) {
            $earningsQuery->lockForUpdate();
            $payoutsQuery->lockForUpdate();
        }

        $totalEarned = (int) $earningsQuery->sum('net_poisha');
        $totalCommitted = (int) $payoutsQuery->sum('amount_poisha');

        return max(0, $totalEarned - $totalCommitted);
    }

    /**
     * Author requests a monthly payout to their account's bKash number (minimum ৳500 = 50000 poisha).
     */
    public function requestPayout(
        Author $author,
        User $actor,
        ?int $amountPoisha = null,
        ?string $notes = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): AuthorPayout {
        if (Gate::forUser($actor)->denies('request', [AuthorPayout::class, $author])) {
            throw new AuthorizationException(__('author.errors.unauthorized_payout_request'));
        }

        if (empty($author->bkash_number)) {
            throw ValidationException::withMessages([
                'bkash_number' => __('author.errors.bkash_required_for_payout'),
            ]);
        }

        return DB::transaction(function () use ($author, $actor, $amountPoisha, $notes, $ip, $userAgent): AuthorPayout {
            $lockedAuthor = Author::query()->whereKey($author->id)->lockForUpdate()->firstOrFail();
            $available = $this->availableBalancePoisha($lockedAuthor, lockForUpdate: true);
            $requested = $amountPoisha ?? $available;
            $minPayoutPoisha = (int) (app(AdminOperationsService::class)->currentSettings()['min_payout_poisha'] ?? AuthorPayout::MIN_PAYOUT_POISHA);

            if ($requested < $minPayoutPoisha) {
                throw ValidationException::withMessages([
                    'amount_poisha' => __('author.errors.payout_below_minimum'),
                ]);
            }

            if ($requested > $available) {
                throw ValidationException::withMessages([
                    'amount_poisha' => __('author.errors.payout_exceeds_balance'),
                ]);
            }

            $payout = AuthorPayout::query()->create([
                'author_id' => $author->id,
                'amount_poisha' => $requested,
                'method' => 'bkash',
                'destination_snapshot' => $author->bkash_number,
                'status' => 'requested',
                'period_month' => now()->format('Y-m'),
                'notes' => $notes !== null ? trim($notes) : null,
            ]);

            AuditLog::query()->create([
                'actor_id' => $actor->id,
                'action' => 'payout.requested',
                'subject_type' => AuthorPayout::class,
                'subject_id' => $payout->id,
                'before' => null,
                'after' => [
                    'author_id' => $author->id,
                    'amount_poisha' => $requested,
                    'method' => 'bkash',
                    'status' => 'requested',
                ],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
            ]);

            return $payout->fresh('author');
        });
    }

    /**
     * Approve a payout request — STRICTLY Super Admin ONLY (Admin cannot approve payouts).
     */
    public function approvePayout(
        AuthorPayout $payout,
        User $superAdmin,
        ?string $note = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): AuthorPayout {
        if (Gate::forUser($superAdmin)->denies('approve', $payout)) {
            throw new AuthorizationException(__('author.errors.only_super_admin_approves_payout'));
        }

        if ($payout->status !== 'requested') {
            throw ValidationException::withMessages([
                'payout' => __('author.errors.payout_not_requested'),
            ]);
        }

        $before = ['status' => $payout->status];
        $payout->forceFill([
            'status' => 'approved',
            'approved_by' => $superAdmin->id,
            'approved_at' => now(),
            'notes' => $note ? trim(($payout->notes ? $payout->notes."\n" : '').$note) : $payout->notes,
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $superAdmin->id,
            'action' => 'payout.approved',
            'subject_type' => AuthorPayout::class,
            'subject_id' => $payout->id,
            'before' => $before,
            'after' => [
                'status' => 'approved',
                'amount_poisha' => $payout->amount_poisha,
                'approved_by' => $superAdmin->id,
            ],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        if (FeatureFlag::enabled('notifications')) {
            $payout->loadMissing('author.user');
            $payout->author?->user?->notify(new LearnVowNotification(
                event: 'payout_status',
                title: 'Payout Approved — ৳'.number_format(((int) $payout->amount_poisha) / 100, 2),
                body: 'Your monthly payout request has been approved by Super Admin and is queued for transfer.',
                actionUrl: route('author.payouts'),
                actionLabel: 'View Payouts',
                data: ['payout_id' => $payout->id, 'status' => 'approved'],
            ));
        }

        return $payout->fresh(['author', 'approver']);
    }

    /**
     * Mark an approved payout as PAID with mandatory bKash transaction reference — STRICTLY Super Admin ONLY.
     * Updates author_earnings rows to `paid` and binds them to this payout statement.
     */
    public function markPayoutPaid(
        AuthorPayout $payout,
        User $superAdmin,
        string $trxReference,
        ?string $note = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): AuthorPayout {
        if (Gate::forUser($superAdmin)->denies('markPaid', $payout)) {
            throw new AuthorizationException(__('author.errors.only_super_admin_approves_payout'));
        }

        if (! in_array($payout->status, ['approved', 'requested'], true)) {
            throw ValidationException::withMessages([
                'payout' => __('author.errors.payout_cannot_mark_paid'),
            ]);
        }

        $cleanRef = strtoupper(trim($trxReference));
        if ($cleanRef === '') {
            throw ValidationException::withMessages([
                'trx_reference' => __('author.errors.trx_reference_required'),
            ]);
        }

        return DB::transaction(function () use ($payout, $superAdmin, $cleanRef, $note, $ip, $userAgent): AuthorPayout {
            $locked = AuthorPayout::query()->whereKey($payout->id)->lockForUpdate()->firstOrFail();
            Author::query()->whereKey($locked->author_id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['approved', 'requested'], true)) {
                throw ValidationException::withMessages([
                    'payout' => __('author.errors.payout_cannot_mark_paid'),
                ]);
            }

            $before = ['status' => $locked->status];

            $locked->forceFill([
                'status' => 'paid',
                'approved_by' => $locked->approved_by ?? $superAdmin->id,
                'approved_at' => $locked->approved_at ?? now(),
                'paid_at' => now(),
                'trx_reference' => $cleanRef,
                'notes' => $note ? trim(($locked->notes ? $locked->notes."\n" : '').$note) : $locked->notes,
            ])->save();

            // Settle available author_earnings rows chronologically up to paid amount
            $remaining = (int) $locked->amount_poisha;
            $earnings = AuthorEarning::query()
                ->where('author_id', $locked->author_id)
                ->where('status', 'available')
                ->whereNull('author_payout_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($earnings as $earning) {
                if ($remaining <= 0) {
                    break;
                }
                if ((int) $earning->net_poisha <= $remaining) {
                    $earning->update([
                        'status' => 'paid',
                        'author_payout_id' => $locked->id,
                    ]);
                    $remaining -= (int) $earning->net_poisha;
                }
            }

            AuditLog::query()->create([
                'actor_id' => $superAdmin->id,
                'action' => 'payout.paid',
                'subject_type' => AuthorPayout::class,
                'subject_id' => $locked->id,
                'before' => $before,
                'after' => [
                    'status' => 'paid',
                    'amount_poisha' => $locked->amount_poisha,
                    'trx_reference' => $cleanRef,
                ],
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
            ]);

            if (FeatureFlag::enabled('notifications')) {
                $locked->loadMissing('author.user');
                $locked->author?->user?->notify(new LearnVowNotification(
                    event: 'payout_status',
                    title: 'Payout Paid — ৳'.number_format(((int) $locked->amount_poisha) / 100, 2),
                    body: "Your author payout was sent (Ref: {$cleanRef}). Download your statement in Author Studio.",
                    actionUrl: route('author.payouts'),
                    actionLabel: 'Download Statement',
                    data: ['payout_id' => $locked->id, 'status' => 'paid', 'trx_reference' => $cleanRef],
                ));
            }

            return $locked->fresh(['author', 'approver', 'earnings']);
        });
    }

    public function rejectPayout(
        AuthorPayout $payout,
        User $superAdmin,
        string $reason,
        ?string $ip = null,
        ?string $userAgent = null,
    ): AuthorPayout {
        if (Gate::forUser($superAdmin)->denies('approve', $payout)) {
            throw new AuthorizationException(__('author.errors.only_super_admin_approves_payout'));
        }

        if (! in_array($payout->status, ['requested', 'approved'], true)) {
            throw ValidationException::withMessages([
                'payout' => __('author.errors.payout_not_requested'),
            ]);
        }

        $before = ['status' => $payout->status];
        $payout->forceFill([
            'status' => 'rejected',
            'notes' => trim($reason),
        ])->save();

        AuditLog::query()->create([
            'actor_id' => $superAdmin->id,
            'action' => 'payout.rejected',
            'subject_type' => AuthorPayout::class,
            'subject_id' => $payout->id,
            'before' => $before,
            'after' => ['status' => 'rejected', 'reason' => trim($reason)],
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);

        return $payout->fresh();
    }

    public function downloadStatementPdf(AuthorPayout $payout): Response
    {
        $payout->loadMissing(['author.user', 'approver', 'earnings.book']);

        $rawDest = (string) ($payout->destination_snapshot ?? '');
        $maskedDest = strlen($rawDest) >= 4
            ? str_repeat('*', max(4, strlen($rawDest) - 4)).substr($rawDest, -4)
            : '****';

        $pdf = app(PdfGeneratorService::class)->renderView('author.payout-statement-pdf', [
            'payout' => $payout,
            'maskedDestination' => $maskedDest,
        ], [
            'margin_top' => 14,
            'margin_bottom' => 14,
            'margin_left' => 14,
            'margin_right' => 14,
        ]);

        $filename = sprintf('LearnVow-Payout-Statement-%d-%s.pdf', $payout->id, $payout->period_month ?: now()->format('Y-m'));

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }
}
