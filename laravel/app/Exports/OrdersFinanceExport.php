<?php

namespace App\Exports;

use App\Models\Order;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Super Admin finance ledger export for orders (BDT / integer poisha).
 *
 * @implements WithMapping<Order>
 */
class OrdersFinanceExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection(): Collection
    {
        return Order::query()
            ->with(['user', 'items'])
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Order Number',
            'Type',
            'Status',
            'Customer',
            'Subtotal (Poisha)',
            'Discount (Poisha)',
            'Fee (Poisha)',
            'Total (Poisha)',
            'Total (BDT)',
            'Author Share (Poisha)',
            'Platform Share (Poisha)',
            'Paid At',
            'Created At',
        ];
    }

    /**
     * @param  Order  $row
     * @return list<int|string|null>
     */
    public function map($row): array
    {
        $authorShare = (int) $row->items->sum('author_share');
        $platformShare = (int) $row->items->sum('platform_share');

        return [
            $row->order_number,
            $row->type,
            $row->status,
            $row->user?->name ?? 'Guest',
            (int) $row->subtotal_poisha,
            (int) $row->discount_poisha,
            (int) $row->fee_poisha,
            (int) $row->total_poisha,
            number_format(((int) $row->total_poisha) / 100, 2, '.', ''),
            $authorShare,
            $platformShare,
            $row->paid_at?->toIso8601String(),
            $row->created_at?->toIso8601String(),
        ];
    }
}
