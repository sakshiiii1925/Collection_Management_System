@extends('layouts.app')
@section('title', 'Role Permissions')
@section('page-heading', 'Role Permissions')
@section('content')
<div class="container-fluid">
    <div class="mb-4"><h4 class="fw-bold mb-1">Role & Permission Management</h4><p class="text-muted mb-0">Only permissions you already hold can be granted to another role.</p></div>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
    @foreach($roles as $role)
        @if($role->name !== 'Super Admin' || auth()->user()->hasRole('Super Admin'))
        <div class="card border-0 shadow-sm mb-3"><div class="card-header bg-white py-3"><strong>{{ $role->name }}</strong><span class="text-muted small ms-2">{{ $role->permissions->count() }} permissions</span></div><div class="card-body">
            <form method="POST" action="{{ route('role-permissions.update', $role) }}">@csrf @method('PUT')
                <div class="row g-2">
                    @foreach($assignable as $permission)
                    <div class="col-md-4 col-lg-3"><label class="form-check"><input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked($role->hasPermissionTo($permission->name))><span class="form-check-label">{{ $permission->name }}</span></label></div>
                    @endforeach
                </div>
                <button class="btn btn-primary btn-sm mt-3">Save {{ $role->name }} Permissions</button>
            </form>
        </div></div>
        @endif
    @endforeach
</div>
@endsection
