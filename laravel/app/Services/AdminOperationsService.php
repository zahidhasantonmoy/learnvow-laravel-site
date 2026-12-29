<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Book;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\PrintOrder;
use App\Models\Report;
use App\Models\Review;
use App\Models\SubscriptionPlan;
use App\Models\SupportMessage;
use App\Models\SupportTicket;
use App\Models\User;
use App\Notifications\LearnVowNotification;
use App\Support\FeatureFlag;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/**
 * Authoritative service for Admin, Super Admin, Support, and Print Partner operational actions.
 * Every state-changing action enforces Laravel Policies/Gates server-side and writes to audit_logs.
 */
class AdminOperationsService
{
    public const SETTING_GROUPS = [
        'premium_monthly_poisha' => 'pricing',
        'default_author_share_pct' => 'pricing',
        'manual_fee_bps' => 'payments',
        'trial_days' => 'pricing',
        'grace_days' => 'pricing',
        'refund_window_days' => 'payments',
        'min_payout_poisha' => 'payouts',
        'bkash_number' => 'payments',
        'nagad_number' => 'payments',
        'default_currency' => 'international',
        'supported_countries' => 'international',
        'international_payments_enabled' => 'international',
        'max_sample_percent' => 'catalog',
    ];

    /**
     * Effective platform settings combining DB overrides with LearnVow config & SubscriptionPlan defaults.
     *
     * @return array<string, int|string>
     */
    public function currentSettings(): array
    {
        $stored = PlatformSetting::query()->pluck('value', 'key')->all();
        $premiumPlan = (! isset($stored['premium_monthly_poisha']) || ! isset($stored['trial_days']))
            ? SubscriptionPlan::query()
                ->whereIn('slug', ['learnvow-premium', 'learnvow-premium-monthly'])
                ->orderByRaw("CASE WHEN slug = 'learnvow-premium' THEN 0 ELSE 1 END")
                ->first()
            : null;

        return [
            'premium_monthly_poisha' => (int) ($stored['premium_monthly_poisha']
                ?? $premiumPlan?->price_poisha
                ?? config('learnvow.money.premium_monthly_poisha', 9900)),
            'default_author_share_pct' => (int) ($stored['default_author_share_pct']
                ?? config('learnvow.money.author_share_pct', 80)),
            'manual_fee_bps' => (int) ($stored['manual_fee_bps']
                ?? config('learnvow.payments.fee_bps.manual', 0)),
            'trial_days' => (int) ($stored['trial_days']
                ?? $premiumPlan?->trial_days
                ?? config('learnvow.money.trial_days', 7)),
            'grace_days' => (int) ($stored['grace_days']
                ?? config('learnvow.money.grace_days', 3)),
            'refund_window_days' => (int) ($stored['refund_window_days']
                ?? config('learnvow.payments.refund_window_days', 7)),
            'min_payout_poisha' => (int) ($stored['min_payout_poisha']
                ?? config('learnvow.money.min_payout_poisha', 50000)),
            'bkash_number' => (string) ($stored['bkash_number']
                ?? config('learnvow.payments.manual_accounts.bkash.number', '01700-000000')),
            'nagad_number' => (string) ($stored['nagad_number']
                ?? config('learnvow.payments.manual_accounts.nagad.number', '01700-000000')),
            'default_currency' => (string) ($stored['default_currency']
                ?? config('learnvow.money.currency', 'BDT')),
            'supported_countries' => (string) ($stored['supported_countries'] ?? 'BD'),
            'international_payments_enabled' => (int) ($stored['international_payments_enabled'] ?? 0),
            'max_sample_percent' => max(5, min(100, (int) ($stored['max_sample_percent'] ?? 50))),
            'drm_max_active_devices' => max(1, min(20, (int) ($stored['drm_max_active_devices'] ?? \App\Models\Device::MAX_ACTIVE_DEVICES))),
            'drm_signed_url_ttl_minutes' => max(1, min(120, (int) ($stored['drm_signed_url_ttl_minutes'] ?? ReaderService::SIGNED_URL_TTL_MINUTES))),
            'drm_social_watermark_enabled' => (int) ($stored['drm_social_watermark_enabled'] ?? 1),
            'ai_author_optout_enabled' => (int) ($stored['ai_author_optout_enabled'] ?? 0),
            'ai_llms_txt_enabled' => (int) ($stored['ai_llms_txt_enabled'] ?? 1),
        ];
    }

