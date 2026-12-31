<?php

namespace App\Http\Controllers\Api\V1;

use App\Console\Commands\SendBotDailyDigestCommand;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BotConversation;
use App\Models\BotMessage;
use App\Models\MetaCommentLog;
use App\Services\Bot\BookSocialPublisherService;
use App\Services\Bot\BotGuardrailService;
use App\Services\Bot\MetaGraphSocialClient;
use App\Services\Bot\MetaMessengerClient;
use App\Services\Bot\MetaWhatsAppClient;
use App\Services\Bot\TelegramAlertService;
use App\Services\SmsGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * 2-way owner control webhook for @Learnvowagentbot.
 * Strictly protected by secret token header + owner_chat_id allowlist.
 */
class TelegramWebhookController extends Controller
{
    public function handle(
        Request $request,
        TelegramAlertService $telegram,
        BotGuardrailService $guardrails,
        MetaMessengerClient $messenger,
        MetaWhatsAppClient $whatsapp,
        SmsGatewayService $smsGateway,
    ): JsonResponse {
        $expectedSecret = (string) config('bot.telegram.webhook_secret', '');
        if ($expectedSecret !== '') {
            $provided = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');
            if ($provided === '' || ! hash_equals($expectedSecret, $provided)) {
                return response()->json(['error' => 'Invalid Telegram secret'], 403);
            }
        }

        $ownerChatId = (string) config('bot.telegram.owner_chat_id', '');
        $payload = $request->all();

        // 1. Inline keyboard button clicks
        if (isset($payload['callback_query']) && is_array($payload['callback_query'])) {
            $cb = $payload['callback_query'];
            $fromChat = (string) ($cb['message']['chat']['id'] ?? $cb['from']['id'] ?? '');
            $cbId = (string) ($cb['id'] ?? '');
            if ($ownerChatId === '' || $fromChat !== $ownerChatId) {
                return response()->json(['status' => 'ignored']);
            }

            $data = (string) ($cb['data'] ?? '');
            if (preg_match('/^(resume|pause|block|unblock):(\d+)$/', $data, $m)) {
                $msg = $this->applyConversationAction($m[1], (int) $m[2], $messenger);
                $telegram->answerCallback($cbId, $msg);
                $telegram->sendHtml("✅ {$msg}", [], $ownerChatId);
            } elseif (preg_match('/^pub_book:(\d+)$/', $data, $m)) {
                $book = Book::query()->find((int) $m[1]);
                if ($book === null) {
                    $telegram->answerCallback($cbId, 'Book not found.');
                } else {
                    $res = app(BookSocialPublisherService::class)->publishBookToFacebook($book);
                    $telegram->answerCallback($cbId, $res['ok'] ? 'Published to Facebook!' : 'Publish failed.');
                    $telegram->sendHtml(
                        $res['ok']
                            ? '📢 <b>Published to Facebook!</b> '.e($book->title)."\n".e((string) ($res['post']?->post_url ?? ''))
                            : '❌ Failed to publish <b>'.e($book->title).'</b>: '.e((string) $res['error']),
                        [],
                        $ownerChatId
                    );
                }
            } elseif (preg_match('/^skip_book:(\d+)$/', $data, $m)) {
                $telegram->answerCallback($cbId, 'Skipped FB post.');
                $telegram->sendHtml("⏭ Skipped auto-post for Book #{$m[1]}. You can publish anytime with <code>/post &lt;slug&gt;</code>.", [], $ownerChatId);
            } elseif (preg_match('/^unhide_comment:(\d+)$/', $data, $m)) {
                $log = MetaCommentLog::query()->find((int) $m[1]);
                if ($log !== null && app(MetaGraphSocialClient::class)->hideComment($log->comment_id, false)) {
                    $log->forceFill(['is_hidden' => false, 'action_taken' => 'unhidden_by_owner'])->save();
                    $telegram->answerCallback($cbId, 'Comment unhidden!');
                    $telegram->sendHtml("👁 Comment #{$log->id} is now visible again.", [], $ownerChatId);
                } else {
                    $telegram->answerCallback($cbId, 'Could not unhide comment.');
                }
            }

            return response()->json(['status' => 'ok']);
        }

        // 2. Direct owner commands
        $message = $payload['message'] ?? null;
        if (! is_array($message)) {
            return response()->json(['status' => 'ignored']);
        }

        $chatId = (string) ($message['chat']['id'] ?? '');
        if ($ownerChatId === '' || $chatId !== $ownerChatId) {
            return response()->json(['status' => 'ignored']);
        }

        $text = trim((string) ($message['text'] ?? ''));
        if ($text === '') {
            return response()->json(['status' => 'ok']);
        }

        if ($text === '/start' || $text === '/help') {
            $telegram->sendHtml(
                "🤖 <b>LearnVow Agent Command Center Ready!</b>\n\n"
                ."• <code>/status</code> — Live bot & gateway health\n"
                ."• <code>/digest</code> — Today's sales, comments & AI summary\n"
                ."• <code>/comments</code> — Last 5 FB/IG comments & actions\n"
                ."• <code>/post &lt;slug&gt;</code> — Publish a book to Facebook Page\n"
                ."• <code>/handoffs</code> — Active human handoffs queue\n"
                ."• <code>/recent</code> — Last 5 conversations\n"
                ."• <code>/search &lt;name/phone&gt;</code> — Find a customer\n"
                ."• <code>/history &lt;id&gt;</code> — View last 8 messages\n"
                ."• <code>/reply &lt;id&gt; &lt;text&gt;</code> — Reply straight to customer\n"
                ."• <code>/resume &lt;id&gt;</code> — Resume AI bot\n"
                ."• <code>/pause &lt;id&gt;</code> — Pause AI bot\n"
                ."• <code>/block &lt;id&gt;</code> / <code>/unblock &lt;id&gt;</code>\n"
                ."• <code>/bot on</code> / <code>/bot off</code> — Master kill switch",
                [],
                $ownerChatId
            );
        } elseif ($text === '/handoffs') {
            $handoffs = BotConversation::query()
                ->with(['user:id,name', 'latestMessage'])
                ->where('mode', BotConversation::MODE_HUMAN_HANDOFF)
                ->orderByDesc('handoff_at')
                ->limit(8)
                ->get();

            if ($handoffs->isEmpty()) {
                $telegram->sendHtml('✅ কোনো pending human handoff নেই!', [], $ownerChatId);
            } else {
                $lines = ["🚨 <b>Pending Human Handoffs ({$handoffs->count()})</b>\n━━━━━━━━━━━━━━━━"];
                $buttons = [];
                foreach ($handoffs as $c) {
                    $name = $c->user?->name ?: ($c->customer_name ?: 'Guest');
                    $since = $c->handoff_at ? $c->handoff_at->diffForHumans(null, true) : '—';
                    $reason = mb_substr((string) ($c->handoff_reason ?? 'Human support'), 0, 50);
                    $lines[] = "<b>#{$c->id}</b> ".e($name)." ({$since} ago)\n   <i>".e($reason)."</i> · <code>/reply {$c->id} ...</code>";
                    if (count($buttons) < 4) {
                        $buttons[] = [
                            ['text' => '💬 '.mb_substr($name, 0, 14)." (#{$c->id})", 'url' => $telegram->directChatUrl($c)],
                            ['text' => '▶ Resume', 'callback_data' => "resume:{$c->id}"],
                        ];
                    }
                }
                $telegram->sendHtml(implode("\n", $lines), $buttons, $ownerChatId);
            }
        } elseif (preg_match('/^\/search\s+(.+)$/u', $text, $m)) {
            $q = trim($m[1]);
            $like = '%'.$q.'%';
            $matches = BotConversation::query()
                ->with('user:id,name,phone,email')
                ->where(function ($query) use ($like): void {
                    $query->where('customer_name', 'like', $like)
                        ->orWhere('external_user_id', 'like', $like)
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like));
                })
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get();

