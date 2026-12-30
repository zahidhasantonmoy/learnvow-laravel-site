<?php

namespace App\Services\Bot;

use App\Models\BotConversation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Real-time owner alerts & 2-way interactive controls via Telegram Bot (@Learnvowagentbot).
 * Never throws so customer Messenger/WhatsApp replies are never blocked if Telegram is down.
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
        $user = $conv->linkedUser();
        $userLine = $user
            ? e($user->name)." (#{$user->id}, ".e($user->phone ?: $user->email ?: 'no-contact').", {$user->plan})"
            : 'Guest (Not OTP-linked)';
        $statusBadge = $supportOnline ? '🟢 Online (10AM–10PM BST)' : '🌙 After-Hours (Offline)';

        $html = "🚨 <b>HUMAN HANDOFF NEEDED</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            .'<b>Channel:</b> '.ucfirst($conv->channel)." | <b>Conv:</b> <code>#{$conv->id}</code>\n"
            ."<b>Customer:</b> {$userLine}\n"
            .'<b>External ID:</b> <code>'.e($conv->external_user_id)."</code>\n"
            .($ticketNumber ? '<b>Ticket:</b> <code>'.e($ticketNumber)."</code>\n" : '')
            ."<b>Support Hours:</b> {$statusBadge}\n"
            .'<b>Reason:</b> '.e($reason)."\n"
            .'<b>Summary:</b> '.e(mb_substr($summary, 0, 600))."\n\n"
            ."<i>Reply straight to customer:</i>\n<code>/reply {$conv->id} আপনার মেসেজ এখানে লিখুন</code>";

        $buttons = [[
            ['text' => '▶ Resume Bot', 'callback_data' => "resume:{$conv->id}"],
            ['text' => '🚫 Block Spammer', 'callback_data' => "block:{$conv->id}"],
        ]];

        $this->sendHtml($html, $buttons);
    }

    public function notifySecurityAlert(BotConversation $conv, string $rule, string $offendingMessage, int $strikes, bool $cooledDown): void
    {
        $user = $conv->linkedUser();
        $who = $user ? e($user->name)." (#{$user->id})" : e($conv->customer_name ?: 'Guest');
        $cdText = $cooledDown ? 'YES — 30 min silent cooldown triggered' : 'No (warning issued)';

        $html = "🛡️ <b>SUSPICIOUS / SECURITY ALERT</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            .'<b>Rule:</b> <code>'.e($rule)."</code>\n"
            .'<b>Channel:</b> '.ucfirst($conv->channel)." | <b>Conv:</b> <code>#{$conv->id}</code>\n"
            ."<b>Customer:</b> {$who} (<code>".e($conv->external_user_id)."</code>)\n"
            ."<b>Strikes (1h):</b> {$strikes} | <b>Cooldown:</b> {$cdText}\n"
            .'<b>Message:</b> <i>'.e(mb_substr($offendingMessage, 0, 400)).'</i>';

        $buttons = [[
            ['text' => '🚫 Block Spammer', 'callback_data' => "block:{$conv->id}"],
            ['text' => '⏸ Pause Bot', 'callback_data' => "pause:{$conv->id}"],
        ]];

        $this->sendHtml($html, $buttons);
    }

    public function notifyPaymentAlert(BotConversation $conv, string $title, string $orderNumber, string $provider, string $trxId, string $amountBdt, string $statusText): void
    {
        $user = $conv->linkedUser();
        $who = $user ? e($user->name).' ('.e($user->phone ?: $user->email ?: "ID #{$user->id}").')' : "Conv #{$conv->id}";

        $html = "💳 <b>".e($title)."</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            ."<b>Customer:</b> {$who}\n"
            .'<b>Order:</b> <code>'.e($orderNumber)."</code>\n"
            .'<b>Method:</b> '.strtoupper(e($provider)).' | <b>Amount:</b> '.e($amountBdt)."\n"
            .'<b>TrxID:</b> <code>'.e($trxId)."</code>\n"
            .'<b>Status:</b> '.e($statusText)."\n"
            ."🔗 <a href=\"https://vynixcore.top/admin/payments\">Open Payments Queue</a>";

        $this->sendHtml($html);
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
        $user = $conv->linkedUser();
        $who = $user ? e($user->name)." (#{$user->id})" : e($conv->customer_name ?: "Guest Conv #{$conv->id}");

        $html = "📚 <b>NEW BOOK REQUEST (DEMAND LEAD)</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            .'<b>Book:</b> '.e($bookTitle)."\n"
            .($authorName ? '<b>Author:</b> '.e($authorName)."\n" : '')
            ."<b>Requested by:</b> {$who} (".ucfirst($conv->channel).")\n"
            .'<b>Conv:</b> <code>#'.$conv->id.'</code>';

        $this->sendHtml($html);
    }

    public function notifySystemAlert(string $key, string $title, string $details, int $dedupMinutes = 30): void
    {
        $cacheKey = 'bot:tg:sysalert:'.md5($key);
        if (Cache::has($cacheKey)) {
            return;
        }
        Cache::put($cacheKey, true, now()->addMinutes($dedupMinutes));

        $html = "⚠️ <b>".e($title)."</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            .e(mb_substr($details, 0, 800));

        $this->sendHtml($html);
    }
}
