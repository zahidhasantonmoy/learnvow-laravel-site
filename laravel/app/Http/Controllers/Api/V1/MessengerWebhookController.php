<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessBotMessageJob;
use App\Jobs\ProcessMetaCommentJob;
use App\Models\BotConversation;
use App\Models\BotMessage;
use App\Models\MetaAdMapping;
use App\Services\Bot\BotGuardrailService;
use App\Services\Bot\MetaMessengerClient;
use App\Services\Bot\TelegramAlertService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class MessengerWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $mode = (string) ($request->query('hub_mode') ?? $request->query('hub.mode') ?? '');
        $token = (string) ($request->query('hub_verify_token') ?? $request->query('hub.verify_token') ?? '');
        $challenge = (string) ($request->query('hub_challenge') ?? $request->query('hub.challenge') ?? '');
        $expected = (string) config('bot.meta.verify_token', '');

        if ($expected !== '' && $mode === 'subscribe' && hash_equals($expected, $token)) {
            return response($challenge, 200, ['Content-Type' => 'text/plain']);
        }

        return response('Forbidden', 403);
    }

    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();

        if (($payload['object'] ?? '') !== 'page') {
            return response()->json(['status' => 'ignored']);
        }

        $ourAppId = (string) config('bot.meta.app_id', '');

        foreach ((array) ($payload['entry'] ?? []) as $entry) {
            $pageId = (string) ($entry['id'] ?? config('bot.meta.page_id', ''));

            // 0. Handle Page Feed Comments (Comment-to-DM / Auto-Hide) & Page Reviews (ratings)
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                if (! is_array($change)) {
                    continue;
                }
                $field = (string) ($change['field'] ?? '');
                $value = $change['value'] ?? null;
                if (! is_array($value)) {
                    continue;
                }

                if ($field === 'feed' && ($value['item'] ?? '') === 'comment' && ($value['verb'] ?? '') === 'add') {
                    ProcessMetaCommentJob::dispatchAfterResponse([
                        'channel' => 'facebook',
                        'post_id' => (string) ($value['post_id'] ?? ''),
                        'comment_id' => (string) ($value['comment_id'] ?? ''),
                        'parent_comment_id' => isset($value['parent_id']) ? (string) $value['parent_id'] : null,
                        'sender_id' => isset($value['from']['id']) ? (string) $value['from']['id'] : null,
                        'sender_name' => isset($value['from']['name']) ? (string) $value['from']['name'] : null,
                        'message' => (string) ($value['message'] ?? ''),
                    ]);
                } elseif ($field === 'ratings' && ($value['verb'] ?? '') === 'add') {
                    app(TelegramAlertService::class)->notifyPageReview(
                        (string) ($value['reviewer_name'] ?? 'Facebook User'),
                        isset($value['rating']) ? (int) $value['rating'] : null,
                        (string) ($value['review_text'] ?? $value['recommendation_type'] ?? 'New rating received')
                    );
                }
            }

            foreach ((array) ($entry['messaging'] ?? []) as $event) {
                if (! is_array($event)) {
                    continue;
                }

                // 1. Handle Conversation Routing / Handover Protocol events
                if (isset($event['pass_thread_control']) && is_array($event['pass_thread_control'])) {
                    $senderId = (string) ($event['sender']['id'] ?? '');
                    if ($senderId !== '') {
                        $newOwner = (string) ($event['pass_thread_control']['new_owner_app_id'] ?? '');
                        $conv = $this->findOrCreateConversation($senderId, $pageId);
                        if ($ourAppId !== '' && $newOwner === $ourAppId) {
                            $conv->forceFill(['mode' => BotConversation::MODE_BOT_ACTIVE])->save();
                        } elseif ($newOwner !== '' && $newOwner !== $ourAppId) {
                            $conv->forceFill([
                                'mode' => BotConversation::MODE_HUMAN_HANDOFF,
                                'handoff_at' => now(),
                                'handoff_reason' => 'Thread control passed via Meta Conversation Routing',
                            ])->save();
                        }
                    }

                    continue;
                }

                // 2. Detect human agent replies sent directly from Meta Business Suite Page Inbox (is_echo=true)
                if (! empty($event['message']['is_echo'])) {
                    $recipientId = (string) ($event['recipient']['id'] ?? '');
                    $echoAppId = (string) ($event['message']['app_id'] ?? '');
                    $mid = (string) ($event['message']['mid'] ?? '');
                    $text = trim((string) ($event['message']['text'] ?? ''));

                    // Ignore our own bot's echoes; pause bot automatically if a human agent replies from Page Inbox.
                    if ($recipientId !== '' && $ourAppId !== '' && $echoAppId !== $ourAppId) {
                        $conv = $this->findOrCreateConversation($recipientId, $pageId);
                        $conv->forceFill([
                            'mode' => BotConversation::MODE_HUMAN_HANDOFF,
                            'handoff_at' => now(),
                            'handoff_reason' => 'Human agent replied from Meta Page Inbox',
                        ])->save();

                        if ($mid !== '' && ! BotMessage::query()->where('external_message_id', $mid)->exists()) {
                            BotMessage::query()->create([
                                'bot_conversation_id' => $conv->id,
                                'external_message_id' => $mid,
                                'direction' => BotMessage::DIRECTION_OUT,
                                'sender_type' => BotMessage::SENDER_HUMAN_AGENT,
                                'body' => $text !== '' ? $text : '[Human agent media reply]',
                                'created_at' => now(),
                            ]);
                        }
                    }

                    continue;
                }

                $senderPsid = (string) ($event['sender']['id'] ?? '');
                if ($senderPsid === '' || $senderPsid === $pageId) {
                    continue;
                }

                // 2b. Click-to-Messenger Ad referral context capture (referral.ad_id -> Book)
                $referral = $event['referral'] ?? ($event['postback']['referral'] ?? null);
                $adId = is_array($referral) ? trim((string) ($referral['ad_id'] ?? '')) : '';
                if ($adId !== '' && $senderPsid !== '' && $senderPsid !== $pageId) {
                    $adConv = $this->findOrCreateConversation($senderPsid, $pageId);
                    $mapping = MetaAdMapping::query()->where('ad_id', $adId)->where('is_active', true)->with('book')->first();
                    $meta = is_array($adConv->meta) ? $adConv->meta : [];
                    $meta['ad_context'] = [
                        'ad_id' => $adId,
                        'book_slug' => $mapping?->book?->slug,
                        'book_title' => $mapping?->book?->title,
                        'custom_welcome' => $mapping?->custom_welcome_text,
                        'captured_at' => now()->toIso8601String(),
                    ];
                    $adConv->forceFill(['meta' => $meta])->save();
                }

                // 3. Extract incoming text message, image attachments, quick reply, or postback
                $mid = null;
                $text = null;
                $attachments = [];

                if (isset($event['message']) && is_array($event['message'])) {
                    $mid = isset($event['message']['mid']) ? (string) $event['message']['mid'] : null;
                    $quickPayload = trim((string) ($event['message']['quick_reply']['payload'] ?? ''));
                    $msgText = trim((string) ($event['message']['text'] ?? ''));
                    $text = $msgText !== '' ? $msgText : ($quickPayload !== '' ? $quickPayload : null);

                    foreach ((array) ($event['message']['attachments'] ?? []) as $att) {
                        if (! is_array($att) || empty($att['payload']['url'])) {
                            continue;
                        }
                        $attType = (string) ($att['type'] ?? '');
                        if (in_array($attType, ['image', 'audio'], true)) {
                            $attachments[] = [
                                'type' => $attType,
                                'url' => (string) $att['payload']['url'],
                            ];
                            if (count($attachments) >= 2) {
                                break;
                            }
                        }
                    }

                    $hasAudio = collect($attachments)->contains(fn (array $a): bool => $a['type'] === 'audio');
                    if ($text === null && $hasAudio) {
                        $text = '[Customer sent a voice message]';
                    } elseif ($text === null && $attachments !== []) {
                        $text = '[Customer sent an image]';
                    } elseif ($text === null && ! empty($event['message']['attachments'])) {
                        $text = '[Customer sent a non-media attachment — kindly explain politely that you read text, photos, and voice messages, or offer human support.]';
                    }
                } elseif (isset($event['postback']) && is_array($event['postback'])) {
                    $mid = isset($event['postback']['mid']) ? (string) $event['postback']['mid'] : null;
                    $pbPayload = trim((string) ($event['postback']['payload'] ?? ''));

                    if ($pbPayload === 'RESUME_BOT' && $senderPsid !== '') {
                        $conv = $this->findOrCreateConversation($senderPsid, $pageId);
                        $conv->forceFill([
                            'mode' => BotConversation::MODE_BOT_ACTIVE,
                            'handoff_reason' => null,
                            'last_user_message_at' => now(),
                        ])->save();
                        $messenger = app(MetaMessengerClient::class);
                        $messenger->takeThreadControl($senderPsid, 'customer_self_resumed');
                        $messenger->sendText($senderPsid, 'জি, LearnVow অ্যাসিস্ট্যান্ট আবার চালু করা হয়েছে! এখন বই, প্ল্যান বা অর্ডার সম্পর্কে যেকোনো প্রশ্ন করতে পারেন।');

                        continue;
                    }

                    $text = trim((string) ($event['postback']['title'] ?? $pbPayload));
                }

                if ($text === null || $text === '') {
                    continue;
                }

                // Strict webhook idempotency deduplication by Meta message ID (mid)
                if ($mid !== null && $mid !== '' && BotMessage::query()->where('external_message_id', $mid)->exists()) {
                    continue;
                }

                $conv = $this->findOrCreateConversation($senderPsid, $pageId);
                $conv->forceFill(['last_user_message_at' => now()])->save();

                $inMsg = BotMessage::query()->create([
                    'bot_conversation_id' => $conv->id,
                    'external_message_id' => $mid ?: null,
                    'direction' => BotMessage::DIRECTION_IN,
                    'sender_type' => BotMessage::SENDER_CUSTOMER,
                    'body' => mb_substr($text, 0, 4000),
                    'attachments' => $attachments !== [] ? $attachments : null,
                    'created_at' => now(),
                ]);

                Cache::put("bot:latest_in:{$conv->id}", $inMsg->id, now()->addSeconds(120));

                if ($conv->isBotActive() && app(BotGuardrailService::class)->isGloballyEnabled()) {
                    ProcessBotMessageJob::dispatchAfterResponse($conv->id, $inMsg->id);
                } elseif ($conv->mode === BotConversation::MODE_HUMAN_HANDOFF) {
                    app(TelegramAlertService::class)->notifyHandoffFollowUp($conv, $text);
                } else {
                    Log::debug('Messenger message logged silently (bot paused/disabled)', ['conversation_id' => $conv->id]);
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }

    private function findOrCreateConversation(string $psid, string $pageId): BotConversation
    {
        return BotConversation::query()->firstOrCreate(
            [
                'channel' => BotConversation::CHANNEL_MESSENGER,
                'external_user_id' => $psid,
            ],
            [
                'page_or_phone_id' => $pageId,
                'mode' => BotConversation::MODE_BOT_ACTIVE,
                'locale' => 'bn',
                'last_user_message_at' => now(),
            ]
        );
    }
}
