<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookChapter;
use App\Models\Bookmark;
use App\Models\DictionaryEntry;
use App\Models\Highlight;
use App\Models\ReadingProgress;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class ReaderService
{
    public const SIGNED_URL_TTL_MINUTES = 15;

    public function __construct(
        private readonly EntitlementService $entitlements,
    ) {}

    public function findReadableBook(string $slug, ?User $user = null): Book
    {
        $query = Book::query()
            ->where('slug', $slug)
            ->with([
                'author:id,user_id,pen_name,pen_name_en,slug',
                'chapters',
                'files' => fn ($q) => $q->where('is_active', true),
            ]);

        $book = $query->firstOrFail();

        // A book that is not published is hidden from the catalogue, but it is not taken away
        // from anyone who already holds it: a reader who bought it keeps it when the book is
        // rejected or taken down (roles doc, edge case 5), and the library links straight here.
        // EntitlementService is the single authority on that, so ask it rather than repeat the
        // author/admin test and forget the buyer, which is how this page used to 404 on a book
        // the reader's own library still listed.
        if ($book->status !== 'published'
            && $this->entitlements->resolve($user, $book) === EntitlementService::ACCESS_NONE) {
            abort(404);
        }

        return $book;
    }

    public function resolveAccess(?User $user, Book $book): string
    {
        return $this->entitlements->resolve($user, $book);
    }

    public function hasFullAccess(?User $user, Book $book): bool
    {
        return $this->entitlements->hasFullAccess($user, $book);
    }

    public function maxSampleChapterNumber(Book $book, int $totalChapters): int
    {
        if ($totalChapters <= 0) {
            return 0;
        }

        if ($book->is_free) {
            return $totalChapters;
        }

        $samplePercent = max(1, min(100, (int) $book->sample_percent));

        return max(1, (int) floor(($totalChapters * $samplePercent) / 100));
    }

    public function resolveChapter(Book $book, string|int $chapterIdentifier): BookChapter
    {
        $chapters = $book->chapters()->get();

        // Match by primary key id OR chapter_number
        $chapter = $chapters->first(fn (BookChapter $ch) => (string) $ch->id === (string) $chapterIdentifier)
            ?? $chapters->first(fn (BookChapter $ch) => (string) $ch->chapter_number === (string) $chapterIdentifier);

        if ($chapter === null) {
            abort(404, 'Chapter not found.');
        }

        return $chapter;
    }

    /**
     * Authorize and prepare a streamed chapter payload with a 15-minute signed URL.
     * Raw EPUB paths and private chapter paths are NEVER exposed.
     *
     * @return array<string, mixed>
     */
    public function streamChapter(?User $user, Book $book, BookChapter $chapter, bool $requestedSampleMode = false): array
    {
        $totalChapters = max(1, $book->chapters()->count());
        $maxSampleChapter = $this->maxSampleChapterNumber($book, $totalChapters);
        $access = $this->entitlements->resolve($user, $book);
        $isDrmFree = $book->is_free || $book->is_public_domain;

        if ($access === EntitlementService::ACCESS_NONE) {
            throw new AuthorizationException('Your account is not permitted to stream this book.');
        }

        if ($isDrmFree) {
            $mode = 'free';
        } elseif (in_array($access, [EntitlementService::ACCESS_OWNED, EntitlementService::ACCESS_PREMIUM], true) && ! $requestedSampleMode) {
            $mode = 'full';
        } elseif ($chapter->chapter_number <= $maxSampleChapter) {
            $mode = 'sample';
        } else {
            throw new AuthorizationException(
                $user === null
                    ? 'Sign in or purchase this book to read beyond the free sample.'
                    : 'An active purchase or LearnVow Premium entitlement is required for this chapter.'
            );
        }

        $ttlMinutes = max(1, min(120, (int) (app(AdminOperationsService::class)->currentSettings()['drm_signed_url_ttl_minutes'] ?? self::SIGNED_URL_TTL_MINUTES)));
        $expiresAt = now()->addMinutes($ttlMinutes);
        $signedUrl = URL::temporarySignedRoute(
            'api.v1.chapters.stream',
            $expiresAt,
            [
                'slug' => $book->slug,
                'chapter' => $chapter->id,
                'mode' => $mode,
                'uid' => $user?->id ?? 0,
            ]
        );

        $html = $this->loadChapterHtml($chapter);

        return [
            'book' => [
                'id' => $book->id,
                'slug' => $book->slug,
                'title' => $book->title,
                'title_en' => $book->title_en,
                'is_free' => $book->is_free,
                'is_public_domain' => $book->is_public_domain,
                'is_drm_free' => $isDrmFree,
                'is_paid' => ! $isDrmFree,
                'entitlement' => $access,
                'sample_percent' => $book->sample_percent,
                'total_chapters' => $totalChapters,
                'max_sample_chapter' => $maxSampleChapter,
            ],
            'chapter' => [
                'id' => $chapter->id,
                'chapter_number' => $chapter->chapter_number,
                'title' => $chapter->title,
                'title_en' => $chapter->title_en,
                'word_count' => $chapter->word_count,
                'estimated_minutes' => $chapter->estimated_minutes,
                'size_bytes' => $chapter->size_bytes ?: strlen($html),
                'is_sample' => $chapter->chapter_number <= $maxSampleChapter,
                'mode' => $mode,
                'content_html' => $html,
                'signed_url' => $signedUrl,
                'signed_url_expires_at' => $expiresAt->toIso8601String(),
                'signed_url_ttl_minutes' => $ttlMinutes,
            ],
        ];
    }

    /**
     * Load sanitized XHTML/HTML content for a single chapter (never raw EPUB).
     */
    public function loadChapterHtml(BookChapter $chapter): string
    {
        if (is_string($chapter->content_html) && trim($chapter->content_html) !== '') {
            return $chapter->content_html;
        }

        if ($chapter->content_path && Storage::disk($chapter->content_disk ?: 'r2')->exists($chapter->content_path)) {
            return (string) Storage::disk($chapter->content_disk ?: 'r2')->get($chapter->content_path);
        }

        return '<h2>'.e($chapter->title).'</h2><p>'.e($chapter->book?->sample_excerpt ?? '').'</p>';
    }

    /**
     * Table of contents + offline download package metadata (exact size shown before download).
     *
     * @return array<string, mixed>
     */
    public function getTableOfContents(?User $user, Book $book): array
    {
        $chapters = $book->chapters()->get();
        $totalChapters = $chapters->count();
        $maxSample = $this->maxSampleChapterNumber($book, $totalChapters);
        $access = $this->entitlements->resolve($user, $book);
        $hasFull = in_array($access, [EntitlementService::ACCESS_OWNED, EntitlementService::ACCESS_PREMIUM], true);
        $isBlocked = $access === EntitlementService::ACCESS_NONE;
        $isDrmFree = $book->is_free || $book->is_public_domain;

        $toc = $chapters->map(function (BookChapter $chapter) use ($hasFull, $isBlocked, $maxSample, $isDrmFree): array {
            $unlocked = ! $isBlocked && ($isDrmFree || $hasFull || $chapter->chapter_number <= $maxSample);

            return [
                'id' => $chapter->id,
                'chapter_number' => $chapter->chapter_number,
                'title' => $chapter->title,
                'title_en' => $chapter->title_en,
                'word_count' => $chapter->word_count,
                'estimated_minutes' => $chapter->estimated_minutes,
                'size_bytes' => $chapter->size_bytes,
                'is_sample' => $chapter->chapter_number <= $maxSample,
                'unlocked' => $unlocked,
            ];
        })->values()->all();

        $offlineBytes = $hasFull
            ? (int) $chapters->sum('size_bytes')
            : ($isBlocked ? 0 : (int) $chapters->filter(fn (BookChapter $ch) => $ch->chapter_number <= $maxSample)->sum('size_bytes'));

        $fixedLayoutFile = $book->files->firstWhere('is_fixed_layout', true);

        return [
            'book_slug' => $book->slug,
            'entitlement' => $access,
            'is_drm_free' => $isDrmFree,
            'is_paid' => ! $isDrmFree,
            'has_full_access' => $hasFull,
            'can_download_offline' => $hasFull,
            'offline_size_bytes' => $offlineBytes,
            'offline_size_kb' => max(1, (int) ceil($offlineBytes / 1024)),
            'sample_percent' => $book->sample_percent,
            'max_sample_chapter' => $maxSample,
            'is_fixed_layout' => $fixedLayoutFile !== null,
            'chapters' => $toc,
        ];
    }

    /**
     * In-book search restricted strictly to chapters the user is authorized to read.
     *
     * @return array<int, array<string, mixed>>
     */
    public function searchInBook(?User $user, Book $book, string $query): array
    {
        $needle = trim($query);
        if (mb_strlen($needle) < 2) {
            return [];
        }

        $access = $this->entitlements->resolve($user, $book);
        if ($access === EntitlementService::ACCESS_NONE) {
            return [];
        }

        $chapters = $book->chapters()->get();
        $maxSample = $this->maxSampleChapterNumber($book, $chapters->count());
        $hasFull = in_array($access, [EntitlementService::ACCESS_OWNED, EntitlementService::ACCESS_PREMIUM], true);

        $matches = [];
        foreach ($chapters as $chapter) {
            if (! $hasFull && $chapter->chapter_number > $maxSample) {
                continue;
            }

            $plain = trim(preg_replace('/\s+/', ' ', strip_tags($this->loadChapterHtml($chapter))) ?? '');
            $pos = mb_stripos($plain, $needle);

            if ($pos === false) {
                continue;
            }

            $start = max(0, $pos - 55);
            $snippet = mb_substr($plain, $start, 160);
            if ($start > 0) {
                $snippet = '…'.$snippet;
            }
            if ($start + 160 < mb_strlen($plain)) {
                $snippet .= '…';
            }

            $matches[] = [
                'chapter_id' => $chapter->id,
                'chapter_number' => $chapter->chapter_number,
                'chapter_title' => $chapter->title,
                'snippet' => $snippet,
                'cfi' => "epubcfi(/6/{$chapter->chapter_number}!/4/2/2:0)",
            ];
        }

        return $matches;
    }

    /**
     * Lookup Bengali / English word definition + pronunciation.
     */
    public function lookupWord(string $rawWord): ?DictionaryEntry
    {
        $normalized = DictionaryEntry::normalizeWord($rawWord);
        if ($normalized === '') {
            return null;
        }

        $exact = DictionaryEntry::query()
            ->where('normalized_word', $normalized)
            ->orWhere('word', trim($rawWord))
            ->first();

        if ($exact !== null) {
            return $exact;
        }

        // Prefix / common Bengali inflection stem fallback (e.g., মনোযোগের -> মনোযোগ, কোলাহলটি -> কোলাহল)
        $suffixes = ['গুলো', 'গুলি', 'দের', 'ের', 'তে', 'কে', 'টা', 'টি', 'য়', 'র', 'এ', 'ই', 'ও', 's', 'es', 'ed', 'ing'];
        foreach ($suffixes as $suffix) {
            if (str_ends_with($normalized, $suffix) && mb_strlen($normalized) > mb_strlen($suffix) + 1) {
                $stem = mb_substr($normalized, 0, mb_strlen($normalized) - mb_strlen($suffix));
                $stemMatch = DictionaryEntry::query()->where('normalized_word', $stem)->first();
                if ($stemMatch !== null) {
                    return $stemMatch;
                }
            }
        }

        return DictionaryEntry::query()
            ->where('normalized_word', 'like', $normalized.'%')
            ->first();
    }

    /**
     * Unified per-book Notebook dataset: progress, bookmarks, and 4-color highlights + notes.
     *
     * @return array{
     *     progress: ?ReadingProgress,
     *     bookmarks: Collection<int, Bookmark>,
     *     highlights: Collection<int, Highlight>
     * }
     */
    public function getNotebook(User $user, Book $book): array
    {
        return [
            'progress' => ReadingProgress::query()
                ->where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->first(),
            'bookmarks' => Bookmark::query()
                ->where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->latest()
                ->get(),
            'highlights' => Highlight::query()
                ->where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->latest()
                ->get(),
        ];
    }
}
