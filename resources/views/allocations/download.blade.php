@extends('layouts.app')
@section('title', $tcoOnly ? 'TCO Allocation Download' : 'Allocation Download')
@section('page-heading', 'Allocation')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">{{ $tcoOnly ? 'TCO Allocation Download' : 'Allocation Download' }}</h4>
        <p class="text-muted mb-0">{{ $tcoOnly ? 'Choose Finance, Product and Bkt, then download your allocated cases as a CSV file.' : 'Choose the report type and download the allocated cases as a CSV file.' }}</p>
    </div>

    <div class="card border-0 shadow-sm" style="max-width:860px">
        <div class="card-body">
            <form method="GET" action="{{ route('allocations.download') }}" class="row g-3 align-items-end">
                @unless($tcoOnly)
                <div class="col-md-4"><label class="form-label">Report Type</label>
                    <select name="report_type" class="form-select">
                        <option value="primary" @selected(request('report_type', 'primary') === 'primary')>Primary Report</option>
                        <option value="cc" @selected(request('report_type') === 'cc')>CC Report</option>
                    </select></div>
                @endunless
                <div class="col-md-4"><label class="form-label">Finance</label>
                    <select name="finance_name" class="form-select"><option value="">All</option>
                        @foreach($finances as $o)<option value="{{ $o }}" @selected(request('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
                @if($tcoOnly)
                <div class="col-md-4"><label class="form-label">Product</label>
                    <select name="product" class="form-select"><option value="">All</option>
                        @foreach($products as $o)<option value="{{ $o }}" @selected(request('product') === $o)>{{ $o }}</option>@endforeach</select></div>
                @endif
                <div class="col-md-4"><label class="form-label">{{ $tcoOnly ? 'Bkt' : 'Bucket' }}</label>
                    <select name="bucket" class="form-select"><option value="">All</option>
                        @foreach(\App\Models\CollectionCase::BUCKETS as $b)<option value="{{ $b }}" @selected(request('bucket') === $b)>Bucket {{ $b }}</option>@endforeach</select></div>
                @unless($tcoOnly)
                <div class="col-md-4"><label class="form-label">Product Manager</label>
                    <select name="product_manager" class="form-select"><option value="">All</option>
                        @foreach($productManagers as $o)<option value="{{ $o }}" @selected(request('product_manager') === $o)>{{ $o }}</option>@endforeach</select></div>
                @endunless
                <div class="{{ $tcoOnly ? 'col-12' : 'col-md-8' }} d-flex gap-2">
                    <button class="btn btn-light border">Check</button>
                    <button type="submit" formaction="{{ route('allocations.download.file') }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download</button>
                </div>
            </form>
            <p class="mt-3 mb-0 text-muted small">@if($tcoOnly)<strong>{{ number_format($count) }}</strong> allocated case(s) match.
                @else<strong>{{ number_format($count) }}</strong> case(s) in the {{ request('report_type') === 'cc' ? 'CC' : 'Primary' }} report.
                <span class="ms-1">CC report = products CC and WOFF-CC; Primary report = all other products.</span>@endif</p>
        </div>
    </div>
</div>
@endsection
