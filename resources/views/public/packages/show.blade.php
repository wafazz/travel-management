@extends('layouts.public')

@section('title', $package->name)

@section('content')
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ url('/packages') }}">Packages</a></li>
            <li class="breadcrumb-item active">{{ $package->name }}</li>
        </ol>
    </nav>

    @if ($agent)
        <div class="alert alert-info d-flex align-items-center">
            <i class="bi bi-person-badge me-2"></i>
            You're viewing via agent <strong class="mx-1">{{ $agent->user->name }}</strong> ({{ $agent->agent_code }})
        </div>
    @endif

    <div class="row g-4">
        <div class="col-md-7">
            @if ($package->image)
                <img src="{{ asset('storage/'.$package->image) }}" class="img-fluid rounded shadow-sm mb-3" alt="{{ $package->name }}">
            @endif
            <span class="badge text-bg-info text-uppercase mb-2">{{ $package->type }}</span>
            <h1 class="h3">{{ $package->name }}</h1>
            <p class="text-muted">{{ $package->description }}</p>

            @if ($details)
                <h2 class="h5 mt-4">Details</h2>
                <table class="table table-sm">
                    <tbody>
                        @foreach ($details->getAttributes() as $key => $val)
                            @continue($key === 'package_id' || $val === null || $val === '')
                            <tr>
                                <th class="text-capitalize" style="width:40%">{{ str_replace('_', ' ', $key) }}</th>
                                <td>{{ $val }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="text-muted small">Price</div>
                    <div class="display-6 fw-bold text-primary mb-3">RM {{ number_format($package->price, 2) }}</div>
                    <a href="{{ route('checkout.show', $package) }}{{ $agent ? '?ref='.$agent->agent_code : '' }}" class="btn btn-primary btn-lg w-100">Book Now</a>
                    @if ($agent)
                        <p class="text-muted small text-center mt-2 mb-0">Booking will be credited to {{ $agent->agent_code }}.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
