@extends('layouts.app')

@section('title', 'Collection Approval')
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
    <div class="cx-head d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Collection Approval</h4>
            <p class="text-muted mb-0">Approved cases. Click the pen to edit.</p>
        </div>
        @include('collections._download-menu', ['status' => 'verified', 'label' => 'Download Approval Sheet'])
    </div>

    @include('partials.flash')
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    @include('collections._list-filters', ['action' => 'collections.approval'])

        <div class="card cx-table-card">
            <div class="cx-scroll">
                <table class="table cx-table table-sm align-middle mb-0 text-nowrap" style="font-size:.82rem;">
                    <thead><tr>
                        <th style="width:56px">Edit</th>
                        @foreach($headings as $h)<th>{{ $h }}</th>@endforeach
                    </tr></thead>
                    <tbody>
                    @forelse($rows as $row)
                        <tr>
                            <td><a href="{{ route('collections.approval.show', $row['id']) }}" class="btn btn-sm btn-outline-primary py-0" title="Edit" aria-label="Edit"><i class="bi bi-pencil-square"></i></a></td>
                            @foreach($row['cells'] as $label => $v)
                                @php $money = in_array($label, ['Paid Amount','Total EMI','CBC','LPP','Other Amonut','Other Amount','FC Amount','Settl. Amount','Re-Enter Amount','Loan Reenter Amount','Loan Pos'], true); @endphp
                                <td @class(['text-end' => $money, 'fw-semibold' => $label === 'Loan No'])>
                                    @if($label === 'Approval')
                                        <span class="cx-pill {{ ['Approved' => 'ok', 'Pending' => 'wait', 'Rejected' => 'no'][$v] ?? 'wait' }}"><i class="bi bi-{{ ['Approved' => 'check-circle-fill', 'Pending' => 'hourglass-split', 'Rejected' => 'x-circle-fill'][$v] ?? 'dot' }}"></i>{{ $v }}</span>
                                    @elseif($label === 'Case Status' && $v)
                                        @include('partials.case-status', ['status' => array_search($v, \App\Models\CollectionCase::STATUSES) ?: $v])
                                    @elseif($label === 'Loan Bucket' && $v !== null && $v !== '')
                                        <span class="cx-bkt">{{ $v }}</span>
                                    @elseif($label === 'Approved By' && $v)
                                        <span class="cx-who"><span class="av">{{ strtoupper(mb_substr($v, 0, 1)) }}</span>{{ $v }}</span>
                                    @elseif($label === 'Loan No' && $v)
                                        <a href="{{ route('collections.approval.show', $row['id']) }}" class="text-decoration-none" title="Open approval page">{{ $v }}</a>
                                    @elseif($v === null || $v === '') -
@elseif($money){{ $inr($v) }}
@else{{ $v }}
@endif
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($headings) + 1 }}" class="text-center text-muted py-5">No approved cases match.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if($paginator->hasPages())<div class="card-footer bg-white">{{ $paginator->links() }}</div>@endif
        </div>
</div>
@endsection
