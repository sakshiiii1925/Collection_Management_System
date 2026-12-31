@extends('layouts.app')

@section('title', 'Case ' . $case->case_no)
@section('page-heading', 'Cases')

@section('content')
@php
    $money = function ($value) {
        if ($value === null || $value === '') {
            return '₹0.00';
        }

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
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">{{ $case->case_no }} · {{ $case->customer_name }}</h4>
            <p class="text-muted mb-0">@include('partials.case-status', ['status' => $case->status])
                <span class="ms-2">DPD {{ $case->dpd }} ({{ $case->bucket }})</span></p>
        </div>
        <div class="d-flex gap-2">
            @can('collections.create')
                @if($case->isActive())
                    <a href="{{ route('collections.create', ['case' => $case->id]) }}" class="btn btn-success"><i class="bi bi-cash-stack me-1"></i> Record Collection</a>
                @endif
            @endcan
            @can('cases.edit')
                <a href="{{ route('cases.edit', $case) }}" class="btn btn-light border"><i class="bi bi-pencil me-1"></i> Edit</a>
            @endcan
            <a href="{{ route('allocations.index') }}" class="btn btn-light border">Back</a>
        </div>
    </div>

    @include('partials.flash')

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Total Due Amount</p><h4 class="fw-bold mb-0">{{ $money($case->outstanding_amount) }}</h4></div></div>
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Collected (verified)</p><h4 class="fw-bold mb-0 text-success">{{ $money($collected) }}</h4></div></div>
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Balance</p><h4 class="fw-bold mb-0">{{ $money($balance) }}</h4></div></div>
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">EMI</p><h4 class="fw-bold mb-0">{{ $case->emi_amount ? $money($case->emi_amount) : '-' }}</h4></div></div>
    </div>

    <div class="row g-3">
        <div class="col-xl-4">
            <div class="content-card mb-3">
                <h6 class="fw-bold mb-3">Customer & Loan</h6>
                <dl class="row small mb-0">
                    <dt class="col-5">Mobile</dt><dd class="col-7">{{ $case->mobile ?: '-' }}</dd>
                    <dt class="col-5">Alt. Mobile</dt><dd class="col-7">{{ $case->alternate_mobile ?: '-' }}</dd>
                    <dt class="col-5">Loan A/c</dt><dd class="col-7">{{ $case->loan_account_no ?: '-' }}</dd>
                    <dt class="col-5">Finance</dt><dd class="col-7">{{ $case->finance_name ?: '-' }}</dd>
                    <dt class="col-5">Product</dt><dd class="col-7">{{ $case->product ?: '-' }}</dd>
                    <dt class="col-5">Branch</dt><dd class="col-7">{{ $case->branch?->name ?: '-' }}</dd>
                    <dt class="col-5">Address</dt><dd class="col-7">{{ trim(($case->address ?: '') . ' ' . ($case->city ?: '') . ' ' . ($case->pincode ?: '')) ?: '-' }}</dd>
                    <dt class="col-5">Last follow-up</dt><dd class="col-7">{{ $case->last_follow_up_on?->format('d M Y') ?: '-' }}</dd>
                </dl>
            </div>

            <div class="content-card">
                <h6 class="fw-bold mb-3">Allocation</h6>
                @php $live = $case->allocations->whereNull('released_at'); @endphp
                @forelse($live as $a)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <div><span class="badge bg-light text-dark border me-1">{{ $a->role_type }}</span>{{ $a->employee?->name_as_per_aadhaar }}
                            <br><small class="text-muted">since {{ $a->allocated_at->format('d M Y') }}</small></div>
                        @can('allocations.assign')
                            <form method="POST" action="{{ route('allocations.release', $a) }}" onsubmit="return confirm('Release this case?')">
                                @csrf <button class="btn btn-sm btn-light border text-danger" title="Release"><i class="bi bi-x-lg"></i></button>
                            </form>
                        @endcan
                    </div>
                @empty
                    <p class="text-muted small mb-0">Not allocated yet.
                        @can('allocations.assign') <a href="{{ route('allocations.index') }}">Go to Allocation</a>@endcan</p>
                @endforelse
                @if($case->allocations->whereNotNull('released_at')->isNotEmpty())
                    <details class="mt-3 small"><summary class="text-muted">History</summary>
                        @foreach($case->allocations->whereNotNull('released_at') as $a)
                            <div class="py-1">{{ $a->role_type }} · {{ $a->employee?->name_as_per_aadhaar }}
                                <span class="text-muted">({{ $a->allocated_at->format('d M') }} – {{ $a->released_at->format('d M Y') }})</span></div>
                        @endforeach
                    </details>
                @endif
            </div>
        </div>

        <div class="col-xl-8">
            @include('cases._customer-response')
            <div class="content-card mb-3">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0">Follow-ups</h6>
                </div>
                @can('followups.create')
                    @if($case->isActive())
                    <form method="POST" action="{{ route('follow-ups.store', $case) }}" class="row g-2 mb-3">
                        @csrf
                        <div class="col-md-3"><input type="date" name="due_date" min="{{ date('Y-m-d') }}" value="{{ date('Y-m-d') }}" class="form-control form-control-sm" required></div>
                        <div class="col-md-2">
                            <select name="mode" class="form-select form-select-sm">
                                @foreach(\App\Models\FollowUp::MODES as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-5"><input type="text" name="remarks" class="form-control form-control-sm" placeholder="Note (optional)"></div>
                        <div class="col-md-2"><button class="btn btn-sm btn-primary w-100">Schedule</button></div>
                    </form>
                    @endif
                @endcan

                @forelse($case->followUps as $f)
                    <div class="border-bottom py-2">
                        <div class="d-flex justify-content-between flex-wrap gap-2">
                            <div>
                                <strong>{{ \App\Models\FollowUp::MODES[$f->mode] ?? $f->mode }}</strong>
                                <span class="text-muted small">due {{ $f->due_date->format('d M Y') }}</span>
                                @if($f->status === 'pending')
                                    <span class="badge {{ $f->isOverdue() ? 'bg-danger' : 'bg-warning text-dark' }}">{{ $f->isOverdue() ? 'Overdue' : 'Pending' }}</span>
                                @elseif($f->status === 'completed')
                                    <span class="badge bg-success">{{ $f->resultLabel() ?: 'Done' }}</span>
                                @else
                                    <span class="badge bg-secondary">Cancelled</span>
                                @endif
                                @if($f->promise_date)
                                    <span class="small">· promised {{ $money($f->promise_amount) }} on {{ $f->promise_date->format('d M Y') }}</span>
                                @endif
                                <div class="small text-muted">{{ $f->employee?->name_as_per_aadhaar ?: 'Unassigned' }}@if($f->remarks) · {{ $f->remarks }}@endif</div>
                            </div>
                            @if($f->status === 'pending')
                                @can('followups.edit')
                                    <div class="d-flex gap-1">
                                        <button class="btn btn-sm btn-light border" data-bs-toggle="collapse" data-bs-target="#done{{ $f->id }}">Record result</button>
                                        <form method="POST" action="{{ route('follow-ups.cancel', $f) }}">@csrf @method('PUT')
                                            <button class="btn btn-sm btn-light border text-danger" title="Cancel"><i class="bi bi-x-lg"></i></button></form>
                                    </div>
                                @endcan
                            @endif
                        </div>
                        @if($f->status === 'pending')
                            @can('followups.edit')
                            <div class="collapse mt-2" id="done{{ $f->id }}">
                                @include('followups.complete-form', ['f' => $f])
                            </div>
                            @endcan
                        @endif
                    </div>
                @empty
                    <p class="text-muted small mb-0">No follow-ups yet.</p>
                @endforelse
            </div>

            <div class="content-card">
                <h6 class="fw-bold mb-3">Collections</h6>
                @forelse($case->receipts as $r)
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2">
                        <div>
                            <strong>{{ $r->receipt_no }}</strong> · {{ $money($r->amount) }}
                            <span class="text-muted small">{{ \App\Models\CollectionReceipt::MODES[$r->mode] ?? $r->mode }} · {{ $r->collected_on->format('d M Y') }} · {{ $r->collector?->name_as_per_aadhaar ?: '-' }}</span>
                        </div>
                        @include('collections.status-badge', ['status' => $r->status])
                    </div>
                @empty
                    <p class="text-muted small mb-0">No collections recorded.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
