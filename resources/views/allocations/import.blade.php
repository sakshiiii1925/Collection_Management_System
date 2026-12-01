@extends('layouts.app')

@section('title', 'Upload Allocation File')
@section('page-heading', 'Allocation')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Upload Allocation File</h4>
        <p class="text-muted mb-0">Upload the finance company's allocation sheet. Each row becomes a case and is allocated to the FOS / TCO named in it.</p>
    </div>

    @include('partials.flash')
    @if(session('import_errors'))
        <div class="alert alert-warning">
            <strong>Please check these rows:</strong>
            <ul class="mb-0 mt-2">@foreach(session('import_errors') as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="POST" action="{{ route('allocations.import.store') }}" enctype="multipart/form-data" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-6">
                    <label class="form-label">Excel (.xlsx) or CSV file</label>
                    <input type="file" name="file" accept=".xlsx,.csv,.txt,.tsv" class="form-control" required>
                </div>
                <div class="col-md-6 d-flex gap-2 flex-wrap">
                    <button class="btn btn-primary"><i class="bi bi-upload me-1"></i> Upload &amp; Allocate</button>
                    <a href="{{ route('allocations.import.template') }}" class="btn btn-light border"><i class="bi bi-download me-1"></i> Download template</a>
                    <a href="{{ route('allocations.index') }}" class="btn btn-light border">Back</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">How the file is read</h6></div>
        <div class="card-body small">
            <ul class="mb-0">
                <li><strong>Loan No</strong> is the case number. If it already exists the case is <em>updated</em>; otherwise it is created. Format this column as <strong>Text</strong> in Excel, otherwise long numbers turn into <code>1.01021E+15</code> and the row is rejected.</li>
                <li><strong>Fos Emp Id</strong> / <strong>Tco Emp Id</strong> must match the Employee ID of an <em>active</em> FOS / TCO in Employee Master. A new person replaces the earlier one.</li>
                <li><strong>Total Due Amount</strong> is the amount to recover; if it is blank, <strong>Pos</strong> is used. <strong>Bkt</strong> sets the bucket: 1 to 7 (also read from BKT-1 … BKT-6, 7+), BKT-X = 0 (current), WOFF = written-off loan.</li>
                <li><strong>Branch</strong> must match a branch name or code in Agency &amp; Branch. All other columns are stored with the case.</li>
                <li>Only <strong>Loan No</strong> and <strong>Customer Name</strong> are required.</li>
            </ul>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Expected columns</h6></div>
        <div class="card-body small"><code>{{ implode(' | ', $columns) }}</code></div>
    </div>
</div>
@endsection
