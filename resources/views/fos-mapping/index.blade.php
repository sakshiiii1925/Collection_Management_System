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
            <span class="d-inline-flex gap-2">@can('employees.edit')<a href="{{ route('fos-mapping.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Create Mapping</a> <a href="{{ route('fos-mapping.bulk') }}" class="btn btn-success btn-sm"><i class="bi bi-ui-checks-grid me-1"></i>Bulk Assign by Product</a> <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadMapping"><i class="bi bi-upload me-1"></i>Upload Mapping</button>@endcan @include('partials.download-button', ['url' => route('fos-mapping.index'), 'size' => 'btn-sm'])<a href="{{ route('employees.index') }}" class="btn btn-light border btn-sm"><i class="bi bi-arrow-left me-1"></i>Employees</a></span>
            <span class="badge bg-light text-dark border fs-6 fw-normal">Total FOS: <strong>{{ $total }}</strong></span>
            <span class="badge bg-warning-subtle text-warning fs-6 fw-normal">Incomplete mapping: <strong>{{ $unmapped }}</strong></span>
        </div>
    </div>

    @include('partials.flash')

    @if(session('upload_warnings'))
        <div class="alert alert-info">
            <strong>Please check</strong> (saved, but rows of the same FOS did not agree):
            <ul class="mb-0 mt-1" style="max-height:220px;overflow:auto">@foreach(session('upload_warnings') as $warning)<li>{{ $warning }}</li>@endforeach</ul>
        </div>
    @endif

    @if(session('upload_problems'))
        <div class="alert alert-warning">
            <strong>Skipped rows</strong> (correct them and upload again):
            <ul class="mb-0 mt-1" style="max-height:220px;overflow:auto">@foreach(session('upload_problems') as $problem)<li>{{ $problem }}</li>@endforeach</ul>
        </div>
    @endif

    @can('employees.edit')
    <div class="modal fade" id="uploadMapping" tabindex="-1" aria-labelledby="uploadMappingTitle" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('fos-mapping.upload') }}" enctype="multipart/form-data" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-bold" id="uploadMappingTitle">Upload Mapping Data</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">File columns: <strong>Aprov Emp Id, Product, Team Leader Name, Product Manager Name, Manager Name, Tele Caller Name, Finance Name</strong>. Use <strong>one row per FOS and product</strong>: each row sets the Team Leader, Product Manager, Manager, Telecaller and Finance of that product. A row without a product sets the FOS default. Rows are matched on <strong>Aprov Emp Id</strong> (the FOS employee ID). Blank cells keep the current value. Every person must be in Employee Master.</p>
                    <p class="small"><a href="{{ route('fos-mapping.index', ['download' => 'xlsx', 'layout' => 'upload']) }}"><i class="bi bi-download me-1"></i>Download all FOS in this format (Excel)</a></p>
                    <input type="file" name="file" class="form-control" accept=".xlsx,.csv" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i>Upload</button>
                </div>
            </form>
        </div>
    </div>
    @endcan

    <div class="card border-0 shadow-sm mb-4"><div class="card-body">
        <form method="GET" action="{{ route('fos-mapping.index') }}" class="row g-2">
            <div class="col-md-3"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="FOS name or ID"></div>
            <div class="col-md-2"><select name="branch_name" class="form-select"><option value="">All branches</option>@foreach($branches as $o)<option value="{{ $o }}" @selected(request('branch_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="finance_name" class="form-select"><option value="">All finances</option>@foreach($finances as $o)<option value="{{ $o }}" @selected(request('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-2"><select name="product" class="form-select"><option value="">All products</option>@foreach($products as $o)<option value="{{ $o }}" @selected(request('product') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="team_leader_name" class="form-select"><option value="">All team leaders</option>@foreach($teamLeaders as $o)<option value="{{ $o }}" @selected(request('team_leader_name') === $o)>{{ $o }}</option>@endforeach</select></div>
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
