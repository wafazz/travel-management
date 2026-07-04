@extends('adminlte::page')

@section('title', 'Marketing Tools')

@section('content_header')
    <h1 class="m-0">Marketing Tools</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-md-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title mb-0">Your referral link</h3></div>
                <div class="card-body text-center">
                    <img src="data:image/svg+xml;base64,{{ $referralQr }}" alt="QR" class="mb-2">
                    <div class="input-group">
                        <input type="text" value="{{ $referralUrl }}" class="form-control" readonly onclick="this.select()">
                        <div class="input-group-append">
                            <button class="btn btn-primary copy-btn" data-copy="{{ $referralUrl }}">Copy</button>
                        </div>
                    </div>
                    <p class="text-muted small mt-2 mb-0">Anyone who registers via this link joins your downline.</p>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title mb-0">Per-package sell links</h3></div>
                <div class="card-body">
                    @forelse ($packages as $p)
                        <div class="d-flex align-items-center border-bottom py-2">
                            <img src="data:image/svg+xml;base64,{{ $p['qr'] }}" width="72" height="72" class="mr-2" alt="QR">
                            <div class="flex-grow-1">
                                <strong>{{ $p['name'] }}</strong> <span class="badge badge-info text-uppercase">{{ $p['type'] }}</span>
                                <div class="input-group input-group-sm mt-1">
                                    <input type="text" value="{{ $p['url'] }}" class="form-control" readonly onclick="this.select()">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary copy-btn" data-copy="{{ $p['url'] }}">Copy</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">No active packages yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@stop

@push('js')
    <script>
        $(function () {
            $('.copy-btn').on('click', function () {
                navigator.clipboard.writeText($(this).data('copy'));
                $(this).text('Copied!');
                setTimeout(() => $(this).text('Copy'), 1500);
            });
        });
    </script>
@endpush
