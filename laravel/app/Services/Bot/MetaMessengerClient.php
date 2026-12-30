<?php

namespace App\Services\Bot;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class MetaMessengerClient
{
    private function baseUrl(): string
    {
        $version = trim((string) config('bot.meta.graph_version', 'v22.0'), '/');

        return "https://graph.facebook.com/{$version}";
    }

    private function pageAccessToken(): string
    {
        return (string) config('bot.meta.page_access_token', '');
    }

    public function isConfigured(): bool
    {
        return $this->pageAccessToken() !== '';
    }

    public function sendSenderAction(string $psid, string $action = 'typing_on'): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        try {
            $resp = Http::timeout(8)->post($this->baseUrl().'/me/messages?access_token='.urlencode($this->pageAccessToken()), [
                'recipient' => ['id' => $psid],
                'sender_action' => $action,
            ]);

            return $resp->successful();
        } catch (Throwable $e) {
            Log::debug('Messenger sender_action failed', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Send plain text (auto-chunked to respect Messenger's 2,000 character cap).
     *
     * @param  list<array{title: string, payload: string}>  $quickReplies
     */
    public function sendText(string $psid, string $text, array $quickReplies = []): bool
    {
        $chunks = $this->splitText($text, 1900);
        if ($chunks === []) {
            return false;
        }

        if (! $this->isConfigured()) {
            Log::info('Messenger sendText skipped (token missing)', ['psid' => $psid, 'preview' => mb_substr($text, 0, 100)]);

            return false;
        }

        $allOk = true;
        $lastIdx = count($chunks) - 1;

        foreach ($chunks as $idx => $chunk) {
            $message = ['text' => $chunk];

            if ($idx === $lastIdx && $quickReplies !== []) {
                $message['quick_replies'] = array_map(fn (array $qr): array => [
                    'content_type' => 'text',
                    'title' => mb_substr($qr['title'], 0, 20),
                    'payload' => mb_substr($qr['payload'], 0, 1000),
                ], array_slice($quickReplies, 0, 11));
            }

            try {
                $resp = Http::timeout(12)->post($this->baseUrl().'/me/messages?access_token='.urlencode($this->pageAccessToken()), [
                    'recipient' => ['id' => $psid],
                    'messaging_type' => 'RESPONSE',
                    'message' => $message,
                ]);

                if (! $resp->successful()) {
                    $allOk = false;
                    Log::warning('Messenger sendText API error', [
                        'psid' => $psid,
                        'status' => $resp->status(),
                        'body' => mb_substr($resp->body(), 0, 500),
                    ]);
                }
            } catch (Throwable $e) {
                $allOk = false;
                Log::warning('Messenger sendText exception', ['psid' => $psid, 'error' => $e->getMessage()]);
            }
        }

        return $allOk;
    }

    /**
     * Send an HTTPS image attachment (e.g., live book cover confirmation from vynixcore.top).
     */
    public function sendImage(string $psid, string $imageUrl): bool
    {
        if (! $this->isConfigured() || ! str_starts_with($imageUrl, 'https://')) {
            return false;
        }

        try {
            $resp = Http::timeout(12)->post($this->baseUrl().'/me/messages?access_token='.urlencode($this->pageAccessToken()), [
                'recipient' => ['id' => $psid],
                'messaging_type' => 'RESPONSE',
                'message' => [
                    'attachment' => [
                        'type' => 'image',
                        'payload' => [
                            'url' => $imageUrl,
                            'is_reusable' => true,
                        ],
                    ],
                ],
            ]);

            if (! $resp->successful()) {
                Log::warning('Messenger sendImage API error', [
                    'psid' => $psid,
                    'status' => $resp->status(),
                    'body' => mb_substr($resp->body(), 0, 400),
                ]);
            }

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('Messenger sendImage exception', ['psid' => $psid, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Send a Messenger Generic Template carousel for up to 5 books.
     *
     * @param  list<array{title: string, subtitle: string, url: string, image_url?: ?string}>  $books
     */
    public function sendBookCards(string $psid, array $books): bool
    {
        if (! $this->isConfigured() || $books === []) {
            return false;
        }

        $elements = [];
        foreach (array_slice($books, 0, 5) as $book) {
            $el = [
                'title' => mb_substr($book['title'], 0, 80),
                'subtitle' => mb_substr($book['subtitle'], 0, 80),
                'buttons' => [
                    [
                        'type' => 'web_url',
                        'url' => $book['url'],
                        'title' => 'বই দেখুন / Open',
                    ],
                ],
            ];
            if (! empty($book['image_url']) && str_starts_with($book['image_url'], 'https://')) {
                $el['image_url'] = $book['image_url'];
            }
            $elements[] = $el;
        }

        try {
            $resp = Http::timeout(12)->post($this->baseUrl().'/me/messages?access_token='.urlencode($this->pageAccessToken()), [
                'recipient' => ['id' => $psid],
                'messaging_type' => 'RESPONSE',
                'message' => [
                    'attachment' => [
                        'type' => 'template',
                        'payload' => [
                            'template_type' => 'generic',
                            'elements' => $elements,
                        ],
                    ],
                ],
            ]);

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('Messenger sendBookCards failed', ['psid' => $psid, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Conversation Routing / Handover Protocol: pass thread control to Meta Business Suite Page Inbox.
     */
    public function passThreadControlToInbox(string $psid, string $metadata = 'human_handoff'): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $targetAppId = (string) config('bot.meta.page_inbox_app_id', '263902037430900');

        try {
            $resp = Http::timeout(10)->post($this->baseUrl().'/me/pass_thread_control?access_token='.urlencode($this->pageAccessToken()), [
                'recipient' => ['id' => $psid],
                'target_app_id' => $targetAppId,
                'metadata' => mb_substr($metadata, 0, 200),
            ]);

            if (! $resp->successful()) {
                Log::warning('Messenger pass_thread_control failed', [
                    'psid' => $psid,
                    'status' => $resp->status(),
                    'body' => mb_substr($resp->body(), 0, 400),
                ]);
            }

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('Messenger pass_thread_control exception', ['psid' => $psid, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Reclaim thread control when an admin clicks "Resume Bot".
     */
    public function takeThreadControl(string $psid, string $metadata = 'bot_resumed'): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        try {
            $resp = Http::timeout(10)->post($this->baseUrl().'/me/take_thread_control?access_token='.urlencode($this->pageAccessToken()), [
                'recipient' => ['id' => $psid],
                'metadata' => mb_substr($metadata, 0, 200),
            ]);

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('Messenger take_thread_control exception', ['psid' => $psid, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * @return list<string>
     */
    public function splitText(string $text, int $maxLength = 1900): array
    {
        $clean = trim($text);
        if ($clean === '') {
            return [];
        }

        $chunks = [];
        while (mb_strlen($clean) > $maxLength) {
            $slice = mb_substr($clean, 0, $maxLength);
            $breakAt = max(
                mb_strrpos($slice, "\n\n") ?: 0,
                mb_strrpos($slice, "\n") ?: 0,
                mb_strrpos($slice, ' ') ?: 0
            );
            if ($breakAt < intdiv($maxLength, 2)) {
                $breakAt = $maxLength;
            }
            $chunks[] = trim(mb_substr($clean, 0, $breakAt));
            $clean = trim(mb_substr($clean, $breakAt));
        }

        if ($clean !== '') {
            $chunks[] = $clean;
        }

        return $chunks;
    }
}
