@extends('layouts.app')
@section('title', 'Create Employee Login')
@section('page-heading', 'Create Employee Login')
@section('content')
<div class="container-fluid"><div class="card border-0 shadow-sm"><div class="card-body p-4">
    <h4 class="fw-bold">Create Login Account</h4>
    <p class="text-muted">{{ $employee->employee_id }} — {{ $employee->name_as_per_aadhaar }}</p>
    <form method="POST" action="{{ route('employees.login.store', $employee) }}">@csrf
        <div class="mb-3"><label class="form-label">Login Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $employee->email) }}" required><small class="text-muted">The login email must match the email stored in Employee Master.</small>@error('email')<div class="text-danger">{{ $message }}</div>@enderror</div>
        <div class="mb-3"><label class="form-label">Assign Role</label><select name="role" class="form-select" required><option value="">Select role</option>@foreach($roles as $role)@if($role->name !== 'Super Admin' || auth()->user()->hasRole('Super Admin'))<option value="{{ $role->name }}" @selected(old('role')===$role->name)>{{ $role->name }}</option>@endif @endforeach</select>@error('role')<div class="text-danger">{{ $message }}</div>@enderror</div>
        <div class="alert alert-warning">A secure temporary password will be generated automatically and displayed only once after account creation.</div>
        <button class="btn btn-primary">Create Login Account</button> <a href="{{ route('employees.show', $employee) }}" class="btn btn-light border">Cancel</a>
    </form>
</div></div></div>
@endsection
