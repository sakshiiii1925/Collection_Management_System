@extends('layouts.app')

@section('title', 'Edit PTP Entry')
@section('page-heading', 'Reports')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Edit PTP Entry</h4>
        <p class="text-muted mb-0">Changes apply to this PTP master entry only.</p>
    </div>

    <div class="card border-0 shadow-sm"><div class="card-body">
        <form method="POST" action="{{ route('reports.ptp-master.update', $ptp) }}" class="row g-3">
            @csrf @method('PUT')
            @foreach((array) request('back', []) as $k => $v)@if(in_array($k, ['search', 'sub_code', 'type', 'page'], true) && is_scalar($v))<input type="hidden" name="back[{{ $k }}]" value="{{ $v }}">@endif @endforeach
            <div class="col-md-2"><label class="form-label small mb-1">Sub Code *</label>
                <input name="sub_code" value="{{ old('sub_code', $ptp->sub_code) }}" maxlength="30" required class="form-control @error('sub_code') is-invalid @enderror" list="subCodeList">
                <datalist id="subCodeList">@foreach($subCodes as $c)<option value="{{ $c }}">@endforeach</datalist>
                @error('sub_code')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-5"><label class="form-label small mb-1">Bank Remark *</label>
                <input name="bank_remark" value="{{ old('bank_remark', $ptp->bank_remark) }}" maxlength="255" required class="form-control @error('bank_remark') is-invalid @enderror">
                @error('bank_remark')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-3"><label class="form-label small mb-1">Remarks *</label>
                <input name="remarks" value="{{ old('remarks', $ptp->remarks) }}" maxlength="150" required class="form-control @error('remarks') is-invalid @enderror">
                @error('remarks')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-md-2"><label class="form-label small mb-1">Type</label>
                <input name="type" value="{{ old('type', $ptp->type) }}" maxlength="10" class="form-control @error('type') is-invalid @enderror" list="typeList">
                <datalist id="typeList">@foreach($types as $t)<option value="{{ $t }}">@endforeach</datalist>
                @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
            <div class="col-12 d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save changes</button>
                <a href="{{ route('reports.ptp-master', array_intersect_key((array) request('back', []), array_flip(['search', 'sub_code', 'type', 'page']))) }}" class="btn btn-light border">Cancel</a>
            </div>
        </form>
    </div></div>
</div>
@endsection
