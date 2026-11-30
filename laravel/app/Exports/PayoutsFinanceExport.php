<?php

namespace App\Exports;

use App\Models\AuthorPayout;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Super Admin finance ledger export for author payouts (BDT / integer poisha).
 *
 * @implements WithMapping<AuthorPayout>
 */
class PayoutsFinanceExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection(): Collection
    {
        return AuthorPayout::query()
            ->with(['author', 'approver'])
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Payout ID',
            'Period',
            'Author',
            'Amount (Poisha)',
            'Amount (BDT)',
            'Method',
            'Status',
            'Reference',
            'Approved By',
            'Approved At',
            'Paid At',
        ];
    }

    /**
     * @param  AuthorPayout  $row
     * @return list<int|string|null>
     */
    public function map($row): array
    {
        return [
            (int) $row->id,
            (string) $row->period_month,
            $row->author?->pen_name ?? 'Unknown',
            (int) $row->amount_poisha,
            number_format(((int) $row->amount_poisha) / 100, 2, '.', ''),
            (string) $row->method,
            (string) $row->status,
            $row->reference,
            $row->approver?->name,
            $row->approved_at?->toIso8601String(),
            $row->paid_at?->toIso8601String(),
        ];
    }
}
