@extends('layouts.app')

@section('title', 'Allocation')
@section('page-heading', 'Allocation')

@section('content')
<div class="container-fluid">
    <div class="mb-4 d-flex justify-content-between align-items-start flex-wrap gap-2">
      <div>
        <h4 class="fw-bold mb-1">Case Allocation</h4>
        <p class="text-muted mb-0">Assign cases to field officers (FOS) and tele-callers (TCO) &middot;
            <strong>{{ $unallocatedCount }}</strong> active case(s) unallocated</p>
      </div>
      <div class="d-flex gap-2">
        @can('cases.create')
            <a href="{{ route('cases.create') }}" class="btn btn-light border"><i class="bi bi-plus-lg me-1"></i> Add Case</a>
        @endcan
        @can('allocations.assign')
            <a href="{{ route('allocations.reallocation') }}" class="btn btn-light border"><i class="bi bi-arrow-left-right me-1"></i> FOS Reallocation</a>
            <a href="{{ route('allocations.import') }}" class="btn btn-primary"><i class="bi bi-upload me-1"></i> Upload Allocation File</a>
        @endcan
      </div>
    </div>

    @include('partials.flash')

    @php $mode = request('allocation', 'unallocated'); @endphp
    <div class="row g-3">
        <div class="col-xl-9">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <form method="GET" action="{{ route('allocations.index') }}" class="row g-2">
                        <div class="col-md-3"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Case no, customer, loan a/c"></div>
                        <div class="col-md-2">
                            <select name="allocation" class="form-select">
                                <option value="unallocated" @selected($mode === 'unallocated')>Unallocated</option>
                                <option value="allocated" @selected($mode === 'allocated')>Allocated</option>
                                <option value="all" @selected($mode === 'all')>All active</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="bucket" class="form-select">
                                <option value="">All buckets</option>
                                @foreach(\App\Models\CollectionCase::BUCKETS as $b)<option value="{{ $b }}" @selected(request('bucket') === $b)>Bucket {{ $b }} ({{ \App\Models\CollectionCase::bucketRange($b) }})</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="branch_id" class="form-select">
                                <option value="">All branches</option>
                                @foreach($branches as $b)<option value="{{ $b->id }}" @selected((string) request('branch_id') === (string) $b->id)>{{ $b->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-2 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-search"></i></button><a href="{{ route('allocations.index') }}" class="btn btn-light border">Reset</a></div>
                    </form>
                </div>
            </div>

            <form method="POST" action="{{ route('allocations.assign') }}" id="assignForm">
                @csrf
                @can('allocations.assign')
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <div class="row g-2 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label small mb-0">Assign FOS</label>
                                <select name="fos_employee_id" class="form-select form-select-sm">
                                    <option value="">-- no change --</option>
                                    @foreach($fosList as $e)<option value="{{ $e->id }}" @selected((string) old('fos_employee_id') === (string) $e->id)>{{ $e->name_as_per_aadhaar }} ({{ $e->employee_id }})</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small mb-0">Assign TCO</label>
                                <select name="tco_employee_id" class="form-select form-select-sm">
                                    <option value="">-- no change --</option>
                                    @foreach($tcoList as $e)<option value="{{ $e->id }}" @selected((string) old('tco_employee_id') === (string) $e->id)>{{ $e->name_as_per_aadhaar }} ({{ $e->employee_id }})</option>@endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small mb-0">Remarks</label>
                                <input type="text" name="remarks" class="form-control form-control-sm" value="{{ old('remarks') }}">
                            </div>
                            <div class="col-md-2"><button class="btn btn-sm btn-primary w-100"><i class="bi bi-person-check me-1"></i> Allocate selected</button></div>
                        </div>
                    </div>
                </div>
                @endcan

                <div class="card border-0 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width:36px"><input type="checkbox" class="form-check-input" onclick="document.querySelectorAll('.case-check').forEach(c => c.checked = this.checked)"></th>
                                    <th>Case</th><th>Customer</th><th>Branch</th><th class="text-end">Total Due Amount</th><th>DPD</th><th>FOS</th><th>TCO</th>
                                </tr>
                            </thead>
                            <tbody>
                            @forelse($cases as $c)
                                <tr>
                                    <td><input type="checkbox" name="case_ids[]" value="{{ $c->id }}" class="form-check-input case-check"></td>
                                    <td class="fw-semibold"><a href="{{ route('cases.show', $c) }}" class="text-decoration-none">{{ $c->case_no }}</a></td>
                                    <td>{{ $c->customer_name }}<br><small class="text-muted">{{ $c->city ?: '' }}</small></td>
                                    <td>{{ $c->branch?->name ?: '-' }}</td>
                                    <td class="text-end">₹{{ number_format($c->outstanding_amount, 2) }}</td>
                                    <td>{{ $c->dpd }} <small class="text-muted">{{ $c->bucket }}</small></td>
                                    <td>{{ $c->currentFos?->employee?->name_as_per_aadhaar ?: '-' }}</td>
                                    <td>{{ $c->currentTco?->employee?->name_as_per_aadhaar ?: '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted py-5">No cases match.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($cases->hasPages())<div class="card-footer bg-white">{{ $cases->links() }}</div>@endif
                </div>
            </form>
        </div>

        <div class="col-xl-3">
            <div class="content-card">
                <h6 class="fw-bold mb-1">Workload</h6>
                <p class="text-muted small mb-3">Active cases per person</p>
                @forelse($workload as $w)
                    <div class="d-flex justify-content-between border-bottom py-2 small">
                        <div><span class="badge bg-light text-dark border me-1">{{ $w->role_type }}</span>{{ $w->employee?->name_as_per_aadhaar }}
                            <br><span class="text-muted">₹{{ number_format($w->outstanding, 0) }}</span></div>
                        <a href="{{ route('allocations.index', ['allocation' => 'allocated', 'employee_id' => $w->employee_id]) }}" class="badge bg-primary text-decoration-none align-self-center">{{ $w->cases_count }}</a>
                    </div>
                @empty
                    <p class="text-muted small mb-0">Nothing allocated yet.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
