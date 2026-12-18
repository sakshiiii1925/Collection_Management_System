@extends('layouts.app')
@section('title', 'Create FOS Mapping')
@section('page-heading', 'FOS Mapping')

@php
    $sel = fn ($name, $opts, $ph) => view('employees.partials_select', ['name' => $name, 'options' => $opts, 'selected' => old($name), 'placeholder' => $ph])->render();
@endphp

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Create FOS Mapping</h4>
            <p class="text-muted mb-0">Choose a FOS, then a product and who looks after it. A FOS can be mapped many times, once for each product.</p>
        </div>
        <a href="{{ route('fos-mapping.index') }}" class="btn btn-light border btn-sm"><i class="bi bi-arrow-left me-1"></i>Mapping List</a>
    </div>

    @include('partials.flash')

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0"><i class="bi bi-plus-circle me-2 text-primary"></i>New mapping</h6></div>
        <div class="card-body">
            @if($errors->any())<div class="alert alert-danger py-2">@foreach($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
            <form method="POST" action="{{ route('fos-mapping.store') }}">
                @csrf
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">FOS *</label>
                        <select name="employee_id" id="fosPick" class="form-select" required>
                            <option value="">Select FOS</option>
                            @foreach($fosList as $f)<option value="{{ $f->id }}" @selected((string) old('employee_id', $employee?->id) === (string) $f->id)>{{ $f->employee_id }} — {{ $f->name_as_per_aadhaar }}</option>@endforeach
                        </select>
                        <small class="text-muted">Choosing a FOS shows the products it is already mapped for.</small></div>
                    <div class="col-md-4"><label class="form-label">Product *</label>
                        <select name="product" class="form-select" required><option value="">Select product</option>@foreach($products as $o)<option value="{{ $o }}" @selected(old('product') === $o)>{{ $o }}</option>@endforeach</select></div>
                    <div class="col-md-4"><label class="form-label">Finance</label>
                        <select name="finance_name" class="form-select"><option value="">Select Finance</option>@foreach($finances as $o)<option value="{{ $o }}" @selected(old('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
                    <div class="col-md-3"><label class="form-label">Team Leader</label>{!! $sel('team_leader_name', $teamLeaders, 'Select Team Leader') !!}</div>
                    <div class="col-md-3"><label class="form-label">Product Manager</label>{!! $sel('product_manager_name', $productManagers, 'Select Product Manager') !!}</div>
                    <div class="col-md-3"><label class="form-label">Manager</label>{!! $sel('manager_name', $managers, 'Select Manager') !!}</div>
                    <div class="col-md-3"><label class="form-label">Telecaller (TCO)</label>{!! $sel('telecaller_name', $telecallers, 'Select Telecaller') !!}</div>
                </div>
                <div class="d-flex gap-2 mt-4">
                    <button class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Create</button>
                    <a href="{{ route('fos-mapping.index') }}" class="btn btn-light border">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    @if($employee)
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h6 class="fw-bold mb-0"><i class="bi bi-list-check me-2 text-primary"></i>Mappings of {{ $employee->name_as_per_aadhaar }} <span class="text-muted fw-normal">({{ $employee->employee_id }})</span></h6>
        </div>
        <div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>Product</th><th>Team Leader</th><th>Product Manager</th><th>Manager</th><th>Telecaller (TCO)</th><th>Finance</th><th></th></tr></thead>
            <tbody>
            @forelse($employee->product_list as $pr)
                @php $own = $employee->productManagers->first(fn ($r) => strtoupper(trim($r->product)) === strtoupper($pr)); @endphp
                <tr>
                    <td><span class="badge bg-primary">{{ $pr }}</span>@unless($own) <span class="badge bg-light text-muted border">default</span>@endunless</td>
                    @foreach(['team_leader_name', 'product_manager_name', 'manager_name', 'telecaller_name', 'finance_name'] as $field)
                        <td>{{ $employee->mappingFor($pr, $field) ?: '—' }}</td>
                    @endforeach
                    <td class="text-end text-nowrap">
                        <a href="{{ route('fos-mapping.edit', $employee) }}" class="btn btn-sm btn-light border">Edit</a>
                        @if($own)
                        <form method="POST" action="{{ route('fos-mapping.product.destroy', [$employee, $pr]) }}" class="d-inline" onsubmit="return confirm('Remove the {{ $pr }} mapping of this FOS? It will use the FOS defaults.')">
                            @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Remove</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">No product mapped yet for this FOS.</td></tr>
            @endforelse
            </tbody>
        </table></div>
    </div>
    @endif
</div>
<script>
    // choosing a FOS reloads the page so the products it is already mapped for are listed
    document.getElementById('fosPick')?.addEventListener('change', function () {
        window.location = this.value ? @json(route('fos-mapping.create')) + '?fos=' + this.value : @json(route('fos-mapping.create'));
    });
</script>
@endsection
