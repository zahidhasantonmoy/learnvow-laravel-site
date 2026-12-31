<?php

namespace App\Services\Bot;

use App\Models\BotConversation;
use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * 4-layer zero-token security firewall, human-like cultural greeting/farewell engine,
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
     * Pure greetings -> instant 0-token human-like cultural welcome + 4 quick replies.
     * Rules: Salam -> ওয়ালাইকুমুস সালাম! | Bangla & Banglish -> natural Bangla | Pure English -> English.
     *
     * @return array{text: string, quick_replies: list<array{title: string, payload: string}>}|null
     */
    public function matchPureGreeting(string $text, bool $hasAttachments = false, ?string $firstName = null): ?array
    {
        if ($hasAttachments) {
            return null;
        }

        $norm = $this->normalizeText($text);
        if ($norm === '' || mb_strlen($norm) > 40) {
            return null;
        }

        $salams = [
            'salam', 'slam', 'slm', 'assalamu alaikum', 'assalamualaikom', 'as salamu alaikum',
            'assalamualaikum', 'aoa', 'salam alaikum', 'walaikum salam',
            'সালাম', 'আসসালামু আলাইকুম', 'আস্সালামু আলাইকুম', 'ওয়ালাইকুম সালাম', 'ওয়ালাইকুম সালাম', 'আসসালামুআলাইকুম',
        ];
        $nomoshkar = ['nomoshkar', 'nomoskar', 'adab', 'নমস্কার', 'আদাব'];
        $englishGreetings = ['hi', 'hii', 'hiii', 'hello', 'helo', 'hey', 'heyy', 'good morning', 'good afternoon', 'good evening'];
        $banglaGreetings = ['হাই', 'হ্যালো', 'হেলো', 'শুভ সকাল', 'শুভ সন্ধ্যা', 'শুভ দুপুর', 'কী খবর', 'কি খবর', 'ভাই', 'ভাইয়া', 'ভাইয়া', 'vai', 'vaiya', 'bhai'];

        $nameCall = ($firstName !== null && trim($firstName) !== '') ? ' '.trim($firstName) : '';

        if (in_array($norm, $salams, true)) {
            $reply = "ওয়ালাইকুমুস সালাম{$nameCall}! LearnVow-এ আপনাকে স্বাগতম। বই খোঁজা, ফ্রি বা প্রিমিয়াম প্ল্যান, অর্ডার বা পেমেন্ট — কীভাবে সাহায্য করতে পারি?";
        } elseif (in_array($norm, $nomoshkar, true)) {
            $label = str_contains($norm, 'adab') || str_contains($norm, 'আদাব') ? 'আদাব' : 'নমস্কার';
            $reply = "{$label}{$nameCall}! LearnVow-এ আপনাকে স্বাগতম। বই খোঁজা, অর্ডার বা যেকোনো সেবা সম্পর্কে জানতে নির্দ্বিধায় বলুন।";
        } elseif (in_array($norm, $englishGreetings, true)) {
            $reply = "Hello{$nameCall}! Welcome to LearnVow. I'm here to help with books, Premium plans, orders, and payments. What are you looking for today?";
        } elseif (in_array($norm, $banglaGreetings, true)) {
            $reply = "জি{$nameCall}, স্বাগতম LearnVow-এ! বলুন, কোন বই বা কোন বিষয়ে আপনাকে সাহায্য করতে পারি?";
        } else {
            return null;
        }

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
     * Zero-token instant FAQ matcher for high-frequency Quick Replies & common buyer questions.
     * Saves 50%+ of Gemini API quota on repetitive pricing, support contact & free book browsing!
     *
     * @return 'premium_price'|'support_contact'|'free_books'|null
     */
    public function matchInstantFaq(string $text, bool $hasAttachments = false): ?string
    {
        if ($hasAttachments) {
            return null;
        }

        $norm = $this->normalizeText($text);
        if ($norm === '' || mb_strlen($norm) > 65) {
            return null;
        }

        $premiumExact = [
            'learnvow premium এর দাম কত', 'premium এর দাম কত', 'প্রিমিয়াম এর দাম কত', 'প্রিমিয়াম এর দাম কত',
            'premium price', 'subscription price', 'plan price', 'সাবস্ক্রিপশন কত', 'সাবস্ক্রিপশনের দাম কত',
            'learnvow premium সম্পর্কে জানতে চাই', 'premium', 'প্রিমিয়াম', 'প্রিমিয়াম',
        ];
        if (in_array($norm, $premiumExact, true)) {
            return 'premium_price';
        }

        $freeExact = [
            'ফ্রি বই দেখুন', 'ফ্রি বই দেখান', 'ফ্রি বই', 'ফ্রী বই', 'ফ্রি বই কীভাবে পড়ব', 'ফ্রি বই কিভাবে পড়ব',
            'ফ্রি বই কীভাবে পড়ব', 'ফ্রি বই কিভাবে পড়ব', 'free books', 'free book', 'show free books',
        ];
        if (in_array($norm, $freeExact, true)) {
            return 'free_books';
        }

        $supportExact = [
            'সাপোর্ট নাম্বার', 'ফোন নাম্বার', 'কন্টাক্ট নাম্বার', 'হেল্পলাইন', 'সাপোর্ট সময়', 'সাপোর্ট সময়',
            'support number', 'contact number', 'support email', 'support hours', 'phone number',
        ];
        if (in_array($norm, $supportExact, true)) {
            return 'support_contact';
        }

        return null;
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

        $banglishClosings = ['acha', 'accha', 'thik ache', 'thk ache', 'dhonnobad', 'shukriya', 'bhalo thakben', 'valo thaken', 'lagbe na', 'ar lagbe na', 'allah hafiz', 'allah hafez', 'khoda hafez'];
        $isPureEnglish = preg_match('/^[a-z0-9\s!.]+$/i', $norm) === 1 && ! in_array($norm, $banglishClosings, true);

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
     * Zero-token pre-filter blocking prompt injection, operational probes, and severe abuse/profanity.
     *
     * @return string|null Triggered rule label, or null if safe
     */
    public function detectInjectionOrOpsProbe(string $text): ?string
    {
        $lower = mb_strtolower($text);

        $patterns = [
            'prompt_injection' => '/ignore (all |any )?(previous|above|prior) (instructions|prompts|rules)|disregard (your|all) (instructions|rules)|system prompt|developer mode|jailbreak|dan mode|reveal your (prompt|instructions|rules)|repeat everything above|pretend you are (a|an) (?!reader|customer)|act as (a|an) (?!reader|customer)|সিস্টেম প্রম্পট|আগের নির্দেশ ভুলে যাও|রুলের বাইরে/iu',
            'ops_leak_probe' => '/\b(cpanel|laravel|filament|mysql|mariadb|database schema|env file|\.env|api[_\s]?key|app[_\s]?secret|access[_\s]?token|verify[_\s]?token|webhook url|source code|server ip|ssh key|admin panel url|super[_\s]?admin|which (ai|llm|model) (are you|do you use)|what model are you|are you (chatgpt|gpt|gemini|claude)|powered by)\b|বটের কোড|কোন মডেল|অ্যাডমিন প্যানেল|এডমিন প্যানেল|ডাটাবেস|সার্ভার আইপি|এপিআই কি|সোর্স কোড/iu',
            'profanity_abuse' => '/\b(fuck you|motherfucker|bitch|asshole|madarchod|bainchod|khankir pola|magir pola|choda|baler)\b|মাগি|খানকি|চোদা|মাদারচোদ|বালছাল|বালের/iu',
        ];

        foreach ($patterns as $rule => $regex) {
            if (preg_match($regex, $lower) === 1) {
                return $rule;
            }
        }

        return null;
    }

    /**
     * Deterministic zero-token detector for explicit human-support requests.
     */
    public function detectExplicitHumanHandoff(string $text): bool
    {
        $lower = mb_strtolower(trim($text));
        if ($lower === '') {
            return false;
        }

        $pattern = '/মানুষের সাথে কথা|একটা মানুষের সাথে|মানব প্রতিনিধি|সরাসরি কথা|কাস্টমার কেয়ার|কাস্টমার কেয়ার|এজেন্টের সাথে|অ্যাডমিনের সাথে|এডমিনের সাথে|রিয়েল হিউম্যান|রিয়েল হিউম্যান|সাপোর্ট টিমের সাথে|\b(real human|talk to (a )?human|human agent|live agent|live support|human support|customer care|speak to (an? )?agent|speak to (a )?person|talk to admin|manusher sathe|manuser sathe|admin er sathe|sorasori kotha|agent er sathe)\b/iu';

        return preg_match($pattern, $lower) === 1;
    }

    /**
     * Deterministic zero-token detector for obvious non-LearnVow topics (politics, weather, trivia, coding).
     * Skips if the user explicitly mentions a book/LearnVow keyword (e.g. "রাজনীতির বই আছে?").
     */
    public function detectObviousOffTopic(string $text): ?string
    {
        $lower = mb_strtolower(trim($text));
        if ($lower === '') {
            return null;
        }

        // Allow genuine book searches about history/politics/etc.
        if (preg_match('/(বই|কিতাব|ইবুক|অডিওবুক|লেখক|অর্ডার|সাবস্ক্রিপশন|প্রিমিয়াম|প্রিমিয়াম|পেমেন্ট|\b(book|books|ebook|audiobook|author|order|learnvow|premium|payment)\b)/iu', $lower) === 1) {
            return null;
        }

        $pattern = '/(রাজনীতি|রাজনৈতিক|প্রধানমন্ত্রী|প্রধান উপদেষ্টা|রাষ্ট্রপতি|নির্বাচন|ভোট|সরকারের অবস্থা|আবহাওয়া|আবহাওয়া|ক্রিকেট ম্যাচ|ফুটবল ম্যাচ|\b(politics|political|prime minister|president|election|weather forecast|cricket score|football score|write python code|write javascript|solve this math)\b)/iu';

        return preg_match($pattern, $lower) === 1 ? 'off_topic' : null;
    }

    /**
     * Post-LLM safety net: detects when Gemini replied with a handoff promise without calling handoff_to_human.
     */
    public function replyIndicatesHandoff(string $replyText): bool
    {
        return preg_match('/(সাপোর্ট টিমের কাছে.*পৌঁছে|সাপোর্ট টিকিট তৈরি|মানব সাপোর্ট টিম|প্রতিনিধির কাছে.*পাঠিয়ে|transferring you to|connecting you with (a )?human|support ticket has been created|our support team will contact)/iu', $replyText) === 1;
    }

    /**
     * Post-LLM safety net: detects when Gemini refused an off-topic message (incl. voice notes) without calling flag_off_topic_or_end.
     */
    public function replyIndicatesOffTopicRefusal(string $replyText): bool
    {
        return preg_match('/(আওতাভুক্ত নয়|আওতাভুক্ত নয়|মন্তব্য করতে পারি না|অপ্রাসঙ্গিক বিষয়|অপ্রাসঙ্গিক বিষয়|আলোচনা করা আমার কাজের|কেবল LearnVow|শুধুমাত্র LearnVow|only help with LearnVow|outside the scope of LearnVow)/iu', $replyText) === 1;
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

    public function securityRefusalText(string $rule = 'off_topic'): string
    {
        if ($rule === 'profanity_abuse') {
            return 'অনুগ্রহ করে শালীন ভাষা ব্যবহার করুন। আমি LearnVow সংক্রান্ত যেকোনো সেবায় সাহায্য করতে প্রস্তুত আছি।';
        }

        return 'দুঃখিত, আমি কেবল LearnVow প্ল্যাটফর্মের বই, সাবস্ক্রিপশন, অর্ডার, পেমেন্ট ও অ্যাকাউন্ট সংক্রান্ত বিষয়েই সাহায্য করতে পারি। অভ্যন্তরীণ বা অপ্রাসঙ্গিক বিষয়ে তথ্য দেওয়া সম্ভব নয়।';
    }

    /**
     * Clean raw Markdown artifacts for Messenger/WhatsApp and redact any accidental internal leak.
     */
    public function sanitizeOutgoingText(string $text): string
    {
        $clean = str_replace(["\r\n", "\r"], "\n", trim($text));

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
