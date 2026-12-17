@extends('layouts.app')
@section('title', 'FOS Payout')
@section('page-heading', 'FOS Payout')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Monthly FOS Payout</h4>
            <p class="text-muted mb-0">
                Cases allocated {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}. Resolved = {{ implode(', ', $resolvedStatuses) }}.
                Stable slab uses stable ÷ allocated; Rollback slab uses (stable + rollback) ÷ allocated. Each resolved case is paid the higher of Payout % of its POS and the PayRate per case of its slab.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('payouts.rules') }}" class="btn btn-outline-secondary"><i class="bi bi-list-check me-1"></i> Payout Structure</a>
            @can('agency_payout.export')
            <a href="{{ route('payouts.index', request()->query() + ['download' => 'xlsx']) }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download</a>
            @endcan
        </div>
    </div>
    @include('partials.flash')

    @if(! $ruleCount)
        <div class="alert alert-warning">No payout structure is loaded yet. <a href="{{ route('payouts.rules') }}">Upload the payout structure file</a> first.</div>
    @endif

    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <form method="GET" action="{{ route('payouts.index') }}" class="row g-2 align-items-end">
            <div class="col-md-2"><label class="form-label small mb-1">From</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label small mb-1">To</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control"></div>
            <div class="col-md-2"><label class="form-label small mb-1">Branch</label>
                <select name="branch" class="form-select"><option value="">All</option>
                    @foreach($branches as $b)<option value="{{ $b }}" @selected(request('branch') === $b)>{{ $b }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label small mb-1">Finance</label>
                <select name="finance" class="form-select"><option value="">All</option>
                    @foreach($finances as $f)<option value="{{ $f }}" @selected(request('finance') === $f)>{{ $f }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label small mb-1">FOS</label>
                <select name="fos_id" class="form-select"><option value="">All</option>
                    @foreach($fosList as $f)<option value="{{ $f->id }}" @selected((string) request('fos_id') === (string) $f->id)>{{ $f->name_as_per_aadhaar }} ({{ $f->employee_id }})</option>@endforeach</select></div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-search me-1"></i> Calculate</button>
                <a href="{{ route('payouts.index') }}" class="btn btn-light border">Reset</a>
            </div>
        </form>
    </div></div>

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">FOS</p><h4 class="fw-bold mb-0">{{ number_format($totals['fos']) }}</h4></div></div>
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Cases allocated</p><h4 class="fw-bold mb-0">{{ number_format($totals['allocated']) }}</h4></div></div>
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Resolved</p><h4 class="fw-bold mb-0">{{ number_format($totals['resolved']) }}</h4></div></div>
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Total payout</p><h4 class="fw-bold mb-0">₹{{ number_format($totals['payout'], 2) }}</h4></div></div>
    </div>
    @if($totals['unmatched'])
        <div class="alert alert-warning py-2">{{ number_format($totals['unmatched']) }} resolved case(s) have no slab in the payout structure and are paid ₹0. Look for the “No slab” marks below.</div>
    @endif

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">By FOS</div>
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size:.85rem;">
                <thead class="table-light"><tr><th>FOS</th><th>Branch</th><th class="text-end">Allocated</th><th class="text-end">Resolved</th><th class="text-end">Resolution %</th><th class="text-end">No slab</th><th class="text-end">Payout</th></tr></thead>
                <tbody>
                @forelse($fos as $f)
                    <tr>
                        <td class="fw-semibold">{{ $f['fos_name'] }} <span class="text-muted">{{ $f['fos_code'] }}</span></td>
                        <td>{{ $f['branch'] ?: '—' }}</td>
                        <td class="text-end">{{ $f['allocated'] }}</td>
                        <td class="text-end">{{ $f['resolved'] }}</td>
                        <td class="text-end">{{ $f['resolution_percent'] }}%</td>
                        <td class="text-end {{ $f['unmatched'] ? 'text-danger fw-semibold' : '' }}">{{ $f['unmatched'] ?: '' }}</td>
                        <td class="text-end fw-semibold">₹{{ number_format($f['payout'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No cases allocated to a FOS in this period.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-5">
        <div class="card-header bg-white fw-semibold">Detail: finance / product / bucket</div>
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0" style="font-size:.85rem;">
                <thead class="table-light"><tr>
                    <th>FOS</th><th>Alloc.</th><th>Finance</th><th>Product</th><th>Bkt</th><th class="text-end">Allocated</th><th class="text-end">Resolved</th>
                    <th class="text-end">Res. %</th><th>Slab used</th><th class="text-end">Payout</th>
                </tr></thead>
                <tbody>
                @forelse($lines as $l)
                    <tr>
                        <td class="text-nowrap">{{ $l['fos_name'] }}</td>
                        <td>{{ $l['allocation'] }}</td><td>{{ $l['finance'] }}</td><td>{{ $l['product'] ?: '—' }}</td><td>{{ $l['bucket'] ?: '—' }}</td>
                        <td class="text-end">{{ $l['allocated'] }}</td><td class="text-end">{{ $l['resolved'] }}</td>
                        <td class="text-end text-nowrap">{{ $l['resolution_percent'] }}%<div class="small text-muted">Stable {{ $l['stable_percent'] }}% · Rollback {{ $l['rollback_percent'] }}%</div></td>
                        <td class="small">
                            @foreach($l['slabs'] as $s)<div>{{ $s }}</div>@endforeach
                            @if($l['unmatched'])<span class="badge text-bg-danger">No slab ×{{ $l['unmatched'] }}</span>@endif
                        </td>
                        <td class="text-end">₹{{ number_format($l['payout'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-4">Nothing to show.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
