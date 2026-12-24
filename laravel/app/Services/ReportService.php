<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Report;
use App\Models\User;

class ReportService
{
    public function submitBookReport(
        User $user,
        Book $book,
        string $reason,
        string $details,
        ?string $evidenceUrl = null,
    ): Report {
        return Report::query()->create([
            'reporter_id' => $user->id,
            'reporter_name' => $user->name,
            'reporter_email' => $user->email,
            'reportable_type' => Book::class,
            'reportable_id' => $book->id,
            'reason' => $reason,
            'details' => trim($details),
            'evidence_url' => $evidenceUrl,
            'status' => 'open',
            'sla_due_at' => now()->addHours(Report::SLA_HOURS),
        ]);
    }
}
