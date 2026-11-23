
@extends('layouts.app')

@section('title', 'TCO Manager Dashboard')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <h2 class="fw-bold">TCO Manager Dashboard</h2>
        <p class="text-muted">Manage TCO team, calling activities and collection performance.</p>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Total TCO Members</p>
                    <h3 class="fw-bold">—</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Today's Calls</p>
                    <h3 class="fw-bold">—</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Pending Follow-ups</p>
                    <h3 class="fw-bold">—</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Today's Collection</p>
                    <h3 class="fw-bold">₹ —</h3>
                </div>
            </div>
        </div>

    </div>

    {{-- Calling Overview --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Team Calling Overview</h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-0">
                TCO calling performance and follow-up summary will appear here.
            </p>
        </div>
    </div>

    {{-- TCO Operations --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">TCO Team Operations</h5>
        </div>

        <div class="card-body">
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
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <h5 class="mb-0">TCO Team Performance</h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-0">
                Individual TCO targets, calls, follow-ups and collection performance will appear here.
            </p>
        </div>
    </div>

</div>
@endsection
