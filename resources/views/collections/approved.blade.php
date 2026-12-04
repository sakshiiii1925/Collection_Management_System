@extends('layouts.app')

@section('title', 'Approved Collections')
@section('page-heading', 'Collection')

@section('content')
<div class="container-fluid">
    @include('collections._tabs')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Approved Collection List</h4>
            <p class="text-muted mb-0">Verified receipts for the chosen dates (by receipt date)</p>
        </div>
        <div class="d-flex gap-2">
        <a href="{{ route('collections.sheet', array_merge(request()->query(), ['status' => 'verified', 'from' => $from, 'to' => $to])) }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download Approval Sheet</a>
        @can('collections.export')
            <a href="{{ route('collections.daily.export', array_merge(request()->query(), ['status' => 'verified', 'from' => $from, 'to' => $to])) }}" class="btn btn-light border"><i class="bi bi-download me-1"></i> Download CSV</a>
        @endcan
        </div>
    </div>

    @include('partials.flash')

    @include('collections._list-filters', ['action' => 'collections.approved'])

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Approved receipts</p><h4 class="fw-bold mb-0">{{ number_format($count) }}</h4></div></div>
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Approved amount</p><h4 class="fw-bold text-success mb-0">₹{{ number_format($total, 2) }}</h4></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size:.88rem;">
                <thead class="table-light"><tr>
                    <th>Receipt No</th><th>Receipt Date</th><th>Loan No</th><th>Customer Name</th><th>Finance</th><th>Product</th><th>Bucket</th>
                    <th>FOS Name</th><th class="text-end">Paid Amount</th><th>Payment Mode</th><th>Reference</th><th>Approved By</th><th>Approved On</th>
                </tr></thead>
                <tbody>
                @forelse($receipts as $r)
                    @php $c = $r->case; @endphp
                    <tr>
                        <td class="fw-semibold">{{ $r->receipt_no }}</td>
                        <td>{{ $r->collected_on->format('d-m-Y') }}</td>
                        <td><a href="{{ route('cases.show', $c) }}" class="text-decoration-none">{{ $c->loan_account_no ?: $c->case_no }}</a></td>
                        <td>{{ $c->customer_name }}</td>
                        <td>{{ $c->finance_name ?: '-' }}</td>
                        <td>{{ $c->product ?: '-' }}</td>
                        <td>{{ $c->bucket ?? '-' }}</td>
                        <td>{{ $r->collector?->name_as_per_aadhaar ?: ($c->currentFos?->employee?->name_as_per_aadhaar ?: '-') }}</td>
                        <td class="text-end">₹{{ number_format($r->amount, 2) }}</td>
                        <td>{{ \App\Models\CollectionReceipt::MODES[$r->mode] ?? $r->mode }}</td>
                        <td>{{ $r->cheque_no ?: ($r->reference_no ?: '-') }}</td>
                        <td>{{ $r->verifier?->name ?: '-' }}</td>
                        <td>{{ $r->verified_at?->format('d-m-Y H:i') ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="13" class="text-center text-muted py-5">No approved collections for the selected dates.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($receipts->hasPages())<div class="card-footer bg-white">{{ $receipts->links() }}</div>@endif
    </div>
</div>
@endsection
