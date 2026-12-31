<?php

namespace App\Services\Bot;

use App\Models\Book;
use App\Models\MetaPublishedPost;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Publishes newly launched LearnVow books to the Facebook Page and saves the
 * post_id -> book_id mapping so Comment-to-DM replies instantly match the right book.
 */
class BookSocialPublisherService
{
    public function __construct(
        private readonly MetaGraphSocialClient $social,
        private readonly TelegramAlertService $telegram,
    ) {}

    public function buildCaption(Book $book): string
    {
        $book->loadMissing(['author:id,pen_name', 'category:id,name,name_en']);
        $author = $book->author?->pen_name ?: 'LearnVow';
        $price = $book->is_free ? 'সম্পূর্ণ ফ্রি!' : '৳'.number_format(((int) $book->price_bdt) / 100, 0);
        $premiumNote = $book->is_subscription_included ? "\n• LearnVow Premium (৳৯৯/মাস)-এ অন্তর্ভুক্ত!" : '';
        $summary = mb_substr(trim(strip_tags((string) ($book->description ?: $book->description_en ?: ''))), 0, 260);
        $url = "https://vynixcore.top/bn/books/{$book->slug}";
        $sampleUrl = "https://vynixcore.top/reader/{$book->slug}";

        $lines = [
            "নতুন বই প্রকাশিত হয়েছে LearnVow-এ!",
            '',
            "বই: {$book->title}",
            "লেখক: {$author}",
            "মূল্য: {$price}{$premiumNote}",
        ];
        if ($summary !== '') {
            $lines[] = '';
            $lines[] = $summary.(mb_strlen($summary) >= 260 ? '...' : '');
        }
        $lines[] = '';
        $lines[] = "ফ্রি ১ম অধ্যায় পড়ুন: {$sampleUrl}";
        $lines[] = "বিস্তারিত ও অর্ডার: {$url}";
        $lines[] = '';
        $lines[] = 'দাম বা অর্ডার লিংক ইনবক্সে পেতে নিচে কমেন্টে লিখুন: pp অথবা #ORDER';

        return implode("\n", $lines);
    }

    public function handleNewlyPublished(Book $book): void
    {
        $mode = strtolower((string) config('bot.social_publish.auto_post_mode', 'approval'));
        if ($mode === 'off' || app()->runningUnitTests()) {
            return;
        }

        if (MetaPublishedPost::query()->where('book_id', $book->id)->where('channel', MetaPublishedPost::CHANNEL_FACEBOOK)->exists()) {
            return;
        }

        try {
            if ($mode === 'auto') {
                $this->publishBookToFacebook($book);
            } else {
                $this->telegram->notifyBookPublishApproval($book, $this->buildCaption($book));
            }
        } catch (Throwable $e) {
            Log::debug('BookSocialPublisherService hook skipped', ['book_id' => $book->id, 'error' => $e->getMessage()]);
        }
    }

    /**
     * @return array{ok: bool, post: ?MetaPublishedPost, error: ?string}
     */
    public function publishBookToFacebook(Book $book): array
    {
        $caption = $this->buildCaption($book);
        $covers = $book->coverUrls();
        $coverUrl = $covers['detail'] ?? $covers['card'] ?? $covers['thumb'] ?? null;
        $bookUrl = "https://vynixcore.top/bn/books/{$book->slug}";

        $result = ($coverUrl !== null && str_starts_with($coverUrl, 'https://'))
            ? $this->social->publishPhotoPost($coverUrl, $caption)
            : $this->social->publishFeedPost($caption, $bookUrl);

        if (! $result['ok'] || empty($result['post_id'])) {
            return ['ok' => false, 'post' => null, 'error' => $result['error'] ?? 'Unknown Meta API error'];
        }

        $record = MetaPublishedPost::query()->updateOrCreate(
            ['external_post_id' => $result['post_id']],
            [
                'book_id' => $book->id,
                'channel' => MetaPublishedPost::CHANNEL_FACEBOOK,
                'caption' => $caption,
                'post_url' => $result['post_url'],
                'status' => 'published',
                'published_at' => now(),
            ]
        );

        return ['ok' => true, 'post' => $record, 'error' => null];
    }
}
