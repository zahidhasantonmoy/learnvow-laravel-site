<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ReaderService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReaderChapterController extends Controller
{
    public function __construct(
        private readonly ReaderService $reader,
    ) {}

    public function toc(Request $request, string $slug): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $book = $this->reader->findReadableBook($slug, $user);

        return response()->json($this->reader->getTableOfContents($user, $book));
    }

    public function show(Request $request, string $slug, string $chapter): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $book = $this->reader->findReadableBook($slug, $user);
        $chapterModel = $this->reader->resolveChapter($book, $chapter);
        $sampleMode = $request->query('mode') === 'sample';

        try {
            $payload = $this->reader->streamChapter($user, $book, $chapterModel, $sampleMode);
        } catch (AuthorizationException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'error' => $user === null ? 'sample_limit_reached' : 'entitlement_required',
            ], 403);
        }

        $response = response()->json($payload);
        if (! $book->is_free) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }

    /**
     * Serve single-chapter XHTML strictly via a 15-minute cryptographically signed URL.
     */
    public function streamSigned(Request $request, string $slug, string $chapter): Response
    {
        $user = $request->user('sanctum') ?? $request->user();
        $book = $this->reader->findReadableBook($slug, $user);
        $chapterModel = $this->reader->resolveChapter($book, $chapter);

        $mode = (string) $request->query('mode', 'sample');
        $uid = (int) $request->query('uid', 0);

        // Re-validate entitlement server-side on every paid stream request.
        if (! $book->is_free) {
            if ($mode === 'sample') {
                $totalChapters = max(1, $book->chapters()->count());
                $maxSample = $this->reader->maxSampleChapterNumber($book, $totalChapters);
                if ($chapterModel->chapter_number > $maxSample) {
                    abort(403, 'Sample chapter boundary exceeded.');
                }
            } else {
                $targetUser = $user ?? ($uid > 0 ? \App\Models\User::query()->find($uid) : null);
                if ($targetUser === null || ! $this->reader->hasFullAccess($targetUser, $book)) {
                    abort(403, 'Entitlement is no longer active.');
                }
            }
        }

        $html = $this->reader->loadChapterHtml($chapterModel);
        $title = e($chapterModel->title);

        $xhtml = <<<HTML
<?xml version="1.0" encoding="UTF-8"?>
<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml" lang="{$book->language}">
<head>
    <meta charset="utf-8" />
    <title>{$title}</title>
</head>
<body>
    <article data-chapter-number="{$chapterModel->chapter_number}">
        {$html}
    </article>
</body>
</html>
HTML;

        return response($xhtml, 200, [
            'Content-Type' => 'application/xhtml+xml; charset=UTF-8',
            'Cache-Control' => $book->is_free ? 'private, max-age=900' : 'private, no-store',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    public function search(Request $request, string $slug): JsonResponse
    {
        $user = $request->user('sanctum') ?? $request->user();
        $book = $this->reader->findReadableBook($slug, $user);
        $query = (string) $request->query('q', '');

        $matches = $this->reader->searchInBook($user, $book, $query);

        return response()->json([
            'query' => trim($query),
            'count' => count($matches),
            'matches' => $matches,
        ]);
    }
}
