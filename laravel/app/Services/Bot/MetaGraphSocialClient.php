<?php

namespace App\Services\Bot;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Official Meta Graph API client for Page/IG Comment Automation,
 * Auto-Hide Moderation, Private Replies (Comment-to-DM), and Auto-Publishing.
 */
class MetaGraphSocialClient
{
    private function baseUrl(): string
    {
        $version = trim((string) config('bot.meta.graph_version', 'v22.0'), '/');

        return "https://graph.facebook.com/{$version}";
    }

    private function pageId(): string
    {
        return trim((string) config('bot.meta.page_id', '734990249697122'));
    }

    private function token(): string
    {
        return (string) config('bot.meta.page_access_token', '');
    }

    public function isConfigured(): bool
    {
        return $this->pageId() !== '' && $this->token() !== '';
    }

    public function replyToComment(string $commentId, string $message): bool
    {
        if (! $this->isConfigured() || $commentId === '' || trim($message) === '') {
            return false;
        }

        try {
            $resp = Http::timeout(10)->post(
                $this->baseUrl()."/{$commentId}/comments?access_token=".urlencode($this->token()),
                ['message' => mb_substr(trim($message), 0, 2000)]
            );

            if (! $resp->successful()) {
                Log::warning('Meta replyToComment failed', [
                    'comment_id' => $commentId,
                    'status' => $resp->status(),
                    'body' => mb_substr($resp->body(), 0, 400),
                ]);
            }

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('Meta replyToComment exception', ['comment_id' => $commentId, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Official Meta Comment-to-DM (Private Reply).
     */
    public function sendPrivateReplyToComment(string $commentId, string $message): bool
    {
        if (! $this->isConfigured() || $commentId === '' || trim($message) === '') {
            return false;
        }

        try {
            $resp = Http::timeout(10)->post(
                $this->baseUrl()."/{$this->pageId()}/messages?access_token=".urlencode($this->token()),
                [
                    'recipient' => ['comment_id' => $commentId],
                    'message' => ['text' => mb_substr(trim($message), 0, 1900)],
                ]
            );

            if (! $resp->successful()) {
                Log::warning('Meta sendPrivateReplyToComment failed', [
                    'comment_id' => $commentId,
                    'status' => $resp->status(),
                    'body' => mb_substr($resp->body(), 0, 400),
                ]);
            }

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('Meta sendPrivateReplyToComment exception', ['comment_id' => $commentId, 'error' => $e->getMessage()]);

            return false;
        }
    }

    public function hideComment(string $commentId, bool $hide = true): bool
    {
        if (! $this->isConfigured() || $commentId === '') {
            return false;
        }

        try {
            $resp = Http::timeout(10)->post(
                $this->baseUrl()."/{$commentId}?access_token=".urlencode($this->token()),
                ['is_hidden' => $hide]
            );

            if (! $resp->successful()) {
                Log::warning('Meta hideComment failed', [
                    'comment_id' => $commentId,
                    'hide' => $hide,
                    'status' => $resp->status(),
                    'body' => mb_substr($resp->body(), 0, 400),
                ]);
            }

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('Meta hideComment exception', ['comment_id' => $commentId, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Fetch original post caption + permalink for posts published outside Laravel.
     *
     * @return array{message: ?string, permalink_url: ?string}|null
     */
    public function fetchPostMessage(string $postId): ?array
    {
        if (! $this->isConfigured() || $postId === '') {
            return null;
        }

        try {
            $resp = Http::timeout(8)->get($this->baseUrl()."/{$postId}", [
                'fields' => 'message,permalink_url',
                'access_token' => $this->token(),
            ]);

            if (! $resp->successful()) {
                return null;
            }

            return [
                'message' => $resp->json('message'),
                'permalink_url' => $resp->json('permalink_url'),
            ];
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Publish a photo post (book cover + caption) to LearnVow Facebook Page.
     *
     * @return array{ok: bool, post_id: ?string, post_url: ?string, error: ?string}
     */
    public function publishPhotoPost(string $imageUrl, string $caption): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'post_id' => null, 'post_url' => null, 'error' => 'Meta Page token missing'];
        }

        try {
            $resp = Http::timeout(20)->post(
                $this->baseUrl()."/{$this->pageId()}/photos?access_token=".urlencode($this->token()),
                [
                    'url' => $imageUrl,
                    'caption' => mb_substr(trim($caption), 0, 2200),
                    'published' => true,
                ]
            );

            if (! $resp->successful()) {
                return [
                    'ok' => false,
                    'post_id' => null,
                    'post_url' => null,
                    'error' => mb_substr($resp->body(), 0, 300),
                ];
            }

            $postId = (string) ($resp->json('post_id') ?: $resp->json('id') ?: '');
            $postUrl = $postId !== '' ? "https://www.facebook.com/{$postId}" : null;

            return ['ok' => true, 'post_id' => $postId !== '' ? $postId : null, 'post_url' => $postUrl, 'error' => null];
        } catch (Throwable $e) {
            return ['ok' => false, 'post_id' => null, 'post_url' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * Publish a text/link feed post to LearnVow Facebook Page.
     *
     * @return array{ok: bool, post_id: ?string, post_url: ?string, error: ?string}
     */
    public function publishFeedPost(string $message, ?string $link = null): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'post_id' => null, 'post_url' => null, 'error' => 'Meta Page token missing'];
        }

        $payload = ['message' => mb_substr(trim($message), 0, 2200)];
        if ($link !== null && str_starts_with($link, 'https://')) {
            $payload['link'] = $link;
        }

        try {
            $resp = Http::timeout(20)->post(
                $this->baseUrl()."/{$this->pageId()}/feed?access_token=".urlencode($this->token()),
                $payload
            );

            if (! $resp->successful()) {
                return [
                    'ok' => false,
                    'post_id' => null,
                    'post_url' => null,
                    'error' => mb_substr($resp->body(), 0, 300),
                ];
            }

            $postId = (string) ($resp->json('id') ?: '');
            $postUrl = $postId !== '' ? "https://www.facebook.com/{$postId}" : null;

            return ['ok' => true, 'post_id' => $postId !== '' ? $postId : null, 'post_url' => $postUrl, 'error' => null];
        } catch (Throwable $e) {
            return ['ok' => false, 'post_id' => null, 'post_url' => null, 'error' => $e->getMessage()];
        }
    }
}
