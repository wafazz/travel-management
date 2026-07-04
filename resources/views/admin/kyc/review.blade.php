@extends('adminlte::page')

@section('title', 'KYC Review')

@section('content_header')
    <h1 class="m-0">KYC Review</h1>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="card">
        <div class="card-body table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr><th>Agent</th><th>Submitted</th><th>Document</th><th>Status</th><th class="text-right">Action</th></tr>
                </thead>
                <tbody>
                    @forelse ($agents as $a)
                        <tr>
                            <td>{{ $a->agent_code }} — {{ $a->user->name ?? '—' }}</td>
                            <td>{{ $a->kyc_submitted_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            <td>@if ($a->kyc_document)<a href="{{ asset('storage/'.$a->kyc_document) }}" target="_blank">view</a>@else — @endif</td>
                            <td><span class="badge badge-{{ ['approved'=>'success','submitted'=>'info','rejected'=>'danger'][$a->kyc_status] ?? 'warning' }}">{{ ucfirst($a->kyc_status) }}</span></td>
                            <td class="text-right">
                                @if ($a->kyc_status !== 'approved')
                                    <form action="{{ route('admin.kyc.approve', $a) }}" method="post" class="d-inline">@csrf<button class="btn btn-xs btn-success">Approve</button></form>
                                @endif
                                @if ($a->kyc_status === 'submitted')
                                    <form action="{{ route('admin.kyc.reject', $a) }}" method="post" class="d-inline" onsubmit="return confirm('Reject KYC?')">@csrf<button class="btn btn-xs btn-outline-danger">Reject</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-3">No KYC submissions.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@stop
