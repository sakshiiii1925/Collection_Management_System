
@extends('layouts.app')

@section('title', 'TCO Manager Dashboard')

@section('content')
<div class="mb-4">
    <h2 class="page-title">TCO Manager Dashboard</h2>
    <p class="page-subtitle mb-0">Manage TCO team, calling activities and collection performance.</p>
</div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">

        <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Total TCO Members</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">TCO team members</small>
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

    {{-- Calling Overview --}}
    <div class="content-card mb-4">
        <h6 class="fw-bold mb-3">Team Calling Overview</h6>
        <div>
            <p class="text-muted mb-0">
                TCO calling performance and follow-up summary will appear here.
            </p>
        </div>
    </div>

    {{-- TCO Operations --}}
    <div class="content-card mb-4">
        <h6 class="fw-bold mb-3">TCO Team Operations</h6>
        <div>
            <div class="row g-3">

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        TCO Team Management
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        Calling Activities
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        Follow-up Management
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        TCO Performance Reports
                    </a>
                </div>

            </div>
        </div>
    </div>

    {{-- Team Performance --}}
    <div class="content-card">
        <h6 class="fw-bold mb-3">TCO Team Performance</h6>
        <div>
            <p class="text-muted mb-0">
                Individual TCO targets, calls, follow-ups and collection performance will appear here.
            </p>
        </div>
    </div>

@endsection
