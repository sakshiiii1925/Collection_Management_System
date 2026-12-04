@extends('layouts.app')

@section('title', $cfg['title'])
@section('page-heading', $cfg['title'])

@section('content')
@php
    $inr = fn ($v) => '₹' . number_format((float) $v, 0);
    $user = auth()->user();
    $can = fn ($p) => $user->can($p);
@endphp

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="page-title">{{ $cfg['title'] }}</h2>
        <p class="page-subtitle mb-0">
            @if($person) {{ $person->name_as_per_aadhaar }} ({{ $person->employee_id }}) · @endif{{ $cfg['subtitle'] }}
            @if($everything) <span class="badge bg-primary-subtle text-primary ms-1">All data</span> @endif
        </p>
    </div>
    <div class="d-flex gap-2 align-items-center flex-wrap">
        @if($isAdmin)
            <form method="GET" class="d-flex gap-2 align-items-center">
                <select name="employee_id" class="form-select form-select-sm" style="min-width:230px" onchange="this.form.submit()">
                    <option value="">Everyone (all data)</option>
                    @foreach($pickList as $p)
                        <option value="{{ $p->id }}" @selected($person && $person->id === $p->id)>{{ $p->name_as_per_aadhaar }} ({{ $p->employee_id }})</option>
                    @endforeach
                </select>
            </form>
        @endif
        <button class="btn btn-light border btn-sm"><i class="bi bi-calendar3 me-2"></i>{{ date('d M Y') }}</button>
    </div>
</div>

@if($nobody)
    <div class="alert alert-warning">Your login is not linked to an employee record, so no cases can be shown. Ask HR / admin to link your login to your employee profile.</div>
@endif

