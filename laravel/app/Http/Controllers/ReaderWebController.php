<?php

namespace App\Http\Controllers;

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
            'highlights' => $notebook['highlights'],
        ]);
    }
}
