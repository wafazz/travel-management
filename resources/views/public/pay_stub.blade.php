@extends('layouts.public')

@section('title', 'Gateway (Sandbox)')

@section('content')
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-warning-subtle">
                    <strong>{{ ucfirst($attempt->channel) }} — Sandbox</strong>
                    <span class="badge text-bg-secondary float-end">STUB</span>
                </div>
                <div class="card-body text-center">
                    <p class="text-muted small mb-1">Bill reference</p>
                    <div class="fw-bold mb-3">{{ $attempt->reference }}</div>
                    <div class="display-6 fw-bold text-primary mb-4">RM {{ number_format($attempt->amount, 2) }}</div>
                    <p class="text-muted small">This is a simulated bank page. In production the customer authorises via FPX.</p>

                    <div class="d-flex gap-2">
                        <form action="{{ route('pay.callback', $attempt) }}" method="post" class="flex-fill">
                            @csrf
                            <input type="hidden" name="result" value="success">
                            <button class="btn btn-success w-100">Approve payment</button>
                        </form>
                        <form action="{{ route('pay.callback', $attempt) }}" method="post" class="flex-fill">
                            @csrf
                            <input type="hidden" name="result" value="fail">
                            <button class="btn btn-outline-danger w-100">Fail / cancel</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
