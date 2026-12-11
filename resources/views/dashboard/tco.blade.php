
@extends('layouts.app')

@section('title', 'TCO Dashboard')

@section('content')
<div class="mb-4">
    <h2 class="page-title">TCO Dashboard</h2>
    <p class="page-subtitle mb-0">Manage customer calls, follow-ups, PTP commitments and collection activities.</p>
</div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">

        <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Allocated Cases</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Cases allocated</small>
                </div>
                <div class="stat-icon blue">
                    <i class="bi bi-briefcase"></i>
                </div>
            </div>
        </div>
    </div>

        <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Today's Calls</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Calls made today</small>
                </div>
                <div class="stat-icon teal">
                    <i class="bi bi-telephone"></i>
                </div>
            </div>
        </div>
    </div>

        <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Pending Follow-ups</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Follow-ups pending</small>
                </div>
                <div class="stat-icon orange">
                    <i class="bi bi-telephone-forward"></i>
                </div>
            </div>
        </div>
    </div>

        <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Today's Collection</p>
                    <h3 class="fw-bold mb-1">₹ —</h3>
                    <small class="text-muted">Collected today</small>
                </div>
                <div class="stat-icon green">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>

    </div>

    {{-- Daily Calling Summary --}}
    <div class="content-card mb-4">
        <h6 class="fw-bold mb-3">Daily Calling Summary</h6>
        <div>
            <p class="text-muted mb-0">
                Total calls, connected calls, not connected calls and customer responses will appear here.
            </p>
        </div>
    </div>

    {{-- Customer Activities --}}
    <div class="content-card mb-4">
        <h6 class="fw-bold mb-3">Customer Activities</h6>
        <div>
            <div class="row g-3">

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        My Allocated Cases
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        Customer Calling
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        Follow-up Management
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        PTP Management
                    </a>
                </div>

            </div>
        </div>
    </div>

    {{-- Collection Activities --}}
    <div class="content-card mb-4">
        <h6 class="fw-bold mb-3">Collection Activities</h6>
        <div>
            <div class="row g-3">

                <div class="col-md-4">
                    <a href="#" class="btn btn-outline-success w-100">
                        Collection Entry
                    </a>
                </div>

                <div class="col-md-4">
                    <a href="#" class="btn btn-outline-success w-100">
                        Collection History
                    </a>
                </div>

                <div class="col-md-4">
                    <a href="#" class="btn btn-outline-success w-100">
                        Daily Performance
                    </a>
                </div>

            </div>
        </div>
    </div>

    {{-- Today's Follow-ups --}}
    <div class="content-card">
        <h6 class="fw-bold mb-3">Today's Follow-ups</h6>
        <div>
            <p class="text-muted mb-0">
                Customer follow-up schedule and pending PTP commitments will appear here.
            </p>
        </div>
    </div>

@endsection
