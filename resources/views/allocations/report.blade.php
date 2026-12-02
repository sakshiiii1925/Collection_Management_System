@extends('layouts.app')
@section('title', 'Allocation Report (IR)')
@section('page-heading', 'Allocation')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Allocation Report (IR)</h4>
        <p class="text-muted mb-0">Download every allocation made in a year / month (FOS and TCO, active and released).</p>
    </div>

    <div class="card border-0 shadow-sm" style="max-width:720px">
        <div class="card-body">
            <form method="GET" action="{{ route('allocations.report') }}" id="irForm" class="row g-3 align-items-end">
                <div class="col-md-4"><label class="form-label">Year</label>
                    <select name="year" class="form-select">@foreach($years as $y)<option value="{{ $y }}" @selected((int) $year === $y)>{{ $y }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label">Month</label>
                    <select name="month" class="form-select"><option value="">All months</option>
                        @for($m = 1; $m <= 12; $m++)<option value="{{ $m }}" @selected((string) $month === (string) $m)>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>@endfor</select></div>
                <div class="col-md-4 d-flex gap-2">
                    <button class="btn btn-light border">Check</button>
                    <button type="submit" formaction="{{ route('allocations.report.download') }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download</button>
                </div>
            </form>
            <p class="mt-3 mb-0 text-muted small"><strong>{{ number_format($count) }}</strong> allocation record(s) in this period.</p>
        </div>
    </div>
</div>
@endsection
