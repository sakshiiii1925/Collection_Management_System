@extends('layouts.app')

@section('title', 'Pending for Approval')
@section('page-heading', 'Collection')

@section('content')
<div class="container-fluid">
    @include('collections._tabs')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Pending for Approval</h4>
            <p class="text-muted mb-0">Receipts waiting for verification. Approved receipts count towards the case balance.</p>
        </div>
        <a href="{{ route('collections.sheet', array_merge(request()->query(), ['status' => 'pending'])) }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download Pending Approval Sheet</a>
    </div>

    @include('partials.flash')
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @include('collections._list-filters', ['action' => 'collections.pending'])

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Receipts pending</p><h4 class="fw-bold text-warning mb-0">{{ number_format($count) }}</h4></div></div>
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Pending amount</p><h4 class="fw-bold mb-0">₹{{ number_format($total, 2) }}</h4></div></div>
    </div>

    @can('collections.verify')
    <form method="POST" action="{{ route('collections.bulk-verify') }}" id="bulkForm">
        @csrf
        <input type="hidden" name="action" id="bulkAction" value="">
    @endcan
    <div class="card border-0 shadow-sm">
        @can('collections.verify')
        <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center gap-2">
            <span class="fw-semibold"><span id="selCount">0</span> selected</span>
            <button type="button" class="btn btn-success btn-sm" data-act="approve"><i class="bi bi-check-lg me-1"></i> Approve selected</button>
            <input type="text" name="remarks" id="bulkRemarks" class="form-control form-control-sm" style="max-width:260px" placeholder="Reason (needed to reject)">
            <button type="button" class="btn btn-outline-danger btn-sm" data-act="reject"><i class="bi bi-x-lg me-1"></i> Reject selected</button>
        </div>
        @endcan
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size:.88rem;">
                <thead class="table-light"><tr>
                    @can('collections.verify')<th style="width:36px"><input type="checkbox" id="checkAll" class="form-check-input"></th>@endcan
                    <th>Receipt No</th><th>Receipt Date</th><th>Loan No</th><th>Customer Name</th><th>Finance</th><th>Product</th>
                    <th>FOS Name</th><th class="text-end">Paid Amount</th><th>Payment Mode</th><th>Reference</th><th>Entered By</th><th>Remarks</th>
                    @can('collections.verify')<th class="text-end">Action</th>@endcan
                </tr></thead>
                <tbody>
                @forelse($receipts as $r)
                    @php $c = $r->case; @endphp
                    <tr>
                        @can('collections.verify')<td><input type="checkbox" name="receipt_ids[]" value="{{ $r->id }}" class="form-check-input row-check"></td>@endcan
                        <td class="fw-semibold">{{ $r->receipt_no }}</td>
                        <td>{{ $r->collected_on->format('d-m-Y') }}</td>
                        <td><a href="{{ route('cases.show', $c) }}" class="text-decoration-none">{{ $c->loan_account_no ?: $c->case_no }}</a></td>
                        <td>{{ $c->customer_name }}</td>
                        <td>{{ $c->finance_name ?: '-' }}</td>
                        <td>{{ $c->product ?: '-' }}</td>
                        <td>{{ $r->collector?->name_as_per_aadhaar ?: ($c->currentFos?->employee?->name_as_per_aadhaar ?: '-') }}</td>
                        <td class="text-end">₹{{ number_format($r->amount, 2) }}</td>
                        <td>{{ \App\Models\CollectionReceipt::MODES[$r->mode] ?? $r->mode }}</td>
                        <td>{{ $r->cheque_no ?: ($r->reference_no ?: '-') }}</td>
                        <td>{{ $r->creator?->name ?: '-' }}</td>
                        <td>{{ \Illuminate\Support\Str::limit((string) $r->remarks, 30) ?: '-' }}</td>
                        @can('collections.verify')
                        <td class="text-end">
                            <button type="submit" form="one{{ $r->id }}" class="btn btn-sm btn-success" title="Approve"><i class="bi bi-check-lg"></i></button>
                        </td>
                        @endcan
                    </tr>
                @empty
                    <tr><td colspan="14" class="text-center text-muted py-5">No receipts are waiting for approval.</td></tr>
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
        <form method="POST" action="{{ route('collections.verify', $r) }}" id="one{{ $r->id }}" class="d-none">@csrf</form>
    @endforeach

    <script>
        (function () {
            const form = document.getElementById('bulkForm');
            const all = document.getElementById('checkAll');
            const cnt = document.getElementById('selCount');
            const rows = () => document.querySelectorAll('.row-check');
            const upd = () => { cnt.textContent = document.querySelectorAll('.row-check:checked').length; };
            all.addEventListener('change', () => { rows().forEach(c => c.checked = all.checked); upd(); });
            rows().forEach(c => c.addEventListener('change', upd));
            document.querySelectorAll('[data-act]').forEach(btn => btn.addEventListener('click', () => {
                const n = document.querySelectorAll('.row-check:checked').length, act = btn.dataset.act;
                if (!n) { alert('Tick at least one receipt.'); return; }
                if (act === 'reject' && !document.getElementById('bulkRemarks').value.trim()) { alert('Give a reason for rejecting.'); return; }
                if (!confirm((act === 'approve' ? 'Approve ' : 'Reject ') + n + ' receipt(s)?')) return;
                document.getElementById('bulkAction').value = act;
                form.submit();
            }));
        })();
    </script>
    @endcan
</div>
@endsection
