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
            <hr class="my-4">
            <h6 class="fw-bold mb-3">Collection details <span class="text-muted fw-normal small">(optional – shown on the Daily Collection List)</span></h6>
            <div class="row g-3">
                <div class="col-md-3"><label class="form-label">Collection Mode</label>
                    <select name="collection_mode" class="form-select"><option value="">-- Select --</option>
                        @foreach(\App\Models\CollectionReceipt::COLLECTION_MODES as $k => $lb)<option value="{{ $k }}" @selected(old('collection_mode') === $k)>{{ $lb }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label">Online Mode</label>
                    <select name="online_mode" class="form-select"><option value="">-- Select --</option>
                        @foreach(\App\Models\CollectionReceipt::ONLINE_MODES as $k => $lb)<option value="{{ $k }}" @selected(old('online_mode') === $k)>{{ $lb }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label">Receipt Type</label>
                    <select name="receipt_type" class="form-select"><option value="">-- Select --</option>
                        @foreach(\App\Models\CollectionReceipt::RECEIPT_TYPES as $k => $lb)<option value="{{ $k }}" @selected(old('receipt_type') === $k)>{{ $lb }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label">No Emi</label>
                    <input type="number" min="0" max="999" name="no_of_emi" value="{{ old('no_of_emi') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Payee Type</label>
                    <select name="payee_type" class="form-select"><option value="">-- Select --</option>
                        @foreach(\App\Models\CollectionReceipt::PAYEE_TYPES as $k => $lb)<option value="{{ $k }}" @selected(old('payee_type') === $k)>{{ $lb }}</option>@endforeach</select></div>
            </div>

            <h6 class="fw-bold mt-4 mb-3">Amount break-up (₹)</h6>
            <div class="row g-3">
                <div class="col-md-3"><label class="form-label">Total EMI</label>
                    <input type="number" step="0.01" min="0" name="total_emi" value="{{ old('total_emi') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">CBC</label>
                    <input type="number" step="0.01" min="0" name="cbc_amount" value="{{ old('cbc_amount') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">LPP</label>
                    <input type="number" step="0.01" min="0" name="lpp_amount" value="{{ old('lpp_amount') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Other Amount</label>
                    <input type="number" step="0.01" min="0" name="other_amount" value="{{ old('other_amount') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">FC Amount</label>
                    <input type="number" step="0.01" min="0" name="fc_amount" value="{{ old('fc_amount') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Settlement Amount</label>
                    <input type="number" step="0.01" min="0" name="settlement_amount" value="{{ old('settlement_amount') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Loan Reenter Amount</label>
                    <input type="number" step="0.01" min="0" name="loan_reenter_amount" value="{{ old('loan_reenter_amount') }}" class="form-control"></div>
            </div>

            <h6 class="fw-bold mt-4 mb-3">Cheque / DD / Transfer</h6>
            <div class="row g-3">
                <div class="col-md-3"><label class="form-label">Cheque/DD/TR Date</label>
                    <input type="date" name="cheque_date" value="{{ old('cheque_date') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Cheque/DD No</label>
                    <input type="text" name="cheque_no" value="{{ old('cheque_no') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Cheque DD MICR No</label>
                    <input type="text" name="micr_no" value="{{ old('micr_no') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Bank Name</label>
                    <input type="text" name="bank_name" value="{{ old('bank_name') }}" class="form-control"></div>
            </div>

            <h6 class="fw-bold mt-4 mb-3">Repo / Vehicle</h6>
            <div class="row g-3">
                <div class="col-md-3"><label class="form-label">Repo Date</label>
                    <input type="date" name="repo_date" value="{{ old('repo_date') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Repo Kit No</label>
                    <input type="text" name="repo_kit_no" value="{{ old('repo_kit_no') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Parking Date</label>
                    <input type="date" name="parking_date" value="{{ old('parking_date') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Yard Name</label>
                    <input type="text" name="yard_name" value="{{ old('yard_name') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Vehicle Model</label>
                    <input type="text" name="vehicle_model" value="{{ old('vehicle_model') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Vehicle Reg No</label>
                    <input type="text" name="vehicle_reg_no" value="{{ old('vehicle_reg_no') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Vehicle Engine No</label>
                    <input type="text" name="vehicle_engine_no" value="{{ old('vehicle_engine_no') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Chassis No</label>
                    <input type="text" name="chassis_no" value="{{ old('chassis_no') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Repo Col Type</label>
                    <input type="text" name="repo_col_type" value="{{ old('repo_col_type') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Repo Team</label>
                    <input type="text" name="repo_team" value="{{ old('repo_team') }}" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Vehicle Handover</label>
                    <select name="vehicle_handover" class="form-select"><option value="">-- Select --</option>
                        <option value="1" @selected(old('vehicle_handover') === '1')>Yes</option><option value="0" @selected(old('vehicle_handover') === '0')>No</option></select></div>
            </div>
        </div>
        <div class="card-footer bg-white d-flex gap-2">
            <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save</button>
            <a href="{{ $selectedCase ? route('cases.show', $selectedCase) : route('collections.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</div>
@endsection
