<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Follow;
use App\Models\ReadingActivityLog;
use App\Models\ReadingGoal;
use App\Models\ReadingProgress;
use App\Models\User;
use App\Models\UserBook;
use App\Models\VocabularyEntry;
use App\Models\Wishlist;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reading goals, streaks, stats, rules-based "For You" v1 recommendations (no ML),
 * and My Vocabulary + Flashcards quiz.
 */
class ReadingInsightsService
{
    public function __construct(
        private readonly ReaderService $reader,
    ) {}

    public function getOrCreateGoal(User $user): ReadingGoal
    {
        return ReadingGoal::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'daily_minutes_target' => 20,
                'weekly_books_target' => 1,
                'yearly_books_target' => 12,
                'current_streak_days' => 0,
                'longest_streak_days' => 0,
            ]
        );
    }

    public function updateGoal(
        User $user,
        int $dailyMinutesTarget,
        int $weeklyBooksTarget,
        int $yearlyBooksTarget,
    ): ReadingGoal {
        $goal = $this->getOrCreateGoal($user);
        $goal->forceFill([
            'daily_minutes_target' => max(5, min(600, $dailyMinutesTarget)),
            'weekly_books_target' => max(1, min(30, $weeklyBooksTarget)),
            'yearly_books_target' => max(1, min(365, $yearlyBooksTarget)),
        ])->save();

        return $goal->fresh();
    }

    /**
     * Record reading seconds on a calendar date and update daily streak counters.
     */
    public function recordReadingActivity(User $user, int $deltaSeconds, ?Carbon $date = null): ReadingGoal
    {
        $day = ($date ?? now())->toDateString();

        return DB::transaction(function () use ($user, $deltaSeconds, $day): ReadingGoal {
            $log = ReadingActivityLog::query()->firstOrCreate(
                ['user_id' => $user->id, 'activity_date' => $day],
                ['reading_seconds' => 0]
            );

            if ($deltaSeconds > 0) {
                $log->increment('reading_seconds', $deltaSeconds);
            }

            $goal = $this->getOrCreateGoal($user);
            $dayCarbon = Carbon::parse($day);

            if ($goal->last_read_date === null) {
                $goal->current_streak_days = 1;
                $goal->last_read_date = $dayCarbon;
            } else {
                $lastDate = $goal->last_read_date->copy()->startOfDay();
                $diffDays = (int) $lastDate->diffInDays($dayCarbon, false);

                if ($diffDays === 1) {
                    $goal->current_streak_days = ((int) $goal->current_streak_days) + 1;
                    $goal->last_read_date = $dayCarbon;
                } elseif ($diffDays > 1) {
                    $goal->current_streak_days = 1;
                    $goal->last_read_date = $dayCarbon;
                } elseif ($diffDays === 0 && (int) $goal->current_streak_days === 0) {
                    $goal->current_streak_days = 1;
                }
            }

            $goal->longest_streak_days = max((int) $goal->longest_streak_days, (int) $goal->current_streak_days);
            $goal->save();

            return $goal->fresh();
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function statsForUser(User $user): array
    {
        $goal = $this->getOrCreateGoal($user);
        $todaySeconds = (int) ReadingActivityLog::query()
            ->where('user_id', $user->id)
            ->whereDate('activity_date', now()->toDateString())
            ->value('reading_seconds');

        $totalSeconds = (int) ReadingProgress::query()
            ->where('user_id', $user->id)
            ->sum('reading_seconds');

        $booksStarted = ReadingProgress::query()
            ->where('user_id', $user->id)
            ->count();

        $booksCompleted = ReadingProgress::query()
            ->where('user_id', $user->id)
            ->where('percent', '>=', 90)
            ->count();

        $todayMinutes = intdiv($todaySeconds, 60);
        $dailyPct = $goal->daily_minutes_target > 0
            ? min(100, (int) round(($todayMinutes / $goal->daily_minutes_target) * 100))
            : 0;

        $recentActivity = ReadingActivityLog::query()
            ->where('user_id', $user->id)
            ->where('activity_date', '>=', now()->subDays(6)->toDateString())
            ->orderByDesc('activity_date')
            ->get();

        return [
            'goal' => $goal,
            'today_minutes' => $todayMinutes,
            'daily_progress_pct' => $dailyPct,
            'total_reading_minutes' => intdiv($totalSeconds, 60),
            'books_started' => $booksStarted,
            'books_completed' => $booksCompleted,
            'current_streak_days' => (int) $goal->current_streak_days,
            'longest_streak_days' => (int) $goal->longest_streak_days,
            'recent_activity' => $recentActivity,
        ];
    }

    /**
     * Rules-based "For You" v1 recommendations (same author / category as history — NO ML).
     *
     * @return EloquentCollection<int, Book>
     */
    public function forYouRecommendations(User $user, int $limit = 6): EloquentCollection
    {
        $progressBookIds = ReadingProgress::query()
            ->where('user_id', $user->id)
            ->pluck('book_id')
            ->all();

        $ownedBookIds = UserBook::query()
            ->where('user_id', $user->id)
            ->active()
            ->pluck('book_id')
            ->all();

        $wishlistBookIds = Wishlist::query()
            ->where('user_id', $user->id)
            ->pluck('book_id')
            ->all();

        $historyBookIds = array_values(array_unique(array_merge($progressBookIds, $ownedBookIds, $wishlistBookIds)));
        $excludeIds = array_values(array_unique(array_merge($progressBookIds, $ownedBookIds)));

        $followedAuthorIds = Follow::query()
            ->where('user_id', $user->id)
            ->pluck('author_id')
            ->all();

        $historyBooks = $historyBookIds !== []
            ? Book::query()->whereIn('id', $historyBookIds)->get(['id', 'author_id', 'category_id'])
            : collect();

        $preferredAuthorIds = array_values(array_unique(array_filter(array_merge(
            $followedAuthorIds,
            $historyBooks->pluck('author_id')->all(),
        ))));

        $preferredCategoryIds = array_values(array_unique(array_filter(
            $historyBooks->pluck('category_id')->all()
        )));

        $matched = new EloquentCollection;

        if ($preferredAuthorIds !== [] || $preferredCategoryIds !== []) {
            $matched = Book::query()
                ->published()
                ->with(['author', 'category', 'media'])
                ->when($excludeIds !== [], fn ($q) => $q->whereNotIn('id', $excludeIds))
                ->where(function ($q) use ($preferredAuthorIds, $preferredCategoryIds): void {
                    if ($preferredAuthorIds !== []) {
                        $q->orWhereIn('author_id', $preferredAuthorIds);
                    }
                    if ($preferredCategoryIds !== []) {
                        $q->orWhereIn('category_id', $preferredCategoryIds);
                    }
                })
                ->orderByDesc('reads_count')
                ->orderByDesc('rating_avg')
                ->limit($limit)
                ->get();
        }

        if ($matched->count() < $limit) {
            $alreadySelected = array_merge($excludeIds, $matched->pluck('id')->all());
            $fallback = Book::query()
                ->published()
                ->with(['author', 'category', 'media'])
                ->when($alreadySelected !== [], fn ($q) => $q->whereNotIn('id', $alreadySelected))
                ->orderByDesc('reads_count')
                ->orderByDesc('published_at')
                ->limit($limit - $matched->count())
                ->get();

            $matched = $matched->concat($fallback);
        }

        return $matched;
    }

    /**
     * Save a word from dictionary tap into the user's personal Vocabulary list.
     */
    public function saveVocabularyWord(
        User $user,
        string $word,
        ?Book $book = null,
        ?string $contextSentence = null,
        ?string $meaningBn = null,
        ?string $meaningEn = null,
        ?string $pronunciation = null,
    ): VocabularyEntry {
        $cleanWord = trim($word);
        if ($cleanWord === '') {
            throw ValidationException::withMessages([
                'word' => 'Word is required.',
            ]);
        }

        $dictEntry = $this->reader->lookupWord($cleanWord);

        return VocabularyEntry::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'word' => $dictEntry?->word ?? $cleanWord,
            ],
            [
                'dictionary_entry_id' => $dictEntry?->id,
                'book_id' => $book?->id,
                'meaning_bn' => $meaningBn ?: $dictEntry?->meaning_bn,
                'meaning_en' => $meaningEn ?: $dictEntry?->meaning_en,
                'pronunciation' => $pronunciation ?: $dictEntry?->pronunciation,
                'context_sentence' => $contextSentence !== null && trim($contextSentence) !== '' ? trim($contextSentence) : null,
            ]
        );
    }

    /**
     * @return EloquentCollection<int, VocabularyEntry>
     */
    public function listVocabulary(User $user): EloquentCollection
    {
        return VocabularyEntry::query()
            ->where('user_id', $user->id)
            ->with('book:id,title,slug')
            ->orderByDesc('updated_at')
            ->get();
    }

    /**
     * @return EloquentCollection<int, VocabularyEntry>
     */
    public function quizFlashcards(User $user, int $limit = 10): EloquentCollection
    {
        return VocabularyEntry::query()
            ->where('user_id', $user->id)
            ->orderBy('mastery_level')
            ->orderBy('last_reviewed_at')
            ->limit($limit)
            ->get();
    }

    public function recordFlashcardReview(VocabularyEntry $entry, User $user, bool $known): VocabularyEntry
    {
        if ($entry->user_id !== $user->id) {
            throw new AuthorizationException('You do not own this vocabulary entry.');
        }

        $nextMastery = $known
            ? min(5, ((int) $entry->mastery_level) + 1)
            : max(0, ((int) $entry->mastery_level) - 1);

        $entry->forceFill([
            'mastery_level' => $nextMastery,
            'review_count' => ((int) $entry->review_count) + 1,
            'correct_count' => ((int) $entry->correct_count) + ($known ? 1 : 0),
            'last_reviewed_at' => now(),
        ])->save();

        return $entry->fresh();
    }

    public function deleteVocabularyEntry(VocabularyEntry $entry, User $user): void
    {
        if ($entry->user_id !== $user->id) {
            throw new AuthorizationException('You do not own this vocabulary entry.');
        }

        $entry->delete();
    }
}
