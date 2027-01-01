<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Receipt — {{ $order->order_number }}</title>
    <style>
        @page { size: 80mm auto; margin: 0; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans Mono, Consolas, monospace; font-size: 12px; color: #000; margin: 0; padding: 8px; }
        .receipt { width: 72mm; margin: 0 auto; }
        .c { text-align: center; }
        .shop { font-size: 15px; font-weight: bold; }
        hr { border: 0; border-top: 1px dashed #000; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1px 0; vertical-align: top; }
        td.r { text-align: right; white-space: nowrap; padding-left: 6px; }
        .total td { font-size: 14px; font-weight: bold; padding-top: 3px; }
        .sub { color: #333; font-size: 11px; }
        .actions { text-align: center; margin-bottom: 10px; }
        .actions button { padding: 6px 16px; font-size: 13px; cursor: pointer; }
        @media print { .no-print { display: none !important; } body { padding: 0; } }
    </style>
</head>
<body onload="window.print()">
@php
    $cur = $order->currency;
    $money = fn ($v) => number_format((float) $v, 2);
    // Cash handed over, passed by the POS right after the sale; it is not kept on the order.
    $received = is_numeric(request('received')) ? round((float) request('received'), 2) : null;
    $cashPart = collect($order->paymentParts())->where('method', 'cod')->sum('amount');
    $shop = array_filter([\App\Models\Setting::get('contact_address'), \App\Models\Setting::get('contact_phone')]);
    $label = fn ($m) => $m === 'cod' ? 'Cash' : \App\Support\PaymentMethods::label($m);
@endphp
    <div class="actions no-print"><button onclick="window.print()">Print</button></div>

    <div class="receipt">
        <div class="c shop">{{ \App\Models\Setting::get('site_name', 'Codeware') }}</div>
        @foreach ($shop as $detail)<div class="c sub">{{ $detail }}</div>@endforeach
        <div class="c sub">{{ $order->created_at->toDisplay() }}</div>
        <div class="c sub">Receipt {{ $order->order_number }}</div>
        @if ($order->cashier)<div class="c sub">Cashier: {{ $order->cashier->name }}</div>@endif
        @if ($order->customer_name !== 'Walk-in customer')<div class="c sub">Customer: {{ $order->customer_name }}@if ($order->customer_phone !== 'N/A') · {{ $order->customer_phone }}@endif</div>@endif
        <hr>
        <table>
            @foreach ($order->items as $item)
                <tr><td colspan="2">{{ $item->item_name }}@if ($item->variations) ({{ collect($item->variations)->implode(', ') }})@endif</td></tr>
                <tr><td class="sub">{{ $item->quantity }} × {{ $money($item->unit_price) }}</td><td class="r">{{ $money($item->line_total) }}</td></tr>
            @endforeach
        </table>
        <hr>
        <table>
            <tr><td>Subtotal</td><td class="r">{{ $money($order->subtotal) }}</td></tr>
            @if ((float) $order->discount > 0)<tr><td>Discount</td><td class="r">- {{ $money($order->discount) }}</td></tr>@endif
            @if ((float) $order->vat_amount > 0)<tr><td>{{ \App\Models\Setting::vatLabel() }}</td><td class="r">{{ $money($order->vat_amount) }}</td></tr>@endif
            @if ((float) $order->extra_charge > 0)<tr><td>Extra charge</td><td class="r">{{ $money($order->extra_charge) }}</td></tr>@endif
            <tr class="total"><td>TOTAL {{ $cur }}</td><td class="r">{{ $money($order->total) }}</td></tr>
        </table>
        <hr>
        <table>
            @foreach ($order->paymentParts() as $part)
                <tr><td>{{ $label($part['method']) }}</td><td class="r">{{ $order->payment_status === 'paid' ? $money($part['amount']) : 'Due' }}</td></tr>
            @endforeach
            @if ($received !== null && $cashPart > 0 && $received >= $cashPart)
                <tr><td>Cash received</td><td class="r">{{ $money($received) }}</td></tr>
                <tr><td>Change</td><td class="r">{{ $money($received - $cashPart) }}</td></tr>
            @endif
            @if ($order->refundedTotal() > 0)<tr><td>Refunded</td><td class="r">- {{ $money($order->refundedTotal()) }}</td></tr>@endif
        </table>
        <hr>
        <div class="c sub">Thank you!</div>
    </div>
</body>
</html>
