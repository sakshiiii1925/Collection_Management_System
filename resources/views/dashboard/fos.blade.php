
@extends('layouts.app')

@section('title', 'FOS Dashboard')

@section('content')

@php
    $inr = function ($value) {
        $value = number_format((float) $value, 2, '.', '');
        [$integer, $decimal] = explode('.', $value);

        if (strlen($integer) > 3) {
            $lastThree = substr($integer, -3);
            $remaining = substr($integer, 0, -3);
            $remaining = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);
            $integer = $remaining . ',' . $lastThree;
        }

        return '₹' . $integer . '.' . $decimal;
    };
@endphp
<div class="mb-4">
    <h2 class="page-title">FOS Dashboard</h2>
    <p class="page-subtitle mb-0">Manage field visits, customer meetings, field collection and expenses.</p>
</div>

    {{-- Summary Cards --}}
    <div class="row g-3 mb-4">

        <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Assigned Cases</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Cases assigned</small>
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
                    <p class="text-muted mb-2">Today's Visits</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Visits done today</small>
                </div>
                <div class="stat-icon teal">
                    <i class="bi bi-geo-alt"></i>
                </div>
            </div>
        </div>
    </div>

        <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Pending Visits</p>
                    <h3 class="fw-bold mb-1">—</h3>
                    <small class="text-muted">Visits yet to be done</small>
                </div>
                <div class="stat-icon orange">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
        </div>
    </div>

        <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <div class="d-flex justify-content-between">
                <div>
                    <p class="text-muted mb-2">Today's Collection</p>
                    <h3 class="fw-bold mb-1">{{ $inr($stats['todayCollected'] ?? 0) }}</h3>
                    <small class="text-muted">Collected today</small>
                </div>
                <div class="stat-icon green">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
        </div>
    </div>

    </div>

    {{-- Field Visit Overview --}}
    <div class="content-card mb-4">
        <h6 class="fw-bold mb-3">Field Visit Overview</h6>
        <div>
            <p class="text-muted mb-0">
                Completed visits, pending visits and customer meeting details will appear here.
            </p>
        </div>
    </div>

    {{-- Field Operations --}}
    <div class="content-card mb-4">
        <h6 class="fw-bold mb-3">Field Operations</h6>
        <div>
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
    <div class="content-card mb-4">
        <h6 class="fw-bold mb-3">Collection & Expenses</h6>
        <div>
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
    <div class="content-card">
        <h6 class="fw-bold mb-3">Today's Visit Schedule</h6>
        <div>
            <p class="text-muted mb-0">
                Today's customer visit schedule and pending field activities will appear here.
            </p>
        </div>
    </div>

@endsection
