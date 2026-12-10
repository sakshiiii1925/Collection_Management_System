@extends('layouts.app')

@section('title', $cfg['title'])
@section('page-heading', strtoupper($type))

@section('content')
@php $inr = fn ($v) => '₹' . number_format((float) $v, 2); @endphp
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-1">{{ $showStaffFilter ? str_replace("My ", "", $cfg["title"]) : $cfg["title"] }}</h4>
        <p class="text-muted mb-0">{{ $showStaffFilter ? 'Allocated cases and what the customer said on each ' . $cfg['verb'] . ', case by case.' : 'Your allocated cases. After every ' . $cfg['verb'] . ', press Add response and pick the PTP Master code for what the customer said.' }}</p>
    </div>
    @include('partials.download-button', ['url' => route($type . '.responses')])
    </div>

    @include('partials.flash')

    <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="content-card"><p class="text-muted mb-1">Cases</p><h4 class="fw-bold mb-0">{{ number_format($stats['total']) }}</h4></div></div>
        <div class="col-md-4"><div class="content-card"><p class="text-muted mb-1">With a response</p><h4 class="fw-bold text-success mb-0">{{ number_format($stats['responded']) }}</h4></div></div>
        <div class="col-md-4"><div class="content-card"><p class="text-muted mb-1">No response yet</p><h4 class="fw-bold text-warning mb-0">{{ number_format($stats['none']) }}</h4></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route($type . '.responses') }}" class="row g-2">
                <div class="col-md-3"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Customer / loan no"></div>
                @if($showStaffFilter)
                <div class="col-md-2"><select name="employee_id" class="form-select"><option value="">All {{ $cfg['role'] }}</option>
                    @foreach($staff as $s)<option value="{{ $s->id }}" @selected((string) request('employee_id') === (string) $s->id)>{{ $s->name_as_per_aadhaar }}</option>@endforeach</select></div>
                @endif
                <div class="col-md-2"><select name="finance_name" class="form-select"><option value="">All finance</option>
                    @foreach($finances as $o)<option value="{{ $o }}" @selected(request('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-2"><select name="product" class="form-select"><option value="">All products</option>
                    @foreach($products as $o)<option value="{{ $o }}" @selected(request('product') === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-1"><select name="bucket" class="form-select"><option value="">Bkt</option>
                    @foreach(\App\Models\CollectionCase::BUCKETS as $b)<option value="{{ $b }}" @selected(request('bucket') === $b)>{{ $b }}</option>@endforeach</select></div>
                <div class="col-md-2"><select name="response" class="form-select"><option value="">All cases</option>
                    <option value="responded" @selected(request('response') === 'responded')>With response</option>
                    <option value="none" @selected(request('response') === 'none')>No response yet</option></select></div>
                <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" title="Responded from"></div>
                <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" title="Responded to"></div>
                <div class="col-auto d-flex gap-1"><button class="btn btn-primary"><i class="bi bi-search"></i></button>
                    <a href="{{ route($type . '.responses') }}" class="btn btn-light border">Reset</a></div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr>
                    <th>Customer</th><th>Finance / Product</th><th>Bkt / DPD</th><th class="text-end">EMI</th><th class="text-end">Total Due</th><th>{{ $type === 'fos' ? 'Address' : 'Mobile' }}</th><th>Allocated</th>@if($showStaffFilter)<th>{{ $cfg['role'] }}</th>@endif<th>Latest response</th><th class="text-center">Responses</th><th class="text-end"></th>
                </tr></thead>
                <tbody>
                @forelse($cases as $c)
                    @php $last = $c->followUps->first(); $alloc = $c->currentAllocations->first(); $owner = $alloc?->employee; @endphp
                    <tr>
                        <td><a href="{{ route('cases.show', $c) }}" class="text-decoration-none fw-semibold">{{ $c->customer_name }}</a><br>
                            <small class="text-muted">{{ $c->loan_account_no ?: $c->case_no }}@if($c->mobile) · <a href="tel:{{ $c->mobile }}" class="text-muted">{{ $c->mobile }}</a>@endif</small></td>
                        <td class="small">{{ $c->finance_name ?: '-' }}<br><span class="text-muted">{{ $c->product ?: '-' }}</span></td>
                        <td>{{ $c->bucket ?: '-' }}<br><small class="text-muted">{{ $c->dpd }} DPD</small></td>
                        <td class="text-end">{{ $c->emi_amount ? $inr($c->emi_amount) : '-' }}</td>
                        <td class="text-end">{{ $inr($c->outstanding_amount) }}</td>
                        <td class="small" style="max-width:220px">
                            @if($type === 'fos')
                                {{ $c->address ?: '-' }}@if($c->address) <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($c->address . ' ' . $c->city . ' ' . $c->pincode) }}" target="_blank" rel="noopener" title="Open in Maps"><i class="bi bi-geo-alt"></i></a>@endif
                                @if($c->mobile)<br><a href="tel:{{ $c->mobile }}" class="text-muted">{{ $c->mobile }}</a>@endif
                            @else
                                @if($c->mobile)<a href="tel:{{ $c->mobile }}">{{ $c->mobile }}</a>@else - @endif
                                @if($c->alternate_mobile)<br><a href="tel:{{ $c->alternate_mobile }}" class="text-muted">{{ $c->alternate_mobile }}</a>@endif
                            @endif
                        </td>
                        <td class="small text-nowrap">{{ $alloc?->allocated_at?->format('d M Y') ?: '-' }}</td>
                        @if($showStaffFilter)<td class="small">{{ $owner?->name_as_per_aadhaar ?: '-' }}</td>@endif
                        <td class="small">
                            @if($last)
                                <span class="badge bg-secondary">{{ $last->ptp_sub_code ?: (\App\Models\FollowUp::OUTCOMES[$last->outcome] ?? 'Done') }}</span>
                                {{ ($last->completed_at ?? $last->due_date)->format('d M Y') }}
                                @if($last->promise_date) · promised ₹{{ number_format($last->promise_amount, 0) }} by {{ $last->promise_date->format('d M') }}@endif
                                <div class="text-muted">{{ $last->ptpMaster?->remarks }}{{ $last->remarks ? ' · ' . \Illuminate\Support\Str::limit($last->remarks, 70) : '' }}</div>
                            @else <span class="text-muted">No response yet</span> @endif
                        </td>
                        <td class="text-center">
                            @if($c->followUps->count())
                                <button class="btn btn-sm btn-light border" data-bs-toggle="collapse" data-bs-target="#hist{{ $c->id }}">{{ $c->followUps->count() }} <i class="bi bi-chevron-down"></i></button>
                            @else <span class="text-muted">0</span> @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if($canAdd)<button class="btn btn-sm btn-primary" data-bs-toggle="collapse" data-bs-target="#add{{ $c->id }}"><i class="bi bi-plus-lg"></i> Add response</button>@endif
                        </td>
                    </tr>
                    @if($c->followUps->count())
                    <tr class="collapse" id="hist{{ $c->id }}"><td colspan="11" class="bg-light">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Date</th><th>Code</th><th>Result</th><th>Promise</th><th>Remarks</th><th>By</th></tr></thead>
                            <tbody>
                            @foreach($c->followUps as $f)
                                <tr>
                                    <td class="text-nowrap">{{ ($f->completed_at ?? $f->due_date)->format('d M Y H:i') }}</td>
                                    <td><span class="badge bg-secondary">{{ $f->ptp_sub_code ?: '-' }}</span></td>
                                    <td>{{ $f->ptpMaster?->remarks ?: (\App\Models\FollowUp::OUTCOMES[$f->outcome] ?? '-') }}</td>
                                    <td class="text-nowrap">@if($f->promise_date)₹{{ number_format($f->promise_amount, 2) }} on {{ $f->promise_date->format('d M Y') }}@else - @endif</td>
                                    <td>{{ $f->remarks ?: '-' }}</td>
                                    <td class="text-nowrap">{{ $f->employee?->name_as_per_aadhaar ?: '-' }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </td></tr>
                    @endif
                    @if($canAdd)
                    <tr class="collapse" id="add{{ $c->id }}"><td colspan="11">
                        <form method="POST" action="{{ route('follow-ups.feedback.store', $c) }}" class="row g-2 bg-light rounded p-2">
                            @csrf
                            <input type="hidden" name="role" value="{{ $cfg['role'] }}">
                            <div class="col-md-5"><label class="form-label small mb-0">Customer response ({{ $cfg['verb'] }})</label>
                                <select name="ptp_master_id" class="form-select form-select-sm" required
                                        onchange="var o=this.options[this.selectedIndex];this.closest('form').querySelector('.ptp').classList.toggle('d-none', o.dataset.ptp !== '1');this.closest('form').querySelector('.paid').classList.toggle('d-none', o.dataset.paid !== '1')">
                                    <option value="">-- Select code --</option>
                                    @foreach($options as $code => $items)
                                        <optgroup label="{{ $code }}">@foreach($items as $p)<option value="{{ $p->id }}" data-ptp="{{ \App\Models\PtpMaster::outcomeFor($p->sub_code) === 'promise_to_pay' ? 1 : 0 }}" data-paid="{{ \App\Models\PtpMaster::outcomeFor($p->sub_code) === 'paid' ? 1 : 0 }}">{{ $p->sub_code }} - {{ $p->remarks }}</option>@endforeach</optgroup>
                                    @endforeach
                                </select></div>
                            <div class="col-md-7 ptp d-none"><div class="row g-2">
                                <div class="col-6"><label class="form-label small mb-0">Promise date</label><input type="date" name="promise_date" min="{{ date('Y-m-d') }}" class="form-control form-control-sm"></div>
                                <div class="col-6"><label class="form-label small mb-0">Promise amount (₹)</label><input type="number" step="0.01" min="1" name="promise_amount" class="form-control form-control-sm"></div>
                            </div></div>
                            @include('followups._paid-fields')
                            <div class="col-md-6"><label class="form-label small mb-0">What the customer said</label><input type="text" name="remarks" maxlength="1000" class="form-control form-control-sm"></div>
                            <div class="col-md-4"><label class="form-label small mb-0">Next follow-up (optional)</label><input type="date" name="next_due_date" min="{{ date('Y-m-d') }}" class="form-control form-control-sm"></div>
                            <div class="col-md-2 d-flex align-items-end"><button class="btn btn-sm btn-primary w-100">Save</button></div>
                        </form>
                    </td></tr>
                    @endif
                @empty
                    <tr><td colspan="11" class="text-center text-muted py-5">No allocated cases found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($cases->hasPages())<div class="card-footer bg-white">{{ $cases->links() }}</div>@endif
    </div>
</div>
@endsection
