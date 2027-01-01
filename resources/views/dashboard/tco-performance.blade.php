@extends('layouts.app')

@section('title', 'TCO Performance')
@section('page-heading', 'TCO Performance')

@section('content')

<div class="mb-4">
    <h2 class="page-title">TCO Performance</h2>
    <p class="page-subtitle mb-0">
        Monitor individual TCO allocation, outstanding and collection performance.
    </p>
</div>

{{-- Summary Cards --}}
@php
    $totalMembers = $members->count();
    $totalCases = $members->sum('cases');
    $totalOutstanding = $members->sum('outstanding');
    $totalCollected = $members->sum('collected');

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

<div class="row g-3 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <p class="text-muted mb-2">Total TCO Members</p>
            <h3 class="fw-bold mb-1">{{ $totalMembers }}</h3>
            <small class="text-muted">Active team records</small>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <p class="text-muted mb-2">Allocated Cases</p>
            <h3 class="fw-bold mb-1">{{ number_format($totalCases) }}</h3>
            <small class="text-muted">Currently active allocated cases</small>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <p class="text-muted mb-2">Total Outstanding</p>
            <h3 class="fw-bold mb-1">{{ $inr($totalOutstanding) }}</h3>
            <small class="text-muted">Outstanding amount</small>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="content-card">
            <p class="text-muted mb-2">This Month Collection</p>
            <h3 class="fw-bold mb-1">{{ $inr($totalCollected) }}</h3>
            <small class="text-muted">Verified collections</small>
        </div>
    </div>
</div>

{{-- TCO Performance Table --}}
<div class="content-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1">Individual TCO Performance</h5>
            <small class="text-muted">Current month's performance</small>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Sr. No.</th>
                    <th>Employee ID</th>
                    <th>TCO Name</th>
                    <th>Allocated Cases</th>
                    <th>Outstanding Amount</th>
                    <th>Today's Collection</th>
                    <th>Monthly Collection</th>
                </tr>
            </thead>

            <tbody>
                @forelse($members as $member)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $member->employee->employee_id ?? '—' }}</td>
                        <td>{{ $member->employee->name_as_per_aadhaar ?? '—' }}</td>
                        <td>{{ number_format($member->cases) }}</td>
                        <td>{{ $inr($member->outstanding) }}</td>
                        <td>{{ $inr($member->today) }}</td>
                        <td class="fw-bold">{{ $inr($member->collected) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">
                            No TCO performance records found.
                        </td>
                    </tr>
                @endforelse
            </tbody>

            @if($members->isNotEmpty())
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="3">Total</td>
                        <td>{{ number_format($totalCases) }}</td>
                        <td>{{ $inr($totalOutstanding) }}</td>
                        <td>{{ $inr($members->sum('today')) }}</td>
                        <td>{{ $inr($totalCollected) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>

@endsection
