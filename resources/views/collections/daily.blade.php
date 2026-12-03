@extends('layouts.app')

@section('title', 'Daily Collection List')
@section('page-heading', 'Collection')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Daily Collection List</h4>
            <p class="text-muted mb-0">Every receipt for the chosen date(s), one row per receipt</p>
        </div>
        @can('collections.export')
            <a href="{{ route('collections.daily.export', request()->query()) }}" class="btn btn-light border"><i class="bi bi-download me-1"></i> Download CSV</a>
        @endcan
    </div>

    @include('partials.flash')

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('collections.daily') }}" class="row g-2 align-items-end">
                <div class="col-md-2"><label class="form-label small mb-1">From</label><input type="date" name="from" value="{{ $from }}" class="form-control"></div>
                <div class="col-md-2"><label class="form-label small mb-1">To</label><input type="date" name="to" value="{{ $to }}" class="form-control"></div>
                <div class="col-md-2"><label class="form-label small mb-1">Finance</label>
                    <select name="finance_name" class="form-select"><option value="">All</option>
                        @foreach($finances as $o)<option value="{{ $o }}" @selected(request('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label small mb-1">Product</label>
                    <select name="product" class="form-select"><option value="">All</option>
                        @foreach($products as $o)<option value="{{ $o }}" @selected(request('product') === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label small mb-1">FOS / TCO</label>
                    <select name="collected_by" class="form-select"><option value="">All</option>
                        @foreach($staff as $s)<option value="{{ $s->id }}" @selected((string) request('collected_by') === (string) $s->id)>{{ $s->name_as_per_aadhaar }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label small mb-1">Approval</label>
                    <select name="status" class="form-select"><option value="">All</option>
                        @foreach(['verified' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected'] as $k => $l)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label small mb-1">Payment mode</label>
                    <select name="mode" class="form-select"><option value="">All</option>
                        @foreach(\App\Models\CollectionReceipt::MODES as $k => $l)<option value="{{ $k }}" @selected(request('mode') === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-3"><label class="form-label small mb-1">Loan No</label><input type="text" name="loan_no" value="{{ request('loan_no') }}" class="form-control" placeholder="Loan number"></div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary"><i class="bi bi-search me-1"></i> Search</button>
                    <a href="{{ route('collections.daily') }}" class="btn btn-light border">Today</a>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Receipts</p><h4 class="fw-bold mb-0">{{ number_format($count) }}</h4></div></div>
        <div class="col-md-3"><div class="content-card"><p class="text-muted mb-1">Total paid amount</p><h4 class="fw-bold text-success mb-0">₹{{ number_format($total, 2) }}</h4></div></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size: .85rem;">
                <thead class="table-light"><tr>
                    @foreach($headings as $h)<th>{{ $h }}</th>@endforeach
                </tr></thead>
                <tbody>
                @forelse($rows as $row)
                    <tr>
                        @foreach($row as $label => $v)
                            @php $money = in_array($label, ['Paid Amount','Total EMI','CBC','LPP','Other Amonut','FC Amount','Settlement Amount','Loan Reenter Amount','Loan Pos'], true); @endphp
                            <td @class(['text-end' => $money, 'fw-semibold' => $label === 'Loan No'])>
                                @if($v === null || $v === '') - @elseif($money){{ number_format((float) $v, 2) }}@else{{ $v }}@endif
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($headings) }}" class="text-center text-muted py-5">No collections for the selected date(s).</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($paginator->hasPages())<div class="card-footer bg-white">{{ $paginator->links() }}</div>@endif
    </div>
</div>
@endsection
