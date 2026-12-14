@extends('layouts.app')

@php
    $rm = $responseMode ?? null;
    $rr = $rm === 'call' ? 'follow-ups.call-response' : ($rm === 'visit' ? 'follow-ups.visit-response' : 'follow-ups.feedback');
    $rTitle = $rm === 'call' ? 'Call Response' : ($rm === 'visit' ? 'Visit Response' : 'Follow-up Feedback Download');
@endphp
@section('title', $rTitle)
@section('page-heading', 'Follow-ups')

@section('content')
@php $canEdit = auth()->user()->can('followups.edit'); @endphp
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">{{ $rTitle }}</h4>
            <p class="text-muted mb-0">{{ ($visitOnly ?? false) ? ($rm === 'call' ? 'Phone call' : 'Field visit') . ' responses. Filter by dates, finance, product or Loan No, preview here, then download.' : 'Call / visit feedback. Choose a Loan No (or All), preview it here, then download as Excel.' }}</p>
        </div>
        <a href="{{ route('follow-ups.feedback.download', array_merge(request()->query(), ($visitOnly ?? false) ? ['mode' => $rm] : [])) }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download Excel</a>
    </div>

    @include('partials.flash')

    @if($visitOnly ?? false)
    <ul class="nav nav-tabs mb-3">
        @foreach(\App\Http\Controllers\FollowUpController::FEEDBACK_TABS as $key => [$label, $color])
            <li class="nav-item">
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route($rr, array_filter(['tab' => $key, 'from' => request('from'), 'to' => request('to'), 'finance_name' => request('finance_name'), 'product' => request('product'), 'loan_no' => request('loan_no')])) }}">
                    {{ $label }} <span class="badge bg-{{ $color }}{{ $color === 'warning' || $color === 'info' ? ' text-dark' : '' }}">{{ $tabCounts[$key] ?? 0 }}</span>
                </a>
            </li>
        @endforeach
    </ul>
    @endif

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route($rr) }}" class="row g-2 align-items-end">
                @if($visitOnly ?? false)<input type="hidden" name="tab" value="{{ $tab }}">@endif
                @include('followups._date-filters')
                <div class="col-md-4"><label class="form-label small mb-1">Loan No</label>
                    <select name="loan_no" class="form-select"><option value="">All</option>
                        @foreach($loanNos as $l)<option value="{{ $l }}" @selected((string) request('loan_no') === (string) $l)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-search me-1"></i> Search</button>
                    <a href="{{ route($rr) }}" class="btn btn-light border">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Records</p><h4 class="fw-bold mb-0">{{ number_format($count) }}</h4></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size:.85rem;">
                <thead class="table-light"><tr>@foreach($columns as $h)<th class="{{ in_array($h, ['Action Amount', 'Total  EMI', 'Total EMI'], true) ? 'text-end' : '' }}">{{ $h }}</th>@endforeach
                    @if($canEdit)<th></th>@endif</tr></thead>
                <tbody>
                @forelse($rows as $i => $row)
                    @php $f = $items[$i] ?? null; @endphp
                    <tr>
                        @foreach($columns as $label => $h)
                            @php $v = $row[$label] ?? null; @endphp
                            <td @class(['text-end' => in_array($label, ['Action Amount', 'Total EMI'], true), 'fw-semibold' => $label === 'Loan No'])
                                @if($label === 'Remark') style="white-space:normal;min-width:260px" @endif>
                                @if($v === null || $v === '') - @elseif(in_array($label, ['Action Amount', 'Total EMI'], true)){{ number_format((float) $v, 2) }}@else{{ $v }}@endif
                            </td>
                        @endforeach
                        @if($canEdit)
                        <td class="text-end">
                            @if($f && $f->status !== 'cancelled')
                                <button type="button" class="btn btn-sm btn-light border cx-edit-btn"
                                        data-url="{{ route('follow-ups.response.update', $f) }}"
                                        data-loan="{{ $row['Loan No'] ?? '' }}" data-customer="{{ $row['Customer Name'] ?? '' }}"
                                        data-ptp="{{ $f->ptp_master_id }}" data-remarks="{{ $f->remarks }}"
                                        data-date="{{ $f->promise_date?->format('Y-m-d') }}" data-amount="{{ $f->promise_amount }}">
                                    <i class="bi bi-pencil-square"></i> Edit</button>
                            @endif
                        </td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) + ($canEdit ? 1 : 0) }}" class="text-center text-muted py-5">No follow-up feedback for the selected dates.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($paginator->hasPages())<div class="card-footer bg-white">{{ $paginator->links() }}</div>@endif
    </div>
</div>
@if($canEdit)@include('followups._edit-modal')@endif
@endsection
