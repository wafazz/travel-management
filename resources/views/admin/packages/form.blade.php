@extends('adminlte::page')

@php $editing = $package->exists; @endphp

@section('title', $editing ? 'Edit Package' : 'New Package')

@section('content_header')
    <h1 class="m-0">{{ $editing ? 'Edit Package' : 'New Package' }}</h1>
@stop

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ $editing ? route('admin.packages.update', $package) : route('admin.packages.store') }}"
          method="post" enctype="multipart/form-data">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header"><h3 class="card-title mb-0">Details</h3></div>
                    <div class="card-body">
                        <div class="form-group">
                            <label>Type</label>
                            <select name="type" id="type" class="form-control" {{ $editing ? 'disabled' : '' }}>
                                @foreach (\App\Models\Package::TYPES as $t)
                                    <option value="{{ $t }}" @selected(old('type', $package->type) === $t)>{{ ucfirst($t) }}</option>
                                @endforeach
                            </select>
                            @if ($editing)
                                <input type="hidden" name="type" value="{{ $package->type }}">
                                <small class="text-muted">Type cannot be changed after creation.</small>
                            @endif
                        </div>
                        <div class="form-group">
                            <label>Name</label>
                            <input type="text" name="name" value="{{ old('name', $package->name) }}" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="3" class="form-control">{{ old('description', $package->description) }}</textarea>
                        </div>

                        {{-- Per-type detail fields --}}
                        @foreach ($detailFields as $type => $fields)
                            <fieldset class="type-fields border rounded p-3 mb-2" data-type="{{ $type }}"
                                      style="{{ old('type', $package->type) === $type ? '' : 'display:none' }}">
                                <legend class="col-form-label w-auto px-2 text-uppercase small text-muted">{{ $type }} info</legend>
                                <div class="row">
                                    @foreach ($fields as $field => $rule)
                                        <div class="form-group col-md-6">
                                            <label class="text-capitalize">{{ str_replace('_', ' ', $field) }}</label>
                                            @php
                                                $val = old("$field", $details[$field] ?? '');
                                                $inputType = str_contains($rule, 'date') ? (str_contains($field, '_at') ? 'datetime-local' : 'date') : (str_contains($rule, 'integer') ? 'number' : 'text');
                                            @endphp
                                            @if ($field === 'itinerary')
                                                <textarea name="{{ $field }}" rows="3" class="form-control detail-input" data-owner="{{ $type }}">{{ $val }}</textarea>
                                            @else
                                                <input type="{{ $inputType }}" name="{{ $field }}" value="{{ $val }}" class="form-control detail-input" data-owner="{{ $type }}">
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card">
                    <div class="card-header"><h3 class="card-title mb-0">Pricing & Media</h3></div>
                    <div class="card-body">
                        <div class="form-group">
                            <label>Price (RM)</label>
                            <input type="number" step="0.01" min="0" name="price" value="{{ old('price', $package->price) }}" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label>Commission override % <small class="text-muted">(optional)</small></label>
                            <input type="number" step="0.01" min="0" max="100" name="commission_override_pct"
                                   value="{{ old('commission_override_pct', $package->commission_override_pct) }}" class="form-control">
                            <small class="text-muted">If set, overrides the tier % for this package.</small>
                        </div>
                        <div class="form-group">
                            <label>Image</label>
                            <input type="file" name="image" accept="image/*" class="form-control-file">
                            @if ($package->image)
                                <img src="{{ asset('storage/'.$package->image) }}" class="img-thumbnail mt-2" width="120">
                            @endif
                        </div>
                        <div class="form-group">
                            <div class="custom-control custom-switch">
                                <input type="checkbox" class="custom-control-input" id="is_active" name="is_active" value="1"
                                       {{ old('is_active', $package->is_active) ? 'checked' : '' }}>
                                <label class="custom-control-label" for="is_active">Active</label>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">{{ $editing ? 'Update' : 'Create' }}</button>
                        <a href="{{ route('admin.packages.index') }}" class="btn btn-link btn-block">Cancel</a>
                    </div>
                </div>
            </div>
        </div>
    </form>
@stop

@push('js')
    <script>
        $(function () {
            function sync() {
                var t = $('#type').val();
                $('.type-fields').each(function () {
                    var show = $(this).data('type') === t;
                    $(this).toggle(show);
                    // disable hidden inputs so they aren't submitted for the wrong type
                    $(this).find('.detail-input').prop('disabled', !show);
                });
            }
            $('#type').on('change', sync);
            sync();
        });
    </script>
@endpush
