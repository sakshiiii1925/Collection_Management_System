@extends('layouts.app')

@section('title', 'Pending for Approval')
@section('page-heading', 'Collection')

@section('content')
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Pending for Approval</h4>
            <p class="text-muted mb-0">Receipts waiting for verification. Approved receipts count towards the case balance.</p>
        </div>
        @include('collections._download-menu', ['status' => 'pending', 'label' => 'Download Pending Approval Sheet'])
    </div>

    @include('partials.flash')
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @include('collections._list-filters', ['action' => 'collections.pending'])

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3"><div class="cx-stat"><span class="ic bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></span><div><p class="lbl">Receipts pending</p><p class="val">{{ number_format($count) }}</p></div></div></div>
        <div class="col-6 col-md-3"><div class="cx-stat"><span class="ic bg-success-subtle text-success"><i class="bi bi-currency-rupee"></i></span><div><p class="lbl">Pending amount</p><p class="val">₹{{ number_format($total, 2) }}</p></div></div></div>
    </div>

    @can('collections.verify')
    <form method="POST" action="{{ route('collections.bulk-verify') }}" id="bulkForm">
        @csrf
        <input type="hidden" name="action" id="bulkAction" value="">
    @endcan
    <div class="card cx-table-card">
        @can('collections.verify')
        <div class="card-header cx-bar py-3 d-flex flex-wrap align-items-center gap-2">
            @include('collections._approve-fields')
            <button type="button" class="btn btn-success btn-sm" data-act="approve"><i class="bi bi-check-lg me-1"></i> Approve <span class="cx-n" data-count>0</span></button>
            <input type="text" name="remarks" id="bulkRemarks" class="form-control form-control-sm" style="max-width:260px" placeholder="Reason (needed to reject)">
            <button type="button" class="btn btn-outline-danger btn-sm" data-act="reject"><i class="bi bi-x-lg me-1"></i> Reject <span class="cx-n" data-count>0</span></button>
        </div>
        @endcan
        @php $moneyCols = ['Paid Amount', 'Total EMI', 'CBC', 'LPP', 'Other Amount', 'FC Amount', 'Settl. Amount', 'Re-Enter Amount', 'Loan Pos']; @endphp
        <div class="cx-scroll">
            <table class="table cx-table table-sm align-middle mb-0 text-nowrap" style="font-size:.85rem;">
                <thead><tr>
                    @can('collections.verify')<th style="width:36px"><input type="checkbox" id="checkAll" class="form-check-input"></th><th>Action</th>@endcan
                    @foreach($headings as $h)<th class="{{ in_array($h, $moneyCols, true) ? 'text-end' : '' }}">{{ $h }}</th>@endforeach
                </tr></thead>
                <tbody>
                @forelse($rows as $row)
                    <tr>
                        @can('collections.verify')
                        <td><input type="checkbox" name="receipt_ids[]" value="{{ $row['id'] }}" class="form-check-input row-check" data-loan="{{ $row['cells']['Loan No'] ?? '' }}" data-customer="{{ $row['cells']['Customer Name'] ?? '' }}" data-amount="{{ $row['cells']['Paid Amount'] ?? 0 }}"></td>
                        <td><button type="submit" form="one{{ $row['id'] }}" class="btn btn-sm btn-success py-0" title="Approve" data-loan="{{ $row['cells']['Loan No'] ?? '' }}" data-customer="{{ $row['cells']['Customer Name'] ?? '' }}" data-amount="{{ $row['cells']['Paid Amount'] ?? 0 }}"><i class="bi bi-check-lg"></i></button></td>
                        @endcan
                        @foreach($row['cells'] as $label => $v)
                            <td class="{{ in_array($label, $moneyCols, true) ? 'text-end' : '' }}">
                                @if($label === 'Loan No')<a href="{{ auth()->user()->can('collections.verify') ? route('collections.approval.show', $row['id']) : route('cases.show', $row['case_id']) }}" class="text-decoration-none fw-semibold" title="{{ auth()->user()->can('collections.verify') ? 'Open receipt approval page' : 'Open case' }}">{{ $v }}</a>
                                @elseif($label === 'Approval')<span class="cx-pill wait"><i class="bi bi-hourglass-split"></i>{{ $v }}</span>
                                @elseif($label === 'Loan Bucket' && $v !== null && $v !== '')<span class="cx-bkt">{{ $v }}</span>
                                @elseif($v === null || $v === '') -
                                @elseif(in_array($label, $moneyCols, true)){{ number_format((float) $v, 2) }}
                                @else{{ $v }}@endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($headings) + 2 }}" class="text-center text-muted py-5">No receipts are waiting for approval.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($receipts->hasPages())<div class="card-footer bg-white">{{ $receipts->links() }}</div>@endif
    </div>
    @can('collections.verify')
    </form>
    {{-- one-click approve forms (kept outside the bulk form: forms cannot nest) --}}
    @foreach($receipts as $r)
        <form method="POST" action="{{ route('collections.verify', $r) }}" id="one{{ $r->id }}" class="d-none">@csrf<input type="hidden" name="approved_by_name" value=""><input type="hidden" name="case_status" value=""></form>
    @endforeach

    @include('collections._approve-sync')
    @include('collections._confirm-modal')
    <script>cxApprovalScreen();</script>
    @endcan
</div>
@endsection
