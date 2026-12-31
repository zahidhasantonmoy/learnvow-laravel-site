<?php

namespace App\Services\Bot;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Config-gated Instagram Messaging & Comment Automation client.
 * Uses the same Meta Graph v22.0 endpoint once INSTAGRAM_BOT_ENABLED=true.
 */
class MetaInstagramClient
{
    private function baseUrl(): string
    {
        $version = trim((string) config('bot.meta.graph_version', 'v22.0'), '/');

        return "https://graph.facebook.com/{$version}";
    }

    private function accountId(): string
    {
        return trim((string) config('bot.instagram.account_id', ''));
    }

    private function token(): string
    {
        return (string) config('bot.instagram.access_token', '');
    }

    public function isConfigured(): bool
    {
        return (bool) config('bot.instagram.enabled', false)
            && $this->accountId() !== ''
            && $this->token() !== '';
    }

    public function sendText(string $igScopedUserId, string $text): bool
    {
        if (! $this->isConfigured() || $igScopedUserId === '' || trim($text) === '') {
            return false;
        }

        try {
            $resp = Http::timeout(12)->post(
                $this->baseUrl().'/me/messages?access_token='.urlencode($this->token()),
                [
                    'recipient' => ['id' => $igScopedUserId],
                    'message' => ['text' => mb_substr(trim($text), 0, 1000)],
                ]
            );

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('Instagram sendText failed', ['error' => $e->getMessage()]);

            return false;
        }
    }

    public function replyToComment(string $commentId, string $message): bool
    {
        if (! $this->isConfigured() || $commentId === '' || trim($message) === '') {
            return false;
        }

        try {
            $resp = Http::timeout(10)->post(
                $this->baseUrl()."/{$commentId}/replies?access_token=".urlencode($this->token()),
                ['message' => mb_substr(trim($message), 0, 2000)]
            );

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('Instagram replyToComment failed', ['error' => $e->getMessage()]);

            return false;
        }
    }

    public function sendPrivateReplyToComment(string $commentId, string $message): bool
    {
        if (! $this->isConfigured() || $commentId === '' || trim($message) === '') {
            return false;
        }

        try {
            $resp = Http::timeout(10)->post(
                $this->baseUrl()."/{$this->accountId()}/messages?access_token=".urlencode($this->token()),
                [
                    'recipient' => ['comment_id' => $commentId],
                    'message' => ['text' => mb_substr(trim($message), 0, 1000)],
                ]
            );

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('Instagram sendPrivateReply failed', ['error' => $e->getMessage()]);

            return false;
        }
    }
}
