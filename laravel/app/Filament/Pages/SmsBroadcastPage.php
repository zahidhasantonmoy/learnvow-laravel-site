<?php

namespace App\Filament\Pages;

use App\Models\SmsCampaign;
use App\Models\User;
use App\Services\SmsBroadcastService;
use App\Services\SmsGatewayService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Throwable;
use UnitEnum;

class SmsBroadcastPage extends Page
{
    protected static ?string $slug = 'sms-broadcast';

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?int $navigationSort = 9;

    protected string $view = 'filament.pages.sms-broadcast';

    public static function getNavigationGroup(): ?string
    {
        return __('support.nav.group');
    }

    public static function getNavigationLabel(): string
    {
        return __('support.nav.broadcast');
    }

    public function getTitle(): string
    {
        return __('support.broadcast.title');
    }

    // Individual Notification state
    public string $user_search = '';

    public ?int $selected_user_id = null;

    public string $ind_channel = 'sms'; // sms | email | both

    public string $ind_name = '';

    public string $ind_phone = '';

    public string $ind_email = '';

    public string $ind_subject = 'Notification from LearnVow';

    public string $ind_message = '';

    // Bulk Broadcast state
    public string $bc_title = '';

    public string $bc_channel = 'sms'; // sms | email | both

    public string $bc_segment = 'all_verified_phones';

    public string $bc_custom_contacts = '';

    public string $bc_subject = '';

    public string $bc_sms_message = '';

    public string $bc_email_body = '';

    public string $bc_scheduled_at = '';

    public bool $bc_respect_quiet_hours = true;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->status === 'active' && $user->hasAnyRole(['super-admin', 'admin', 'support']);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    public function selectUser(int $userId): void
    {
        abort_unless(static::canAccess(), 403);

        $user = User::query()->find($userId);
        if ($user === null) {
            return;
        }

        $this->selected_user_id = $user->id;
        $this->ind_name = (string) ($user->name ?? '');
        $this->ind_phone = (string) ($user->phone ?? '');
        $this->ind_email = (string) ($user->email ?? '');
        $this->user_search = '';
    }

    public function applyStarterTemplate(string $key): void
    {
        abort_unless(static::canAccess(), 403);

        $tpl = SmsBroadcastService::STARTER_TEMPLATES[$key] ?? null;
        if ($tpl === null) {
            return;
        }

        $this->bc_title = $tpl['subject'];
        $this->bc_subject = $tpl['subject'];
        $this->bc_sms_message = $tpl['sms'];
        $this->bc_email_body = $tpl['email'];
    }

    public function sendIndividual(): void
    {
        abort_unless(static::canAccess(), 403);

        $rules = [
            'ind_channel' => ['required', 'in:sms,email,both'],
            'ind_message' => ['required', 'string', 'min:2', 'max:2000'],
        ];

        if (in_array($this->ind_channel, ['sms', 'both'], true)) {
            $rules['ind_phone'] = ['required', 'string', 'max:32'];
        }
        if (in_array($this->ind_channel, ['email', 'both'], true)) {
            $rules['ind_email'] = ['required', 'email', 'max:190'];
            $rules['ind_subject'] = ['required', 'string', 'max:190'];
        }

        $this->validate($rules);

        try {
            $res = app(SmsBroadcastService::class)->sendIndividual(
                actor: auth()->user(),
                channel: $this->ind_channel,
                phone: $this->ind_phone ?: null,
                email: $this->ind_email ?: null,
                message: $this->ind_message,
                emailSubject: $this->ind_subject ?: null,
                emailBody: $this->ind_message,
                recipientName: $this->ind_name ?: null,
                ip: request()->ip(),
                userAgent: request()->userAgent(),
            );
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }

        $parts = [];
        if ($res['sms'] !== null) {
            $parts[] = "SMS queued (#{$res['sms']->id} -> {$res['sms']->phone})";
        }
        if ($res['email_queued']) {
            $parts[] = "Email queued ({$this->ind_email})";
        }

        $this->ind_message = '';

        Notification::make()
            ->title(implode(' & ', $parts))
            ->success()
            ->send();
    }

