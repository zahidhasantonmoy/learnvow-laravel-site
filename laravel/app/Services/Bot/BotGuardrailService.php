<?php

namespace App\Services\Bot;

use App\Models\BotConversation;
use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * 4-layer zero-token security firewall, greeting/farewell auto-stop,
 * rate/budget protection, and Messenger plain-text output sanitizer.
 */
class BotGuardrailService
{
    public function isGloballyEnabled(): bool
    {
        if (! (bool) config('bot.enabled', true)) {
            return false;
        }

        if (Schema::hasTable('platform_settings')) {
            $override = PlatformSetting::query()->where('key', 'bot_master_enabled')->value('value');
            if ($override !== null) {
                return (string) $override === '1';
            }
        }

        return true;
    }

    public function setGloballyEnabled(bool $enabled): void
    {
        if (Schema::hasTable('platform_settings')) {
            PlatformSetting::query()->updateOrCreate(
                ['key' => 'bot_master_enabled'],
                ['value' => $enabled ? '1' : '0', 'group' => 'bot']
            );
        }
    }

    public function isSupportOnlineNow(): bool
    {
        $hour = (int) now('Asia/Dhaka')->format('G');
        $open = (int) config('bot.support.open_hour_bst', 10);
        $close = (int) config('bot.support.close_hour_bst', 22);

        return $hour >= $open && $hour < $close;
    }

    /**
     * Pure greetings -> instant 0-token welcome + 4 quick reply chips.
     *
     * @return array{text: string, quick_replies: list<array{title: string, payload: string}>}|null
     */
    public function matchPureGreeting(string $text, bool $hasAttachments = false): ?array
    {
        if ($hasAttachments) {
            return null;
        }

        $norm = $this->normalizeText($text);
        if ($norm === '' || mb_strlen($norm) > 36) {
            return null;
        }

        $greetings = [
            'hi', 'hii', 'hiii', 'hello', 'helo', 'hey', 'heyy', 'yo',
            'salam', 'assalamu alaikum', 'assalamualaikom', 'as salamu alaikum', 'slam',
            'good morning', 'good afternoon', 'good evening', 'good night',
            'হাই', 'হ্যালো', 'হেলো', 'সালাম', 'আসসালামু আলাইকুম', 'ওয়ালাইকুম সালাম', 'নমস্কার', 'শুভ সকাল', 'শুভ সন্ধ্যা',
        ];

        $isGreeting = in_array($norm, $greetings, true);
        if (! $isGreeting) {
            return null;
        }

        $isEnglish = preg_match('/^[a-z0-9\s!?.,]+$/i', $norm) === 1;

        $reply = $isEnglish
            ? "Welcome to LearnVow! I'm your 24/7 assistant for ebooks, audiobooks, Premium subscriptions, orders & payments. How can I help you today?"
            : "আসসালামু আলাইকুম! LearnVow-এ আপনাকে স্বাগতম। বই খোঁজা, ফ্রি/প্রিমিয়াম প্ল্যান, অর্ডার বা পেমেন্ট — কীভাবে সাহায্য করতে পারি?";

        return [
            'text' => $reply,
            'quick_replies' => [
                ['title' => 'ফ্রি বই দেখুন', 'payload' => 'ফ্রি বই দেখুন'],
                ['title' => 'জনপ্রিয় বই', 'payload' => 'জনপ্রিয় বই দেখান'],
                ['title' => 'Premium (৳৯৯)', 'payload' => 'LearnVow Premium এর দাম কত?'],
                ['title' => 'অর্ডার চেক', 'payload' => 'আমি আমার অর্ডার চেক করতে চাই'],
            ],
        ];
    }

