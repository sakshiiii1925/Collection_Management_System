@extends('layouts.app')
@section('title', 'Allocation Report (IR)')
@section('page-heading', 'Allocation')

@section('content')
<div class="container-fluid">
    <div class="mb-3">
        <h4 class="fw-bold mb-1">Allocation Report (IR)</h4>
        <p class="text-muted mb-0">Choose a year and month to see the loans allocated in it, one row per loan. Click any heading to see that column's values, search them and click one to filter.</p>
    </div>
    @error('format')<div class="alert alert-warning">{{ $message }}</div>@enderror

    <form method="GET" action="{{ route('allocations.report') }}" id="irForm">
        {{-- the column filters in use; the heading lists add and remove them --}}
        @foreach($texts as $i => $t)@if(is_scalar($t) && trim((string) $t) !== '')<input type="hidden" name="f[{{ $i }}]" value="{{ $t }}">@endif @endforeach
        @foreach($picked as $i => $values)@foreach((array) $values as $v)<input type="hidden" name="fv[{{ $i }}][]" value="{{ $v }}">@endforeach @endforeach
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <div class="row g-3 align-items-end">
                    <div class="col-6 col-md-2"><label class="form-label">Year</label>
                        <select name="year" class="form-select" onchange="this.form.submit()">@foreach($years as $y)<option value="{{ $y }}" @selected((int) $year === $y)>{{ $y }}</option>@endforeach</select></div>
                    <div class="col-6 col-md-2"><label class="form-label">Month</label>
                        <select name="month" class="form-select" onchange="this.form.submit()"><option value="">All months</option>
                            @for($m = 1; $m <= 12; $m++)<option value="{{ $m }}" @selected((string) $month === (string) $m)>{{ date('F', mktime(0, 0, 0, $m, 1)) }}</option>@endfor</select></div>
                    <div class="col-6 col-md-2"><label class="form-label">File</label>
                        <select name="format" class="form-select">
                            <option value="xlsx" @selected(request('format', 'xlsx') === 'xlsx')>Excel (.xlsx)</option>
                            <option value="csv" @selected(request('format') === 'csv')>CSV</option>
                            <option value="pdf" @selected(request('format') === 'pdf')>PDF</option>
                        </select></div>
                    <div class="col-6 col-md-3"><label class="form-label">Download</label>
                        <select name="layout" class="form-select">
                            <option value="ir" @selected(request('layout', 'ir') === 'ir')>One row per loan (as shown)</option>
                            <option value="history" @selected(request('layout') === 'history')>History: one row per allocation (CSV)</option>
                        </select></div>
                    <div class="col-12 col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-light border"><i class="bi bi-funnel me-1"></i>Apply filters</button>
                        <button type="submit" formaction="{{ route('allocations.report.download') }}" class="btn btn-primary"><i class="bi bi-download me-1"></i>Download</button>
                    </div>
                </div>
                <p class="mt-3 mb-0 text-muted small">
                    <strong>{{ number_format($loans) }}</strong> loan(s) allocated in this period (<strong>{{ number_format($count) }}</strong> allocation record(s), FOS and TCO, active and released).
                    @if(array_filter($filters ?? []))
                        <strong>{{ number_format($rows->total()) }}</strong> match the filters; the download keeps the same filters.
                        <a href="{{ route('allocations.report', ['year' => $year, 'month' => $month]) }}" class="ms-1">Clear filters</a>
                    @endif
                </p>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="table-responsive" style="max-height:70vh">
                <table class="table table-sm table-hover align-middle mb-0 text-nowrap">
                    <thead class="table-light" style="position:sticky;top:0;z-index:2">
                        <tr>
                            <th class="text-muted">#</th>
                            @foreach($columns as $i => $c)
                                @php $on = isset($filters[$i]); @endphp
                                <th class="col-filter-btn user-select-none {{ $on ? 'text-primary' : '' }}"
    data-col="{{ $i }}"
    role="button"
    tabindex="0"
    title="Click to filter {{ $c }}"
    style="cursor:pointer">
    {{ $c }}