    /**
     * Effective manual MFS accounts with Super Admin DB overrides applied over config defaults.
     *
     * @return array<string, array<string, mixed>>
     */
    public function manualAccounts(): array
    {
        $accounts = (array) config('learnvow.payments.manual_accounts', []);
        $settings = $this->currentSettings();

        if (isset($accounts['bkash']) && is_array($accounts['bkash'])) {
            $accounts['bkash']['number'] = (string) $settings['bkash_number'];
        }
        if (isset($accounts['nagad']) && is_array($accounts['nagad'])) {
            $accounts['nagad']['number'] = (string) $settings['nagad_number'];
        }

        return $accounts;
    }

    /**
     * Super Admin ONLY: update platform settings, pricing, and default revenue share.
     * Syncs subscription_plans and writes a full before/after audit log entry.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, int|string>
     */
    public function updateSettings(
        User $actor,
        array $input,
        ?string $ip = null,
        ?string $userAgent = null,
    ): array {
        if (Gate::forUser($actor)->denies('settings.manage') || Gate::forUser($actor)->denies('pricing.manage')) {
            throw new AuthorizationException('Only Super Admin may modify platform settings or prices.');
        }

        $before = $this->currentSettings();

        $premiumPoisha = isset($input['premium_monthly_poisha']) ? (int) $input['premium_monthly_poisha'] : (int) $before['premium_monthly_poisha'];
        $authorSharePct = isset($input['default_author_share_pct']) ? (int) $input['default_author_share_pct'] : (int) $before['default_author_share_pct'];
        $manualFeeBps = isset($input['manual_fee_bps']) ? (int) $input['manual_fee_bps'] : (int) $before['manual_fee_bps'];
        $trialDays = isset($input['trial_days']) ? (int) $input['trial_days'] : (int) $before['trial_days'];
        $graceDays = isset($input['grace_days']) ? (int) $input['grace_days'] : (int) $before['grace_days'];
        $refundWindowDays = isset($input['refund_window_days']) ? (int) $input['refund_window_days'] : (int) $before['refund_window_days'];
        $minPayoutPoisha = isset($input['min_payout_poisha']) ? (int) $input['min_payout_poisha'] : (int) $before['min_payout_poisha'];
        $bkashNumber = isset($input['bkash_number']) ? trim((string) $input['bkash_number']) : (string) $before['bkash_number'];
        $nagadNumber = isset($input['nagad_number']) ? trim((string) $input['nagad_number']) : (string) $before['nagad_number'];
        $defaultCurrency = isset($input['default_currency']) ? strtoupper(trim((string) $input['default_currency'])) : (string) $before['default_currency'];
        $supportedCountries = isset($input['supported_countries']) ? strtoupper(trim((string) $input['supported_countries'])) : (string) $before['supported_countries'];
        $intlEnabled = isset($input['international_payments_enabled']) ? ((int) (bool) $input['international_payments_enabled']) : (int) $before['international_payments_enabled'];
        $maxSamplePercent = isset($input['max_sample_percent']) ? (int) $input['max_sample_percent'] : (int) $before['max_sample_percent'];

        $errors = [];
        if ($premiumPoisha < 100) {
            $errors['premium_monthly_poisha'] = 'Subscription price must be at least 100 poisha (৳1).';
        }
        if ($authorSharePct < 1 || $authorSharePct > 100) {
            $errors['default_author_share_pct'] = 'Author revenue share must be between 1% and 100%.';
        }
        if ($manualFeeBps < 0 || $manualFeeBps > 5000) {
            $errors['manual_fee_bps'] = 'Manual payment fee must be between 0 and 5000 basis points.';
        }
        if ($trialDays < 0 || $trialDays > 90) {
            $errors['trial_days'] = 'Trial days must be between 0 and 90.';
        }
        if ($graceDays < 0 || $graceDays > 30) {
            $errors['grace_days'] = 'Grace days must be between 0 and 30.';
        }
        if ($refundWindowDays < 0 || $refundWindowDays > 90) {
            $errors['refund_window_days'] = 'Refund window must be between 0 and 90 days.';
        }
        if ($minPayoutPoisha < 1000) {
            $errors['min_payout_poisha'] = 'Minimum payout threshold must be at least 1000 poisha (৳10).';
        }
        if ($bkashNumber === '' || $nagadNumber === '') {
            $errors['bkash_number'] = 'Merchant payment numbers are required.';
        }
        if (! in_array($defaultCurrency, ['BDT', 'USD', 'GBP', 'EUR'], true)) {
            $errors['default_currency'] = 'Supported default currencies: BDT, USD, GBP, EUR.';
        }
        if ($supportedCountries === '') {
            $errors['supported_countries'] = 'At least one country code (e.g. BD) is required.';
        }
        if ($maxSamplePercent < 5 || $maxSamplePercent > 100) {
            $errors['max_sample_percent'] = 'Max free sample percentage must be between 5% and 100%.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $after = [
            'premium_monthly_poisha' => $premiumPoisha,
            'default_author_share_pct' => $authorSharePct,
            'manual_fee_bps' => $manualFeeBps,
            'trial_days' => $trialDays,
            'grace_days' => $graceDays,
            'refund_window_days' => $refundWindowDays,
            'min_payout_poisha' => $minPayoutPoisha,
            'bkash_number' => $bkashNumber,
            'nagad_number' => $nagadNumber,
            'default_currency' => $defaultCurrency,
            'supported_countries' => $supportedCountries,
            'international_payments_enabled' => $intlEnabled,
            'max_sample_percent' => $maxSamplePercent,
        ];

        DB::transaction(function () use ($actor, $before, $after, $ip, $userAgent): void {
            $firstSetting = null;

            foreach ($after as $key => $value) {
                $row = PlatformSetting::query()->updateOrCreate(
                    ['key' => $key],
                    [
                        'value' => (string) $value,
                        'group' => self::SETTING_GROUPS[$key] ?? 'general',
                        'updated_by' => $actor->id,
                    ]
                );

                $firstSetting ??= $row;
            }

            SubscriptionPlan::query()
                ->whereIn('slug', ['learnvow-premium', 'learnvow-premium-monthly'])
                ->update([
                    'price_poisha' => $after['premium_monthly_poisha'],
                    'trial_days' => $after['trial_days'],
                ]);

            $this->recordAudit(
                action: 'settings.updated',
                subject: $firstSetting,
                actor: $actor,
                before: $before,
                after: $after,
                ip: $ip,
                userAgent: $userAgent,
            );
        });

        return $after;
    }

