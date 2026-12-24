<?php

namespace App\Http\Controllers;

use App\Models\AudiobookProgress;
use App\Models\User;
use App\Models\UserBook;
use App\Services\ReaderService;
use App\Services\ReaderSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReaderWebController extends Controller
{
    public function __construct(
        private readonly ReaderService $reader,
        private readonly ReaderSessionService $sessions,
    ) {}

    public function show(Request $request, string $slug): View
    {
        $user = $request->user();
        $book = $this->reader->findReadableBook($slug, $user);
        $tocData = $this->reader->getTableOfContents($user, $book);
        $notebook = $user !== null ? $this->reader->getNotebook($user, $book) : [
            'progress' => null,
            'bookmarks' => collect(),
            'highlights' => collect(),
        ];

        $chapters = $tocData['chapters'] ?? [];
        $chapterNumbers = array_map(fn (array $ch): int => (int) ($ch['chapter_number'] ?? 1), $chapters);

        $initialChapterNumber = (int) $request->query('chapter', 1);
        if ($initialChapterNumber < 1 || (! empty($chapterNumbers) && ! in_array($initialChapterNumber, $chapterNumbers, true))) {
            $initialChapterNumber = $chapterNumbers[0] ?? 1;
        }

        $estimatedTotalPages = (int) ($book->page_count ?? 0);
        if ($estimatedTotalPages <= 0) {
            $totalWords = array_sum(array_map(fn (array $ch): int => (int) ($ch['word_count'] ?? 0), $chapters));
            $estimatedTotalPages = $totalWords > 0
                ? max(1, (int) ceil($totalWords / 250))
                : max(1, count($chapters));
        }

        $sampleMode = ! $tocData['has_full_access'];

        return view('reader.show', [
            'book' => $book,
            'tocData' => $tocData,
            'notebook' => $notebook,
            'sampleMode' => $sampleMode,
            'embed' => $request->boolean('embed'),
            'initialChapterNumber' => $initialChapterNumber,
            'estimatedTotalPages' => $estimatedTotalPages,
            'initialCfi' => $request->query('cfi') ?: $notebook['progress']?->cfi,
        ]);
    }

    public function handoff(Request $request, string $token): RedirectResponse
    {
        $payload = $this->sessions->consume($token, $request->header('X-Device-Id'));

        if ($payload === null) {
            abort(410, 'This reader session link has expired or has already been used.');
        }

        $user = User::query()->find($payload['user_id'] ?? 0);
        if ($user === null || $user->isBlocked()) {
            abort(403, 'This reader session is no longer valid.');
        }

        Auth::guard('web')->login($user, true);
        $request->session()->regenerate();

        $query = ['slug' => (string) $payload['book_slug'], 'embed' => 1];
        if (! empty($payload['chapter'])) {
            $query['chapter'] = (int) $payload['chapter'];
        }
        if (! empty($payload['cfi'])) {
            $query['cfi'] = (string) $payload['cfi'];
        }

        return redirect()
            ->route('reader.show', $query)
            ->header('Cache-Control', 'no-store');
    }

    public function notebook(Request $request, string $slug): View
    {
        $user = $request->user();
        $book = $this->reader->findReadableBook($slug, $user);
        $notebook = $this->reader->getNotebook($user, $book);

        return view('reader.notebook', [
            'book' => $book,
            'progress' => $notebook['progress'],
            'bookmarks' => $notebook['bookmarks'],
            'highlights' => $notebook['highlights']->load('quoteCard'),
        ]);
    }

    public function audiobook(Request $request, string $slug): View
    {
        $user = $request->user();
        $book = $this->reader->findReadableBook($slug, $user);

        abort_unless($book->has_audiobook || in_array($book->book_type, ['audiobook', 'both'], true), 404);

        $audioProgress = $user !== null
            ? AudiobookProgress::query()
                ->where('user_id', $user->id)
                ->where('book_id', $book->id)
                ->first()
            : null;

        return view('reader.audiobook', [
            'book' => $book->loadMissing('author'),
            'audioProgress' => $audioProgress,
        ]);
    }

    public function offlineLibrary(Request $request): View
    {
        $entitledBooks = $request->user() !== null
            ? UserBook::query()
                ->where('user_id', $request->user()->id)
                ->active()
                ->with('book:id,title,title_en,slug')
                ->latest('granted_at')
                ->get()
                ->pluck('book')
                ->filter()
                ->unique('id')
                ->values()
            : collect();

        return view('reader.offline-library', [
            'entitledBooks' => $entitledBooks,
            'noIndex' => true,
        ]);
    }
}
