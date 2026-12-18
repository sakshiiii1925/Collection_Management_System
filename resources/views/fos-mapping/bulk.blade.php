@extends('layouts.app')
@section('title', 'Bulk Assign by Product')
@section('page-heading', 'Employee Master')

@php $sel = fn ($name, $opts, $ph) => view('employees.partials_select', ['name' => $name, 'options' => $opts, 'selected' => old($name), 'placeholder' => $ph])->render(); @endphp

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div>
            <h4 class="fw-bold mb-1">Bulk Assign by Product</h4>
            <p class="text-muted mb-0">Pick a product and who looks after it (Product Manager, Team Leader, Manager, Telecaller, Finance), tick the FOS, save once.</p>
        </div>
        <a href="{{ route('fos-mapping.index') }}" class="btn btn-light border btn-sm"><i class="bi bi-arrow-left me-1"></i>FOS Mapping</a>
    </div>

    @include('partials.flash')

    {{-- 1. Find the FOS --}}
    <div class="card border-0 shadow-sm mb-3"><div class="card-body">
        <h6 class="fw-bold mb-2">1. Find the FOS</h6>
        <form method="GET" action="{{ route('fos-mapping.bulk') }}" class="row g-2">
            <div class="col-md-3"><input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="FOS name or ID"></div>
            <div class="col-md-3"><select name="branch_name" class="form-select"><option value="">All branches</option>@foreach($branches as $o)<option value="{{ $o }}" @selected(request('branch_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="finance_name" class="form-select"><option value="">All finances</option>@foreach($finances as $o)<option value="{{ $o }}" @selected(request('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="manager_name" class="form-select"><option value="">All managers</option>@foreach($managers as $o)<option value="{{ $o }}" @selected(request('manager_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="team_leader_name" class="form-select"><option value="">All team leaders</option>@foreach($teamLeaders as $o)<option value="{{ $o }}" @selected(request('team_leader_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="telecaller_name" class="form-select"><option value="">All telecallers</option>@foreach($telecallers as $o)<option value="{{ $o }}" @selected(request('telecaller_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            <div class="col-md-3"><select name="has_product" class="form-select"><option value="">Any product</option>@foreach($products as $o)<option value="{{ $o }}" @selected(request('has_product') === $o)>Works {{ $o }}</option>@endforeach</select></div>
            <div class="col-md-3 d-flex gap-2 align-items-center">
                <div class="form-check mb-0"><input class="form-check-input" type="checkbox" name="show" value="no_pm" id="noPm" @checked(request('show') === 'no_pm')><label class="form-check-label small" for="noPm">only without own manager for that product</label></div>
            </div>
            <div class="col-12 d-flex gap-2"><button class="btn btn-primary"><i class="bi bi-search me-1"></i>Search</button><a href="{{ route('fos-mapping.bulk') }}" class="btn btn-light border">Reset</a></div>
        </form>
    </div></div>

    <form method="POST" action="{{ route('fos-mapping.bulk.save') }}" id="bulkForm">
        @csrf
        @foreach(['branch_name', 'finance_name', 'manager_name', 'team_leader_name', 'telecaller_name', 'has_product', 'show', 'search'] as $keep)
            @if(request()->filled($keep))<input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">@endif
        @endforeach

        {{-- 2. What to apply --}}
        <div class="card border-0 shadow-sm mb-3"><div class="card-body">
            <h6 class="fw-bold mb-2">2. What to set for that product on the ticked FOS</h6>
            @if($errors->any())<div class="alert alert-danger py-2">@foreach($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
            <div class="row g-2">
                <div class="col-md-3"><label class="form-label small fw-semibold">Product *</label>
                    <select name="product" class="form-select" required><option value="">Select product</option>@foreach($products as $o)<option value="{{ $o }}" @selected(old('product', request('has_product')) === $o)>{{ $o }}</option>@endforeach</select></div>
                <div class="col-md-9 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="add_product" value="1" id="addProduct" @checked(old('add_product'))><label class="form-check-label small" for="addProduct">Also add this product to FOS who do not have it yet</label></div></div>
                <div class="col-12"><div class="small text-muted mb-1">Fill the boxes you want to set for this product. A blank box keeps what the FOS has now.</div></div>
                <div class="col-md-3"><label class="form-label small mb-1">Product Manager</label>{!! $sel('product_manager_name', $productManagers, 'Product Manager') !!}</div>
                <div class="col-md-3"><label class="form-label small mb-1">Team Leader</label>{!! $sel('team_leader_name', $teamLeaders, 'Team Leader') !!}</div>
                <div class="col-md-2"><label class="form-label small mb-1">Manager</label>{!! $sel('manager_name', $managers, 'Manager') !!}</div>
                <div class="col-md-2"><label class="form-label small mb-1">Telecaller (TCO)</label>{!! $sel('telecaller_name', $telecallers, 'Telecaller (TCO)') !!}</div>
                <div class="col-md-2"><label class="form-label small mb-1">Finance</label><select name="finance_name" class="form-select"><option value="">Finance</option>@foreach($finances as $o)<option value="{{ $o }}" @selected(old('finance_name') === $o)>{{ $o }}</option>@endforeach</select></div>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
                <button type="submit" name="action" value="assign" class="btn btn-success"><i class="bi bi-check2-circle me-1"></i>Assign to <span class="pickedCount">0</span> FOS</button>
                <button type="submit" name="action" value="clear" class="btn btn-outline-danger" onclick="return confirm('Remove this product\'s own mapping (Product Manager, Team Leader, Manager, Telecaller, Finance) for the ticked FOS? They will fall back to their FOS defaults.')"><i class="bi bi-x-circle me-1"></i>Clear this product's mapping</button>
            </div>
        </div></div>

        {{-- 3. Tick the FOS --}}
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="fw-bold mb-0">3. Tick the FOS <span class="text-muted fw-normal">({{ $fos->count() }} shown @if($total > $limit) of {{ $total }} — narrow the filters to see the rest @endif)</span></h6>
                <span class="small"><span class="pickedCount fw-bold">0</span> ticked</span>
            </div>
            <div class="table-responsive" style="max-height:60vh">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light sticky-top"><tr>
                        <th style="width:36px"><input type="checkbox" class="form-check-input" id="pickAll" title="Tick all shown"></th>
                        <th>FOS</th><th>Branch</th><th>Product-wise mapping</th>
                    </tr></thead>
                    <tbody>
                    @forelse($fos as $e)
                        @php $o = $e->officeDetails; @endphp
                        <tr>
                            <td><input type="checkbox" class="form-check-input pick" name="ids[]" value="{{ $e->id }}" @checked(in_array($e->id, (array) old('ids', [])))></td>
                            <td><span class="fw-semibold">{{ $e->name_as_per_aadhaar }}</span><br><small class="text-muted">{{ $e->employee_id }}</small></td>
                            <td>{{ $o?->branch_name ?: '-' }}</td>
                            <td>@forelse($e->product_list as $pr)
                                <div class="small mb-1"><span class="badge bg-light text-dark border">{{ $pr }}</span>
                                    PM <strong>{{ $e->mappingFor($pr, 'product_manager_name') ?: '—' }}</strong>
                                    <span class="text-muted">· TL {{ $e->mappingFor($pr, 'team_leader_name') ?: '—' }} · Mgr {{ $e->mappingFor($pr, 'manager_name') ?: '—' }} · TCO {{ $e->mappingFor($pr, 'telecaller_name') ?: '—' }} · {{ $e->mappingFor($pr, 'finance_name') ?: '—' }}</span></div>
                                @empty <span class="text-muted">No products</span> @endforelse</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-5">No FOS match these filters.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    const picks = () => document.querySelectorAll('.pick');
    const refresh = () => document.querySelectorAll('.pickedCount').forEach(el => el.textContent = document.querySelectorAll('.pick:checked').length);
    document.getElementById('pickAll')?.addEventListener('change', e => { picks().forEach(c => c.checked = e.target.checked); refresh(); });
    picks().forEach(c => c.addEventListener('change', refresh));
    refresh();
})();
</script>
@endsection
