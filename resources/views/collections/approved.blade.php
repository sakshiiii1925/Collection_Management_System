@extends('layouts.app')

@section('title', 'Approved Collections')
@section('page-heading', 'Collection')

@section('content')
@php $moneyCols = ['Total EMI', 'CBC', 'LPP', 'Other Amonut', 'FC Amount', 'Settl. Amount', 'Paid Amount', 'Re-Enter Amount', 'Loan Pos']; @endphp
<div class="container-fluid">
    @include('collections._tabs')

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Approved Collection List</h4>
            <p class="text-muted mb-0">Verified receipts for the chosen dates (by receipt date)</p>
        </div>
        <div class="d-flex gap-2">
        <a href="{{ route('collections.sheet', array_merge(request()->query(), ['status' => 'verified', 'from' => $from, 'to' => $to])) }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download Approval Sheet</a>
        @can('collections.export')
            <a href="{{ route('collections.daily.export', array_merge(request()->query(), ['status' => 'verified', 'from' => $from, 'to' => $to])) }}" class="btn btn-light border"><i class="bi bi-download me-1"></i> Download CSV</a>
        @endcan
        </div>
    </div>

    @include('partials.flash')

    @include('collections._list-filters', ['action' => 'collections.approved'])

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Approved receipts</p><h4 class="fw-bold mb-0">{{ number_format($count) }}</h4></div></div>
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Approved amount</p><h4 class="fw-bold text-success mb-0">₹{{ number_format($total, 2) }}</h4></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size:.85rem;">
                <thead class="table-light"><tr>
                    @foreach($headings as $h)<th class="{{ in_array($h, $moneyCols, true) ? 'text-end' : '' }}">{{ $h }}</th>@endforeach
                </tr></thead>
                <tbody>
                @forelse($rows as $row)
                    <tr>
                        @foreach($row['cells'] as $label => $v)
                            <td class="{{ in_array($label, $moneyCols, true) ? 'text-end' : '' }}">
                                @if($label === 'Loan No')<a href="{{ route('cases.show', $row['case_id']) }}" class="text-decoration-none fw-semibold">{{ $v }}</a>
                                @elseif($label === 'Approval')<span class="badge bg-success">{{ $v }}</span>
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
