<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Z-report — shift #{{ $shift->id }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Helvetica, Arial, sans-serif; color: #1f2937; margin: 0; padding: 32px; }
        .sheet { max-width: 420px; margin: 0 auto; }
        h1 { font-size: 18px; margin: 0 0 2px; }
        .muted { color: #6b7280; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 14px; font-size: 14px; }
        td { padding: 4px 0; }
        td.r { text-align: right; font-variant-numeric: tabular-nums; }
        tr.sep td { border-top: 1px solid #d1d5db; padding-top: 8px; font-weight: bold; }
        .over { color: #059669; } .short { color: #dc2626; }
        .actions { text-align: center; margin-bottom: 20px; }
        .actions button { padding: 9px 20px; border-radius: 8px; border: 1px solid #d1d5db; background: #fff; font-weight: 600; cursor: pointer; }
        @media print { .no-print { display: none !important; } body { padding: 0; } }
    </style>
</head>
<body>
@php $money = fn ($v) => number_format((float) $v, 2); @endphp
    <div class="actions no-print"><button onclick="window.print()">Print</button></div>
    <div class="sheet">
        <h1>Z-report · {{ \App\Models\Setting::get('site_name', 'Codeware') }}</h1>
        <div class="muted">Cashier: {{ $shift->user?->name }}</div>
        <div class="muted">Opened {{ $shift->opened_at->toDisplay() }}</div>
        <div class="muted">{{ $shift->closed_at ? 'Closed '.$shift->closed_at->toDisplay() : 'Still open (figures so far)' }}</div>

        <table>
            <tr><td>Sales ({{ $summary['orders'] }} orders)</td><td class="r">{{ $money($summary['sales']) }}</td></tr>
            @foreach ($summary['by_method'] as $method => $amount)
                <tr><td class="muted">&nbsp;&nbsp;{{ $method === 'cod' ? 'Cash' : \App\Support\PaymentMethods::label($method) }}</td><td class="r muted">{{ $money($amount) }}</td></tr>
            @endforeach
            <tr><td>Refunds</td><td class="r">- {{ $money($summary['refunds']) }}</td></tr>
            <tr class="sep"><td>Opening cash</td><td class="r">{{ $money($shift->opening_cash) }}</td></tr>
            <tr><td>+ Cash sales</td><td class="r">{{ $money($summary['cash_sales']) }}</td></tr>
            <tr><td>- Cash refunds</td><td class="r">{{ $money($summary['cash_refunds']) }}</td></tr>
            <tr class="sep"><td>Expected in till</td><td class="r">{{ $money($shift->expected_cash ?? $summary['expected_cash']) }}</td></tr>
            @if ($shift->closed_at)
                <tr><td>Counted</td><td class="r">{{ $money($shift->closing_cash) }}</td></tr>
                <tr class="sep"><td>Difference</td><td class="r {{ (float) $shift->difference < 0 ? 'short' : ((float) $shift->difference > 0 ? 'over' : '') }}">{{ $money($shift->difference) }}</td></tr>
            @endif
        </table>
        @if ($shift->note)<p class="muted">Note: {{ $shift->note }}</p>@endif
    </div>
</body>
</html>
