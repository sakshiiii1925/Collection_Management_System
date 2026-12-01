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


@if($isAdminView)
<div class="content-card mb-4">
    <h6 class="fw-bold mb-1">Role Dashboards</h6>
    <p class="text-muted small mb-3">As admin you can open every role's dashboard and pick any person to see exactly what they see.</p>
    <div class="d-flex flex-wrap gap-2">
        @foreach(['manager.dashboard' => 'Manager', 'branch-manager.dashboard' => 'Branch Manager', 'product-manager.dashboard' => 'Product Manager', 'tco-manager.dashboard' => 'TCO Manager', 'team-leader.dashboard' => 'Team Leader', 'fos.dashboard' => 'FOS', 'tco.dashboard' => 'Tele Caller (TCO)', 'hr-executive.dashboard' => 'HR Executive'] as $rt => $lbl)
            @if(Route::has($rt))<a href="{{ route($rt) }}" class="btn btn-light border btn-sm">{{ $lbl }}</a>@endif
        @endforeach
    </div>
</div>
@endif
{{-- STATISTICS (live data) --}}
<div class="row g-3 mb-4">
    @php
        $cards = [
            ['Total Employees', $totalEmployees, $activeEmployees . ' active · ' . $inactiveEmployees . ' inactive', 'bi-people', 'blue'],
            ['Login Created', $withLogin, $withoutLogin . ' without login', 'bi-person-check', 'teal'],
            ['Documents Pending', $pendingDocs, 'Employees awaiting verification', 'bi-file-earmark-text', 'orange'],
            ['Agencies / Branches', $agencyCount . ' / ' . $branchCount, 'Registered in the system', 'bi-diagram-3', 'green'],
        ];
    @endphp
    @foreach($cards as [$label, $value, $note, $icon, $color])
        <div class="col-xl-3 col-md-6">
            <div class="content-card">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-2">{{ $label }}</p>
                        <h3 class="fw-bold mb-1">{{ $value }}</h3>
                        <small class="text-muted">{{ $note }}</small>
                    </div>
                    <div class="stat-icon {{ $color }}"><i class="bi {{ $icon }}"></i></div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- COLLECTION KPIs (live data) --}}
<div class="row g-3 mb-4">
    @php
        $inr = fn ($v) => '₹' . number_format($v, 0);
        $kpis = [
            ['Active Cases', $activeCases, $unallocatedCases . ' unallocated · ' . $totalCases . ' total', 'bi-briefcase', 'blue', auth()->user()->can('allocations.view') ? route('allocations.index', ['allocation' => 'all']) : null],
            ['Outstanding', $inr($totalOutstanding), 'On active cases', 'bi-exclamation-circle', 'orange', null],
            ['Collected This Month', $inr($monthCollected), 'Today ' . $inr($todayCollected) . ' · ' . $collectionEfficiency . '% recovered', 'bi-cash-stack', 'green', auth()->user()->can('collections.view') ? route('collections.index') : null],
            ['Awaiting Verification', $pendingReceiptCount, $inr($pendingReceiptAmount) . ' in receipts', 'bi-patch-check', 'teal', auth()->user()->can('collections.view') ? route('collections.index', ['status' => 'pending']) : null],
            ['Follow-ups Today', $followUpsToday, $followUpsOverdue . ' overdue', 'bi-telephone-outbound', 'blue', auth()->user()->can('followups.view') ? route('follow-ups.index', ['tab' => $followUpsOverdue ? 'overdue' : 'today']) : null],
            ['Promises Due', $promisesDue, 'Promise-to-pay date reached', 'bi-hourglass-split', 'orange', null],
            ['Allocated Cases', $allocatedCases, 'With an FOS / TCO', 'bi-folder2-open', 'teal', auth()->user()->can('allocations.view') ? route('allocations.index', ['allocation' => 'allocated']) : null],
            ['Needs Allocation', $unallocatedCases, 'Active cases with no owner', 'bi-person-exclamation', 'orange', auth()->user()->can('allocations.view') ? route('allocations.index') : null],
        ];
    @endphp
    @foreach($kpis as [$label, $value, $note, $icon, $color, $link])
        <div class="col-xl-3 col-md-6">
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
            <h6 class="fw-bold mb-1">Outstanding by Bucket</h6>
            <p class="text-muted small mb-3">Active cases by days past due</p>
            @php $maxAmt = max(1, (float) $byBucket->max('amount')); @endphp
            @foreach(\App\Models\CollectionCase::BUCKETS as $b)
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
            @can('branches.view')
                <a href="{{ route('branches.index') }}" class="quick-action">
                    <i class="bi bi-diagram-3"></i><span>Branches</span><i class="bi bi-chevron-right ms-auto"></i>
                </a>
            @endcan
            @can('agencies.view')
                <a href="{{ route('agencies.index') }}" class="quick-action">
                    <i class="bi bi-buildings"></i><span>Agencies</span><i class="bi bi-chevron-right ms-auto"></i>
                </a>
            @endcan
        </div>
    </div>
</div>

{{-- Recent employees --}}
<div class="content-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h6 class="fw-bold mb-1">Recently Added Employees</h6>
            <p class="text-muted small mb-0">Latest 6 employee records</p>
        </div>
        @can('employees.view')
            <a href="{{ route('employees.index') }}" class="btn btn-light border btn-sm">View All</a>
        @endcan
    </div>

    @if($recentEmployees->isEmpty())
        <div class="empty-activity"><i class="bi bi-people"></i><p class="mb-0">No employees added yet.</p></div>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Employee ID</th><th>Name</th><th>Designation</th><th>Type</th><th>Branch</th><th>Status</th></tr></thead>
                <tbody>
                @foreach($recentEmployees as $e)
                    <tr>
                        <td>{{ $e->employee_id }}</td>
                        <td>
                            @can('employees.view')
                                <a href="{{ route('employees.show', $e) }}" class="text-decoration-none fw-semibold">{{ $e->name_as_per_aadhaar }}</a>
                            @else
                                {{ $e->name_as_per_aadhaar }}
                            @endcan
                        </td>
                        <td>{{ $e->designation ?: '-' }}</td>
                        <td>{{ $e->officeDetails?->employee_type ?: '-' }}</td>
                        <td>{{ $e->officeDetails?->branch_name ?: '-' }}</td>
                        <td><span class="badge {{ $e->employee_status === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">{{ ucfirst($e->employee_status) }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

@can('collections.view')
<div class="content-card mt-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h6 class="fw-bold mb-1">Recent Collections</h6><p class="text-muted small mb-0">Latest 6 receipts</p></div>
        <a href="{{ route('collections.index') }}" class="btn btn-light border btn-sm">View All</a>
    </div>
    @if($recentReceipts->isEmpty())
        <div class="empty-activity"><i class="bi bi-cash-stack"></i><p class="mb-0">No collections recorded yet.</p></div>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Receipt</th><th>Date</th><th>Case</th><th class="text-end">Amount</th><th>Collected by</th><th>Status</th></tr></thead>
                <tbody>
                @foreach($recentReceipts as $r)
                    <tr>
                        <td>{{ $r->receipt_no }}</td>
                        <td>{{ $r->collected_on->format('d M Y') }}</td>
                        <td>{{ $r->case?->case_no }} <small class="text-muted">{{ $r->case?->customer_name }}</small></td>
                        <td class="text-end">₹{{ number_format($r->amount, 2) }}</td>
                        <td>{{ $r->collector?->name_as_per_aadhaar ?: '-' }}</td>
                        <td>@include('collections.status-badge', ['status' => $r->status])</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endcan

@endsection
