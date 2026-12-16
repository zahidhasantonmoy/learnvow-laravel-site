<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportWebController extends Controller
{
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
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'reason' => ['required', 'in:copyright,abuse,inappropriate,typo,other'],
            'details' => ['required', 'string', 'min:15', 'max:2000'],
            'evidence_url' => ['nullable', 'url', 'max:500'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $report = Report::query()->create([
            'reporter_id' => $user->id,
            'reporter_name' => $user->name,
            'reporter_email' => $user->email,
            'reportable_type' => Book::class,
            'reportable_id' => (int) $validated['book_id'],
            'reason' => $validated['reason'],
            'details' => trim($validated['details']),
            'evidence_url' => $validated['evidence_url'] ?? null,
            'status' => 'open',
            'sla_due_at' => now()->addHours(Report::SLA_HOURS),
        ]);

        return redirect()
            ->route('reports.create')
            ->with('status', __('engagement.report.submitted_flash', ['id' => \App\Support\BnNumeral::convert($report->id)]));
    }
}
