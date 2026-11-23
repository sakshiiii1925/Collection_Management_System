
@extends('layouts.app')

@section('title', 'Branch Manager Dashboard')
@section('page-heading', 'Branch Manager Dashboard')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="page-title">Branch Manager Dashboard</h2>
        <p class="page-subtitle mb-0">
            Welcome to Collection Pro – Branch Operations
        </p>
    </div>

    <button class="btn btn-light border">
        <i class="bi bi-calendar3 me-2"></i>
        {{ date('d M Y') }}
    </button>
</div>

{{-- BRANCH STATISTICS --}}

<div class="row g-3 mb-4">

    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Branch Employees</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Active branch employees</small>
                </div>
                <div class="stat-icon blue">
                    <i class="bi bi-people"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Allocated Cases</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Branch assigned cases</small>
                </div>
                <div class="stat-icon teal">
                    <i class="bi bi-folder2-open"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Pending Cases</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Cases pending action</small>
                </div>
                <div class="stat-icon orange">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Branch Collection</p>
                    <h3 class="fw-bold mb-1">₹—</h3>
                    <small class="text-muted">Verified collection</small>
                </div>
                <div class="stat-icon green">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>

</div>

{{-- MAIN CONTENT --}}

<div class="row g-3">

    <div class="col-xl-8">
        <div class="content-card h-100">

            <h6 class="fw-bold mb-1">Branch Collection Overview</h6>
            <p class="text-muted small mb-4">
                Branch-wise collection performance
            </p>

            <div class="empty-chart">
                <i class="bi bi-bar-chart-line"></i>
                <h6>No Collection Data Available</h6>
                <p>Branch collection statistics will appear here after data entry.</p>
            </div>

        </div>
    </div>

    <div class="col-xl-4">
        <div class="content-card h-100">

            <h6 class="fw-bold mb-1">Branch Operations</h6>
            <p class="text-muted small mb-4">
                Frequently used branch modules
            </p>

            <a href="#" class="quick-action">
                <i class="bi bi-people"></i>
                <span>Employee Management</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

            <a href="#" class="quick-action">
                <i class="bi bi-folder2-open"></i>
                <span>Case Allocation</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

            <a href="#" class="quick-action">
                <i class="bi bi-cash-stack"></i>
                <span>Collection Monitoring</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

            <a href="#" class="quick-action">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>Branch Reports</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

        </div>
    </div>

</div>

{{-- BRANCH PERFORMANCE --}}

<div class="content-card mt-3">

    <h6 class="fw-bold mb-1">Branch Team Performance</h6>
    <p class="text-muted small mb-4">
        Employee-wise branch performance summary
    </p>

    <div class="empty-activity">
        <i class="bi bi-building"></i>
        <p class="mb-0">No branch performance data available.</p>
    </div>

</div>

@endsection
