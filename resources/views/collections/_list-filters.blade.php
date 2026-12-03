{{-- Filters shared by the Pending for Approval and Approved Collections lists. Expects $action (route name), optional $from/$to. --}}
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route($action) }}" class="row g-2 align-items-end">
            <div class="col-md-2"><label class="form-label small mb-1">From</label><input type="date" name="from" value="{{ $from ?? request('from') }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label small mb-1">To</label><input type="date" name="to" value="{{ $to ?? request('to') }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label small mb-1">Finance</label>
                <select name="finance_name" class="form-select"><option value="">All</option>
                    @foreach($finances as $o)<option value="{{ $o }}" @selected(request('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label small mb-1">Product</label>
                <select name="product" class="form-select"><option value="">All</option>
                    @foreach($products as $o)<option value="{{ $o }}" @selected(request('product') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label small mb-1">FOS / TCO</label>
                <select name="collected_by" class="form-select"><option value="">All</option>
                    @foreach($staff as $s)<option value="{{ $s->id }}" @selected((string) request('collected_by') === (string) $s->id)>{{ $s->name_as_per_aadhaar }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label small mb-1">Payment mode</label>
                <select name="mode" class="form-select"><option value="">All</option>
                    @foreach(\App\Models\CollectionReceipt::MODES as $k => $l)<option value="{{ $k }}" @selected(request('mode') === $k)>{{ $l }}</option>@endforeach</select></div>
            @isset($showStatus)
            <div class="col-md-2"><label class="form-label small mb-1">Approval</label>
                <select name="status" class="form-select">
                    @foreach(['pending' => 'Pending', 'verified' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $l)<option value="{{ $k }}" @selected(($statusFilter ?? 'pending') === $k)>{{ $l }}</option>@endforeach
                </select></div>
            @endisset
            <div class="col-md-3"><label class="form-label small mb-1">Loan No</label><input type="text" name="loan_no" value="{{ request('loan_no') }}" class="form-control" placeholder="Loan number"></div>
            <div class="col-md-3"><label class="form-label small mb-1">Search</label><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Receipt no or customer"></div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-search me-1"></i> Search</button>
                <a href="{{ route($action) }}" class="btn btn-light border">Reset</a>
            </div>
        </form>
    </div>
</div>
