<?php

namespace App\Jobs;

use App\Models\OfflineDownload;
use App\Services\WatermarkService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateWatermarkedEpubJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(
        public readonly int $offlineDownloadId,
        public readonly ?string $ip = null,
        public readonly ?string $userAgent = null,
    ) {}

    public function handle(WatermarkService $watermarks): void
    {
        $grant = OfflineDownload::query()->find($this->offlineDownloadId);

        if ($grant === null || $grant->isRevoked() || $grant->status === 'ready') {
            return;
        }

        $watermarks->generateForGrant($grant, $this->ip, $this->userAgent);
    }
}
