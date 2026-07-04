@extends('adminlte::page')

@section('title', 'My Wallet')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1 class="m-0">My Wallet</h1>
        <a href="{{ route('admin.wallet.statement') }}" class="btn btn-outline-secondary"><i class="fas fa-file-pdf"></i> Statement PDF</a>
    </div>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row">
        <div class="col-md-3 col-6">
            <div class="small-box bg-success">
                <div class="inner"><h3>RM {{ number_format($available, 2) }}</h3><p>Available</p></div>
                <div class="icon"><i class="fas fa-wallet"></i></div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner"><h3>RM {{ number_format($pending, 2) }}</h3><p>Pending (on hold)</p></div>
                <div class="icon"><i class="fas fa-hourglass-half"></i></div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="callout callout-info">
                KYC status: <strong class="text-capitalize">{{ $agent->kyc_status }}</strong>.
                @if ($agent->kyc_status !== 'approved')
                    <span class="text-danger">Withdrawals require approved KYC.</span>
                @endif
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header"><h3 class="card-title mb-0">Ledger</h3></div>
                <div class="card-body table-responsive p-0" style="max-height:420px">
                    <table class="table table-sm table-striped mb-0">
                        <thead><tr><th>Date</th><th>Type</th><th>Pending</th><th>Available</th><th>Balance</th></tr></thead>
                        <tbody>
                            @forelse ($ledger as $t)
                                <tr>
                                    <td>{{ $t->created_at->format('m-d H:i') }}</td>
                                    <td>{{ str_replace('_', ' ', $t->type) }}</td>
                                    <td class="{{ $t->pending_delta < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($t->pending_delta, 2) }}</td>
                                    <td class="{{ $t->available_delta < 0 ? 'text-danger' : 'text-success' }}">{{ number_format($t->available_delta, 2) }}</td>
                                    <td class="text-muted">{{ number_format($t->available_after, 2) }} / {{ number_format($t->pending_after, 2) }}p</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">No wallet activity yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card">
                <div class="card-header"><h3 class="card-title mb-0">Request withdrawal</h3></div>
                <div class="card-body">
                    @if ($agent->kyc_status !== 'approved')
                        <p class="text-muted mb-0">Complete KYC to enable withdrawals.</p>
                    @else
                        <form action="{{ route('admin.wallet.withdraw') }}" method="post">
                            @csrf
                            <div class="form-group">
                                <label>Amount (RM)</label>
                                <input type="number" step="0.01" min="0.01" max="{{ $available }}" name="amount" class="form-control" required>
                                <small class="text-muted">Available: RM {{ number_format($available, 2) }}</small>
                            </div>
                            <div class="form-group"><label>Bank name</label><input type="text" name="bank_name" class="form-control" required></div>
                            <div class="form-group"><label>Account number</label><input type="text" name="bank_account" class="form-control" required></div>
                            <div class="form-group"><label>Account holder</label><input type="text" name="account_holder" value="{{ $agent->user->name }}" class="form-control" required></div>
                            <button class="btn btn-primary btn-block">Request</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3 class="card-title mb-0">My withdrawals</h3></div>
                <div class="card-body table-responsive p-0">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>#</th><th>Amount</th><th>Status</th></tr></thead>
                        <tbody>
                            @forelse ($withdrawals as $w)
                                <tr>
                                    <td>{{ $w->id }}</td>
                                    <td>RM {{ number_format($w->amount, 2) }}</td>
                                    <td><span class="badge badge-{{ ['requested'=>'warning','approved'=>'info','paid'=>'success','rejected'=>'danger'][$w->status] ?? 'secondary' }}">{{ ucfirst($w->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-2">None yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop
