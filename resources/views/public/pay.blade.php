@extends('layouts.public')

@section('title', 'Pay — '.$booking->booking_ref)

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-8">
            <h1 class="h4 mb-1">Payment for {{ $booking->booking_ref }}</h1>
            <p class="text-muted">Outstanding balance: <strong class="text-primary">RM {{ number_format($booking->balance(), 2) }}</strong> of RM {{ number_format($booking->amount, 2) }}</p>

            @if ($errors->any())
                <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
            @endif

            <div class="row g-4">
                {{-- Online (FPX gateway) --}}
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h2 class="h6"><i class="bi bi-bank me-1"></i> Pay online (FPX)</h2>
                            <p class="text-muted small">Instant confirmation via ToyyibPay / Bayarcash.</p>
                            <form action="{{ route('pay.online', $booking->booking_ref) }}" method="post">
                                @csrf
                                <div class="mb-2">
                                    <label class="form-label small">Amount (RM)</label>
                                    <input type="number" step="0.01" min="0.01" max="{{ $booking->balance() }}" name="amount" value="{{ $booking->balance() }}" class="form-control" required>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small">Gateway</label>
                                    <select name="channel" class="form-select">
                                        <option value="toyyibpay">ToyyibPay (FPX)</option>
                                        <option value="bayarcash">Bayarcash (FPX)</option>
                                    </select>
                                </div>
                                <button class="btn btn-primary w-100">Proceed to gateway</button>
                            </form>
                        </div>
                    </div>
                </div>

                {{-- Manual bank transfer --}}
                <div class="col-md-6">
                    <div class="card h-100 shadow-sm">
                        <div class="card-body">
                            <h2 class="h6"><i class="bi bi-upload me-1"></i> Bank transfer</h2>
                            <p class="text-muted small">Transfer to our account and upload the receipt. Verified manually.</p>
                            <form action="{{ route('pay.manual', $booking->booking_ref) }}" method="post" enctype="multipart/form-data">
                                @csrf
                                <div class="mb-2">
                                    <label class="form-label small">Amount (RM)</label>
                                    <input type="number" step="0.01" min="0.01" max="{{ $booking->balance() }}" name="amount" value="{{ $booking->balance() }}" class="form-control" required>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small">Transfer reference</label>
                                    <input type="text" name="reference" class="form-control">
                                </div>
                                <div class="mb-2">
                                    <label class="form-label small">Receipt (jpg/png/pdf)</label>
                                    <input type="file" name="proof" accept=".jpg,.jpeg,.png,.pdf" class="form-control" required>
                                </div>
                                <button class="btn btn-outline-primary w-100">Upload proof</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
