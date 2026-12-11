@extends('layouts.app')

@section('title', $cfg['title'])
@section('page-heading', $cfg['title'])

@section('content')
@php
    $inr = fn ($v) => '₹' . number_format((float) $v, 0);
    $user = auth()->user();
    $can = fn ($p) => $user->can($p);
@endphp

<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h2 class="page-title">{{ $cfg['title'] }}</h2>
        <p class="page-subtitle mb-0">
            @if($person) {{ $person->name_as_per_aadhaar }} ({{ $person->employee_id }}) · @endif{{ $cfg['subtitle'] }}
            @if($everything) <span class="badge bg-primary-subtle text-primary ms-1">All data</span> @endif
        </p>
    </div>
    <div class="d-flex gap-2 align-items-center flex-wrap">
        @if($isAdmin)
            <form method="GET" class="d-flex gap-2 align-items-center">
                <select name="employee_id" class="form-select form-select-sm" style="min-width:230px" onchange="this.form.submit()">
                    <option value="">Everyone (all data)</option>
                    @foreach($pickList as $p)
                        <option value="{{ $p->id }}" @selected($person && $person->id === $p->id)>{{ $p->name_as_per_aadhaar }} ({{ $p->employee_id }})</option>
                    @endforeach
                </select>
            </form>
        @endif
        <button class="btn btn-light border btn-sm"><i class="bi bi-calendar3 me-2"></i>{{ date('d M Y') }}</button>
    </div>
</div>

@include('partials.flash')

@if($nobody)
    <div class="alert alert-warning">Your login is not linked to an employee record, so no cases can be shown. Ask HR / admin to link your login to your employee profile.</div>
@endif

