@extends('layouts.app')

@section('title', 'Product-wise Collection')
@section('page-heading', 'Product-wise Collection')

@section('content')
@php $inr = fn ($v) => '₹' . number_format((float) $v, 0); @endphp

<div class="mb-4">
    <h2 class="page-title">Product-wise Collection</h2>
    <p class="page-subtitle mb-0">Verified field collection, product by product.</p>
</div>

<div class="content-card mb-4">
    <h6 class="fw-bold mb-1">Product-wise Collection</h6>
    <p class="text-muted small mb-3">Active cases, total due and verified collection by product for the selected month</p>
    <form method="GET" class="row g-2 mb-3">
        @if(isset($fosList))
        <div class="col-md-3"><select name="employee_id" class="form-select form-select-sm"><option value="">All FOS</option>
            @foreach($fosList as $f)<option value="{{ $f->id }}" @selected((string) request('employee_id') === (string) $f->id)>{{ $f->name_as_per_aadhaar }}</option>@endforeach</select></div>
        @elseif(request('employee_id'))<input type="hidden" name="employee_id" value="{{ request('employee_id') }}">@endif
        <div class="col-md-2"><input type="month" name="month" value="{{ $productMonth }}" max="{{ date('Y-m') }}" class="form-control form-control-sm" title="Month"></div>
        <div class="col-md-3"><select name="finance_name" class="form-select form-select-sm"><option value="">All finance</option>
            @foreach(\App\Models\EmployeeOfficeDetail::FINANCES as $o)<option value="{{ $o }}" @selected(request('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="product" class="form-select form-select-sm"><option value="">All products</option>
            @foreach(\App\Models\EmployeeOfficeDetail::PRODUCTS as $o)<option value="{{ $o }}" @selected(request('product') === $o)>{{ $o }}</option>@endforeach</select></div>
        <div class="col-auto d-flex gap-1"><button class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i> Filter</button>
            <a href="{{ url()->current() }}" class="btn btn-sm btn-light border">Reset</a></div>
    </form>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Product</th><th class="text-end">Active Cases</th><th class="text-end">Total Due Amount</th><th class="text-end">Collected (today)</th><th class="text-end">Collected (month)</th></tr></thead>
        <tbody>
        @forelse($productRows as $r)
            <tr><td class="fw-semibold">{{ $r->product }}</td><td class="text-end">{{ $r->cases }}</td><td class="text-end">{{ $inr($r->outstanding) }}</td><td class="text-end">{{ $inr($r->today) }}</td><td class="text-end">{{ $inr($r->collected) }}</td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4">No data for this filter.</td></tr>
        @endforelse
        </tbody>
        @if($productRows->isNotEmpty())
        <tfoot><tr class="fw-bold"><td>Total</td><td class="text-end">{{ $productRows->sum('cases') }}</td><td class="text-end">{{ $inr($productRows->sum('outstanding')) }}</td><td class="text-end">{{ $inr($productRows->sum('today')) }}</td><td class="text-end">{{ $inr($productRows->sum('collected')) }}</td></tr></tfoot>
        @endif
    </table></div>
</div>
@endsection
