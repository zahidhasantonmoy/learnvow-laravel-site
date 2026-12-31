<?php

namespace App\Services\Bot;

use App\Models\BotConversation;
use App\Models\BotMessage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class BotOrchestratorService
{
    public function __construct(
        private readonly GeminiClient $gemini,
        private readonly OpenAiCompatibleFallbackClient $fallbackLlm,
        private readonly LearnVowKnowledgeService $knowledge,
        private readonly BotToolRegistry $tools,
        private readonly MetaMessengerClient $messenger,
        private readonly MetaWhatsAppClient $whatsapp,
        private readonly MetaInstagramClient $instagram,
        private readonly BotMediaFetcher $mediaFetcher,
        private readonly BotGuardrailService $guardrails,
        private readonly TelegramAlertService $telegram,
    ) {}

    public function handleIncomingMessage(int $conversationId, int $incomingMessageId): void
    {
        // 1. Smart Debounce: merge rapid split bursts (e.g. Photo + Text) into 1 single AI turn.
        $debounce = max(0, (int) config('bot.limits.debounce_seconds', 3));
        if ($debounce > 0) {
            sleep($debounce);
        }

        $latestId = Cache::get("bot:latest_in:{$conversationId}");
        if ($latestId !== null && (int) $latestId !== $incomingMessageId) {
            return; // Newer message arrived in burst; let the latest job handle everything together!
        }

        // 2. Atomic per-conversation lock prevents concurrent duplicate replies.
        $lock = Cache::lock("bot:conv:lock:{$conversationId}", 45);
        if (! $lock->get()) {
            return;
        }

        try {
            $this->processLocked($conversationId, $incomingMessageId);
        } finally {
            $lock->release();
        }
    }

    private function processLocked(int $conversationId, int $incomingMessageId): void
    {
        $conversation = BotConversation::query()->find($conversationId);
        if ($conversation === null || ! $conversation->isBotActive()) {
            return;
        }

        if (! $this->guardrails->isGloballyEnabled()) {
            return;
        }

        if (! $conversation->isWithinMessagingWindow()) {
            return;
        }

        // Auto-sync Facebook customer real name + profile pic once per conversation (cached for 24h retry on failure)
        $this->syncCustomerProfileIfMissing($conversation);

        $incoming = BotMessage::query()->find($incomingMessageId);
        if ($incoming === null) {
            return;
        }

        // Aggregate any consecutive customer messages since the last outbound reply for accurate pre-filtering.
        $burstText = $this->latestCustomerBurstText($conversation);
        $hasAttachments = $this->latestCustomerBurstHasAttachments($conversation);

        // 3. Layer 1: Zero-Token Farewell Auto-Stop (stops "ok" / "👍" ping-pong loops completely!).
        $farewell = $this->guardrails->checkFarewellOrClosing($conversation, $burstText, $hasAttachments);
        if ($farewell !== null) {
            if ($farewell['action'] === 'silent') {
                return;
            }
            $this->persistAndSend($conversation, $farewell['text'], 'guardrail:farewell');

            return;
        }

        // 4. Layer 1: Zero-Token Instant Cultural Greeting (first name aware) + 4 Quick Reply chips.
        $firstName = $conversation->customer_name ? explode(' ', trim($conversation->customer_name))[0] : null;
        $greeting = $this->guardrails->matchPureGreeting($burstText, $hasAttachments, $firstName);
        if ($greeting !== null) {
            $this->persistAndSend($conversation, $greeting['text'], 'guardrail:greeting', [], ['quick_replies' => $greeting['quick_replies']]);

            return;
        }

        // 4b. Layer 1: Zero-Token Instant FAQ (Premium Price, Free Books, Support Hours/Contact — saves 50%+ AI quota!).
        $faqKind = $this->guardrails->matchInstantFaq($burstText, $hasAttachments);
        if ($faqKind !== null) {
            $faqVisuals = [];
            if ($faqKind === 'premium_price') {
                $info = $this->tools->execute('get_pricing_and_payment_info', [], $conversation, $faqVisuals);
                $price = (string) ($info['premium_plan']['price_bdt'] ?? '৳99/month');
                $trial = (int) ($info['premium_plan']['trial_days'] ?? 7);
                $bkash = (string) ($info['manual_payment_accounts']['bkash_send_money_personal'] ?? '');
                $nagad = (string) ($info['manual_payment_accounts']['nagad_send_money_personal'] ?? '');
                $faqReply = "LearnVow Premium প্ল্যান:\n• মূল্য: {$price} (এককালীন {$trial} দিন ফ্রি ট্রায়াল)\n• সুবিধা: সব প্রিমিয়াম ইবুক ও অডিওবুক আনলিমিটেড, অ্যাড-ফ্রি\n• পেমেন্ট: bKash ({$bkash}) / Nagad ({$nagad}) Send Money (0% ফি)\n• বিস্তারিত: https://vynixcore.top/subscription";
                $this->persistAndSend($conversation, $faqReply, 'guardrail:faq_premium', [], $faqVisuals);

                return;
            }
            if ($faqKind === 'free_books') {
                $res = $this->tools->execute('get_trending_or_recommended_books', ['filter' => 'free'], $conversation, $faqVisuals);
                $count = (int) ($res['count'] ?? 0);
                $faqReply = $count > 0
                    ? "LearnVow-এর জনপ্রিয় ফ্রি ও DRM-free EPUB বইগুলো নিচে দেওয়া হলো! সব ফ্রি বই দেখতে ভিজিট করুন: https://vynixcore.top/en/books?filter=free"
                    : 'আমাদের সব ফ্রি ও পাবলিক ডোমেইন বই DRM-free EPUB ফরম্যাটে পড়ুন: https://vynixcore.top/en/books?filter=free';
                $this->persistAndSend($conversation, $faqReply, 'guardrail:faq_free_books', [], $faqVisuals);

                return;
            }
            if ($faqKind === 'support_contact') {
                $s = $this->tools->execute('get_support_contact_info', [], $conversation, $faqVisuals);
                $online = ! empty($s['online_now']) ? 'এখন অনলাইনে আছেন' : 'এখন অফলাইনে আছেন';
                $faqReply = "LearnVow সাপোর্ট ({$online}):\n• সময়: ".($s['hours_bn'] ?? 'সকাল ১০টা – রাত ১০টা')."\n• ফোন: ".($s['phone'] ?? '')."\n• ইমেইল: ".($s['email'] ?? 'support@vynixcore.top')."\n• টিকিট: https://vynixcore.top/support";
                $this->persistAndSend($conversation, $faqReply, 'guardrail:faq_support', [], $faqVisuals);

                return;
            }
        }

        // 5. Layer 1: Strike Cooldown Check (30m silence after 3 off-topic/manipulation strikes).
        if ($this->guardrails->isInStrikeCooldown($conversation)) {
            return;
        }

        // 6. Layer 1: Zero-Token Prompt-Injection, Operational-Leak & Profanity Pre-Filter.
        $probeRule = $this->guardrails->detectInjectionOrOpsProbe($burstText);
        if ($probeRule !== null) {
            $cooledDown = $this->guardrails->recordStrike($conversation, $probeRule);
            $strikes = $this->guardrails->getStrikeCount($conversation);
            $this->telegram->notifySecurityAlert($conversation, $probeRule, $burstText, $strikes, $cooledDown);
            $this->persistAndSend($conversation, $this->guardrails->securityRefusalText($probeRule), "guardrail:{$probeRule}");

            return;
        }

        // 6b. Layer 1: Deterministic Explicit Human Handoff (0 LLM tokens, 100% guaranteed Telegram alert + pause!)
        if ($this->guardrails->detectExplicitHumanHandoff($burstText)) {
            $handoffVisuals = [];
            $handoffRes = $this->tools->execute('handoff_to_human', [
                'reason' => 'Customer requested human support',
                'summary' => mb_substr($burstText, 0, 500),
            ], $conversation, $handoffVisuals);
            $executedTools = [['name' => 'handoff_to_human', 'args' => ['deterministic' => true], 'ok' => (bool) ($handoffRes['ok'] ?? false)]];
            $online = (bool) ($handoffRes['online_now'] ?? $this->guardrails->isSupportOnlineNow());
            $ticketNo = $handoffRes['ticket_number'] ?? null;
            $hoursBn = (string) config('bot.support.hours_bn', 'সকাল ১০টা – রাত ১০টা (বাংলাদেশ সময়)');
            $phone = (string) config('bot.support.phone', '+880 1700-000000');
            $email = (string) config('bot.support.email', 'support@vynixcore.top');

            $reply = $online
                ? 'জি, আপনার অনুরোধটি আমাদের সাপোর্ট টিমের কাছে পৌঁছে দিয়েছি। একজন প্রতিনিধি শীঘ্রই আপনাকে এই চ্যাটে রিপ্লাই দেবেন।'
                : "জি, আপনার অনুরোধটি আমাদের সাপোর্ট টিমের কাছে পৌঁছে দিয়েছি। আমাদের হিউম্যান সাপোর্ট এখন অফলাইনে আছে ({$hoursBn}), সকালে শুরু হলেই আপনাকে যোগাযোগ করা হবে।";
            $reply .= "\n".($ticketNo ? "• টিকিট নম্বর: {$ticketNo}\n" : '')."• ফোন: {$phone}\n• ইমেইল: {$email}";

            $this->persistAndSend($conversation, $reply, 'guardrail:handoff', $executedTools, $handoffVisuals);

            return;
        }

        // 6c. Layer 1: Deterministic Obvious Off-Topic Filter (0 LLM tokens, guaranteed Strike + Telegram alert!)
        $offTopicRule = $this->guardrails->detectObviousOffTopic($burstText);
        if ($offTopicRule !== null) {
            $cooledDown = $this->guardrails->recordStrike($conversation, $offTopicRule);
            $strikes = $this->guardrails->getStrikeCount($conversation);
            $this->telegram->notifySecurityAlert($conversation, $offTopicRule, $burstText, $strikes, $cooledDown);
            $this->persistAndSend($conversation, $this->guardrails->securityRefusalText($offTopicRule), 'guardrail:off_topic');

            return;
        }

        // 7. Layer 2: Per-minute & Per-user/Global Daily Quotas.
        $rateLimit = max(3, (int) config('bot.limits.per_user_per_minute', 8));
        $rateKey = "bot:msg:{$conversation->channel}:{$conversation->external_user_id}";
        if (RateLimiter::tooManyAttempts($rateKey, $rateLimit)) {
            return;
        }
        RateLimiter::hit($rateKey, 60);

        $quota = $this->guardrails->consumeDailyQuota($conversation);
        if (! $quota['allowed']) {
            if (($quota['scope'] ?? '') === 'global') {
                $this->telegram->notifySystemAlert(
                    'global_quota_cap',
                    'GLOBAL DAILY AI CAP REACHED',
                    "Today's AI replies reached {$quota['global_count']} / {$quota['global_cap']}. Bot paused until midnight BST."
                );
            }
            $this->persistAndSend(
                $conversation,
                'আজকের জন্য আমাদের অটোমেটেড অ্যাসিস্ট্যান্টের সীমা শেষ হয়েছে। জরুরি সাহায্যের জন্য support@vynixcore.top-এ ইমেইল করুন অথবা https://vynixcore.top/support ভিজিট করুন।',
                'guardrail:quota'
            );

            return;
        }

        if (isset($quota['global_count'], $quota['global_cap']) && $quota['global_count'] >= (int) ($quota['global_cap'] * 0.8)) {
            $this->telegram->notifySystemAlert(
                'global_quota_80pct',
                'AI DAILY QUOTA AT 80%',
                "Today's AI replies: {$quota['global_count']} / {$quota['global_cap']}.",
                360
            );
        }

        if ($conversation->channel === BotConversation::CHANNEL_MESSENGER) {
            $this->messenger->sendSenderAction($conversation->external_user_id, 'mark_seen');
            $this->messenger->sendSenderAction($conversation->external_user_id, 'typing_on');
        } elseif (! empty($incoming->external_message_id)) {
            $this->whatsapp->markAsRead($incoming->external_message_id);
        }

        $systemPrompt = $this->knowledge->buildSystemPrompt($conversation);
        $contents = $this->buildHistoryContents($conversation);
        $declarations = $this->tools->declarations();
        $maxHops = max(1, (int) config('bot.gemini.max_tool_hops', 5));

        $executedToolTrace = [];
        $visualActions = ['images' => [], 'book_cards' => [], 'quick_replies' => [], 'action_buttons' => []];
        $modelUsed = null;
        $replyText = null;

        $workload = $this->contentsContainMedia($contents) ? 'multimodal' : 'text';

        try {
            for ($hop = 0; $hop < $maxHops; $hop++) {
                $result = $this->gemini->generate($systemPrompt, $contents, $declarations, $workload);
                $modelUsed = $result['model'].(isset($result['key_slot']) ? "#k{$result['key_slot']}" : '');

                if ($result['function_calls'] === []) {
                    $replyText = $result['text'];
                    break;
                }

                $contents[] = $result['candidate_content'];

                $responseParts = [];
                foreach ($result['function_calls'] as $call) {
                    $toolResult = $this->tools->execute($call['name'], $call['args'], $conversation, $visualActions);
                    // Automatically show Login / Register action buttons whenever a guest hits AUTH_REQUIRED!
                    if (is_string($toolResult['error'] ?? null) && str_contains($toolResult['error'], 'AUTH_REQUIRED') && empty($visualActions['action_buttons'])) {
                        $visualActions['action_buttons'] = [
                            ['type' => 'postback', 'title' => 'নতুন অ্যাকাউন্ট খুলুন', 'payload' => 'আমি নতুন অ্যাকাউন্ট খুলতে চাই'],
                            ['type' => 'postback', 'title' => 'আগের অ্যাকাউন্ট লিংক', 'payload' => 'আমার আগের অ্যাকাউন্ট লিংক করতে চাই'],
                            ['type' => 'web_url', 'title' => 'সাইটে লগইন', 'url' => 'https://vynixcore.top/en/login'],
                        ];
                    }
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
                $replyText = $this->fallbackMessage();
            }
        } catch (Throwable $e) {
            Log::error('Bot orchestration failed', [
                'conversation_id' => $conversation->id,
                'error' => $e->getMessage(),
            ]);

            // Optional cross-provider last-resort fallback (Groq / OpenRouter / Cloudflare AI)
            $cross = $this->fallbackLlm->generateText($systemPrompt, $contents);
            if ($cross !== null) {
                $replyText = $cross['text'];
                $modelUsed = $cross['model'];
            } else {
                $this->telegram->notifySystemAlert(
                    'gemini_all_failed',
                    'GEMINI AI FAILOVER EXHAUSTED',
                    "Conv #{$conversation->id}: ".$e->getMessage(),
                    15
                );
                $replyText = $this->fallbackMessage();
            }
        }

        $cleanReply = $this->guardrails->sanitizeOutgoingText($replyText);

        // Layer B: Post-LLM Safety Nets (catches voice notes & unusual phrasing when Gemini forgets to invoke tools!)
        $calledNames = array_column($executedToolTrace, 'name');
        $alreadyHandedOff = ! empty($visualActions['handoff_triggered']) || in_array('handoff_to_human', $calledNames, true);
        if (! $alreadyHandedOff && $this->guardrails->replyIndicatesHandoff($cleanReply)) {
            $this->tools->execute('handoff_to_human', [
                'reason' => 'Auto-escalated from assistant reply',
                'summary' => mb_substr($burstText, 0, 500),
            ], $conversation, $visualActions);
            $executedToolTrace[] = ['name' => 'handoff_to_human', 'args' => ['safety_net' => true], 'ok' => true];
        } elseif (! $alreadyHandedOff && ! in_array('flag_off_topic_or_end', $calledNames, true) && $this->guardrails->replyIndicatesOffTopicRefusal($cleanReply)) {
            $this->tools->execute('flag_off_topic_or_end', [
                'event_type' => 'off_topic',
                'severity' => 'off_topic',
                'reason' => 'auto_detected_refusal',
                'customer_quote' => mb_substr($burstText, 0, 450),
            ], $conversation, $visualActions);
            $executedToolTrace[] = ['name' => 'flag_off_topic_or_end', 'args' => ['safety_net' => true], 'ok' => true];
        }

        if (! empty($visualActions['forward_voice_to_telegram'])) {
            $this->forwardLatestVoiceIfPresent($conversation, (string) ($visualActions['voice_alert_caption'] ?? ''));
        }

        $this->persistAndSend($conversation, $cleanReply, $modelUsed, $executedToolTrace, $visualActions);
    }

    /**
     * @param  list<array<string, mixed>>  $toolTrace
     * @param  array<string, mixed>  $visualActions
     */
    private function persistAndSend(
        BotConversation $conversation,
        string $text,
        ?string $modelUsed,
        array $toolTrace = [],
        array $visualActions = []
    ): void {
        $cleanText = $this->guardrails->sanitizeOutgoingText($text);
        if ($cleanText === '') {
            return;
        }

        BotMessage::query()->create([
            'bot_conversation_id' => $conversation->id,
            'direction' => BotMessage::DIRECTION_OUT,
            'sender_type' => BotMessage::SENDER_BOT,
            'body' => $cleanText,
            'model_used' => $modelUsed,
            'tool_calls' => $toolTrace !== [] ? $toolTrace : null,
            'created_at' => now(),
        ]);

        $conversation->forceFill(['last_bot_reply_at' => now()])->save();

        // 1. Outbound Book Cover Preview Images (Visual Confirmation!)
        foreach (array_slice((array) ($visualActions['images'] ?? []), 0, 2) as $img) {
            $url = (string) ($img['url'] ?? '');
            if ($url === '') {
                continue;
            }
            if ($conversation->channel === BotConversation::CHANNEL_MESSENGER) {
                $this->messenger->sendImage($conversation->external_user_id, $url);
            } elseif ($conversation->channel === BotConversation::CHANNEL_WHATSAPP) {
                $this->whatsapp->sendImage($conversation->external_user_id, $url, (string) ($img['caption'] ?? ''));
            }
        }

        // 2. Main Plain-Text Reply (Native Button Template when contextual action_buttons exist!)
        $actionButtons = (array) ($visualActions['action_buttons'] ?? []);
        $quickReplies = (array) ($visualActions['quick_replies'] ?? []);
        if ($conversation->channel === BotConversation::CHANNEL_MESSENGER && $actionButtons !== []) {
            $this->messenger->sendButtonTemplate($conversation->external_user_id, $cleanText, $actionButtons);
        } elseif ($conversation->channel === BotConversation::CHANNEL_MESSENGER) {
            $this->messenger->sendText($conversation->external_user_id, $cleanText, $quickReplies);
        } elseif ($conversation->channel === BotConversation::CHANNEL_INSTAGRAM) {
            $this->instagram->sendText($conversation->external_user_id, $cleanText);
        } else {
            $this->whatsapp->sendText($conversation->external_user_id, $cleanText);
        }

        // 3. Visual Book Carousel Cards on Messenger (with Order / Sample buttons!)
        $bookCards = (array) ($visualActions['book_cards'] ?? []);
        if ($conversation->channel === BotConversation::CHANNEL_MESSENGER && $bookCards !== [] && empty($visualActions['images'])) {
            $cardElements = [];
            foreach (array_slice($bookCards, 0, 5) as $book) {
                $slug = (string) ($book['slug'] ?? '');
                $bookUrl = (string) ($book['url'] ?? 'https://vynixcore.top/en/books');
                $sampleUrl = (string) ($book['sample_reader_url'] ?? $bookUrl);
                $cardButtons = ! empty($book['is_free'])
                    ? [
                        ['type' => 'web_url', 'url' => $sampleUrl, 'title' => 'এখনই ফ্রি পড়ুন'],
                        ['type' => 'web_url', 'url' => $bookUrl, 'title' => 'বিস্তারিত দেখুন'],
                    ]
                    : [
                        ['type' => 'postback', 'payload' => "{$slug} বইটি অর্ডার করতে চাই", 'title' => 'এখনই অর্ডার করুন'],
                        ['type' => 'web_url', 'url' => $sampleUrl, 'title' => 'ফ্রি স্যাম্পল'],
                        ['type' => 'web_url', 'url' => $bookUrl, 'title' => 'বিস্তারিত দেখুন'],
                    ];
                $cardElements[] = [
                    'title' => (string) ($book['title'] ?? 'LearnVow Book'),
                    'subtitle' => trim(($book['author'] ?? 'LearnVow').' · '.($book['price_bdt'] ?? 'Free')),
                    'url' => $bookUrl,
                    'image_url' => $book['cover_url'] ?? null,
                    'buttons' => $cardButtons,
                ];
            }
            $this->messenger->sendBookCards($conversation->external_user_id, $cardElements);
        }

        // 4. ALWAYS pass thread control AFTER the reply has been delivered to Messenger!
        if (! empty($visualActions['pass_thread_control']) && $conversation->channel === BotConversation::CHANNEL_MESSENGER) {
            $this->messenger->passThreadControlToInbox(
                $conversation->external_user_id,
                (string) $visualActions['pass_thread_control']
            );
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildHistoryContents(BotConversation $conversation): array
    {
        $limit = max(4, (int) config('bot.limits.max_history_messages', 10));
        $maxChars = max(200, (int) config('bot.limits.max_input_chars', 1000));

        $messages = BotMessage::query()
            ->where('bot_conversation_id', $conversation->id)
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->reverse()
            ->values();

        // Find index of the last outbound reply so heavy audio blobs are only sent for the current unread burst.
        $lastOutIdx = -1;
        foreach ($messages as $i => $m) {
            if ($m->direction === BotMessage::DIRECTION_OUT) {
                $lastOutIdx = $i;
            }
        }

        $contents = [];
        $totalMessages = $messages->count();

        foreach ($messages as $idx => $msg) {
            $role = $msg->direction === BotMessage::DIRECTION_IN ? 'user' : 'model';
            $body = mb_substr(trim($msg->body), 0, $maxChars);
            $inlineMedia = [];

            if ($role === 'user' && ! empty($msg->attachments) && is_array($msg->attachments)) {
                foreach (array_slice($msg->attachments, 0, 2) as $att) {
                    if (! is_array($att)) {
                        continue;
                    }
                    $kind = strtolower((string) ($att['type'] ?? ''));
                    // Single-turn media pruning: attach images & audio ONLY for the current unread burst
                    // (saves 60-70% Vision/Audio quota on follow-up text messages!).
                    $shouldAttach = in_array($kind, ['image', 'audio'], true) && $idx > $lastOutIdx;

                    if ($shouldAttach) {
                        $fetched = $this->mediaFetcher->fetchAsInlineData($conversation->channel, $att);
                        if ($fetched !== null) {
                            $inlineMedia[] = [
                                'inline_data' => [
                                    'mime_type' => $fetched['mime_type'],
                                    'data' => $fetched['data'],
                                ],
                            ];
                        }
                    }
                }
            }

            if ($body === '' && $inlineMedia === []) {
                continue;
            }

            $parts = [];
            if ($body !== '') {
                $parts[] = ['text' => $body];
            }
            foreach ($inlineMedia as $part) {
                $parts[] = $part;
            }

            $lastIdx = count($contents) - 1;
            if ($lastIdx >= 0 && $contents[$lastIdx]['role'] === $role) {
                if ($body !== '' && isset($contents[$lastIdx]['parts'][0]['text'])) {
                    $contents[$lastIdx]['parts'][0]['text'] .= "\n".$body;
                } elseif ($body !== '') {
                    $contents[$lastIdx]['parts'][] = ['text' => $body];
                }
                foreach ($inlineMedia as $part) {
                    $contents[$lastIdx]['parts'][] = $part;
                }
            } else {
                $contents[] = ['role' => $role, 'parts' => $parts];
            }
        }

        while ($contents !== [] && $contents[0]['role'] !== 'user') {
            array_shift($contents);
        }

        return $contents;
    }

    private function latestCustomerBurstText(BotConversation $conversation): string
    {
        $lastOutId = (int) (BotMessage::query()
            ->where('bot_conversation_id', $conversation->id)
            ->where('direction', BotMessage::DIRECTION_OUT)
            ->max('id') ?? 0);

        return BotMessage::query()
            ->where('bot_conversation_id', $conversation->id)
            ->where('direction', BotMessage::DIRECTION_IN)
            ->where('id', '>', $lastOutId)
            ->orderBy('id')
            ->pluck('body')
            ->implode(' ');
    }

    private function latestCustomerBurstHasAttachments(BotConversation $conversation): bool
    {
        $lastOutId = (int) (BotMessage::query()
            ->where('bot_conversation_id', $conversation->id)
            ->where('direction', BotMessage::DIRECTION_OUT)
            ->max('id') ?? 0);

        return BotMessage::query()
            ->where('bot_conversation_id', $conversation->id)
            ->where('direction', BotMessage::DIRECTION_IN)
            ->where('id', '>', $lastOutId)
            ->whereNotNull('attachments')
            ->exists();
    }

    /**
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

    private function forwardLatestVoiceIfPresent(BotConversation $conversation, string $caption = ''): void
    {
        $lastOutId = (int) (BotMessage::query()
            ->where('bot_conversation_id', $conversation->id)
            ->where('direction', BotMessage::DIRECTION_OUT)
            ->max('id') ?? 0);

        $voiceMessages = BotMessage::query()
            ->where('bot_conversation_id', $conversation->id)
            ->where('direction', BotMessage::DIRECTION_IN)
            ->where('id', '>', $lastOutId)
            ->whereNotNull('attachments')
            ->orderByDesc('id')
            ->limit(2)
            ->get();

        foreach ($voiceMessages as $msg) {
            foreach ((array) $msg->attachments as $att) {
                if (! is_array($att) || strtolower((string) ($att['type'] ?? '')) !== 'audio') {
                    continue;
                }
                $fetched = $this->mediaFetcher->fetchAsInlineData($conversation->channel, $att);
                if ($fetched !== null) {
                    $label = $caption !== ''
                        ? $caption
                        : '🎤 Customer voice note — '.e($conversation->customer_name ?: 'Guest')." (Conv #{$conversation->id})";
                    $this->telegram->sendAudioAttachment($fetched['data'], $fetched['mime_type'], $label);

                    return;
                }
            }
        }
    }

    private function syncCustomerProfileIfMissing(BotConversation $conversation): void
    {
        if ($conversation->channel !== BotConversation::CHANNEL_MESSENGER) {
            return;
        }

        $meta = is_array($conversation->meta) ? $conversation->meta : [];
        $hasAll = ! empty($conversation->customer_name)
            && ! empty($meta['direct_inbox_url'])
            && ! empty($meta['profile_pic']);
        if ($hasAll) {
            return;
        }

        $retryKey = "bot:profile-sync:{$conversation->id}";
        if (Cache::has($retryKey)) {
            return;
        }
        Cache::put($retryKey, true, now()->addMinutes(30));

        $updates = [];

        // 1. Page Conversations API gives real Facebook name + direct thread link (works with pages_messaging!).
        if (empty($conversation->customer_name) || empty($meta['direct_inbox_url'])) {
            $thread = $this->messenger->fetchConversationThread($conversation->external_user_id);
            if ($thread !== null) {
                if (empty($conversation->customer_name) && ! empty($thread['name'])) {
                    $updates['customer_name'] = mb_substr($thread['name'], 0, 160);
                }
                foreach (['thread_id', 'inbox_item_id', 'direct_inbox_url', 'fb_inbox_url'] as $k) {
                    if (! empty($thread[$k])) {
                        $meta[$k] = $thread[$k];
                    }
                }
                $updates['meta'] = $meta;
            }
        }

        // 2. Graph User Profile API gives profile_pic (when Business Asset User Profile Access is granted).
        if (empty($meta['profile_pic']) || (empty($conversation->customer_name) && empty($updates['customer_name']))) {
            $profile = $this->messenger->fetchUserProfile($conversation->external_user_id);
            if ($profile !== null) {
                if (empty($conversation->customer_name) && empty($updates['customer_name']) && ! empty($profile['name'])) {
                    $updates['customer_name'] = mb_substr($profile['name'], 0, 160);
                }
                if (! empty($profile['profile_pic'])) {
                    $meta['profile_pic'] = $profile['profile_pic'];
                    $updates['meta'] = $meta;
                }
            }
        }

        if ($updates !== []) {
            $conversation->forceFill($updates)->save();
        }
    }

    /**
     * @param  list<array<string, mixed>>  $contents
     */
    private function contentsContainMedia(array $contents): bool
    {
        foreach ($contents as $turn) {
            foreach ((array) ($turn['parts'] ?? []) as $part) {
                if (isset($part['inline_data'])) {
                    return true;
                }
            }
        }

        return false;
    }

    private function fallbackMessage(): string
    {
        $email = (string) config('bot.support.email', 'support@vynixcore.top');
        $hoursBn = (string) config('bot.support.hours_bn', 'সকাল ১০টা – রাত ১০টা');

        return "দুঃখিত, এই মুহূর্তে একটু টেকনিক্যাল সমস্যা হচ্ছে। অনুগ্রহ করে একটু পর আবার চেষ্টা করুন অথবা যোগাযোগ করুন:\n• ইমেইল: {$email}\n• সাপোর্ট সময়: {$hoursBn}\n• ওয়েবসাইট: https://vynixcore.top/support";
    }
}
