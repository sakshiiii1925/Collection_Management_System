@extends('layouts.app')

@section('title', $case->exists ? 'Edit Case' : 'Add Case')
@section('page-heading', 'Cases')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">{{ $case->exists ? 'Edit Case ' . $case->case_no : 'Add Case' }}</h4>
    </div>

    @include('partials.flash')

    <form method="POST" action="{{ $case->exists ? route('cases.update', $case) : route('cases.store') }}" class="card border-0 shadow-sm">
        @csrf
        @if($case->exists) @method('PUT') @endif
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Case No</label>
                    <input type="text" name="case_no" value="{{ old('case_no', $case->case_no) }}" class="form-control" placeholder="Auto-generated if blank">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Branch</label>
                    <select name="branch_id" class="form-select">
                        <option value="">-- None --</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected((string) old('branch_id', $case->branch_id) === (string) $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Status <span class="text-danger">*</span></label>
                    <select name="status" class="form-select" required>
                        @foreach(\App\Models\CollectionCase::STATUSES as $k => $label)
                            <option value="{{ $k }}" @selected(old('status', $case->status) === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Customer Name <span class="text-danger">*</span></label>
                    <input type="text" name="customer_name" value="{{ old('customer_name', $case->customer_name) }}" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Mobile</label>
                    <input type="text" name="mobile" value="{{ old('mobile', $case->mobile) }}" class="form-control" maxlength="10">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Alternate Mobile</label>
                    <input type="text" name="alternate_mobile" value="{{ old('alternate_mobile', $case->alternate_mobile) }}" class="form-control" maxlength="10">
                </div>

                <div class="col-md-4">
                    <label class="form-label">Finance / Client</label>
                    <input type="text" name="finance_name" list="finances" value="{{ old('finance_name', $case->finance_name) }}" class="form-control">
                    <datalist id="finances">
                        @foreach(\App\Models\EmployeeOfficeDetail::FINANCES as $f)<option value="{{ $f }}">@endforeach
                    </datalist>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Product</label>
                    <input type="text" name="product" value="{{ old('product', $case->product) }}" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Loan Account No</label>
                    <input type="text" name="loan_account_no" value="{{ old('loan_account_no', $case->loan_account_no) }}" class="form-control">
                </div>

                <div class="col-md-3">
                    <label class="form-label">Total Due Amount (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0" name="outstanding_amount" value="{{ old('outstanding_amount', $case->outstanding_amount) }}" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">EMI Amount (₹)</label>
                    <input type="number" step="0.01" min="0" name="emi_amount" value="{{ old('emi_amount', $case->emi_amount) }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">DPD (days past due) <span class="text-danger">*</span></label>
                    <input type="number" min="0" name="dpd" value="{{ old('dpd', $case->dpd) }}" class="form-control" required>
                    <div class="form-text">Bucket is set automatically from DPD (1 = 0-30, 2 = 31-60, 3 = 61-90 ... 12 = 330+, 30 days per bucket; X, MATURE and WOFF come from the allocation file).</div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Address</label>
                    <textarea name="address" rows="2" class="form-control">{{ old('address', $case->address) }}</textarea>
                </div>
                <div class="col-md-3">
                    <label class="form-label">City</label>
                    <input type="text" name="city" value="{{ old('city', $case->city) }}" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Pincode</label>
                    <input type="text" name="pincode" value="{{ old('pincode', $case->pincode) }}" class="form-control" maxlength="6">
                </div>
            </div>
        </div>
        <div class="card-footer bg-white d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save</button>
            <a href="{{ $case->exists ? route('cases.show', $case) : route('allocations.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</div>
@endsection
