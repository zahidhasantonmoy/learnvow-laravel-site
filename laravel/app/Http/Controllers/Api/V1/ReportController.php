<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'book_slug' => ['nullable', 'string', 'max:191', 'exists:books,slug', 'required_without:book_id'],
            'book_id' => ['nullable', 'integer', 'exists:books,id', 'required_without:book_slug'],
            'reason' => ['required', 'in:copyright,abuse,inappropriate,typo,other'],
            'details' => ['required', 'string', 'min:15', 'max:2000'],
            'evidence_url' => ['nullable', 'url', 'max:500'],
        ]);

        $book = ! empty($validated['book_id'])
            ? Book::query()->published()->findOrFail((int) $validated['book_id'])
            : Book::query()->published()->where('slug', (string) $validated['book_slug'])->firstOrFail();

        $report = $this->reports->submitBookReport(
            user: $request->user(),
            book: $book,
            reason: (string) $validated['reason'],
            details: (string) $validated['details'],
            evidenceUrl: $validated['evidence_url'] ?? null,
        );

        return response()->json([
            'data' => [
                'id' => $report->id,
                'status' => $report->status,
                'sla_due_at' => $report->sla_due_at?->toIso8601String(),
            ],
        ], 201);
    }
}
