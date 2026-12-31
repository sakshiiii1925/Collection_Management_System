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
                <div class="col-md-2"><label class="form-label small mb-0">Finance</label>
                    <select name="finance_name" class="form-select"><option value="">All</option>
                        @foreach($finances as $o)<option value="{{ $o }}" @selected(request('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label small mb-0">Product</label>
                    <select name="product" class="form-select"><option value="">All</option>
                        @foreach($products as $o)<option value="{{ $o }}" @selected(request('product') === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label small mb-0">Bucket</label>
                    <select name="bucket" class="form-select"><option value="">All</option>
                        @include('partials.bucket-options', ['withRange' => true])</select></div>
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
        @php $dlq = fn ($dl) => route('allocations.list.download', array_merge(request()->except(['page', 'dl']), ['dl' => $dl])); @endphp
        <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="text-muted small">{{ $cases->total() }} case(s)</span>
                <div class="dropdown">
                    <button type="button" class="btn btn-success btn-sm dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-download me-1"></i> Download</button>
                    <ul class="dropdown-menu dropdown-menu-end">
    <li><h6 class="dropdown-header">As shown on this page</h6></li>
    <li><a class="dropdown-item" href="{{ $dlq('list_xlsx') }}">Excel (.xlsx)</a></li>
    <li><a class="dropdown-item" href="{{ $dlq('list_csv') }}">CSV</a></li>
    <li><a class="dropdown-item" href="{{ $dlq('list_pdf') }}">PDF</a></li>

    <li><hr class="dropdown-divider"></li>

    <li><h6 class="dropdown-header">Allocation file layout (34 columns)</h6></li>
    <li><a class="dropdown-item" href="{{ $dlq('file_xlsx') }}">Excel (.xlsx)</a></li>
    <li><a class="dropdown-item" href="{{ $dlq('file_csv') }}">CSV</a></li>
     <li><a class="dropdown-item" href="{{ $dlq('file_pdf') }}">PDF</a></li>
</ul>
                </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
    <tr>
        <th>
            Loan No
            @include('partials.allocation-column-filter', ['label' => 'Loan No', 'filter' => 'filter_loan_no'])
        </th>

        <th>
            Customer Name
            @include('partials.allocation-column-filter', ['label' => 'Customer Name', 'filter' => 'filter_customer_name'])
        </th>

        <th>
            Case Status
            @include('partials.allocation-column-filter', ['label' => 'Case Status', 'filter' => 'filter_case_status'])
        </th>

        <th>
            Alid
            @include('partials.allocation-column-filter', ['label' => 'Alid', 'filter' => 'filter_alid'])
        </th>

        <th>
            FOS Name
            @include('partials.allocation-column-filter', ['label' => 'FOS Name', 'filter' => 'filter_fos_name'])
        </th>

        <th>
            Product
            @include('partials.allocation-column-filter', ['label' => 'Product', 'filter' => 'filter_product'])
        </th>

        <th>
            Bkt
            @include('partials.allocation-column-filter', ['label' => 'Bucket', 'filter' => 'filter_bucket'])
        </th>

        <th>
            Customer Resident Address
            @include('partials.allocation-column-filter', ['label' => 'Address', 'filter' => 'filter_address'])
        </th>

        <th class="text-end">
            Emi Amount
            @include('partials.allocation-column-filter', ['label' => 'Emi Amount', 'filter' => 'filter_emi_amount'])
        </th>

        <th class="text-end">
            Total Due Emi
            @include('partials.allocation-column-filter', ['label' => 'Total Due Emi', 'filter' => 'filter_total_due_emi'])
        </th>

        <th class="text-end">
            Cbc
            @include('partials.allocation-column-filter', ['label' => 'CBC', 'filter' => 'filter_cbc'])
        </th>

        <th class="text-end">
            Lpp
            @include('partials.allocation-column-filter', ['label' => 'LPP', 'filter' => 'filter_lpp'])
        </th>

        <th class="text-end">
            Total Due Amount
            @include('partials.allocation-column-filter', ['label' => 'Total Due Amount', 'filter' => 'filter_total_due_amount'])
        </th>

        <th class="text-end">
            Pos
            @include('partials.allocation-column-filter', ['label' => 'POS', 'filter' => 'filter_pos'])
        </th>

        <th>
            Finance
            @include('partials.allocation-column-filter', ['label' => 'Finance', 'filter' => 'filter_finance'])
        </th>

        <th>
            Product Manager
            @include('partials.allocation-column-filter', ['label' => 'Product Manager', 'filter' => 'filter_product_manager_name'])
        </th>
    </tr>
</thead>
                <tbody>
                @php
    $money = function ($v) {
        if ($v === null || $v === '') {
            return '-';
        }

        if (!is_numeric($v)) {
            return $v;
        }

        $formatted = number_format((float) $v, 2, '.', '');
        [$integer, $decimal] = explode('.', $formatted);

        if (strlen($integer) > 3) {
            $lastThree = substr($integer, -3);
            $remaining = substr($integer, 0, -3);

            $remaining = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);

            $integer = $remaining . ',' . $lastThree;
        }

        return $integer . '.' . $decimal;
    };
@endphp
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
                        <td>{{ $c->currentFos?->employee?->productManagerFor($c->product) ?: ($c->productManager?->name_as_per_aadhaar ?: '-') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="16" class="text-center text-muted py-5">No allocated cases match.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>@if($cases->hasPages()){{ $cases->links() }}@endif</div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    let filterTimer;

    document.querySelectorAll('.allocation-auto-filter').forEach(function (input) {
        input.addEventListener('input', function () {
            clearTimeout(filterTimer);

            filterTimer = setTimeout(function () {
                input.form.submit();
            }, 500);
        });
    });
});
</script>
@endsection
