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
        <div class="d-flex gap-2 align-items-center">
            <span class="d-inline-flex gap-2">@include('partials.download-button', ['url' => route('fos-mapping.index'), 'size' => 'btn-sm'])<a href="{{ route('employees.index') }}" class="btn btn-light border btn-sm"><i class="bi bi-arrow-left me-1"></i>Employees</a></span>
            <span class="badge bg-light text-dark border fs-6 fw-normal">Total FOS: <strong>{{ $total }}</strong></span>
            <span class="badge bg-warning-subtle text-warning fs-6 fw-normal">Incomplete mapping: <strong>{{ $unmapped }}</strong></span>
        </div>
    </div>

    @include('partials.flash')

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="{{ route('fos-mapping.index') }}" class="row g-2">
            <div class="col-md-3"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="FOS name or ID"></div>
            <div class="col-md-2"><select name="branch_name" class="form-select"><option value="">All branches</option>@foreach($branches as $o)<option value="{{ $o }}" @selected(request('branch_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="finance_name" class="form-select"><option value="">All finances</option>@foreach($finances as $o)<option value="{{ $o }}" @selected(request('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="product" class="form-select"><option value="">All products</option>@foreach($products as $o)<option value="{{ $o }}" @selected(request('product') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-3"></div>
            <div class="col-md-3"><select name="manager_name" class="form-select"><option value="">All managers</option>@foreach($managers as $o)<option value="{{ $o }}" @selected(request('manager_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="telecaller_name" class="form-select"><option value="">All telecallers</option>@foreach($telecallers as $o)<option value="{{ $o }}" @selected(request('telecaller_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="product_manager_name" class="form-select"><option value="">All product managers</option>@foreach($productManagers as $o)<option value="{{ $o }}" @selected(request('product_manager_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-3 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-search me-1"></i>Search</button><a href="{{ route('fos-mapping.index') }}" class="btn btn-light border">Reset</a></div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr>
                <th>FOS</th><th>Branch</th><th>Finance</th><th>Product</th><th>Manager</th><th>Team Leader</th><th>Product Manager</th><th>Telecaller (TCO)</th><th></th>
            </tr></thead>
            <tbody>
            @forelse($fos as $e)
                @php $o = $e->officeDetails; $dash = '<span class="text-muted">—</span>'; @endphp
                <tr>
                    <td><a href="{{ route('employees.show', $e) }}" class="text-decoration-none fw-semibold">{{ $e->name_as_per_aadhaar }}</a><br><small class="text-muted">{{ $e->employee_id }}</small></td>
                    <td>{{ $o?->branch_name ?: '-' }}<br><small class="text-muted">{{ $o?->area_name }}</small></td>
                    <td>{{ $o?->finance_name ?: '-' }}</td>
                    <td>@forelse($e->product_list as $pr)<span class="badge bg-light text-dark border me-1">{{ $pr }}</span>@empty - @endforelse</td>
                    <td>{!! $o?->manager_name ? e($o->manager_name) : $dash !!}</td>
                    <td>{!! $o?->team_leader_name ? e($o->team_leader_name) : $dash !!}</td>
                    <td>{!! $o?->product_manager_name ? e($o->product_manager_name) : $dash !!}</td>
                    <td>{!! $o?->telecaller_name ? e($o->telecaller_name) : $dash !!}</td>
                    <td class="text-end">@can('employees.edit')<a href="{{ route('fos-mapping.edit', $e) }}" class="btn btn-sm btn-primary" title="Edit mapping"><i class="bi bi-diagram-3 me-1"></i>Map</a>@endcan</td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-center text-muted py-5">No FOS found. Add an employee with Employee Type FOS.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if($fos->hasPages())<div class="card-footer bg-white">{{ $fos->links() }}</div>@endif
    </div>
</div>
@endsection
