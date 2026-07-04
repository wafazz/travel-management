@extends('adminlte::page')

@section('title', 'Packages')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">Packages</h1>
        <a href="{{ route('admin.packages.create') }}" class="btn btn-success"><i class="fas fa-plus"></i> New Package</a>
    </div>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="card">
        <div class="card-body table-responsive">
            <table id="packages" class="table table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Price (RM)</th>
                        <th>Override %</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($packages as $p)
                        <tr>
                            <td>{{ $p->id }}</td>
                            <td>
                                @if ($p->image)
                                    <img src="{{ asset('storage/'.$p->image) }}" alt="" width="36" class="img-thumbnail mr-1">
                                @endif
                                {{ $p->name }}
                            </td>
                            <td><span class="badge badge-info text-uppercase">{{ $p->type }}</span></td>
                            <td>{{ number_format($p->price, 2) }}</td>
                            <td>{{ $p->commission_override_pct !== null ? $p->commission_override_pct.'%' : '—' }}</td>
                            <td>
                                <span class="badge {{ $p->is_active ? 'badge-success' : 'badge-secondary' }}">
                                    {{ $p->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('packages.show', $p) }}" target="_blank" class="btn btn-xs btn-outline-secondary">View</a>
                                <a href="{{ route('admin.packages.edit', $p) }}" class="btn btn-xs btn-primary">Edit</a>
                                <form action="{{ route('admin.packages.destroy', $p) }}" method="post" class="d-inline"
                                      onsubmit="return confirm('Delete this package?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-xs btn-danger">Delete</button>
                                </form>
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
            $('#packages').DataTable({
                order: [[0, 'desc']],
                columnDefs: [{ type: 'num', targets: 0 }],
            });
        });
    </script>
@endpush
