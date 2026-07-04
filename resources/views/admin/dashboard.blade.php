@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
    <h1 class="m-0">Dashboard</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner">
                    <h3>{{ $stats['agents'] }}</h3>
                    <p>Active Agents</p>
                </div>
                <div class="icon"><i class="fas fa-user-tie"></i></div>
                <a href="{{ url('admin/agents') }}" class="small-box-footer">
                    View <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner">
                    <h3>{{ $stats['bookings'] }}</h3>
                    <p>Bookings</p>
                </div>
                <div class="icon"><i class="fas fa-receipt"></i></div>
                <a href="{{ url('admin/bookings') }}" class="small-box-footer">
                    View <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner">
                    <h3>RM {{ number_format($stats['sales'], 2) }}</h3>
                    <p>Total Sales</p>
                </div>
                <div class="icon"><i class="fas fa-chart-line"></i></div>
                <a href="{{ url('admin/bookings') }}" class="small-box-footer">
                    View <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner">
                    <h3>RM {{ number_format($stats['pending_commission'], 2) }}</h3>
                    <p>Pending Commission</p>
                </div>
                <div class="icon"><i class="fas fa-coins"></i></div>
                <a href="{{ url('admin/commissions') }}" class="small-box-footer">
                    View <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Getting Started</h3>
        </div>
        <div class="card-body">
            <p class="mb-1">Phase 0 foundation is live. Dynamic multi-layer agent system is configured through
                <strong>Commission Levels</strong> (cascade depth) and <strong>Layer Settings</strong> (recruitment depth cap).</p>
            <p class="text-muted mb-0">See <code>Planning.md</code> for the full traceable build plan.</p>
        </div>
    </div>
@stop
