@extends('layouts.auth')

@section('title', 'Register')

@section('content')
    <p class="login-box-msg">Register a new agent account</p>

    @if ($sponsor)
        <div class="alert alert-info p-2 small">
            Referred by <strong>{{ $sponsor->user->name }}</strong> ({{ $sponsor->agent_code }})
        </div>
    @endif

    <form action="{{ route('register') }}" method="post">
        @csrf
        <input type="hidden" name="ref" value="{{ $sponsor->agent_code ?? old('ref') }}">

        <div class="input-group mb-3">
            <input type="text" name="name" value="{{ old('name') }}" class="form-control" placeholder="Full name" required autofocus>
            <div class="input-group-append"><div class="input-group-text"><span class="fas fa-user"></span></div></div>
        </div>
        <div class="input-group mb-3">
            <input type="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="Email" required>
            <div class="input-group-append"><div class="input-group-text"><span class="fas fa-envelope"></span></div></div>
        </div>
        <div class="input-group mb-3">
            <input type="password" name="password" class="form-control" placeholder="Password" required>
            <div class="input-group-append"><div class="input-group-text"><span class="fas fa-lock"></span></div></div>
        </div>
        <div class="input-group mb-3">
            <input type="password" name="password_confirmation" class="form-control" placeholder="Confirm password" required>
            <div class="input-group-append"><div class="input-group-text"><span class="fas fa-lock"></span></div></div>
        </div>

        @if (! $sponsor)
            <div class="input-group mb-3">
                <input type="text" name="ref" value="{{ old('ref') }}" class="form-control" placeholder="Referral code (optional)">
                <div class="input-group-append"><div class="input-group-text"><span class="fas fa-share-alt"></span></div></div>
            </div>
        @endif

        <button type="submit" class="btn btn-primary btn-block">Register</button>
    </form>
    <p class="mb-0 mt-3"><a href="{{ route('login') }}">I already have an account</a></p>
@endsection