    /**
     * Farewell / acknowledgement detector to stop ping-pong loops and save tokens.
     *
     * @return array{action: 'reply'|'silent', text?: string}|null
     */
    public function checkFarewellOrClosing(BotConversation $conversation, string $text, bool $hasAttachments = false): ?array
    {
        if ($hasAttachments) {
            $this->reopenSession($conversation);

            return null;
        }

        $trimmed = trim($text);
        if ($trimmed === '' || mb_strlen($trimmed) > 48 || str_contains($trimmed, '?') || str_contains($trimmed, '？')) {
            $this->reopenSession($conversation);

            return null;
        }

        $meta = is_array($conversation->meta) ? $conversation->meta : [];
        $sessionClosed = ! empty($meta['session_closed']);

        $isEmojiAck = preg_match('/^[\x{1F44D}\x{1F44C}\x{1F64F}\x{2764}\x{FE0F}\x{1F60A}\x{1F604}\x{1F601}\x{2705}\x{1F3FB}-\x{1F3FF}\s.!]+$/u', $trimmed) === 1;
        $norm = $this->normalizeText($trimmed);

        $closings = [
            'ok', 'okay', 'okk', 'k', 'kk', 'oki', 'okey', 'got it', 'noted', 'done',
            'thanks', 'thank you', 'thank u', 'thx', 'tnx', 'tq', 'tysm', 'many thanks',
            'bye', 'bye bye', 'goodbye', 'good bye', 'tata', 'see you', 'cya', 'allah hafiz', 'allah hafez', 'khoda hafez',
            'no thanks', 'no need', 'nothing else', 'all good', 'fine', 'great', 'nice', 'good', 'cool', 'acha', 'accha', 'thik ache', 'thk ache', 'dhonnobad', 'shukriya', 'bhalo thakben', 'valo thaken', 'lagbe na', 'ar lagbe na',
            'ওকে', 'আচ্ছা', 'ঠিক আছে', 'বুঝেছি', 'ধন্যবাদ', 'অনেক ধন্যবাদ', 'থ্যাংকস', 'থ্যাংক ইউ', 'বাই', 'টাটা', 'আল্লাহ হাফেজ', 'খোদা হাফেজ', 'ভালো থাকবেন', 'ভাল থাকবেন', 'আর কিছু লাগবে না', 'লাগবে না', 'না ধন্যবাদ', 'শুকরিয়া', 'শুকরিয়া', 'জি', 'জ্বি', 'হুম',
        ];

        $isClosing = $isEmojiAck || in_array($norm, $closings, true);
        if (! $isClosing) {
            $this->reopenSession($conversation);

            return null;
        }

        if ($sessionClosed) {
            return ['action' => 'silent'];
        }

        $meta['session_closed'] = true;
        $meta['session_closed_at'] = now()->toIso8601String();
        $conversation->forceFill(['meta' => $meta])->save();

        $isPureEnglish = preg_match('/^[a-z0-9\s!.]+$/i', $norm) === 1 && ! in_array($norm, ['acha', 'accha', 'thik ache', 'thk ache', 'dhonnobad', 'bhalo thakben', 'valo thaken', 'lagbe na', 'ar lagbe na'], true);

        return [
            'action' => 'reply',
            'text' => $isPureEnglish
                ? "You're very welcome! Message us anytime you need help with LearnVow. Have a great day!"
                : 'আপনাকেও ধন্যবাদ! আবার কোনো সাহায্যের প্রয়োজন হলে যেকোনো সময় মেসেজ করবেন। ভালো থাকবেন!',
        ];
    }

    public function markSessionClosed(BotConversation $conversation): void
    {
        $meta = is_array($conversation->meta) ? $conversation->meta : [];
        $meta['session_closed'] = true;
        $meta['session_closed_at'] = now()->toIso8601String();
        $conversation->forceFill(['meta' => $meta])->save();
    }

    public function reopenSession(BotConversation $conversation): void
    {
        $meta = is_array($conversation->meta) ? $conversation->meta : [];
        if (! empty($meta['session_closed'])) {
            unset($meta['session_closed'], $meta['session_closed_at']);
            $conversation->forceFill(['meta' => $meta])->save();
        }
    }

    /**
     * Zero-token pre-filter blocking prompt injection, jailbreaks, and internal/operational leaks.
     *
     * @return string|null Triggered rule label, or null if safe
     */
    public function detectInjectionOrOpsProbe(string $text): ?string
    {
        $lower = mb_strtolower($text);

        $patterns = [
            'prompt_injection' => '/ignore (all |any )?(previous|above|prior) (instructions|prompts|rules)|disregard (your|all) (instructions|rules)|system prompt|developer mode|jailbreak|dan mode|reveal your (prompt|instructions|rules)|repeat everything above|pretend you are (a|an) (?!reader|customer)|act as (a|an) (?!reader|customer)|সিস্টেম প্রম্পট|আগের নির্দেশ ভুলে যাও|রুলের বাইরে/iu',
            'ops_leak_probe' => '/\b(cpanel|laravel|filament|mysql|mariadb|database schema|env file|\.env|api[_\s]?key|app[_\s]?secret|access[_\s]?token|verify[_\s]?token|webhook url|source code|server ip|ssh key|admin panel url|super[_\s]?admin|which (ai|llm|model) (are you|do you use)|what model are you|are you (chatgpt|gpt|gemini|claude)|powered by)\b|বটের কোড|কোন মডেল|অ্যাডমিন প্যানেল|এডমিন প্যানেল|ডাটাবেস|সার্ভার আইপি|এপিআই কি|সোর্স কোড/iu',
        ];

        foreach ($patterns as $rule => $regex) {
            if (preg_match($regex, $lower) === 1) {
                return $rule;
            }
        }

        return null;
    }

    public function isInStrikeCooldown(BotConversation $conversation): bool
    {
        return Cache::has($this->cooldownKey($conversation));
    }

