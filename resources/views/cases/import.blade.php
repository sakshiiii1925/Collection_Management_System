@extends('layouts.app')

@section('title', 'Import Cases')
@section('page-heading', 'Cases')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Import Cases</h4>
        <p class="text-muted mb-0">Upload a CSV file of loan accounts. Existing case numbers are skipped.</p>
    </div>

    @include('partials.flash')
    @if(session('import_errors'))
        <div class="alert alert-warning">
            <strong>Some rows were not imported:</strong>
            <ul class="mb-0 mt-2">@foreach(session('import_errors') as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('cases.import.store') }}" enctype="multipart/form-data" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-6">
                    <label class="form-label">CSV file</label>
                    <input type="file" name="file" accept=".csv,.txt" class="form-control" required>
                </div>
                <div class="col-md-6 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-upload me-1"></i> Import</button>
                    <a href="{{ route('cases.import.template') }}" class="btn btn-light border"><i class="bi bi-download me-1"></i> Download template</a>
                    <a href="{{ route('allocations.index') }}" class="btn btn-light border">Back</a>
                </div>
            </form>
            <hr>
            <p class="small text-muted mb-1">Columns (required: <code>customer_name</code>, <code>outstanding_amount</code>):</p>
            <p class="small mb-0"><code>{{ implode(', ', $columns) }}</code></p>
            <p class="small text-muted mt-2 mb-0"><code>branch_code</code> must match a branch code from Agency &amp; Branch.</p>
        </div>
    </div>
</div>
@endsection
