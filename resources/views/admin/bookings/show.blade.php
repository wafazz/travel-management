@extends('adminlte::page')

@section('title', 'Booking '.$booking->booking_ref)

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">Booking {{ $booking->booking_ref }}</h1>
        <a href="{{ route('admin.bookings.receipt', $booking) }}" class="btn btn-outline-secondary"><i class="fas fa-file-pdf"></i> Receipt PDF</a>
    </div>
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
                    <table class="table mb-0">
                        <tr><th style="width:30%">Reference</th><td>{{ $booking->booking_ref }}</td></tr>
                        <tr><th>Package</th><td>{{ $booking->package->name ?? '—' }}</td></tr>
                        <tr><th>Customer</th><td>{{ $booking->customer_name }} — {{ $booking->customer_email }}</td></tr>
                        <tr><th>Phone</th><td>{{ $booking->customer_phone ?? '—' }}</td></tr>
                        <tr><th>Agent</th><td>{{ $booking->agent ? $booking->agent->user->name.' ('.$booking->agent->agent_code.')' : '—' }}</td></tr>
                        <tr><th>Paid at</th><td>{{ $booking->paid_at?->format('Y-m-d H:i') ?? '—' }}</td></tr>
                    </table>
                </div>
            </div>

            {{-- Payment attempts awaiting verification --}}
            @if ($attempts->where('status', 'pending')->count())
                <div class="card card-warning">
                    <div class="card-header"><h3 class="card-title mb-0">Attempts awaiting verification</h3></div>
                    <div class="card-body table-responsive p-0">
                        <table class="table mb-0">
                            <thead><tr><th>Channel</th><th>Amount</th><th>Ref</th><th>Proof</th><th class="text-right">Action</th></tr></thead>
                            <tbody>
                                @foreach ($attempts->where('status', 'pending') as $at)
                                    <tr>
                                        <td class="text-capitalize">{{ str_replace('_', ' ', $at->channel) }}</td>
                                        <td>RM {{ number_format($at->amount, 2) }}</td>
                                        <td>{{ $at->reference ?? '—' }}</td>
                                        <td>@if ($at->proof_path)<a href="{{ asset('storage/'.$at->proof_path) }}" target="_blank">view</a>@else — @endif</td>
                                        <td class="text-right">
                                            <form action="{{ route('admin.attempts.verify', $at) }}" method="post" class="d-inline">@csrf<button class="btn btn-xs btn-success">Verify</button></form>
                                            <form action="{{ route('admin.attempts.reject', $at) }}" method="post" class="d-inline" onsubmit="return confirm('Reject?')">@csrf<button class="btn btn-xs btn-outline-danger">Reject</button></form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- Payment history --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title mb-0">Payment history</h3></div>
                <div class="card-body table-responsive p-0">
                    <table class="table mb-0">
                        <thead>
                            <tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th><th>By</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($booking->payments as $p)
                                <tr>
                                    <td>{{ $p->paid_at?->format('Y-m-d H:i') ?? $p->created_at->format('Y-m-d H:i') }}</td>
                                    <td>RM {{ number_format($p->amount, 2) }}</td>
                                    <td class="text-capitalize">{{ str_replace('_', ' ', $p->method) }}</td>
                                    <td>{{ $p->reference ?? '—' }}</td>
                                    <td>{{ $p->recorder->name ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No payments recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            {{-- Balance summary --}}
            <div class="card">
                <div class="card-header">
                    <span class="badge badge-{{ $booking->status->badgeClass() }} p-2">{{ $booking->status->label() }}</span>
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between"><span>Total</span><strong>RM {{ number_format($booking->amount, 2) }}</strong></div>
                    <div class="d-flex justify-content-between text-success"><span>Paid</span><strong>RM {{ number_format($booking->amount_paid, 2) }}</strong></div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between fs-5"><span>Balance</span><strong class="{{ $booking->balance() > 0 ? 'text-danger' : 'text-success' }}">RM {{ number_format($booking->balance(), 2) }}</strong></div>
                    @php $pct = $booking->amount > 0 ? min(100, round($booking->amount_paid / $booking->amount * 100)) : 0; @endphp
                    <div class="progress mt-2" style="height:8px">
                        <div class="progress-bar bg-success" style="width: {{ $pct }}%"></div>
                    </div>
                    <small class="text-muted">{{ $pct }}% paid</small>
                </div>
            </div>

            {{-- Record payment --}}
            @if (in_array($booking->status, [\App\Enums\BookingStatus::PendingPayment, \App\Enums\BookingStatus::PartiallyPaid], true))
                <div class="card">
                    <div class="card-header"><h3 class="card-title mb-0">Record payment</h3></div>
                    <div class="card-body">
                        <form action="{{ route('admin.bookings.payments', $booking) }}" method="post">
                            @csrf
                            <div class="form-group">
                                <label>Amount (RM)</label>
                                <input type="number" step="0.01" min="0.01" max="{{ $booking->balance() }}" name="amount"
                                       value="{{ old('amount', $booking->balance()) }}" class="form-control" required>
                                <small class="text-muted">Outstanding: RM {{ number_format($booking->balance(), 2) }}</small>
                            </div>
                            <div class="form-group">
                                <label>Method</label>
                                <select name="method" class="form-control">
                                    @foreach ($methods as $m)
                                        <option value="{{ $m }}" class="text-capitalize">{{ ucwords(str_replace('_', ' ', $m)) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Reference <small class="text-muted">(optional)</small></label>
                                <input type="text" name="reference" value="{{ old('reference') }}" class="form-control">
                            </div>
                            <button type="submit" class="btn btn-success btn-block">Record payment</button>
                        </form>
                    </div>
                </div>
            @endif

            {{-- Status transitions (Paid is payment-driven, so excluded from manual moves) --}}
            <div class="card">
                <div class="card-header"><h3 class="card-title mb-0">Status</h3></div>
                <div class="card-body">
                    @php $next = collect($booking->status->allowedNext())->reject(fn ($s) => $s === \App\Enums\BookingStatus::Paid); @endphp
                    @forelse ($next as $s)
                        <form action="{{ route('admin.bookings.transition', $booking) }}" method="post" class="mb-2">
                            @csrf
                            <input type="hidden" name="status" value="{{ $s->value }}">
                            <button class="btn btn-sm btn-outline-primary btn-block">Move to {{ $s->label() }}</button>
                        </form>
                    @empty
                        <p class="text-muted small mb-0">No manual transitions available.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@stop
