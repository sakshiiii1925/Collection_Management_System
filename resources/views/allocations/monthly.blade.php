@extends('layouts.app')
@section('title', 'Monthly Allocation')
@section('page-heading', 'Allocation')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Monthly Allocation</h4>
        <p class="text-muted mb-0">Cases allocated to FOS in a month. Pick year, month and FOS, then download in the Allocation Report (IR) format.</p>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('allocations.monthly') }}" class="row g-3 align-items-end">
                <div class="col-md-2"><label class="form-label">Year</label>
                    <select name="year" class="form-select">@foreach($years as $y)<option value="{{ $y }}" @selected((int) $year === $y)>{{ $y }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label">Month</label>
                    <select name="month" class="form-select">
                        @for($m = 1; $m <= 12; $m++)<option value="{{ $m }}" @selected((string) $month === (string) $m)>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>@endfor</select></div>
                <div class="col-md-2"><label class="form-label">Format</label>
                    <select name="format" class="form-select">
                        <option value="xlsx" @selected(request('format', 'xlsx') === 'xlsx')>Excel (.xlsx)</option>
                        <option value="csv" @selected(request('format') === 'csv')>CSV</option>
                    </select></div>
                <div class="col-md-3"><label class="form-label">Fos Name</label>
                    <select name="fos_employee_id" class="form-select"><option value="">All FOS</option>
                        @foreach($fosList as $e)<option value="{{ $e->id }}" @selected((string) request('fos_employee_id') === (string) $e->id)>{{ $e->name_as_per_aadhaar }} ({{ $e->employee_id }})</option>@endforeach</select></div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-search me-1"></i> Show</button>
                    <button type="submit" formaction="{{ route('allocations.monthly.download') }}" class="btn btn-success"><i class="bi bi-download me-1"></i> Download</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3"><span class="text-muted small">{{ number_format($count) }} allocation(s) in {{ date('F', mktime(0, 0, 0, (int) $month, 1)) }} {{ $year }}</span></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr><th>FOS</th><th>FOS ID</th><th class="text-end">Cases</th><th class="text-end">Total Due Amount</th></tr></thead>
                <tbody>
                @forelse($summary as $s)
                    <tr><td>{{ $s->fos_name }}</td><td>{{ $s->fos_code }}</td><td class="text-end">{{ $s->cases_count }}</td><td class="text-end">₹{{ number_format($s->outstanding, 2) }}</td></tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-5">No allocations in this month.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
