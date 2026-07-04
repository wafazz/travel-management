@extends('adminlte::page')

@section('title', 'KYC Verification')

@section('content_header')
    <h1 class="m-0">KYC Verification</h1>
@stop

@section('content')
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-body">
                    <p>Status:
                        <span class="badge badge-{{ ['approved'=>'success','submitted'=>'info','rejected'=>'danger'][$agent->kyc_status] ?? 'warning' }}">
                            {{ ucfirst($agent->kyc_status) }}
                        </span>
                    </p>
                    @if ($agent->kyc_status === 'rejected' && $agent->kyc_note)
                        <div class="alert alert-warning">Reason: {{ $agent->kyc_note }}</div>
                    @endif

                    @if ($agent->kyc_status === 'approved')
                        <p class="text-success mb-0"><i class="fas fa-check-circle"></i> Your identity is verified. Withdrawals are enabled.</p>
                    @else
                        <form action="{{ route('admin.kyc.submit') }}" method="post" enctype="multipart/form-data">
                            @csrf
                            <div class="form-group">
                                <label>Upload ID document (jpg/png/pdf)</label>
                                <input type="file" name="document" accept=".jpg,.jpeg,.png,.pdf" class="form-control-file" required>
                            </div>
                            <button class="btn btn-primary">{{ $agent->kyc_document ? 'Re-submit' : 'Submit' }} for review</button>
                        </form>
                        @if ($agent->kyc_document)
                            <p class="mt-2 mb-0"><a href="{{ asset('storage/'.$agent->kyc_document) }}" target="_blank">View submitted document</a></p>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </div>
@stop
