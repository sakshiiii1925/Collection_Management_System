@extends('layouts.app')
@section('title', 'Collections')
@section('page-heading', 'Collection')

@section('content')
@php
    $money = function ($value) {
        $formatted = number_format((float) $value, 2, '.', '');
        [$integer, $decimal] = explode('.', $formatted);

        if (strlen($integer) > 3) {
            $lastThree = substr($integer, -3);
            $remaining = substr($integer, 0, -3);
            $remaining = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $remaining);
            $integer = $remaining . ',' . $lastThree;
        }

        return '₹' . $integer . '.' . $decimal;
    };
@endphp
<div class="container-fluid">
    @include('collections._tabs')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Collections</h4>
            <p class="text-muted mb-0">Receipts recorded by field and tele-calling staff</p>
        </div>
        <div class="d-flex gap-2">
            @can('collections.export')
                <a href="{{ route('collections.export', request()->query()) }}" class="btn btn-light border"><i class="bi bi-download me-1"></i> Export CSV</a>
            @endcan
            @can('collections.create')
                <a href="{{ route('collections.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Record Collection</a>
            @endcan
        </div>
    </div>

    @include('partials.flash')

    <div class="row g-3 mb-3">

    {{-- Verified Card --}}
    <div class="col-md-4">
        <div class="content-card h-100" style="min-height: 115px;">
            <p class="text-muted mb-2">Verified</p>
            <h4 class="text-success mb-0">
                {{ $money($totals['verified']) }}
            </h4>
        </div>
    </div>

    {{-- Awaiting Verification Card --}}
    <div class="col-md-4">
        <div class="content-card h-100" style="min-height: 115px;">
            <p class="text-muted mb-2">Awaiting verification</p>
            <h4 class="text-danger mb-0">
                {{ $money($totals['pending']) }}
            </h4>
            <small class="text-muted mt-1">
                {{ $totals['pending_count'] }} receipt(s)
            </small>
        </div>
    </div>

</div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2">
                <div class="col-md-3"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Receipt, case no, customer"></div>
                <div class="col-md-2">
                    <select name="status" class="form-select"><option value="">All statuses</option>
                        @foreach(['pending', 'verified', 'rejected'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
                </div>
                <div class="col-md-2">
                    <select name="collected_by" class="form-select"><option value="">All collectors</option>
                        @foreach($staff as $s)<option value="{{ $s->id }}" @selected((string) request('collected_by') === (string) $s->id)>{{ $s->name_as_per_aadhaar }}</option>@endforeach</select>
                </div>
                <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" title="From"></div>
                <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" title="To"></div>
                <div class="col-md-1 d-flex gap-1"><button class="btn btn-primary"><i class="bi bi-search"></i></button></div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Receipt</th><th>Date</th><th>Case</th><th class="text-end">Amount</th><th>Mode</th><th>Collected by</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @forelse($receipts as $r)
                    <tr>
                        <td class="fw-semibold">{{ $r->receipt_no }}</td>
                        <td>{{ $r->collected_on->format('d M Y') }}</td>
                        <td><a href="{{ route('cases.show', $r->case) }}" class="text-decoration-none">{{ $r->case->case_no }}</a><br><small class="text-muted">{{ $r->case->customer_name }}</small></td>
                        <td class="text-end">{{ $money($r->amount) }}</td>
                        <td>{{ \App\Models\CollectionReceipt::MODES[$r->mode] ?? $r->mode }}<br><small class="text-muted">{{ $r->reference_no }}</small></td>
                        <td>{{ $r->collector?->name_as_per_aadhaar ?: '-' }}</td>
                        <td>@include('collections.status-badge', ['status' => $r->status])@if($r->status === 'rejected' && $r->remarks)<br><small class="text-muted">{{ $r->remarks }}</small>@endif</td>
                        <td class="text-end text-nowrap">
                            @if($r->status === 'pending')
                                @can('collections.verify')
                                    <form method="POST" action="{{ route('collections.verify', $r) }}" class="d-inline">@csrf
                                        <button class="btn btn-sm btn-success" title="Verify"><i class="bi bi-check-lg"></i></button></form>
                                    <button class="btn btn-sm btn-light border text-danger" title="Reject" data-bs-toggle="collapse" data-bs-target="#rej{{ $r->id }}"><i class="bi bi-x-lg"></i></button>
                                @endcan
                                @can('collections.edit')
                                    <form method="POST" action="{{ route('collections.destroy', $r) }}" class="d-inline" onsubmit="return confirm('Delete this receipt?')">@csrf @method('DELETE')
                                        <button class="btn btn-sm btn-light border" title="Delete"><i class="bi bi-trash"></i></button></form>
                                @endcan
                            @endif
                        </td>
                    </tr>
                    @if($r->status === 'pending')
                        @can('collections.verify')
                        <tr class="collapse" id="rej{{ $r->id }}"><td colspan="8">
                            <form method="POST" action="{{ route('collections.reject', $r) }}" class="d-flex gap-2">@csrf
                                <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Reason for rejection" required>
                                <button class="btn btn-sm btn-danger">Reject</button>
                            </form></td></tr>
                        @endcan
                    @endif
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5">No collections found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($receipts->hasPages())<div class="card-footer bg-white">{{ $receipts->links() }}</div>@endif
    </div>
</div>
@endsection
