@extends('adminlte::page')

@section('title', 'Account Security')

@section('content_header')
    <h1 class="m-0">Account Security</h1>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="card col-md-8">
        <div class="card-body">
            <h3 class="h5">Two-Factor Authentication (TOTP)</h3>
            @if ($user->hasTwoFactorEnabled())
                <p class="text-success"><i class="fas fa-shield-alt"></i> 2FA is <strong>enabled</strong> on your account.</p>
                <form action="{{ route('admin.security.2fa.disable') }}" method="post" onsubmit="return confirm('Disable 2FA?')">
                    @csrf
                    <button class="btn btn-outline-danger">Disable 2FA</button>
                </form>
            @else
                <p class="text-muted">Add a second layer of security using an authenticator app (Google Authenticator, Authy).
                    Recommended for HQ / super-admin accounts.</p>
                <a href="{{ route('admin.security.2fa.setup') }}" class="btn btn-primary">Enable 2FA</a>
            @endif
        </div>
    </div>
@stop
