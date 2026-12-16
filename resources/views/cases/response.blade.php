@extends('layouts.app')

@section('title', 'Customer Response · ' . $case->case_no)
@section('page-heading', 'Customer Response')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">{{ $case->customer_name }} · {{ $case->loan_account_no ?: $case->case_no }}</h4>
            <p class="text-muted mb-0">
                {{ $case->finance_name ?: '-' }} · {{ $case->product ?: '-' }} · {{ $case->bucket ?: '-' }} / {{ $case->dpd }} DPD ·
                Total due ₹{{ number_format($case->outstanding_amount, 2) }}
                @if($case->mobile) · {{ $case->mobile }}@endif
            </p>
            @if($case->address)<p class="text-muted small mb-0">{{ $case->address }} {{ $case->city }} {{ $case->pincode }}</p>@endif
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('cases.show', $case) }}" class="btn btn-light border">Open full case</a>
            <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('tco.responses') }}" class="btn btn-light border">Back</a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3"><div class="content-card"><p class="text-muted mb-1">EMI Amount</p><h4 class="fw-bold mb-0">{{ $case->emi_amount !== null ? '₹' . number_format($case->emi_amount, 2) : '-' }}</h4></div></div>
    </div>

    @include('partials.flash')
    @unless($canRespond)
        <div class="alert alert-info small">Only the TCO / FOS this case is allocated to can add a response. You can see the history below.</div>
    @endunless
    @include('cases._customer-response')
</div>
@endsection
