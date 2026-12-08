@extends('layouts.app')

@section('title', 'Manager Approval Report')
@section('page-heading', 'Reports')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Manager Approval Report</h4>
            <p class="text-muted mb-0">Who approved or rejected collection receipts, how fast, and what is still waiting. Receipts collected {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}.</p>
        </div>
        @can('reports.export')
        <div class="d-flex gap-2">
            <a href="{{ route('reports.manager-checking.download', array_merge(request()->query(), ['status' => 'pending'])) }}" class="btn btn-outline-primary"><i class="bi bi-download me-1"></i> Manager Checking Sheet</a>
            <a href="{{ route('reports.manager-approval.download', request()->query()) }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download Excel</a>
        </div>
        @endcan
    </div>

    @include('reports._filters', ['route' => 'reports.manager-approval'])

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Approved</p><h4 class="fw-bold mb-0">{{ number_format($totals['approved_count']) }}</h4><small class="text-muted">₹{{ number_format($totals['approved_amount'], 2) }}</small></div></div>
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Rejected</p><h4 class="fw-bold mb-0">{{ number_format($totals['rejected_count']) }}</h4></div></div>
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Pending approval</p><h4 class="fw-bold mb-0">{{ number_format($totals['pending_count']) }}</h4><small class="text-muted">₹{{ number_format($totals['pending_amount'], 2) }}</small></div></div>
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Total receipts</p><h4 class="fw-bold mb-0">{{ number_format($totals['receipts']) }}</h4></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">Manager-wise checking <small class="text-muted fw-normal">(Manager as set in FOS Mapping)</small></div>
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size:.85rem;">
                <thead class="table-light"><tr>
                    <th>Manager</th><th class="text-end">Pending</th><th class="text-end">Pending ₹</th>
                    <th class="text-end">Approved</th><th class="text-end">Approved ₹</th><th class="text-end">Rejected</th><th></th>
                </tr></thead>
                <tbody>
                @forelse($byManager as $m)
                    <tr>
                        <td class="fw-semibold">{{ $m['manager'] }}</td>
                        <td class="text-end {{ $m['pending_count'] ? 'text-danger fw-semibold' : '' }}">{{ number_format($m['pending_count']) }}</td>
                        <td class="text-end">{{ number_format($m['pending_amount'], 2) }}</td>
                        <td class="text-end">{{ number_format($m['approved_count']) }}</td>
                        <td class="text-end">{{ number_format($m['approved_amount'], 2) }}</td>
                        <td class="text-end">{{ number_format($m['rejected_count']) }}</td>
                        @can('reports.export')
                        <td class="text-end"><a href="{{ route('reports.manager-checking.download', array_merge(request()->query(), ['status' => 'pending', 'manager' => $m['manager']])) }}" class="small">Download pending</a></td>
                        @else<td></td>@endcan
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No receipts in this period.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">By approver <small class="text-muted fw-normal">(who clicked approve / reject)</small></div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size:.85rem;">
                        <thead class="table-light"><tr>
                            <th>Manager</th><th class="text-end">Approved</th><th class="text-end">Approved ₹</th>
                            <th class="text-end">Rejected</th><th class="text-end">Rejected ₹</th><th class="text-end">Avg time (hrs)</th><th>Last action</th>
                        </tr></thead>
                        <tbody>
                        @forelse($managers as $m)
                            <tr>
                                <td class="fw-semibold">{{ $m['manager'] }}</td>
                                <td class="text-end">{{ number_format($m['approved_count']) }}</td>
                                <td class="text-end">{{ number_format($m['approved_amount'], 2) }}</td>
                                <td class="text-end">{{ number_format($m['rejected_count']) }}</td>
                                <td class="text-end">{{ number_format($m['rejected_amount'], 2) }}</td>
                                <td class="text-end">{{ $m['avg_hours'] ?? '-' }}</td>
                                <td>{{ $m['last_action']?->format('d M Y H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-5">No approvals or rejections in this period.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Pending ageing <small class="text-muted fw-normal">(days since collected)</small></div>
                <table class="table table-sm align-middle mb-0" style="font-size:.85rem;">
                    <thead class="table-light"><tr><th>Age</th><th class="text-end">Receipts</th><th class="text-end">Amount ₹</th></tr></thead>
                    <tbody>
                    @foreach($aging as $a)
                        <tr @class(['table-warning' => $a['bucket'] === '8+ days' && $a['count'] > 0])>
                            <td>{{ $a['bucket'] }}</td><td class="text-end">{{ number_format($a['count']) }}</td><td class="text-end">{{ number_format($a['amount'], 2) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
                @can('collections.verify')
                <div class="card-footer bg-white"><a href="{{ route('collections.approval') }}">Open Collection Approval →</a></div>
                @endcan
            </div>
        </div>
    </div>
</div>
@endsection
