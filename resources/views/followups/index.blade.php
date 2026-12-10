@extends('layouts.app')

@section('title', 'Follow-ups')
@section('page-heading', 'Follow-ups')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Follow-ups</h4>
            <p class="text-muted mb-0">Calls and visits that are due, upcoming or done</p>
        </div>
        @include('partials.download-button', ['url' => route('follow-ups.index'), 'label' => 'Download this tab'])
    </div>

    @include('partials.flash')

    @php
        $tabs = ['overdue' => ['Overdue', 'danger'], 'today' => ['Today', 'warning'], 'upcoming' => ['Upcoming', 'info'], 'completed' => ['Completed', 'success']];
    @endphp
    <ul class="nav nav-tabs mb-3">
        @foreach($tabs as $key => [$label, $color])
            <li class="nav-item">
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('follow-ups.index', array_filter(['tab' => $key, 'employee_id' => request('employee_id'), 'mode' => request('mode'), 'search' => request('search')])) }}">
                    {{ $label }} <span class="badge bg-{{ $color }}{{ $color === 'warning' || $color === 'info' ? ' text-dark' : '' }}">{{ $counts[$key] }}</span>
                </a>
            </li>
        @endforeach
    </ul>

    <form method="GET" class="row g-2 mb-3">
        <input type="hidden" name="tab" value="{{ $tab }}">
        <div class="col-md-3">
            <select name="employee_id" class="form-select" onchange="this.form.submit()">
                <option value="">All FOS / TCO</option>
                @foreach($staff as $s)<option value="{{ $s->id }}" @selected((string) request('employee_id') === (string) $s->id)>{{ $s->name_as_per_aadhaar }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-2">
            <select name="mode" class="form-select" onchange="this.form.submit()">
                <option value="">All (Call / Visit)</option>
                @foreach($modes as $k => $label)<option value="{{ $k }}" @selected(request('mode') === $k)>{{ $label }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3"><input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Customer / loan no / mobile"></div>
        <div class="col-auto d-flex gap-1"><button class="btn btn-primary"><i class="bi bi-search"></i></button>
            <a href="{{ route('follow-ups.index', ['tab' => $tab]) }}" class="btn btn-light border">Reset</a></div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Due</th><th>Customer record</th><th>Finance / Bkt</th><th class="text-end">Total Due</th><th>Visit / Call</th><th>Contact</th><th>Assigned to</th><th>Result / note</th><th></th></tr></thead>
                <tbody>
                @forelse($followUps as $f)
                    <tr>
                        <td class="text-nowrap">{{ $f->due_date->format('d M Y') }}
                            @if($f->isOverdue())<span class="badge bg-danger">{{ $f->due_date->diffInDays(today()) }}d late</span>@endif</td>
                        <td><a href="{{ route('cases.show', $f->case) }}" class="text-decoration-none fw-semibold">{{ $f->case->customer_name }}</a><br>
                            <small class="text-muted">{{ $f->case->loan_account_no ?: $f->case->case_no }}</small></td>
                        <td class="small">{{ $f->case->finance_name ?: '-' }}<br><span class="text-muted">Bkt {{ $f->case->bucket ?: '-' }} · {{ $f->case->dpd }} DPD</span></td>
                        <td class="text-end">₹{{ number_format((float) $f->case->outstanding_amount, 2) }}</td>
                        <td><span class="badge {{ $f->mode === 'visit' ? 'bg-warning text-dark' : 'bg-info text-dark' }}"><i class="bi {{ $f->mode === 'visit' ? 'bi-geo-alt' : 'bi-telephone' }}"></i> {{ \App\Models\FollowUp::MODES[$f->mode] ?? $f->mode }}</span></td>
                        <td class="small" style="max-width:240px">
                            @if($f->mode === 'visit')
                                {{ $f->case->address ?: '-' }}@if($f->case->address) <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($f->case->address . ' ' . $f->case->city . ' ' . $f->case->pincode) }}" target="_blank" rel="noopener" title="Open in Maps"><i class="bi bi-geo-alt"></i></a>@endif
                                @if($f->case->mobile)<br><a href="tel:{{ $f->case->mobile }}" class="text-muted">{{ $f->case->mobile }}</a>@endif
                            @else
                                @if($f->case->mobile)<a href="tel:{{ $f->case->mobile }}">{{ $f->case->mobile }}</a>@else - @endif
                                @if($f->case->alternate_mobile)<br><a href="tel:{{ $f->case->alternate_mobile }}" class="text-muted">{{ $f->case->alternate_mobile }}</a>@endif
                            @endif
                        </td>
                        <td>{{ $f->employee?->name_as_per_aadhaar ?: '-' }}</td>
                        <td class="small">
                            @if($f->status === 'completed')
                                <strong>{{ $f->resultLabel() }}</strong>
                                @if($f->promise_date) · ₹{{ number_format($f->promise_amount, 2) }} by {{ $f->promise_date->format('d M') }}@endif
                            @endif
                            {{ $f->remarks }}
                            @if($f->status === 'pending' && ($lf = $f->case->latestFeedback))
                                <div class="text-muted">Last response: <span class="badge bg-secondary">{{ $lf->ptp_sub_code ?: '-' }}</span> {{ $lf->ptpMaster?->remarks }}@if($lf->remarks) · {{ \Illuminate\Support\Str::limit($lf->remarks, 60) }}@endif</div>
                            @endif
                        </td>
                        <td class="text-end">
                            @if($f->status === 'pending')
                                @can('followups.edit')
                                    <button class="btn btn-sm btn-light border" data-bs-toggle="collapse" data-bs-target="#row{{ $f->id }}">Record result</button>
                                @endcan
                            @endif
                        </td>
                    </tr>
                    @if($f->status === 'pending')
                        <tr class="collapse" id="row{{ $f->id }}"><td colspan="9">@include('followups.complete-form', ['f' => $f])</td></tr>
                    @endif
                @empty
                    <tr><td colspan="9" class="text-center text-muted py-5">Nothing here.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($followUps->hasPages())<div class="card-footer bg-white">{{ $followUps->links() }}</div>@endif
    </div>
</div>
@endsection
