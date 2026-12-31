<?php

namespace App\Services\Bot;

use App\Models\Book;
use App\Models\MetaCommentLog;
use App\Models\MetaPublishedPost;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Handles Facebook & Instagram comments:
 * - Self-loop & duplicate idempotency guard
 * - Zero-token PII (phone/email/TrxID) & Spam/Abuse auto-hide shield
 * - Book mapping (meta_published_posts -> post caption -> comment text)
 * - Anti-spam varied Bangla public replies + Comment-to-DM Private Reply
 * - Facebook Live #ORDER keyword funnel
 * - Optional short Gemini AI reply for genuine open-ended book/plan questions
 */
class BotCommentModerationService
{
    public function __construct(
        private readonly MetaGraphSocialClient $social,
        private readonly MetaInstagramClient $instagram,
        private readonly BotGuardrailService $guardrails,
        private readonly GeminiClient $gemini,
        private readonly TelegramAlertService $telegram,
    ) {}

    /**
     * @param  array{channel: string, post_id: string, comment_id: string, parent_comment_id?: ?string, sender_id?: ?string, sender_name?: ?string, message: string}  $payload
     */
    public function process(array $payload): ?MetaCommentLog
    {
        if (! (bool) config('bot.comments.enabled', true)) {
            return null;
        }

        $channel = strtolower(trim($payload['channel'] ?? 'facebook'));
        $postId = trim((string) ($payload['post_id'] ?? ''));
        $commentId = trim((string) ($payload['comment_id'] ?? ''));
        $parentId = trim((string) ($payload['parent_comment_id'] ?? '')) ?: null;
        $senderId = trim((string) ($payload['sender_id'] ?? '')) ?: null;
        $senderName = trim((string) ($payload['sender_name'] ?? '')) ?: null;
        $message = trim((string) ($payload['message'] ?? ''));

        if ($commentId === '' || $message === '') {
            return null;
        }

        // 1. Self-loop protection: NEVER reply to our own Page/IG account.
        $ownId = $channel === 'instagram'
            ? (string) config('bot.instagram.account_id', '')
            : (string) config('bot.meta.page_id', '');
        if ($ownId !== '' && $senderId === $ownId) {
            return null;
        }

        // 2. Strict idempotency deduplication by comment_id.
        if (MetaCommentLog::query()->where('comment_id', $commentId)->exists()) {
            return null;
        }

        $log = MetaCommentLog::query()->create([
            'channel' => $channel,
            'post_id' => $postId !== '' ? $postId : 'unknown',
            'comment_id' => $commentId,
            'parent_comment_id' => $parentId,
            'sender_id' => $senderId,
            'sender_name' => $senderName,
            'message' => mb_substr($message, 0, 2000),
            'created_at' => now(),
        ]);

        // 3. Zero-Token PII Privacy Shield (Phone number, Email, or bKash/Nagad TrxID in public comment!)
        if ((bool) config('bot.comments.auto_hide_pii', true) && $this->containsSensitivePii($message)) {
            $hidden = $channel === 'facebook' ? $this->social->hideComment($commentId, true) : false;
            $dmText = "নিরাপত্তার স্বার্থে আপনার কমেন্টটি (ফোন/ইমেইল/TrxID থাকার কারণে) আমরা পাবলিক ভিউ থেকে লুকিয়ে রেখেছি।\n\nঅনুগ্রহ করে আপনার অর্ডার বা পেমেন্ট সংক্রান্ত তথ্য নিরাপদে এই ইনবক্সেই জানান — আমি এখনই সাহায্য করছি!";
            $dmSent = $this->sendPrivateDm($channel, $commentId, $dmText);

            $log->forceFill([
                'intent' => 'pii_leak',
                'action_taken' => $hidden ? 'hidden_pii' : 'flagged_pii',
                'private_dm_sent' => $dmSent,
                'is_hidden' => $hidden,
            ])->save();

            $this->telegram->notifyCommentAlert($log, '🔒 PII / Phone / TrxID Auto-Hidden');

            return $log;
        }

        // 4. Zero-Token Spam / Abuse / Phishing / Competitor Link Shield
        $spamRule = $this->detectSpamOrAbuse($message);
        if ((bool) config('bot.comments.auto_hide_spam', true) && $spamRule !== null) {
            $hidden = $channel === 'facebook' ? $this->social->hideComment($commentId, true) : false;

            $log->forceFill([
                'intent' => $spamRule,
                'action_taken' => $hidden ? 'hidden_spam' : 'flagged_spam',
                'is_hidden' => $hidden,
            ])->save();

            $this->telegram->notifyCommentAlert($log, "🛡️ {$spamRule} Auto-Hidden");

            return $log;
        }

        // 5. Match book from meta_published_posts -> post caption -> comment text
        $book = $this->resolveBook($channel, $postId, $message);
        $intent = $this->detectIntent($message);

        if ($intent === 'ignored') {
            $log->forceFill(['intent' => 'ignored', 'action_taken' => 'ignored', 'matched_book_id' => $book?->id])->save();

            return $log;
        }

        $publicReply = '';
        $privateDm = null;

        if (in_array($intent, ['buyer_price', 'live_order'], true)) {
            $publicReply = $this->pickBuyerPublicReply($intent, $book);
            $privateDm = $this->buildBuyerPrivateDm($book);
        } elseif ($intent === 'free_books') {
            $publicReply = $this->pickFreeBooksReply();
            $privateDm = "LearnVow-এ আমাদের সব ফ্রি ও পাবলিক ডোমেইন বই একদম DRM-free EPUB ফরম্যাটে পড়ুন:\nhttps://vynixcore.top/en/books?filter=free\n\nকোনো নির্দিষ্ট বই খুঁজলে এখানেই নাম লিখুন!";
        } elseif ($intent === 'question' && (bool) config('bot.comments.reply_to_questions', true)) {
            $publicReply = $this->generateShortAiReply($message, $book);
        }

        if ($publicReply === '') {
            $log->forceFill(['intent' => $intent, 'action_taken' => 'ignored', 'matched_book_id' => $book?->id])->save();

            return $log;
        }

        $replied = $this->sendPublicReply($channel, $commentId, $publicReply);

        $dmSent = false;
        if ($privateDm !== null && (bool) config('bot.comments.dm_on_buyer_intent', true) && $this->shouldSendPrivateDm($postId, $senderId)) {
            $dmSent = $this->sendPrivateDm($channel, $commentId, $privateDm);
        }

        $log->forceFill([
            'matched_book_id' => $book?->id,
            'intent' => $intent,
            'action_taken' => $dmSent ? 'replied_and_dmed' : ($replied ? 'replied_only' : 'failed'),
            'public_reply_text' => $publicReply,
            'private_dm_sent' => $dmSent,
        ])->save();

        if ($intent === 'live_order') {
            $this->telegram->notifyCommentAlert($log, '🔴 LIVE #ORDER Comment Lead');
        }

        return $log;
    }

