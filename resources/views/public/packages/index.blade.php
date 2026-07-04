@extends('layouts.public')

@section('title', 'Packages')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0">Travel Packages</h1>
        <div class="btn-group btn-group-sm">
            <a href="{{ url('/packages') }}" class="btn btn-outline-secondary {{ ! $type ? 'active' : '' }}">All</a>
            @foreach (\App\Models\Package::TYPES as $t)
                <a href="{{ url('/packages?type='.$t) }}" class="btn btn-outline-secondary text-capitalize {{ $type === $t ? 'active' : '' }}">{{ $t }}</a>
            @endforeach
        </div>
    </div>

    <div class="row g-4">
        @forelse ($packages as $p)
            <div class="col-md-4">
                <div class="card h-100 shadow-sm">
                    @if ($p->image)
                        <img src="{{ asset('storage/'.$p->image) }}" class="card-img-top" style="height:180px;object-fit:cover" alt="{{ $p->name }}">
                    @else
                        <div class="bg-secondary-subtle d-flex align-items-center justify-content-center" style="height:180px">
                            <i class="bi bi-image text-muted fs-1"></i>
                        </div>
                    @endif
                    <div class="card-body d-flex flex-column">
                        <span class="badge text-bg-info text-uppercase align-self-start mb-2">{{ $p->type }}</span>
                        <h5 class="card-title">{{ $p->name }}</h5>
                        <p class="card-text text-muted small flex-grow-1">{{ Str::limit($p->description, 90) }}</p>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold text-primary">RM {{ number_format($p->price, 2) }}</span>
                            <a href="{{ route('packages.show', $p) }}" class="btn btn-sm btn-primary">Details</a>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12"><div class="alert alert-light border text-center">No packages available yet.</div></div>
        @endforelse
    </div>
@endsection
