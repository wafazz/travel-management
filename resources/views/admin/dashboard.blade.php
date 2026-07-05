@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center flex-wrap">
        <h1 class="m-0">Analytics</h1>
        <span class="bi-period">Last 6 months · updated {{ now()->format('d M Y, H:i') }}</span>
    </div>
@stop

@section('content')
    @if (session('error'))
        <div class="alert alert-warning"><i class="fas fa-lock mr-1"></i> {{ session('error') }}</div>
    @endif

    {{-- KPI tiles --}}
    <div class="bi-kpis">
        @php
            $tiles = [
                ['label' => 'Total Collected', 'value' => 'RM '.number_format($kpis['collected'], 0), 'icon' => 'fa-money-bill-wave', 'c' => '#2a78d6'],
                ['label' => 'Bookings', 'value' => number_format($kpis['bookings']), 'icon' => 'fa-receipt', 'c' => '#1baf7a'],
                ['label' => 'Conversion', 'value' => $kpis['conversion'].'%', 'icon' => 'fa-bullseye', 'c' => '#eda100'],
                ['label' => 'Active Agents', 'value' => number_format($kpis['agents']), 'icon' => 'fa-user-tie', 'c' => '#4a3aa7'],
                ['label' => 'Pending Commission', 'value' => 'RM '.number_format($kpis['pending_commission'], 0), 'icon' => 'fa-hourglass-half', 'c' => '#e34948'],
                ['label' => 'Avg Booking', 'value' => 'RM '.number_format($kpis['avg_booking'], 0), 'icon' => 'fa-chart-line', 'c' => '#008300'],
            ];
        @endphp
        @foreach ($tiles as $t)
            <div class="bi-tile" style="--accent: {{ $t['c'] }}">
                <div class="bi-tile-body">
                    <div class="bi-tile-label">{{ $t['label'] }}</div>
                    <div class="bi-tile-value">{{ $t['value'] }}</div>
                </div>
                <div class="bi-tile-icon"><i class="fas {{ $t['icon'] }}"></i></div>
            </div>
        @endforeach
    </div>

    {{-- Charts row 1 --}}
    <div class="row">
        <div class="col-lg-8">
            <div class="bi-card">
                <div class="bi-card-head"><h3>Collected revenue</h3><span>Monthly, RM</span></div>
                <div class="bi-chart" style="height:280px"><canvas id="trendChart"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="bi-card">
                <div class="bi-card-head"><h3>Bookings by status</h3><span>Share of {{ $kpis['bookings'] }}</span></div>
                <div class="bi-chart" style="height:280px"><canvas id="statusChart"></canvas></div>
            </div>
        </div>
    </div>

    {{-- Charts row 2 --}}
    <div class="row">
        <div class="col-lg-4">
            <div class="bi-card">
                <div class="bi-card-head"><h3>Revenue by type</h3><span>RM collected</span></div>
                <div class="bi-chart" style="height:250px"><canvas id="typeChart"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="bi-card">
                <div class="bi-card-head"><h3>Commission</h3><span>RM by run status</span></div>
                <div class="bi-chart" style="height:250px"><canvas id="commChart"></canvas></div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="bi-card">
                <div class="bi-card-head"><h3>Top agents</h3><span>By sales</span></div>
                <div class="bi-chart" style="height:250px"><canvas id="agentChart"></canvas></div>
            </div>
        </div>
    </div>

    {{-- Recent activity (also the accessible table view for the charts) --}}
    <div class="bi-card">
        <div class="bi-card-head"><h3>Recent bookings</h3><a href="{{ route('admin.bookings.index') }}" class="bi-link">View all</a></div>
        <div class="table-responsive">
            <table class="table bi-table mb-0">
                <thead><tr><th>Ref</th><th>Package</th><th>Agent</th><th class="text-right">Amount</th><th class="text-right">Paid</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($recent as $b)
                        <tr>
                            <td><a href="{{ route('admin.bookings.show', $b) }}">{{ $b->booking_ref }}</a></td>
                            <td>{{ $b->package->name ?? '—' }}</td>
                            <td>{{ $b->agent?->agent_code ?? '—' }}</td>
                            <td class="text-right">{{ number_format($b->amount, 2) }}</td>
                            <td class="text-right">{{ number_format($b->amount_paid, 2) }}</td>
                            <td><span class="badge badge-{{ $b->status->badgeClass() }}">{{ $b->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-3">No bookings yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@stop

@push('css')
<style>
    .bi-period { color:#6c757d; font-size:.82rem; }
    .bi-kpis { display:grid; grid-template-columns:repeat(6,1fr); gap:14px; margin-bottom:16px; }
    @media (max-width:1200px){ .bi-kpis{ grid-template-columns:repeat(3,1fr);} }
    @media (max-width:576px){ .bi-kpis{ grid-template-columns:repeat(2,1fr);} }
    .bi-tile { background:#fff; border-radius:10px; padding:16px 18px; box-shadow:0 1px 3px rgba(16,24,40,.08);
        border-left:4px solid var(--accent); display:flex; align-items:center; justify-content:space-between; }
    .bi-tile-label { font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; color:#8a8f98; font-weight:600; }
    .bi-tile-value { font-size:1.5rem; font-weight:700; color:#1b2733; line-height:1.25; margin-top:2px; }
    .bi-tile-icon { color:var(--accent); opacity:.85; font-size:1.4rem; }
    .bi-card { background:#fff; border-radius:10px; box-shadow:0 1px 3px rgba(16,24,40,.08); padding:16px 18px; margin-bottom:16px; }
    .bi-card-head { display:flex; align-items:baseline; justify-content:space-between; margin-bottom:10px; }
    .bi-card-head h3 { font-size:1rem; font-weight:700; color:#1b2733; margin:0; }
    .bi-card-head span { font-size:.75rem; color:#8a8f98; }
    .bi-link { font-size:.8rem; }
    .bi-table th { font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; color:#8a8f98; border-top:0; }
    .bi-table td { vertical-align:middle; }
</style>
@endpush

@section('plugins.Chartjs', true)

@push('js')
<script>
$(function () {
    const P = { blue:'#2a78d6', aqua:'#1baf7a', yellow:'#eda100', green:'#008300', violet:'#4a3aa7', red:'#e34948', ink:'#52514e', grid:'#edeceb' };
    Chart.defaults.font.family = 'Source Sans Pro, sans-serif';
    Chart.defaults.color = P.ink;
    const rm = v => 'RM ' + Number(v).toLocaleString();

    // Trend — single series area (sequential blue).
    const tctx = document.getElementById('trendChart').getContext('2d');
    const grad = tctx.createLinearGradient(0,0,0,260);
    grad.addColorStop(0,'rgba(42,120,214,.28)'); grad.addColorStop(1,'rgba(42,120,214,0)');
    new Chart(tctx, {
        type:'line',
        data:{ labels:@json($trendLabels), datasets:[{ label:'Collected', data:@json($trendValues),
            borderColor:P.blue, backgroundColor:grad, borderWidth:2, fill:true, tension:.35,
            pointRadius:4, pointBackgroundColor:'#fff', pointBorderColor:P.blue, pointBorderWidth:2 }] },
        options:{ responsive:true, maintainAspectRatio:false, plugins:{ legend:{ display:false },
            tooltip:{ callbacks:{ label:c=>rm(c.parsed.y) } } },
            scales:{ y:{ beginAtZero:true, grid:{ color:P.grid }, ticks:{ callback:v=>'RM '+v } }, x:{ grid:{ display:false } } } }
    });

    // Bookings by status — donut (categorical, legend + tooltip).
    const byStatus = @json($byStatus);
    const cat = [P.blue, P.aqua, P.yellow, P.green, P.violet, P.red];
    new Chart(document.getElementById('statusChart'), {
        type:'doughnut',
        data:{ labels:byStatus.map(r=>r.label), datasets:[{ data:byStatus.map(r=>r.value),
            backgroundColor:cat, borderColor:'#fff', borderWidth:2 }] },
        options:{ responsive:true, maintainAspectRatio:false, cutout:'62%',
            plugins:{ legend:{ position:'right', labels:{ boxWidth:12, padding:10, font:{ size:11 } } } } }
    });

    // Revenue by type — horizontal bar (categorical by type).
    const byType = @json($byType);
    const typeLabels = Object.keys(byType); const typeColors = typeLabels.map((_,i)=>cat[i%cat.length]);
    new Chart(document.getElementById('typeChart'), {
        type:'bar',
        data:{ labels:typeLabels.map(t=>t.charAt(0).toUpperCase()+t.slice(1)),
            datasets:[{ data:Object.values(byType).map(Number), backgroundColor:typeColors, borderRadius:4, barThickness:18 }] },
        options:{ indexAxis:'y', responsive:true, maintainAspectRatio:false,
            plugins:{ legend:{ display:false }, tooltip:{ callbacks:{ label:c=>rm(c.parsed.x) } } },
            scales:{ x:{ beginAtZero:true, grid:{ color:P.grid } }, y:{ grid:{ display:false } } } }
    });

    // Commission by run status — bar (status palette).
    const comm = @json($commByStatus);
    const commOrder = ['pending','promoted','reversed'];
    const commColor = { pending:P.yellow, promoted:P.green, reversed:P.red };
    new Chart(document.getElementById('commChart'), {
        type:'bar',
        data:{ labels:commOrder.map(s=>s.charAt(0).toUpperCase()+s.slice(1)),
            datasets:[{ data:commOrder.map(s=>Number(comm[s]||0)), backgroundColor:commOrder.map(s=>commColor[s]), borderRadius:4, barThickness:34 }] },
        options:{ responsive:true, maintainAspectRatio:false,
            plugins:{ legend:{ display:false }, tooltip:{ callbacks:{ label:c=>rm(c.parsed.y) } } },
            scales:{ y:{ beginAtZero:true, grid:{ color:P.grid } }, x:{ grid:{ display:false } } } }
    });

    // Top agents — horizontal bar (single sequential blue).
    const agents = @json($topAgents);
    new Chart(document.getElementById('agentChart'), {
        type:'bar',
        data:{ labels:agents.map(a=>a.agent_code), datasets:[{ data:agents.map(a=>Number(a.total)),
            backgroundColor:P.blue, borderRadius:4, barThickness:18 }] },
        options:{ indexAxis:'y', responsive:true, maintainAspectRatio:false,
            plugins:{ legend:{ display:false }, tooltip:{ callbacks:{ title:c=>agents[c[0].dataIndex].name, label:c=>rm(c.parsed.x) } } },
            scales:{ x:{ beginAtZero:true, grid:{ color:P.grid } }, y:{ grid:{ display:false } } } }
    });
});
</script>
@endpush
