<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessBotMessageJob;
use App\Jobs\ProcessMetaCommentJob;
use App\Models\BotConversation;
use App\Models\BotMessage;
use App\Services\Bot\BotGuardrailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * Config-gated Instagram Messaging & Comment Automation webhook.
 * Activate anytime by setting INSTAGRAM_BOT_ENABLED=true and connecting IG Business Account.
 */
class InstagramWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $mode = (string) ($request->query('hub_mode') ?? $request->query('hub.mode') ?? '');
        $token = (string) ($request->query('hub_verify_token') ?? $request->query('hub.verify_token') ?? '');
        $challenge = (string) ($request->query('hub_challenge') ?? $request->query('hub.challenge') ?? '');
        $expected = (string) config('bot.instagram.verify_token', '');

        if ($expected !== '' && $mode === 'subscribe' && hash_equals($expected, $token)) {
            return response($challenge, 200, ['Content-Type' => 'text/plain']);
        }

        return response('Forbidden', 403);
    }

    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();
        if (($payload['object'] ?? '') !== 'instagram') {
            return response()->json(['status' => 'ignored']);
        }

        $igAccountId = (string) config('bot.instagram.account_id', '');

        foreach ((array) ($payload['entry'] ?? []) as $entry) {
            // 1. Instagram Post / Reel comments -> Comment-to-DM
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                if (($change['field'] ?? '') === 'comments' && is_array($change['value'] ?? null)) {
                    $v = $change['value'];
                    ProcessMetaCommentJob::dispatchAfterResponse([
                        'channel' => 'instagram',
                        'post_id' => (string) ($v['media']['id'] ?? ''),
                        'comment_id' => (string) ($v['id'] ?? ''),
                        'sender_id' => isset($v['from']['id']) ? (string) $v['from']['id'] : null,
                        'sender_name' => isset($v['from']['username']) ? (string) $v['from']['username'] : null,
                        'message' => (string) ($v['text'] ?? ''),
                    ]);
                }
            }

            // 2. Instagram Direct Messages
            foreach ((array) ($entry['messaging'] ?? []) as $event) {
                if (! is_array($event) || ! empty($event['message']['is_echo'])) {
                    continue;
                }
                $senderId = (string) ($event['sender']['id'] ?? '');
                $mid = (string) ($event['message']['mid'] ?? '');
                $text = trim((string) ($event['message']['text'] ?? ''));

                if ($senderId === '' || ($igAccountId !== '' && $senderId === $igAccountId) || $text === '') {
                    continue;
                }
                if ($mid !== '' && BotMessage::query()->where('external_message_id', $mid)->exists()) {
                    continue;
                }

                $conv = BotConversation::query()->firstOrCreate(
                    ['channel' => BotConversation::CHANNEL_INSTAGRAM, 'external_user_id' => $senderId],
                    [
                        'page_or_phone_id' => $igAccountId ?: (string) ($entry['id'] ?? ''),
                        'mode' => BotConversation::MODE_BOT_ACTIVE,
                        'locale' => 'bn',
                        'last_user_message_at' => now(),
                    ]
                );
                $conv->forceFill(['last_user_message_at' => now()])->save();

                $inMsg = BotMessage::query()->create([
                    'bot_conversation_id' => $conv->id,
                    'external_message_id' => $mid !== '' ? $mid : null,
                    'direction' => BotMessage::DIRECTION_IN,
                    'sender_type' => BotMessage::SENDER_CUSTOMER,
                    'body' => mb_substr($text, 0, 4000),
                    'created_at' => now(),
                ]);
                Cache::put("bot:latest_in:{$conv->id}", $inMsg->id, now()->addSeconds(120));

                if ($conv->isBotActive() && app(BotGuardrailService::class)->isGloballyEnabled() && (bool) config('bot.instagram.enabled', false)) {
                    ProcessBotMessageJob::dispatchAfterResponse($conv->id, $inMsg->id);
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }
}
