@extends('layouts.app')

@section('title', 'Collection Approval')
@section('page-heading', 'Collection')

@section('content')
<div class="container-fluid">
    @include('collections._tco-tabs')
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Collection Approval</h4>
            <p class="text-muted mb-0">Check every receipt with its full details, then approve or reject. Approved receipts count towards the case balance.</p>
        </div>
        <a href="{{ route('collections.sheet', array_merge(request()->query(), ['status' => $statusFilter])) }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download Sheet</a>
    </div>

    @include('partials.flash')
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    {{-- Only Search (receipt no, loan no, customer) and Download; the tab chooses Pending / Approved --}}
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('collections.approval') }}" class="row g-2 align-items-end">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <div class="col-md-5"><label class="form-label small mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Receipt no, loan no or customer"></div>
                <div class="col-md-4 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-search me-1"></i> Search</button>
                    <a href="{{ route('collections.approval', ['status' => $statusFilter]) }}" class="btn btn-light border">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Receipts</p><h4 class="fw-bold mb-0">{{ number_format($count) }}</h4></div></div>
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Total paid amount</p><h4 class="fw-bold mb-0">₹{{ number_format($total, 2) }}</h4></div></div>
    </div>

    <form method="POST" action="{{ route('collections.bulk-verify') }}" id="bulkForm">
        @csrf
        <input type="hidden" name="action" id="bulkAction" value="">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex flex-wrap align-items-center gap-2">
                <span class="fw-semibold"><span id="selCount">0</span> selected</span>
                <button type="button" class="btn btn-success btn-sm" data-act="approve"><i class="bi bi-check-lg me-1"></i> Approve selected</button>
                <input type="text" name="remarks" id="bulkRemarks" class="form-control form-control-sm" style="max-width:260px" placeholder="Reason (needed to reject)">
                <button type="button" class="btn btn-outline-danger btn-sm" data-act="reject"><i class="bi bi-x-lg me-1"></i> Reject selected</button>
                <span class="text-muted small ms-auto">Only pending receipts can be selected.</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size:.82rem;">
                    <thead class="table-light"><tr>
                        <th style="width:36px"><input type="checkbox" id="checkAll" class="form-check-input"></th>
                        <th>Action</th>
                        @foreach($headings as $h)<th>{{ $h }}</th>@endforeach
                    </tr></thead>
                    <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td>@if($row['pending'])<input type="checkbox" name="receipt_ids[]" value="{{ $row['id'] }}" class="form-check-input row-check">@endif</td>
                            <td>@if($row['pending'])<button type="submit" form="one{{ $row['id'] }}" class="btn btn-sm btn-success py-0" title="Approve"><i class="bi bi-check-lg"></i></button>@endif</td>
                            @foreach($row['cells'] as $label => $v)
                                @php $money = in_array($label, ['Paid Amount','Total EMI','CBC','LPP','Other Amonut','Loan Reenter Amount','Loan Pos'], true); @endphp
                                <td @class(['text-end' => $money, 'fw-semibold' => $label === 'Loan No'])>
                                    @if($label === 'Approval')
                                        <span class="badge bg-{{ ['Approved' => 'success', 'Pending' => 'warning text-dark', 'Rejected' => 'danger'][$v] ?? 'secondary' }}">{{ $v }}</span>
                                    @elseif($v === null || $v === '') - @elseif($money){{ number_format((float) $v, 2) }}@else{{ $v }}@endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($headings) + 2 }}" class="text-center text-muted py-5">No receipts match.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($paginator->hasPages())<div class="card-footer bg-white">{{ $paginator->links() }}</div>@endif
        </div>
    </form>
    {{-- one-click approve forms (outside the bulk form: forms cannot nest) --}}
    @foreach($rows as $row)
        @if($row['pending'])<form method="POST" action="{{ route('collections.verify', $row['id']) }}" id="one{{ $row['id'] }}" class="d-none">@csrf</form>@endif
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
</div>
@endsection
