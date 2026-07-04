@extends('adminlte::page')

@section('title', 'Agents only')

@section('content_header')
    <h1 class="m-0">{{ $title ?? 'Agents only' }}</h1>
@stop

@section('content')
    <div class="callout callout-info">
        This area is for <strong>agent</strong> accounts. Your account ({{ auth()->user()->name }}) is not an agent,
        so it has no {{ $what ?? 'agent tools' }}. Manage agents from the
        <a href="{{ route('admin.agents.index') }}">Agents</a> page.
    </div>
@stop
