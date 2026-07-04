@extends('adminlte::page')

@section('title', 'Commission Runs')

@section('content_header')
    <h1 class="m-0">Commission Runs</h1>
    <p class="text-muted mb-0">Runs land <strong>pending</strong> (default-deny). Promoting credits wallets — gated by <code>commission.adjust</code>.</p>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card">
        <div class="card-body table-responsive">
            <table id="runs" class="table table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Booking</th>
                        <th>Base</th>
                        <th>Total Commission</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($runs as $run)
                        <tr>
                            <td>{{ $run->id }}</td>
                            <td>{{ $run->booking->booking_ref ?? '—' }}</td>
                            <td>RM {{ number_format($run->base_amount, 2) }}</td>
                            <td>RM {{ number_format($run->total, 2) }}</td>
                            <td>
                                <span class="badge badge-{{ ['pending' => 'warning', 'promoted' => 'success', 'reversed' => 'danger'][$run->status] ?? 'secondary' }}">
                                    {{ ucfirst($run->status) }}
                                </span>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('admin.commissions.show', $run) }}" class="btn btn-xs btn-outline-secondary">Splits</a>
                                @can('commission.adjust')
                                    @if ($run->status === 'pending')
                                        <form action="{{ route('admin.commissions.promote', $run) }}" method="post" class="d-inline"
                                              onsubmit="return confirm('Promote this run? This will credit wallets (KPDN gate).')">
                                            @csrf
                                            <button class="btn btn-xs btn-success">Promote</button>
                                        </form>
                                    @endif
                                @endcan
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
        $(function () {
            $('#runs').DataTable({ order: [[0, 'desc']], columnDefs: [{ type: 'num', targets: 0 }] });
        });
    </script>
@endpush