{{-- KPIs --}}
<div class="row g-3 mb-4">
    @php
        $kpis = [
            ['Active Cases', $stats['activeCases'], $stats['totalCases'] . ' total', 'bi-briefcase', 'blue', $can('allocations.view') ? route('allocations.index', ['allocation' => 'allocated']) : null],
            ['Total Due Amount', $inr($stats['outstanding']), 'On active cases', 'bi-exclamation-circle', 'orange', null],
            ['Collected This Month', $inr($stats['monthCollected']), 'Today ' . $inr($stats['todayCollected']) . ' · ' . $stats['recovered'] . '% recovered', 'bi-cash-stack', 'green', $can('collections.view') ? route('collections.index') : null],
            ['Awaiting Verification', $stats['pendingReceipts'], $inr($stats['pendingReceiptAmount']) . ' in receipts', 'bi-patch-check', 'teal', $can('collections.view') ? route('collections.index', ['status' => 'pending']) : null],
            ['Follow-ups Today', $stats['followToday'], $stats['followOverdue'] . ' overdue', 'bi-telephone-outbound', 'blue', $can('followups.view') ? route('follow-ups.index', ['tab' => $stats['followOverdue'] ? 'overdue' : 'today']) : null],
            ['Promises (PTP)', $stats['promisesOpen'], 'Cases marked promised', 'bi-hourglass-split', 'orange', null],
        ];
        if ($isAdmin) {
            // admin overview: no "Awaiting Verification" / "Promises (PTP)" cards
            $kpis = array_values(array_filter($kpis, fn ($k) => ! in_array($k[0], ['Awaiting Verification', 'Promises (PTP)'], true)));
        }
    @endphp
    @if(isset($stats['totalCalls']))
        @php
            $callKpis = [
                ['Calling', $stats['totalCalls'], 'Active cases to call this month', 'bi-telephone', 'blue', null],
                ['Pending Calls', $stats['remainingCalls'], $stats['calledCases'] . ' called · ' . $stats['remainingCalls'] . ' still to call', 'bi-telephone-forward', 'orange', $can('followups.view') ? route('follow-ups.index') : null],
            ];
            // Tele caller dashboard: Allocation, Calling and Pending Calls; the TCO Manager keeps the full set
            $allocKpi = ['Allocation', $stats['activeCases'], 'Cases allocated to you', 'bi-briefcase', 'teal', $can('allocations.view') ? route('allocations.download') : null];
            $kpis = $type === 'tco' ? array_merge([$allocKpi], $callKpis) : array_merge($callKpis, $kpis);
        @endphp
    @endif
    @foreach($kpis as [$label, $value, $note, $icon, $color, $link])
        <div class="col-xl-4 col-md-6">
            <div class="content-card">
                <div class="d-flex justify-content-between">
                    <div>
                        <p class="text-muted mb-2">{{ $label }}</p>
                        <h3 class="fw-bold mb-1">@if($link)<a href="{{ $link }}" class="text-decoration-none text-reset">{{ $value }}</a>@else{{ $value }}@endif</h3>
                        <small class="text-muted">{{ $note }}</small>
                    </div>
                    <div class="stat-icon {{ $color }}"><i class="bi {{ $icon }}"></i></div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3 mb-4">
    <div class="col-xl-4">
        <div class="content-card h-100">
            <h6 class="fw-bold mb-1">Total Due Amount by Bucket</h6>
            <p class="text-muted small mb-3">Active cases by days past due</p>
            @php $maxAmt = max(1, (float) $byBucket->max('amount')); @endphp
            @foreach(\App\Models\CollectionCase::BUCKETS as $b)
                @php $row = $byBucket[$b] ?? null; @endphp
                <div class="mb-3">
                    <div class="d-flex justify-content-between small"><span class="fw-semibold">Bucket {{ $b }} <small class="text-muted fw-normal">{{ \App\Models\CollectionCase::bucketRange($b) }}</small></span><span>{{ $row->total ?? 0 }} · {{ $inr($row->amount ?? 0) }}</span></div>
                    <div class="progress" style="height:8px"><div class="progress-bar" style="width: {{ round(($row->amount ?? 0) / $maxAmt * 100) }}%"></div></div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="col-xl-8">
        <div class="content-card h-100">
            <h6 class="fw-bold mb-1">Priority Cases</h6>
            <p class="text-muted small mb-3">Highest days-past-due first</p>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr><th>Customer</th><th>Bucket</th><th class="text-end">DPD</th><th class="text-end">Total Due Amount</th><th>FOS</th><th>TCO</th></tr></thead>
                <tbody>
                @forelse($topCases as $c)
                    <tr>
                        <td><a href="{{ route('cases.show', $c) }}" class="text-decoration-none fw-semibold">{{ $c->customer_name }}</a><br><small class="text-muted">{{ $c->loan_account_no ?: $c->case_no }}</small></td>
                        <td>{{ $c->bucket ?: '-' }}</td>
                        <td class="text-end">{{ $c->dpd }}</td>
                        <td class="text-end">{{ $inr($c->outstanding_amount) }}</td>
                        <td>{{ $c->currentFos?->employee?->name_as_per_aadhaar ?: '-' }}</td>
                        <td>{{ $c->currentTco?->employee?->name_as_per_aadhaar ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No active cases.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>

@if(in_array($type, ['tco', 'fos'], true))
<div class="row g-3 mb-4">
    <div class="col-xl-8">
        <div class="content-card h-100">
            <h6 class="fw-bold mb-1">{{ $type === 'tco' ? 'Calls to Make' : 'Visits to Make' }}</h6>
            <p class="text-muted small mb-3">Due today and overdue. Record each result with a {{ $type === 'tco' ? 'TC (calling)' : 'FV (field visit)' }} code from the PTP Master.</p>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr><th>Due</th><th>Customer</th><th>Mode</th><th class="text-end">Total Due Amount</th><th></th></tr></thead>
                <tbody>
                @forelse($workList as $f)
                    <tr>
                        <td class="text-nowrap">{{ $f->due_date->format('d M') }} @if($f->isOverdue())<span class="badge bg-danger">{{ $f->due_date->diffInDays(today()) }}d late</span>@endif</td>
                        <td><a href="{{ route('cases.show', $f->case) }}" class="text-decoration-none fw-semibold">{{ $f->case->customer_name }}</a><br><small class="text-muted">{{ $f->case->loan_account_no ?: $f->case->case_no }}{{ $f->case->mobile ? ' · ' . $f->case->mobile : '' }}</small></td>
                        <td>{{ \App\Models\FollowUp::MODES[$f->mode] ?? $f->mode }}</td>
                        <td class="text-end">{{ $inr($f->case->outstanding_amount) }}</td>
                        <td class="text-end">@can('followups.edit')<button class="btn btn-sm btn-light border" data-bs-toggle="collapse" data-bs-target="#work{{ $f->id }}">Record result</button>@endcan</td>
                    </tr>
                    @can('followups.edit')
                        <tr class="collapse" id="work{{ $f->id }}"><td colspan="5">@include('followups.complete-form', ['f' => $f])</td></tr>
                    @endcan
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Nothing due. {{ $type === 'tco' ? 'No calls' : 'No visits' }} pending today.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="content-card h-100">
            <h6 class="fw-bold mb-1">This Month by PTP Code</h6>
            <p class="text-muted small mb-3">Results recorded from the PTP Master</p>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
                <thead><tr><th>Code</th><th class="text-end">Count</th><th class="text-end">Promised</th></tr></thead>
                <tbody>
                @forelse($ptpSummary as $r)
                    <tr><td class="fw-semibold">{{ $r->ptp_sub_code }}</td><td class="text-end">{{ $r->total }}</td><td class="text-end">{{ $r->amount ? $inr($r->amount) : '-' }}</td></tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted py-4">No results recorded this month.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>
@endif

@if($feedbackCases)
@php
    $fbOptions = \App\Models\PtpMaster::optionsFor(strtoupper($type));
@endphp
<div class="content-card mb-4" id="allocation-feedback">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-1">Allocation-wise Follow-up Feedback</h6>
            <p class="text-muted small mb-0">Every allocated case with its latest {{ $type === 'tco' ? 'call' : 'visit' }} feedback.{{ $canAddFeedback ? ' Add feedback with a PTP Master code.' : '' }}</p>
        </div>
        <form method="GET" class="d-flex gap-2">
            @if($person && $isAdmin)<input type="hidden" name="employee_id" value="{{ $person->id }}">@endif
            <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Customer / loan no">
            <button class="btn btn-sm btn-light border">Search</button>
        </form>
    </div>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>Customer</th><th>Bucket</th><th class="text-end">Total Due Amount</th><th>Last feedback</th><th>Next follow-up</th><th></th></tr></thead>
        <tbody>
        @forelse($feedbackCases as $c)
            @php $last = $c->latestFeedback; $next = $c->followUps->first(); @endphp
            <tr>
                <td><a href="{{ route('cases.show', $c) }}" class="text-decoration-none fw-semibold">{{ $c->customer_name }}</a><br><small class="text-muted">{{ $c->loan_account_no ?: $c->case_no }}</small></td>
                <td>{{ $c->bucket ?: '-' }}</td>
                <td class="text-end">{{ $inr($c->outstanding_amount) }}</td>
                <td class="small">
                    @if($last)
                        <span class="badge bg-secondary">{{ $last->ptp_sub_code ?: (\App\Models\FollowUp::OUTCOMES[$last->outcome] ?? '') }}</span>
                        {{ ($last->completed_at ?? $last->due_date)->format('d M') }}
                        @if($last->promise_date) · ₹{{ number_format($last->promise_amount, 0) }} by {{ $last->promise_date->format('d M') }}@endif
                        <div class="text-muted">{{ $last->ptpMaster?->remarks }}{{ $last->remarks ? ' · ' . \Illuminate\Support\Str::limit($last->remarks, 60) : '' }}</div>
                    @else <span class="text-muted">No feedback yet</span> @endif
                </td>
                <td class="small text-nowrap">{{ $next ? $next->due_date->format('d M Y') : '-' }}</td>
                <td class="text-end">@if($canAddFeedback)<button class="btn btn-sm btn-light border" data-bs-toggle="collapse" data-bs-target="#fb{{ $c->id }}">Add feedback</button>@endif</td>
            </tr>
            @if($canAddFeedback)
            <tr class="collapse" id="fb{{ $c->id }}"><td colspan="6">
                <form method="POST" action="{{ route('follow-ups.feedback.store', $c) }}" class="row g-2 bg-light rounded p-2">
                    @csrf
                    <input type="hidden" name="role" value="{{ strtoupper($type) }}">
                    <div class="col-md-5"><label class="form-label small mb-0">Result (PTP Master)</label>
                        <select name="ptp_master_id" class="form-select form-select-sm" required
                                onchange="var o=this.options[this.selectedIndex];this.closest('form').querySelector('.ptp').classList.toggle('d-none', o.dataset.ptp !== '1')">
                            <option value="">-- Select code --</option>
                            @foreach($fbOptions as $code => $items)
                                <optgroup label="{{ $code }}">@foreach($items as $p)<option value="{{ $p->id }}" data-ptp="{{ \App\Models\PtpMaster::outcomeFor($p->sub_code) === 'promise_to_pay' ? 1 : 0 }}">{{ $p->sub_code }} - {{ $p->remarks }}</option>@endforeach</optgroup>
                            @endforeach
                        </select></div>
                    <div class="col-md-7 ptp d-none"><div class="row g-2">
                        <div class="col-6"><label class="form-label small mb-0">Promise date</label><input type="date" name="promise_date" min="{{ date('Y-m-d') }}" class="form-control form-control-sm"></div>
                        <div class="col-6"><label class="form-label small mb-0">Promise amount (₹)</label><input type="number" step="0.01" min="1" name="promise_amount" class="form-control form-control-sm"></div>
                    </div></div>
                    <div class="col-md-6"><label class="form-label small mb-0">Remarks</label><input type="text" name="remarks" class="form-control form-control-sm"></div>
                    <div class="col-md-4"><label class="form-label small mb-0">Next follow-up (optional)</label><input type="date" name="next_due_date" min="{{ date('Y-m-d') }}" class="form-control form-control-sm"></div>
                    <div class="col-md-2 d-flex align-items-end"><button class="btn btn-sm btn-primary w-100">Save</button></div>
                </form>
            </td></tr>
            @endif
        @empty
            <tr><td colspan="6" class="text-center text-muted py-4">No allocated cases.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    @if($feedbackCases->hasPages())<div class="mt-3">{{ $feedbackCases->fragment('allocation-feedback')->links() }}</div>@endif
</div>
@endif

@if($cfg['team'] === 'TCO')
<div class="content-card mb-4">
    <h6 class="fw-bold mb-1">{{ $cfg['team'] === 'TCO' ? 'Tele Caller' : 'FOS' }} Performance</h6>
    <p class="text-muted small mb-3">Live cases, total due amount and verified collection this month</p>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Name</th><th class="text-end">Active Cases</th><th class="text-end">Total Due Amount</th>@if($cfg['team'] === 'FOS')<th class="text-end">Visits (today)</th><th class="text-end">Visits (month)</th><th class="text-end">Promises (month)</th>@endif<th class="text-end">Collected (today)</th><th class="text-end">Collected (month)</th><th></th></tr></thead>
        <tbody>
        @forelse($members as $m)
            <tr>
                <td class="fw-semibold">{{ $m->employee->name_as_per_aadhaar }}<br><small class="text-muted fw-normal">{{ $m->employee->employee_id }}</small></td>
                <td class="text-end">{{ $m->cases }}</td>
                <td class="text-end">{{ $inr($m->outstanding) }}</td>
                @if($cfg['team'] === 'FOS')<td class="text-end">{{ $m->visitsToday }}</td><td class="text-end">{{ $m->visitsMonth }}</td><td class="text-end">{{ $m->promises }}</td>@endif
                <td class="text-end">{{ $inr($m->today) }}</td>
                <td class="text-end">{{ $inr($m->collected) }}</td>
                <td class="text-end">@can('allocations.view')<a class="btn btn-sm btn-light border" href="{{ route('allocations.index', ['allocation' => 'allocated', 'employee_id' => $m->employee->id]) }}">Cases</a>@endcan</td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted py-4">No team members mapped yet. Map FOS to this person in FOS Mapping.</td></tr>
        @endforelse
        </tbody>
        @if($members->isNotEmpty())
        <tfoot><tr class="fw-bold"><td>Total</td><td class="text-end">{{ $members->sum('cases') }}</td><td class="text-end">{{ $inr($members->sum('outstanding')) }}</td>@if($cfg['team'] === 'FOS')<td class="text-end">{{ $members->sum('visitsToday') }}</td><td class="text-end">{{ $members->sum('visitsMonth') }}</td><td class="text-end">{{ $members->sum('promises') }}</td>@endif<td class="text-end">{{ $inr($members->sum('today')) }}</td><td class="text-end">{{ $inr($members->sum('collected')) }}</td><td></td></tr></tfoot>
        @endif
    </table></div>
</div>
@endif

@if($type === 'tco-manager')
<div class="content-card mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-1">Daily Collection</h6>
            <p class="text-muted small mb-0">Verified collection on tele caller cases, day by day</p>
        </div>
        <form method="GET" class="d-flex gap-2 align-items-center">
            @if($person)<input type="hidden" name="employee_id" value="{{ $person->id }}">@endif
            <input type="month" name="month" value="{{ $dailyMonth }}" max="{{ date('Y-m') }}" class="form-control form-control-sm" onchange="this.form.submit()">
        </form>
    </div>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>Date</th><th class="text-end">Receipts</th><th class="text-end">Cases</th><th class="text-end">Collection</th></tr></thead>
        <tbody>
        @forelse($dailyRows as $d)
            <tr @if($d->day === date('Y-m-d')) class="table-success" @endif>
                <td>{{ \Carbon\Carbon::parse($d->day)->format('d M Y, D') }}</td>
                <td class="text-end">{{ $d->receipts }}</td><td class="text-end">{{ $d->cases }}</td><td class="text-end">{{ $inr($d->total) }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-4">No verified collection in this month.</td></tr>
        @endforelse
        </tbody>
        @if($dailyRows->isNotEmpty())
        <tfoot><tr class="fw-bold"><td>Total</td><td class="text-end">{{ $dailyRows->sum('receipts') }}</td><td class="text-end">{{ $dailyRows->sum('cases') }}</td><td class="text-end">{{ $inr($dailyRows->sum('total')) }}</td></tr></tfoot>
        @endif
    </table></div>
</div>
@endif

@if($type === 'branch-manager')
<div class="content-card mb-4">
    <h6 class="fw-bold mb-3">Branches</h6>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Branch</th><th class="text-end">Active Cases</th><th class="text-end">Total Due Amount</th><th class="text-end">Collected (month)</th></tr></thead>
        <tbody>
        @forelse($branchRows as $r)
            <tr><td class="fw-semibold">{{ $r->branch->name }}</td><td class="text-end">{{ $r->cases }}</td><td class="text-end">{{ $inr($r->outstanding) }}</td><td class="text-end">{{ $inr($r->collected) }}</td></tr>
        @empty
            <tr><td colspan="4" class="text-center text-muted py-4">No branch is assigned to this manager.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endif

<div class="content-card">
    <h6 class="fw-bold mb-3">Recent Receipts</h6>
    <div class="table-responsive"><table class="table table-sm align-middle mb-0">
        <thead><tr><th>Receipt</th><th>Customer</th><th>Collected By</th><th class="text-end">Amount</th><th>Status</th></tr></thead>
        <tbody>
        @forelse($recentReceipts as $r)
            <tr><td>{{ $r->receipt_no }}<br><small class="text-muted">{{ $r->collected_on?->format('d M Y') }}</small></td>
                <td>{{ $r->case?->customer_name }}</td><td>{{ $r->collector?->name_as_per_aadhaar ?: '-' }}</td>
                <td class="text-end">{{ $inr($r->amount) }}</td><td>{{ ucfirst($r->status) }}</td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-muted py-4">No receipts yet.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
@endsection
