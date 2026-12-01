@extends('layouts.app')
@section('title', 'ReAllocation')
@section('page-heading', 'Allocation')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">ReAllocation</h4>
            <p class="text-muted mb-0">Find the cases, then pick the FOS to re-allocate them to.</p>
        </div>
        <a href="{{ route('allocations.index') }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> Allocation</a>
    </div>

    @include('partials.flash')

    {{-- 1. Find cases --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0"><i class="bi bi-funnel me-2 text-primary"></i>Select Cases</h6></div>
        <div class="card-body">
            <form method="GET" action="{{ route('allocations.reallocation') }}" class="row g-3 align-items-end">
                <div class="col-md-4"><label class="form-label">Finance</label>
                    <select name="finance_name" class="form-select"><option value="">All</option>
                        @foreach($finances as $o)<option value="{{ $o }}" @selected(request('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label">Product</label>
                    <select name="product" class="form-select"><option value="">All</option>
                        @foreach($products as $o)<option value="{{ $o }}" @selected(request('product') === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-4"><label class="form-label">Fos Name</label>
                    <select name="fos_employee_id" class="form-select"><option value="">All</option>
                        @foreach($fosList as $e)<option value="{{ $e->id }}" @selected((string) request('fos_employee_id') === (string) $e->id)>{{ $e->name_as_per_aadhaar }} ({{ $e->employee_id }})</option>@endforeach</select></div>
                <div class="col-12"><label class="form-label">Loan No <span class="text-muted text-lowercase fw-normal">— paste one or many, one per line (or separated by commas)</span></label>
                    <textarea name="loan_no" rows="6" class="form-control" style="font-family: monospace;" placeholder="1010210000123456&#10;1010210000123457&#10;1010210000123458">{{ request('loan_no') }}</textarea></div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-primary px-4"><i class="bi bi-search me-1"></i> Search</button>
                    <a href="{{ route('allocations.reallocation') }}" class="btn btn-light border">Reset</a>
                </div>
            </form>
        </div>
    </div>

    @if(count($notFound))
        <div class="alert alert-warning">
            <strong>{{ count($notFound) }} loan number(s) not found</strong> among allocated, active cases:
            <span class="font-monospace">{{ implode(', ', array_slice($notFound, 0, 50)) }}{{ count($notFound) > 50 ? ' …' : '' }}</span>
        </div>
    @endif

    {{-- 2. Cases found --}}
    <form method="POST" action="{{ route('allocations.reallocate') }}" id="reallocForm" onsubmit="return reallocConfirm()">
        @csrf
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between">
                <h6 class="fw-bold mb-0"><i class="bi bi-list-check me-2 text-primary"></i>Cases</h6>
                <span class="text-muted small">{{ $cases->total() }} case(s) · <span id="selCount">{{ $loanCount > 1 ? $cases->count() : 0 }}</span> selected</span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr>
                        <th style="width:40px"><input type="checkbox" id="checkAll" class="form-check-input"></th>
                        <th>Finance</th><th>Product</th><th>Fos Name</th><th>Loan No</th><th>Customer</th>
                    </tr></thead>
                    <tbody>
                    @forelse($cases as $c)
                        <tr>
                            <td><input type="checkbox" name="case_ids[]" value="{{ $c->id }}" class="form-check-input row-check" @checked($loanCount > 1)></td>
                            <td>{{ $c->finance_name ?: '-' }}</td>
                            <td>{{ $c->product ?: '-' }}</td>
                            <td>{{ $c->currentFos?->employee?->name_as_per_aadhaar }}<br><small class="text-muted">{{ $c->currentFos?->employee?->employee_id }}</small></td>
                            <td class="fw-semibold"><a href="{{ route('cases.show', $c) }}" class="text-decoration-none">{{ $c->loan_account_no ?: $c->case_no }}</a></td>
                            <td>{{ $c->customer_name }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-5">No allocated cases match. Allocate cases first, or change the search.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($cases->hasPages())<div class="card-footer bg-white">{{ $cases->links() }}</div>@endif
        </div>

        {{-- 3. Re-allocate --}}
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0"><i class="bi bi-arrow-left-right me-2 text-primary"></i>Re Allocate</h6></div>
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-md-3"><label class="form-label">Re Allocate Fos Name</label>
                        <select name="fos_employee_id" id="newFos" class="form-select" required>
                            <option value="">Select FOS</option>
                            @foreach($fosList as $e)
                                <option value="{{ $e->id }}"
                                    data-pm="{{ $e->officeDetails?->product_manager_name }}"
                                    data-mgr="{{ $e->officeDetails?->manager_name }}"
                                    data-tco="{{ $e->officeDetails?->telecaller_name }}"
                                    data-products="{{ $e->product_list ? implode(', ', $e->product_list) : '' }}">{{ $e->name_as_per_aadhaar }} ({{ $e->employee_id }})</option>
                            @endforeach
                        </select>
                        @error('fos_employee_id')<small class="text-danger">{{ $message }}</small>@enderror</div>
                    <div class="col-md-3"><label class="form-label">Product Manager</label>
                        <select name="product_manager_name" id="pm" class="form-select">
                            <option value="">Select Product Manager</option>
                            @foreach($productManagers as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach
                        </select></div>
                    <div class="col-md-3"><label class="form-label">Manager</label>
                        <select name="manager_name" id="mgr" class="form-select">
                            <option value="">Select Manager</option>
                            @foreach($managers as $n)<option value="{{ $n }}">{{ $n }}</option>@endforeach
                        </select></div>
                    <div class="col-md-3"><label class="form-label">Tele Caller</label>
                        <select name="tco_employee_id" id="tco" class="form-select">
                            <option value="">Keep current tele caller</option>
                            @foreach($tcoList as $t)<option value="{{ $t->id }}" data-name="{{ $t->name_as_per_aadhaar }}">{{ $t->name_as_per_aadhaar }} ({{ $t->employee_id }})</option>@endforeach
                        </select>
                        @error('tco_employee_id')<small class="text-danger">{{ $message }}</small>@enderror</div>
                    <div class="col-md-12"><small class="text-muted">Products of selected FOS: <strong id="fosProducts">—</strong></small></div>
                    <div class="col-12"><div class="form-check">
                        <input class="form-check-input" type="checkbox" name="save_mapping" value="1" id="saveMapping">
                        <label class="form-check-label" for="saveMapping">Also save the Product Manager / Manager / Tele Caller above as this FOS's mapping</label></div></div>
                    <div class="col-12">
                        <button class="btn btn-primary px-4"><i class="bi bi-arrow-left-right me-1"></i> Reallocate</button>
                        @error('case_ids')<span class="text-danger small ms-2">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    (function () {
        var all = document.getElementById('checkAll'), cnt = document.getElementById('selCount');
        function upd() { cnt.textContent = document.querySelectorAll('.row-check:checked').length; }
        all.addEventListener('change', function () { document.querySelectorAll('.row-check').forEach(function (c) { c.checked = all.checked; }); upd(); });
        document.querySelectorAll('.row-check').forEach(function (c) { c.addEventListener('change', upd); });

        function pick(sel, name) {
            // select the option whose text/value matches; add it when it is not in the list (legacy names)
            sel.value = '';
            if (!name) return;
            for (var i = 0; i < sel.options.length; i++) {
                if (sel.options[i].value === name || sel.options[i].dataset.name === name) { sel.selectedIndex = i; return; }
            }
            if (sel.id !== 'tco') { sel.add(new Option(name, name, true, true)); }
        }
        document.getElementById('newFos').addEventListener('change', function () {
            var o = this.options[this.selectedIndex], has = !!this.value;
            pick(document.getElementById('pm'), has ? o.dataset.pm : '');
            pick(document.getElementById('mgr'), has ? o.dataset.mgr : '');
            pick(document.getElementById('tco'), has ? o.dataset.tco : '');
            document.getElementById('fosProducts').textContent = (has && o.dataset.products) || '—';
        });

        window.reallocConfirm = function () {
            var n = document.querySelectorAll('.row-check:checked').length;
            if (!n) { alert('Select at least one case.'); return false; }
            return confirm('Reallocate ' + n + ' case(s) to the selected FOS?');
        };
    })();
</script>
@endsection