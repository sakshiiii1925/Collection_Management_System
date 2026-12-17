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
                <div class="col-md-4"><label class="form-label">Products (multiple)</label>
                    @include('employees.partials_product_multi', ['selected' => old('product', $employee->product_list)])</div>
            </div></div>
        </div>
        <div class="d-flex gap-2 mb-5">
            <button class="btn btn-primary px-4"><i class="bi bi-check-lg me-1"></i>Save Mapping</button>
            <a href="{{ route('fos-mapping.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>

    @if($payoutRules !== null)
    <div class="card border-0 shadow-sm mb-5">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="fw-bold mb-0"><i class="bi bi-cash-coin me-2 text-primary"></i>Payout slabs for {{ $office->branch_name }} · {{ $office->finance_name }}</h6>
            <a href="{{ route('payouts.rules', ['branch' => strtoupper($office->branch_name), 'finance' => strtoupper($office->finance_name)]) }}" class="small">Open payout structure</a>
        </div>
        <div class="table-responsive" style="max-height:360px">
            <table class="table table-sm table-hover align-middle mb-0 text-nowrap" style="font-size:.85rem;">
                <thead class="table-light"><tr><th>Product</th><th>Bucket</th><th>Status</th><th>Resolution slab</th><th class="text-end">Payout %</th><th class="text-end">Rate / case</th></tr></thead>
                <tbody>
                @forelse($payoutRules as $r)
                    <tr><td>{{ $r->product ?: 'Any' }}</td><td>{{ $r->bucket ?: 'Any' }}</td><td>{{ strtoupper($r->case_status) }}</td><td>{{ $r->slabLabel() }}</td>
                        <td class="text-end">{{ $r->payout_percent !== null ? rtrim(rtrim(number_format($r->payout_percent, 2), '0'), '.') : '' }}</td>
                        <td class="text-end">{{ $r->pay_rate_per_case !== null ? rtrim(rtrim(number_format($r->pay_rate_per_case, 2), '0'), '.') : '' }}</td></tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">No payout slab found for this branch, finance and product. Save the mapping, or check the payout structure.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
@endsection