    public function launchBroadcast(): void
    {
        abort_unless(static::canAccess(), 403);

        $rules = [
            'bc_title' => ['required', 'string', 'min:2', 'max:160'],
            'bc_channel' => ['required', 'in:sms,email,both'],
            'bc_segment' => ['required', 'in:'.implode(',', array_keys(SmsBroadcastService::AUDIENCE_SEGMENTS))],
        ];

        if (in_array($this->bc_channel, ['sms', 'both'], true)) {
            $rules['bc_sms_message'] = ['required', 'string', 'min:2', 'max:600'];
        }
        if (in_array($this->bc_channel, ['email', 'both'], true)) {
            $rules['bc_subject'] = ['required', 'string', 'min:2', 'max:190'];
            if ($this->bc_channel === 'email') {
                $rules['bc_email_body'] = ['required', 'string', 'min:2', 'max:5000'];
            }
        }
        if ($this->bc_segment === 'custom_numbers') {
            $rules['bc_custom_contacts'] = ['required', 'string', 'min:5'];
        }

        $this->validate($rules);

        $scheduledAt = null;
        if (trim($this->bc_scheduled_at) !== '') {
            try {
                $scheduledAt = Carbon::parse($this->bc_scheduled_at, 'Asia/Dhaka')->utc();
            } catch (Throwable) {
                Notification::make()->title('Invalid schedule date/time format.')->danger()->send();

                return;
            }
        }

        try {
            $campaign = app(SmsBroadcastService::class)->createBroadcastCampaign(
                actor: auth()->user(),
                title: $this->bc_title,
                channel: $this->bc_channel,
                segment: $this->bc_segment,
                messageTemplate: $this->bc_sms_message !== '' ? $this->bc_sms_message : $this->bc_email_body,
                emailSubject: $this->bc_subject ?: $this->bc_title,
                emailBody: $this->bc_email_body ?: $this->bc_sms_message,
                customContacts: $this->bc_segment === 'custom_numbers' ? $this->bc_custom_contacts : null,
                scheduledAt: $scheduledAt,
                respectQuietHours: $this->bc_respect_quiet_hours,
                ip: request()->ip(),
                userAgent: request()->userAgent(),
            );
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }

        $this->bc_title = '';
        $this->bc_sms_message = '';
        $this->bc_email_body = '';
        $this->bc_subject = '';
        $this->bc_scheduled_at = '';

        Notification::make()
            ->title("Campaign #{$campaign->id} launched! SMS: {$campaign->total_sms_recipients}, Email: {$campaign->total_email_recipients}.")
            ->success()
            ->send();
    }

    public function pauseCampaign(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $campaign = SmsCampaign::query()->find($id);
        if ($campaign !== null) {
            app(SmsBroadcastService::class)->pauseCampaign(auth()->user(), $campaign, request()->ip(), request()->userAgent());
            Notification::make()->title("Campaign #{$id} paused.")->warning()->send();
        }
    }

    public function resumeCampaign(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $campaign = SmsCampaign::query()->find($id);
        if ($campaign !== null) {
            app(SmsBroadcastService::class)->resumeCampaign(auth()->user(), $campaign, request()->ip(), request()->userAgent());
            Notification::make()->title("Campaign #{$id} resumed.")->success()->send();
        }
    }

    public function cancelCampaign(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $campaign = SmsCampaign::query()->find($id);
        if ($campaign !== null) {
            $count = app(SmsBroadcastService::class)->cancelCampaign(auth()->user(), $campaign, request()->ip(), request()->userAgent());
            Notification::make()->title("Campaign #{$id} cancelled ({$count} pending SMS stopped).")->danger()->send();
        }
    }

