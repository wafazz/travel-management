@extends('layouts.auth')

@section('title', 'Two-Factor Challenge')

@section('content')
    <p class="login-box-msg">Enter the 6-digit code from your authenticator app</p>
    <form action="{{ route('2fa.verify') }}" method="post">
        @csrf
        <div class="input-group mb-3">
            <input type="text" name="code" class="form-control text-center" inputmode="numeric" autocomplete="off" placeholder="123456" required autofocus>
            <div class="input-group-append"><div class="input-group-text"><span class="fas fa-key"></span></div></div>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Verify</button>
    </form>
    <form action="{{ route('logout') }}" method="post" class="mt-3 text-center">
        @csrf
        <button class="btn btn-link">Sign out</button>
    </form>
@endsection
