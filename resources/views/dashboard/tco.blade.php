
@extends('layouts.app')

@section('title', 'TCO Dashboard')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <h2 class="fw-bold">TCO Dashboard</h2>
        <p class="text-muted">Manage customer calls, follow-ups, PTP commitments and collection activities.</p>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Allocated Cases</p>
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

    {{-- Daily Calling Summary --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Daily Calling Summary</h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-0">
                Total calls, connected calls, not connected calls and customer responses will appear here.
            </p>
        </div>
    </div>

    {{-- Customer Activities --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Customer Activities</h5>
        </div>

        <div class="card-body">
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
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Collection Activities</h5>
        </div>

        <div class="card-body">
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
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <h5 class="mb-0">Today's Follow-ups</h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-0">
                Customer follow-up schedule and pending PTP commitments will appear here.
            </p>
        </div>
    </div>

</div>
@endsection
