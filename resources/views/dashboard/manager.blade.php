@extends('layouts.app')

@php $isAdminView = auth()->user()->hasRole('Super Admin'); @endphp
@section('title', $isAdminView ? 'Admin Dashboard' : 'Manager Dashboard')
@section('page-heading', $isAdminView ? 'Admin Dashboard' : 'Manager Dashboard')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="page-title">{{ $isAdminView ? 'Admin Dashboard' : 'Manager Dashboard' }}</h2>
        <p class="page-subtitle mb-0">Welcome, {{ auth()->user()->name }} – {{ $isAdminView ? 'Full access across every role' : 'Operations Management' }}</p>
    </div>
    <button class="btn btn-light border"><i class="bi bi-calendar3 me-2"></i>{{ date('d M Y') }}</button>
</div>


{{-- STATISTICS + COLLECTION KPIs (live data): one grid, four cards to a row --}}
<div class="row g-3 mb-4">
    @php
  $inr = function ($value) {
    $value = (float) $value;

    $formatted = number_format($value, 0, '.', '');

    if (strlen($formatted) <= 3) {
        return '₹' . $formatted;
    }

    $lastThree = substr($formatted, -3);
    $remaining = substr($formatted, 0, -3);

    $remaining = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);

    return '₹' . $remaining . ',' . $lastThree;
};

    $kpis = [
        ['Total Employees', $totalEmployees, $activeEmployees . ' active · ' . $inactiveEmployees . ' inactive', 'bi-people-fill', 'blue', null],

        ['Agencies / Branches', $agencyCount . ' / ' . $branchCount, 'Registered in the system', 'bi-building', 'green', null],

        ['Active Cases', $activeCases, $unallocatedCases . ' unallocated · ' . $totalCases . ' total', 'bi-clipboard-check', 'blue', auth()->user()->can('allocations.view') ? route('allocations.index', ['allocation' => 'all']) : null],

        ['Total Due Amount', $inr($totalOutstanding), 'On active cases', 'bi-wallet2', 'orange', null],

        ['Collected This Month', $inr($monthCollected), 'Today ' . $inr($todayCollected) . ' · ' . $collectionEfficiency . '% recovered', 'bi-cash-coin', 'green', auth()->user()->can('collections.view') ? route('collections.index') : null],

        ['Follow-ups Today', $followUpsToday, $followUpsOverdue . ' overdue', 'bi-telephone-forward', 'blue', auth()->user()->can('followups.view') ? route('follow-ups.index', ['tab' => $followUpsOverdue ? 'overdue' : 'today']) : null],

        ['Allocated Cases', $allocatedCases, 'With an FOS / TCO', 'bi-folder-check', 'teal', auth()->user()->can('allocations.view') ? route('allocations.index', ['allocation' => 'allocated']) : null],

        ['Needs Allocation', $unallocatedCases, 'Active cases with no owner', 'bi-person-exclamation', 'orange', auth()->user()->can('allocations.view') ? route('allocations.index') : null],
    ];
