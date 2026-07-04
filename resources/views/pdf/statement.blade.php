<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #333; }
        h1 { font-size: 20px; margin: 0; }
        .muted { color: #777; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { text-align: left; padding: 5px 6px; border-bottom: 1px solid #eee; }
        .right { text-align: right; }
        .head { border-bottom: 2px solid #3c8dbc; padding-bottom: 8px; margin-bottom: 10px; }
        .box { display: inline-block; width: 45%; padding: 8px; background: #f6f8fa; margin-right: 6px; }
    </style>
</head>
<body>
    <div class="head">
        <h1>Wallet Statement</h1>
        <span class="muted">Agent {{ $agent->agent_code }} — {{ $agent->user->name ?? '' }}</span>
    </div>

    <div>
        <div class="box"><strong>Available:</strong> RM {{ number_format($available, 2) }}</div>
        <div class="box"><strong>Pending:</strong> RM {{ number_format($pending, 2) }}</div>
    </div>

    <table>
        <thead><tr><th>Date</th><th>Type</th><th class="right">Pending Δ</th><th class="right">Available Δ</th><th class="right">Avail after</th></tr></thead>
        <tbody>
            @forelse ($ledger as $t)
                <tr>
                    <td>{{ $t->created_at->format('Y-m-d H:i') }}</td>
                    <td>{{ ucwords(str_replace('_', ' ', $t->type)) }}</td>
                    <td class="right">{{ number_format($t->pending_delta, 2) }}</td>
                    <td class="right">{{ number_format($t->available_delta, 2) }}</td>
                    <td class="right">{{ number_format($t->available_after, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No activity.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="muted" style="margin-top:20px">Generated {{ now()->format('Y-m-d H:i') }} — Travel Management System</p>
</body>
</html>
