@extends('layouts.app')

@php $isEdit = $branch->exists; @endphp

@section('title', $isEdit ? 'Edit Branch' : 'Add Branch')
@section('page-heading', 'Agency & Branch')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">{{ $isEdit ? 'Edit Branch' : 'Add Branch' }}</h4>
            <p class="text-muted mb-0">Branch details</p>
        </div>
        <a href="{{ route('branches.index') }}" class="btn btn-light border">Back</a>
    </div>

    @include('partials.flash')

    <form method="POST" action="{{ $isEdit ? route('branches.update', $branch) : route('branches.store') }}">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Agency <span class="text-danger">*</span></label>
                        <select name="agency_id" class="form-select" required>
                            <option value="">Select agency</option>
                            @foreach($agencies as $agency)
                                <option value="{{ $agency->id }}" @selected((string) old('agency_id', $branch->agency_id) === (string) $agency->id)>{{ $agency->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Branch Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $branch->name) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Branch Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" value="{{ old('code', $branch->code) }}" class="form-control text-uppercase" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Branch Manager</label>
                        <select name="branch_manager_id" class="form-select">
                            <option value="">-- None --</option>
                            @foreach($managers as $m)
                                <option value="{{ $m->id }}" @selected((string) old('branch_manager_id', $branch->branch_manager_id) === (string) $m->id)>
                                    {{ $m->name_as_per_aadhaar }} ({{ $m->employee_id }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Mobile (10 digits)</label>
                        <input type="text" name="mobile" value="{{ old('mobile', $branch->mobile) }}" class="form-control" maxlength="10">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email', $branch->email) }}" class="form-control">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Address</label>
                        <textarea name="address" rows="2" class="form-control">{{ old('address', $branch->address) }}</textarea>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">City</label>
                        <input type="text" name="city" value="{{ old('city', $branch->city) }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">State</label>
                        <input type="text" name="state" value="{{ old('state', $branch->state) }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Pincode</label>
                        <input type="text" name="pincode" value="{{ old('pincode', $branch->pincode) }}" class="form-control" maxlength="6">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="active" @selected(old('status', $branch->status) === 'active')>Active</option>
                            <option value="inactive" @selected(old('status', $branch->status) === 'inactive')>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white text-end">
                <a href="{{ route('branches.index') }}" class="btn btn-light border me-2">Cancel</a>
                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Update Branch' : 'Save Branch' }}</button>
            </div>
        </div>
    </form>
</div>
@endsection