    public function retryFailedCampaign(int $id): void
    {
        abort_unless(static::canAccess(), 403);
        $campaign = SmsCampaign::query()->find($id);
        if ($campaign !== null) {
            $count = app(SmsBroadcastService::class)->retryFailedInCampaign(auth()->user(), $campaign, request()->ip(), request()->userAgent());
            Notification::make()->title("Re-queued {$count} failed SMS for Campaign #{$id}.")->success()->send();
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $broadcast = app(SmsBroadcastService::class);
        $heartbeat = app(SmsGatewayService::class)->heartbeatInfo();

        $searchResults = collect();
        if (mb_strlen(trim($this->user_search)) >= 2) {
            $term = '%'.trim($this->user_search).'%';
            $searchResults = User::query()
                ->where(function ($q) use ($term): void {
                    $q->where('name', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('email', 'like', $term);
                })
                ->limit(6)
                ->get(['id', 'name', 'phone', 'email', 'plan']);
        }

        $audiencePreview = $broadcast->resolveAudience(
            $this->bc_segment,
            $this->bc_segment === 'custom_numbers' ? $this->bc_custom_contacts : null,
        );

        $indStats = $broadcast->estimateSegments($this->ind_message);
        $bcStats = $broadcast->estimateSegments($this->bc_sms_message);

        $availableSimBalance = ($heartbeat['sim1_enabled'] ? (int) ($heartbeat['sim1_balance'] ?? 0) : 0)
            + ($heartbeat['sim2_enabled'] ? (int) ($heartbeat['sim2_balance'] ?? 0) : 0);

        $smsRecipientsCount = in_array($this->bc_channel, ['sms', 'both'], true) ? $audiencePreview['sms']->count() : 0;
        $emailRecipientsCount = in_array($this->bc_channel, ['email', 'both'], true) ? $audiencePreview['email']->count() : 0;
        $totalSmsSegmentsNeeded = $smsRecipientsCount * max(1, $bcStats['segments']);

        $samplePreviews = [];
        if (trim($this->bc_sms_message) !== '') {
            $sampleNames = $audiencePreview['sms']->take(3)->pluck('name')->all();
            if ($sampleNames === []) {
                $sampleNames = ['Zahid', 'Nusrat', ''];
            }
            foreach ($sampleNames as $n) {
                $samplePreviews[] = $broadcast->renderPersonalisedMessage($this->bc_sms_message, (string) $n);
            }
        }

        $campaigns = SmsCampaign::query()
            ->with('creator:id,name')
            ->withCount([
                'messages as sms_sent_count' => fn ($q) => $q->where('status', 'sent'),
                'messages as sms_failed_count' => fn ($q) => $q->whereIn('status', ['failed', 'expired']),
                'messages as sms_pending_count' => fn ($q) => $q->whereIn('status', ['pending', 'processing']),
                'messages as sms_cancelled_count' => fn ($q) => $q->where('status', 'cancelled'),
            ])
            ->latest('id')
            ->limit(20)
            ->get();

        return [
            'heartbeat' => $heartbeat,
            'availableSimBalance' => $availableSimBalance,
            'searchResults' => $searchResults,
            'segments' => SmsBroadcastService::AUDIENCE_SEGMENTS,
            'starterTemplates' => SmsBroadcastService::STARTER_TEMPLATES,
            'indStats' => $indStats,
            'bcStats' => $bcStats,
            'smsRecipientsCount' => $smsRecipientsCount,
            'emailRecipientsCount' => $emailRecipientsCount,
            'invalidCustomCount' => count($audiencePreview['invalid']),
            'totalSmsSegmentsNeeded' => $totalSmsSegmentsNeeded,
            'balanceInsufficient' => $smsRecipientsCount > 0 && $totalSmsSegmentsNeeded > $availableSimBalance,
            'samplePreviews' => $samplePreviews,
            'campaigns' => $campaigns,
        ];
    }
}
