@extends('adminlte::page')

@section('title', 'Bookings')

@section('content_header')
    <h1 class="m-0">Bookings</h1>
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
            <table id="bookings" class="table table-striped">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Ref</th>
                        <th>Package</th>
                        <th>Customer</th>
                        <th>Agent</th>
                        <th>Amount</th>
                        <th>Balance</th>
                        <th>Status</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($bookings as $b)
                        <tr>
                            <td>{{ $b->id }}</td>
                            <td><a href="{{ route('admin.bookings.show', $b) }}">{{ $b->booking_ref }}</a></td>
                            <td>{{ $b->package->name ?? '—' }}</td>
                            <td>{{ $b->customer_name }}</td>
                            <td>{{ $b->agent?->agent_code ?? '—' }}</td>
                            <td>{{ number_format($b->amount, 2) }}</td>
                            <td class="{{ $b->balance() > 0 ? 'text-danger' : 'text-success' }}">{{ number_format($b->balance(), 2) }}</td>
                            <td><span class="badge badge-{{ $b->status->badgeClass() }}">{{ $b->status->label() }}</span></td>
                            <td class="text-right">
                                @php $next = collect($b->status->allowedNext())->reject(fn ($s) => $s === \App\Enums\BookingStatus::Paid); @endphp
                                @if ($next->count())
                                    <div class="btn-group">
                                        <button type="button" class="btn btn-xs btn-outline-primary dropdown-toggle" data-toggle="dropdown">Move to</button>
                                        <div class="dropdown-menu dropdown-menu-right">
                                            @foreach ($next as $s)
                                                <form action="{{ route('admin.bookings.transition', $b) }}" method="post">
                                                    @csrf
                                                    <input type="hidden" name="status" value="{{ $s->value }}">
                                                    <button type="submit" class="dropdown-item">{{ $s->label() }}</button>
                                                </form>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    <span class="text-muted small">terminal</span>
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
        $(function () {
            $('#bookings').DataTable({
                order: [[0, 'desc']],
                columnDefs: [{ type: 'num', targets: 0 }],
            });
        });
    </script>
@endpush
