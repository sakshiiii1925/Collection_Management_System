
@extends('layouts.app')

@section('title', 'TEAM LEADER Dashboard')

@section('content')
<div class="mb-4">
    <h2 class="page-title">TEAM LEADER Dashboard</h2>
    <p class="page-subtitle mb-0">Monitor team activities, case allocation, follow-ups and collection performance.</p>
</div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">

        <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Team Members</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Members in your team</small>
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
                    <p class="text-muted mb-2">Assigned Cases</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Cases assigned</small>
                </div>
                <div class="stat-icon teal">
                    <i class="bi bi-briefcase"></i>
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
                    <small class="text-muted">Follow-ups due today</small>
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
                    <p class="text-muted mb-2">Team Today's Collection</p>
                    <h3 class="fw-bold mb-1">₹ —</h3>
                    <small class="text-muted">Team collected today</small>
                </div>
                <div class="stat-icon green">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>

    </div>

    {{-- Team Overview --}}
    <div class="content-card mb-4">
        <h6 class="fw-bold mb-3">Team Overview</h6>
        <div>
            <p class="text-muted mb-0">
                Team members, active cases, pending follow-ups and daily activities will appear here.
            </p>
        </div>
    </div>

    {{-- Team Operations --}}
    <div class="content-card mb-4">
        <h6 class="fw-bold mb-3">Team Operations</h6>
        <div>
            <div class="row g-3">

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        Team Members
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        Case Allocation
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        Task Assignment
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        Follow-up Monitoring
                    </a>
                </div>

            </div>
        </div>
    </div>

    {{-- Team Collection --}}
    <div class="content-card mb-4">
        <h6 class="fw-bold mb-3">Team Collection & Performance</h6>
        <div>
            <div class="row g-3">

                <div class="col-md-6">
                    <a href="#" class="btn btn-outline-success w-100">
                        Collection Monitoring
                    </a>
                </div>

                <div class="col-md-6">
                    <a href="#" class="btn btn-outline-success w-100">
                        Team Performance Reports
                    </a>
                </div>

            </div>
        </div>
    </div>

    {{-- Team Activities --}}
    <div class="content-card">
        <h6 class="fw-bold mb-3">Recent Team Activities</h6>
        <div>
            <p class="text-muted mb-0">
                Recent team tasks, case updates and collection activities will appear here.
            </p>
        </div>
    </div>

@endsection