            if ($matches->isEmpty()) {
                $telegram->sendHtml('No matching conversations found for <code>'.e($q).'</code>.', [], $ownerChatId);
            } else {
                $lines = ['🔎 <b>Search Results for "'.e($q)."\"</b>\n━━━━━━━━━━━━━━━━"];
                $buttons = [];
                foreach ($matches as $c) {
                    $name = $c->user?->name ?: ($c->customer_name ?: 'Guest');
                    $lines[] = "<b>#{$c->id}</b> ".e($name).' ('.ucfirst($c->channel).", <code>{$c->mode}</code>) · <code>/history {$c->id}</code>";
                    $buttons[] = [['text' => '💬 Open '.mb_substr($name, 0, 16)." (#{$c->id})", 'url' => $telegram->directChatUrl($c)]];
                }
                $telegram->sendHtml(implode("\n", $lines), $buttons, $ownerChatId);
            }
        } elseif ($text === '/digest') {
            $telegram->sendHtml(SendBotDailyDigestCommand::buildDigestHtml($guardrails), [], $ownerChatId);
        } elseif ($text === '/comments') {
            $logs = MetaCommentLog::query()->orderByDesc('id')->limit(5)->get();
            if ($logs->isEmpty()) {
                $telegram->sendHtml('No comment logs yet.', [], $ownerChatId);
            } else {
                $lines = ["🗣️ <b>Recent Comments</b>\n━━━━━━━━━━━━━━━━"];
                foreach ($logs as $l) {
                    $who = $l->sender_name ?: 'Guest';
                    $dm = $l->private_dm_sent ? ' · DM✓' : '';
                    $hid = $l->is_hidden ? ' · HIDDEN' : '';
                    $lines[] = "<b>#{$l->id}</b> ".e($who)." (<code>{$l->action_taken}</code>{$dm}{$hid})\n   <i>".e(mb_substr($l->message, 0, 80)).'</i>';
                }
                $telegram->sendHtml(implode("\n", $lines), [], $ownerChatId);
            }
        } elseif (preg_match('/^\/post\s+([a-z0-9\-]+)$/i', $text, $m)) {
            $book = Book::query()->published()->where('slug', $m[1])->first();
            if ($book === null) {
                $telegram->sendHtml("❌ Published book not found for slug <code>".e($m[1]).'</code>.', [], $ownerChatId);
            } else {
                $res = app(BookSocialPublisherService::class)->publishBookToFacebook($book);
                $telegram->sendHtml(
                    $res['ok']
                        ? '📢 <b>Published to Facebook!</b> '.e($book->title)."\n".e((string) ($res['post']?->post_url ?? ''))
                        : '❌ Failed to publish <b>'.e($book->title).'</b>: '.e((string) $res['error']),
                    [],
                    $ownerChatId
                );
            }
        } elseif ($text === '/status') {
            $enabled = $guardrails->isGloballyEnabled() ? '🟢 ON' : '🔴 OFF';
            $todayAi = $guardrails->todayGlobalCount();
            $globalCap = (int) config('bot.limits.global_per_day', 1200);
            $handoffs = BotConversation::query()->where('mode', BotConversation::MODE_HUMAN_HANDOFF)->count();
            $totalConvs = BotConversation::query()->count();
            $gw = $smsGateway->heartbeatInfo();
            $gwState = $gw['is_online'] ? '🟢 Online' : '⚪ Offline';
            $supportState = $guardrails->isSupportOnlineNow() ? '🟢 Online' : '🌙 After-Hours';
            $pool = app(\App\Services\Bot\GeminiClient::class)->healthSummary();

            $telegram->sendHtml(
                "📊 <b>LearnVow Bot Status</b>\n"
                ."━━━━━━━━━━━━━━━━\n"
                ."<b>AI Bot:</b> {$enabled}\n"
                ."<b>Gemini Pool:</b> {$pool['active_keys']}/{$pool['total_keys']} keys active ({$pool['models_count']} models)\n"
                ."<b>Cooldowns:</b> Text {$pool['text_cooldowns']} | Media {$pool['multimodal_cooldowns']}\n"
                ."<b>Today AI Replies:</b> {$todayAi} / {$globalCap}\n"
                ."<b>Active Handoffs:</b> {$handoffs}\n"
                ."<b>Total Conversations:</b> {$totalConvs}\n"
                ."<b>SMS Gateway:</b> {$gwState}\n"
                ."<b>Support Hours:</b> {$supportState}",
                [],
                $ownerChatId
            );
        } elseif ($text === '/recent') {
            $convs = BotConversation::query()
                ->with(['user:id,name', 'latestMessage'])
                ->orderByDesc('updated_at')
                ->limit(5)
                ->get();

            if ($convs->isEmpty()) {
                $telegram->sendHtml('No conversations yet.', [], $ownerChatId);
            } else {
                $lines = ["💬 <b>Recent Conversations</b>\n━━━━━━━━━━━━━━━━"];
                foreach ($convs as $c) {
                    $name = $c->user?->name ?: ($c->customer_name ?: 'Guest');
                    $snippet = mb_substr(trim((string) ($c->latestMessage?->body ?? '—')), 0, 60);
                    $lines[] = "<b>#{$c->id}</b> ".e($name)." (".ucfirst($c->channel).", <code>{$c->mode}</code>)\n   <i>".e($snippet)."</i> · <code>/history {$c->id}</code>";
                }
                $telegram->sendHtml(implode("\n", $lines), [], $ownerChatId);
            }
        } elseif (preg_match('/^\/history\s+(\d+)$/', $text, $m)) {
            $conv = BotConversation::query()->with('user:id,name')->find((int) $m[1]);
            if ($conv === null) {
                $telegram->sendHtml("❌ Conversation #{$m[1]} not found.", [], $ownerChatId);
            } else {
                $msgs = BotMessage::query()
                    ->where('bot_conversation_id', $conv->id)
                    ->orderByDesc('id')
                    ->limit(8)
                    ->get()
                    ->reverse();

                $name = $conv->user?->name ?: ($conv->customer_name ?: 'Guest');
                $lines = ['🗂 <b>History #'.$conv->id.' — '.e($name)."</b> (<code>{$conv->mode}</code>)\n━━━━━━━━━━━━━━━━"];
                foreach ($msgs as $msg) {
                    $who = $msg->direction === BotMessage::DIRECTION_IN ? '👤' : ($msg->sender_type === BotMessage::SENDER_HUMAN_AGENT ? '🧑‍💼' : '🤖');
                    $lines[] = "{$who} ".e(mb_substr($msg->body, 0, 180));
                }
                $lines[] = "\n<i>Reply:</i> <code>/reply {$conv->id} আপনার মেসেজ</code>";
                $buttons = [[
                    ['text' => '💬 Open Chat', 'url' => $telegram->directChatUrl($conv)],
                    ['text' => $conv->mode === BotConversation::MODE_BOT_ACTIVE ? '⏸ Pause Bot' : '▶ Resume Bot', 'callback_data' => ($conv->mode === BotConversation::MODE_BOT_ACTIVE ? 'pause:' : 'resume:').$conv->id],
                ]];
                $telegram->sendHtml(implode("\n", $lines), $buttons, $ownerChatId);
            }
        } elseif ($text === '/bot on') {
            $guardrails->setGloballyEnabled(true);
            $telegram->sendHtml('🟢 <b>LearnVow AI Bot is now ON.</b>', [], $ownerChatId);
        } elseif ($text === '/bot off') {
            $guardrails->setGloballyEnabled(false);
            $telegram->sendHtml('🔴 <b>LearnVow AI Bot is now PAUSED globally.</b>', [], $ownerChatId);
        } elseif (preg_match('/^\/reply\s+(\d+)\s+(.+)$/s', $text, $m)) {
            $conv = BotConversation::query()->find((int) $m[1]);
            $replyBody = trim($m[2]);
            if ($conv === null) {
                $telegram->sendHtml("❌ Conversation #{$m[1]} not found.", [], $ownerChatId);
            } else {
                // Temporarily reclaim thread control so Meta doesn't reject /reply with (#10) during handoff!
                if ($conv->channel === BotConversation::CHANNEL_MESSENGER) {
                    $messenger->takeThreadControl($conv->external_user_id, 'telegram_owner_reply');
                    $sent = $messenger->sendText($conv->external_user_id, $replyBody);
                    $messenger->passThreadControlToInbox($conv->external_user_id, 'telegram_owner_replied');
                } else {
                    $sent = $whatsapp->sendText($conv->external_user_id, $replyBody);
                }

                $conv->forceFill([
                    'mode' => BotConversation::MODE_HUMAN_HANDOFF,
                    'handoff_at' => $conv->handoff_at ?: now(),
                    'handoff_reason' => 'Owner replied via Telegram',
                ])->save();

                BotMessage::query()->create([
                    'bot_conversation_id' => $conv->id,
                    'direction' => BotMessage::DIRECTION_OUT,
                    'sender_type' => BotMessage::SENDER_HUMAN_AGENT,
                    'body' => $replyBody,
                    'created_at' => now(),
                ]);

                $telegram->sendHtml(
                    $sent
                        ? "✅ Sent to <b>#{$conv->id}</b> ({$conv->channel}). Bot remains paused until <code>/resume {$conv->id}</code>."
                        : "⚠️ Saved reply for <b>#{$conv->id}</b>, but Meta API delivery returned false (check 24h window/token).",
                    [],
                    $ownerChatId
                );
            }
        } elseif (preg_match('/^\/(resume|pause|block|unblock)\s+(\d+)$/', $text, $m)) {
            $msg = $this->applyConversationAction($m[1], (int) $m[2], $messenger);
            $telegram->sendHtml("✅ {$msg}", [], $ownerChatId);
        } else {
            $telegram->sendHtml('Send <code>/help</code> to see available LearnVow Bot commands.', [], $ownerChatId);
        }

        return response()->json(['status' => 'ok']);
    }

    private function applyConversationAction(string $action, int $convId, MetaMessengerClient $messenger): string
    {
        $conv = BotConversation::query()->find($convId);
        if ($conv === null) {
            return "Conversation #{$convId} not found.";
        }

        return match ($action) {
            'resume', 'unblock' => (function () use ($conv, $messenger): string {
                $conv->forceFill([
                    'mode' => BotConversation::MODE_BOT_ACTIVE,
                    'handoff_reason' => null,
                ])->save();
                if ($conv->channel === BotConversation::CHANNEL_MESSENGER) {
                    $messenger->takeThreadControl($conv->external_user_id, 'telegram_owner_resumed');
                }

                return "Conv #{$conv->id} resumed (Bot Active).";
            })(),
            'pause' => (function () use ($conv, $messenger): string {
                $conv->forceFill([
                    'mode' => BotConversation::MODE_HUMAN_HANDOFF,
                    'handoff_at' => now(),
                    'handoff_reason' => 'Paused by owner via Telegram',
                ])->save();
                if ($conv->channel === BotConversation::CHANNEL_MESSENGER) {
                    $messenger->passThreadControlToInbox($conv->external_user_id, 'telegram_owner_paused');
                }

                return "Conv #{$conv->id} paused (Human Handoff).";
            })(),
            'block' => (function () use ($conv): string {
                $conv->forceFill([
                    'mode' => BotConversation::MODE_BLOCKED,
                    'handoff_reason' => 'Blocked by owner via Telegram',
                ])->save();

                return "Conv #{$conv->id} BLOCKED (bot will stay completely silent).";
            })(),
            default => 'Unknown action.',
        };
    }
}
