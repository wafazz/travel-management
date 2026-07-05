@extends('adminlte::page')

@section('title', 'My Dashboard')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1 class="m-0">My Analytics</h1>
        @if ($agent)
            <span class="bi-period">Agent {{ $agent->agent_code }} · updated {{ now()->format('d M Y, H:i') }}</span>
        @endif
    </div>
@stop

@section('content')
    @if (session('error'))
        <div class="alert alert-warning"><i class="fas fa-lock mr-1"></i> {{ session('error') }}</div>
    @endif
    @if (! $agent)
        <div class="callout callout-warning">Your account is not an agent, so there's no personal analytics.</div>
    @else
    {{-- KPI tiles --}}
    <div class="bi-kpis">
        @php
            $tiles = [
                ['label' => 'My Sales', 'value' => 'RM '.number_format($stats['my_sales'], 0), 'icon' => 'fa-chart-line', 'c' => '#2a78d6'],
                ['label' => 'Commission Earned', 'value' => 'RM '.number_format($stats['earned'], 0), 'icon' => 'fa-coins', 'c' => '#eda100'],
                ['label' => 'Wallet Available', 'value' => 'RM '.number_format($stats['available'], 0), 'icon' => 'fa-wallet', 'c' => '#008300'],
                ['label' => 'Pending (hold)', 'value' => 'RM '.number_format($stats['pending'], 0), 'icon' => 'fa-hourglass-half', 'c' => '#e34948'],
                ['label' => 'Downline', 'value' => number_format($stats['downline']), 'icon' => 'fa-sitemap', 'c' => '#4a3aa7'],
                ['label' => 'My Bookings', 'value' => number_format($stats['my_bookings']), 'icon' => 'fa-receipt', 'c' => '#1baf7a'],
            ];
        @endphp
        @foreach ($tiles as $t)
            <div class="bi-tile" style="--accent: {{ $t['c'] }}">
                <div><div class="bi-tile-label">{{ $t['label'] }}</div><div class="bi-tile-value">{{ $t['value'] }}</div></div>
                <div class="bi-tile-icon"><i class="fas {{ $t['icon'] }}"></i></div>
            </div>
        @endforeach
    </div>

    {{-- Row 1 --}}
    <div class="row">
        <div class="col-lg-8">
            <div class="bi-card">
                <div class="bi-card-head"><h3>My sales</h3><span>Monthly collected, RM</span></div>
                <div class="bi-chart" style="height:280px"><canvas id="aTrend"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="bi-card">
                <div class="bi-card-head"><h3>Wallet</h3><span>Available vs pending</span></div>
                <div class="bi-chart" style="height:280px"><canvas id="aWallet"></canvas></div>
            </div>
        </div>
    </div>

    {{-- Row 2 --}}
    <div class="row">
        <div class="col-lg-6">
            <div class="bi-card">
                <div class="bi-card-head"><h3>Commission by level</h3><span>RM earned per cascade level</span></div>
                <div class="bi-chart" style="height:250px"><canvas id="aLevel"></canvas></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="bi-card">
                <div class="bi-card-head"><h3>Downline by depth</h3><span>Agents below you</span></div>
                <div class="bi-chart" style="height:250px"><canvas id="aDownline"></canvas></div>
            </div>
        </div>
    </div>

    {{-- Referral + recent --}}
    <div class="row">
        <div class="col-lg-4">
            <div class="bi-card h-100">
                <div class="bi-card-head"><h3>Grow your network</h3></div>
                <p class="text-muted small mb-2">Share your referral link to recruit agents into your downline.</p>
                <div class="input-group input-group-sm mb-3">
                    <input type="text" class="form-control" value="{{ url('/a/'.$agent->agent_code) }}" readonly onclick="this.select()">
                    <button class="btn btn-primary" id="copyRef" data-copy="{{ url('/a/'.$agent->agent_code) }}">Copy</button>
                </div>
                <a href="{{ route('admin.marketing.index') }}" class="btn btn-outline-primary btn-sm btn-block">Marketing tools & QR</a>
                <a href="{{ route('admin.wallet.index') }}" class="btn btn-outline-secondary btn-sm btn-block">My wallet</a>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="bi-card">
                <div class="bi-card-head"><h3>My recent bookings</h3><a href="{{ route('admin.wallet.index') }}" class="bi-link">Wallet</a></div>
                <div class="table-responsive">
                    <table class="table bi-table mb-0">
                        <thead><tr><th>Ref</th><th>Package</th><th class="text-right">Amount</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($recent as $b)
                                <tr>
                                    <td>{{ $b->booking_ref }}</td>
                                    <td>{{ $b->package->name ?? '—' }}</td>
                                    <td class="text-right">{{ number_format($b->amount, 2) }}</td>
                                    <td><span class="badge badge-{{ $b->status->badgeClass() }}">{{ $b->status->label() }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No bookings yet — share your link to start selling.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @endif
@stop

@push('css')
<style>
    .bi-period{ color:#6c757d; font-size:.82rem; }
    .bi-kpis{ display:grid; grid-template-columns:repeat(6,1fr); gap:14px; margin-bottom:16px; }
    @media (max-width:1200px){ .bi-kpis{ grid-template-columns:repeat(3,1fr);} }
    @media (max-width:576px){ .bi-kpis{ grid-template-columns:repeat(2,1fr);} }
    .bi-tile{ background:#fff; border-radius:10px; padding:16px 18px; box-shadow:0 1px 3px rgba(16,24,40,.08);
        border-left:4px solid var(--accent); display:flex; align-items:center; justify-content:space-between; }
    .bi-tile-label{ font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; color:#8a8f98; font-weight:600; }
    .bi-tile-value{ font-size:1.5rem; font-weight:700; color:#1b2733; line-height:1.25; margin-top:2px; }
    .bi-tile-icon{ color:var(--accent); font-size:1.4rem; }
    .bi-card{ background:#fff; border-radius:10px; box-shadow:0 1px 3px rgba(16,24,40,.08); padding:16px 18px; margin-bottom:16px; }
    .bi-card-head{ display:flex; align-items:baseline; justify-content:space-between; margin-bottom:10px; }
    .bi-card-head h3{ font-size:1rem; font-weight:700; color:#1b2733; margin:0; }
    .bi-card-head span{ font-size:.75rem; color:#8a8f98; }
    .bi-link{ font-size:.8rem; }
    .bi-table th{ font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; color:#8a8f98; border-top:0; }
    .bi-table td{ vertical-align:middle; }
</style>
@endpush

@section('plugins.Chartjs', true)

@if ($agent)
@push('js')
<script>
$(function () {
    const P = { blue:'#2a78d6', aqua:'#1baf7a', yellow:'#eda100', green:'#008300', violet:'#4a3aa7', red:'#e34948', ink:'#52514e', grid:'#edeceb' };
    Chart.defaults.color = P.ink;
    const rm = v => 'RM ' + Number(v).toLocaleString();

    // My sales trend — area (sequential blue).
    const tctx = document.getElementById('aTrend').getContext('2d');
    const grad = tctx.createLinearGradient(0,0,0,260);
    grad.addColorStop(0,'rgba(42,120,214,.28)'); grad.addColorStop(1,'rgba(42,120,214,0)');
    new Chart(tctx, {
        type:'line',
        data:{ labels:@json($trendLabels), datasets:[{ data:@json($trendValues), borderColor:P.blue, backgroundColor:grad,
            borderWidth:2, fill:true, tension:.35, pointRadius:4, pointBackgroundColor:'#fff', pointBorderColor:P.blue, pointBorderWidth:2 }] },
        options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ display:false }, tooltip:{ callbacks:{ label:c=>rm(c.parsed.y) } } },
            scales:{ y:{ beginAtZero:true, grid:{ color:P.grid }, ticks:{ callback:v=>'RM '+v } }, x:{ grid:{ display:false } } } }
    });

    // Wallet — donut (available vs pending). Status hues: available=good green, pending=warning amber.
    new Chart(document.getElementById('aWallet'), {
        type:'doughnut',
        data:{ labels:['Available','Pending'], datasets:[{ data:@json($walletSplit), backgroundColor:[P.green, P.yellow], borderColor:'#fff', borderWidth:2 }] },
        options:{ responsive:true, maintainAspectRatio:false, cutout:'62%',
            plugins:{ legend:{ position:'bottom', labels:{ boxWidth:12, padding:12 } }, tooltip:{ callbacks:{ label:c=>c.label+': '+rm(c.parsed) } } } }
    });

    // Commission by level — bar (sequential blue).
    new Chart(document.getElementById('aLevel'), {
        type:'bar',
        data:{ labels:@json($levelLabels), datasets:[{ data:@json($levelValues), backgroundColor:P.blue, borderRadius:4, barThickness:30 }] },
        options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ display:false }, tooltip:{ callbacks:{ label:c=>rm(c.parsed.y) } } },
            scales:{ y:{ beginAtZero:true, grid:{ color:P.grid } }, x:{ grid:{ display:false } } } }
    });

    // Downline by depth — horizontal bar (aqua).
    new Chart(document.getElementById('aDownline'), {
        type:'bar',
        data:{ labels:@json($downlineLabels), datasets:[{ data:@json($downlineValues), backgroundColor:P.aqua, borderRadius:4, barThickness:18 }] },
        options:{ indexAxis:'y', responsive:true, maintainAspectRatio:false, plugins:{ legend:{ display:false } },
            scales:{ x:{ beginAtZero:true, grid:{ color:P.grid }, ticks:{ precision:0 } }, y:{ grid:{ display:false } } } }
    });

    $('#copyRef').on('click', function () {
        navigator.clipboard.writeText($(this).data('copy'));
        $(this).text('Copied!'); setTimeout(()=>$(this).text('Copy'), 1500);
    });
});
</script>
@endpush
@endif
