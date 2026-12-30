<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessBotMessageJob;
use App\Models\BotConversation;
use App\Models\BotMessage;
use App\Services\Bot\BotGuardrailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class WhatsAppWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $mode = (string) ($request->query('hub_mode') ?? $request->query('hub.mode') ?? '');
        $token = (string) ($request->query('hub_verify_token') ?? $request->query('hub.verify_token') ?? '');
        $challenge = (string) ($request->query('hub_challenge') ?? $request->query('hub.challenge') ?? '');
        $expected = (string) config('bot.whatsapp.verify_token', '');

        if ($expected !== '' && $mode === 'subscribe' && hash_equals($expected, $token)) {
            return response($challenge, 200, ['Content-Type' => 'text/plain']);
        }

        return response('Forbidden', 403);
    }

    public function handle(Request $request): JsonResponse
    {
        $payload = $request->all();

        if (($payload['object'] ?? '') !== 'whatsapp_business_account') {
            return response()->json(['status' => 'ignored']);
        }

        foreach ((array) ($payload['entry'] ?? []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                $value = $change['value'] ?? null;
                if (! is_array($value)) {
                    continue;
                }

                $phoneNumberId = (string) ($value['metadata']['phone_number_id'] ?? config('bot.whatsapp.phone_number_id', ''));
                $contactsByWaId = [];
                foreach ((array) ($value['contacts'] ?? []) as $contact) {
                    $waId = (string) ($contact['wa_id'] ?? '');
                    if ($waId !== '') {
                        $contactsByWaId[$waId] = (string) ($contact['profile']['name'] ?? '');
                    }
                }

                foreach ((array) ($value['messages'] ?? []) as $msg) {
                    if (! is_array($msg)) {
                        continue;
                    }

                    $from = (string) ($msg['from'] ?? '');
                    $wamid = (string) ($msg['id'] ?? '');
                    if ($from === '') {
                        continue;
                    }

                    if ($wamid !== '' && BotMessage::query()->where('external_message_id', $wamid)->exists()) {
                        continue;
                    }

                    $type = (string) ($msg['type'] ?? 'text');
                    $attachments = [];
                    $text = match ($type) {
                        'text' => trim((string) ($msg['text']['body'] ?? '')),
                        'image' => (function () use ($msg, &$attachments): string {
                            if (! empty($msg['image']['id'])) {
                                $attachments[] = [
                                    'type' => 'image',
                                    'media_id' => (string) $msg['image']['id'],
                                    'mime_type' => (string) ($msg['image']['mime_type'] ?? 'image/jpeg'),
                                ];
                            }
                            $caption = trim((string) ($msg['image']['caption'] ?? ''));

                            return $caption !== '' ? $caption : '[Customer sent an image]';
                        })(),
                        'audio' => (function () use ($msg, &$attachments): string {
                            if (! empty($msg['audio']['id'])) {
                                $attachments[] = [
                                    'type' => 'audio',
                                    'media_id' => (string) $msg['audio']['id'],
                                    'mime_type' => (string) ($msg['audio']['mime_type'] ?? 'audio/ogg'),
                                ];
                            }

                            return '[Customer sent a voice message]';
                        })(),
                        'interactive' => trim((string) (
                            $msg['interactive']['button_reply']['title']
                            ?? $msg['interactive']['list_reply']['title']
                            ?? ''
                        )),
                        'button' => trim((string) ($msg['button']['text'] ?? '')),
                        default => '[Customer sent a media message — politely ask them to type their question, send a photo, or offer human support.]',
                    };

                    if ($text === '') {
                        continue;
                    }

                    $conv = BotConversation::query()->firstOrCreate(
                        [
                            'channel' => BotConversation::CHANNEL_WHATSAPP,
                            'external_user_id' => $from,
                        ],
                        [
                            'page_or_phone_id' => $phoneNumberId,
                            'customer_name' => $contactsByWaId[$from] ?? null,
                            'mode' => BotConversation::MODE_BOT_ACTIVE,
                            'locale' => 'bn',
                            'last_user_message_at' => now(),
                        ]
                    );

                    $updates = ['last_user_message_at' => now()];
                    if (empty($conv->customer_name) && ! empty($contactsByWaId[$from])) {
                        $updates['customer_name'] = $contactsByWaId[$from];
                    }
                    $conv->forceFill($updates)->save();

                    $inMsg = BotMessage::query()->create([
                        'bot_conversation_id' => $conv->id,
                        'external_message_id' => $wamid !== '' ? $wamid : null,
                        'direction' => BotMessage::DIRECTION_IN,
                        'sender_type' => BotMessage::SENDER_CUSTOMER,
                        'body' => mb_substr($text, 0, 4000),
                        'attachments' => $attachments !== [] ? $attachments : null,
                        'created_at' => now(),
                    ]);

                    Cache::put("bot:latest_in:{$conv->id}", $inMsg->id, now()->addSeconds(120));

                    if ($conv->isBotActive() && app(BotGuardrailService::class)->isGloballyEnabled() && (bool) config('bot.whatsapp.enabled', false)) {
                        ProcessBotMessageJob::dispatchAfterResponse($conv->id, $inMsg->id);
                    }
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }
}