{{-- KPIs --}}
<div class="row g-3 mb-4">
    @php
        $kpis = [
            ['Active Cases', $stats['activeCases'], $stats['totalCases'] . ' total', 'bi-briefcase', 'blue', $can('allocations.view') ? route('allocations.index', ['allocation' => 'allocated']) : null],
            ['Total Due Amount', $inr($stats['outstanding']), 'On active cases', 'bi-exclamation-circle', 'orange', null],
            ['Collected This Month', $inr($stats['monthCollected']), 'Today ' . $inr($stats['todayCollected']) . ' · ' . $stats['recovered'] . '% recovered', 'bi-cash-stack', 'green', $can('collections.view') ? route('collections.index') : null],
            ['Awaiting Verification', $stats['pendingReceipts'], $inr($stats['pendingReceiptAmount']) . ' in receipts', 'bi-patch-check', 'teal', $can('collections.view') ? route('collections.index', ['status' => 'pending']) : null],
            ['Follow-ups Today', $stats['followToday'], $stats['followOverdue'] . ' overdue', 'bi-telephone-outbound', 'blue', $can('followups.view') ? route('follow-ups.index', ['tab' => $stats['followOverdue'] ? 'overdue' : 'today']) : null],
            ['Promises (PTP)', $stats['promisesOpen'], 'Cases marked promised', 'bi-hourglass-split', 'orange', null],
        ];
    @endphp
    @if(isset($stats['totalCalls']))
        @php
            $callKpis = [
                ['Calling', $stats['totalCalls'], 'Active cases to call this month', 'bi-telephone', 'blue', null],
                ['Pending Calls', $stats['remainingCalls'], $stats['calledCases'] . ' called · ' . $stats['remainingCalls'] . ' still to call', 'bi-telephone-forward', 'orange', $can('followups.view') ? route('follow-ups.index') : null],
            ];
            // Tele caller dashboard: Allocation, Calling and Pending Calls; the TCO Manager keeps the full set
            $allocKpi = ['Allocation', $stats['activeCases'], 'Cases allocated to you', 'bi-briefcase', 'teal', $can('allocations.view') ? route('allocations.download') : null];
            $kpis = $type === 'tco' ? array_merge([$allocKpi], $callKpis) : array_merge($callKpis, $kpis);
        @endphp
    @endif
    @foreach($kpis as [$label, $value, $note, $icon, $color, $link])
        <div class="col-xl-4 col-md-6">
            <div class="content-card">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-2">{{ $label }}</p>
                        <h3 class="fw-bold mb-1">@if($link)<a href="{{ $link }}" class="text-decoration-none text-reset">{{ $value }}</a>@else{{ $value }}@endif</h3>
                        <small class="text-muted">{{ $note }}</small>
                    </div>
                    <div class="stat-icon {{ $color }}"><i class="bi {{ $icon }}"></i></div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    <div class="col-xl-4">
        <div class="content-card h-100">
            <h6 class="fw-bold mb-1">Total Due Amount by Bucket</h6>
            <p class="text-muted small mb-3">Active cases by days past due</p>
            @php $maxAmt = max(1, (float) $byBucket->max('amount')); @endphp
            @foreach(\App\Models\CollectionCase::BUCKETS as $b)
                @php $row = $byBucket[$b] ?? null; @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between small"><span class="fw-semibold">Bucket {{ $b }} <small class="text-muted fw-normal">{{ \App\Models\CollectionCase::bucketRange($b) }}</small></span><span>{{ $row->total ?? 0 }} · {{ $inr($row->amount ?? 0) }}</span></div>
                    <div class="progress" style="height:8px"><div class="progress-bar" style="width: {{ round(($row->amount ?? 0) / $maxAmt * 100) }}%"></div></div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="col-xl-8">
        <div class="content-card h-100">
            <h6 class="fw-bold mb-1">Priority Cases</h6>
            <p class="text-muted small mb-3">Highest days-past-due first</p>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr><th>Customer</th><th>Bucket</th><th class="text-end">DPD</th><th class="text-end">Total Due Amount</th><th>FOS</th><th>TCO</th></tr></thead>
                <tbody>
                @forelse($topCases as $c)
                    <tr>
                        <td><a href="{{ route('cases.show', $c) }}" class="text-decoration-none fw-semibold">{{ $c->customer_name }}</a><br><small class="text-muted">{{ $c->loan_account_no ?: $c->case_no }}</small></td>
                        <td>{{ $c->bucket ?: '-' }}</td>
                        <td class="text-end">{{ $c->dpd }}</td>
                        <td class="text-end">{{ $inr($c->outstanding_amount) }}</td>
                        <td>{{ $c->currentFos?->employee?->name_as_per_aadhaar ?: '-' }}</td>
                        <td>{{ $c->currentTco?->employee?->name_as_per_aadhaar ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No active cases.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>

@if($cfg['team'])
<div class="content-card mb-4">
    <h6 class="fw-bold mb-1">{{ $cfg['team'] === 'TCO' ? 'Tele Caller' : 'FOS' }} Performance</h6>
    <p class="text-muted small mb-3">Live cases, total due amount and verified collection this month</p>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Name</th><th class="text-end">Active Cases</th><th class="text-end">Total Due Amount</th><th class="text-end">Collected (month)</th><th></th></tr></thead>
        <tbody>
        @forelse($members as $m)
            <tr>
                <td class="fw-semibold">{{ $m->employee->name_as_per_aadhaar }}<br><small class="text-muted fw-normal">{{ $m->employee->employee_id }}</small></td>
                <td class="text-end">{{ $m->cases }}</td>
                <td class="text-end">{{ $inr($m->outstanding) }}</td>
                <td class="text-end">{{ $inr($m->collected) }}</td>
                <td class="text-end">@can('allocations.view')<a class="btn btn-sm btn-light border" href="{{ route('allocations.index', ['allocation' => 'allocated', 'employee_id' => $m->employee->id]) }}">Cases</a>@endcan</td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4">No team members mapped yet. Map FOS to this person in FOS Mapping.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endif

@if($type === 'branch-manager')
<div class="content-card mb-4">
    <h6 class="fw-bold mb-3">Branches</h6>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Branch</th><th class="text-end">Active Cases</th><th class="text-end">Total Due Amount</th><th class="text-end">Collected (month)</th></tr></thead>
        <tbody>
        @forelse($branchRows as $r)
            <tr><td class="fw-semibold">{{ $r->branch->name }}</td><td class="text-end">{{ $r->cases }}</td><td class="text-end">{{ $inr($r->outstanding) }}</td><td class="text-end">{{ $inr($r->collected) }}</td></tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-4">No branch is assigned to this manager.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endif

<div class="content-card">
    <h6 class="fw-bold mb-3">Recent Receipts</h6>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>Receipt</th><th>Customer</th><th>Collected By</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($recentReceipts as $r)
            <tr><td>{{ $r->receipt_no }}<br><small class="text-muted">{{ $r->collected_on?->format('d M Y') }}</small></td>
                <td>{{ $r->case?->customer_name }}</td><td>{{ $r->collector?->name_as_per_aadhaar ?: '-' }}</td>
                <td class="text-end">{{ $inr($r->amount) }}</td><td>{{ ucfirst($r->status) }}</td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4">No receipts yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
