@extends('layouts.app')
@section('title', 'Resolution')
@section('page-heading', 'Resolution')

@php
    $cols = ['flow' => 'Flow', 'stable' => 'Stable', 'normal' => 'Normal', 'rollback' => 'Rollback', 'resolution' => 'Resolution', 'total' => 'Total'];
    $kinds = ['pos' => 'POS', 'pct' => '%', 'nos' => 'Nos'];

    $inr = function ($value) {
        $value = number_format((float) $value, 2, '.', '');
        [$integer, $decimal] = explode('.', $value);

        if (strlen($integer) > 3) {
            $lastThree = substr($integer, -3);
            $remaining = substr($integer, 0, -3);
            $remaining = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);
            $integer = $remaining . ',' . $lastThree;
        }

        return '₹' . $integer . '.' . $decimal;
    };

    $fmt = fn ($k, $v) => match ($k) {
        'pos' => $inr($v),
        'pct' => number_format($v, 2),
        default => number_format($v),
    };
@endphp
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">FOS Resolution</h4>
        </div>
        @can('reports.export')
        <div class="d-flex gap-2">
            <a href="{{ route('resolution.index', request()->query() + ['download' => 'xlsx']) }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download</a>
            <a href="{{ route('resolution.index', request()->query() + ['download' => 'xlsx', 'detail' => 1]) }}" class="btn btn-outline-primary"><i class="bi bi-download me-1"></i> FOS-wise download</a>
        </div>
        @endcan
    </div>
    @include('partials.flash')

    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <form method="GET" action="{{ route('resolution.index') }}" onchange="this.submit()">
            <div class="row g-2 flex-nowrap align-items-end" style="overflow-x:auto">
                <div class="col"><label class="form-label small mb-1">From</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
                <div class="col"><label class="form-label small mb-1">To</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control"></div>
                <div class="col"><label class="form-label small mb-1">Finance</label>
                    <select name="finance" class="form-select"><option value="">All</option>
                        @foreach($finances as $f)<option value="{{ $f }}" @selected(strtoupper((string) request('finance')) === $f)>{{ $f }}</option>@endforeach</select></div>
                <div class="col"><label class="form-label small mb-1">Product</label>
                    <select name="product" class="form-select"><option value="">All</option>
                        @foreach($products as $p)<option value="{{ $p }}" @selected(strtoupper((string) request('product')) === $p)>{{ $p }}</option>@endforeach</select></div>
                <div class="col"><label class="form-label small mb-1">FOS</label>
                    <select name="fos_id" class="form-select"><option value="">All</option>
                        @foreach($fosList as $f)<option value="{{ $f->id }}" @selected((string) request('fos_id') === (string) $f->id)>{{ $f->name_as_per_aadhaar }} ({{ $f->employee_id }})</option>@endforeach</select></div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
                <span class="form-label small mb-0 fw-semibold">Allocation</span>
                @foreach($allocations as $a)
                <div class="form-check mb-0"><input class="form-check-input" type="radio" name="allocation" id="alloc_{{ $loop->index }}" value="{{ $a }}" @checked(strtoupper((string) request('allocation', $allocations[0])) === $a)><label class="form-check-label" for="alloc_{{ $loop->index }}">{{ $a }}</label></div>
                @endforeach
            </div>
            <noscript><button class="btn btn-primary mt-2">Show</button></noscript>
        </form>
    </div></div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Bkt</th><th>Catg</th>@foreach($cols as $label)<th class="text-end">{{ $label }}</th>@endforeach</tr>
                </thead>
                <tbody>
                @forelse($buckets as $b)
                    @foreach($kinds as $k => $kLabel)
                    <tr class="{{ $b['label'] === 'Total' ? 'table-light fw-semibold' : '' }} {{ $loop->last ? 'border-bottom border-2' : '' }}">
                        @if($loop->first)<td rowspan="3" class="fw-semibold">{{ $b['label'] }}</td>@endif
                        <td class="text-muted">{{ $kLabel }}</td>
                        @foreach($cols as $c => $label)
                            <td class="text-end {{ $c === 'resolution' ? 'fw-semibold' : '' }}">{{ $fmt($k, $b[$k][$c]) }}</td>
                        @endforeach
                    </tr>
                    @endforeach
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">No FOS-allocated cases for these filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">FOS-wise resolution</div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0 text-nowrap">
                <thead class="table-light">
                    <tr><th>FOS</th><th>Finance</th><th>Product</th><th>Allocation</th><th>Bucket</th>
                        <th class="text-end">Nos</th><th class="text-end">Total POS</th>
                        <th class="text-end">Stable %</th><th class="text-end">Rollback %</th><th class="text-end">Normal %</th><th class="text-end">Flow %</th><th class="text-end">Resolution %</th></tr>
                </thead>
                <tbody>
                @forelse($details as $d)
                    <tr>
                        <td>{{ $d['fos'] }}</td><td>{{ $d['finance'] }}</td><td>{{ $d['product'] }}</td><td>{{ $d['allocation'] }}</td><td>{{ $d['label'] }}</td>
                        <td class="text-end">{{ number_format($d['nos']['total']) }}</td><td class="text-end">{{ $inr($d['pos']['total']) }}</td>
                        <td class="text-end">{{ number_format($d['pct']['stable'], 2) }}</td><td class="text-end">{{ number_format($d['pct']['rollback'], 2) }}</td>
                        <td class="text-end">{{ number_format($d['pct']['normal'], 2) }}</td><td class="text-end">{{ number_format($d['pct']['flow'], 2) }}</td>
                        <td class="text-end fw-semibold">{{ number_format($d['pct']['resolution'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="12" class="text-center text-muted py-4">No FOS-allocated cases for these filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
