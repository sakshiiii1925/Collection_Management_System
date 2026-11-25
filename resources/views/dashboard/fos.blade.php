
@extends('layouts.app')

@section('title', 'FOS Dashboard')

@section('content')
<div class="container-fluid">

    <div class="mb-4">
        <h2 class="fw-bold">FOS Dashboard</h2>
        <p class="text-muted">Manage field visits, customer meetings, field collection and expenses.</p>
    </div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">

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
                    <p class="text-muted mb-1">Today's Visits</p>
                    <h3 class="fw-bold">—</h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <p class="text-muted mb-1">Pending Visits</p>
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

    {{-- Field Visit Overview --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Field Visit Overview</h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-0">
                Completed visits, pending visits and customer meeting details will appear here.
            </p>
        </div>
    </div>

    {{-- Field Operations --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Field Operations</h5>
        </div>

        <div class="card-body">
            <div class="row g-3">

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        My Assigned Cases
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        Customer Visits
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        Visit Status Update
                    </a>
                </div>

                <div class="col-md-3">
                    <a href="#" class="btn btn-outline-primary w-100">
                        Customer Feedback
                    </a>
                </div>

            </div>
        </div>
    </div>

    {{-- Collection and Expenses --}}
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Collection & Expenses</h5>
        </div>

        <div class="card-body">
            <div class="row g-3">

                <div class="col-md-4">
                    <a href="#" class="btn btn-outline-success w-100">
                        Field Collection Entry
                    </a>
                </div>

                <div class="col-md-4">
                    <a href="#" class="btn btn-outline-success w-100">
                        Collection History
                    </a>
                </div>

                <div class="col-md-4">
                    <a href="#" class="btn btn-outline-success w-100">
                        Expense Entry
                    </a>
                </div>

            </div>
        </div>
    </div>

    {{-- Today's Visit Schedule --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white">
            <h5 class="mb-0">Today's Visit Schedule</h5>
        </div>
        <div class="card-body">
            <p class="text-muted mb-0">
                Today's customer visit schedule and pending field activities will appear here.
            </p>
        </div>
    </div>

</div>
@endsection
