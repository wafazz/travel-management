<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; }
        h1 { font-size: 20px; margin: 0; }
        .muted { color: #777; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { text-align: left; padding: 6px 8px; border-bottom: 1px solid #eee; }
        .right { text-align: right; }
        .total { font-size: 15px; font-weight: bold; }
        .head { border-bottom: 2px solid #3c8dbc; padding-bottom: 8px; margin-bottom: 12px; }
    </style>
</head>
<body>
    <div class="head">
        <h1>Travel Management System</h1>
        <span class="muted">Payment Receipt</span>
    </div>

    <table>
        <tr><th style="width:35%">Reference</th><td>{{ $booking->booking_ref }}</td></tr>
        <tr><th>Date</th><td>{{ $booking->created_at->format('Y-m-d') }}</td></tr>
        <tr><th>Customer</th><td>{{ $booking->customer_name }} ({{ $booking->customer_email }})</td></tr>
        <tr><th>Package</th><td>{{ $booking->package->name ?? '—' }}</td></tr>
        <tr><th>Agent</th><td>{{ $booking->agent ? $booking->agent->agent_code : '—' }}</td></tr>
        <tr><th>Status</th><td>{{ $booking->status->label() }}</td></tr>
    </table>

    <h3 style="margin-top:18px">Payments</h3>
    <table>
        <thead><tr><th>Date</th><th>Method</th><th>Reference</th><th class="right">Amount (RM)</th></tr></thead>
        <tbody>
            @foreach ($booking->payments as $p)
                <tr>
                    <td>{{ $p->paid_at?->format('Y-m-d') ?? $p->created_at->format('Y-m-d') }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', $p->method)) }}</td>
                    <td>{{ $p->reference ?? '—' }}</td>
                    <td class="right">{{ number_format($p->amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table style="margin-top:14px">
        <tr><td class="right">Total price</td><td class="right" style="width:120px">RM {{ number_format($booking->amount, 2) }}</td></tr>
        <tr><td class="right">Paid</td><td class="right">RM {{ number_format($booking->amount_paid, 2) }}</td></tr>
        <tr><td class="right total">Balance</td><td class="right total">RM {{ number_format($booking->balance(), 2) }}</td></tr>
    </table>

    <p class="muted" style="margin-top:24px">Generated {{ now()->format('Y-m-d H:i') }} — Travel Management System</p>
</body>
</html>
