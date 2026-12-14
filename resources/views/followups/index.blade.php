@extends('layouts.app')

@section('title', ($visitOnly ?? false) ? 'List Visit' : 'Follow-ups')
@section('page-heading', 'Follow-ups')

@section('content')
@php $rn = ($visitOnly ?? false) ? 'follow-ups.visits' : 'follow-ups.index'; @endphp
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">{{ ($visitOnly ?? false) ? 'List Visit' : 'Follow-ups' }}</h4>
            <p class="text-muted mb-0">{{ ($visitOnly ?? false) ? 'All visits and their feedback' : 'All calls and visits, with their feedback' }}</p>
        </div>
        @include('partials.download-button', ['url' => route($rn), 'label' => 'Download'])
    </div>

    @include('partials.flash')


    <form method="GET" action="{{ route($rn) }}" class="row g-2 mb-3 align-items-end">
                <div class="col-md-3">
            <select name="employee_id" class="form-select" onchange="this.form.submit()">
                <option value="">All FOS / TCO</option>
                @foreach($staff as $s)<option value="{{ $s->id }}" @selected((string) request('employee_id') === (string) $s->id)>{{ $s->name_as_per_aadhaar }}</option>@endforeach
            </select>
        </div>
        @unless($visitOnly ?? false)
        <div class="col-md-2">
            <select name="mode" class="form-select" onchange="this.form.submit()">
                <option value="">All (Call / Visit)</option>
                @foreach($modes as $k => $label)<option value="{{ $k }}" @selected(request('mode') === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
        @endunless
        @include('followups._date-filters')
        <div class="col-md-3"><input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Customer / loan no / mobile"></div>
        <div class="col-auto d-flex gap-1"><button class="btn btn-primary"><i class="bi bi-search"></i></button>
            <a href="{{ route($rn) }}" class="btn btn-light border">Reset</a></div>
    </form>

    @php $moneyCols = ['Action Amount', 'Total EMI']; $n = count($columns) + 1; @endphp
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size:.85rem;">
                <thead class="table-light"><tr>@foreach($columns as $h)<th class="{{ $h === 'Total  EMI' || $h === 'Action Amount' ? 'text-end' : '' }}">{{ $h }}</th>@endforeach<th></th></tr></thead>
                <tbody>
                @forelse($followUps as $i => $f)
                    @php $row = $rows[$i] ?? []; @endphp
                    <tr>
                        @foreach($columns as $key => $h)
                            <td class="{{ in_array($key, $moneyCols, true) ? 'text-end' : '' }}">
                                @if($key === 'Loan No')<a href="{{ route('cases.show', $f->case) }}" class="text-decoration-none fw-semibold">{{ $row[$key] ?? '' }}</a>
                                @elseif(($row[$key] ?? null) === null || $row[$key] === '') -
                                @elseif(in_array($key, $moneyCols, true)){{ number_format((float) $row[$key], 2) }}
                                @else{{ $row[$key] }}@endif
                            </td>
                        @endforeach
                        <td class="text-end">
                            @if($f->status === 'pending')
                                @can('followups.edit')
                                    <button class="btn btn-sm btn-light border" data-bs-toggle="collapse" data-bs-target="#row{{ $f->id }}">Record result</button>
                                @endcan
                            @endif
                        </td>
                    </tr>
                    @if($f->status === 'pending')
                        <tr class="collapse" id="row{{ $f->id }}"><td colspan="{{ $n }}" class="text-wrap">@include('followups.complete-form', ['f' => $f])</td></tr>
                    @endif
                @empty
                    <tr><td colspan="{{ $n }}" class="text-center text-muted py-5">Nothing here.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($followUps->hasPages())<div class="card-footer bg-white">{{ $followUps->links() }}</div>@endif
    </div>
</div>
@endsection
