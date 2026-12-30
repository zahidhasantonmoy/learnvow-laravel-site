<?php

namespace App\Jobs;

use App\Services\Bot\BotOrchestratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessBotMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 60;

    public function __construct(
        public readonly int $conversationId,
        public readonly int $incomingMessageId,
    ) {}

    public function handle(BotOrchestratorService $orchestrator): void
    {
        $orchestrator->handleIncomingMessage($this->conversationId, $this->incomingMessageId);
    }
}
