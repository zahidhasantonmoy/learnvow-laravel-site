<?php

namespace App\Services;

use App\Jobs\SendBroadcastEmailJob;
use App\Models\Order;
use App\Models\SmsCampaign;
use App\Models\SmsOutbox;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class SmsBroadcastService
{
    public const AUDIENCE_SEGMENTS = [
        'all_verified_phones' => 'All Verified Phone Users (Active)',
        'all_with_phone' => 'All Active Users with Phone',
        'all_users_email' => 'All Active Users (SMS & Email)',
        'premium_subscribers' => 'LearnVow Premium Subscribers',
        'free_readers' => 'Free Plan Readers',
        'authors' => 'Approved Authors',
        'recent_buyers' => 'Paid Book Buyers',
        'custom_numbers' => 'Custom Phone / Email List',
    ];

    public const STARTER_TEMPLATES = [
        'new_book_bn' => [
            'label' => 'নতুন বই লঞ্চ (বাংলা + Spin-Tax)',
            'subject' => 'LearnVow-এ নতুন বই এসেছে!',
            'sms' => '{আসসালামু আলাইকুম|প্রিয়|হ্যালো} {name}, LearnVow-এ নতুন বই এসেছে। আজই পড়ে দেখুন!',
            'email' => "প্রিয় {name},\n\nLearnVow-এ নতুন বই যুক্ত হয়েছে। এখনই লগইন করে ফ্রি স্যাম্পল পড়ে দেখুন এবং আপনার পছন্দের বইটি সংগ্রহ করুন।\n\nশুভেচ্ছান্তে,\nLearnVow টিম",
        ],
        'premium_offer_bn' => [
            'label' => 'প্রিমিয়াম অফার (বাংলা)',
            'subject' => 'LearnVow Premium ৭ দিনের ফ্রি ট্রায়াল!',
            'sms' => '{হ্যালো|প্রিয়} {name}, LearnVow Premium-এ ৭ দিন ফ্রি ট্রায়াল চালু আছে। আনলিমিটেড বই পড়ুন!',
            'email' => "প্রিয় {name},\n\nমাত্র ৯৯ টাকা/মাসে LearnVow Premium-এ ৭ দিনের ফ্রি ট্রায়াল নিন এবং প্রিমিয়াম লাইব্রেরির সব বই পড়ুন।\n\nশুভেচ্ছান্তে,\nLearnVow টিম",
        ],
        'author_notice_en' => [
            'label' => 'Author Announcement (English)',
            'subject' => 'Important Update for LearnVow Authors',
            'sms' => '{Hello|Hi} {name}, please check your LearnVow Author Studio for a new update.',
            'email' => "Hello {name},\n\nThere is a new update waiting for you in your LearnVow Author Studio dashboard.\n\nBest regards,\nLearnVow Team",
        ],
        'maintenance_en' => [
            'label' => 'Maintenance / General Notice (English)',
            'subject' => 'LearnVow Service Notice',
            'sms' => '{Hi|Hello} {name}, LearnVow scheduled maintenance will run tonight for 15 minutes.',
            'email' => "Hello {name},\n\nLearnVow will undergo brief scheduled maintenance tonight (approx. 15 minutes) to improve speed and reading experience.\n\nThank you for reading with us!\nLearnVow Team",
        ],
    ];

    public function __construct(
        private readonly AdminOperationsService $audit,
    ) {}

    /**
     * Calculate exact GSM-7 vs Bangla Unicode (UCS-2) segment count + detect raw links.
     *
     * @return array{encoding:string,chars:int,segments:int,max_single:int,has_link:bool}
     */
    public function estimateSegments(string $message): array
    {
        $trimmed = trim($message);
        $chars = mb_strlen($trimmed, 'UTF-8');
        // Detect any non-ASCII character (e.g. Bangla Unicode) -> UCS-2 (70/67 chars per segment)
        $isUnicode = preg_match('/[^\x20-\x7E\r\n]/', $trimmed) === 1;
        $maxSingle = $isUnicode ? 70 : 160;
        $maxMulti = $isUnicode ? 67 : 153;

        $segments = 0;
        if ($chars > 0) {
            $segments = $chars <= $maxSingle ? 1 : (int) ceil($chars / $maxMulti);
        }

        $hasLink = preg_match('/(?:https?:\/\/|www\.|bit\.ly|tinyurl\.com)/i', $trimmed) === 1;

        return [
            'encoding' => $isUnicode ? 'Unicode (BN)' : 'GSM-7 (EN)',
            'chars' => $chars,
            'segments' => $segments,
            'max_single' => $maxSingle,
            'has_link' => $hasLink,
        ];
    }

    /**
     * Resolve {name} personalization and Spin-Tax {opt1|opt2|opt3} for carrier anti-spam uniqueness.
     */
    public function renderPersonalisedMessage(string $template, ?string $name = null): string
    {
        $firstName = trim((string) $name);
        if ($firstName !== '') {
            $parts = preg_split('/\s+/', $firstName);
            $firstName = $parts[0] ?? $firstName;
        }
        $fallback = preg_match('/[\x{0980}-\x{09FF}]/u', $template) === 1 ? 'পাঠক' : 'Reader';
        $resolved = str_replace(['{name}', '{{name}}'], $firstName !== '' ? $firstName : $fallback, $template);

        // Resolve Spin-Tax {option1|option2|option3}
        $resolved = (string) preg_replace_callback('/\{([^{}|]+(?:\|[^{}|]+)+)\}/u', static function (array $matches): string {
            $options = array_values(array_filter(array_map('trim', explode('|', $matches[1])), static fn (string $v): bool => $v !== ''));
            if ($options === []) {
                return '';
            }

            return $options[random_int(0, count($options) - 1)];
        }, $resolved);

        return trim(preg_replace('/[ \t]{2,}/', ' ', $resolved) ?? $resolved);
    }

    /**
     * Fast SQL COUNT(*) preview for Filament Livewire renders without hydrating the users table.
     *
     * @return array{sms:int,email:int,invalid:int,sample_names:list<string>}
     */
    public function countAudience(string $segment, ?string $customContacts = null, bool $withSamples = false): array
    {
        if ($segment === 'custom_numbers') {
            $resolved = $this->resolveAudience('custom_numbers', $customContacts);

            return [
                'sms' => $resolved['sms']->count(),
                'email' => $resolved['email']->count(),
                'invalid' => count($resolved['invalid']),
                'sample_names' => [],
            ];
        }

        $baseQuery = $this->segmentQuery($segment);
        $smsQuery = (clone $baseQuery)->whereNotNull('phone')->where('phone', '!=', '');
        $emailQuery = (clone $baseQuery)->whereNotNull('email')->where('email', '!=', '');

        $sampleNames = [];
        if ($withSamples) {
            $sampleNames = (clone $smsQuery)
                ->limit(3)
                ->pluck('name')
                ->map(static fn ($n): string => (string) ($n ?? ''))
                ->all();
        }

        return [
            'sms' => (clone $smsQuery)->distinct('phone')->count('phone'),
            'email' => (clone $emailQuery)->distinct('email')->count('email'),
            'invalid' => 0,
            'sample_names' => $sampleNames,
        ];
    }

    private function segmentQuery(string $segment)
    {
        $query = User::query()->whereNotIn('status', User::BLOCKED_STATUSES);

        match ($segment) {
            'all_verified_phones' => $query->whereNotNull('phone')->where('phone', '!=', '')->whereNotNull('phone_verified_at'),
            'all_with_phone' => $query->whereNotNull('phone')->where('phone', '!=', ''),
            'premium_subscribers' => $query->where('plan', 'premium'),
            'free_readers' => $query->where('plan', 'free'),
            'authors' => $query->whereHas('roles', fn ($q) => $q->where('name', 'author')),
            'recent_buyers' => $query->whereIn('id', Order::query()->where('status', 'paid')->select('user_id')),
            default => null, // all_users_email
        };

        return $query;
    }

    /**
     * Resolve deduplicated recipients for a segment.
     *
     * @return array{sms:Collection<int,array{phone:string,name:string}>,email:Collection<int,array{email:string,name:string}>,invalid:list<string>}
     */
    public function resolveAudience(string $segment, ?string $customContacts = null): array
    {
        $smsRecipients = collect();
        $emailRecipients = collect();
        $invalid = [];

        if ($segment === 'custom_numbers') {
            $tokens = preg_split('/[\r\n,;]+/', (string) $customContacts) ?: [];
            $seenPhones = [];
            $seenEmails = [];

            foreach ($tokens as $raw) {
                $token = trim($raw);
                if ($token === '') {
                    continue;
                }

                if (filter_var($token, FILTER_VALIDATE_EMAIL)) {
                    $lower = strtolower($token);
                    if (! isset($seenEmails[$lower])) {
                        $seenEmails[$lower] = true;
                        $emailRecipients->push(['email' => $lower, 'name' => '']);
                    }

                    continue;
                }

                try {
                    $normalized = PhoneNormalizer::normalize($token);
                    if (! isset($seenPhones[$normalized])) {
                        $seenPhones[$normalized] = true;
                        $smsRecipients->push(['phone' => $normalized, 'name' => '']);
                    }
                } catch (Throwable) {
                    $invalid[] = $token;
                }
            }

            return [
                'sms' => $smsRecipients,
                'email' => $emailRecipients,
                'invalid' => $invalid,
            ];
        }

        $query = $this->segmentQuery($segment)
            ->select(['id', 'name', 'phone', 'email', 'phone_verified_at', 'plan']);

        $seenPhones = [];
        $seenEmails = [];

        foreach ($query->cursor() as $user) {
            $name = (string) ($user->name ?? '');

            if (! empty($user->phone)) {
                try {
                    $normalized = PhoneNormalizer::normalize((string) $user->phone);
                    if (! isset($seenPhones[$normalized])) {
                        $seenPhones[$normalized] = true;
                        $smsRecipients->push(['phone' => $normalized, 'name' => $name]);
                    }
                } catch (Throwable) {
                    // Skip malformed legacy phone
                }
            }

            if (! empty($user->email) && filter_var($user->email, FILTER_VALIDATE_EMAIL)) {
                $lower = strtolower((string) $user->email);
                if (! isset($seenEmails[$lower])) {
                    $seenEmails[$lower] = true;
                    $emailRecipients->push(['email' => $lower, 'name' => $name]);
                }
            }
        }

        return [
            'sms' => $smsRecipients,
            'email' => $emailRecipients,
            'invalid' => $invalid,
        ];
    }

    /**
     * Send an individual notification (SMS, Email, or Both) immediately at Priority 5 (above broadcasts).
     *
     * @return array{sms:?SmsOutbox,email_queued:bool}
     */
    public function sendIndividual(
        User $actor,
        string $channel,
        ?string $phone,
        ?string $email,
        string $message,
        ?string $emailSubject = null,
        ?string $emailBody = null,
        ?string $recipientName = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): array {
        $smsRow = null;
        $emailQueued = false;

        if (in_array($channel, ['sms', 'both'], true)) {
            $normalized = PhoneNormalizer::normalize((string) $phone);
            $rendered = $this->renderPersonalisedMessage($message, $recipientName);

            $smsRow = SmsOutbox::query()->create([
                'phone' => $normalized,
                'message' => $rendered,
                'purpose' => 'admin_individual',
                'priority' => SmsOutbox::PRIORITY_INDIVIDUAL,
                'status' => 'pending',
                'attempts' => 0,
                'expires_at' => now()->addHours(24),
            ]);
        }

        if (in_array($channel, ['email', 'both'], true) && ! empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $subject = trim((string) ($emailSubject ?: 'Notification from LearnVow'));
            $renderedBody = $this->renderPersonalisedMessage($emailBody ?: $message, $recipientName);

            SendBroadcastEmailJob::dispatch(
                email: strtolower(trim($email)),
                subjectLine: $subject,
                bodyText: $renderedBody,
                recipientName: $recipientName,
                campaignId: null,
            );
            $emailQueued = true;
        }

        $this->audit->recordAudit(
            action: 'sms.individual_sent',
            subject: $smsRow,
            actor: $actor,
            before: null,
            after: [
                'channel' => $channel,
                'phone' => $smsRow?->phone,
                'email' => $emailQueued ? strtolower(trim((string) $email)) : null,
                'sms_outbox_id' => $smsRow?->id,
            ],
            ip: $ip,
            userAgent: $userAgent,
        );

        return [
            'sms' => $smsRow,
            'email_queued' => $emailQueued,
        ];
    }

    /**
     * Launch a bulk broadcast campaign (SMS, Email, or Both) at Priority 1 (never blocks OTPs).
     */
    public function createBroadcastCampaign(
        User $actor,
        string $title,
        string $channel,
        string $segment,
        string $messageTemplate,
        ?string $emailSubject = null,
        ?string $emailBody = null,
        ?string $customContacts = null,
        ?CarbonInterface $scheduledAt = null,
        bool $respectQuietHours = true,
        ?string $ip = null,
        ?string $userAgent = null,
    ): SmsCampaign {
        $resolved = $this->resolveAudience($segment, $customContacts);
        $smsTargets = in_array($channel, ['sms', 'both'], true) ? $resolved['sms'] : collect();
        $emailTargets = in_array($channel, ['email', 'both'], true) ? $resolved['email'] : collect();

        if ($smsTargets->isEmpty() && $emailTargets->isEmpty()) {
            throw new \InvalidArgumentException('No eligible recipients found for the selected audience & channel.');
        }

        $stats = $this->estimateSegments($messageTemplate);
        $isFuture = $scheduledAt !== null && $scheduledAt->isFuture();

        $campaign = DB::transaction(function () use (
            $actor,
            $title,
            $channel,
            $segment,
            $messageTemplate,
            $emailSubject,
            $emailBody,
            $smsTargets,
            $emailTargets,
            $stats,
            $scheduledAt,
            $respectQuietHours,
            $isFuture
        ): SmsCampaign {
            $campaign = SmsCampaign::query()->create([
                'title' => trim($title),
                'type' => 'broadcast',
                'channel' => $channel,
                'audience_segment' => $segment,
                'email_subject' => $emailSubject ? trim($emailSubject) : null,
                'message_template' => trim($messageTemplate),
                'email_body' => $emailBody ? trim($emailBody) : null,
                'status' => $isFuture ? SmsCampaign::STATUS_QUEUED : SmsCampaign::STATUS_SENDING,
                'total_sms_recipients' => $smsTargets->count(),
                'total_email_recipients' => $emailTargets->count(),
                'estimated_segments_per_sms' => max(1, $stats['segments']),
                'scheduled_at' => $scheduledAt,
                'respect_quiet_hours' => $respectQuietHours,
                'created_by' => $actor->id,
            ]);

            if ($smsTargets->isNotEmpty()) {
                $now = now();
                $expiresAt = ($scheduledAt ? $scheduledAt->copy() : $now->copy())->addHours(48);
                $rows = [];

                foreach ($smsTargets as $target) {
                    $rows[] = [
                        'phone' => $target['phone'],
                        'message' => $this->renderPersonalisedMessage($messageTemplate, $target['name']),
                        'purpose' => 'admin_broadcast',
                        'priority' => SmsOutbox::PRIORITY_BROADCAST,
                        'campaign_id' => $campaign->id,
                        'status' => 'pending',
                        'attempts' => 0,
                        'expires_at' => $expiresAt,
                        'scheduled_at' => $scheduledAt,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    if (count($rows) >= 200) {
                        SmsOutbox::query()->insert($rows);
                        $rows = [];
                    }
                }

                if ($rows !== []) {
                    SmsOutbox::query()->insert($rows);
                }
            }

            return $campaign;
        });

        // Dispatch staggered Email jobs outside DB transaction (protects cPanel SMTP rate limits)
        if ($emailTargets->isNotEmpty()) {
            $subject = trim((string) ($emailSubject ?: $title));
            $baseDelay = ($scheduledAt !== null && $scheduledAt->isFuture()) ? $scheduledAt : now();
            $idx = 0;

            foreach ($emailTargets as $target) {
                $renderedBody = $this->renderPersonalisedMessage($emailBody ?: $messageTemplate, $target['name']);
                $job = SendBroadcastEmailJob::dispatch(
                    email: $target['email'],
                    subjectLine: $subject,
                    bodyText: $renderedBody,
                    recipientName: $target['name'] ?: null,
                    campaignId: $campaign->id,
                );

                // Stagger batches of 25 emails by 15s when scheduled or large
                $extraSeconds = intdiv($idx, 25) * 15;
                if ($isFuture || $extraSeconds > 0) {
                    $job->delay($baseDelay->copy()->addSeconds($extraSeconds));
                }
                $idx++;
            }
        }

        $this->audit->recordAudit(
            action: 'sms.campaign_created',
            subject: $campaign,
            actor: $actor,
            before: null,
            after: [
                'title' => $campaign->title,
                'channel' => $campaign->channel,
                'segment' => $campaign->audience_segment,
                'sms_recipients' => $campaign->total_sms_recipients,
                'email_recipients' => $campaign->total_email_recipients,
            ],
            ip: $ip,
            userAgent: $userAgent,
        );

        return $campaign;
    }

    public function pauseCampaign(User $actor, SmsCampaign $campaign, ?string $ip = null, ?string $userAgent = null): void
    {
        if (! in_array($campaign->status, [SmsCampaign::STATUS_QUEUED, SmsCampaign::STATUS_SENDING], true)) {
            return;
        }

        $before = ['status' => $campaign->status];
        $campaign->forceFill(['status' => SmsCampaign::STATUS_PAUSED])->save();

        $this->audit->recordAudit('sms.campaign_paused', $campaign, $actor, $before, ['status' => SmsCampaign::STATUS_PAUSED], $ip, $userAgent);
    }

    public function resumeCampaign(User $actor, SmsCampaign $campaign, ?string $ip = null, ?string $userAgent = null): void
    {
        if ($campaign->status !== SmsCampaign::STATUS_PAUSED) {
            return;
        }

        $before = ['status' => $campaign->status];
        $campaign->forceFill(['status' => SmsCampaign::STATUS_SENDING])->save();

        $this->audit->recordAudit('sms.campaign_resumed', $campaign, $actor, $before, ['status' => SmsCampaign::STATUS_SENDING], $ip, $userAgent);
    }

    public function cancelCampaign(User $actor, SmsCampaign $campaign, ?string $ip = null, ?string $userAgent = null): int
    {
        $before = ['status' => $campaign->status];
        $campaign->forceFill(['status' => SmsCampaign::STATUS_CANCELLED])->save();

        $cancelled = $campaign->messages()
            ->where('status', 'pending')
            ->update(['status' => 'cancelled']);

        $this->audit->recordAudit(
            'sms.campaign_cancelled',
            $campaign,
            $actor,
            $before,
            ['status' => SmsCampaign::STATUS_CANCELLED, 'cancelled_sms' => $cancelled],
            $ip,
            $userAgent,
        );

        return $cancelled;
    }

    public function retryFailedInCampaign(User $actor, SmsCampaign $campaign, ?string $ip = null, ?string $userAgent = null): int
    {
        $retried = $campaign->messages()
            ->whereIn('status', ['failed', 'expired'])
            ->update([
                'status' => 'pending',
                'attempts' => 0,
                'claimed_at' => null,
                'error_message' => null,
                'expires_at' => now()->addHours(24),
            ]);

        if ($retried > 0 && $campaign->status === SmsCampaign::STATUS_COMPLETED) {
            $campaign->forceFill(['status' => SmsCampaign::STATUS_SENDING])->save();
        }

        $this->audit->recordAudit(
            'sms.campaign_retried_failed',
            $campaign,
            $actor,
            null,
            ['retried_sms' => $retried],
            $ip,
            $userAgent,
        );

        return $retried;
    }
}
