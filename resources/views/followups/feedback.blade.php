@extends('layouts.app')

@section('title', 'Follow-up Feedback Download')
@section('page-heading', 'Follow-ups')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Follow-up Feedback Download</h4>
            <p class="text-muted mb-0">Call / visit feedback. Choose a Loan No (or All), preview it here, then download as Excel.</p>
        </div>
        <a href="{{ route('follow-ups.feedback.download', request()->query()) }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download Excel</a>
    </div>

    @include('partials.flash')

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('follow-ups.feedback') }}" class="row g-2 align-items-end">
                <div class="col-md-4"><label class="form-label small mb-1">Loan No</label>
                    <select name="loan_no" class="form-select"><option value="">All</option>
                        @foreach($loanNos as $l)<option value="{{ $l }}" @selected((string) request('loan_no') === (string) $l)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-search me-1"></i> Search</button>
                    <a href="{{ route('follow-ups.feedback') }}" class="btn btn-light border">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Records</p><h4 class="fw-bold mb-0">{{ number_format($count) }}</h4></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size:.85rem;">
                <thead class="table-light"><tr>@foreach($headings as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
                <tbody>
                @forelse($rows as $row)
                    <tr>
                        @foreach($row as $label => $v)
                            <td @class(['text-end' => in_array($label, ['Action Amount', 'Total EMI'], true), 'fw-semibold' => $label === 'Loan No'])
                                @if($label === 'Remark') style="white-space:normal;min-width:260px" @endif>
                                @if($v === null || $v === '') - @elseif(in_array($label, ['Action Amount', 'Total EMI'], true)){{ number_format((float) $v, 2) }}@else{{ $v }}@endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($headings) }}" class="text-center text-muted py-5">No follow-up feedback for the selected dates.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($paginator->hasPages())<div class="card-footer bg-white">{{ $paginator->links() }}</div>@endif
    </div>
</div>
@endsection
