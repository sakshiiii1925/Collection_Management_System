@extends('layouts.app')

@section('title', 'Collection Approval')
@section('page-heading', 'Collection')

@section('content')
<div class="container-fluid">
    <div class="cx-head d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Collection Approval</h4>
            <p class="text-muted mb-0">Cases waiting for approval. Click a Loan No to open its receipt approval page.</p>
        </div>
    </div>

    @include('partials.flash')
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    <form method="POST" action="{{ route('collections.bulk-verify') }}" id="bulkForm">
        @csrf
        <input type="hidden" name="action" id="bulkAction" value="">
        <div class="card cx-table-card">
            <div class="card-header cx-bar py-3 d-flex flex-wrap align-items-center gap-2">
                @include('collections._approve-fields')
                <button type="button" class="btn btn-success btn-sm" data-act="approve"><i class="bi bi-check-lg me-1"></i> Approve <span class="cx-n" data-count>0</span></button>
                <input type="text" name="remarks" id="bulkRemarks" class="form-control form-control-sm" style="max-width:260px" placeholder="Reason (needed to reject)">
                <button type="button" class="btn btn-outline-danger btn-sm" data-act="reject"><i class="bi bi-x-lg me-1"></i> Reject <span class="cx-n" data-count>0</span></button>
                <span class="text-muted small ms-auto">Only pending receipts can be selected.</span>
            </div>
            <div class="cx-scroll">
                <table class="table cx-table table-sm align-middle mb-0 text-nowrap" style="font-size:.82rem;">
                    <thead><tr>
                        <th style="width:36px"><input type="checkbox" id="checkAll" class="form-check-input"></th>
                        @foreach($headings as $h)<th>{{ $h }}</th>@endforeach
                    </tr></thead>
                    <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>@if($row['pending'])<input type="checkbox" name="receipt_ids[]" value="{{ $row['id'] }}" class="form-check-input row-check" data-loan="{{ $row['cells']['Loan No'] ?? '' }}" data-customer="{{ $row['cells']['Customer Name'] ?? '' }}" data-amount="{{ $row['cells']['Paid Amount'] ?? 0 }}">@endif</td>
                            @foreach($row['cells'] as $label => $v)
                                @php $money = in_array($label, ['Paid Amount','Total EMI','CBC','LPP','Other Amonut','Other Amount','FC Amount','Settl. Amount','Re-Enter Amount','Loan Reenter Amount','Loan Pos'], true); @endphp
                                <td @class(['text-end' => $money, 'fw-semibold' => $label === 'Loan No'])>
                                    @if($label === 'Approval')
                                        <span class="cx-pill {{ ['Approved' => 'ok', 'Pending' => 'wait', 'Rejected' => 'no'][$v] ?? 'wait' }}"><i class="bi bi-{{ ['Approved' => 'check-circle-fill', 'Pending' => 'hourglass-split', 'Rejected' => 'x-circle-fill'][$v] ?? 'dot' }}"></i>{{ $v }}</span>
                                    @elseif($label === 'Case Status' && $v)
                                        @include('partials.case-status', ['status' => array_search($v, \App\Models\CollectionCase::STATUSES) ?: $v])
                                    @elseif($label === 'Loan Bucket' && $v !== null && $v !== '')
                                        <span class="cx-bkt">{{ $v }}</span>
                                    @elseif($label === 'Approved By' && $v)
                                        <span class="cx-who"><span class="av">{{ strtoupper(mb_substr($v, 0, 1)) }}</span>{{ $v }}</span>
                                    @elseif($label === 'Loan No' && $v)
                                        <a href="{{ route('collections.approval.show', $row['id']) }}" class="text-decoration-none" title="Open approval page">{{ $v }}</a>
                                    @elseif($v === null || $v === '') - @elseif($money){{ number_format((float) $v, 2) }}@else{{ $v }}@endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($headings) + 1 }}" class="text-center text-muted py-5">No receipts match.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($paginator->hasPages())<div class="card-footer bg-white">{{ $paginator->links() }}</div>@endif
        </div>
    </form>
    @include('collections._confirm-modal')
    <script>cxApprovalScreen();</script>
</div>
@endsection
