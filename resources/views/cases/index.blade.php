@extends('layouts.app')

@section('title', 'Cases')
@section('page-heading', 'Cases')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Cases</h4>
            <p class="text-muted mb-0">Loan accounts to be recovered</p>
        </div>
        <div class="d-flex gap-2">
            @include('partials.download-button', ['url' => route('cases.index')])
            @can('cases.import')
                <a href="{{ route('cases.import') }}" class="btn btn-light border"><i class="bi bi-upload me-1"></i> Import CSV</a>
            @endcan
            @can('cases.create')
                <a href="{{ route('cases.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Add Case</a>
            @endcan
        </div>
    </div>

    @include('partials.flash')

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('cases.index') }}" class="row g-2">
                <div class="col-md-3">
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Case no, customer, loan a/c, mobile">
                </div>
                <div class="col-md-2">
                    <select name="status" class="form-select">
                        <option value="">All statuses</option>
                        @foreach(\App\Models\CollectionCase::STATUSES as $k => $label)
                            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="bucket" class="form-select">
                        <option value="">All buckets</option>
                        @foreach(\App\Models\CollectionCase::BUCKETS as $b)
                            <option value="{{ $b }}" @selected(request('bucket') === $b)>Bucket {{ $b }} ({{ \App\Models\CollectionCase::bucketRange($b) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="branch_id" class="form-select">
                        <option value="">All branches</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected((string) request('branch_id') === (string) $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1">
                    <select name="allocation" class="form-select">
                        <option value="">Any</option>
                        <option value="unallocated" @selected(request('allocation') === 'unallocated')>Unallocated</option>
                        <option value="allocated" @selected(request('allocation') === 'allocated')>Allocated</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-search"></i></button>
                    <a href="{{ route('cases.index') }}" class="btn btn-light border">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Case No</th><th>Customer</th><th>Finance</th><th class="text-end">Total Due Amount</th>
                        <th class="text-end">Balance</th><th>DPD</th><th>FOS</th><th>TCO</th><th>Status</th><th></th>
                    </tr>
                </thead>
                <tbody>
                @forelse($cases as $c)
                    <tr>
                        <td class="fw-semibold"><a href="{{ route('cases.show', $c) }}" class="text-decoration-none">{{ $c->case_no }}</a></td>
                        <td>{{ $c->customer_name }}<br><small class="text-muted">{{ $c->mobile ?: '-' }}</small></td>
                        <td>{{ $c->finance_name ?: '-' }}<br><small class="text-muted">{{ $c->product ?: '' }}</small></td>
                        <td class="text-end">₹{{ number_format($c->outstanding_amount, 2) }}</td>
                        <td class="text-end">₹{{ number_format(max(0, $c->outstanding_amount - (float) $c->verified_total), 2) }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $c->dpd }}</span> <small class="text-muted">{{ $c->bucket }}</small></td>
                        <td>{{ $c->currentFos?->employee?->name_as_per_aadhaar ?: '-' }}</td>
                        <td>{{ $c->currentTco?->employee?->name_as_per_aadhaar ?: '-' }}</td>
                        <td>@include('partials.case-status', ['status' => $c->status])</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('cases.show', $c) }}" class="btn btn-sm btn-light border" title="View"><i class="bi bi-eye"></i></a>
                            @can('cases.edit')
                                <a href="{{ route('cases.edit', $c) }}" class="btn btn-sm btn-light border" title="Edit"><i class="bi bi-pencil"></i></a>
                            @endcan
                            @can('cases.delete')
                                <form action="{{ route('cases.destroy', $c) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this case?')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-light border text-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="text-center text-muted py-5">No cases found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($cases->hasPages())
            <div class="card-footer bg-white">{{ $cases->links() }}</div>
        @endif
    </div>
</div>
@endsection
