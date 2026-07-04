@extends('adminlte::page')

@section('title', 'Withdrawals')

@section('content_header')
    <h1 class="m-0">Withdrawals</h1>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row">
        <div class="col-md-4">
            <div class="info-box">
                <span class="info-box-icon bg-dark"><i class="fas fa-landmark"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">HQ Wallet (orphan commission)</span>
                    <span class="info-box-number">RM {{ number_format($hqAvailable, 2) }} <small>avail</small> / RM {{ number_format($hqPending, 2) }} <small>pending</small></span>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body table-responsive">
            <table id="wd" class="table table-striped">
                <thead>
                    <tr><th>#</th><th>Agent</th><th>Amount</th><th>Bank</th><th>Status</th><th class="text-right">Actions</th></tr>
                </thead>
                <tbody>
                    @foreach ($withdrawals as $w)
                        <tr>
                            <td>{{ $w->id }}</td>
                            <td>{{ $w->agent->user->name ?? '—' }} <span class="text-muted">({{ $w->agent->agent_code ?? '—' }})</span></td>
                            <td>RM {{ number_format($w->amount, 2) }}</td>
                            <td>{{ $w->bank_name }} — {{ $w->bank_account }}</td>
                            <td><span class="badge badge-{{ ['requested'=>'warning','approved'=>'info','paid'=>'success','rejected'=>'danger'][$w->status] ?? 'secondary' }}">{{ ucfirst($w->status) }}</span></td>
                            <td class="text-right">
                                @if ($w->status === 'requested')
                                    <form action="{{ route('admin.withdrawals.approve', $w) }}" method="post" class="d-inline">@csrf<button class="btn btn-xs btn-info">Approve</button></form>
                                    <form action="{{ route('admin.withdrawals.reject', $w) }}" method="post" class="d-inline" onsubmit="return confirm('Reject and refund?')">@csrf<button class="btn btn-xs btn-danger">Reject</button></form>
                                @elseif ($w->status === 'approved')
                                    <form action="{{ route('admin.withdrawals.paid', $w) }}" method="post" class="d-inline">@csrf<button class="btn btn-xs btn-success">Mark paid</button></form>
                                    <form action="{{ route('admin.withdrawals.reject', $w) }}" method="post" class="d-inline" onsubmit="return confirm('Reject and refund?')">@csrf<button class="btn btn-xs btn-outline-danger">Reject</button></form>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@stop

@section('plugins.Datatables', true)

@push('js')
    <script>
        $(function () { $('#wd').DataTable({ order: [[0, 'desc']], columnDefs: [{ type: 'num', targets: 0 }] }); });
    </script>
@endpush
