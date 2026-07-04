@extends('adminlte::page')

@section('title', 'Notifications')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">Notifications</h1>
        <form action="{{ route('admin.notifications.readAll') }}" method="post">@csrf<button class="btn btn-sm btn-outline-secondary">Mark all read</button></form>
    </div>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="card">
        <div class="card-body p-0">
            <ul class="list-group list-group-flush">
                @forelse ($notifications as $n)
                    <li class="list-group-item {{ $n->read_at ? '' : 'bg-light' }}">
                        <a href="{{ route('admin.notifications.read', $n->id) }}" class="text-dark">
                            <strong>{{ $n->data['title'] ?? 'Notification' }}</strong>
                            @unless ($n->read_at) <span class="badge badge-primary">new</span> @endunless
                            <div class="text-muted small">{{ $n->data['message'] ?? '' }}</div>
                            <div class="text-muted small">{{ $n->created_at->diffForHumans() }}</div>
                        </a>
                    </li>
                @empty
                    <li class="list-group-item text-center text-muted py-4">No notifications.</li>
                @endforelse
            </ul>
        </div>
    </div>
    {{ $notifications->links() }}
@stop
