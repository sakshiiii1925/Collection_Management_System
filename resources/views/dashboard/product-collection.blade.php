@extends('layouts.app')

@section('title', 'Product-wise Collection')
@section('page-heading', 'Product-wise Collection')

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
<div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
        <h2 class="page-title">Product-wise Collection</h2>
        <p class="page-subtitle mb-0">FOS cases and verified collection by product, for the dates you choose.</p>
    </div>
</div>

<div class="content-card mb-4">
    <form method="GET" class="row g-2 mb-3">
        @if($showFosFilter)
        <div class="col-md-3"><select name="employee_id" class="form-select form-select-sm"><option value="">All FOS</option>
            @foreach($fosList as $f)<option value="{{ $f->id }}" @selected((string) request('employee_id') === (string) $f->id)>{{ $f->name_as_per_aadhaar }}</option>@endforeach</select></div>
        @endif
        <div class="col-md-2"><input type="date" name="date" value="{{ $day }}" max="{{ date('Y-m-d') }}" class="form-control form-control-sm" title="One day only (overrides From / To)" placeholder="One day"></div>
        <div class="col-md-2"><input type="date" name="from" value="{{ $day ? '' : $from }}" max="{{ date('Y-m-d') }}" class="form-control form-control-sm" title="From date"></div>
        <div class="col-md-2"><input type="date" name="to" value="{{ $day ? '' : $to }}" max="{{ date('Y-m-d') }}" class="form-control form-control-sm" title="To date"></div>
        <div class="col-md-2"><select name="finance_name" class="form-select form-select-sm"><option value="">All finance</option>
            @foreach(\App\Models\EmployeeOfficeDetail::FINANCES as $o)<option value="{{ $o }}" @selected(request('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="product" class="form-select form-select-sm"><option value="">All products</option>
            @foreach(\App\Models\EmployeeOfficeDetail::PRODUCTS as $o)<option value="{{ $o }}" @selected(request('product') === $o)>{{ $o }}</option>@endforeach</select></div>
        <div class="col-auto d-flex gap-1"><button class="btn btn-sm btn-primary"><i class="bi bi-funnel"></i> Filter</button>
            <a href="{{ url()->current() }}" class="btn btn-sm btn-light border">Reset</a></div>
    </form>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Product</th><th class="text-end">Active Cases</th><th class="text-end">Total Due Amount</th><th class="text-end">Receipts</th><th class="text-end">Collected (today)</th><th class="text-end">Collected ({{ $day ? \Carbon\Carbon::parse($day)->format('d M Y') : \Carbon\Carbon::parse($from)->format('d M') . ' - ' . \Carbon\Carbon::parse($to)->format('d M Y') }})</th></tr></thead>
        <tbody>
        @forelse($rows as $r)
            <tr><td class="fw-semibold">{{ $r->product }}</td><td class="text-end">{{ $r->cases }}</td><td class="text-end">{{ $inr($r->outstanding) }}</td><td class="text-end">{{ $r->receipts }}</td><td class="text-end">{{ $inr($r->today) }}</td><td class="text-end">{{ $inr($r->collected) }}</td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No data for this filter.</td></tr>
        @endforelse
        </tbody>
        @if($rows->isNotEmpty())
        <tfoot><tr class="fw-bold"><td>Total</td><td class="text-end">{{ $rows->sum('cases') }}</td><td class="text-end">{{ $inr($rows->sum('outstanding')) }}</td><td class="text-end">{{ $rows->sum('receipts') }}</td><td class="text-end">{{ $inr($rows->sum('today')) }}</td><td class="text-end">{{ $inr($rows->sum('collected')) }}</td></tr></tfoot>
        @endif
    </table></div>
</div>
@endsection
