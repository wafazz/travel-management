@extends('adminlte::page')

@section('title', 'Booking '.$booking->booking_ref)

@section('content_header')
    <h1 class="m-0">Booking {{ $booking->booking_ref }}</h1>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <table class="table">
                        <tr><th style="width:30%">Reference</th><td>{{ $booking->booking_ref }}</td></tr>
                        <tr><th>Package</th><td>{{ $booking->package->name ?? '—' }}</td></tr>
                        <tr><th>Customer</th><td>{{ $booking->customer_name }}</td></tr>
                        <tr><th>Email</th><td>{{ $booking->customer_email }}</td></tr>
                        <tr><th>Phone</th><td>{{ $booking->customer_phone ?? '—' }}</td></tr>
                        <tr><th>Amount</th><td>RM {{ number_format($booking->amount, 2) }}</td></tr>
                        <tr><th>Agent</th><td>{{ $booking->agent ? $booking->agent->user->name.' ('.$booking->agent->agent_code.')' : '—' }}</td></tr>
                        <tr><th>Paid at</th><td>{{ $booking->paid_at?->format('Y-m-d H:i') ?? '—' }}</td></tr>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title mb-0">Status</h3></div>
                <div class="card-body">
                    <p><span class="badge badge-{{ $booking->status->badgeClass() }} p-2">{{ $booking->status->label() }}</span></p>
                    @php $next = $booking->status->allowedNext(); @endphp
                    @forelse ($next as $s)
                        <form action="{{ route('admin.bookings.transition', $booking) }}" method="post" class="mb-2">
                            @csrf
                            <input type="hidden" name="status" value="{{ $s->value }}">
                            <button class="btn btn-sm btn-outline-primary btn-block">Move to {{ $s->label() }}</button>
                        </form>
                    @empty
                        <p class="text-muted small mb-0">This booking is in a terminal state.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@stop
