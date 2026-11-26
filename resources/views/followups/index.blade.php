@extends('layouts.app')

@section('title', 'Follow-ups')
@section('page-heading', 'Follow-ups')

@section('content')
<div class="container-fluid">
    <div class="mb-4">
        <h4 class="fw-bold mb-1">Follow-ups</h4>
        <p class="text-muted mb-0">Calls and visits that are due, upcoming or done</p>
    </div>

    @include('partials.flash')

    @php
        $tabs = ['overdue' => ['Overdue', 'danger'], 'today' => ['Today', 'warning'], 'upcoming' => ['Upcoming', 'info'], 'completed' => ['Completed', 'success']];
    @endphp
    <ul class="nav nav-tabs mb-3">
        @foreach($tabs as $key => [$label, $color])
            <li class="nav-item">
                <a class="nav-link {{ $tab === $key ? 'active' : '' }}" href="{{ route('follow-ups.index', array_filter(['tab' => $key, 'employee_id' => request('employee_id')])) }}">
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
    </form>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Due</th><th>Case</th><th>Customer</th><th>Mode</th><th>Assigned to</th><th>Result / note</th><th></th></tr></thead>
                <tbody>
                @forelse($followUps as $f)
                    <tr>
                        <td class="text-nowrap">{{ $f->due_date->format('d M Y') }}
                            @if($f->isOverdue())<span class="badge bg-danger">{{ $f->due_date->diffInDays(today()) }}d late</span>@endif</td>
                        <td><a href="{{ route('cases.show', $f->case) }}" class="text-decoration-none fw-semibold">{{ $f->case->case_no }}</a></td>
                        <td>{{ $f->case->customer_name }}<br><small class="text-muted">{{ $f->case->mobile ?: '' }}</small></td>
                        <td>{{ \App\Models\FollowUp::MODES[$f->mode] ?? $f->mode }}</td>
                        <td>{{ $f->employee?->name_as_per_aadhaar ?: '-' }}</td>
                        <td class="small">
                            @if($f->status === 'completed')
                                <strong>{{ \App\Models\FollowUp::OUTCOMES[$f->outcome] ?? '' }}</strong>
                                @if($f->promise_date) · ₹{{ number_format($f->promise_amount, 2) }} by {{ $f->promise_date->format('d M') }}@endif
                            @endif
                            {{ $f->remarks }}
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
                        <tr class="collapse" id="row{{ $f->id }}"><td colspan="7">@include('followups.complete-form', ['f' => $f])</td></tr>
                    @endif
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-5">Nothing here.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($followUps->hasPages())<div class="card-footer bg-white">{{ $followUps->links() }}</div>@endif
    </div>
</div>
@endsection
