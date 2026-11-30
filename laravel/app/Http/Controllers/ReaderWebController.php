<?php

namespace App\Http\Controllers;

use App\Models\AudiobookProgress;
use App\Models\UserBook;
use App\Services\ReaderService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReaderWebController extends Controller
{
    public function __construct(
        private readonly ReaderService $reader,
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

        $initialChapterNumber = (int) $request->query('chapter', 1);
        if ($initialChapterNumber < 1) {
            $initialChapterNumber = 1;
        }

        $sampleMode = ! $tocData['has_full_access'];

        return view('reader.show', [
            'book' => $book,
            'tocData' => $tocData,
            'notebook' => $notebook,
            'sampleMode' => $sampleMode,
            'initialChapterNumber' => $initialChapterNumber,
            'initialCfi' => $request->query('cfi') ?: $notebook['progress']?->cfi,
        ]);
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
                ->with('book:id,title,slug')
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
