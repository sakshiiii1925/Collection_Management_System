@extends('layouts.app')

@section('title', 'FOS Performance')
@section('page-heading', 'FOS Performance')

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
    <h2 class="page-title">FOS Performance</h2>
    <p class="page-subtitle mb-0">Visits, promises and collection of each FOS @if($everything)<span class="badge bg-primary-subtle text-primary ms-1">All FOS</span>@else · the FOS mapped to you @endif</p>
</div>

<div class="content-card mb-4">
    <h6 class="fw-bold mb-1">FOS-wise Performance</h6>
    <p class="text-muted small mb-3">Live cases, total due amount and verified collection this month</p>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Name</th><th class="text-end">Active Cases</th><th class="text-end">Total Due Amount</th><th class="text-end">Visits (today)</th><th class="text-end">Visits (month)</th><th class="text-end">Promises (month)</th><th class="text-end">Collected (today)</th><th class="text-end">Collected (month)</th><th></th></tr></thead>
        <tbody>
        @forelse($members as $m)
            <tr>
                <td class="fw-semibold">{{ $m->employee->name_as_per_aadhaar }}<br><small class="text-muted fw-normal">{{ $m->employee->employee_id }}</small></td>
                <td class="text-end">{{ $m->cases }}</td>
                <td class="text-end">{{ $inr($m->outstanding) }}</td>
                <td class="text-end">{{ $m->visitsToday }}</td><td class="text-end">{{ $m->visitsMonth }}</td><td class="text-end">{{ $m->promises }}</td>
                <td class="text-end">{{ $inr($m->today) }}</td>
                <td class="text-end">{{ $inr($m->collected) }}</td>
                <td class="text-end">@can('allocations.view')<a class="btn btn-sm btn-light border" href="{{ route('allocations.index', ['allocation' => 'allocated', 'employee_id' => $m->employee->id]) }}">Cases</a>@endcan</td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted py-4">No team members mapped yet. Map FOS to this person in FOS Mapping.</td></tr>
        @endforelse
        </tbody>
        @if($members->isNotEmpty())
        <tfoot><tr class="fw-bold"><td>Total</td><td class="text-end">{{ $members->sum('cases') }}</td><td class="text-end">{{ $inr($members->sum('outstanding')) }}</td><td class="text-end">{{ $members->sum('visitsToday') }}</td><td class="text-end">{{ $members->sum('visitsMonth') }}</td><td class="text-end">{{ $members->sum('promises') }}</td><td class="text-end">{{ $inr($members->sum('today')) }}</td><td class="text-end">{{ $inr($members->sum('collected')) }}</td><td></td></tr></tfoot>
        @endif
    </table></div>
</div>

<div class="content-card mb-4">
    <h6 class="fw-bold mb-1">FOS-wise Collection, Month-wise</h6>
    <p class="text-muted small mb-3">Verified collection of each FOS for the last 6 months</p>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>FOS</th>@foreach($fosMonthly['months'] as $mo)<th class="text-end">{{ $mo->format('M Y') }}</th>@endforeach<th class="text-end">Total</th></tr></thead>
        <tbody>
        @forelse($fosMonthly['rows'] as $r)
            <tr>
                <td class="fw-semibold">{{ $r->employee->name_as_per_aadhaar }}<br><small class="text-muted fw-normal">{{ $r->employee->employee_id }}</small></td>
                @foreach($fosMonthly['months'] as $mo)<td class="text-end">{{ $inr($r->byMonth[$mo->format('Y-m')]) }}</td>@endforeach
                <td class="text-end fw-semibold">{{ $inr($r->byMonth->sum()) }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="text-center text-muted py-4">No FOS mapped yet.</td></tr>
        @endforelse
        </tbody>
        @if($fosMonthly['rows']->isNotEmpty())
        <tfoot><tr class="fw-bold"><td>Total</td>@foreach($fosMonthly['months'] as $mo)<td class="text-end">{{ $inr($fosMonthly['rows']->sum(fn ($r) => $r->byMonth[$mo->format('Y-m')])) }}</td>@endforeach<td class="text-end">{{ $inr($fosMonthly['rows']->sum(fn ($r) => $r->byMonth->sum())) }}</td></tr></tfoot>
        @endif
    </table></div>
</div>
@endsection
