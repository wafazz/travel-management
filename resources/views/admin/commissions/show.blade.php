@extends('adminlte::page')

@section('title', 'Commission Run #'.$run->id)

@section('content_header')
    <h1 class="m-0">Commission Run #{{ $run->id }}</h1>
@stop

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row">
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <table class="table mb-0">
                        <tr><th>Booking</th><td>{{ $run->booking->booking_ref ?? '—' }}</td></tr>
                        <tr><th>Package</th><td>{{ $run->booking->package->name ?? '—' }}</td></tr>
                        <tr><th>Base</th><td>RM {{ number_format($run->base_amount, 2) }}</td></tr>
                        <tr><th>Total</th><td><strong>RM {{ number_format($run->total, 2) }}</strong></td></tr>
                        <tr><th>Status</th><td>
                            <span class="badge badge-{{ ['pending' => 'warning', 'promoted' => 'success', 'reversed' => 'danger'][$run->status] ?? 'secondary' }}">
                                {{ ucfirst($run->status) }}
                            </span>
                        </td></tr>
                        <tr><th>Promoted</th><td>{{ $run->promoted_at?->format('Y-m-d H:i') ?? '—' }}</td></tr>
                    </table>
                </div>
            </div>
            @can('commission.adjust')
                @if ($run->status === 'pending')
                    <form action="{{ route('admin.commissions.promote', $run) }}" method="post"
                          onsubmit="return confirm('Promote this run? Credits wallets (KPDN gate).')">
                        @csrf
                        <button class="btn btn-success btn-block">Promote run</button>
                    </form>
                @endif
            @endcan
        </div>

        <div class="col-md-8">
            <div class="card">
                <div class="card-header"><h3 class="card-title mb-0">Splits ({{ $run->splits->count() }})</h3></div>
                <div class="card-body table-responsive p-0">
                    <table class="table mb-0">
                        <thead>
                            <tr><th>Level</th><th>Beneficiary</th><th>Percent</th><th>Amount</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($run->splits->sortBy([['is_reversal', 'asc'], ['level', 'asc']]) as $s)
                                <tr class="{{ $s->is_reversal ? 'text-danger' : '' }}">
                                    <td>L{{ $s->level }}</td>
                                    <td>
                                        @if ($s->beneficiary === 'hq')
                                            <span class="badge badge-dark">HQ (orphan)</span>
                                        @else
                                            {{ $s->agent->user->name ?? '—' }} <span class="text-muted">({{ $s->agent->agent_code ?? '—' }})</span>
                                        @endif
                                        @if ($s->is_reversal) <span class="badge badge-danger">reversal</span> @endif
                                    </td>
                                    <td>{{ number_format($s->percent, 2) }}%</td>
                                    <td>RM {{ number_format($s->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@stop
