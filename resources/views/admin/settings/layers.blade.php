@extends('adminlte::page')

@section('title', 'Layer Settings')

@section('content_header')
    <h1 class="m-0">Layer Settings</h1>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="card col-md-8">
        <div class="card-body">
            <form action="{{ route('admin.settings.layers.update') }}" method="post">
                @csrf @method('PUT')

                <div class="form-group">
                    <label>Recruitment depth cap (<code>agent_max_depth</code>)</label>
                    <input type="number" min="0" name="agent_max_depth" value="{{ $settings['agent_max_depth'] }}" class="form-control">
                    <small class="text-muted">How deep the agent tree may grow. <strong>0 = unlimited</strong>. Separate from commission depth.</small>
                </div>

                <div class="form-group">
                    <label>Wallet hold period (<code>hold_days</code>)</label>
                    <input type="number" min="0" name="hold_days" value="{{ $settings['hold_days'] }}" class="form-control">
                    <small class="text-muted">Days a commission stays in the pending bucket before it becomes withdrawable.</small>
                </div>

                <div class="form-group">
                    <label>Orphan commission policy (<code>orphan_commission</code>)</label>
                    <select name="orphan_commission" class="form-control">
                        <option value="hq" @selected($settings['orphan_commission'] === 'hq')>Roll up to HQ wallet (reserved)</option>
                        <option value="burn" @selected($settings['orphan_commission'] === 'burn')>Burn (do not pay)</option>
                        <option value="seller" @selected($settings['orphan_commission'] === 'seller')>Pay all to direct seller</option>
                    </select>
                    <small class="text-muted">When a seller's upline is shorter than the configured levels, where do unpaid layers go?</small>
                </div>

                <div class="form-group">
                    <label>KYC required for (<code>kyc_required_for</code>)</label>
                    <select name="kyc_required_for" class="form-control">
                        <option value="withdrawal" @selected($settings['kyc_required_for'] === 'withdrawal')>Before first withdrawal</option>
                        <option value="commission" @selected($settings['kyc_required_for'] === 'commission')>Before earning commission</option>
                        <option value="registration" @selected($settings['kyc_required_for'] === 'registration')>At registration</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary">Save settings</button>
            </form>
        </div>
    </div>
@stop
