
@extends('layouts.app')

@section('title', 'TEAM LEADER Dashboard')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <h2 class="fw-bold">TEAM LEADER Dashboard</h2>
        <p class="text-muted">Monitor team activities, case allocation, follow-ups and collection performance.</p>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Team Members</p>
                    <h3 class="fw-bold">—</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Assigned Cases</p>
                    <h3 class="fw-bold">—</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Today's Follow-ups</p>
                    <h3 class="fw-bold">—</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Team Today's Collection</p>
                    <h3 class="fw-bold">₹ —</h3>
                </div>
            </div>
        </div>

    </div>

    {{-- Team Overview --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Team Overview</h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-0">
                Team members, active cases, pending follow-ups and daily activities will appear here.
            </p>
        </div>
    </div>

    {{-- Team Operations --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Team Operations</h5>
        </div>

        <div class="card-body">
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
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Team Collection & Performance</h5>
        </div>

        <div class="card-body">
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
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <h5 class="mb-0">Recent Team Activities</h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-0">
                Recent team tasks, case updates and collection activities will appear here.
            </p>
        </div>
    </div>

</div>
@endsection
