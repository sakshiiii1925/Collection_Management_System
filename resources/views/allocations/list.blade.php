@extends('layouts.app')
@section('title', 'Allocation List')
@section('page-heading', 'Allocation')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Allocation List</h4>
        <p class="text-muted mb-0">All allocated active cases &middot; filter by finance, product, bucket or product manager.</p>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('allocations.list') }}" class="row g-2 align-items-end">
                <div class="col-md-2"><label class="form-label small mb-0">Mapping</label>
                    <select name="mapping" class="form-select">
                        @foreach(['allocated' => 'Allocated', 'unallocated' => 'Without mapping (no FOS & TCO)', 'no_fos' => 'Without FOS', 'no_tco' => 'Without TCO', 'all' => 'All active cases'] as $k => $l)
                            <option value="{{ $k }}" @selected(request('mapping', 'allocated') === $k)>{{ $l }}</option>
                        @endforeach
                    </select></div>
                <div class="col-md-2"><label class="form-label small mb-0">Finance</label>
                    <select name="finance_name" class="form-select"><option value="">All</option>
                        @foreach($finances as $o)<option value="{{ $o }}" @selected(request('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label small mb-0">Product</label>
                    <select name="product" class="form-select"><option value="">All</option>
                        @foreach($products as $o)<option value="{{ $o }}" @selected(request('product') === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label small mb-0">Bucket</label>
                    <select name="bucket" class="form-select"><option value="">All</option>
                        @foreach(\App\Models\CollectionCase::BUCKETS as $b)<option value="{{ $b }}" @selected(request('bucket') === $b)>Bucket {{ $b }} ({{ \App\Models\CollectionCase::bucketRange($b) }})</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label small mb-0">Product Manager</label>
                    <select name="product_manager" class="form-select"><option value="">All</option>
                        @foreach($productManagers as $o)<option value="{{ $o }}" @selected(request('product_manager') === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label small mb-0">FOS Name</label>
                    <select name="fos_employee_id" class="form-select"><option value="">All</option>
                        @foreach($fosList as $e)<option value="{{ $e->id }}" @selected((string) request('fos_employee_id') === (string) $e->id)>{{ $e->name_as_per_aadhaar }} ({{ $e->employee_id }})</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label small mb-0">TCO Name</label>
                    <select name="tco_employee_id" class="form-select"><option value="">All</option>
                        @foreach($tcoList as $e)<option value="{{ $e->id }}" @selected((string) request('tco_employee_id') === (string) $e->id)>{{ $e->name_as_per_aadhaar }} ({{ $e->employee_id }})</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label small mb-0">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Loan no, customer"></div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-search"></i></button>
                    <a href="{{ route('allocations.list') }}" class="btn btn-light border">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3"><span class="text-muted small">{{ $cases->total() }} case(s)</span></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th>Loan No</th><th>Customer Name</th><th>Case Status</th><th>Alid</th><th>FOS Name</th><th>Product</th><th>Bkt</th>
                    <th>Customer Resident Address</th><th class="text-end">Emi Amount</th><th class="text-end">Total Due Emi</th>
                    <th class="text-end">Cbc</th><th class="text-end">Lpp</th><th class="text-end">Total Due Amount</th><th class="text-end">Pos</th>
                    <th>Finance</th><th>Product Manager</th>
                </tr></thead>
                <tbody>
                @php $money = fn ($v) => ($v === null || $v === '') ? '-' : (is_numeric($v) ? number_format((float) $v, 2) : $v); @endphp
                @forelse($cases as $c)
                    <tr>
                        <td class="fw-semibold"><a href="{{ route('cases.show', $c) }}" class="text-decoration-none">{{ $c->loan_account_no ?: $c->case_no }}</a></td>
                        <td>{{ $c->customer_name }}</td>
                        <td>{{ $c->source_case_status ?: (\App\Models\CollectionCase::STATUSES[$c->status] ?? $c->status) }}</td>
                        <td>{{ $c->extra('alid') ?: $c->currentFos?->id }}</td>
                        <td>{{ $c->currentFos?->employee?->name_as_per_aadhaar ?: '-' }}</td>
                        <td>{{ $c->product ?: '-' }}</td>
                        <td>{{ $c->bucket }}</td>
                        <td style="min-width:220px">{{ $c->address ?: '-' }}</td>
                        <td class="text-end">{{ $money($c->emi_amount) }}</td>
                        <td class="text-end">{{ $money($c->extra('total_due_emi')) }}</td>
                        <td class="text-end">{{ $money($c->extra('cbc')) }}</td>
                        <td class="text-end">{{ $money($c->extra('lpp')) }}</td>
                        <td class="text-end">{{ $money($c->outstanding_amount) }}</td>
                        <td class="text-end">{{ $money($c->pos_amount) }}</td>
                        <td>{{ $c->finance_name ?: '-' }}</td>
                        <td>{{ $c->currentFos?->employee?->officeDetails?->product_manager_name ?: ($c->productManager?->name_as_per_aadhaar ?: '-') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="16" class="text-center text-muted py-5">No allocated cases match.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>@if($cases->hasPages()){{ $cases->links() }}@endif</div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="text-muted small">Download all {{ $cases->total() }} case(s) matching the filters:</span>
                @php $dlq = fn ($dl) => route('allocations.list.download', array_merge(request()->except(['page', 'dl']), ['dl' => $dl])); @endphp
                <div class="dropdown dropup">
                    <button type="button" class="btn btn-success btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-download me-1"></i> Download</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header">As shown on this page</h6></li>
                        <li><a class="dropdown-item" href="{{ $dlq('list_xlsx') }}">Excel (.xlsx)</a></li>
                        <li><a class="dropdown-item" href="{{ $dlq('list_csv') }}">CSV</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><h6 class="dropdown-header">Allocation file layout (34 columns)</h6></li>
                        <li><a class="dropdown-item" href="{{ $dlq('file_xlsx') }}">Excel (.xlsx)</a></li>
                        <li><a class="dropdown-item" href="{{ $dlq('file_csv') }}">CSV</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
