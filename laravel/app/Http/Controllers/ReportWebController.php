<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Report;
use App\Models\Review;
use App\Services\ReportService;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportWebController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
    ) {}

    /**
     * The signed-in user's own reports, newest first.
     *
     * Scoped to `reporter_id` from the session user — never from the request — so one
     * reader can never read another's report, details or moderation notes.
     */
    public function index(Request $request): View
    {
        $reports = Report::query()
            ->where('reporter_id', $request->user()->id)
            ->with([
                'reportable' => function (MorphTo $morphTo): void {
                    $morphTo->constrain([
                        Book::class => static fn ($q) => $q->select('id', 'title', 'title_en', 'slug'),
                        Review::class => static fn ($q) => $q->select('id', 'book_id', 'body'),
                    ]);
                },
            ])
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('engagement.report-index', [
            'reports' => $reports,
        ]);
    }

    public function create(Request $request): View
    {
        $selectedBook = null;
        if ($request->filled('book')) {
            $selectedBook = Book::query()
                ->where('slug', (string) $request->query('book'))
                ->where('status', 'published')
                ->first(['id', 'title', 'slug']);
        }

        $books = Book::query()
            ->where('status', 'published')
            ->orderBy('title')
            ->limit(200)
            ->get(['id', 'title', 'slug']);

        return view('engagement.report-create', [
            'books' => $books,
            'selectedBook' => $selectedBook,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'book_id' => ['required', 'integer', Rule::exists('books', 'id')->where('status', 'published')],
            'reason' => ['required', 'in:copyright,abuse,inappropriate,typo,other'],
            'details' => ['required', 'string', 'min:15', 'max:2000'],
            'evidence_url' => ['nullable', 'url', 'max:500'],
        ]);

        $book = Book::query()->published()->findOrFail((int) $validated['book_id']);

        $report = $this->reports->submitBookReport(
            user: $request->user(),
            book: $book,
            reason: (string) $validated['reason'],
            details: (string) $validated['details'],
            evidenceUrl: $validated['evidence_url'] ?? null,
        );

        return redirect()
            ->route('reports.create')
            ->with('status', __('engagement.report.submitted_flash', ['id' => \App\Support\BnNumeral::convert($report->id)]));
    }
}
