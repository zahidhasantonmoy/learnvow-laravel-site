<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\VocabularyEntry;
use App\Services\ReadingInsightsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReadingInsightsWebController extends Controller
{
    public function __construct(
        private readonly ReadingInsightsService $insights,
    ) {}

    public function stats(Request $request): View
    {
        $user = $request->user();

        return view('engagement.reading-stats', [
            'stats' => $this->insights->statsForUser($user),
            'forYou' => $this->insights->forYouRecommendations($user, 6),
        ]);
    }

    public function updateGoal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'daily_minutes_target' => ['required', 'integer', 'min:5', 'max:600'],
            'weekly_books_target' => ['required', 'integer', 'min:1', 'max:30'],
            'yearly_books_target' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        $this->insights->updateGoal(
            user: $request->user(),
            dailyMinutesTarget: (int) $validated['daily_minutes_target'],
            weeklyBooksTarget: (int) $validated['weekly_books_target'],
            yearlyBooksTarget: (int) $validated['yearly_books_target'],
        );

        return back()->with('status', __('engagement.insights.goal_saved_flash'));
    }

    public function vocabulary(Request $request): View
    {
        return view('engagement.vocabulary', [
            'entries' => $this->insights->listVocabulary($request->user()),
        ]);
    }

    public function storeVocabulary(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'word' => ['required', 'string', 'max:120'],
            'book_slug' => ['nullable', 'string', 'exists:books,slug'],
            'context_sentence' => ['nullable', 'string', 'max:500'],
            'meaning_bn' => ['nullable', 'string', 'max:500'],
            'meaning_en' => ['nullable', 'string', 'max:500'],
        ]);

        $book = ! empty($validated['book_slug'])
            ? Book::query()->where('slug', $validated['book_slug'])->first()
            : null;

        $this->insights->saveVocabularyWord(
            user: $request->user(),
            word: (string) $validated['word'],
            book: $book,
            contextSentence: $validated['context_sentence'] ?? null,
            meaningBn: $validated['meaning_bn'] ?? null,
            meaningEn: $validated['meaning_en'] ?? null,
        );

        return back()->with('status', __('engagement.vocabulary.saved_flash'));
    }

    public function quiz(Request $request): View
    {
        return view('engagement.vocabulary-quiz', [
            'cards' => $this->insights->quizFlashcards($request->user(), 10),
        ]);
    }

    public function answerQuiz(Request $request, VocabularyEntry $entry): RedirectResponse
    {
        $validated = $request->validate([
            'known' => ['required', 'boolean'],
        ]);

        $this->insights->recordFlashcardReview($entry, $request->user(), (bool) $validated['known']);

        return redirect()->route('vocabulary.quiz');
    }
}
