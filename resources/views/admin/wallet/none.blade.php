@extends('adminlte::page')

@section('title', 'My Wallet')

@section('content_header')
    <h1 class="m-0">My Wallet</h1>
@stop

@section('content')
    <div class="callout callout-warning">
        Your account is not an agent, so it has no personal wallet. HQ / orphan commission is
        visible on the <a href="{{ route('admin.withdrawals.index') }}">Withdrawals</a> page.
    </div>
@stop
