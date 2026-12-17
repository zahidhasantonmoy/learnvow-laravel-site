<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Payout Statement #{{ $payout->id }} — LearnVow</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #111827; font-size: 12px; line-height: 1.5; margin: 24px; }
        .header { border-bottom: 2px solid #0F5C73; padding-bottom: 12px; margin-bottom: 18px; }
        .brand { font-size: 20px; font-weight: bold; color: #0B4759; margin: 0; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th { background: #F6F8FA; border-bottom: 1px solid #DCE4EC; text-align: left; padding: 8px; font-size: 11px; color: #0B4759; }
        td { border-bottom: 1px solid #DCE4EC; padding: 8px; }
        .right { text-align: right; }
        .summary { margin-top: 18px; background: #F6F8FA; border: 1px solid #DCE4EC; border-left: 3px solid #0F5C73; padding: 12px; }
    </style>
</head>
<body>
    @php
        $fmt = static fn (int $p): string => 'BDT '.number_format($p / 100, 2);
    @endphp

    <div class="header">
        <p class="brand">LearnVow — Author Royalty Payout Statement</p>
        <p style="margin: 4px 0 0; font-size: 11px; color: #526071;">
            Statement #: <strong>LV-PAYOUT-{{ $payout->id }}</strong>
            &nbsp;|&nbsp; Period: <strong>{{ $payout->period_month }}</strong>
            &nbsp;|&nbsp; Status: <strong>{{ strtoupper($payout->status) }}</strong>
        </p>
    </div>

    <div class="summary">
        <strong>Author:</strong> {{ $payout->author?->pen_name }} ({{ $payout->author?->pen_name_en }})<br>
        <strong>Royalty Share:</strong> {{ $payout->author?->revenue_share_pct ?? 80 }}% of Net<br>
        <strong>Payout Method:</strong> {{ strtoupper($payout->method) }} ({{ $maskedDestination }})<br>
        <strong>Payout Amount:</strong> {{ $fmt((int) $payout->amount_poisha) }}<br>
        @if ($payout->trx_reference)
            <strong>bKash Disbursement Reference:</strong> {{ $payout->trx_reference }}<br>
        @endif
        @if ($payout->paid_at)
            <strong>Paid At:</strong> {{ $payout->paid_at->format('d M Y, H:i') }}
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Source</th>
                <th>Book</th>
                <th class="right">Gross</th>
                <th class="right">Share %</th>
                <th class="right">Author Net</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payout->earnings as $item)
                <tr>
                    <td>{{ strtoupper($item->source) }}</td>
                    <td>{{ $item->book?->title ?? 'Subscription Pool' }}</td>
                    <td class="right">{{ $fmt((int) $item->gross_poisha) }}</td>
                    <td class="right">{{ $item->share_pct }}%</td>
                    <td class="right">{{ $fmt((int) $item->net_poisha) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Settled monthly royalty disbursement ({{ $fmt((int) $payout->amount_poisha) }}).</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p style="margin-top: 24px; font-size: 10px; color: #526071;">
        LearnVow Bangladesh — Transparent 80% net author royalty model. Approved by Super Admin.
    </p>
</body>
</html>
