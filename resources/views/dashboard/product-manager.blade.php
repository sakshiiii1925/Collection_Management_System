
@extends('layouts.app')

@section('title', 'Product Manager Dashboard')
@section('page-heading', 'Product Manager Dashboard')

@section('content')

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="page-title">Product Manager Dashboard</h2>
        <p class="page-subtitle mb-0">
            Welcome to Collection Pro – Product Management
        </p>
    </div>

    <button class="btn btn-light border">
        <i class="bi bi-calendar3 me-2"></i>
        {{ date('d M Y') }}
    </button>
</div>

{{-- PRODUCT STATISTICS --}}

<div class="row g-3 mb-4">

    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Total Products</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Registered products</small>
                </div>
                <div class="stat-icon blue">
                    <i class="bi bi-box-seam"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Active Products</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Currently active products</small>
                </div>
                <div class="stat-icon teal">
                    <i class="bi bi-check-circle"></i>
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
                    <small class="text-muted">Product-wise allocated cases</small>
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
                    <h3 class="fw-bold mb-1">₹—</h3>
                    <small class="text-muted">Product-wise collection</small>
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

            <h6 class="fw-bold mb-1">Product Collection Overview</h6>
            <p class="text-muted small mb-4">
                Product-wise collection performance
            </p>

            <div class="empty-chart">
                <i class="bi bi-bar-chart-line"></i>
                <h6>No Product Collection Data Available</h6>
                <p>Product collection statistics will appear here after data entry.</p>
            </div>

        </div>
    </div>

    <div class="col-xl-4">
        <div class="content-card h-100">

            <h6 class="fw-bold mb-1">Product Operations</h6>
            <p class="text-muted small mb-4">
                Frequently used product modules
            </p>

            <a href="#" class="quick-action">
                <i class="bi bi-box-seam"></i>
                <span>Product Management</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

            <a href="#" class="quick-action">
                <i class="bi bi-bank"></i>
                <span>Bank / NBFC Management</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

            <a href="#" class="quick-action">
                <i class="bi bi-folder2-open"></i>
                <span>Product-wise Allocation</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

            <a href="#" class="quick-action">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>Product Reports</span>
                <i class="bi bi-chevron-right ms-auto"></i>
            </a>

        </div>
    </div>

</div>

{{-- PRODUCT PERFORMANCE --}}

<div class="content-card mt-3">

    <h6 class="fw-bold mb-1">Product Performance</h6>
    <p class="text-muted small mb-4">
        Product-wise cases and collection summary
    </p>

    <div class="empty-activity">
        <i class="bi bi-box-seam"></i>
        <p class="mb-0">No product performance data available.</p>
    </div>

</div>

@endsection
