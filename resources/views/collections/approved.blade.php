@extends('layouts.app')

@section('title', 'Approved Collections')
@section('page-heading', 'Collection')

@section('content')
@php $moneyCols = ['Paid Amount', 'Total EMI', 'CBC', 'LPP', 'Loan Pos', 'Loan Total Amount']; @endphp
<div class="container-fluid">
    @include('collections._tabs')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Approved Collection List</h4>
            <p class="text-muted mb-0">Verified receipts for the chosen dates (by receipt date)</p>
        </div>
        <div class="d-flex gap-2">
        @include('collections._download-menu', ['status' => 'verified', 'extra' => ['from' => $from, 'to' => $to], 'label' => 'Download Approval Sheet'])
        @can('collections.export')
            <a href="{{ route('collections.daily.export', array_merge(request()->query(), ['status' => 'verified', 'from' => $from, 'to' => $to])) }}" class="btn btn-light border"><i class="bi bi-download me-1"></i> Download CSV</a>
        @endcan
        </div>
    </div>

    @include('partials.flash')

    @include('collections._list-filters', ['action' => 'collections.approved'])

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3"><div class="cx-stat"><span class="ic bg-primary-subtle text-primary"><i class="bi bi-patch-check"></i></span><div><p class="lbl">Approved receipts</p><p class="val">{{ number_format($count) }}</p></div></div></div>
        <div class="col-6 col-md-3"><div class="cx-stat"><span class="ic bg-success-subtle text-success"><i class="bi bi-currency-rupee"></i></span><div><p class="lbl">Approved amount</p><p class="val">₹{{ number_format($total, 2) }}</p></div></div></div>
    </div>

    <div class="card cx-table-card">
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
                                @if($label === 'Loan No')<a href="{{ route('cases.show', $row['case_id']) }}" class="text-decoration-none fw-semibold">{{ $v }}</a>
                                @elseif($label === 'Approval')<span class="cx-pill ok"><i class="bi bi-check-circle-fill"></i>{{ $v }}</span>
                                @elseif($label === 'Case Status' && $v)@include('partials.case-status', ['status' => array_search($v, \App\Models\CollectionCase::STATUSES) ?: $v])
                                @elseif($label === 'Loan Bucket' && $v !== null && $v !== '')<span class="cx-bkt">{{ $v }}</span>
                                @elseif($label === 'Approved By' && $v)<span class="cx-who"><span class="av">{{ strtoupper(mb_substr($v, 0, 1)) }}</span>{{ $v }}</span>
                                @elseif($v === null || $v === '') -
                                @elseif(in_array($label, $moneyCols, true)){{ number_format((float) $v, 2) }}
                                @else{{ $v }}@endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($headings) }}" class="text-center text-muted py-5">No approved collections for the selected dates.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($receipts->hasPages())<div class="card-footer bg-white">{{ $receipts->links() }}</div>@endif
    </div>
</div>
@endsection
