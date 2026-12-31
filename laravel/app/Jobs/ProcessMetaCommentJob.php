<?php

namespace App\Jobs;

use App\Services\Bot\BotCommentModerationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessMetaCommentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 45;

    /**
     * @param  array{channel: string, post_id: string, comment_id: string, parent_comment_id?: ?string, sender_id?: ?string, sender_name?: ?string, message: string}  $payload
     */
    public function __construct(public readonly array $payload) {}

    public function handle(BotCommentModerationService $service): void
    {
        $service->process($this->payload);
    }
}