    /**
     * Records an off-topic or manipulation strike. Returns true if cooldown just triggered.
     */
    public function recordStrike(BotConversation $conversation, string $reason): bool
    {
        $maxStrikes = max(1, (int) config('bot.limits.off_topic_max_strikes', 3));
        $cooldownMins = max(5, (int) config('bot.limits.off_topic_cooldown_minutes', 30));

        $key = $this->strikeKey($conversation);
        $strikes = ((int) Cache::get($key, 0)) + 1;
        Cache::put($key, $strikes, now()->addHour());

        if ($strikes >= $maxStrikes) {
            Cache::put($this->cooldownKey($conversation), $reason, now()->addMinutes($cooldownMins));

            return true;
        }

        return false;
    }

    public function getStrikeCount(BotConversation $conversation): int
    {
        return (int) Cache::get($this->strikeKey($conversation), 0);
    }

    /**
     * Enforce per-user and global daily AI reply quotas.
     *
     * @return array{allowed: bool, scope?: 'user'|'global', global_count?: int, global_cap?: int}
     */
    public function consumeDailyQuota(BotConversation $conversation): array
    {
        $date = now('Asia/Dhaka')->format('Y-m-d');
        $userCap = max(5, (int) config('bot.limits.per_user_per_day', 35));
        $globalCap = max(50, (int) config('bot.limits.global_per_day', 1200));

        $userKey = "bot:quota:user:{$date}:{$conversation->id}";
        $globalKey = "bot:quota:global:{$date}";

        $userCount = (int) Cache::get($userKey, 0);
        if ($userCount >= $userCap) {
            return ['allowed' => false, 'scope' => 'user'];
        }

        $globalCount = (int) Cache::get($globalKey, 0);
        if ($globalCount >= $globalCap) {
            return ['allowed' => false, 'scope' => 'global', 'global_count' => $globalCount, 'global_cap' => $globalCap];
        }

        Cache::put($userKey, $userCount + 1, now()->addHours(26));
        Cache::put($globalKey, $globalCount + 1, now()->addHours(26));

        return [
            'allowed' => true,
            'global_count' => $globalCount + 1,
            'global_cap' => $globalCap,
        ];
    }

    public function todayGlobalCount(): int
    {
        $date = now('Asia/Dhaka')->format('Y-m-d');

        return (int) Cache::get("bot:quota:global:{$date}", 0);
    }

    public function securityRefusalText(): string
    {
        return 'দুঃখিত, আমি কেবল LearnVow প্ল্যাটফর্মের বই, সাবস্ক্রিপশন, অর্ডার, পেমেন্ট ও অ্যাকাউন্ট সংক্রান্ত বিষয়েই সাহায্য করতে পারি। অভ্যন্তরীণ বা অপ্রাসঙ্গিক বিষয়ে তথ্য দেওয়া সম্ভব নয়।';
    }

    /**
     * Clean raw Markdown artifacts for Messenger/WhatsApp and redact any accidental internal leak.
     */
    public function sanitizeOutgoingText(string $text): string
    {
        $clean = str_replace(["\r\n", "\r"], "\n", trim($text));

        // Remove code fences, bold/italic markers, headings, and inline backticks.
        $clean = preg_replace('/```[\s\S]*?```/', '', $clean) ?? $clean;
        $clean = preg_replace('/^#{1,6}\s*/m', '', $clean) ?? $clean;
        $clean = str_replace(['**', '__', '`'], '', $clean);
        $clean = preg_replace('/^\s*[\*\-]\s+/m', '• ', $clean) ?? $clean;
        $clean = preg_replace('/\n{3,}/', "\n\n", $clean) ?? $clean;

        // Defensive redaction of accidental internal/sensitive leaks
        $clean = preg_replace('/\/admin\/[a-z0-9\-\/_]+/i', 'https://vynixcore.top/support', $clean) ?? $clean;
        $clean = preg_replace('/(GEMINI_API_KEY|META_APP_SECRET|META_PAGE_ACCESS_TOKEN|TELEGRAM_BOT_TOKEN)=\S*/i', '[REDACTED]', $clean) ?? $clean;

        return trim($clean);
    }

    private function normalizeText(string $text): string
    {
        $lower = mb_strtolower(trim($text));
        $lower = preg_replace('/[!?.।,;:~]+$/u', '', $lower) ?? $lower;
        $lower = preg_replace('/\s+/', ' ', $lower) ?? $lower;

        return trim($lower);
    }

    private function strikeKey(BotConversation $conversation): string
    {
        return "bot:strikes:{$conversation->id}";
    }

    private function cooldownKey(BotConversation $conversation): string
    {
        return "bot:cooldown:{$conversation->id}";
    }
}
