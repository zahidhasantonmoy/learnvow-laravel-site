<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Bookmark;
use App\Models\Highlight;
use App\Models\ReadingProgress;
use App\Services\EntitlementService;
use App\Services\ReaderService;
use App\Services\ReadingInsightsService;
use App\Support\FeatureFlag;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReaderSyncController extends Controller
{
    public function __construct(
        private readonly ReaderService $reader,
    ) {}

    public function showProgress(Request $request, string $slug): JsonResponse
    {
        $book = Book::query()->where('slug', $slug)->firstOrFail();

        $progress = ReadingProgress::query()
            ->where('user_id', $request->user()->id)
            ->where('book_id', $book->id)
            ->first();

        return response()->json(['data' => $progress]);
    }

    public function upsertProgress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => ['nullable', 'integer', 'exists:books,id', 'required_without:book_slug'],
            'book_slug' => ['nullable', 'string', 'exists:books,slug', 'required_without:book_id'],
            'cfi' => ['nullable', 'string', 'max:500'],
            'percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'chapter' => ['nullable', 'string', 'max:191'],
            'page' => ['nullable', 'integer', 'min:1'],
            'total_pages' => ['nullable', 'integer', 'min:1'],
            'reading_seconds' => ['nullable', 'integer', 'min:0'],
            'device_id' => ['nullable', 'string', 'max:128'],
        ]);

        $book = isset($validated['book_id'])
            ? Book::query()->published()->findOrFail($validated['book_id'])
            : Book::query()->published()->where('slug', $validated['book_slug'])->firstOrFail();

        $user = $request->user();
        $access = app(EntitlementService::class)->resolve($user, $book);
        if (! in_array($access, [EntitlementService::ACCESS_OWNED, EntitlementService::ACCESS_PREMIUM], true)) {
            abort(403, __('drm.errors.access_denied'));
        }

        $existing = ReadingProgress::query()
            ->where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->first();

        $prevSeconds = (int) ($existing?->reading_seconds ?? 0);
        if (isset($validated['reading_seconds'])) {
            $requestedSeconds = (int) $validated['reading_seconds'];
            $maxDelta = 120;
            // Server-side elapsed-time guard prevents fabricating hours of reading in one request.
            if ($existing?->last_read_at !== null) {
                $elapsed = max(0, (int) $existing->last_read_at->diffInSeconds(now()));
                $maxDelta = min(120, max(15, $elapsed + 15));
            }
            $clampedDelta = max(0, min($maxDelta, $requestedSeconds - $prevSeconds));
            $readingSeconds = $prevSeconds + $clampedDelta;
        } else {
            $readingSeconds = $prevSeconds;
        }

        $progress = ReadingProgress::upsertForUserBook($user->id, $book->id, [
            'cfi' => $validated['cfi'] ?? $existing?->cfi,
            'percent' => round((float) $validated['percent'], 2),
            'chapter' => $validated['chapter'] ?? $existing?->chapter,
            'page' => $validated['page'] ?? $existing?->page,
            'total_pages' => $validated['total_pages'] ?? $existing?->total_pages,
            'reading_seconds' => $readingSeconds,
            'device_id' => $validated['device_id'] ?? $existing?->device_id,
        ]);

        if (FeatureFlag::enabled('reading_insights')) {
            $deltaSeconds = max(0, $readingSeconds - $prevSeconds);
            app(ReadingInsightsService::class)->recordReadingActivity($user, $deltaSeconds);
        }

        return response()->json(['data' => $progress]);
    }

    public function listBookmarks(Request $request): JsonResponse
    {
        $query = Bookmark::query()
            ->where('user_id', $request->user()->id)
            ->latest();

        if ($slug = $request->query('book_slug')) {
            $bookId = Book::query()->where('slug', $slug)->value('id');
            $query->where('book_id', $bookId ?? 0);
        } elseif ($bookId = $request->query('book_id')) {
            $query->where('book_id', (int) $bookId);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function storeBookmark(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => ['nullable', 'integer', 'exists:books,id', 'required_without:book_slug'],
            'book_slug' => ['nullable', 'string', 'exists:books,slug', 'required_without:book_id'],
            'cfi' => ['required', 'string', 'max:500'],
            'chapter' => ['nullable', 'string', 'max:191'],
            'page' => ['nullable', 'integer', 'min:1'],
            'label' => ['nullable', 'string', 'max:255'],
        ]);

        $book = isset($validated['book_id'])
            ? Book::query()->findOrFail($validated['book_id'])
            : Book::query()->where('slug', $validated['book_slug'])->firstOrFail();

        $bookmark = Bookmark::query()->firstOrCreate(
            [
                'user_id' => $request->user()->id,
                'book_id' => $book->id,
                'cfi' => $validated['cfi'],
            ],
            [
                'chapter' => $validated['chapter'] ?? null,
                'page' => $validated['page'] ?? null,
                'label' => $validated['label'] ?? null,
            ]
        );

        return response()->json(['data' => $bookmark], 201);
    }

    public function destroyBookmark(Request $request, Bookmark $bookmark): JsonResponse
    {
        abort_unless($bookmark->user_id === $request->user()->id, 403);
        $bookmark->delete();

        return response()->json(['deleted' => true]);
    }

    public function listHighlights(Request $request): JsonResponse
    {
        $query = Highlight::query()
            ->where('user_id', $request->user()->id)
            ->latest();

        if ($slug = $request->query('book_slug')) {
            $bookId = Book::query()->where('slug', $slug)->value('id');
            $query->where('book_id', $bookId ?? 0);
        } elseif ($bookId = $request->query('book_id')) {
            $query->where('book_id', (int) $bookId);
        }

        if ($color = $request->query('color')) {
            $query->where('color', $color);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function storeHighlight(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_id' => ['nullable', 'integer', 'exists:books,id', 'required_without:book_slug'],
            'book_slug' => ['nullable', 'string', 'exists:books,slug', 'required_without:book_id'],
            'cfi_range' => ['required', 'string', 'max:500'],
            'selected_text' => ['required', 'string', 'max:4000'],
            'color' => ['required', 'string', Rule::in(Highlight::COLORS)],
            'note' => ['nullable', 'string', 'max:4000'],
            'chapter' => ['nullable', 'string', 'max:191'],
        ]);

        $book = isset($validated['book_id'])
            ? Book::query()->findOrFail($validated['book_id'])
            : Book::query()->where('slug', $validated['book_slug'])->firstOrFail();

        $highlight = Highlight::query()->create([
            'user_id' => $request->user()->id,
            'book_id' => $book->id,
            'cfi_range' => $validated['cfi_range'],
            'selected_text' => $validated['selected_text'],
            'color' => $validated['color'],
            'note' => $validated['note'] ?? null,
            'chapter' => $validated['chapter'] ?? null,
        ]);

        return response()->json(['data' => $highlight], 201);
    }

    public function updateHighlight(Request $request, Highlight $highlight): JsonResponse
    {
        abort_unless($highlight->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'color' => ['sometimes', 'string', Rule::in(Highlight::COLORS)],
            'note' => ['nullable', 'string', 'max:4000'],
        ]);

        $highlight->update($validated);

        return response()->json(['data' => $highlight->fresh()]);
    }

    public function destroyHighlight(Request $request, Highlight $highlight): JsonResponse
    {
        abort_unless($highlight->user_id === $request->user()->id, 403);
        $highlight->delete();

        return response()->json(['deleted' => true]);
    }

    public function notes(Request $request): JsonResponse
    {
        $book = null;
        if ($slug = $request->query('book_slug')) {
            $book = Book::query()->where('slug', $slug)->firstOrFail();
        } elseif ($bookId = $request->query('book_id')) {
            $book = Book::query()->findOrFail((int) $bookId);
        }

        if ($book !== null) {
            return response()->json($this->reader->getNotebook($request->user(), $book));
        }

        return response()->json([
            'bookmarks' => Bookmark::query()->where('user_id', $request->user()->id)->with('book:id,title,title_en,slug')->latest()->get(),
            'highlights' => Highlight::query()->where('user_id', $request->user()->id)->with('book:id,title,title_en,slug')->latest()->get(),
        ]);
    }
}
