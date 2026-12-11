@extends('layouts.app')

@section('title', 'HR Dashboard')
@section('page-heading', 'HR Dashboard')

@section('content')
<div class="mb-4">
    <h2 class="page-title">HR Executive Dashboard</h2>
    <p class="page-subtitle mb-0">Welcome, {{ auth()->user()->name }} – Employee records and onboarding</p>
</div>

<div class="content-card mb-3">
    <h6 class="fw-bold mb-1">Role Dashboards</h6>
    <p class="text-muted small mb-3">View-only access to every role's dashboard.</p>
    <div class="d-flex flex-wrap gap-2">
        @foreach(['manager.dashboard' => 'Manager', 'branch-manager.dashboard' => 'Branch Manager', 'product-manager.dashboard' => 'Product Manager', 'tco-manager.dashboard' => 'TCO Manager', 'team-leader.dashboard' => 'Team Leader', 'fos.dashboard' => 'FOS', 'tco.dashboard' => 'Tele Caller (TCO)'] as $rt => $lbl)
            <a href="{{ route($rt) }}" class="btn btn-light border btn-sm">{{ $lbl }}</a>
        @endforeach
    </div>
</div>

<div class="row g-3 mb-3">
    @php
        $hrCards = [
            ['Total Employees', $total, $active . ' active · ' . $inactive . ' inactive', 'bi-people', 'blue'],
            ['Added This Month', $joinedThisMonth, 'New employee records', 'bi-person-plus', 'green'],
        ];
        if (! auth()->user()->hasRole('Super Admin')) {
            $hrCards[] = ['Login Created', $withLogin, ($total - $withLogin) . ' without login', 'bi-person-check', 'teal'];
        }
    @endphp
    @foreach($hrCards as [$label, $value, $note, $icon, $color])
        <div class="col-md-4">
            <div class="content-card">
                <div class="d-flex justify-content-between">
                    <div><p class="text-muted mb-2">{{ $label }}</p><h3 class="fw-bold mb-1">{{ $value }}</h3><small class="text-muted">{{ $note }}</small></div>
                    <div class="stat-icon {{ $color }}"><i class="bi {{ $icon }}"></i></div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-xl-4">
        <div class="content-card h-100">
            <h6 class="fw-bold mb-3">HR Activities</h6>
            @can('employees.create')<a href="{{ route('employees.create') }}" class="quick-action"><i class="bi bi-person-plus"></i><span>Add Employee</span><i class="bi bi-chevron-right ms-auto"></i></a>@endcan
            @can('employees.import')<a href="{{ route('employees.import') }}" class="quick-action"><i class="bi bi-upload"></i><span>Upload Employees</span><i class="bi bi-chevron-right ms-auto"></i></a>@endcan
            @can('employees.view')<a href="{{ route('employees.index') }}" class="quick-action"><i class="bi bi-people"></i><span>Employee Master</span><i class="bi bi-chevron-right ms-auto"></i></a>@endcan
        </div>
    </div>
    <div class="col-xl-8">
        <div class="content-card h-100">
            <h6 class="fw-bold mb-3">Employees by Type</h6>
            @forelse($byType as $type => $count)
                <div class="d-flex justify-content-between border-bottom py-2"><span>{{ $type }}</span><span class="badge bg-light text-dark border">{{ $count }}</span></div>
            @empty
                <p class="text-muted small mb-0">No employee types recorded yet.</p>
            @endforelse
        </div>
    </div>
</div>

<div class="content-card mt-3">
    <h6 class="fw-bold mb-3">Recently Added Employees</h6>
    @if($recent->isEmpty())
        <p class="text-muted mb-0">No employees added yet.</p>
    @else
        <div class="table-responsive"><table class="table align-middle mb-0">
            <thead><tr><th>ID</th><th>Name</th><th>Designation</th><th>Type</th><th>Branch</th></tr></thead>
            <tbody>@foreach($recent as $e)
                <tr><td>{{ $e->employee_id }}</td><td>{{ $e->name_as_per_aadhaar }}</td><td>{{ $e->designation ?: '-' }}</td>
                    <td>{{ $e->officeDetails?->employee_type ?: '-' }}</td><td>{{ $e->officeDetails?->branch_name ?: '-' }}</td></tr>
            @endforeach</tbody>
        </table></div>
    @endif
</div>
@endsection
