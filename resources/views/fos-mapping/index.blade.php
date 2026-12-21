@extends('layouts.app')
@section('title', 'FOS Mapping')
@section('page-heading', 'Employee Master')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">FOS Mapping</h4>
            <p class="text-muted mb-0">Employee Master &rsaquo; assign each FOS a finance, manager, team leader, product manager and telecaller</p>
        </div>
        @can('employees.edit')<a href="{{ route('fos-mapping.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Create Mapping</a>@endcan
    </div>

    @include('partials.flash')

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr>
                <th>FOS</th><th>Branch</th><th>Finance</th><th>Product</th><th>Manager</th><th>Team Leader</th><th>Product Manager</th><th>Telecaller (TCO)</th><th></th>
            </tr></thead>
            <tbody>
            @forelse($fos as $e)
                @php $o = $e->officeDetails; @endphp
                <tr>
                    <td><a href="{{ route('employees.show', $e) }}" class="text-decoration-none fw-semibold">{{ $e->name_as_per_aadhaar }}</a><br><small class="text-muted">{{ $e->employee_id }}</small></td>
                    <td>{{ $o?->branch_name ?: '-' }}<br><small class="text-muted">{{ $o?->area_name }}</small></td>
                    <td>@include('fos-mapping._cell', ['e' => $e, 'field' => 'finance_name'])</td>
                    <td>@forelse($e->product_list as $pr)<span class="badge bg-light text-dark border me-1">{{ $pr }}</span>@empty - @endforelse</td>
                    <td>@include('fos-mapping._cell', ['e' => $e, 'field' => 'manager_name'])</td>
                    <td>@include('fos-mapping._cell', ['e' => $e, 'field' => 'team_leader_name'])</td>
                    <td>@include('fos-mapping._cell', ['e' => $e, 'field' => 'product_manager_name'])</td>
                    <td>@include('fos-mapping._cell', ['e' => $e, 'field' => 'telecaller_name'])</td>
                    <td class="text-end">@can('employees.edit')<a href="{{ route('fos-mapping.edit', $e) }}" class="btn btn-sm btn-primary" title="Edit mapping"><i class="bi bi-pencil-square me-1"></i>Edit</a>@endcan</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-5">No employee is mapped yet. Use Create Mapping to add one.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($fos->hasPages())<div class="card-footer bg-white">{{ $fos->links() }}</div>@endif
    </div>
</div>
@endsection
