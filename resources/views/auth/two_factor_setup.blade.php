@extends('adminlte::page')

@section('title', 'Enable 2FA')

@section('content_header')
    <h1 class="m-0">Enable Two-Factor Authentication</h1>
@stop

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card col-md-8">
        <div class="card-body">
            <ol class="mb-3">
                <li>Scan this QR code with your authenticator app.</li>
                <li>Enter the 6-digit code it shows to confirm.</li>
            </ol>
            <div class="text-center mb-3">
                <img src="data:image/svg+xml;base64,{{ $qr }}" alt="2FA QR">
                <p class="text-muted small mt-2">Manual key: <code>{{ $secret }}</code></p>
            </div>
            <form action="{{ route('admin.security.2fa.enable') }}" method="post" class="col-md-6 mx-auto">
                @csrf
                <div class="form-group">
                    <label>Authentication code</label>
                    <input type="text" name="code" class="form-control text-center" inputmode="numeric" autocomplete="off" required autofocus>
                </div>
                <button class="btn btn-primary btn-block">Confirm &amp; enable</button>
                <a href="{{ route('admin.security') }}" class="btn btn-link btn-block">Cancel</a>
            </form>
        </div>
    </div>
@stop
