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
<<<<<<< HEAD
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a href="{{ asset('assets/templates/employee_upload_template.xlsx') }}" class="btn btn-outline-primary"><i class="bi bi-file-earmark-excel me-1"></i> Download Excel Template (.xlsx)</a>
            <a href="{{ route('employees.import.template') }}" class="btn btn-outline-secondary"><i class="bi bi-download me-1"></i> Download CSV Template</a>
        </div>
        <div class="alert alert-secondary">
            <strong>Columns:</strong> Emp Id*, Emp Type, Name*, Join Date, Birth Date, Gender, Mobile No, Aadhar No, PF Uan, Esic No, Bank Account No, IFSC Code, Pan No, Area, Permanent Mobile No, Policy No, Policy Startdate, Policy Enddate, Status, Branch, Finance, and optional Email, Designation, Department, Create Login, Role. <span class="text-muted">(* required)</span><br>
            <small><strong>Emp Type</strong> must be one of <code>BOS</code>, <code>FOS</code>, <code>TCO</code> or <code>TLD</code>. <strong>Status</strong> accepts ONROLL / Active or OFFROLL / Inactive. Dates as dd-mm-yyyy or mm-dd-yyyy (detected per file; real Excel date cells always work). Keep ID, mobile, Aadhaar and account columns formatted as Text in Excel. Rows with a problem are skipped and listed after the upload.</small>
        </div>
        <div class="alert alert-info"><strong>Login columns:</strong> Set <code>Create Login</code> to <code>yes</code> and enter a valid <code>Email</code> and <code>Role</code> to create login accounts during upload. Set it to <code>no</code> (or leave blank) to import the employee without login. Temporary passwords are generated automatically and can be downloaded once after import.</div>
=======
        <a href="{{ route('employees.import.template') }}" class="btn btn-outline-primary mb-3"><i class="bi bi-download me-1"></i> Download Excel Template (CSV)</a>
        <div class="alert alert-info"><strong>Login columns:</strong> Set <code>create_login</code> to <code>yes</code> and enter a valid <code>role</code> to create login accounts during upload. Set it to <code>no</code> to import the employee without login. Temporary passwords are generated automatically and can be downloaded once after import.</div>
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
        <form method="POST" action="{{ route('employees.import.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="mb-3"><label class="form-label fw-semibold">Employee Excel / CSV File</label><input type="file" name="employee_file" class="form-control" accept=".csv,.txt,.xlsx" required><small class="text-muted">Supported: .xlsx, .csv. Maximum size: 10 MB.</small></div>
            <button class="btn btn-primary" type="submit"><i class="bi bi-cloud-upload me-1"></i> Upload Employee List</button>
        </form>
        <hr><h6 class="fw-bold">Available Roles</h6><div class="d-flex flex-wrap gap-2">@foreach($roles as $role)<span class="badge bg-light text-dark border">{{ $role->name }}</span>@endforeach</div>
    </div></div>
</div>
<<<<<<< HEAD
@endsection
=======
@endsection
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