@endphp
   @foreach($kpis as [$label, $value, $note, $icon, $color, $link])

    <div class="col-lg-3 col-md-6">
        <div class="content-card h-100">
            <div class="d-flex justify-content-between align-items-start gap-2">

                <div class="flex-grow-1">
                    <p class="text-muted mb-2">{{ $label }}</p>

              <p class="mb-2 fs-4 fw-semibold" style="color: #198754;">
                        @if($link)
                            <a href="{{ $link }}" class="text-decoration-none text-reset">
                                {{ $value }}
                            </a>
                        @else
                            {{ $value }}
                        @endif
                    </p>

                    <small class="text-muted">{{ $note }}</small>
                </div>

                <div class="stat-icon {{ $color }}">
                    <i class="bi {{ $icon }}"></i>
                </div>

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
            @foreach(\App\Models\CollectionCase::BUCKETS_SHOWN as $b)
                @php $row = $byBucket[$b] ?? null; @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="fw-semibold">Bucket {{ $b }} <small class="text-muted fw-normal">{{ \App\Models\CollectionCase::bucketRange($b) }}</small></span>
                        <span>{{ $row?->total ?? 0 }} cases · {{ $inr($row?->amount ?? 0) }}</span>
                    </div>
                    <div class="progress" style="height:7px;"><div class="progress-bar" style="width: {{ round(($row?->amount ?? 0) / $maxAmt * 100) }}%; background: var(--gold, #B8923A);"></div></div>
                </div>
            @endforeach
            <div class="collapse" id="moreBuckets">
            @foreach(\App\Models\CollectionCase::BUCKETS_MORE as $b)
                @php $row = $byBucket[$b] ?? null; @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="fw-semibold">Bucket {{ $b }} <small class="text-muted fw-normal">{{ \App\Models\CollectionCase::bucketRange($b) }}</small></span>
                        <span>{{ $row?->total ?? 0 }} cases · {{ $inr($row?->amount ?? 0) }}</span>
                    </div>
                    <div class="progress" style="height:7px;"><div class="progress-bar" style="width: {{ round(($row?->amount ?? 0) / $maxAmt * 100) }}%; background: var(--gold, #B8923A);"></div></div>
                </div>
            @endforeach
            </div>
            <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="collapse" data-bs-target="#moreBuckets" onclick="this.textContent = this.textContent.indexOf('Show') === 0 ? 'Hide buckets 7-12' : 'Show buckets 7-12'">Show buckets 7-12</button>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="content-card h-100">
            <h6 class="fw-bold mb-1">Top Collectors – This Month</h6>
            <p class="text-muted small mb-3">Verified collections</p>
            @forelse($topCollectors as $t)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <span><i class="bi bi-person me-2 text-muted"></i>{{ $t->collector?->name_as_per_aadhaar ?: 'Unknown' }}</span>
                    <span class="text-end"><strong>{{ $inr($t->total) }}</strong><br><small class="text-muted">{{ $t->receipts }} receipts</small></span>
                </div>
            @empty
                <p class="text-muted small mb-0">No verified collections this month yet.</p>
            @endforelse
        </div>
    </div>
    <div class="col-xl-4">
        <div class="content-card h-100">
            <h6 class="fw-bold mb-1">Cases by Status</h6>
            <p class="text-muted small mb-3">All cases</p>
            @forelse(\App\Models\CollectionCase::STATUSES as $k => $label)
                <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                    <span>{{ $label }}</span><span class="badge bg-light text-dark border">{{ $byStatus[$k] ?? 0 }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="row g-3 mb-3">

    {{-- Employees by type + branch --}}
    <div class="col-xl-8">
        <div class="content-card h-100">
            <div class="row g-4">
                <div class="col-md-5">
                    <h6 class="fw-bold mb-1">Employees by Type</h6>
                    <p class="text-muted small mb-3">FOS, TCO, Team Leader and others</p>
                    @forelse($byType as $type => $count)
                        <div class="mb-3">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="fw-semibold">{{ $type }}</span><span>{{ $count }}</span>
                            </div>
                            <div class="progress" style="height:7px;">
                                <div class="progress-bar" style="width: {{ $totalEmployees ? round($count / $totalEmployees * 100) : 0 }}%; background: var(--gold, #B8923A);"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No employee types recorded yet.</p>
                    @endforelse
                </div>

                <div class="col-md-7">
                    <h6 class="fw-bold mb-1">Employees by Branch</h6>
                    <p class="text-muted small mb-3">Team strength in each branch</p>
                    @forelse($byBranch as $branch => $count)
                        <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                            <span><i class="bi bi-geo-alt me-2 text-muted"></i>{{ $branch }}</span>
                            <span class="badge bg-light text-dark border">{{ $count }}</span>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">No branch data recorded yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    @unless($isAdminView)
    {{-- Quick actions (only what the manager is allowed to do) --}}
    <div class="col-xl-4">
        <div class="content-card h-100">
            <h6 class="fw-bold mb-1">Manager Activities</h6>
            <p class="text-muted small mb-4">Frequently used operations</p>

            @can('cases.create')
                <a href="{{ route('cases.create') }}" class="quick-action">
                    <i class="bi bi-briefcase"></i><span>Add Case</span><i class="bi bi-chevron-right ms-auto"></i>
                </a>
            @endcan
            @can('cases.import')
                <a href="{{ route('cases.import') }}" class="quick-action">
                    <i class="bi bi-upload"></i><span>Import Cases</span><i class="bi bi-chevron-right ms-auto"></i>
                </a>
            @endcan
            @can('allocations.view')
                <a href="{{ route('allocations.index') }}" class="quick-action">
                    <i class="bi bi-folder2-open"></i><span>Allocate Cases</span><i class="bi bi-chevron-right ms-auto"></i>
                </a>
            @endcan
            @can('followups.view')
                <a href="{{ route('follow-ups.index') }}" class="quick-action">
                    <i class="bi bi-telephone-outbound"></i><span>Follow-ups</span><i class="bi bi-chevron-right ms-auto"></i>
                </a>
            @endcan
            @can('collections.view')
                <a href="{{ route('collections.index') }}" class="quick-action">
                    <i class="bi bi-cash-stack"></i><span>Collections</span><i class="bi bi-chevron-right ms-auto"></i>
                </a>
            @endcan
            @can('employees.create')
                <a href="{{ route('employees.create') }}" class="quick-action">
                    <i class="bi bi-person-plus"></i><span>Add Employee</span><i class="bi bi-chevron-right ms-auto"></i>
                </a>
            @endcan
            @can('employees.view')
                <a href="{{ route('employees.index') }}" class="quick-action">
                    <i class="bi bi-people"></i><span>Employee Master</span><i class="bi bi-chevron-right ms-auto"></i>
                </a>
            @endcan
        </div>
    </div>
    @endunless
</div>

@endsection
