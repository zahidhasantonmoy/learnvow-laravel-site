<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->order_number }} — LearnVow</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #14304A; font-size: 12px; line-height: 1.5; margin: 24px; }
        .header { border-bottom: 2px solid #1B5E3B; padding-bottom: 12px; margin-bottom: 18px; }
        .brand { font-size: 20px; font-weight: bold; color: #0D3A26; margin: 0; }
        .meta { margin-top: 4px; color: #475569; font-size: 11px; }
        .grid { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .grid td { vertical-align: top; width: 50%; padding: 4px 0; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th { background: #FAF5EA; border-bottom: 1px solid #D6CCB5; text-align: left; padding: 8px; font-size: 11px; color: #0D3A26; }
        table.items td { border-bottom: 1px solid #E5DEC9; padding: 8px; }
        .right { text-align: right; }
        .totals { width: 260px; margin-left: auto; margin-top: 14px; border-collapse: collapse; }
        .totals td { padding: 4px 8px; }
        .totals tr.grand td { font-weight: bold; font-size: 14px; border-top: 2px solid #1B5E3B; color: #0D3A26; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; text-transform: uppercase; background: #ECFDF5; color: #0D3A26; }
        .badge.refunded { background: #FEF2F2; color: #991B1B; }
        .footer { margin-top: 28px; padding-top: 10px; border-top: 1px solid #E5DEC9; font-size: 10px; color: #64748B; }
    </style>
</head>
<body>
    @php
        $formatBdt = static fn (int $poisha): string => 'BDT '.number_format($poisha / 100, 2);
    @endphp

    <div class="header">
        <p class="brand">LearnVow — Tax &amp; Payment Invoice</p>
        <p class="meta">
            Invoice #: <strong>{{ $order->order_number }}</strong>
            &nbsp;|&nbsp;
            Issued: {{ ($order->paid_at ?? $order->created_at)->format('d M Y, H:i') }}
            &nbsp;|&nbsp;
            Status: <span class="badge {{ $order->status === 'refunded' ? 'refunded' : '' }}">{{ strtoupper($order->status) }}</span>
        </p>
    </div>

    <table class="grid">
        <tr>
            <td>
                <strong>Billed To</strong><br>
                {{ $order->user?->name ?? 'LearnVow Reader' }}<br>
                @if ($order->user?->phone) Phone: {{ $order->user->phone }}<br> @endif
                @if ($order->user?->email) Email: {{ $order->user->email }} @endif
            </td>
            <td class="right">
                <strong>Payment Details</strong><br>
                Order Type: {{ strtoupper(str_replace('_', ' ', $order->type)) }}<br>
                Method: {{ strtoupper((string) ($payment?->method ?? 'manual')) }}
                @if ($payment?->provider) ({{ strtoupper($payment->provider) }}) @endif<br>
                @if ($payment?->trx_id) TrxID: <strong>{{ $payment->trx_id }}</strong><br> @endif
                Currency: {{ $order->currency ?: 'BDT' }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Item</th>
                <th>Type</th>
                <th class="right">Qty</th>
                <th class="right">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($order->items as $item)
                <tr>
                    <td>{{ $item->title_snapshot }}</td>
                    <td>{{ strtoupper($item->item_type) }}</td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ $formatBdt((int) $item->gross_poisha) }}</td>
                </tr>
            @empty
                <tr>
                    <td>Account Balance Top-Up</td>
                    <td>WALLET_TOPUP</td>
                    <td class="right">1</td>
                    <td class="right">{{ $formatBdt((int) $order->total_poisha) }}</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="right">{{ $formatBdt((int) $order->subtotal_poisha) }}</td>
        </tr>
        @if ($order->discount_poisha > 0)
            <tr>
                <td>Discount</td>
                <td class="right">- {{ $formatBdt((int) $order->discount_poisha) }}</td>
            </tr>
        @endif
        <tr class="grand">
            <td>Total Paid</td>
            <td class="right">{{ $formatBdt((int) $order->total_poisha) }}</td>
        </tr>
    </table>

    @if ($order->giftCode)
        <p style="margin-top: 16px;">
            <strong>Gift Code:</strong> {{ $order->giftCode->code }} ({{ strtoupper($order->giftCode->status) }})
            — Recipient: {{ $order->giftCode->recipient_contact }}
        </p>
    @endif

    @if ($order->status === 'refunded' && $order->refund_reason)
        <p style="margin-top: 14px; color: #991B1B;">
            <strong>Refunded:</strong> {{ $order->refunded_at?->format('d M Y H:i') }} — {{ $order->refund_reason }}
        </p>
    @endif

    <div class="footer">
        LearnVow Bangladesh — Computer-generated invoice. Refunds are processed via the original payment method; account balance has no cash-out.
    </div>
</body>
</html>
