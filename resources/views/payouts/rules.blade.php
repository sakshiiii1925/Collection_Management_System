@extends('layouts.app')
@section('title', 'Payout Structure')
@section('page-heading', 'FOS Payout')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Payout Structure</h4>
            <p class="text-muted mb-0">{{ number_format($total) }} rules. Resolution % slabs per branch, finance, product, bucket and case status.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('payouts.index') }}" class="btn btn-outline-secondary"><i class="bi bi-cash-coin me-1"></i> Monthly Payout</a>
            @can('agency_payout.export')
            <a href="{{ route('payouts.rules', request()->query() + ['download' => 'xlsx']) }}" class="btn btn-outline-primary"><i class="bi bi-download me-1"></i> Download</a>
            @endcan
        </div>
    </div>
    @include('partials.flash')

    @if(session('import_skipped'))
        <div class="alert alert-danger"><strong>Skipped rows</strong><ul class="mb-0 small">@foreach(session('import_skipped') as $m)<li>{{ $m }}</li>@endforeach</ul></div>
    @endif
    @if(session('import_warnings'))
        <div class="alert alert-warning"><strong>Check these in the file</strong> (loaded anyway)
            <ul class="mb-0 small">@foreach(session('import_warnings') as $m)<li>{{ $m }}</li>@endforeach</ul></div>
    @endif

    @can('agency_payout.calculate')
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <form method="POST" action="{{ route('payouts.rules.import') }}" enctype="multipart/form-data" class="row g-2 align-items-end"
              onsubmit="return confirm('This replaces the whole payout structure with the file. Continue?')">
            @csrf
            <div class="col-md-6"><label class="form-label small mb-1">Upload payout structure (CSV or Excel). It replaces every existing rule.</label>
                <input type="file" name="file" class="form-control" accept=".csv,.xlsx,.txt" required></div>
            <div class="col-md-3"><button class="btn btn-primary"><i class="bi bi-upload me-1"></i> Upload &amp; replace</button></div>
        </form>
    </div></div>
    @endcan

    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <form method="GET" action="{{ route('payouts.rules') }}" class="row g-2 align-items-end">
            @foreach ([['branch', 'Branch', $branches], ['finance', 'Finance', $finances], ['product', 'Product', $products], ['bucket', 'Bucket', $buckets], ['allocation', 'Allocation', $allocations]] as [$name, $label, $options])
                <div class="col-md-2"><label class="form-label small mb-1">{{ $label }}</label>
                    <select name="{{ $name }}" class="form-select"><option value="">All</option>
                        @foreach($options as $o)<option value="{{ $o }}" @selected(request($name) === $o)>{{ $o }}</option>@endforeach</select></div>
            @endforeach
            <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary">Filter</button><a href="{{ route('payouts.rules') }}" class="btn btn-light border">Reset</a></div>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm mb-5">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size:.85rem;">
                <thead class="table-light"><tr>
                    <th>Allocation</th><th>Branch</th><th>Finance</th><th>Product</th><th>Bucket</th><th>Status</th><th>Slab</th>
                    <th class="text-end">Payout %</th><th class="text-end">Rate / case</th><th>Other columns in file</th>
                </tr></thead>
                <tbody>
                @forelse($rules as $r)
                    <tr>
                        <td>{{ $r->allocation_type }}</td><td>{{ $r->branch_name }}</td><td>{{ $r->finance_name }}</td>
                        <td>{{ $r->product ?: '—' }}</td><td>{{ $r->bucket ?: '—' }}</td><td>{{ strtoupper($r->case_status) }}</td>
                        <td>{{ $r->slabLabel() }}@if($r->slab_basis === 'amount') <span class="badge text-bg-light border">POS</span>@endif</td>
                        <td class="text-end">{{ $r->payout_percent !== null ? rtrim(rtrim(number_format($r->payout_percent, 2), '0'), '.') : '' }}</td>
                        <td class="text-end">{{ $r->pay_rate_per_case !== null ? rtrim(rtrim(number_format($r->pay_rate_per_case, 2), '0'), '.') : '' }}</td>
                        <td class="small text-muted">
                            @foreach (['foreclose_percent' => 'Foreclose %', 'settlement_percent' => 'Settlement %', 'repo_amount' => 'Repo ₹', 'foreclose_set_pos' => 'FC set POS', 'foreclose_set_amt' => 'FC set ₹',
                                'cbc_lpp_rate' => 'CBC/LPP rate', 'cbc_lpp_target_percent' => 'CBC/LPP target %', 'cbc_lpp_below_percent' => 'CBC/LPP below %'] as $col => $label)
                                @if($r->$col !== null){{ $label }} {{ rtrim(rtrim(number_format((float) $r->$col, 2), '0'), '.') }}; @endif
                            @endforeach
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-4">No payout rules yet. Upload the payout structure file above.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $rules->links() }}</div>
    </div>
</div>
@endsection
