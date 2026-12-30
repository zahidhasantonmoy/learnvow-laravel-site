<?php

namespace App\Services\Bot;

use App\Models\BotConversation;
use App\Models\BotMessage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class BotOrchestratorService
{
    public function __construct(
        private readonly GeminiClient $gemini,
        private readonly LearnVowKnowledgeService $knowledge,
        private readonly BotToolRegistry $tools,
        private readonly MetaMessengerClient $messenger,
        private readonly MetaWhatsAppClient $whatsapp,
        private readonly BotMediaFetcher $mediaFetcher,
    ) {}

    public function handleIncomingMessage(int $conversationId, int $incomingMessageId): void
    {
        $conversation = BotConversation::query()->find($conversationId);
        if ($conversation === null || ! $conversation->isBotActive()) {
            return;
        }

        if (! (bool) config('bot.enabled', true)) {
            return;
        }

        if (! $conversation->isWithinMessagingWindow()) {
            Log::info('Bot reply skipped: outside 24h messaging window', ['conversation_id' => $conversation->id]);

            return;
        }

        $rateLimit = max(3, (int) config('bot.limits.per_user_per_minute', 20));
        $rateKey = "bot:msg:{$conversation->channel}:{$conversation->external_user_id}";
        if (RateLimiter::tooManyAttempts($rateKey, $rateLimit)) {
            return;
        }
        RateLimiter::hit($rateKey, 60);

        if ($conversation->channel === BotConversation::CHANNEL_MESSENGER) {
            $this->messenger->sendSenderAction($conversation->external_user_id, 'mark_seen');
            $this->messenger->sendSenderAction($conversation->external_user_id, 'typing_on');
        } else {
            $incoming = BotMessage::query()->find($incomingMessageId);
            if ($incoming && ! empty($incoming->external_message_id)) {
                $this->whatsapp->markAsRead($incoming->external_message_id);
            }
        }

        $systemPrompt = $this->knowledge->buildSystemPrompt($conversation);
        $contents = $this->buildHistoryContents($conversation);
        $declarations = $this->tools->declarations();
        $maxHops = max(1, (int) config('bot.gemini.max_tool_hops', 5));

        $executedToolTrace = [];
        $modelUsed = null;
        $replyText = null;

        try {
            for ($hop = 0; $hop < $maxHops; $hop++) {
                $result = $this->gemini->generate($systemPrompt, $contents, $declarations);
                $modelUsed = $result['model'];

                if ($result['function_calls'] === []) {
                    $replyText = $result['text'];
                    break;
                }

                // Append model's tool-call turn verbatim so Gemini preserves thought_signatures / parts.
                $contents[] = $result['candidate_content'];

                $responseParts = [];
                foreach ($result['function_calls'] as $call) {
                    $toolResult = $this->tools->execute($call['name'], $call['args'], $conversation);
                    $executedToolTrace[] = [
                        'name' => $call['name'],
                        'args' => $this->redactSensitiveArgs($call['args']),
                        'ok' => (bool) ($toolResult['ok'] ?? true),
                    ];
                    $fnResp = [
                        'name' => $call['name'],
                        'response' => ['result' => $toolResult],
                    ];
                    if (! empty($call['id'])) {
                        $fnResp['id'] = $call['id'];
                    }
                    $responseParts[] = ['functionResponse' => $fnResp];
                }

                $contents[] = [
                    'role' => 'user',
                    'parts' => $responseParts,
                ];

                $conversation->refresh();
            }

            if ($replyText === null || trim($replyText) === '') {
                $replyText = $this->fallbackMessage($conversation);
            }
        } catch (Throwable $e) {
            Log::error('Bot orchestration failed', [
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage(),
            ]);
            $replyText = $this->fallbackMessage($conversation);
        }

        BotMessage::query()->create([
            'bot_conversation_id' => $conversation->id,
            'direction' => BotMessage::DIRECTION_OUT,
            'sender_type' => BotMessage::SENDER_BOT,
            'body' => $replyText,
            'model_used' => $modelUsed,
            'tool_calls' => $executedToolTrace !== [] ? $executedToolTrace : null,
            'created_at' => now(),
        ]);

        $conversation->forceFill(['last_bot_reply_at' => now()])->save();

        if ($conversation->channel === BotConversation::CHANNEL_MESSENGER) {
            $this->messenger->sendText($conversation->external_user_id, $replyText);
        } else {
            $this->whatsapp->sendText($conversation->external_user_id, $replyText);
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildHistoryContents(BotConversation $conversation): array
    {
        $limit = max(4, (int) config('bot.limits.max_history_messages', 14));
        $messages = BotMessage::query()
            ->where('bot_conversation_id', $conversation->id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();

        $contents = [];
        $totalMessages = $messages->count();
        foreach ($messages as $idx => $msg) {
            $role = $msg->direction === BotMessage::DIRECTION_IN ? 'user' : 'model';
            $body = trim($msg->body);
            $inlineImages = [];

            // Attach image bytes for the latest 3 messages so follow-up questions ("এটার দাম কত?") keep visual context.
            if ($role === 'user' && ! empty($msg->attachments) && is_array($msg->attachments) && $idx >= max(0, $totalMessages - 3)) {
                foreach (array_slice($msg->attachments, 0, 2) as $att) {
                    if (is_array($att)) {
                        $fetched = $this->mediaFetcher->fetchAsInlineData($conversation->channel, $att);
                        if ($fetched !== null) {
                            $inlineImages[] = [
                                'inline_data' => [
                                    'mime_type' => $fetched['mime_type'],
                                    'data' => $fetched['data'],
                                ],
                            ];
                        }
                    }
                }
            }

            if ($body === '' && $inlineImages === []) {
                continue;
            }

            $parts = [];
            if ($body !== '') {
                $parts[] = ['text' => $body];
            }
            foreach ($inlineImages as $imgPart) {
                $parts[] = $imgPart;
            }

            // Merge consecutive messages of the same role to satisfy Gemini alternating-turn constraints.
            $lastIdx = count($contents) - 1;
            if ($lastIdx >= 0 && $contents[$lastIdx]['role'] === $role) {
                if ($body !== '' && isset($contents[$lastIdx]['parts'][0]['text'])) {
                    $contents[$lastIdx]['parts'][0]['text'] .= "\n".$body;
                } elseif ($body !== '') {
                    $contents[$lastIdx]['parts'][] = ['text' => $body];
                }
                foreach ($inlineImages as $imgPart) {
                    $contents[$lastIdx]['parts'][] = $imgPart;
                }
            } else {
                $contents[] = [
                    'role' => $role,
                    'parts' => $parts,
                ];
            }
        }

        // Ensure first turn is always 'user'
        while ($contents !== [] && $contents[0]['role'] !== 'user') {
            array_shift($contents);
        }

        return $contents;
    }

    /**
     * Never store raw OTP codes inside tool-call audit traces.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function redactSensitiveArgs(array $args): array
    {
        foreach (['otp_code', 'code', 'password', 'pin'] as $key) {
            if (array_key_exists($key, $args)) {
                $args[$key] = '***';
            }
        }

        return $args;
    }

    private function fallbackMessage(BotConversation $conversation): string
    {
        $email = (string) config('bot.support.email', 'support@vynixcore.top');
        $hoursBn = (string) config('bot.support.hours_bn', 'সকাল ১০টা – রাত ১০টা');

        return "দুঃখিত, এই মুহূর্তে আমাদের AI অ্যাসিস্ট্যান্ট সাময়িকভাবে ব্যস্ত আছে। অনুগ্রহ করে একটু পর আবার চেষ্টা করুন অথবা আমাদের সাপোর্ট টিমের সাথে যোগাযোগ করুন:\n• ইমেইল: {$email}\n• সাপোর্ট সময়: {$hoursBn}\n• ওয়েবসাইট: https://vynixcore.top/support";
    }
}
