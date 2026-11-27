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
                <div class="col-md-4"><label class="form-label">Finance Name</label>
                    @include('employees.partials_select', ['name' => 'finance_name', 'options' => \App\Models\EmployeeOfficeDetail::FINANCES, 'selected' => old('finance_name', $office?->finance_name), 'placeholder' => 'Select Finance'])</div>
                <div class="col-md-4"><label class="form-label">Manager Name</label>
                    @include('employees.partials_select', ['name' => 'manager_name', 'options' => $managers, 'selected' => old('manager_name', $office?->manager_name), 'placeholder' => 'Select Manager'])</div>
                <div class="col-md-4"><label class="form-label">Team Leader Name</label>
                    @include('employees.partials_select', ['name' => 'team_leader_name', 'options' => $teamLeaders, 'selected' => old('team_leader_name', $office?->team_leader_name), 'placeholder' => 'Select Team Leader'])</div>
                <div class="col-md-4"><label class="form-label">Product Manager Name</label>
                    @include('employees.partials_select', ['name' => 'product_manager_name', 'options' => $productManagers, 'selected' => old('product_manager_name', $office?->product_manager_name), 'placeholder' => 'Select Product Manager'])</div>
                <div class="col-md-4"><label class="form-label">Telecaller Name</label>
                    @include('employees.partials_select', ['name' => 'telecaller_name', 'options' => $telecallers, 'selected' => old('telecaller_name', $office?->telecaller_name), 'placeholder' => 'Select Telecaller'])</div>
                <div class="col-md-4"><label class="form-label">Product</label>
                    <input type="text" class="form-control" value="{{ $employee->product ?: '—' }}" disabled>
                    <small class="text-muted">Change it in the employee's own form.</small></div>
            </div></div>
        </div>
        <div class="d-flex gap-2 mb-5">
            <button class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Save Mapping</button>
            <a href="{{ route('fos-mapping.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</div>
@endsection
