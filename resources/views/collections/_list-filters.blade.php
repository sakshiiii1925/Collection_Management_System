{{-- Filters shared by Collection Approval, Pending for Approval and Approved Collections.
     Expects $action (route name). Optional: $from/$to, $showStatus (Approval select), $hiddenStatus (keeps the tab's status). --}}
@include('collections._ui')
@php
    $more = ['collected_by', 'mode', 'collection_mode', 'receipt_type', 'branch_id', 'approved_by', 'amount_min', 'amount_max', 'loan_no'];
    $moreActive = collect($more)->filter(fn ($k) => request()->filled($k))->count();
    $activeAll = collect(['finance_name', 'bucket', 'product', 'case_status', 'search', 'from', 'to'])->filter(fn ($k) => request()->filled($k))->count() + $moreActive;
    $sel = fn ($name, $val) => (string) request($name) === (string) $val ? 'selected' : '';
@endphp
<div class="card cx-filter mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route($action) }}" class="row g-3 align-items-end">
            @isset($hiddenStatus)<input type="hidden" name="status" value="{{ $hiddenStatus }}">@endisset
            <div class="col-6 col-md-2"><label class="form-label">From</label><input type="date" name="from" value="{{ $from ?? request('from') }}" class="form-control"></div>
            <div class="col-6 col-md-2"><label class="form-label">To</label><input type="date" name="to" value="{{ $to ?? request('to') }}" class="form-control"></div>
            <div class="col-6 col-md-2"><label class="form-label">Finance</label>
                <select name="finance_name" class="form-select"><option value="">All finances</option>
                    @foreach($finances as $o)<option value="{{ $o }}" @selected(request('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-6 col-md-1"><label class="form-label">BKT</label>
                <select name="bucket" class="form-select"><option value="">All</option>
                    @foreach(($buckets ?? []) as $o)<option value="{{ $o }}" {{ $sel('bucket', $o) }}>{{ $o }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><label class="form-label">Product</label>
                <select name="product" class="form-select"><option value="">All products</option>
                    @foreach($products as $o)<option value="{{ $o }}" @selected(request('product') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-6 col-md-2"><label class="form-label">Case status</label>
                <select name="case_status" class="form-select"><option value="">All</option>
                    @foreach(($caseStatuses ?? []) as $k => $l)<option value="{{ $k }}" {{ $sel('case_status', $k) }}>{{ $l }}</option>@endforeach</select></div>
            @isset($showStatus)
            <div class="col-6 col-md-1"><label class="form-label">Approval</label>
                <select name="status" class="form-select">
                    @foreach(['pending' => 'Pending', 'verified' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $l)<option value="{{ $k }}" @selected(($statusFilter ?? 'pending') === $k)>{{ $l }}</option>@endforeach
                </select></div>
            @endisset
            <div class="col-12 col-md-4"><label class="form-label">Search</label>
                <div class="input-group"><span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control border-start-0" placeholder="Receipt no, loan no, customer, mobile, approver"></div></div>

            <div class="col-12 collapse {{ $moreActive ? 'show' : '' }}" id="moreFilters">
                <div class="row g-3 pt-1">
                    <div class="col-6 col-md-2"><label class="form-label">Loan no</label><input type="text" name="loan_no" value="{{ request('loan_no') }}" class="form-control" placeholder="Loan number"></div>
                    <div class="col-6 col-md-2"><label class="form-label">FOS / TCO</label>
                        <select name="collected_by" class="form-select"><option value="">All</option>
                            @foreach($staff as $s)<option value="{{ $s->id }}" {{ $sel('collected_by', $s->id) }}>{{ $s->name_as_per_aadhaar }}</option>@endforeach</select></div>
                    <div class="col-6 col-md-2"><label class="form-label">Branch</label>
                        <select name="branch_id" class="form-select"><option value="">All</option>
                            @foreach(($branches ?? []) as $b)<option value="{{ $b->id }}" {{ $sel('branch_id', $b->id) }}>{{ $b->name }}</option>@endforeach</select></div>
                    <div class="col-6 col-md-2"><label class="form-label">Payment mode</label>
                        <select name="mode" class="form-select"><option value="">All</option>
                            @foreach(\App\Models\CollectionReceipt::MODES as $k => $l)<option value="{{ $k }}" @selected(request('mode') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-6 col-md-2"><label class="form-label">Collection mode</label>
                        <select name="collection_mode" class="form-select"><option value="">All</option>
                            @foreach(\App\Models\CollectionReceipt::COLLECTION_MODES as $k => $l)<option value="{{ $k }}" @selected(request('collection_mode') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-6 col-md-2"><label class="form-label">Receipt type</label>
                        <select name="receipt_type" class="form-select"><option value="">All</option>
                            @foreach(\App\Models\CollectionReceipt::RECEIPT_TYPES as $k => $l)<option value="{{ $k }}" @selected(request('receipt_type') === $k)>{{ $l }}</option>@endforeach</select></div>
                    <div class="col-6 col-md-3"><label class="form-label">Approved by</label><input type="text" name="approved_by" value="{{ request('approved_by') }}" class="form-control" placeholder="Name of approver"></div>
                    <div class="col-6 col-md-2"><label class="form-label">Amount from (₹)</label><input type="number" step="0.01" min="0" name="amount_min" value="{{ request('amount_min') }}" class="form-control"></div>
                    <div class="col-6 col-md-2"><label class="form-label">Amount to (₹)</label><input type="number" step="0.01" min="0" name="amount_max" value="{{ request('amount_max') }}" class="form-control"></div>
                </div>
            </div>

            <div class="col-12 d-flex flex-wrap gap-2 align-items-center">
                <button class="btn btn-primary px-4"><i class="bi bi-funnel me-1"></i> Apply filters</button>
                <a href="{{ route($action, isset($hiddenStatus) ? ['status' => $hiddenStatus] : []) }}" class="btn btn-light border">Reset</a>
                <button class="btn btn-link text-decoration-none ms-1" type="button" data-bs-toggle="collapse" data-bs-target="#moreFilters"><i class="bi bi-sliders me-1"></i> More filters @if($moreActive)<span class="badge text-bg-primary rounded-pill">{{ $moreActive }}</span>@endif</button>
                @if($activeAll)<span class="text-muted small ms-auto">{{ $activeAll }} filter(s) active</span>@endif
            </div>
        </form>
    </div>
</div>
