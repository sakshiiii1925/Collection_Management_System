@extends('layouts.app')

@section('title', 'Receipt Approval')
@section('page-heading', 'Collection')

@section('content')
<div class="container-fluid">
    @include('collections._ui')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Receipt Approval</h4>
            <p class="text-muted mb-0">{{ $fields['Loan No'] ?? '-' }} &middot; {{ $fields['Customer Name'] ?? '-' }}</p>
        </div>
        <a href="{{ route('collections.approval') }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> Back to Collection Approval</a>
    </div>

    @include('partials.flash')
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <div class="content-card mb-4">
        <div class="row g-3">
            @foreach($fields as $label => $v)
                @php
                    $money = in_array($label, ['Total EMI', 'CBC', 'LPP', 'Other Amount', 'FC Amount', 'Paid Amount', 'Re-Enter Amount'], true);
                @endphp
                <div class="col-6 col-md-4 col-lg-3">
                    <div class="text-muted small">{{ $labels[$label] ?? $label }}</div>
                    <div class="fw-semibold">
                        @if($v === null || $v === '') - @elseif($money){{ number_format((float) $v, 2) }}@else{{ $v }}@endif
                    </div>
                </div>
            @endforeach

            <div class="col-6 col-md-4 col-lg-3">
                <div class="text-muted small">Approval</div>
                <div><span class="cx-pill {{ ['Approved' => 'ok', 'Pending' => 'wait', 'Rejected' => 'no'][$approval] ?? 'wait' }}">{{ $approval }}</span></div>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="text-muted small">Case Status</div>
                <div>@if($caseStatus)@include('partials.case-status', ['status' => $caseStatus])@else - @endif</div>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="text-muted small">Remark</div>
                <div class="fw-semibold">{{ $remark ?: '-' }}</div>
            </div>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="text-muted small">Approved By</div>
                <div class="fw-semibold">
                    @if($approvedBy){{ $approvedBy }}@if($approvedAt) <span class="text-muted small">({{ $approvedAt->format('d-m-Y H:i') }})</span>@endif @else - @endif
                </div>
            </div>
        </div>
    </div>

    @if($receipt->status === 'pending')
        <div class="content-card">
            <h6 class="fw-bold mb-3">Approve or reject this receipt</h6>
            <div class="row g-3 align-items-end">
                <div class="col-lg-7">
                    <form method="POST" action="{{ route('collections.verify', $receipt) }}" class="d-flex flex-wrap gap-2 align-items-center">
                        @csrf
                        @include('collections._approve-fields')
                        <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Approve</button>
                    </form>
                </div>
                <div class="col-lg-5">
                    <form method="POST" action="{{ route('collections.reject', $receipt) }}" class="d-flex flex-wrap gap-2 align-items-center">
                        @csrf
                        <input type="text" name="remarks" class="form-control form-control-sm" style="max-width:240px" placeholder="Reason (needed to reject)" required maxlength="255">
                        <button type="submit" class="btn btn-outline-danger"><i class="bi bi-x-lg me-1"></i> Reject</button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection
