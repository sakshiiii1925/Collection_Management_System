@extends('layouts.app')

@php $isEdit = $agency->exists; @endphp

@section('title', $isEdit ? 'Edit Agency' : 'Add Agency')
@section('page-heading', 'Agency & Branch')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1">{{ $isEdit ? 'Edit Agency' : 'Add Agency' }}</h4>
            <p class="text-muted mb-0">Agency details</p>
        </div>
        <a href="{{ route('agencies.index') }}" class="btn btn-light border">Back</a>
    </div>

    @include('partials.flash')

    <form method="POST" action="{{ $isEdit ? route('agencies.update', $agency) : route('agencies.store') }}">
        @csrf
        @if($isEdit) @method('PUT') @endif

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Agency Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $agency->name) }}" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Agency Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" value="{{ old('code', $agency->code) }}" class="form-control text-uppercase" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="active" @selected(old('status', $agency->status) === 'active')>Active</option>
                            <option value="inactive" @selected(old('status', $agency->status) === 'inactive')>Inactive</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Owner Name</label>
                        <input type="text" name="owner_name" value="{{ old('owner_name', $agency->owner_name) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Mobile (10 digits)</label>
                        <input type="text" name="mobile" value="{{ old('mobile', $agency->mobile) }}" class="form-control" maxlength="10">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" value="{{ old('email', $agency->email) }}" class="form-control">
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">GST Number</label>
                        <input type="text" name="gst_number" value="{{ old('gst_number', $agency->gst_number) }}" class="form-control text-uppercase">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">PAN Number</label>
                        <input type="text" name="pan_number" value="{{ old('pan_number', $agency->pan_number) }}" class="form-control text-uppercase">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Address</label>
                        <textarea name="address" rows="2" class="form-control">{{ old('address', $agency->address) }}</textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">City</label>
                        <input type="text" name="city" value="{{ old('city', $agency->city) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">State</label>
                        <input type="text" name="state" value="{{ old('state', $agency->state) }}" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Pincode</label>
                        <input type="text" name="pincode" value="{{ old('pincode', $agency->pincode) }}" class="form-control" maxlength="6">
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white text-end">
                <a href="{{ route('agencies.index') }}" class="btn btn-light border me-2">Cancel</a>
                <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Update Agency' : 'Save Agency' }}</button>
            </div>
        </div>
    </form>
</div>
@endsection
