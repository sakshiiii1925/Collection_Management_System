@extends('layouts.app')
@section('title', 'Allocation Delete')
@section('page-heading', 'Allocation')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Allocation Delete</h4>
        <p class="text-muted mb-0">Search a FOS to see every case assigned to him, then remove the assignment. Removed cases go back to Unallocated; the history is kept.</p>
    </div>

    @include('partials.flash')

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('allocations.delete') }}" class="row g-2 align-items-end">
                <div class="col-md-6"><label class="form-label">Fos Name</label>
                    <input type="text" name="fos_name" value="{{ $term ?: ($fos?->name_as_per_aadhaar) }}" class="form-control" placeholder="Type FOS name or employee ID" autofocus></div>
                <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-search me-1"></i> Search</button><a href="{{ route('allocations.delete') }}" class="btn btn-light border">Reset</a></div>
            </form>
            @if($matches->count() > 1)
                <div class="mt-3 small text-muted">Several FOS match — pick one:</div>
                <div class="d-flex flex-wrap gap-2 mt-1">
                    @foreach($matches as $m)
                        <a class="btn btn-sm btn-outline-primary" href="{{ route('allocations.delete', ['fos_employee_id' => $m->id]) }}">{{ $m->name_as_per_aadhaar }} ({{ $m->employee_id }})</a>
                    @endforeach
                </div>
            @elseif($term !== '' && ! $fos)
                <div class="mt-3 text-muted small">No FOS found for “{{ $term }}”.</div>
            @endif
        </div>
    </div>

    @if($fos)
    <form method="POST" action="{{ route('allocations.delete.remove') }}" onsubmit="return removeConfirm()">
        @csrf
        <input type="hidden" name="fos_employee_id" value="{{ $fos->id }}">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h6 class="fw-bold mb-0">{{ $fos->name_as_per_aadhaar }} <span class="text-muted fw-normal">({{ $fos->employee_id }})</span>
                    <span class="text-muted small ms-2">{{ $cases->total() }} case(s) &middot; <span id="selCount">0</span> selected</span></h6>
                <button class="btn btn-danger btn-sm" @disabled($cases->total() === 0)><i class="bi bi-person-dash me-1"></i> Remove selected</button>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr>
                        <th style="width:40px"><input type="checkbox" id="checkAll" class="form-check-input"></th>
                        <th>Year</th><th>Month</th><th>Loan No</th><th>Customer Name</th><th class="text-end">Total Due Emi</th><th class="text-end">Total Due Amount</th>
                        <th>Bkt</th><th>Finance</th><th>Product</th><th>Case Status</th><th>Case Type</th><th class="text-end">Action</th>
                    </tr></thead>
                    <tbody>
                    @php $money = fn ($v) => ($v === null || $v === '') ? '-' : (is_numeric($v) ? number_format((float) $v, 2) : $v); @endphp
                    @forelse($cases as $c)
                        @php $when = $c->allocation_date ?? $c->currentFos?->allocated_at; @endphp
                        <tr>
                            <td><input type="checkbox" name="case_ids[]" value="{{ $c->id }}" class="form-check-input row-check"></td>
                            <td>{{ $when?->format('Y') ?: '-' }}</td>
                            <td>{{ $when?->format('F') ?: '-' }}</td>
                            <td class="fw-semibold"><a href="{{ route('cases.show', $c) }}" class="text-decoration-none">{{ $c->loan_account_no ?: $c->case_no }}</a></td>
                            <td>{{ $c->customer_name }}</td>
                            <td class="text-end">{{ $money($c->extra('total_due_emi')) }}</td>
                            <td class="text-end">{{ $money($c->outstanding_amount) }}</td>
                            <td>{{ $c->bucket }}</td>
                            <td>{{ $c->finance_name ?: '-' }}</td>
                            <td>{{ $c->product ?: '-' }}</td>
                            <td>{{ $c->source_case_status ?: (\App\Models\CollectionCase::STATUSES[$c->status] ?? $c->status) }}</td>
                            <td>{{ $c->extra('case_type') ?: $c->extra('allocation') ?: '-' }}</td>
                            <td class="text-end">
                                <button type="submit" formaction="{{ route('allocations.release', $c->currentFos) }}" class="btn btn-sm btn-outline-danger"
                                    onclick="return confirm('Remove this case from {{ e($fos->name_as_per_aadhaar) }}?')" formnovalidate>Remove</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="13" class="text-center text-muted py-5">No active cases are assigned to this FOS.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($cases->hasPages())<div class="card-footer bg-white">{{ $cases->links() }}</div>@endif
        </div>
    </form>
    <script>
        (function () {
            var all = document.getElementById('checkAll'), cnt = document.getElementById('selCount');
            function upd() { cnt.textContent = document.querySelectorAll('.row-check:checked').length; }
            all.addEventListener('change', function () { document.querySelectorAll('.row-check').forEach(function (c) { c.checked = all.checked; }); upd(); });
            document.querySelectorAll('.row-check').forEach(function (c) { c.addEventListener('change', upd); });
            window.removeConfirm = function () {
                var n = document.querySelectorAll('.row-check:checked').length;
                if (!n) { alert('Select at least one case.'); return false; }
                return confirm('Remove ' + n + ' case(s) from {{ e($fos->name_as_per_aadhaar) }}?');
            };
        })();
    </script>
    @endif
</div>
@endsection
