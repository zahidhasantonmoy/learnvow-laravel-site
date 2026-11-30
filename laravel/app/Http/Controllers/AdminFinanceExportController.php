<?php

namespace App\Http\Controllers;

use App\Exports\OrdersFinanceExport;
use App\Exports\PayoutsFinanceExport;
use App\Services\AdminOperationsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Super Admin ONLY finance Excel exports (maatwebsite/excel).
 * Every export writes an audit_logs entry.
 */
class AdminFinanceExportController extends Controller
{
    public function __construct(
        private readonly AdminOperationsService $operations,
    ) {}

    public function orders(Request $request): BinaryFileResponse
    {
        Gate::authorize('finance.export');

        $filename = 'learnvow-orders-'.now()->format('Ymd-His').'.xlsx';

        $this->operations->recordAudit(
            action: 'finance.exported',
            subject: null,
            actor: $request->user(),
            before: null,
            after: [
                'report' => 'orders',
                'filename' => $filename,
            ],
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return Excel::download(new OrdersFinanceExport, $filename);
    }

    public function payouts(Request $request): BinaryFileResponse
    {
        Gate::authorize('finance.export');

        $filename = 'learnvow-payouts-'.now()->format('Ymd-His').'.xlsx';

        $this->operations->recordAudit(
            action: 'finance.exported',
            subject: null,
            actor: $request->user(),
            before: null,
            after: [
                'report' => 'payouts',
                'filename' => $filename,
            ],
            ip: $request->ip(),
            userAgent: $request->userAgent(),
        );

        return Excel::download(new PayoutsFinanceExport, $filename);
    }
}
