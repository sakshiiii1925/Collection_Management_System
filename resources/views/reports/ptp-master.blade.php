@extends('layouts.app')

@section('title', 'PTP Master')
@section('page-heading', 'Reports')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">PTP Master</h4>
            <p class="text-muted mb-0">PTP sub codes with the bank remark and short remark used for call / visit feedback.</p>
        </div>
        <div class="d-flex gap-2">
            @can('ptp_master.create')
            <button class="btn btn-success" type="button" data-bs-toggle="collapse" data-bs-target="#addPtp"><i class="bi bi-plus-lg me-1"></i> Create</button>
            @endcan
            @can('reports.export')
            <a href="{{ route('reports.ptp-master.download', request()->query()) }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download Excel</a>
            @endcan
        </div>
    </div>

    @include('partials.flash')

    @can('ptp_master.create')
    <div class="collapse {{ $errors->any() ? 'show' : '' }} mb-3" id="addPtp">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <h6 class="fw-semibold mb-3">New PTP entry</h6>
            <form method="POST" action="{{ route('reports.ptp-master.store') }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-2"><label class="form-label small mb-1">Sub Code *</label>
                    <input name="sub_code" value="{{ old('sub_code') }}" maxlength="30" required class="form-control @error('sub_code') is-invalid @enderror" list="subCodeList">
                    <datalist id="subCodeList">@foreach($subCodes as $c)<option value="{{ $c }}">@endforeach</datalist>
                    @error('sub_code')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-4"><label class="form-label small mb-1">Bank Remark *</label>
                    <input name="bank_remark" value="{{ old('bank_remark') }}" maxlength="255" required class="form-control @error('bank_remark') is-invalid @enderror">
                    @error('bank_remark')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-3"><label class="form-label small mb-1">Remarks *</label>
                    <input name="remarks" value="{{ old('remarks') }}" maxlength="150" required class="form-control @error('remarks') is-invalid @enderror">
                    @error('remarks')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-1"><label class="form-label small mb-1">Type</label>
                    <input name="type" value="{{ old('type') }}" maxlength="10" class="form-control @error('type') is-invalid @enderror" list="typeList" placeholder="TC">
                    <datalist id="typeList">@foreach($types as $t)<option value="{{ $t }}">@endforeach</datalist>
                    @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-2"><button class="btn btn-success w-100"><i class="bi bi-check-lg me-1"></i> Save</button></div>
            </form>
        </div></div>
    </div>
    @endcan

    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <form method="GET" action="{{ route('reports.ptp-master') }}" class="row g-2 align-items-end">
            <div class="col-md-4"><label class="form-label small mb-1">Search</label>
                <input name="search" value="{{ request('search') }}" class="form-control" placeholder="Sub code, bank remark or remarks"></div>
            <div class="col-md-2"><label class="form-label small mb-1">Sub Code</label>
                <select name="sub_code" class="form-select"><option value="">All</option>
                    @foreach($subCodes as $c)<option value="{{ $c }}" @selected(request('sub_code') === $c)>{{ $c }}</option>@endforeach</select></div>
            <div class="col-md-2"><label class="form-label small mb-1">Type</label>
                <select name="type" class="form-select"><option value="">All</option>
                    @foreach($types as $t)<option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>@endforeach
                    <option value="-" @selected(request('type') === '-')>(blank)</option></select></div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-search me-1"></i> Search</button>
                <a href="{{ route('reports.ptp-master') }}" class="btn btn-light border">Reset</a>
            </div>
        </form>
    </div></div>

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Entries</p><h4 class="fw-bold mb-0">{{ number_format($count) }}</h4></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0" style="font-size:.85rem;">
                <thead class="table-light"><tr><th>Ptp Sub Code</th><th>Ptp Bank Remark</th><th>Ptp Remarks</th><th>Ptp Type</th>@can('ptp_master.edit')<th style="width:70px"></th>@endcan</tr></thead>
                <tbody>
                @forelse($rows as $r)
                    <tr><td class="fw-semibold text-nowrap">{{ $r->sub_code }}</td><td>{{ $r->bank_remark }}</td><td>{{ $r->remarks }}</td><td>{{ $r->type ?? '-' }}</td>
                        @can('ptp_master.edit')<td class="text-end"><a href="{{ route('reports.ptp-master.edit', ['ptp' => $r->id, 'back' => request()->query()]) }}" class="btn btn-sm btn-outline-primary py-0" title="Edit" aria-label="Edit"><i class="bi bi-pencil"></i></a></td>@endcan</tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-5">No PTP entries found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($rows->hasPages())<div class="card-footer bg-white">{{ $rows->links() }}</div>@endif
    </div>
</div>
@endsection