    public function containsSensitivePii(string $text): bool
    {
        // BD mobile number (013-019xxxxxxxx), email address, or explicit TrxID label + code
        if (preg_match('/(?:\+?88)?01[3-9]\d{8}\b/', $text) === 1) {
            return true;
        }
        if (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text) === 1) {
            return true;
        }
        if (preg_match('/\b(trx\s*id|trxid|transaction\s*id)\s*[:=\-]?\s*[A-Z0-9]{6,}/i', $text) === 1) {
            return true;
        }

        return false;
    }

    public function detectSpamOrAbuse(string $text): ?string
    {
        $probe = $this->guardrails->detectInjectionOrOpsProbe($text);
        if ($probe === 'profanity_abuse') {
            return 'abuse';
        }
        if ($probe !== null) {
            return 'spam';
        }

        $lower = mb_strtolower($text);
        // External / phishing / Telegram / WhatsApp competitor spam links (allow vynixcore.top)
        if (preg_match('#(https?://(?!(?:www\.)?vynixcore\.top)|t\.me/|bit\.ly/|tinyurl\.com|wa\.me/)#i', $lower) === 1) {
            return 'spam';
        }
        if (preg_match('/\b(earn money online|crypto giveaway|betting|1xbet|baji live|free hacking|dm for promo)\b/i', $lower) === 1) {
            return 'spam';
        }

        return null;
    }

    public function detectIntent(string $text): string
    {
        $lower = mb_strtolower(trim($text));

        if (preg_match('/(#order\b|\border\b|অর্ডার করতে চাই|অর্ডার|নিতে চাই|কিনতে চাই|কিনব)/iu', $lower) === 1) {
            return 'live_order';
        }
        if (preg_match('/(\bpp\b|\bprice\b|\bdam\b|\bkoto\b|দাম কত|দাম|কত টাকা|লিংক দিন|লিংক দাও|বইটা চাই|বইটি চাই|inbox|ইনবক্স|details|বিস্তারিত)/iu', $lower) === 1) {
            return 'buyer_price';
        }
        if (preg_match('/(ফ্রি বই|ফ্রী বই|\bfree book|\bfree pdf|\bfree epub)/iu', $lower) === 1) {
            return 'free_books';
        }
        if (str_contains($text, '?') || str_contains($text, '？') || preg_match('/(কিভাবে|কীভাবে|কোথায়|কোথায়|আছে কি|পাবো|পাব|\bhow\b|\bavailable\b|\bpremium\b)/iu', $lower) === 1) {
            return 'question';
        }

        return 'ignored';
    }

    private function resolveBook(string $channel, string $postId, string $commentText): ?Book
    {
        // 1. Exact post mapping created by BookSocialPublisherService or Admin
        if ($postId !== '') {
            $mapped = MetaPublishedPost::query()
                ->where('external_post_id', $postId)
                ->with('book.author:id,pen_name')
                ->first();

            if ($mapped?->book !== null) {
                return $mapped->book;
            }

            // 2. Fallback: fetch Facebook post caption and match title
            if ($channel === 'facebook' && $this->social->isConfigured()) {
                $postData = $this->social->fetchPostMessage($postId);
                $caption = trim((string) ($postData['message'] ?? ''));
                if ($caption !== '') {
                    $found = $this->findBookInText($caption);
                    if ($found !== null) {
                        return $found;
                    }
                }
            }
        }

        // 3. Fallback: match book title mentioned directly inside the comment
        return $this->findBookInText($commentText);
    }

    private function findBookInText(string $text): ?Book
    {
        $clean = trim($text);
        if (mb_strlen($clean) < 3) {
            return null;
        }

        $books = Book::query()
            ->published()
            ->with('author:id,pen_name')
            ->select(['id', 'author_id', 'title', 'title_en', 'slug', 'price_bdt', 'is_free', 'is_subscription_included'])
            ->limit(150)
            ->get();

        $haystack = mb_strtolower($clean);
        foreach ($books as $book) {
            $t1 = mb_strtolower(trim((string) $book->title));
            $t2 = mb_strtolower(trim((string) $book->title_en));
            if (($t1 !== '' && mb_strlen($t1) >= 3 && str_contains($haystack, $t1))
                || ($t2 !== '' && mb_strlen($t2) >= 3 && str_contains($haystack, $t2))) {
                return $book;
            }
        }

        return null;
    }

    private function pickBuyerPublicReply(string $intent, ?Book $book): string
    {
        $bookLabel = $book ? "“{$book->title}”" : 'বইটির';
        $options = $intent === 'live_order'
            ? [
                "জি, {$bookLabel} অর্ডার করার সম্পূর্ণ লিংক ও বিস্তারিত আপনার ইনবক্সে পাঠিয়ে দিয়েছি!",
                "ধন্যবাদ! {$bookLabel} নেওয়ার সহজ লিংক ও ফ্রি স্যাম্পল আপনার মেসেঞ্জারে পাঠিয়ে দিয়েছি।",
                "অবশ্যই! ইনবক্স চেক করুন, {$bookLabel} অর্ডার করার বিস্তারিত পাঠিয়ে দেওয়া হয়েছে।",
            ]
            : [
                "জি, {$bookLabel} দাম ও ফ্রি ১ম অধ্যায়ের লিংক আপনার ইনবক্সে পাঠিয়ে দিয়েছি!",
                "ইনবক্স চেক করুন — {$bookLabel} বিস্তারিত, দাম এবং পড়ার লিংক পাঠিয়ে দেওয়া হয়েছে।",
                "ধন্যবাদ আগ্রহের জন্য! {$bookLabel} দাম ও বিস্তারিত তথ্য আপনার মেসেঞ্জারে পাঠিয়ে দিয়েছি।",
                "জি, {$bookLabel} মূল্য ও অর্ডার করার নিয়ম আপনার ইনবক্সে পাঠানো হয়েছে।",
            ];

        return $options[array_rand($options)];
    }

    private function pickFreeBooksReply(): string
    {
        $options = [
            'আমাদের সব ফ্রি বইয়ের তালিকা আপনার ইনবক্সে পাঠিয়ে দিয়েছি! ভিজিট করুন: https://vynixcore.top/en/books?filter=free',
            'জি, LearnVow-এ অনেক ফ্রি EPUB বই আছে! সরাসরি লিংক আপনার মেসেঞ্জারে পাঠিয়ে দিয়েছি।',
        ];

        return $options[array_rand($options)];
    }

    private function buildBuyerPrivateDm(?Book $book): string
    {
        if ($book === null) {
            return "আসসালামু আলাইকুম! আপনার কমেন্টের জন্য ধন্যবাদ।\n\nLearnVow-এর সব বই, ফ্রি স্যাম্পল ও প্রিমিয়াম প্ল্যান (৳৯৯/মাস) দেখতে ভিজিট করুন:\nhttps://vynixcore.top/bn/books\n\nকোন বইটি খুঁজছেন এখানে লিখলে আমি এখনই দাম ও লিংক জানিয়ে দিচ্ছি!";
        }

        $price = $book->is_free ? 'সম্পূর্ণ ফ্রি!' : '৳'.number_format(((int) $book->price_bdt) / 100, 0);
        $premiumNote = $book->is_subscription_included ? "\n• LearnVow Premium (৳৯৯/মাস)-এও এই বইটি অন্তর্ভুক্ত!" : '';

        return "আসসালামু আলাইকুম! আপনি {$book->title} বইটির ব্যাপারে জানতে চেয়েছেন।\n\n"
            ."• লেখক: ".($book->author?->pen_name ?: 'LearnVow')."\n"
            ."• মূল্য: {$price}{$premiumNote}\n"
            ."• ফ্রি ১ম অধ্যায় পড়ুন: https://vynixcore.top/reader/{$book->slug}\n"
            ."• বিস্তারিত ও অর্ডার: https://vynixcore.top/bn/books/{$book->slug}\n\n"
            .'এখানেই অর্ডার করতে চাইলে লিখুন: "অর্ডার করতে চাই" — আমি এখনই সাহায্য করব!';
    }

    private function generateShortAiReply(string $commentText, ?Book $book): string
    {
        $bookCtx = $book
            ? "Post is about book: {$book->title} (Price: ".($book->is_free ? 'Free' : '৳'.number_format(((int) $book->price_bdt) / 100, 0)).", URL: https://vynixcore.top/bn/books/{$book->slug})."
            : 'General LearnVow (https://vynixcore.top) Facebook post.';

        $system = "You reply publicly to a Facebook comment for LearnVow (vynixcore.top). Keep it strictly 1-2 short, warm, polite Bangla sentences (plain text, NO markdown, NO emojis unless customer used one). Only answer LearnVow book/plan/order topics. {$bookCtx}";

        try {
            $res = $this->gemini->generate($system, [['role' => 'user', 'parts' => [['text' => $commentText]]]], []);

            return $this->guardrails->sanitizeOutgoingText($res['text'] ?? '');
        } catch (Throwable $e) {
            Log::debug('Comment AI reply skipped', ['error' => $e->getMessage()]);

            return '';
        }
    }

    private function shouldSendPrivateDm(string $postId, ?string $senderId): bool
    {
        if ($senderId === null || $senderId === '') {
            return true;
        }
        $key = "bot:comment-dm:{$postId}:{$senderId}";
        if (Cache::has($key)) {
            return false;
        }
        Cache::put($key, true, now()->addHours(12));

        return true;
    }

    private function sendPublicReply(string $channel, string $commentId, string $text): bool
    {
        return $channel === 'instagram'
            ? $this->instagram->replyToComment($commentId, $text)
            : $this->social->replyToComment($commentId, $text);
    }

    private function sendPrivateDm(string $channel, string $commentId, string $text): bool
    {
        return $channel === 'instagram'
            ? $this->instagram->sendPrivateReplyToComment($commentId, $text)
            : $this->social->sendPrivateReplyToComment($commentId, $text);
    }
}
