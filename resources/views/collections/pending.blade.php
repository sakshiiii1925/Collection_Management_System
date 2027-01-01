@extends('layouts.app')

@section('title', 'Pending for Approval')
@section('page-heading', 'Collection')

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
<div class="container-fluid">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Pending for Approval</h4>
            <p class="text-muted mb-0">Receipts waiting for verification. Approved receipts count towards the case balance.</p>
        </div>
        @include('collections._download-menu', ['status' => 'pending', 'label' => 'Download Pending Approval Sheet'])
    </div>

    @include('partials.flash')
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @include('collections._list-filters', ['action' => 'collections.pending'])

   <div class="row g-3 mb-3 align-items-stretch">

    <div class="col-12 col-md-6">
        <div class="cx-stat h-100 d-flex align-items-center">
            <span class="ic bg-warning-subtle text-warning">
                <i class="bi bi-hourglass-split"></i>
            </span>
            <div>
                <p class="lbl">Receipts Pending</p>
                <p class="val">{{ number_format($count, 0, '.', ',') }}</p>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-6">
        <div class="cx-stat h-100 d-flex align-items-center">
            <span class="ic bg-success-subtle text-success">
                <i class="bi bi-currency-rupee"></i>
            </span>
            <div>
                <p class="lbl">Pending Amount</p>
                <p class="val">{{ $inr($total) }}</p>
            </div>
        </div>
    </div>

</div>

    <div class="card cx-table-card">
        @php $moneyCols = ['Paid Amount', 'Total EMI', 'CBC', 'LPP', 'Other Amount', 'FC Amount', 'Settl. Amount', 'Re-Enter Amount', 'Loan Pos']; @endphp
        <div class="cx-scroll">
            <table class="table cx-table table-sm align-middle mb-0 text-nowrap" style="font-size:.85rem;">
                <thead><tr>
                    
                    @foreach($headings as $h)<th class="{{ in_array($h, $moneyCols, true) ? 'text-end' : '' }}">{{ $h }}</th>@endforeach
                </tr></thead>
                <tbody>
                @forelse($rows as $row)
                    <tr>
                        @foreach($row['cells'] as $label => $v)
                            <td class="{{ in_array($label, $moneyCols, true) ? 'text-end' : '' }}">
                                @if($label === 'Loan No')<a href="{{ auth()->user()->can('collections.verify') ? route('collections.approval.show', $row['id']) : route('cases.show', $row['case_id']) }}" class="text-decoration-none fw-semibold" title="{{ auth()->user()->can('collections.verify') ? 'Open receipt approval page' : 'Open case' }}">{{ $v }}</a>
                                @elseif($label === 'Approval')<span class="cx-pill wait"><i class="bi bi-hourglass-split"></i>{{ $v }}</span>
                                @elseif($label === 'Loan Bucket' && $v !== null && $v !== '')<span class="cx-bkt">{{ $v }}</span>
                                @elseif($v === null || $v === '') -
                                @elseif(in_array($label, $moneyCols, true)){{ $inr($v) }}
                                @else{{ $v }}@endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($headings) }}" class="text-center text-muted py-5">No receipts are waiting for approval.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($receipts->hasPages())<div class="card-footer bg-white">{{ $receipts->links() }}</div>@endif
    </div>
</div>
@endsection
