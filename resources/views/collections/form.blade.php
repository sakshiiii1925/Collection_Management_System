@extends('layouts.app')

@section('title', 'Record Collection')
@section('page-heading', 'Collection')

@section('content')
<div class="container-fluid">
    <div class="mb-4"><h4 class="fw-bold mb-1">Record Collection</h4>
        <p class="text-muted mb-0">Receipts are verified by a manager before they count towards the case balance.</p></div>

    @include('partials.flash')

    <form method="POST" action="{{ route('collections.store') }}" class="card border-0 shadow-sm">
        @csrf
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Case <span class="text-danger">*</span></label>
                    @if($selectedCase)
                        <input type="hidden" name="case_id" value="{{ $selectedCase->id }}">
                        <input type="text" class="form-control" value="{{ $selectedCase->case_no }} · {{ $selectedCase->customer_name }} (balance ₹{{ number_format($balance, 2) }})" disabled>
                    @else
                        <select name="case_id" class="form-select" required>
                            <option value="">-- Select case --</option>
                            @foreach($cases as $c)<option value="{{ $c->id }}" @selected((string) old('case_id') === (string) $c->id)>{{ $c->case_no }} · {{ $c->customer_name }}</option>@endforeach
                        </select>
                    @endif
                </div>
                <div class="col-md-3">
                    <label class="form-label">Amount (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Collected on <span class="text-danger">*</span></label>
                    <input type="date" name="collected_on" max="{{ date('Y-m-d') }}" value="{{ old('collected_on', date('Y-m-d')) }}" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Payment mode <span class="text-danger">*</span></label>
                    <select name="mode" class="form-select" required>
                        @foreach(\App\Models\CollectionReceipt::MODES as $k => $l)<option value="{{ $k }}" @selected(old('mode', 'cash') === $k)>{{ $l }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Reference / Cheque / UTR</label>
                    <input type="text" name="reference_no" value="{{ old('reference_no') }}" class="form-control">
                    <div class="form-text">Required for non-cash payments.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Collected by</label>
                    <select name="collected_by" class="form-select">
                        <option value="">-- Me / not applicable --</option>
                        @foreach($staff as $s)<option value="{{ $s->id }}" @selected((string) old('collected_by', $myEmployeeId) === (string) $s->id)>{{ $s->name_as_per_aadhaar }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Remarks</label>
                    <input type="text" name="remarks" value="{{ old('remarks') }}" class="form-control">
                </div>
            </div>
        </div>
        <div class="card-footer bg-white d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save</button>
            <a href="{{ $selectedCase ? route('cases.show', $selectedCase) : route('collections.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</div>
@endsection
