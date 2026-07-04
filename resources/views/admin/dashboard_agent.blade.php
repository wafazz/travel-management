@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
    <h1 class="m-0">My Dashboard</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner"><h3>RM {{ number_format($stats['my_sales'], 0) }}</h3><p>My Sales</p></div>
                <div class="icon"><i class="fas fa-chart-line"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-primary">
                <div class="inner"><h3>{{ $stats['downline'] }}</h3><p>Downline Agents</p></div>
                <div class="icon"><i class="fas fa-sitemap"></i></div>
                <a href="{{ route('admin.agents.tree') }}" class="small-box-footer">View tree <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner"><h3>RM {{ number_format($stats['available'], 0) }}</h3><p>Wallet Available</p></div>
                <div class="icon"><i class="fas fa-wallet"></i></div>
                <a href="{{ route('admin.wallet.index') }}" class="small-box-footer">Wallet <i class="fas fa-arrow-circle-right"></i></a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner"><h3>RM {{ number_format($stats['earned'], 0) }}</h3><p>Commission Earned</p></div>
                <div class="icon"><i class="fas fa-coins"></i></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <p class="mb-1">Your agent code: <strong>{{ $agent->agent_code ?? '—' }}</strong>
                — share <code>{{ url('/a/'.($agent->agent_code ?? '')) }}</code> to recruit, or a package link to sell.</p>
            <p class="text-muted mb-0">Bookings made: {{ $stats['my_bookings'] }} · Pending wallet: RM {{ number_format($stats['pending'], 2) }}</p>
        </div>
    </div>
@stop
