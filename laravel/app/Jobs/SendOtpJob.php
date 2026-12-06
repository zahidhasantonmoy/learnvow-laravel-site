<?php

namespace App\Jobs;

use App\Services\SmsGatewayService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SendOtpJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly string $phone,
        public readonly string $code,
        public readonly string $purpose = 'auth',
        public readonly ?string $locale = null,
    ) {}

    public function handle(SmsGatewayService $gateway): void
    {
        $sms = $gateway->queueOtpSms(
            phone: $this->phone,
            code: $this->code,
            purpose: $this->purpose,
            locale: $this->locale,
        );

        Log::info('LearnVow OTP queued to sms_outbox', [
            'sms_outbox_id' => $sms->id,
            'phone' => $this->phone,
            'purpose' => $this->purpose,
            'code' => app()->isProduction() ? '[REDACTED]' : $this->code,
            'ttl_minutes' => \App\Models\OtpCode::TTL_MINUTES,
        ]);
    }
}
