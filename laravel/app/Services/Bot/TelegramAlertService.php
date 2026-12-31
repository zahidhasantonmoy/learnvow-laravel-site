<?php

namespace App\Services\Bot;

use App\Models\Book;
use App\Models\BotConversation;
use App\Models\MetaCommentLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Real-time owner alerts & 2-way interactive controls via Telegram Bot (@Learnvowagentbot).
 * Supports sendPhoto (customer Facebook avatar) with automatic fallback to sendMessage.
 */
class TelegramAlertService
{
    public function isConfigured(): bool
    {
        return (bool) config('bot.telegram.enabled', true)
            && (string) config('bot.telegram.bot_token', '') !== ''
            && (string) config('bot.telegram.owner_chat_id', '') !== '';
    }

    public function sendHtml(string $html, array $inlineKeyboard = [], ?string $chatId = null): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $token = (string) config('bot.telegram.bot_token');
        $target = $chatId ?: (string) config('bot.telegram.owner_chat_id');

        $payload = [
            'chat_id' => $target,
            'text' => mb_substr($html, 0, 4000),
            'parse_mode' => 'HTML',
            'disable_web_page_preview' => true,
        ];

        if ($inlineKeyboard !== []) {
            $payload['reply_markup'] = ['inline_keyboard' => $inlineKeyboard];
        }

