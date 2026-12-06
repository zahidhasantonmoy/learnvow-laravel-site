<?php

namespace App\Jobs;

use App\Mail\AdminBroadcastMail;
use App\Models\SmsCampaign;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendBroadcastEmailJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(
        public readonly string $email,
        public readonly string $subjectLine,
        public readonly string $bodyText,
        public readonly ?string $recipientName = null,
        public readonly ?int $campaignId = null,
    ) {}

    public function handle(): void
    {
        if ($this->campaignId !== null) {
            $campaign = SmsCampaign::query()->find($this->campaignId);
            if ($campaign !== null && $campaign->status === SmsCampaign::STATUS_CANCELLED) {
                return;
            }
        }

        try {
            Mail::to($this->email)->send(new AdminBroadcastMail(
                subjectLine: $this->subjectLine,
                bodyText: $this->bodyText,
                recipientName: $this->recipientName,
            ));

            if ($this->campaignId !== null) {
                SmsCampaign::query()->whereKey($this->campaignId)->increment('email_sent_count');
                $this->refreshCampaignCompletion($this->campaignId);
            }
        } catch (Throwable $e) {
            Log::warning('Admin broadcast email failed', [
                'campaign_id' => $this->campaignId,
                'email' => $this->email,
                'error' => $e->getMessage(),
            ]);

            if ($this->campaignId !== null) {
                SmsCampaign::query()->whereKey($this->campaignId)->increment('email_failed_count');
                $this->refreshCampaignCompletion($this->campaignId);
            }
        }
    }

    private function refreshCampaignCompletion(int $campaignId): void
    {
        $campaign = SmsCampaign::query()->find($campaignId);
        if ($campaign === null || ! in_array($campaign->status, [SmsCampaign::STATUS_QUEUED, SmsCampaign::STATUS_SENDING], true)) {
            return;
        }

        $emailsDone = ($campaign->email_sent_count + $campaign->email_failed_count) >= $campaign->total_email_recipients;
        $pendingSms = $campaign->messages()->whereIn('status', ['pending', 'processing'])->count();

        if ($emailsDone && $pendingSms === 0) {
            $campaign->forceFill(['status' => SmsCampaign::STATUS_COMPLETED])->save();
        }
    }
}
