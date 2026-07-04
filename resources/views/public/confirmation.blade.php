@extends('layouts.public')

@section('title', 'Booking Confirmed')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card shadow-sm text-center">
                <div class="card-body p-5">
                    <i class="bi bi-check-circle-fill text-success" style="font-size:3rem"></i>
                    <h1 class="h3 mt-3">Booking received</h1>
                    <p class="text-muted">Your booking reference is</p>
                    <div class="display-6 fw-bold text-primary mb-3">{{ $booking->booking_ref }}</div>

                    <table class="table text-start">
                        <tr><th style="width:40%">Package</th><td>{{ $booking->package->name }}</td></tr>
                        <tr><th>Customer</th><td>{{ $booking->customer_name }} ({{ $booking->customer_email }})</td></tr>
                        <tr><th>Amount</th><td>RM {{ number_format($booking->amount, 2) }}</td></tr>
                        <tr><th>Status</th><td><span class="badge text-bg-warning">{{ $booking->status->label() }}</span></td></tr>
                        @if ($booking->agent)
                            <tr><th>Agent</th><td>{{ $booking->agent->user->name }} ({{ $booking->agent->agent_code }})</td></tr>
                        @endif
                    </table>

                    <a href="{{ url('/packages') }}" class="btn btn-outline-secondary">Browse more packages</a>
                </div>
            </div>
        </div>
    </div>
@endsection