        try {
            $resp = Http::timeout(8)->post("https://api.telegram.org/bot{$token}/sendMessage", $payload);
            if (! $resp->successful()) {
                Log::warning('Telegram sendMessage failed', [
                    'status' => $resp->status(),
                    'body' => mb_substr($resp->body(), 0, 300),
                ]);
            }

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('Telegram sendMessage exception', ['error' => $e->getMessage()]);

            return false;
        }
    }

    /**
     * Send photo alert with customer's Facebook profile pic; falls back to sendHtml cleanly.
     */
    public function sendPhotoAlert(?string $photoUrl, string $html, array $inlineKeyboard = [], ?string $chatId = null): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        if ($photoUrl === null || ! str_starts_with($photoUrl, 'https://') || mb_strlen(strip_tags($html)) > 950) {
            return $this->sendHtml($html, $inlineKeyboard, $chatId);
        }

        $token = (string) config('bot.telegram.bot_token');
        $target = $chatId ?: (string) config('bot.telegram.owner_chat_id');

        $payload = [
            'chat_id' => $target,
            'photo' => $photoUrl,
            'caption' => $html,
            'parse_mode' => 'HTML',
        ];
        if ($inlineKeyboard !== []) {
            $payload['reply_markup'] = ['inline_keyboard' => $inlineKeyboard];
        }

        try {
            $resp = Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendPhoto", $payload);
            if ($resp->successful()) {
                return true;
            }
        } catch (Throwable) {
        }

        return $this->sendHtml($html, $inlineKeyboard, $chatId);
    }

    /**
     * Forward customer's voice note audio clip directly to owner on Telegram.
     */
    public function sendAudioAttachment(string $base64Data, string $mimeType, string $caption, array $inlineKeyboard = [], ?string $chatId = null): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $binary = base64_decode($base64Data, true);
        if ($binary === false || $binary === '') {
            return false;
        }

        $ext = match (true) {
            str_contains($mimeType, 'ogg') => 'ogg',
            str_contains($mimeType, 'mpeg'), str_contains($mimeType, 'mp3') => 'mp3',
            str_contains($mimeType, 'wav') => 'wav',
            str_contains($mimeType, 'aac') => 'aac',
            default => 'm4a',
        };

        $token = (string) config('bot.telegram.bot_token');
        $target = $chatId ?: (string) config('bot.telegram.owner_chat_id');

        $payload = [
            'chat_id' => $target,
            'caption' => mb_substr($caption, 0, 950),
            'parse_mode' => 'HTML',
        ];
        if ($inlineKeyboard !== []) {
            $payload['reply_markup'] = json_encode(['inline_keyboard' => $inlineKeyboard]);
        }

        try {
            $resp = Http::timeout(15)
                ->attach('audio', $binary, "customer-voice.{$ext}")
                ->post("https://api.telegram.org/bot{$token}/sendAudio", $payload);

            return $resp->successful();
        } catch (Throwable $e) {
            Log::debug('Telegram sendAudioAttachment failed', ['error' => $e->getMessage()]);

            return false;
        }
    }

    public function answerCallback(string $callbackId, string $text): void
    {
        $token = (string) config('bot.telegram.bot_token', '');
        if ($token === '') {
            return;
        }

        try {
            Http::timeout(5)->post("https://api.telegram.org/bot{$token}/answerCallbackQuery", [
                'callback_query_id' => $callbackId,
                'text' => mb_substr($text, 0, 180),
            ]);
        } catch (Throwable) {
        }
    }

    public function notifyHumanHandoff(BotConversation $conv, string $reason, string $summary, ?string $ticketNumber, bool $supportOnline): void
    {
        $who = $this->formatCustomerIdentity($conv);
        $pic = $this->profilePic($conv);
        $statusBadge = $supportOnline ? '🟢 Online (10AM–10PM BST)' : '🌙 After-Hours (Offline)';

        $html = "🚨 <b>HUMAN HANDOFF NEEDED</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            .'<b>Channel:</b> '.ucfirst($conv->channel)." | <b>Conv:</b> <code>#{$conv->id}</code>\n"
            ."<b>Customer:</b> {$who}\n"
            .($ticketNumber ? '<b>Ticket:</b> <code>'.e($ticketNumber)."</code>\n" : '')
            ."<b>Support Hours:</b> {$statusBadge}\n"
            .'<b>Reason:</b> '.e($reason)."\n"
            .'<b>Summary:</b> '.e(mb_substr($summary, 0, 450))."\n\n"
            ."<i>History:</i> <code>/history {$conv->id}</code>\n"
            ."<i>Reply:</i> <code>/reply {$conv->id} আপনার মেসেজ</code>";

        $buttons = [
            [
                ['text' => '▶ Resume Bot', 'callback_data' => "resume:{$conv->id}"],
                ['text' => '🚫 Block Spammer', 'callback_data' => "block:{$conv->id}"],
            ],
            $this->quickLinksRow($conv),
        ];

        $this->sendPhotoAlert($pic, $html, $buttons);
    }

    public function notifySecurityAlert(BotConversation $conv, string $rule, string $customerQuote, int $strikes, bool $cooledDown): void
    {
        $who = $this->formatCustomerIdentity($conv);
        $pic = $this->profilePic($conv);
        $cdText = $cooledDown ? 'YES — 30 min silent cooldown' : 'No (alerted)';

        $html = "🛡️ <b>SUSPICIOUS / OFF-TOPIC ALERT</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            .'<b>Rule:</b> <code>'.e($rule)."</code>\n"
            .'<b>Channel:</b> '.ucfirst($conv->channel)." | <b>Conv:</b> <code>#{$conv->id}</code>\n"
            ."<b>Customer:</b> {$who}\n"
            ."<b>Strikes (1h):</b> {$strikes} | <b>Cooldown:</b> {$cdText}\n"
            .'<b>Said:</b> <i>'.e(mb_substr($customerQuote, 0, 450))."</i>\n"
            ."<i>History:</i> <code>/history {$conv->id}</code>";

        $buttons = [
            [
                ['text' => '🚫 Block Spammer', 'callback_data' => "block:{$conv->id}"],
                ['text' => '⏸ Pause Bot', 'callback_data' => "pause:{$conv->id}"],
            ],
            $this->quickLinksRow($conv),
        ];

        $this->sendPhotoAlert($pic, $html, $buttons);
    }

    public function notifyPaymentAlert(BotConversation $conv, string $title, string $orderNumber, string $provider, string $trxId, string $amountBdt, string $statusText): void
    {
        $who = $this->formatCustomerIdentity($conv);
        $pic = $this->profilePic($conv);

        $html = '💳 <b>'.e($title)."</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            ."<b>Customer:</b> {$who}\n"
            .'<b>Order:</b> <code>'.e($orderNumber)."</code>\n"
            .'<b>Method:</b> '.strtoupper(e($provider)).' | <b>Amount:</b> '.e($amountBdt)."\n"
            .'<b>TrxID:</b> <code>'.e($trxId)."</code>\n"
            .'<b>Status:</b> '.e($statusText);

        $buttons = [[
            ['text' => '💳 Payments Queue', 'url' => 'https://vynixcore.top/admin/payments'],
            ['text' => $this->openChatLabel($conv), 'url' => $this->directChatUrl($conv)],
        ]];

        $this->sendPhotoAlert($pic, $html, $buttons);
    }

    public function notifySaleOrSignup(string $emoji, string $title, string $details): void
    {
        $html = "{$emoji} <b>".e($title)."</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            .e($details);

        $this->sendHtml($html);
    }

    public function notifyBookRequest(BotConversation $conv, string $bookTitle, ?string $authorName): void
    {
        $who = $this->formatCustomerIdentity($conv);
        $pic = $this->profilePic($conv);

        $html = "📚 <b>NEW BOOK REQUEST (DEMAND LEAD)</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            .'<b>Book:</b> '.e($bookTitle)."\n"
            .($authorName ? '<b>Author:</b> '.e($authorName)."\n" : '')
            ."<b>Requested by:</b> {$who}\n"
            .'<b>Conv:</b> <code>#'.$conv->id.'</code>';

        $this->sendPhotoAlert($pic, $html, [$this->quickLinksRow($conv)]);
    }

    public function notifyHandoffFollowUp(BotConversation $conv, string $messageText): void
    {
        $who = $this->formatCustomerIdentity($conv);
        $pic = $this->profilePic($conv);

        $html = "💬 <b>NEW FOLLOW-UP (IN HANDOFF)</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            .'<b>Channel:</b> '.ucfirst($conv->channel)." | <b>Conv:</b> <code>#{$conv->id}</code>\n"
            ."<b>Customer:</b> {$who}\n"
            .'<b>Message:</b> '.e(mb_substr($messageText, 0, 500))."\n\n"
            ."<i>Reply:</i> <code>/reply {$conv->id} আপনার মেসেজ</code>";

        $buttons = [
            [
                ['text' => '▶ Resume Bot', 'callback_data' => "resume:{$conv->id}"],
                ['text' => '🚫 Block Spammer', 'callback_data' => "block:{$conv->id}"],
            ],
            $this->quickLinksRow($conv),
        ];

        $this->sendPhotoAlert($pic, $html, $buttons);
    }

    public function notifyCommentAlert(MetaCommentLog $log, string $headline): void
    {
        $who = $log->sender_name ? e($log->sender_name) : 'Guest';
        $hiddenNote = $log->is_hidden ? 'YES (Hidden)' : 'No';
        $dmNote = $log->private_dm_sent ? 'YES' : 'No';

        $html = '<b>'.e($headline)."</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            .'<b>Channel:</b> '.ucfirst($log->channel)." | <b>Log:</b> <code>#{$log->id}</code>\n"
            ."<b>From:</b> {$who}\n"
            .'<b>Comment:</b> <i>'.e(mb_substr($log->message, 0, 400))."</i>\n"
            ."<b>Hidden:</b> {$hiddenNote} | <b>DM Sent:</b> {$dmNote}";

        $buttons = [];
        if ($log->is_hidden && $log->channel === 'facebook') {
            $buttons[] = [['text' => '👁 Unhide Comment', 'callback_data' => "unhide_comment:{$log->id}"]];
        }
        $buttons[] = [
            ['text' => '💬 Meta Inbox', 'url' => $this->metaInboxUrl()],
            ['text' => '📂 Social Admin', 'url' => 'https://vynixcore.top/admin/meta-comment-logs'],
        ];

        $this->sendHtml($html, $buttons);
    }

    public function notifyPageReview(string $reviewerName, ?int $rating, string $reviewText): void
    {
        $stars = $rating ? str_repeat('⭐', max(1, min(5, $rating))) : 'Review';
        $html = "⭐ <b>NEW FACEBOOK PAGE REVIEW</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            .'<b>From:</b> '.e($reviewerName ?: 'Facebook User')."\n"
            ."<b>Rating:</b> {$stars}\n"
            .'<b>Text:</b> <i>'.e(mb_substr($reviewText, 0, 500)).'</i>';

        $this->sendHtml($html, [[['text' => '💬 Meta Inbox', 'url' => $this->metaInboxUrl()]]]);
    }

    public function notifyBookPublishApproval(Book $book, string $captionPreview): void
    {
        $covers = $book->coverUrls();
        $pic = $covers['detail'] ?? $covers['card'] ?? $covers['thumb'] ?? null;

        $html = "📢 <b>NEW BOOK PUBLISHED — POST TO FACEBOOK?</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            .'<b>Book:</b> '.e($book->title)."\n"
            .'<b>Slug:</b> <code>'.e($book->slug)."</code>\n\n"
            .e(mb_substr($captionPreview, 0, 550));

        $buttons = [[
            ['text' => '📢 Publish to FB', 'callback_data' => "pub_book:{$book->id}"],
            ['text' => '❌ Skip', 'callback_data' => "skip_book:{$book->id}"],
        ]];

        $this->sendPhotoAlert($pic, $html, $buttons);
    }

    public function notifySystemAlert(string $key, string $title, string $details, int $dedupMinutes = 30): void
    {
        $cacheKey = 'bot:tg:sysalert:'.md5($key);
        if (Cache::has($cacheKey)) {
            return;
        }
        Cache::put($cacheKey, true, now()->addMinutes($dedupMinutes));

        $html = '⚠️ <b>'.e($title)."</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            .e(mb_substr($details, 0, 800));

        $this->sendHtml($html);
    }

    public function directChatUrl(BotConversation $conv): string
    {
        $meta = is_array($conv->meta) ? $conv->meta : [];
        foreach (['fb_inbox_url', 'direct_inbox_url'] as $key) {
            $url = trim((string) ($meta[$key] ?? ''));
            if ($url !== '' && str_starts_with($url, 'https://')) {
                return $url;
            }
        }

        return $this->metaInboxUrl();
    }

    private function openChatLabel(BotConversation $conv): string
    {
        $name = trim((string) ($conv->customer_name ?? ''));
        if ($name === '') {
            return '💬 Meta Inbox';
        }
        $first = explode(' ', $name)[0];

        return '💬 Open Chat ('.mb_substr($first, 0, 14).')';
    }

    private function formatCustomerIdentity(BotConversation $conv): string
    {
        $user = $conv->linkedUser();
        $fbName = trim((string) ($conv->customer_name ?? ''));
        $ext = e($conv->external_user_id);

        if ($user !== null) {
            $contact = $user->phone ?: $user->email ?: "ID #{$user->id}";

            return e($user->name).' ('.e($contact).", {$user->plan}, <code>{$ext}</code>)";
        }

        if ($fbName !== '') {
            return e($fbName)." (<code>{$ext}</code>)";
        }

        return "Guest (<code>{$ext}</code>)";
    }

    private function profilePic(BotConversation $conv): ?string
    {
        $meta = is_array($conv->meta) ? $conv->meta : [];
        $url = trim((string) ($meta['profile_pic'] ?? ''));

        return ($url !== '' && str_starts_with($url, 'https://')) ? $url : null;
    }

    private function metaInboxUrl(): string
    {
        $pageId = (string) config('bot.meta.page_id', '734990249697122');

        return "https://business.facebook.com/latest/inbox/all?asset_id={$pageId}";
    }

    /**
     * @return list<array{text: string, url: string}>
     */
    private function quickLinksRow(?BotConversation $conv = null): array
    {
        $label = $conv ? $this->openChatLabel($conv) : '💬 Meta Inbox';
        $url = $conv ? $this->directChatUrl($conv) : $this->metaInboxUrl();

        return [
            ['text' => $label, 'url' => $url],
            ['text' => '📂 Admin Chats', 'url' => 'https://vynixcore.top/admin/bot-conversations'],
        ];
    }
}
