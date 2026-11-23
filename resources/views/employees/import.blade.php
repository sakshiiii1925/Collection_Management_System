@extends('layouts.app')
@section('title', 'Import Employees')
@section('page-heading', 'Employee List Upload')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div><h4 class="fw-bold mb-1">Upload Employee List</h4><p class="text-muted mb-0">Import up to 500 employee records from CSV or Excel (.xlsx).</p></div>
        <a href="{{ route('employees.index') }}" class="btn btn-light border">Back to Employee Master</a>
    </div>
    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    <div class="card border-0 shadow-sm"><div class="card-body p-4">
        <a href="{{ route('employees.import.template') }}" class="btn btn-outline-primary mb-3"><i class="bi bi-download me-1"></i> Download Excel Template (CSV)</a>
        <div class="alert alert-info"><strong>Login columns:</strong> Set <code>create_login</code> to <code>yes</code> and enter a valid <code>role</code> to create login accounts during upload. Set it to <code>no</code> to import the employee without login. Temporary passwords are generated automatically and can be downloaded once after import.</div>
        <form method="POST" action="{{ route('employees.import.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="mb-3"><label class="form-label fw-semibold">Employee Excel / CSV File</label><input type="file" name="employee_file" class="form-control" accept=".csv,.txt,.xlsx" required><small class="text-muted">Supported: .xlsx, .csv. Maximum size: 10 MB.</small></div>
            <button class="btn btn-primary" type="submit"><i class="bi bi-cloud-upload me-1"></i> Upload Employee List</button>
        </form>
        <hr><h6 class="fw-bold">Available Roles</h6><div class="d-flex flex-wrap gap-2">@foreach($roles as $role)<span class="badge bg-light text-dark border">{{ $role->name }}</span>@endforeach</div>
    </div></div>
</div>
@endsection
