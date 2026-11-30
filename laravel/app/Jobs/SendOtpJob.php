<?php

namespace App\Jobs;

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
    ) {}

    public function handle(): void
    {
        // Log driver at MVP; swap in Bangladesh SMS gateway provider without touching callers.
        Log::info('LearnVow OTP queued delivery', [
            'phone' => $this->phone,
            'purpose' => $this->purpose,
            'code' => app()->isProduction() ? '[REDACTED]' : $this->code,
            'ttl_minutes' => 5,
        ]);
    }
}
