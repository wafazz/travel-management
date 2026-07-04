@extends('layouts.public')

@section('title', 'Checkout — '.$package->name)

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ url('/packages') }}">Packages</a></li>
            <li class="breadcrumb-item"><a href="{{ route('packages.show', $package) }}">{{ $package->name }}</a></li>
            <li class="breadcrumb-item active">Checkout</li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-md-7">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h1 class="h4 mb-3">Your details</h1>
                    @if ($errors->any())
                        <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
                    @endif
                    <form action="{{ route('checkout.store', $package) }}" method="post">
                        @csrf
                        <input type="hidden" name="ref" value="{{ $agent->agent_code ?? '' }}">
                        <div class="mb-3">
                            <label class="form-label">Full name</label>
                            <input type="text" name="customer_name" value="{{ old('customer_name') }}" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="customer_email" value="{{ old('customer_email') }}" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone <span class="text-muted small">(optional)</span></label>
                            <input type="text" name="customer_phone" value="{{ old('customer_phone') }}" class="form-control">
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg">Place booking</button>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h6 text-muted">Order summary</h2>
                    <div class="d-flex justify-content-between mt-3">
                        <span>{{ $package->name }}</span>
                        <span class="fw-bold">RM {{ number_format($package->price, 2) }}</span>
                    </div>
                    <span class="badge text-bg-info text-uppercase mt-2">{{ $package->type }}</span>
                    @if ($agent)
                        <hr>
                        <div class="small text-muted">Referred by</div>
                        <div>{{ $agent->user->name }} <span class="text-muted">({{ $agent->agent_code }})</span></div>
                    @endif
                    <hr>
                    <div class="d-flex justify-content-between fs-5">
                        <span>Total</span>
                        <span class="fw-bold text-primary">RM {{ number_format($package->price, 2) }}</span>
                    </div>
                    <p class="text-muted small mt-2 mb-0">Payment is collected after booking (Phase 7). Your booking will be marked <strong>Pending Payment</strong>.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
