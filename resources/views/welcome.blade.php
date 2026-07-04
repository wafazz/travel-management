@extends('layouts.public')

@section('title', 'Travel Management System')

@section('content')
    <div class="px-4 py-5 my-4 text-center">
        <h1 class="display-5 fw-bold">Travel Management System</h1>
        <div class="col-lg-7 mx-auto">
            <p class="lead mb-4">Hybrid B2B travel platform with a dynamic multi-layer agent network —
                the admin decides how many commission layers the system pays.</p>
            <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                <a href="{{ url('/packages') }}" class="btn btn-primary btn-lg px-4">Browse Packages</a>
                <a href="{{ url('/admin/dashboard') }}" class="btn btn-outline-secondary btn-lg px-4">Admin Panel</a>
            </div>
        </div>
    </div>
@endsection
