@extends('layouts.app')

@section('title', 'Receipt Approval')
@section('page-heading', 'Collection')

@section('content')
@php
    $open = $receipt->status === 'pending';
    $editable = in_array($receipt->status, ['pending', 'verified'], true);
    $approval = ['verified' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected'][$receipt->status] ?? ucfirst((string) $receipt->status);
    $amounts = [
        'total_emi' => 'Total EMI Collection', 'cbc_amount' => 'CBC', 'lpp_amount' => 'LPP', 'other_amount' => 'Other Amount',
        'fc_amount' => 'Force Close Amount', 'settlement_amount' => 'Settlement Amount', 'amount' => 'Total Paid Amount',
    ];
    $trNo = old('cheque_no', $receipt->cheque_no ?: $receipt->reference_no);
    $trDate = old('cheque_date', $receipt->cheque_date ? strtoupper($receipt->cheque_date->format('d-M-Y')) : '');
    $bucket = old('approved_bucket', $receipt->approved_bucket ?: $case?->bucket);
    // preselected: the current status; for a receipt still pending, the status it leads to once approved
    $caseStatus = old('case_status') ?? ($case
        ? ($open && (! $case->allocation_date || $receipt->collected_on >= $case->allocation_date) ? $case->resolutionStatus((float) $receipt->amount) : $case->status)
        : null);
    $approvedBy = old('approved_by_name', $receipt->approved_by_name ?: ($open ? auth()->user()->name : $receipt->verifier?->name));
@endphp
<div class="container-fluid">
    @include('collections._ui')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Receipt Approval</h4>
            <p class="text-muted mb-0">{{ $receipt->receipt_no }} &middot; Approval:
                <span class="cx-pill {{ ['Approved' => 'ok', 'Pending' => 'wait', 'Rejected' => 'no'][$approval] ?? 'wait' }}">{{ $approval }}</span>
                @if($receipt->verified_at)<span class="small">on {{ $receipt->verified_at->format('d-m-Y H:i') }}</span>@endif
            </p>
        </div>
        <a href="{{ route($open ? 'collections.pending' : 'collections.approval') }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> Back to {{ $open ? 'Pending for Approval' : 'Collection Approval' }}</a>
    </div>

    @include('partials.flash')
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('collections.approval.save', $receipt) }}" class="content-card">
        @csrf
        <fieldset @disabled(! $editable)>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small text-muted">Loan No</label>
                    <input class="form-control" value="{{ $case?->loan_account_no ?: $case?->case_no }}" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-muted">Customer Name</label>
                    <input class="form-control" value="{{ $case?->customer_name }}" readonly>
                </div>

                @foreach($amounts as $name => $label)
                    <div class="col-6 col-md-3">
                        <label class="form-label small text-muted" for="{{ $name }}">{{ $label }}</label>
                        <input type="number" step="0.01" min="0" id="{{ $name }}" name="{{ $name }}" class="form-control" value="{{ old($name, $name === 'amount' && $receipt->amount !== null ? $receipt->amount + 0 : $receipt->$name) }}" @required($name === 'amount')>
                    </div>
                @endforeach
                <div class="col-6 col-md-3">
                    <label class="form-label small text-muted" for="loan_reenter_amount">Re-Enter Amount</label>
                    {{-- left blank while editable so the approver types the amount again --}}
                    <input type="number" step="0.01" min="0" id="loan_reenter_amount" name="loan_reenter_amount" class="form-control" autocomplete="off" required
                           value="{{ old('loan_reenter_amount', $editable ? '' : $receipt->loan_reenter_amount) }}">
                </div>

                <div class="col-md-3">
                    <label class="form-label small text-muted" for="mode">Payment Mode</label>
                    <select id="mode" name="mode" class="form-select">
                        @foreach(\App\Models\CollectionReceipt::MODES as $k => $label)<option value="{{ $k }}" @selected(old('mode', $receipt->mode) === $k)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted" for="cheque_no">Cheque/DD/TR No</label>
                    <input id="cheque_no" name="cheque_no" class="form-control" maxlength="40" value="{{ $trNo }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted" for="cheque_date">Cheque/DD/TR Date</label>
                    <input id="cheque_date" name="cheque_date" class="form-control" placeholder="DD-MON-YYYY" maxlength="11" value="{{ $trDate }}">
                    <div class="form-text">Expected format: DD-MON-YYYY</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted" for="micr_no">Cheque/DD MICR No</label>
                    <input id="micr_no" name="micr_no" class="form-control" maxlength="40" value="{{ old('micr_no', $receipt->micr_no) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted" for="bank_name">Cheque/DD Bank Name</label>
                    <input id="bank_name" name="bank_name" class="form-control" maxlength="120" value="{{ old('bank_name', $receipt->bank_name) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted" for="approved_bucket">Bucket Approval</label>
                    <select id="approved_bucket" name="approved_bucket" class="form-select">
                        <option value="">-</option>
                        @foreach(\App\Models\CollectionCase::BUCKETS as $b)<option value="{{ $b }}" @selected((string) $bucket === $b)>{{ $b }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted" for="case_status">Case Status</label>
                    <select id="case_status" name="case_status" class="form-select">
                        @foreach(\App\Models\CollectionCase::STATUSES as $key => $label)
                            <option value="{{ $key }}" @selected($caseStatus === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label small text-muted" for="remarks">Remarks</label>
                    <input id="remarks" name="remarks" class="form-control" maxlength="255" value="{{ old('remarks', $receipt->remarks) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small text-muted" for="approved_by_name">Approved By</label>
                    <input id="approved_by_name" name="approved_by_name" class="form-control" maxlength="120" value="{{ $approvedBy }}" required>
                </div>
            </div>

            @if($receipt->status === 'verified')
                <div class="mt-4"><button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Save changes</button></div>
            @elseif($open)
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Approve</button>
                    <button type="submit" class="btn btn-outline-danger" formaction="{{ route('collections.reject', $receipt) }}" formnovalidate><i class="bi bi-x-lg me-1"></i> Reject</button>
                    <span class="text-muted small align-self-center">To reject, write the reason in Remarks.</span>
                </div>
            @endif
        </fieldset>
    </form>
</div>
@endsection