</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $n => $row)
                            <tr>
                                <td class="text-muted small">{{ $rows->firstItem() + $n }}</td>
                                @foreach($row as $v)<td>{{ $cell($v) }}</td>@endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($columns) + 1 }}" class="text-center text-muted py-5">No allocation found for this period{{ array_filter($filters ?? []) ? ' and these filters' : '' }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($rows->hasPages())<div class="card-footer bg-white">{{ $rows->links() }}</div>@endif
        </div>
    </form>
</div>
<script>
(function () {
    const form = document.getElementById('irForm');
    const valuesUrl = @json(route('allocations.report.values'));
    let panel = null;
    const close = () => { if (panel) { panel.remove(); panel = null; } };
    document.addEventListener('click', e => { if (panel && !panel.contains(e.target) && !e.target.closest('.col-filter-btn')) close(); });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') close(); });

    function setFilter(col, values) {
        form.querySelectorAll('input[name="f[' + col + ']"], input[name="fv[' + col + '][]"]').forEach(x => x.remove());
        (values || []).forEach(v => {
            const h = document.createElement('input');
            h.type = 'hidden'; h.name = 'fv[' + col + '][]'; h.value = v;
            form.appendChild(h);
        });
        form.submit();
    }

    document.querySelectorAll('.col-filter-btn').forEach(th => {
        const open = async () => {
            close();
            const col = th.dataset.col;
            const chosen = new Set([...form.querySelectorAll('input[name="fv[' + col + '][]"]')].map(x => x.value));
            const hadText = !!form.querySelector('input[name="f[' + col + ']"]');
            panel = document.createElement('div');
            panel.className = 'card shadow border';
            const r = th.getBoundingClientRect();
            panel.style.cssText = 'position:fixed;z-index:1080;width:270px;top:' + (r.bottom + 4) + 'px;left:' + Math.max(8, Math.min(r.left, innerWidth - 280)) + 'px';
            panel.innerHTML = '<div class="p-2 border-bottom"><input type="search" class="form-control form-control-sm" placeholder="Search" aria-label="Search values"></div>'
                + '<div class="list list-group list-group-flush small" style="max-height:280px;overflow:auto"><div class="text-muted p-2">Loading…</div></div>'
                + '<div class="note px-2 py-1 small text-muted"></div>';
            document.body.appendChild(panel);
            const box = panel.querySelector('input[type=search]'), list = panel.querySelector('.list'), note = panel.querySelector('.note');
            let items = [];

            // clicking a value applies it at once; "(All)" removes this column's filter
            const draw = () => {
                const q = box.value.trim().toLowerCase();
                list.textContent = '';
                const add = (label, value) => {
                    const b = document.createElement('button');
                    b.type = 'button';
                    const on = value === null ? (chosen.size === 0 && !hadText) : chosen.has(value);
                    b.className = 'list-group-item list-group-item-action py-1' + (on ? ' active' : '');
                    b.textContent = label;
                    b.addEventListener('click', () => setFilter(col, value === null ? [] : [value]));
                    list.appendChild(b);
                };
                if (!q) add('(All)', null);
                const shown = items.filter(x => !q || x.label.toLowerCase().includes(q));
                shown.forEach(x => add(x.label, x.value));
                if (!shown.length) list.innerHTML = '<div class="text-muted p-2">No values</div>';
            };
            const load = async () => {
                const p = new URLSearchParams(new FormData(form));
                p.set('col', col); p.set('q', box.value.trim()); p.delete('page');
                try {
                    const res = await fetch(valuesUrl + '?' + p.toString(), { headers: { Accept: 'application/json' } });
                    if (!res.ok) throw new Error();
                    const d = await res.json();
                    items = d.values;
                    note.textContent = d.truncated ? 'Showing the first ' + items.length + '. Type in the search box to narrow the list.' : '';
                    draw();
                } catch (e) { list.innerHTML = '<div class="text-danger py-2">Could not load the values.</div>'; }
            };
            let timer;
            box.addEventListener('input', () => { if (note.textContent) { clearTimeout(timer); timer = setTimeout(load, 300); } else { draw(); } });
            box.focus();
            load();
        };
        th.addEventListener('click', e => { e.stopPropagation(); open(); });
        th.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(); } });
    });
})();
</script>
@endsection