    /**
     * Hide or unhide a book pending moderation/takedown review (Admin, Super Admin, Support).
     */
    public function toggleBookVisibility(
        Book $book,
        User $actor,
        bool $hide,
        string $reason,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Book {
        if (Gate::forUser($actor)->denies('hideReported', $book)) {
            throw new AuthorizationException('You are not authorized to hide or unhide books.');
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reason' => 'A moderation reason is required.',
            ]);
        }

        $before = ['status' => $book->status];
        $newStatus = $hide ? 'taken_down' : 'published';

        $book->forceFill([
            'status' => $newStatus,
            'rejection_reason' => $hide ? $cleanReason : null,
        ])->save();

        $this->recordAudit(
            action: $hide ? 'book.hidden' : 'book.unhidden',
            subject: $book,
            actor: $actor,
            before: $before,
            after: [
                'status' => $newStatus,
                'reason' => $cleanReason,
            ],
            ip: $ip,
            userAgent: $userAgent,
        );

        return $book->fresh();
    }

    /**
     * Moderate a review (Admin, Super Admin, Support).
     */
    public function moderateReview(
        Review $review,
        User $actor,
        string $status,
        ?string $note = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Review {
        if (Gate::forUser($actor)->denies('moderate', $review)) {
            throw new AuthorizationException('You are not authorized to moderate reviews.');
        }

        if (! in_array($status, ['published', 'hidden', 'removed'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Invalid review moderation status.',
            ]);
        }

        $before = ['status' => $review->status];
        $review->forceFill(['status' => $status])->save();

        if ($review->book !== null) {
            app(ReviewService::class)->recalculateBookRating($review->book);
        }

        $this->recordAudit(
            action: 'review.moderated',
            subject: $review,
            actor: $actor,
            before: $before,
            after: [
                'status' => $status,
                'book_id' => $review->book_id,
                'note' => $note !== null ? trim($note) : null,
            ],
            ip: $ip,
            userAgent: $userAgent,
        );

        return $review->fresh();
    }

    /**
     * Process a takedown/moderation report within the 48h SLA (Admin, Super Admin, Support).
     * Supported actions: hide_book, unhide_book, hide_review, resolve, dismiss.
     */
    public function handleReport(
        Report $report,
        User $actor,
        string $action,
        string $notes,
        ?string $ip = null,
        ?string $userAgent = null,
    ): Report {
        if (Gate::forUser($actor)->denies('review', $report)) {
            throw new AuthorizationException('You are not authorized to review reports.');
        }

        $allowedActions = ['hide_book', 'unhide_book', 'hide_review', 'resolve', 'dismiss'];
        if (! in_array($action, $allowedActions, true)) {
            throw ValidationException::withMessages([
                'action' => 'Unsupported report action.',
            ]);
        }

        $cleanNotes = trim($notes);
        if ($cleanNotes === '') {
            throw ValidationException::withMessages([
                'notes' => 'Resolution notes are mandatory.',
            ]);
        }

        return DB::transaction(function () use ($report, $actor, $action, $cleanNotes, $ip, $userAgent): Report {
            $locked = Report::query()
                ->whereKey($report->id)
                ->with('reportable')
                ->lockForUpdate()
                ->firstOrFail();

            $before = [
                'status' => $locked->status,
                'reviewed_by' => $locked->reviewed_by,
                'resolution_notes' => $locked->resolution_notes,
            ];

            $newReportStatus = match ($action) {
                'hide_book', 'hide_review' => 'action_taken',
                'unhide_book', 'resolve' => 'resolved',
                'dismiss' => 'dismissed',
            };

            if ($action === 'hide_book' || $action === 'unhide_book') {
                if (! $locked->reportable instanceof Book) {
                    throw ValidationException::withMessages([
                        'action' => 'This report does not target a book.',
                    ]);
                }

                $this->toggleBookVisibility(
                    book: $locked->reportable,
                    actor: $actor,
                    hide: $action === 'hide_book',
                    reason: $cleanNotes,
                    ip: $ip,
                    userAgent: $userAgent,
                );
            } elseif ($action === 'hide_review') {
                if (! $locked->reportable instanceof Review) {
                    throw ValidationException::withMessages([
                        'action' => 'This report does not target a review.',
                    ]);
                }

                $this->moderateReview(
                    review: $locked->reportable,
                    actor: $actor,
                    status: 'hidden',
                    note: $cleanNotes,
                    ip: $ip,
                    userAgent: $userAgent,
                );
            }

            $locked->forceFill([
                'status' => $newReportStatus,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'resolution_notes' => $cleanNotes,
            ])->save();

            $this->recordAudit(
                action: "report.{$action}",
                subject: $locked,
                actor: $actor,
                before: $before,
                after: [
                    'status' => $newReportStatus,
                    'reportable_type' => $locked->reportable_type,
                    'reportable_id' => $locked->reportable_id,
                    'resolution_notes' => $cleanNotes,
                    'within_sla' => $locked->sla_due_at !== null ? now()->lte($locked->sla_due_at) : null,
                ],
                ip: $ip,
                userAgent: $userAgent,
            );

            return $locked->fresh(['reportable', 'reviewer']);
        });
    }

    /**
     * Reply to a customer support ticket (Admin, Super Admin, Support).
     */
    public function replyToSupportTicket(
        SupportTicket $ticket,
        User $actor,
        string $body,
        string $status = 'replied',
        ?string $ip = null,
        ?string $userAgent = null,
        bool $isInternal = false,
    ): SupportMessage {
        if (Gate::forUser($actor)->denies('reply', $ticket)) {
            throw new AuthorizationException('You are not authorized to reply to support tickets.');
        }

        $cleanBody = trim($body);
        if ($cleanBody === '') {
            throw ValidationException::withMessages([
                'body' => 'Reply message cannot be empty.',
            ]);
        }

        if (! in_array($status, ['open', 'in_progress', 'replied', 'escalated', 'resolved', 'closed'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Invalid ticket status.',
            ]);
        }

        $message = DB::transaction(function () use ($ticket, $actor, $cleanBody, $status, $ip, $userAgent, $isInternal): SupportMessage {
            $locked = SupportTicket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            $before = [
                'status' => $locked->status,
                'assigned_to' => $locked->assigned_to,
            ];

            $senderRole = $actor->isSuperAdmin()
                ? 'super-admin'
                : ($actor->hasRole('admin') ? 'admin' : 'support');

            $message = SupportMessage::query()->create([
                'support_ticket_id' => $locked->id,
                'sender_id' => $actor->id,
                'sender_role' => $senderRole,
                'body' => $cleanBody,
                'is_internal' => $isInternal,
            ]);

            $locked->forceFill([
                'status' => $status,
                'assigned_to' => $locked->assigned_to ?? $actor->id,
                'last_replied_by' => $actor->id,
                'last_replied_at' => now(),
            ])->save();

            $this->recordAudit(
                action: 'support.replied',
                subject: $locked,
                actor: $actor,
                before: $before,
                after: [
                    'status' => $status,
                    'message_id' => $message->id,
                    'assigned_to' => $locked->assigned_to,
                    'is_internal' => $isInternal,
                ],
                ip: $ip,
                userAgent: $userAgent,
            );

            return $message->fresh(['sender', 'ticket.user']);
        });

        if (! $isInternal && $message->ticket?->user !== null) {
            $isResolution = in_array($status, ['resolved', 'closed'], true);
            $event = $isResolution ? 'support.ticket_resolved' : 'support.ticket_replied';
            $title = $isResolution
                ? __('support.notifications.ticket_resolved_title', ['ticket' => $message->ticket->ticket_number])
                : __('support.notifications.ticket_replied_title', ['ticket' => $message->ticket->ticket_number]);
            $notifBody = $isResolution
                ? __('support.notifications.ticket_resolved_body', ['ticket' => $message->ticket->ticket_number, 'status' => __('support.tickets.statuses.'.$status)])
                : __('support.notifications.ticket_replied_body', ['ticket' => $message->ticket->ticket_number]);

            try {
                $message->ticket->user->notify(new LearnVowNotification(
                    event: $event,
                    title: $title,
                    body: $notifBody,
                    actionUrl: url('/support'),
                    actionLabel: __('support.notifications.view_ticket'),
                    data: [
                        'ticket_id' => $message->ticket->id,
                        'ticket_number' => $message->ticket->ticket_number,
                        'status' => $status,
                    ],
                ));
            } catch (\Throwable $e) {
                Log::warning('Support reply notification failed', [
                    'ticket_id' => $message->ticket->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $message;
    }

    /**
     * Escalate a support ticket to an Admin/Super Admin with full audit trail (SUPPORT-003).
     */
    public function escalateSupportTicket(
        SupportTicket $ticket,
        User $actor,
        string $reason,
        ?int $assignToAdminId = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): SupportTicket {
        if (Gate::forUser($actor)->denies('reply', $ticket)) {
            throw new AuthorizationException('You are not authorized to escalate support tickets.');
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reason' => 'An escalation reason is required.',
            ]);
        }

        $assignee = $assignToAdminId !== null
            ? User::query()->whereKey($assignToAdminId)->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'super-admin']))->first()
            : User::query()->where('status', 'active')->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'super-admin']))->orderBy('id')->first();

        $escalated = DB::transaction(function () use ($ticket, $actor, $cleanReason, $assignee, $ip, $userAgent): SupportTicket {
            $locked = SupportTicket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            $before = [
                'status' => $locked->status,
                'assigned_to' => $locked->assigned_to,
            ];

            SupportMessage::query()->create([
                'support_ticket_id' => $locked->id,
                'sender_id' => $actor->id,
                'sender_role' => $actor->isSuperAdmin() ? 'super-admin' : ($actor->hasRole('admin') ? 'admin' : 'support'),
                'body' => '[Escalated to Admin] '.$cleanReason,
                'is_internal' => true,
            ]);

            $locked->forceFill([
                'status' => 'escalated',
                'assigned_to' => $assignee?->id ?? $locked->assigned_to,
                'last_replied_by' => $actor->id,
                'last_replied_at' => now(),
            ])->save();

            $this->recordAudit(
                action: 'support.escalated',
                subject: $locked,
                actor: $actor,
                before: $before,
                after: [
                    'status' => 'escalated',
                    'assigned_to' => $locked->assigned_to,
                    'reason' => $cleanReason,
                ],
                ip: $ip,
                userAgent: $userAgent,
            );

            return $locked->fresh(['assignee', 'messages']);
        });

        $adminRecipients = User::query()
            ->where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->whereIn('name', ['admin', 'super-admin']))
            ->get();

        if ($assignee !== null && ! $adminRecipients->contains('id', $assignee->id)) {
            $adminRecipients->push($assignee);
        }

        $targets = $adminRecipients->reject(fn (User $u): bool => $u->id === $actor->id)->unique('id');
        if ($targets->isEmpty() && $assignee !== null) {
            $targets = collect([$assignee]);
        }

        foreach ($targets as $recipient) {
            try {
                $recipient->notify(new LearnVowNotification(
                    event: 'support.ticket_escalated',
                    title: __('support.notifications.ticket_escalated_title', ['ticket' => $escalated->ticket_number]),
                    body: __('support.notifications.ticket_escalated_body', [
                        'ticket' => $escalated->ticket_number,
                        'reason' => $cleanReason,
                    ]),
                    actionUrl: url('/admin/support-tickets/'.$escalated->id),
                    actionLabel: __('support.notifications.open_ticket'),
                    data: [
                        'ticket_id' => $escalated->id,
                        'ticket_number' => $escalated->ticket_number,
                        'assigned_to' => $escalated->assigned_to,
                    ],
                ));
            } catch (\Throwable $e) {
                Log::warning('Support escalation notification failed', [
                    'ticket_id' => $escalated->id,
                    'recipient_id' => $recipient->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $escalated;
    }

    /**
     * Assign a print order to an active Print Partner (Admin, Super Admin).
     */
    public function assignPrintPartner(
        PrintOrder $printOrder,
        User $actor,
        int $partnerId,
        ?string $ip = null,
        ?string $userAgent = null,
    ): PrintOrder {
        if (Gate::forUser($actor)->denies('assignPartner', $printOrder)) {
            throw new AuthorizationException('Only Admin or Super Admin may assign print orders.');
        }

        if ($printOrder->type !== 'bd_pod') {
            throw ValidationException::withMessages([
                'print_order' => __('admin.print_orders.assign_bd_pod_only'),
            ]);
        }

        $partner = User::query()->find($partnerId);
        if ($partner === null || $partner->isBlocked() || ! $partner->hasRole('print-partner')) {
            throw ValidationException::withMessages([
                'assigned_partner_id' => 'Selected user must be an active Print Partner.',
            ]);
        }

        $before = [
            'assigned_partner_id' => $printOrder->assigned_partner_id,
            'status' => $printOrder->status,
        ];

        $nextStatus = $printOrder->status === 'pending' ? 'received' : $printOrder->status;

        $printOrder->forceFill([
            'assigned_partner_id' => $partner->id,
            'status' => $nextStatus,
        ])->save();

        $this->recordAudit(
            action: 'print_order.assigned',
            subject: $printOrder,
            actor: $actor,
            before: $before,
            after: [
                'assigned_partner_id' => $partner->id,
                'status' => $nextStatus,
            ],
            ip: $ip,
            userAgent: $userAgent,
        );

        if (FeatureFlag::enabled('notifications')) {
            $printOrder->loadMissing(['order', 'book', 'user']);
            $orderRef = $printOrder->order?->order_number ?? ('#'.$printOrder->id);
            $bookTitle = $printOrder->book?->title ?? 'Book';

            $partner->notify(new LearnVowNotification(
                event: 'print_order_assigned',
                title: "New Print Order Assigned — {$orderRef}",
                body: "Order {$orderRef} (\"{$bookTitle}\" x{$printOrder->quantity}) has been assigned to your print queue.",
                actionUrl: url('/print-partner/assigned-print-orders'),
                actionLabel: 'Open Print Partner Queue',
                data: ['print_order_id' => $printOrder->id, 'status' => $nextStatus],
            ));

            $printOrder->user?->notify(new LearnVowNotification(
                event: 'print_order_status',
                title: "Print Order Received by Press — {$orderRef}",
                body: "Your printed copy of \"{$bookTitle}\" has been assigned to our print partner ({$nextStatus}).",
                actionUrl: route('print_orders.index'),
                actionLabel: 'Track Print Order',
                data: ['print_order_id' => $printOrder->id, 'status' => $nextStatus],
            ));
        }

        return $printOrder->fresh(['assignedPartner', 'book', 'order']);
    }

    /**
     * Update Print Order status pipeline: received -> printing -> shipped -> delivered (+ tracking notes).
     * Print Partners may ONLY update their own assigned print orders (enforced by PrintOrderPolicy).
     */
    public function updatePrintOrderStatus(
        PrintOrder $printOrder,
        User $actor,
        string $status,
        ?string $trackingNumber = null,
        ?string $courier = null,
        ?string $trackingNotes = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): PrintOrder {
        if (Gate::forUser($actor)->denies('updateStatus', $printOrder)) {
            throw new AuthorizationException('You are not authorized to update this print order.');
        }

        $isAdmin = $actor->hasAnyRole(['admin', 'super-admin']);
        $allowed = $isAdmin
            ? array_merge(['pending'], PrintOrder::PIPELINE_STATUSES, ['cancelled'])
            : PrintOrder::PIPELINE_STATUSES;

        if (! in_array($status, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => 'Invalid print order status transition.',
            ]);
        }

        // Enforce forward-only pipeline order for external Print Partners (PARTNER-007).
        if (! $isAdmin) {
            $nextAllowed = PrintOrder::PARTNER_ALLOWED_TRANSITIONS[$printOrder->status] ?? [];
            if (! in_array($status, $nextAllowed, true)) {
                throw ValidationException::withMessages([
                    'status' => "Cannot transition print order directly from '{$printOrder->status}' to '{$status}'. Follow the forward pipeline order.",
                ]);
            }
        }

        $nextTracking = $trackingNumber !== null ? trim($trackingNumber) : (string) ($printOrder->tracking_number ?? '');
        $nextCourier = $courier !== null ? trim($courier) : (string) ($printOrder->courier ?? '');

        if ($status === 'shipped' && ($nextCourier === '' || $nextTracking === '')) {
            $errors = [];
            if ($nextCourier === '') {
                $errors['courier'] = __('print_partner.errors.courier_required_for_shipped');
            }
            if ($nextTracking === '') {
                $errors['tracking_number'] = __('print_partner.errors.tracking_required_for_shipped');
            }
            throw ValidationException::withMessages($errors);
        }

        $codSettled = false;

        $printOrder = DB::transaction(function () use (
            $printOrder,
            $actor,
            $status,
            $nextTracking,
            $nextCourier,
            $trackingNotes,
            $ip,
            $userAgent,
            &$codSettled
        ): PrintOrder {
            $locked = PrintOrder::query()->whereKey($printOrder->id)->lockForUpdate()->firstOrFail();

            $before = [
                'status' => $locked->status,
                'tracking_number' => $locked->tracking_number,
                'courier' => $locked->courier,
                'tracking_notes' => $locked->tracking_notes,
            ];

            $updates = [
                'status' => $status,
                'tracking_number' => $nextTracking !== '' ? $nextTracking : $locked->tracking_number,
                'courier' => $nextCourier !== '' ? $nextCourier : $locked->courier,
                'tracking_notes' => $trackingNotes !== null ? trim($trackingNotes) : $locked->tracking_notes,
            ];

            if ($status === 'shipped' && $locked->shipped_at === null) {
                $updates['shipped_at'] = now();
            }

            if ($status === 'delivered' && $locked->delivered_at === null) {
                $updates['shipped_at'] ??= $locked->shipped_at ?? now();
                $updates['delivered_at'] = now();
            }

            $locked->forceFill($updates)->save();

            // C2-PP-001: Settle parent Order/Payment and credit author royalty atomically when COD order is delivered.
            if ($status === 'delivered' && $locked->payment_method === 'cod' && $locked->order_id !== null) {
                $parentOrder = Order::query()->whereKey($locked->order_id)->lockForUpdate()->first();
                if ($parentOrder !== null && $parentOrder->status !== 'paid') {
                    $orderBefore = ['status' => $parentOrder->status];
                    $parentOrder->forceFill([
                        'status' => 'paid',
                        'paid_at' => $parentOrder->paid_at ?? now(),
                    ])->save();

                    $codPayment = Payment::query()
                        ->where('order_id', $parentOrder->id)
                        ->where('method', 'cod')
                        ->lockForUpdate()
                        ->first();

                    if ($codPayment !== null && $codPayment->status !== 'verified') {
                        $codPayment->forceFill([
                            'status' => 'verified',
                            'verified_by' => $actor->id,
                            'verified_at' => now(),
                            'verification_note' => trim(($codPayment->verification_note ? $codPayment->verification_note.' | ' : '').'COD collected on delivery'),
                        ])->save();
                    }

                    // Idempotent (firstOrCreate keyed by order_item_id) — never double-credits.
                    app(BillingService::class)->recordSaleAuthorEarnings($parentOrder);
                    $codSettled = true;

                    $this->recordAudit(
                        action: 'print_order.cod_settled_on_delivery',
                        subject: $parentOrder,
                        actor: $actor,
                        before: $orderBefore,
                        after: [
                            'status' => 'paid',
                            'print_order_id' => $locked->id,
                            'payment_id' => $codPayment?->id,
                        ],
                        ip: $ip,
                        userAgent: $userAgent,
                    );
                }
            }

            $this->recordAudit(
                action: 'print_order.status_updated',
                subject: $locked,
                actor: $actor,
                before: $before,
                after: [
                    'status' => $locked->status,
                    'tracking_number' => $locked->tracking_number,
                    'courier' => $locked->courier,
                    'tracking_notes' => $locked->tracking_notes,
                    'cod_settled' => $codSettled,
                ],
                ip: $ip,
                userAgent: $userAgent,
            );

            return $locked;
        });

        if (FeatureFlag::enabled('notifications')) {
            $printOrder->loadMissing(['order', 'book', 'user']);
            $orderRef = $printOrder->order?->order_number ?? ('#'.$printOrder->id);
            $bookTitle = $printOrder->book?->title ?? 'Book';
            $trackingInfo = $printOrder->tracking_number
                ? " Courier: {$printOrder->courier} · Tracking: {$printOrder->tracking_number}."
                : '';

            $printOrder->user?->notify(new LearnVowNotification(
                event: 'print_order_status',
                title: "Print Order Update ({$printOrder->status}) — {$orderRef}",
                body: "Your print order for \"{$bookTitle}\" is now {$printOrder->status}.{$trackingInfo}",
                actionUrl: route('print_orders.index'),
                actionLabel: 'Track Print Order',
                data: [
                    'print_order_id' => $printOrder->id,
                    'status' => $printOrder->status,
                    'tracking_number' => $printOrder->tracking_number,
                    'courier' => $printOrder->courier,
                ],
            ));
        }

        return $printOrder->fresh(['assignedPartner', 'book', 'order']);
    }

    /**
     * Reusable audit trail writer for Filament CRUD/admin mutations.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>  $after
     */
    public function recordAudit(
        string $action,
        ?Model $subject,
        User $actor,
        ?array $before,
        array $after,
        ?string $ip = null,
        ?string $userAgent = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'actor_id' => $actor->id,
            'action' => $action,
            'subject_type' => $subject !== null ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'before' => $before,
            'after' => $after,
            'ip_address' => $ip,
            'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
        ]);
    }
}
