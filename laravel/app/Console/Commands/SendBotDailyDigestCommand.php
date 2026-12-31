<?php

namespace App\Console\Commands;

use App\Models\BotConversation;
use App\Models\BotMessage;
use App\Models\MetaCommentLog;
use App\Models\Order;
use App\Models\User;
use App\Services\Bot\BotGuardrailService;
use App\Services\Bot\TelegramAlertService;
use Illuminate\Console\Command;

class SendBotDailyDigestCommand extends Command
{
    protected $signature = 'bot:send-daily-digest';

    protected $description = 'Send LearnVow nightly AI bot, comments, orders & revenue digest to owner on Telegram.';

    public function handle(TelegramAlertService $telegram, BotGuardrailService $guardrails): int
    {
        $report = self::buildDigestHtml($guardrails);
        $sent = $telegram->sendHtml($report);

        $this->info($sent ? 'Daily digest sent to Telegram.' : 'Telegram not configured or failed.');

        return self::SUCCESS;
    }

    public static function buildDigestHtml(BotGuardrailService $guardrails): string
    {
        $startOfDay = now('Asia/Dhaka')->startOfDay()->utc();
        $dateLabel = now('Asia/Dhaka')->format('d M Y');

        $newConvs = BotConversation::query()->where('created_at', '>=', $startOfDay)->count();
        $botReplies = BotMessage::query()->where('direction', BotMessage::DIRECTION_OUT)->where('created_at', '>=', $startOfDay)->count();
        $pendingHandoffs = BotConversation::query()->where('mode', BotConversation::MODE_HUMAN_HANDOFF)->count();
        $aiQuotaUsed = $guardrails->todayGlobalCount();
        $aiQuotaCap = (int) config('bot.limits.global_per_day', 1200);

        $commentsTotal = MetaCommentLog::query()->where('created_at', '>=', $startOfDay)->count();
        $commentsDmed = MetaCommentLog::query()->where('created_at', '>=', $startOfDay)->where('private_dm_sent', true)->count();
        $commentsHidden = MetaCommentLog::query()->where('created_at', '>=', $startOfDay)->where('is_hidden', true)->count();

        $paidOrders = Order::query()->where('status', 'paid')->where('updated_at', '>=', $startOfDay)->count();
        $revenuePoisha = (int) Order::query()->where('status', 'paid')->where('updated_at', '>=', $startOfDay)->sum('total_poisha');
        $revenueBdt = '৳'.number_format($revenuePoisha / 100, 0);
        $newUsers = User::query()->where('created_at', '>=', $startOfDay)->count();

        return "📊 <b>LearnVow Daily Digest — {$dateLabel}</b>\n"
            ."━━━━━━━━━━━━━━━━\n"
            ."💬 <b>New Chats:</b> {$newConvs} | <b>Replies:</b> {$botReplies}\n"
            ."🤖 <b>AI Quota Used:</b> {$aiQuotaUsed} / {$aiQuotaCap}\n"
            ."🚨 <b>Pending Handoffs:</b> {$pendingHandoffs}\n\n"
            ."🗣️ <b>Comments Today:</b> {$commentsTotal}\n"
            ."   • Private DMs Sent: {$commentsDmed}\n"
            ."   • Auto-Hidden (Spam/PII): {$commentsHidden}\n\n"
            ."💰 <b>Paid Orders Today:</b> {$paidOrders} ({$revenueBdt})\n"
            ."🎉 <b>New Readers:</b> {$newUsers}";
    }
}
