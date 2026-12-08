@extends('layouts.app')

@section('title', 'Follow-up Summary')
@section('page-heading', 'Reports')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Follow-up Summary</h4>
            <p class="text-muted mb-0">Follow-ups due {{ $from->format('d M Y') }} – {{ $to->format('d M Y') }}: workload, completion and outcomes per caller / FOS.</p>
        </div>
        @can('reports.export')
        <div class="d-flex gap-2">
            <a href="{{ route('reports.follow-up-summary.download', request()->query()) }}" class="btn btn-outline-primary"><i class="bi bi-download me-1"></i> Download Summary</a>
            <a href="{{ route('reports.follow-up-summary.download', request()->query() + ['format' => 'report']) }}" class="btn btn-primary"><i class="bi bi-download me-1"></i> Download Feedback Report</a>
        </div>
        @endcan
    </div>

    @include('reports._filters', ['route' => 'reports.follow-up-summary', 'slot' => new \Illuminate\Support\HtmlString(
        '<div class="col-md-3"><label class="form-label small mb-1">Employee</label><select name="employee_id" class="form-select"><option value="">All</option>'
        . $employees->map(fn ($e) => '<option value="' . $e->id . '"' . ((string) request('employee_id') === (string) $e->id ? ' selected' : '') . '>' . e($e->name_as_per_aadhaar) . '</option>')->implode('')
        . '</select></div>'
        . '<div class="col-md-2"><label class="form-label small mb-1">Contact Mode</label><select name="mode" class="form-select"><option value="">All</option>'
        . collect($feedbackModes)->map(fn ($l, $k) => '<option value="' . $k . '"' . (request('mode') === $k ? ' selected' : '') . '>' . e($l) . '</option>')->implode('')
        . '</select></div>'
    )])

    <div class="row g-3 mb-3">
        <div class="col-md-2"><div class="content-card"><p class="text-muted mb-1">Total</p><h4 class="fw-bold mb-0">{{ number_format($totals['total']) }}</h4></div></div>
        <div class="col-md-2"><div class="content-card"><p class="text-muted mb-1">Completed</p><h4 class="fw-bold mb-0">{{ number_format($totals['completed']) }}</h4></div></div>
        <div class="col-md-2"><div class="content-card"><p class="text-muted mb-1">Pending</p><h4 class="fw-bold mb-0">{{ number_format($totals['pending']) }}</h4></div></div>
        <div class="col-md-2"><div class="content-card"><p class="text-muted mb-1">Overdue</p><h4 class="fw-bold mb-0 text-danger">{{ number_format($totals['overdue']) }}</h4></div></div>
        <div class="col-md-2"><div class="content-card"><p class="text-muted mb-1">Cancelled</p><h4 class="fw-bold mb-0">{{ number_format($totals['cancelled']) }}</h4></div></div>
        <div class="col-md-2"><div class="content-card"><p class="text-muted mb-1">Promised ₹</p><h4 class="fw-bold mb-0">{{ number_format($totals['ptp_amount'], 0) }}</h4></div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">By employee</div>
                <div class="table-responsive">
                    <table class="table table-hover table-sm align-middle mb-0 text-nowrap" style="font-size:.85rem;">
                        <thead class="table-light"><tr>
                            <th>Employee</th><th class="text-end">Total</th><th class="text-end">Completed</th><th class="text-end">Pending</th>
                            <th class="text-end">Overdue</th><th class="text-end">Cancelled</th><th class="text-end">Completion</th>
                            <th class="text-end">PTP</th><th class="text-end">PTP ₹</th>
                        </tr></thead>
                        <tbody>
                        @forelse($staff as $s)
                            <tr>
                                <td class="fw-semibold">{{ $s['employee'] }}</td>
                                <td class="text-end">{{ $s['total'] }}</td>
                                <td class="text-end">{{ $s['completed'] }}</td>
                                <td class="text-end">{{ $s['pending'] }}</td>
                                <td class="text-end {{ $s['overdue'] ? 'text-danger fw-semibold' : '' }}">{{ $s['overdue'] }}</td>
                                <td class="text-end">{{ $s['cancelled'] }}</td>
                                <td class="text-end">{{ $s['completion'] }}%</td>
                                <td class="text-end">{{ $s['ptp'] }}</td>
                                <td class="text-end">{{ number_format($s['ptp_amount'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center text-muted py-5">No follow-ups in this period.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold">Outcomes <small class="text-muted fw-normal">(completed)</small></div>
                <table class="table table-sm mb-0" style="font-size:.85rem;"><tbody>
                    @foreach($outcomes as $o)<tr><td>{{ $o['label'] }}</td><td class="text-end">{{ $o['count'] }}</td></tr>@endforeach
                </tbody></table>
            </div>
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">By mode</div>
                <table class="table table-sm mb-0" style="font-size:.85rem;"><tbody>
                    @foreach($modes as $m)<tr><td>{{ $m['label'] }}</td><td class="text-end">{{ $m['count'] }}</td></tr>@endforeach
                </tbody></table>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm mt-3">
        <div class="card-header bg-white fw-semibold">Feedback Report <small class="text-muted fw-normal">(completed follow-ups per action code)</small></div>
        <div class="table-responsive">
            <table class="table table-bordered table-sm align-middle mb-0 text-center" style="font-size:.8rem;">
                <thead class="table-light"><tr>
                    <th class="text-start">Name</th>@foreach($feedbackReport['columns'] as $c)<th>{{ $c }}</th>@endforeach<th>Total</th>
                </tr></thead>
                <tbody>
                @forelse($feedbackReport['rows'] as $row)
                    <tr><td class="text-start text-nowrap">{{ $row['name'] }}</td>@foreach($row['counts'] as $n)<td>{{ $n }}</td>@endforeach<td class="fw-semibold">{{ $row['total'] }}</td></tr>
                @empty
                    <tr><td colspan="{{ count($feedbackReport['columns']) + 2 }}" class="text-muted py-4">No completed feedback for the selected dates / contact mode.</td></tr>
                @endforelse
                </tbody>
                @if($feedbackReport['rows'])
                <tfoot><tr class="table-light fw-semibold"><td class="text-start">Sum</td>@foreach($feedbackReport['sum']['counts'] as $n)<td>{{ $n }}</td>@endforeach<td>{{ $feedbackReport['sum']['total'] }}</td></tr></tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
