@extends('adminlte::page')

@section('title', 'Agents')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">Agents</h1>
        <a href="{{ route('admin.agents.tree') }}" class="btn btn-outline-primary"><i class="fas fa-sitemap"></i> Tree view</a>
    </div>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="card">
        <div class="card-body table-responsive">
            <table id="agents" class="table table-striped">
                <thead>
                    <tr><th>#</th><th>Code</th><th>Name</th><th>Sponsor</th><th>Recruits</th><th>Status</th><th>KYC</th><th class="text-right">Action</th></tr>
                </thead>
                <tbody>
                    @foreach ($agents as $a)
                        <tr>
                            <td>{{ $a->id }}</td>
                            <td>{{ $a->agent_code }}</td>
                            <td>{{ $a->user->name ?? '—' }}</td>
                            <td>{{ $a->sponsor_id ?? '—' }}</td>
                            <td>{{ $a->recruits_count }}</td>
                            <td><span class="badge badge-{{ $a->status === 'active' ? 'success' : 'secondary' }}">{{ $a->status }}</span></td>
                            <td><span class="badge badge-{{ $a->kyc_status === 'approved' ? 'success' : 'warning' }}">{{ $a->kyc_status }}</span></td>
                            <td class="text-right">
                                @if ($a->kyc_status !== 'approved')
                                    <form action="{{ route('admin.agents.kyc', $a) }}" method="post" class="d-inline">
                                        @csrf
                                        <button class="btn btn-xs btn-success">Approve KYC</button>
                                    </form>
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
        $(function () { $('#agents').DataTable({ order: [[0, 'desc']], columnDefs: [{ type: 'num', targets: [0, 4] }] }); });
    </script>
@endpush
