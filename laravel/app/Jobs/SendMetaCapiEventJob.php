<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\Bot\MetaConversionsApiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendMetaCapiEventJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    /**
     * @param  array<string, mixed>  $customData
     */
    public function __construct(
        public readonly string $eventName,
        public readonly ?int $userId,
        public readonly string $eventId,
        public readonly array $customData = [],
        public readonly ?string $sourceUrl = null,
    ) {}

    public function handle(MetaConversionsApiService $capi): void
    {
        $user = $this->userId ? User::query()->find($this->userId) : null;
        $capi->sendEvent($this->eventName, $user, $this->eventId, $this->customData, $this->sourceUrl);
    }
}
