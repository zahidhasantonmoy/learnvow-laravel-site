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
     * Fetch Facebook user name & profile picture via Graph User Profile API.
     * Requires Business Asset User Profile Access permission. Never throws.
     *
     * @return array{name: ?string, first_name: ?string, profile_pic: ?string}|null
     */
    public function fetchUserProfile(string $psid): ?array
    {
        if (! $this->isConfigured() || $psid === '') {
            return null;
        }

        try {
            $resp = Http::timeout(8)->get($this->baseUrl()."/{$psid}", [
                'fields' => 'first_name,last_name,name,profile_pic',
                'access_token' => $this->pageAccessToken(),
            ]);

            if (! $resp->successful()) {
                return null;
            }

            $data = $resp->json();
            if (! is_array($data)) {
                return null;
            }

            $first = trim((string) ($data['first_name'] ?? ''));
            $last = trim((string) ($data['last_name'] ?? ''));
            $name = trim((string) ($data['name'] ?? trim("{$first} {$last}")));
            $pic = trim((string) ($data['profile_pic'] ?? ''));

            if ($name === '' && $pic === '') {
                return null;
            }

            return [
                'name' => $name !== '' ? $name : null,
                'first_name' => $first !== '' ? $first : ($name !== '' ? explode(' ', $name)[0] : null),
                'profile_pic' => ($pic !== '' && str_starts_with($pic, 'https://')) ? $pic : null,
            ];
        } catch (Throwable $e) {
            Log::debug('Messenger fetchUserProfile failed', ['psid' => $psid, 'error' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Fetch customer's real Facebook name and direct Meta Inbox thread link using
     * Page Conversations API (works with just `pages_messaging` scope!).
     *
     * @return array{name: ?string, thread_id: ?string, inbox_item_id: ?string, direct_inbox_url: ?string, fb_inbox_url: ?string}|null
     */
    public function fetchConversationThread(string $psid): ?array
    {
        $pageId = trim((string) config('bot.meta.page_id', '734990249697122'));
        if (! $this->isConfigured() || $psid === '' || $pageId === '') {
            return null;
        }

        try {
            $resp = Http::timeout(8)->get($this->baseUrl()."/{$pageId}/conversations", [
                'user_id' => $psid,
                'fields' => 'id,link,participants',
                'access_token' => $this->pageAccessToken(),
            ]);

            if (! $resp->successful()) {
                return null;
            }

            $thread = $resp->json('data.0');
            if (! is_array($thread)) {
                return null;
            }

            $threadId = trim((string) ($thread['id'] ?? '')) ?: null;
            $rawLink = trim((string) ($thread['link'] ?? ''));
            $inboxItemId = null;
            if ($rawLink !== '' && preg_match('#/inbox/(\d+)#', $rawLink, $m)) {
                $inboxItemId = $m[1];
            }

            $customerName = null;
            foreach ((array) ($thread['participants']['data'] ?? []) as $participant) {
                if (! is_array($participant)) {
                    continue;
                }
                $pid = (string) ($participant['id'] ?? '');
                if ($pid === $psid || ($pid !== '' && $pid !== $pageId)) {
                    $candidate = trim((string) ($participant['name'] ?? ''));
                    if ($candidate !== '') {
                        $customerName = $candidate;
                        break;
                    }
                }
            }

            $directInboxUrl = $inboxItemId !== null
                ? "https://business.facebook.com/latest/inbox/all?asset_id={$pageId}&selected_item_id={$inboxItemId}"
                : null;
            $fbInboxUrl = $rawLink !== ''
                ? (str_starts_with($rawLink, 'http') ? $rawLink : 'https://www.facebook.com'.$rawLink)
                : null;

            if ($customerName === null && $directInboxUrl === null && $fbInboxUrl === null) {
                return null;
            }

            return [
                'name' => $customerName,
                'thread_id' => $threadId,
                'inbox_item_id' => $inboxItemId,
                'direct_inbox_url' => $directInboxUrl,
                'fb_inbox_url' => $fbInboxUrl,
            ];
        } catch (Throwable $e) {
            Log::debug('Messenger fetchConversationThread failed', ['psid' => $psid, 'error' => $e->getMessage()]);

            return null;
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
     * Send an approved Meta POST_PURCHASE_UPDATE receipt/notification even beyond the 24h window.
     */
    public function sendPostPurchaseUpdate(string $psid, string $text): bool
    {
        if (! $this->isConfigured() || $psid === '' || trim($text) === '') {
            return false;
        }

        try {
            $resp = Http::timeout(12)->post($this->baseUrl().'/me/messages?access_token='.urlencode($this->pageAccessToken()), [
                'recipient' => ['id' => $psid],
                'messaging_type' => 'MESSAGE_TAG',
                'tag' => 'POST_PURCHASE_UPDATE',
                'message' => ['text' => mb_substr(trim($text), 0, 1900)],
            ]);

            if (! $resp->successful()) {
                Log::warning('Messenger POST_PURCHASE_UPDATE failed', [
                    'psid' => $psid,
                    'status' => $resp->status(),
                    'body' => mb_substr($resp->body(), 0, 400),
                ]);
            }

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('Messenger POST_PURCHASE_UPDATE exception', ['psid' => $psid, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Send a native Messenger Button Template (up to 3 persistent clickable buttons inside the bubble).
     * Automatically sends any overflow text first so Meta's 640-char Button Template limit is respected.
     *
     * @param  list<array{type: string, title: string, payload?: string, url?: string}>  $buttons
     */
    public function sendButtonTemplate(string $psid, string $text, array $buttons): bool
    {
        $cleanButtons = [];
        foreach (array_slice($buttons, 0, 3) as $btn) {
            $type = (string) ($btn['type'] ?? 'postback');
            $title = mb_substr(trim((string) ($btn['title'] ?? '')), 0, 20);
            if ($title === '') {
                continue;
            }
            if ($type === 'web_url' && ! empty($btn['url']) && str_starts_with((string) $btn['url'], 'https://')) {
                $cleanButtons[] = ['type' => 'web_url', 'url' => (string) $btn['url'], 'title' => $title];
            } elseif (! empty($btn['payload'])) {
                $cleanButtons[] = ['type' => 'postback', 'title' => $title, 'payload' => mb_substr((string) $btn['payload'], 0, 1000)];
            }
        }

        if ($cleanButtons === []) {
            return $this->sendText($psid, $text);
        }

        if (! $this->isConfigured()) {
            return false;
        }

        $cleanText = trim($text);
        if (mb_strlen($cleanText) > 580) {
            $this->sendText($psid, $cleanText);
            $templateText = 'নিচের অপশনগুলো থেকে বেছে নিন:';
        } else {
            $templateText = $cleanText;
        }

        try {
            $resp = Http::timeout(12)->post($this->baseUrl().'/me/messages?access_token='.urlencode($this->pageAccessToken()), [
                'recipient' => ['id' => $psid],
                'messaging_type' => 'RESPONSE',
                'message' => [
                    'attachment' => [
                        'type' => 'template',
                        'payload' => [
                            'template_type' => 'button',
                            'text' => $templateText,
                            'buttons' => $cleanButtons,
                        ],
                    ],
                ],
            ]);

            if (! $resp->successful()) {
                Log::warning('Messenger sendButtonTemplate error, falling back to text', [
                    'psid' => $psid,
                    'status' => $resp->status(),
                    'body' => mb_substr($resp->body(), 0, 400),
                ]);

                return $this->sendText($psid, $cleanText);
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('Messenger sendButtonTemplate exception', ['psid' => $psid, 'error' => $e->getMessage()]);

            return $this->sendText($psid, $cleanText);
        }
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
     * Send a Messenger Generic Template carousel for up to 5 books (up to 3 buttons per card).
     *
     * @param  list<array{title: string, subtitle: string, url: string, image_url?: ?string, buttons?: list<array<string, string>>}>  $books
     */
    public function sendBookCards(string $psid, array $books): bool
    {
        if (! $this->isConfigured() || $books === []) {
            return false;
        }

        $elements = [];
        foreach (array_slice($books, 0, 5) as $book) {
            $buttons = $book['buttons'] ?? [
                [
                    'type' => 'web_url',
                    'url' => $book['url'],
                    'title' => 'বই দেখুন',
                ],
            ];
            $el = [
                'title' => mb_substr($book['title'], 0, 80),
                'subtitle' => mb_substr($book['subtitle'], 0, 80),
                'buttons' => array_slice($buttons, 0, 3),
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
     * Configure Messenger Greeting, 4 Bangla Ice Breakers, and Persistent Menu.
     *
     * @return array{ok: bool, status: int, body: string}
     */
    public function configureMessengerProfile(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'status' => 0, 'body' => 'META_PAGE_ACCESS_TOKEN missing'];
        }

        $payload = [
            'get_started' => ['payload' => 'GET_STARTED'],
            'greeting' => [
                [
                    'locale' => 'default',
                    'text' => 'আসসালামু আলাইকুম! LearnVow-এ আপনাকে স্বাগতম। বই খোঁজা, ফ্রি ও প্রিমিয়াম প্ল্যান, অর্ডার বা পেমেন্ট সম্পর্কে যেকোনো প্রশ্ন করুন।',
                ],
            ],
            'ice_breakers' => [
                [
                    'call_to_actions' => [
                        ['question' => 'ফ্রি বই কীভাবে পড়ব?', 'payload' => 'ফ্রি বই কীভাবে পড়ব?'],
                        ['question' => 'LearnVow Premium এর দাম কত?', 'payload' => 'LearnVow Premium এর দাম কত?'],
                        ['question' => 'আমার অর্ডার / পেমেন্ট চেক করুন', 'payload' => 'আমার অর্ডার চেক করতে চাই'],
                        ['question' => 'মানুষের সাথে কথা বলতে চাই', 'payload' => 'মানুষের সাথে কথা বলতে চাই'],
                    ],
                    'locale' => 'default',
                ],
            ],
            'persistent_menu' => [
                [
                    'locale' => 'default',
                    'composer_input_disabled' => false,
                    'call_to_actions' => [
                        ['type' => 'web_url', 'title' => 'বই ব্রাউজ করুন', 'url' => 'https://vynixcore.top/bn/books'],
                        ['type' => 'postback', 'title' => 'অর্ডার চেক করুন', 'payload' => 'আমার অর্ডার চেক করতে চাই'],
                        ['type' => 'postback', 'title' => 'মানুষের সাথে কথা বলুন', 'payload' => 'মানুষের সাথে কথা বলতে চাই'],
                    ],
                ],
            ],
        ];

        try {
            $resp = Http::timeout(15)->post(
                $this->baseUrl().'/me/messenger_profile?access_token='.urlencode($this->pageAccessToken()),
                $payload
            );

            return [
                'ok' => $resp->successful(),
                'status' => $resp->status(),
                'body' => mb_substr($resp->body(), 0, 500),
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'status' => 0, 'body' => $e->getMessage()];
        }
    }

    /**
     * Conversation Routing / Handover Protocol: pass thread control to Meta Business Suite Page Inbox.
     */
    public function passThreadControlToInbox(string $psid, string $metadata = 'human_handoff'): bool
    {
        if (! (bool) config('bot.meta.use_handover_protocol', false)) {
            return true;
        }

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
        if (! (bool) config('bot.meta.use_handover_protocol', false)) {
            return true;
        }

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
