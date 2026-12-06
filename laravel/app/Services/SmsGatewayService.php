<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\MfsSmsLog;
use App\Models\Payment;
use App\Models\PlatformSetting;
use App\Models\SmsCampaign;
use App\Models\SmsOutbox;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SmsGatewayService
{
    public const MAX_SEND_ATTEMPTS = 3;

    public const STUCK_PROCESSING_SECONDS = 90;

    /**
     * 10 natural, link-free EN/BN rotating OTP templates (<= 160 chars) to avoid carrier duplicate-content flags.
     *
     * @var list<string>
     */
    public const OTP_TEMPLATES = [
        'LearnVow login code: :code. Valid for 60 min. Do not share.',
        'Your LearnVow verification OTP is :code (valid 1 hour).',
        ':code is your LearnVow security code. Keep it private.',
        'Use code :code to verify your LearnVow account. Expires in 60 min.',
        'LearnVow OTP: :code. Valid for 60 minutes.',
        'Confirm your LearnVow account with code :code (60m expiry).',
        'LearnVow কোড: :code (১ ঘণ্টা বৈধ)। কারো সাথে শেয়ার করবেন না।',
        'আপনার LearnVow ভেরিফিকেশন কোড :code। মেয়াদ ৬০ মিনিট।',
        'LearnVow লগইন OTP হলো :code। এটি গোপন রাখুন।',
        'LearnVow অ্যাকাউন্ট যাচাই করতে কোড :code ব্যবহার করুন।',
    ];

    public function __construct(
        private readonly BillingService $billing,
    ) {}

    public function renderOtpMessage(string $code, ?string $locale = null): string
    {
        $pool = match ($locale) {
            'bn' => array_slice(self::OTP_TEMPLATES, 6, 4),
            'en' => array_slice(self::OTP_TEMPLATES, 0, 6),
            default => self::OTP_TEMPLATES,
        };

        $template = $pool[random_int(0, count($pool) - 1)];

        return str_replace(':code', $code, $template);
    }

    public function queueOtpSms(string $phone, string $code, string $purpose = 'auth', ?string $locale = null): SmsOutbox
    {
        return SmsOutbox::query()->create([
            'phone' => $phone,
            'message' => $this->renderOtpMessage($code, $locale),
            'purpose' => $purpose,
            'status' => 'pending',
            'attempts' => 0,
            'expires_at' => now()->addMinutes(\App\Models\OtpCode::TTL_MINUTES),
        ]);
    }

    public function isOtpGatewayEnabled(): bool
    {
        $val = PlatformSetting::query()->where('key', 'gateway_otp_enabled')->value('value');

        return $val === null ? true : ((string) $val === '1');
    }

    public function isMfsAutoVerifyEnabled(): bool
    {
        $val = PlatformSetting::query()->where('key', 'gateway_mfs_enabled')->value('value');

        return $val === null ? true : ((string) $val === '1');
    }

    /**
     * @return array<string, mixed>
     */
    public function heartbeatInfo(): array
    {
        $keys = [
            'gateway_otp_enabled',
            'gateway_mfs_enabled',
            'gateway_last_heartbeat_at',
            'gateway_device_name',
            'gateway_battery_pct',
            'gateway_is_charging',
            'gateway_sim1_balance',
            'gateway_sim2_balance',
            'gateway_sim1_enabled',
            'gateway_sim2_enabled',
            'gateway_low_balance_threshold',
        ];

        $stored = PlatformSetting::query()->whereIn('key', $keys)->pluck('value', 'key');
        $lastHeartbeat = isset($stored['gateway_last_heartbeat_at'])
            ? \Illuminate\Support\Carbon::parse((string) $stored['gateway_last_heartbeat_at'])
            : null;

        $isOnline = $lastHeartbeat !== null && $lastHeartbeat->gt(now()->subMinutes(5));
        $threshold = (int) ($stored['gateway_low_balance_threshold'] ?? 50);
        $sim1Bal = isset($stored['gateway_sim1_balance']) ? (int) $stored['gateway_sim1_balance'] : null;
        $sim2Bal = isset($stored['gateway_sim2_balance']) ? (int) $stored['gateway_sim2_balance'] : null;

        return [
            'otp_enabled' => ($stored['gateway_otp_enabled'] ?? '1') === '1',
            'mfs_enabled' => ($stored['gateway_mfs_enabled'] ?? '1') === '1',
            'is_online' => $isOnline,
            'last_heartbeat_at' => $lastHeartbeat?->toIso8601String(),
            'last_heartbeat_human' => $lastHeartbeat?->diffForHumans() ?? 'Never connected',
            'device_name' => (string) ($stored['gateway_device_name'] ?? 'Not paired yet'),
            'battery_pct' => isset($stored['gateway_battery_pct']) ? (int) $stored['gateway_battery_pct'] : null,
            'is_charging' => ($stored['gateway_is_charging'] ?? '0') === '1',
            'sim1_balance' => $sim1Bal,
            'sim2_balance' => $sim2Bal,
            'sim1_enabled' => ($stored['gateway_sim1_enabled'] ?? '1') === '1',
            'sim2_enabled' => ($stored['gateway_sim2_enabled'] ?? '0') === '1',
            'low_balance_threshold' => $threshold,
            'low_balance_warning' => ($sim1Bal !== null && ($stored['gateway_sim1_enabled'] ?? '1') === '1' && $sim1Bal <= $threshold)
                || ($sim2Bal !== null && ($stored['gateway_sim2_enabled'] ?? '0') === '1' && $sim2Bal <= $threshold),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function recordHeartbeat(array $data): array
    {
        $updates = [
            'gateway_last_heartbeat_at' => now()->toIso8601String(),
            'gateway_device_name' => trim((string) ($data['device_name'] ?? 'Android Gateway')),
        ];

        if (isset($data['battery_pct'])) {
            $updates['gateway_battery_pct'] = (string) max(0, min(100, (int) $data['battery_pct']));
        }
        if (array_key_exists('is_charging', $data)) {
            $updates['gateway_is_charging'] = $data['is_charging'] ? '1' : '0';
        }
        if (array_key_exists('sim1_balance', $data) && $data['sim1_balance'] !== null) {
            $updates['gateway_sim1_balance'] = (string) max(0, (int) $data['sim1_balance']);
        }
        if (array_key_exists('sim2_balance', $data) && $data['sim2_balance'] !== null) {
            $updates['gateway_sim2_balance'] = (string) max(0, (int) $data['sim2_balance']);
        }
        if (array_key_exists('sim1_enabled', $data)) {
            $updates['gateway_sim1_enabled'] = $data['sim1_enabled'] ? '1' : '0';
        }
        if (array_key_exists('sim2_enabled', $data)) {
            $updates['gateway_sim2_enabled'] = $data['sim2_enabled'] ? '1' : '0';
        }
        if (isset($data['low_balance_threshold'])) {
            $updates['gateway_low_balance_threshold'] = (string) max(1, (int) $data['low_balance_threshold']);
        }

        foreach ($updates as $key => $val) {
            PlatformSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $val, 'group' => 'gateway']
            );
        }

        return $this->heartbeatInfo();
    }

    /**
     * Claim pending SMS messages for delivery:
     * - OTPs (priority=10) & Individual Admin SMS (priority=5) ALWAYS jump ahead of Bulk Broadcasts (priority=1).
     * - Respects scheduled_at, paused/cancelled campaigns, BD quiet hours (22:00-08:00 Asia/Dhaka), and phone's broadcast toggle.
     *
     * @return Collection<int, SmsOutbox>
     */
    public function claimPendingSms(int $limit = 5, ?string $device = null, bool $includeBroadcast = true): Collection
    {
        if (! $this->isOtpGatewayEnabled()) {
            return new Collection;
        }

        $dhakaHour = (int) now('Asia/Dhaka')->format('G');
        $isQuietHours = $dhakaHour >= 22 || $dhakaHour < 8;

        return DB::transaction(function () use ($limit, $device, $includeBroadcast, $isQuietHours): Collection {
            // 1. Expire any pending/processing SMS whose TTL has passed — never send stale OTPs.
            SmsOutbox::query()
                ->whereIn('status', ['pending', 'processing'])
                ->whereNotNull('expires_at')
                ->where('expires_at', '<=', now())
                ->update(['status' => 'expired']);

            // 2. Reclaim stuck processing rows older than 90s (e.g. phone rebooted mid-send).
            SmsOutbox::query()
                ->where('status', 'processing')
                ->where('claimed_at', '<=', now()->subSeconds(self::STUCK_PROCESSING_SECONDS))
                ->where('attempts', '<', self::MAX_SEND_ATTEMPTS)
                ->update(['status' => 'pending', 'claimed_at' => null]);

            // 3. Lock and claim next pending messages ordered by priority DESC, id ASC.
            $query = SmsOutbox::query()
                ->where('status', 'pending')
                ->where('attempts', '<', self::MAX_SEND_ATTEMPTS)
                ->where(function ($q): void {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->where(function ($q): void {
                    $q->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now());
                });

            if (! $includeBroadcast) {
                $query->where('priority', '>', SmsOutbox::PRIORITY_BROADCAST);
            }

            // Exclude rows belonging to paused or cancelled campaigns (and quiet-hours broadcasts at night)
            $query->where(function ($q) use ($isQuietHours): void {
                $q->whereNull('campaign_id')
                    ->orWhereHas('campaign', function ($cq) use ($isQuietHours): void {
                        $cq->whereIn('status', [SmsCampaign::STATUS_QUEUED, SmsCampaign::STATUS_SENDING]);
                        if ($isQuietHours) {
                            $cq->where('respect_quiet_hours', false);
                        }
                    });
            });

            $rows = $query
                ->orderByDesc('priority')
                ->orderBy('id')
                ->limit(max(1, min(10, $limit)))
                ->lockForUpdate()
                ->get();

            foreach ($rows as $row) {
                $row->forceFill([
                    'status' => 'processing',
                    'attempts' => $row->attempts + 1,
                    'claimed_at' => now(),
                    'gateway_device' => $device ?: $row->gateway_device,
                ])->save();

                if ($row->campaign_id !== null) {
                    SmsCampaign::query()
                        ->whereKey($row->campaign_id)
                        ->where('status', SmsCampaign::STATUS_QUEUED)
                        ->update(['status' => SmsCampaign::STATUS_SENDING]);
                }
            }

            return $rows;
        });
    }

    public function markSmsStatus(
        SmsOutbox $sms,
        string $status,
        ?int $simSlot = null,
        ?string $errorMessage = null,
        ?string $device = null,
    ): SmsOutbox {
        $updates = [
            'status' => $status,
            'sim_slot' => $simSlot ?? $sms->sim_slot,
            'gateway_device' => $device ?: $sms->gateway_device,
            'error_message' => $status === 'failed' ? mb_substr((string) $errorMessage, 0, 500) : null,
        ];

        if ($status === 'sent') {
            $updates['sent_at'] = now();
        }

        $sms->forceFill($updates)->save();

        if ($sms->campaign_id !== null) {
            $campaign = SmsCampaign::query()->find($sms->campaign_id);
            if ($campaign !== null && in_array($campaign->status, [SmsCampaign::STATUS_QUEUED, SmsCampaign::STATUS_SENDING], true)) {
                $remainingSms = $campaign->messages()->whereIn('status', ['pending', 'processing'])->count();
                $emailsDone = ($campaign->email_sent_count + $campaign->email_failed_count) >= $campaign->total_email_recipients;
                if ($remainingSms === 0 && $emailsDone) {
                    $campaign->forceFill(['status' => SmsCampaign::STATUS_COMPLETED])->save();
                }
            }
        }

        return $sms->fresh();
    }

    /**
     * Ingest an official bKash/Nagad SMS from the gateway phone and auto-verify matching pending payment.
     *
     * @param  array<string, mixed>  $payload
     * @return array{log: MfsSmsLog, status: string, matched_payment_id: ?int}
     */
    public function ingestMfsSms(array $payload, ?string $ip = null, ?string $userAgent = null): array
    {
        $senderAddress = trim((string) ($payload['sender_address'] ?? ''));
        $allowedSenders = array_map('strtolower', (array) config('learnvow.gateway.allowed_senders', ['bKash', 'NAGAD']));

        if (! in_array(strtolower($senderAddress), $allowedSenders, true)) {
            throw new \InvalidArgumentException("Untrusted SMS sender address: {$senderAddress}");
        }

        $provider = strtolower(trim((string) $payload['provider']));
        $trxId = strtoupper(trim((string) $payload['trx_id']));
        $amountPoisha = (int) $payload['amount_poisha'];
        $senderNumber = isset($payload['sender_number']) ? trim((string) $payload['sender_number']) : null;
        $rawBody = trim((string) $payload['raw_body']);
        $receivedAt = ! empty($payload['received_at'])
            ? \Illuminate\Support\Carbon::parse((string) $payload['received_at'])
            : now();

        // Deduplicate by unique trx_id (safe for inbox catch-up scans & retries).
        $existing = MfsSmsLog::query()->where('trx_id', $trxId)->first();
        if ($existing !== null) {
            return [
                'log' => $existing,
                'status' => 'duplicate',
                'matched_payment_id' => $existing->matched_payment_id,
            ];
        }

        $log = MfsSmsLog::query()->create([
            'provider' => $provider,
            'sender_address' => $senderAddress,
            'raw_body' => $rawBody,
            'trx_id' => $trxId,
            'amount_poisha' => $amountPoisha,
            'sender_number' => $senderNumber,
            'status' => 'unmatched',
            'received_at' => $receivedAt,
        ]);

        if (! $this->isMfsAutoVerifyEnabled()) {
            return ['log' => $log, 'status' => 'unmatched', 'matched_payment_id' => null];
        }

        $payment = Payment::query()
            ->where('method', 'manual')
            ->where('trx_id', $trxId)
            ->whereIn('status', ['submitted', 'pending'])
            ->first();

        if ($payment === null) {
            return ['log' => $log, 'status' => 'unmatched', 'matched_payment_id' => null];
        }

        return $this->attemptMatchAndApprove($log, $payment, $ip, $userAgent);
    }

    /**
     * Reverse auto-match: called right after a user submits a manual payment TrxID on the website/API.
     * If the bKash/Nagad SMS already arrived earlier in mfs_sms_logs, approve immediately!
     */
    public function tryAutoMatchSubmittedPayment(Payment $payment, ?string $ip = null, ?string $userAgent = null): ?Payment
    {
        if (! $this->isMfsAutoVerifyEnabled() || empty($payment->trx_id)) {
            return null;
        }

        $log = MfsSmsLog::query()
            ->where('trx_id', strtoupper(trim((string) $payment->trx_id)))
            ->where('status', 'unmatched')
            ->first();

        if ($log === null) {
            return null;
        }

        $result = $this->attemptMatchAndApprove($log, $payment, $ip, $userAgent);

        return $result['status'] === 'matched' ? $payment->fresh(['order', 'order.giftCode']) : null;
    }

    /**
     * @return array{log: MfsSmsLog, status: string, matched_payment_id: ?int}
     */
    private function attemptMatchAndApprove(MfsSmsLog $log, Payment $payment, ?string $ip, ?string $userAgent): array
    {
        $providerMatches = strtolower((string) $payment->provider) === strtolower((string) $log->provider);
        $amountMatches = (int) $payment->amount_poisha === (int) $log->amount_poisha
            && (int) ($payment->order?->total_poisha ?? $payment->amount_poisha) === (int) $log->amount_poisha;

        if (! $providerMatches || ! $amountMatches) {
            $log->forceFill([
                'status' => 'mismatch',
                'matched_payment_id' => $payment->id,
            ])->save();

            AuditLog::query()->create([
                'actor_id' => null,
                'action' => 'payment.sms_mismatch',
                'subject_type' => Payment::class,
                'subject_id' => $payment->id,
                'before' => ['expected_amount_poisha' => (int) $payment->amount_poisha, 'expected_provider' => $payment->provider],
                'after' => ['sms_amount_poisha' => (int) $log->amount_poisha, 'sms_provider' => $log->provider, 'trx_id' => $log->trx_id],
                'ip_address' => $ip,
                'user_agent' => $userAgent,
            ]);

            return ['log' => $log->fresh(), 'status' => 'mismatch', 'matched_payment_id' => $payment->id];
        }

        $approver = User::query()
            ->where('status', 'active')
            ->whereHas('roles', fn ($q) => $q->where('name', 'super-admin'))
            ->first()
            ?? User::query()
                ->where('status', 'active')
                ->whereHas('roles', fn ($q) => $q->where('name', 'admin'))
                ->first();

        if ($approver === null) {
            Log::warning('SMS Gateway matched payment but no active admin/super-admin approver found', ['trx_id' => $log->trx_id]);

            return ['log' => $log, 'status' => 'unmatched', 'matched_payment_id' => null];
        }

        try {
            $this->billing->approvePayment(
                payment: $payment,
                admin: $approver,
                note: "Auto-verified via LearnVow SMS Gateway ({$log->provider}, sender: ".($log->sender_number ?: 'N/A').')',
                ip: $ip,
                userAgent: $userAgent ?: 'LearnVow-SMS-Gateway',
            );

            $log->forceFill([
                'status' => 'matched',
                'matched_payment_id' => $payment->id,
            ])->save();

            return ['log' => $log->fresh(), 'status' => 'matched', 'matched_payment_id' => $payment->id];
        } catch (Throwable $e) {
            Log::error('SMS Gateway auto-approval failed', [
                'trx_id' => $log->trx_id,
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            return ['log' => $log, 'status' => 'unmatched', 'matched_payment_id' => null];
        }
    }
}
