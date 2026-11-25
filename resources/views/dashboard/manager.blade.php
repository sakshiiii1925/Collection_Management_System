
@extends('layouts.app')

@section('title', 'Manager Dashboard')
@section('page-heading', 'Manager Dashboard')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="page-title">Manager Dashboard</h2>
        <p class="page-subtitle mb-0">
            Welcome to Collection Pro – Operations Management
        </p>
    </div>

    <div>
        <button class="btn btn-light border">
            <i class="bi bi-calendar3 me-2"></i>
            {{ date('d M Y') }}
        </button>
    </div>
</div>

{{-- MANAGER STATISTICS --}}

<div class="row g-3 mb-4">

    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Team Members</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Assigned team members</small>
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
                    <small class="text-muted">Cases assigned to team</small>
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
                    <p class="text-muted mb-2">Today's Follow-ups</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Scheduled follow-ups</small>
                </div>
                <div class="stat-icon orange">
                    <i class="bi bi-telephone"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Today's Collection</p>
                    <h3 class="fw-bold mb-1">₹—</h3>
                    <small class="text-muted">Team collection amount</small>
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

            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h6 class="fw-bold mb-1">Team Collection Overview</h6>
                    <small class="text-muted">
                        Collection performance of your team
                    </small>
                </div>

                <span class="badge bg-light text-dark">This Month</span>
            </div>

            <div class="empty-chart">
                <i class="bi bi-bar-chart-line"></i>
                <h6>No Collection Data Available</h6>
                <p>Team collection statistics will appear here after data entry.</p>
            </div>

        </div>
    </div>

    <div class="col-xl-4">
        <div class="content-card h-100">

            <h6 class="fw-bold mb-1">Manager Activities</h6>
            <p class="text-muted small mb-4">
                Frequently used operations
            </p>

            <a href="#" class="quick-action">
                <i class="bi bi-people"></i>
                <span>Team Management</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

            <a href="#" class="quick-action">
                <i class="bi bi-person-plus"></i>
                <span>Employee Management</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

            <a href="#" class="quick-action">
                <i class="bi bi-folder-plus"></i>
                <span>Case Allocation</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

            <a href="#" class="quick-action">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>Collection Reports</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

        </div>
    </div>

</div>

{{-- TEAM PERFORMANCE --}}

<div class="content-card mt-3">

    <h6 class="fw-bold mb-1">Team Performance</h6>
    <p class="text-muted small mb-4">
        Employee-wise collection and performance summary
    </p>

    <div class="empty-activity">
        <i class="bi bi-people"></i>
        <p class="mb-0">No team performance data available.</p>
    </div>

</div>

@endsection
