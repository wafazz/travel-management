@extends('adminlte::page')

@section('title', 'Commission Levels')

@section('content_header')
    <h1 class="m-0">Commission Levels</h1>
    <p class="text-muted mb-0">The number of rows below = how many layers the commission cascade pays.
        Add a row to pay deeper, remove the deepest to pay shallower.</p>
@stop

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="row">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">Cascade — {{ $levels->count() }} layer(s)</h3>
                    <span class="badge {{ $totalPercent > 100 ? 'badge-danger' : 'badge-info' }}">
                        Total payout: {{ number_format($totalPercent, 2) }}%
                    </span>
                </div>
                <div class="card-body p-0">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th style="width:90px">Level</th>
                                <th>Label</th>
                                <th style="width:130px">Percent</th>
                                <th style="width:170px" class="text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($levels as $level)
                                <tr>
                                    <td><span class="badge badge-secondary">L{{ $level->level }}</span></td>
                                    <td>
                                        <form action="{{ route('admin.commission-levels.update', $level) }}" method="post" class="form-inline" id="upd-{{ $level->id }}">
                                            @csrf @method('PUT')
                                            <input type="text" name="label" value="{{ $level->label }}" class="form-control form-control-sm" placeholder="Label">
                                    </td>
                                    <td>
                                            <div class="input-group input-group-sm">
                                                <input type="number" step="0.01" min="0" max="100" name="percent" value="{{ $level->percent }}" class="form-control" required>
                                                <div class="input-group-append"><span class="input-group-text">%</span></div>
                                            </div>
                                    </td>
                                    <td class="text-right">
                                            <button type="submit" class="btn btn-sm btn-primary">Save</button>
                                        </form>
                                        @if ($level->level === $levels->max('level'))
                                            <form action="{{ route('admin.commission-levels.destroy', $level) }}" method="post" class="d-inline"
                                                  onsubmit="return confirm('Remove the deepest level? Cascade will pay one layer less.')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No levels yet — add level 1 to start the cascade.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-header"><h3 class="card-title mb-0">Add next layer</h3></div>
                <div class="card-body">
                    <form action="{{ route('admin.commission-levels.store') }}" method="post">
                        @csrf
                        <div class="form-group">
                            <label>Level</label>
                            <input type="number" name="level" value="{{ $nextLevel }}" class="form-control" readonly>
                            <small class="text-muted">Auto-set to the next contiguous level.</small>
                        </div>
                        <div class="form-group">
                            <label>Percent</label>
                            <div class="input-group">
                                <input type="number" step="0.01" min="0" max="100" name="percent" value="{{ old('percent') }}" class="form-control" required>
                                <div class="input-group-append"><span class="input-group-text">%</span></div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Label <small class="text-muted">(optional)</small></label>
                            <input type="text" name="label" value="{{ old('label') }}" class="form-control" placeholder="e.g. Level {{ $nextLevel }} upline">
                        </div>
                        <button type="submit" class="btn btn-success btn-block">
                            <i class="fas fa-plus"></i> Add Level {{ $nextLevel }}
                        </button>
                    </form>
                </div>
            </div>
            @if ($totalPercent > 100)
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> Total payout exceeds 100% — margins will be negative on every sale.
                </div>
            @endif
        </div>
    </div>
@stop
