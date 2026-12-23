@extends('layouts.app')

@section('title', 'Allocation Data Upload')
@section('page-heading', 'Allocation')

@section('content')
@php
    $steps = [1 => 'Data Load Source', 2 => 'Data / Table Mapping', 3 => 'Data Validation', 4 => 'Data Load Results'];
    $inr = fn ($v) => '₹' . number_format((float) $v, 0);
@endphp
<style>
    .dl-steps { display:flex; gap:0; list-style:none; padding:0; margin:0 0 1.25rem; flex-wrap:wrap; }
    .dl-steps li { flex:1 1 0; min-width:150px; padding:.65rem 1rem; background:#f1f3f5; color:#6c757d; font-weight:600; font-size:.9rem; border-right:2px solid #fff; display:flex; align-items:center; gap:.6rem; }
    .dl-steps li .n { width:26px; height:26px; border-radius:50%; background:#cfd4da; color:#fff; display:inline-flex; align-items:center; justify-content:center; font-size:.8rem; flex:none; }
    .dl-steps li.done { background:#e7f4ec; color:#1e6b3a; }
    .dl-steps li.done .n { background:#2e9a57; }
    .dl-steps li.active { background:#212529; color:#fff; }
    .dl-steps li.active .n { background:#B8923A; }
    .dl-steps a { color:inherit; text-decoration:none; }
</style>

<div class="container-fluid">
    <div class="mb-3">
        <h4 class="fw-bold mb-1">Allocation Data Upload</h4>
        <p class="text-muted mb-0">Load the finance company's allocation data. Each row becomes a case and is allocated to the FOS / TCO named in it. To update loans already loaded, upload <strong>Loan No</strong> with just the columns that changed: they show as <em>Update</em> and the other columns keep their saved values. Only <strong>Loan No</strong> is required. Everything else may be left blank, but what is filled in must be in CAPITAL letters: <strong>Case Status</strong> must be ROLLBACK, STABLE, FLOW or NORMAL and <strong>Allocation</strong> must be ALLOCATED, <strong>Branch</strong> and <strong>Agency Name</strong> must be in capital letters, spelled exactly as in Agency &amp; Branch. Otherwise the row is not uploaded.</p>
    </div>

    <ol class="dl-steps">
        @foreach($steps as $n => $label)
            <li class="{{ $n < $step ? 'done' : ($n === $step ? 'active' : '') }}">
                <span class="n">@if($n < $step)<i class="bi bi-check-lg"></i>@else{{ $n }}@endif</span>
                @if($n < $step && $step < 4)
                    <a href="{{ route($n === 1 ? 'allocations.import' : 'allocations.import.mapping') }}">{{ $label }}</a>
                @else
                    <span>{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>

    @include('partials.flash')
    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
    @endif

    {{-- ============================== STEP 1 : DATA LOAD SOURCE ============================== --}}
    @if($step === 1)
    <form method="POST" action="{{ route('allocations.import.source') }}" enctype="multipart/form-data" id="sourceForm">
        @csrf
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Data Load Source</h6></div>
            <div class="card-body">
                @php $from = old('import_from', 'file'); @endphp
                <div class="row mb-3">
                    <label class="col-md-3 col-form-label fw-semibold">Import From</label>
                    <div class="col-md-9 pt-2">
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="import_from" id="fromFile" value="file" @checked($from === 'file')>
                            <label class="form-check-label" for="fromFile">Upload file, comma separated (*.csv) or tab delimited &mdash; Excel (*.xlsx) also works</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="import_from" id="fromPaste" value="paste" @checked($from === 'paste')>
                            <label class="form-check-label" for="fromPaste">Copy and Paste</label>
                        </div>
                    </div>
                </div>

                <div id="boxFile" class="row mb-3">
                    <label class="col-md-3 col-form-label fw-semibold">File <span class="text-danger">*</span></label>
                    <div class="col-md-6">
                        <input type="file" name="file" accept=".xlsx,.csv,.txt,.tsv" class="form-control">
                        <div class="form-text">The first row with text is read as the column headings. Format <strong>Loan No</strong> as Text in Excel.</div>
                    </div>
                </div>

                <div id="boxPaste">
                    <div class="row mb-3">
                        <label class="col-md-3 col-form-label fw-semibold">Copy and Paste Delimited Data <span class="text-danger">*</span></label>
                        <div class="col-md-9">
                            <textarea name="paste_data" rows="8" class="form-control font-monospace small" placeholder="Loan No&#9;Customer Name&#9;Pos&#9;Bkt&#9;Branch&#9;Fos Emp Id&#9;Tco Emp Id&#10;1010210000200001&#9;SAMPLE CUSTOMER&#9;21000&#9;BKT-2&#9;SATARA&#9;1220&#9;1242">{{ old('paste_data') }}</textarea>
                            <div class="form-text">First line = column headings. You can paste straight from Excel (tab separated).</div>
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-md-3 col-form-label fw-semibold">Separator <span class="text-danger">*</span></label>
                        <div class="col-md-4">
                            @php $sepOld = old('separator', 'tab'); @endphp
                            <select name="separator" id="separator" class="form-select">
                                <option value="tab" @selected($sepOld === 'tab')>Tab</option>
                                <option value="comma" @selected($sepOld === 'comma')>Comma ( , )</option>
                                <option value="semicolon" @selected($sepOld === 'semicolon')>Semicolon ( ; )</option>
                                <option value="pipe" @selected($sepOld === 'pipe')>Pipe ( | )</option>
                                <option value="space" @selected($sepOld === 'space')>Space</option>
                                <option value="other" @selected($sepOld === 'other')>Other&hellip;</option>
                            </select>
                        </div>
                        <div class="col-md-2" id="customSepBox">
                            <input type="text" name="custom_separator" maxlength="1" value="{{ old('custom_separator') }}" class="form-control" placeholder="Character">
                        </div>
                    </div>
                    <div class="row mb-3">
                        <label class="col-md-3 col-form-label fw-semibold">Optionally Enclosed By</label>
                        <div class="col-md-2">
                            <input type="text" name="enclosure" maxlength="1" value="{{ old('enclosure', '"') }}" class="form-control" placeholder='"'>
                        </div>
                        <div class="col-md-7 form-text align-self-center">A value containing the separator can be wrapped in this character, e.g. <code>"MANE, GAURI"</code>.</div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2 flex-wrap">
                <button class="btn btn-primary">Next <i class="bi bi-arrow-right ms-1"></i></button>
                <a href="{{ route('allocations.import.template') }}" class="btn btn-light border"><i class="bi bi-download me-1"></i> Download template</a>
                <a href="{{ route('allocations.index') }}" class="btn btn-light border">Cancel</a>
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">How the data is read</h6></div>
        <div class="card-body small">
            <ul class="mb-0">
                <li><strong>Loan No</strong> is the case number. If it already exists the case is <em>updated</em> with whatever is different in the file (loading the same file again changes nothing); otherwise it is created.</li>
                <li>The FOS / TCO come from <strong>Fos Emp Id</strong> / <strong>Tco Emp Id</strong>, or from <strong>Fos Name</strong> / <strong>Tele Caller</strong> written as <code>1897  NAME</code>. They must be <em>active</em> in Employee Master. A new person replaces the earlier one.</li>
                <li><strong>Total Due Amount</strong> is the amount to recover; if blank, <strong>Pos</strong> is used. <strong>Bkt</strong> sets the bucket: 1 to 12 (also BKT-1 &hellip; BKT-12), BKT-X = current, MATURE = matured, WOFF = written off.</li>
                <li><strong>Branch</strong> must match a branch name or code in Agency &amp; Branch. All other columns are stored with the case.</li>
                <li>You will map the columns in the next step and see a full check <em>before</em> anything is saved.</li>
            </ul>
        </div>
    </div>

    <script>
        (function () {
            const fromFile = document.getElementById('fromFile');
            const boxFile = document.getElementById('boxFile');
            const boxPaste = document.getElementById('boxPaste');
            const sep = document.getElementById('separator');
            const custom = document.getElementById('customSepBox');
            function sync() {
                const file = fromFile.checked;
                boxFile.style.display = file ? '' : 'none';
                boxPaste.style.display = file ? 'none' : '';
                custom.style.display = sep.value === 'other' ? '' : 'none';
            }
            document.querySelectorAll('input[name=import_from]').forEach(r => r.addEventListener('change', sync));
            sep.addEventListener('change', sync);
            sync();
        })();
    </script>
    @endif

    {{-- ============================== STEP 2 : DATA / TABLE MAPPING ============================== --}}
    @if($step === 2)
    <form method="POST" action="{{ route('allocations.import.mapping.save') }}">
        @csrf
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between flex-wrap gap-2">
                <h6 class="fw-bold mb-0">Data / Table Mapping</h6>
                <span class="text-muted small">{{ $state['label'] }} &middot; {{ number_format($state['rows']) }} data rows &middot; {{ count($state['headers']) }} columns</span>
            </div>
            <div class="card-body">
                <p class="small text-muted">Choose which column of your data fills each field. Matching column names are selected automatically. Columns you do not map are still saved with the case as extra data.</p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th style="width:28%">Field</th><th style="width:34%">Column in your data</th><th>Sample (row 1)</th></tr></thead>
                        <tbody>
                        @foreach($targets as $key => [$label, $required])
                            <tr>
                                <td class="fw-semibold">{{ $label }} @if($required)<span class="text-danger">*</span>@endif</td>
                                <td>
                                    <select name="mapping[{{ $key }}]" class="form-select form-select-sm map-select" data-key="{{ $key }}">
                                        <option value="">&mdash; not mapped &mdash;</option>
                                        @foreach($state['headers'] as $h)
                                            <option value="{{ $h }}" @selected(old("mapping.$key", $state['mapping'][$key] ?? null) === $h)>{{ ucwords(str_replace('_', ' ', $h)) }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="small text-muted" id="sample-{{ $key }}"></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2 flex-wrap">
                <a href="{{ route('allocations.import') }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> Previous</a>
                <button class="btn btn-primary">Next <i class="bi bi-arrow-right ms-1"></i></button>
                <button type="submit" formaction="{{ route('allocations.import.cancel') }}" formnovalidate class="btn btn-light border">Cancel</button>
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">First rows of your data</h6></div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered small mb-0">
                <thead class="table-light"><tr>@foreach($state['headers'] as $h)<th class="text-nowrap">{{ ucwords(str_replace('_', ' ', $h)) }}</th>@endforeach</tr></thead>
                <tbody>
                @foreach($preview as $row)
                    <tr>@foreach($state['headers'] as $h)<td class="text-nowrap">{{ \Illuminate\Support\Str::limit($row[$h] ?? '', 30) }}</td>@endforeach</tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <script>
        (function () {
            const sample = @json($sample);
            document.querySelectorAll('.map-select').forEach(sel => {
                const out = document.getElementById('sample-' + sel.dataset.key);
                const sync = () => { out.textContent = sel.value && sample[sel.value] !== undefined ? sample[sel.value] : ''; };
                sel.addEventListener('change', sync);
                sync();
            });
        })();
    </script>
    @endif

    {{-- ============================== STEP 3 : DATA VALIDATION ============================== --}}
    @if($step === 3)
    @php $s = $result['stats']; $errs = collect($result['problems'])->where('level', 'error'); $warns = collect($result['problems'])->where('level', 'warning'); @endphp
    <div class="row g-3 mb-3">
        @foreach([['Rows in data', $s['rows'], 'secondary'], ['Cases to create', $s['created'], 'success'], ['Cases to update', $s['updated'], 'primary'], ['No change', $s['unchanged'], 'secondary'], ['Allocations to make', $s['allocated'], 'info'], ['Warnings', $s['warnings'], 'warning'], ['Rows skipped', $s['skipped'], 'danger']] as [$l, $v, $c])
            <div class="col-6 col-md-4 col-xl"><div class="card border-0 shadow-sm h-100"><div class="card-body py-3">
                <div class="text-muted small">{{ $l }}</div><div class="fs-4 fw-bold text-{{ $c }}">{{ number_format($v) }}</div>
            </div></div></div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Data Validation <span class="text-muted fw-normal small">&mdash; nothing is saved until you click Load Data</span></h6></div>
        <div class="card-body">
            @if($s['valid'] === 0)
                <div class="alert alert-danger mb-0">No row can be loaded. Fix the problems below, or go back and check the column mapping.</div>
            @elseif($result['problem_total'] === 0)
                <div class="alert alert-success mb-0"><i class="bi bi-check-circle me-1"></i> All {{ number_format($s['valid']) }} rows are valid.</div>
            @else
                <div class="alert alert-warning mb-0">{{ number_format($s['valid']) }} row(s) can be loaded. Rows with a warning are loaded without the part that could not be matched; rows with an error are skipped. You can fix the master data and load again &mdash; existing cases are updated, not duplicated.</div>
            @endif
        </div>
    </div>

    @if($result['problem_total'] > 0)
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Problems found ({{ number_format($result['problem_total']) }}@if($result['problem_total'] > count($result['problems'])), first {{ count($result['problems']) }} shown @endif)</h6></div>
        <div class="table-responsive" style="max-height:340px;overflow:auto">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th style="width:90px">Row</th><th style="width:110px">Type</th><th>Message</th></tr></thead>
                <tbody>
                @foreach($result['problems'] as $p)
                    <tr><td>{{ $p['row'] }}</td>
                        <td><span class="badge bg-{{ $p['level'] === 'error' ? 'danger' : 'warning text-dark' }}">{{ ucfirst($p['level']) }}</span></td>
                        <td class="small">{{ $p['msg'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Preview (first {{ count($result['preview']) }} loadable rows)</h6></div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th>Row</th><th>Loan No</th><th>Customer</th><th>Bucket</th><th class="text-end">Total Due Amount</th><th>Branch</th><th>FOS</th><th>TCO</th><th>Action</th><th>What changes</th></tr></thead>
                <tbody>
                @foreach($result['preview'] as $p)
                    <tr><td>{{ $p['row'] }}</td><td>{{ $p['loan_no'] }}</td><td>{{ $p['customer'] }}</td><td>{{ $p['bucket'] }}</td>
                        <td class="text-end">{{ $inr($p['amount']) }}</td><td>{{ $p['branch'] }}</td><td>{{ $p['fos'] }}</td><td>{{ $p['tco'] }}</td>
                        <td><span class="badge bg-{{ ['Create' => 'success', 'Update' => 'primary'][$p['action']] ?? 'secondary' }}">{{ $p['action'] }}</span></td>
                        <td class="small text-muted">{{ $p['changes'] ?? '' }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <form method="POST" action="{{ route('allocations.import.store') }}" class="d-flex gap-2 flex-wrap">
        @csrf
        <a href="{{ route('allocations.import.mapping') }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> Previous</a>
        <button class="btn btn-success" @disabled($s['valid'] === 0) onclick="this.disabled=true;this.form.submit();this.innerHTML='Loading&hellip;'"><i class="bi bi-cloud-upload me-1"></i> Load Data</button>
        <button type="submit" formaction="{{ route('allocations.import.cancel') }}" class="btn btn-light border">Cancel</button>
    </form>
    @endif

    {{-- ============================== STEP 4 : DATA LOAD RESULTS ============================== --}}
    @if($step === 4)
    @php $s = $result['stats']; @endphp
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Data Load Results <span class="text-muted fw-normal small">&mdash; {{ $result['label'] ?? '' }}</span></h6></div>
        <div class="card-body">
            <div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>
                {{ number_format($s['created']) }} case(s) created, {{ number_format($s['updated']) }} updated, {{ number_format($s['unchanged'] ?? 0) }} unchanged, {{ number_format($s['allocated']) }} allocation(s) made.
                @if($s['skipped'])<br>{{ number_format($s['skipped']) }} row(s) skipped.@endif
            </div>
            <div class="row g-3">
                @foreach([['Rows in data', $s['rows'], 'secondary'], ['Created', $s['created'], 'success'], ['Updated', $s['updated'], 'primary'], ['No change', $s['unchanged'] ?? 0, 'secondary'], ['Allocated', $s['allocated'], 'info'], ['Warnings', $s['warnings'], 'warning'], ['Skipped', $s['skipped'], 'danger']] as [$l, $v, $c])
                    <div class="col-6 col-md-4 col-xl"><div class="border rounded p-3"><div class="text-muted small">{{ $l }}</div><div class="fs-4 fw-bold text-{{ $c }}">{{ number_format($v) }}</div></div></div>
                @endforeach
            </div>
        </div>
    </div>

    @if(count($result['problems']))
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Rows that need attention ({{ number_format($result['problem_total']) }}@if($result['problem_total'] > count($result['problems'])), first {{ count($result['problems']) }} shown @endif)</h6></div>
        <div class="card-body small text-muted pb-0">Fix these in Employee Master or Agency &amp; Branch, then load the same data again &mdash; existing cases are updated, not duplicated.</div>
        <div class="table-responsive" style="max-height:340px;overflow:auto">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light"><tr><th style="width:90px">Row</th><th style="width:110px">Type</th><th>Message</th></tr></thead>
                <tbody>
                @foreach($result['problems'] as $p)
                    <tr><td>{{ $p['row'] }}</td>
                        <td><span class="badge bg-{{ $p['level'] === 'error' ? 'danger' : 'warning text-dark' }}">{{ ucfirst($p['level']) }}</span></td>
                        <td class="small">{{ $p['msg'] }}</td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <div class="d-flex gap-2 flex-wrap">
        @if(!empty($result['change_report']))
            <a href="{{ route('allocations.import.changes', $result['change_report']) }}" class="btn btn-success"><i class="bi bi-download me-1"></i> Download change report ({{ number_format($result['change_count']) }} change(s))</a>
        @endif
        <a href="{{ route('allocations.index', ['allocation' => 'allocated']) }}" class="btn btn-primary"><i class="bi bi-folder2-open me-1"></i> View allocated cases</a>
        <form method="POST" action="{{ route('allocations.import.cancel') }}">@csrf<button class="btn btn-light border"><i class="bi bi-upload me-1"></i> Load more data</button></form>
    </div>
    @endif
</div>
@endsection
