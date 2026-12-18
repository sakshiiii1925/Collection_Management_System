@extends('layouts.app')
@section('title', 'FOS Mapping')
@section('page-heading', 'Employee Master')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Map FOS: {{ $employee->name_as_per_aadhaar }}</h4>
        <p class="text-muted mb-0">{{ $employee->employee_id }} · {{ $office?->branch_name ?: 'No branch' }} · choose who this FOS works with</p>
    </div>
    @include('partials.flash')

    <form method="POST" action="{{ route('fos-mapping.update', $employee) }}">
        @csrf @method('PUT')
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0"><i class="bi bi-diagram-3 me-2 text-primary"></i>FOS Mapping</h6></div>
            <div class="card-body"><div class="row g-3">
                <div class="col-md-4"><label class="form-label">Default Finance Name</label>
                    @include('employees.partials_select', ['name' => 'finance_name', 'options' => \App\Models\EmployeeOfficeDetail::FINANCES, 'selected' => old('finance_name', $office?->finance_name), 'placeholder' => 'Select Finance'])</div>
                <div class="col-md-4"><label class="form-label">Default Manager Name</label>
                    @include('employees.partials_select', ['name' => 'manager_name', 'options' => $managers, 'selected' => old('manager_name', $office?->manager_name), 'placeholder' => 'Select Manager'])</div>
                <div class="col-md-4"><label class="form-label">Default Team Leader Name</label>
                    @include('employees.partials_select', ['name' => 'team_leader_name', 'options' => $teamLeaders, 'selected' => old('team_leader_name', $office?->team_leader_name), 'placeholder' => 'Select Team Leader'])</div>
                <div class="col-md-4"><label class="form-label">Default Product Manager</label>
                    @include('employees.partials_select', ['name' => 'product_manager_name', 'options' => $productManagers, 'selected' => old('product_manager_name', $office?->product_manager_name), 'placeholder' => 'Select Product Manager'])
                    <small class="text-muted">The FOS defaults (this and the other Default boxes) are used for any product that has no choice of its own below.</small></div>
                <div class="col-md-4"><label class="form-label">Default Telecaller Name</label>
                    @include('employees.partials_select', ['name' => 'telecaller_name', 'options' => $telecallers, 'selected' => old('telecaller_name', $office?->telecaller_name), 'placeholder' => 'Select Telecaller'])</div>
                <div class="col-md-4"><label class="form-label">Products (multiple)</label>
                    @include('employees.partials_product_multi', ['selected' => old('product', $employee->product_list)])</div>
            </div></div>
        </div>
        <div class="card border-0 shadow-sm mb-4" id="productPmCard">
            <div class="card-header bg-white py-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-person-badge me-2 text-primary"></i>Mapping per product</h6>
                <small class="text-muted">Each product this FOS handles can have its own Team Leader, Product Manager, Manager, Telecaller and Finance. Tick the products above, then choose for each. A blank box uses the FOS default above.</small>
            </div>
            <div class="card-body">
                @php
                    $pmProducts = array_values(array_unique(array_merge(\App\Models\EmployeeOfficeDetail::PRODUCTS, $employee->product_list)));
                    $boxes = [
                        'team_leader_name' => ['Team Leader', $teamLeaders],
                        'product_manager_name' => ['Product Manager', $productManagers],
                        'manager_name' => ['Manager', $managers],
                        'telecaller_name' => ['Telecaller (TCO)', $telecallers],
                    ];
                @endphp
                @foreach($pmProducts as $pr)
                    @php $saved = $productMap[strtoupper(trim($pr))] ?? []; @endphp
                    <div class="border rounded p-3 mb-3 product-pm-row" data-product="{{ $pr }}">
                        <div class="fw-bold mb-2"><span class="badge bg-primary">{{ $pr }}</span></div>
                        <div class="row g-3">
                            @foreach($boxes as $field => [$label, $options])
                                <div class="col-md-3"><label class="form-label small mb-1">{{ $label }}</label>
                                    @include('employees.partials_select', ['name' => 'product_map[' . $pr . '][' . $field . ']', 'options' => $options, 'selected' => old('product_map.' . $pr . '.' . $field, $saved[$field] ?? null), 'placeholder' => $office?->$field ? 'Default (' . $office->$field . ')' : 'Select ' . $label])</div>
                            @endforeach
                            <div class="col-md-3"><label class="form-label small mb-1">Finance</label>
                                @include('employees.partials_select', ['name' => 'product_map[' . $pr . '][finance_name]', 'options' => \App\Models\EmployeeOfficeDetail::FINANCES, 'selected' => old('product_map.' . $pr . '.finance_name', $saved['finance_name'] ?? null), 'placeholder' => $office?->finance_name ? 'Default (' . $office->finance_name . ')' : 'Select Finance'])</div>
                        </div>
                    </div>
                @endforeach
                <div class="text-muted small" id="pmNone" style="display:none">Tick at least one product above to map it.</div>
            </div>
        </div>
        <div class="d-flex gap-2 mb-5">
            <button class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Save Mapping</button>
            <a href="{{ route('fos-mapping.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</div>
<script>
    // show the mapping box only for the products that are ticked
    (function () {
        const boxes = document.querySelectorAll('input[name="product[]"]');
        const rows = document.querySelectorAll('.product-pm-row');
        const none = document.getElementById('pmNone');
        function sync() {
            const on = new Set(Array.from(boxes).filter(b => b.checked).map(b => b.value));
            rows.forEach(r => r.style.display = on.has(r.dataset.product) ? '' : 'none');
            none.style.display = on.size ? 'none' : '';
        }
        boxes.forEach(b => b.addEventListener('change', sync));
        sync();
    })();
</script>
@endsection
