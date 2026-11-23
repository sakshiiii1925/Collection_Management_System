@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-heading', 'Dashboard Overview')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="page-title">Dashboard Overview</h2>
        <p class="page-subtitle mb-0">
            Welcome to Collection Pro Management System
        </p>
    </div>

    <div class="d-flex gap-2">
        <button class="btn btn-light border">
            <i class="bi bi-calendar3 me-2"></i>
            {{ date('d M Y') }}
        </button>
        <button class="btn-primary-custom">
            <i class="bi bi-download me-2"></i>
            Export Report
        </button>
    </div>
</div>

{{-- STATISTICS CARDS --}}

<div class="row g-3 mb-4">

    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Total Employees</p>
                    <h3 class="fw-bold mb-1">0</h3>
                    <small class="text-muted">Registered employees</small>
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
                    <p class="text-muted mb-2">Total Branches</p>
                    <h3 class="fw-bold mb-1">0</h3>
                    <small class="text-muted">Active branches</small>
                </div>
                <div class="stat-icon teal">
                    <i class="bi bi-building"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Total Allocations</p>
                    <h3 class="fw-bold mb-1">0</h3>
                    <small class="text-muted">Assigned cases</small>
                </div>
                <div class="stat-icon orange">
                    <i class="bi bi-folder2-open"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Total Collection</p>
                    <h3 class="fw-bold mb-1">₹0</h3>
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
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h6 class="fw-bold mb-1">Collection Overview</h6>
                    <small class="text-muted">Collection performance summary</small>
                </div>
                <span class="badge bg-light text-dark">This Month</span>
            </div>

            <div class="empty-chart">
                <i class="bi bi-bar-chart-line"></i>
                <h6>No Collection Data Available</h6>
                <p>Collection statistics will appear here after data entry.</p>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="content-card h-100">
            <h6 class="fw-bold mb-1">Quick Actions</h6>
            <p class="text-muted small mb-4">Frequently used modules</p>

            <a href="#" class="quick-action">
                <i class="bi bi-person-plus"></i>
                <span>Add New Employee</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

            <a href="#" class="quick-action">
                <i class="bi bi-building-add"></i>
                <span>Add Agency / Branch</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

            <a href="#" class="quick-action">
                <i class="bi bi-file-earmark-arrow-up"></i>
                <span>Upload Allocation</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

            <a href="#" class="quick-action">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>View Reports</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>
        </div>
    </div>

</div>

<div class="content-card mt-3">
    <h6 class="fw-bold mb-1">Recent Activities</h6>
    <p class="text-muted small mb-4">Latest system activities</p>

    <div class="empty-activity">
        <i class="bi bi-clock-history"></i>
        <p class="mb-0">No recent activities available.</p>
    </div>
</div>

@endsection
