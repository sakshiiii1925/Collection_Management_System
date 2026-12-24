@extends('layouts.app')

@section('title', 'Collection Transaction Upload')
@section('page-heading', 'Collection')

@section('content')
@php
    $steps = [1 => 'Data Load Source', 2 => 'Data / Table Mapping', 3 => 'Data Validation', 4 => 'Data Load Results'];
    $inr = fn ($v) => '₹' . number_format((float) $v, 2);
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
        <h4 class="fw-bold mb-1">Collection Transaction Upload</h4>
        <p class="text-muted mb-0">Upload the Transaction Report. Each row becomes one receipt on the case with that Loan No.</p>
    </div>

    <ol class="dl-steps">
        @foreach($steps as $n => $label)
            <li class="{{ $n < $step ? 'done' : ($n === $step ? 'active' : '') }}">
                <span class="n">@if($n < $step)<i class="bi bi-check-lg"></i>@else{{ $n }}@endif</span>
                @if($n < $step && $step < 4)
                    <a href="{{ route($n === 1 ? 'collections.import' : 'collections.import.mapping') }}">{{ $label }}</a>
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
    <form method="POST" action="{{ route('collections.import.source') }}" enctype="multipart/form-data">
        @csrf
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Data Load Source</h6></div>
            <div class="card-body">
                @php $from = old('import_from', 'file'); @endphp
                <div class="row mb-3">
                    <label class="col-md-3 col-form-label fw-semibold">Import From</label>
                    <div class="col-md-9 pt-2">
                        <div class="form-check">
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
                        <div class="form-text">Format <strong>Loan No</strong> as Text in Excel so long numbers are not changed.</div>
                    </div>
                </div>

                <div id="boxPaste">
                    <div class="row mb-3">
                        <label class="col-md-3 col-form-label fw-semibold">Copy and Paste Delimited Data <span class="text-danger">*</span></label>
                        <div class="col-md-9">
                            <textarea name="paste_data" rows="8" class="form-control font-monospace small" placeholder="Loan No&#9;Instrument Type&#9;Txn Date &amp; Time&#9;Total Amount&#10;1010210000200001&#9;Cash&#9;03-12-2026 11:17&#9;5000">{{ old('paste_data') }}</textarea>
                            <div class="form-text">You can paste straight from Excel (tab separated).</div>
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

                <div class="row mb-3">
                    <div class="col-md-9 offset-md-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="has_header" id="hasHeader" value="1" @checked(old('has_header', '1') == '1')>
                            <label class="form-check-label" for="hasHeader">First Row has Column Names</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="advanced" id="advanced" value="1" @checked(old('advanced') == '1')>
                            <label class="form-check-label" for="advanced">Use Advanced Settings</label>
                        </div>
                    </div>
                </div>

                <div id="boxAdvanced" class="border rounded p-3 bg-light">
                    <h6 class="fw-bold mb-3">Advanced Settings</h6>
                    <div class="row mb-3" id="advFile">
                        <label class="col-md-3 col-form-label fw-semibold">Uploaded file separator</label>
                        <div class="col-md-3">
                            <select name="file_separator" class="form-select">
                                @foreach(['auto' => 'Detect automatically', 'comma' => 'Comma ( , )', 'tab' => 'Tab', 'semicolon' => 'Semicolon ( ; )', 'pipe' => 'Pipe ( | )'] as $k => $l)
                                    <option value="{{ $k }}" @selected(old('file_separator', 'auto') === $k)>{{ $l }}</option>
                                @endforeach
                            </select>
                        </div>
                        <label class="col-md-2 col-form-label fw-semibold">Enclosed by</label>
                        <div class="col-md-1"><input type="text" name="file_enclosure" maxlength="1" value="{{ old('file_enclosure', '"') }}" class="form-control"></div>
                    </div>
                    <div class="row">
                        <label class="col-md-3 col-form-label fw-semibold">Load receipts as</label>
                        <div class="col-md-5">
                            <select name="receipt_status" class="form-select">
                                <option value="pending" @selected(old('receipt_status', 'pending') === 'pending')>Pending &mdash; a manager verifies them later</option>
                                @if($canVerify)<option value="verified" @selected(old('receipt_status') === 'verified')>Approved &mdash; count towards the case balance now</option>@endif
                            </select>
                            <div class="form-text">An <strong>Approval</strong> column in the file (Approved / Pending / Rejected) overrides this per row@unless($canVerify) &mdash; only for people who can verify receipts@endunless.</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex gap-2 flex-wrap">
                <button class="btn btn-primary">Next <i class="bi bi-arrow-right ms-1"></i></button>
                <a href="{{ route('collections.import.template') }}" class="btn btn-light border"><i class="bi bi-download me-1"></i> Download template</a>
                <a href="{{ route('collections.index') }}" class="btn btn-light border">Cancel</a>
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">How the data is read</h6></div>
        <div class="card-body small">
            <ul class="mb-0">
                <li>Columns of the <strong>Transaction Report</strong>: LOAN_YEAR, LOAN_MONTH, Loan No, Receipt No, Payee Type, Place Contacted, Instrument Type, Txn Date &amp; Time, Bank Name, NPA STAGE, EMI Amount, CBC Amount, LPP Amount, Other Amount, Total Amount, Remarks, CASE_TYPE, APPROVED_BY. Download the template for the exact headings.</li>
                <li>Required: <strong>Loan No</strong> (the case must exist and still be open), <strong>Total Amount</strong> and <strong>Txn Date &amp; Time</strong> (dd-mm-yyyy; the time is not kept; not in the future).</li>
                <li>A row cannot collect more than what is left on the case, the same rule as Record Collection. Receipts already awaiting verification count against the balance.</li>
                <li><strong>Receipt No</strong>: blank or 0 = a number is generated; a number that already exists is rejected.</li>
                <li><strong>Instrument Type</strong>: cash, upi, cheque (also DD / CHQ) or neft (also RTGS / IMPS / online). Blank = cash.</li>
                <li><strong>CASE_TYPE</strong>: REGULAR (EMI), SETTLEMENT or FORECLOSURE.</li>
                <li><strong>APPROVED_BY</strong>: the employee id (or name) who approved the receipt. A filled value loads the receipt as Approved (only people who can verify receipts); blank = Pending.</li>
                <li>The receipt goes to the FOS the case is allocated to. EMI + CBC + LPP + Other should add up to Total Amount (a difference is only a warning).</li>
                <li>LOAN_YEAR, LOAN_MONTH, Place Contacted and NPA STAGE are accepted but not stored.</li>
                <li>Nothing is saved until you click <strong>Load Data</strong> on the validation step, and a load is all-or-nothing.</li>
            </ul>
        </div>
    </div>

    <script>
        (function () {
            const fromFile = document.getElementById('fromFile');
            const sep = document.getElementById('separator');
            function sync() {
                const file = fromFile.checked;
                document.getElementById('boxFile').style.display = file ? '' : 'none';
                document.getElementById('boxPaste').style.display = file ? 'none' : '';
                document.getElementById('customSepBox').style.display = sep.value === 'other' ? '' : 'none';
                document.getElementById('boxAdvanced').style.display = document.getElementById('advanced').checked ? '' : 'none';
                document.getElementById('advFile').style.display = file ? '' : 'none';
            }
            document.querySelectorAll('input[name=import_from], #advanced').forEach(r => r.addEventListener('change', sync));
            sep.addEventListener('change', sync);
            sync();
        })();
    </script>
    @endif

    {{-- ============================== STEP 2 : DATA / TABLE MAPPING ============================== --}}
    @if($step === 2)
    <form method="POST" action="{{ route('collections.import.mapping.save') }}">
        @csrf
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between flex-wrap gap-2">
                <h6 class="fw-bold mb-0">Data / Table Mapping</h6>
                <span class="text-muted small">{{ $state['label'] }} &middot; {{ number_format($state['rows']) }} data rows &middot; {{ count($state['headers']) }} columns</span>
            </div>
            <div class="card-body">
                <p class="small text-muted">Choose which column of your data fills each field. Matching column names are selected automatically.@unless($state['has_header']) Your data has no column names, so the columns are called Column 1, Column 2 &hellip; in the order they appear.@endunless</p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th style="width:30%">Field</th><th style="width:34%">Column in your data</th><th>Sample (row 1)</th></tr></thead>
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
                <a href="{{ route('collections.import') }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> Previous</a>
                <button class="btn btn-primary">Next <i class="bi bi-arrow-right ms-1"></i></button>
                <button type="submit" formaction="{{ route('collections.import.cancel') }}" formnovalidate class="btn btn-light border">Cancel</button>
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
    @php $s = $result['stats']; @endphp
    <div class="row g-3 mb-3">
        @foreach([['Rows in data', $s['rows'], 'secondary'], ['Receipts to load', $s['created'], 'success'], ['Total paid amount', null, 'primary', $inr($s['amount'])], ['Warnings', $s['warnings'], 'warning'], ['Rows skipped', $s['skipped'], 'danger']] as $card)
            <div class="col-6 col-md-4 col-xl-2"><div class="card border-0 shadow-sm h-100"><div class="card-body py-3">
                <div class="text-muted small">{{ $card[0] }}</div><div class="fs-4 fw-bold text-{{ $card[2] }}">{{ $card[3] ?? number_format($card[1]) }}</div>
            </div></div></div>
        @endforeach
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Data Validation <span class="text-muted fw-normal small">&mdash; nothing is saved until you click Load Data</span></h6></div>
        <div class="card-body">
            @if($s['valid'] === 0)
                <div class="alert alert-danger mb-0">No row can be loaded. Fix the problems below, or go back and check the column mapping.</div>
            @elseif($result['problem_total'] === 0)
                <div class="alert alert-success mb-0"><i class="bi bi-check-circle me-1"></i> All {{ number_format($s['valid']) }} rows are valid. They will load as: {{ $s['verified'] }} approved, {{ $s['pending'] }} pending, {{ $s['rejected'] }} rejected.</div>
            @else
                <div class="alert alert-warning mb-0">{{ number_format($s['valid']) }} row(s) can be loaded ({{ $s['verified'] }} approved, {{ $s['pending'] }} pending, {{ $s['rejected'] }} rejected). Rows with a warning are loaded without the part that could not be matched; rows with an error are skipped.</div>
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
                <thead class="table-light"><tr><th>Row</th><th>Loan No</th><th>Receipt No</th><th>Receipt Date</th><th class="text-end">Paid Amount</th><th>Payment Mode</th><th>Approval</th></tr></thead>
                <tbody>
                @foreach($result['preview'] as $p)
                    <tr><td>{{ $p['row'] }}</td><td>{{ $p['loan_no'] }}</td><td>{{ $p['receipt_no'] }}</td><td>{{ \Carbon\Carbon::parse($p['date'])->format('d-m-Y') }}</td>
                        <td class="text-end">{{ $inr($p['amount']) }}</td><td>{{ $p['mode'] }}</td>
                        <td><span class="badge bg-{{ ['verified' => 'success', 'pending' => 'warning text-dark', 'rejected' => 'danger'][$p['status']] }}">{{ ['verified' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected'][$p['status']] }}</span></td></tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <form method="POST" action="{{ route('collections.import.store') }}" class="d-flex gap-2 flex-wrap">
        @csrf
        <a href="{{ route('collections.import.mapping') }}" class="btn btn-light border"><i class="bi bi-arrow-left me-1"></i> Previous</a>
        <button class="btn btn-success" @disabled($s['valid'] === 0) onclick="this.disabled=true;this.form.submit();this.innerHTML='Loading&hellip;'"><i class="bi bi-cloud-upload me-1"></i> Load Data</button>
        <button type="submit" formaction="{{ route('collections.import.cancel') }}" class="btn btn-light border">Cancel</button>
    </form>
    @endif

    {{-- ============================== STEP 4 : DATA LOAD RESULTS ============================== --}}
    @if($step === 4)
    @php $s = $result['stats']; @endphp
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Data Load Results <span class="text-muted fw-normal small">&mdash; {{ $result['label'] ?? '' }}</span></h6></div>
        <div class="card-body">
            @if($s['created'] > 0)
                <div class="alert alert-success"><i class="bi bi-check-circle me-1"></i>
                    {{ number_format($s['created']) }} receipt(s) loaded, total {{ $inr($s['amount']) }}
                    ({{ $s['verified'] }} approved, {{ $s['pending'] }} pending, {{ $s['rejected'] }} rejected).
                    @if($s['skipped'])<br>{{ number_format($s['skipped']) }} row(s) skipped.@endif
                </div>
            @else
                <div class="alert alert-danger">No receipts were loaded. {{ number_format($s['skipped']) }} row(s) skipped.</div>
            @endif
            <div class="row g-3">
                @foreach([['Rows in data', $s['rows'], 'secondary'], ['Receipts loaded', $s['created'], 'success'], ['Approved', $s['verified'], 'primary'], ['Pending', $s['pending'], 'info'], ['Warnings', $s['warnings'], 'warning'], ['Skipped', $s['skipped'], 'danger']] as [$l, $v, $c])
                    <div class="col-6 col-md-4 col-xl-2"><div class="border rounded p-3"><div class="text-muted small">{{ $l }}</div><div class="fs-4 fw-bold text-{{ $c }}">{{ number_format($v) }}</div></div></div>
                @endforeach
            </div>
        </div>
    </div>

    @if(count($result['problems']))
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white py-3"><h6 class="fw-bold mb-0">Rows that need attention ({{ number_format($result['problem_total']) }}@if($result['problem_total'] > count($result['problems'])), first {{ count($result['problems']) }} shown @endif)</h6></div>
        <div class="card-body small text-muted pb-0">Skipped rows were not loaded. Correct them in your file and upload only those rows again.</div>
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
        @if($s['created'] > 0)
            <a href="{{ route('collections.daily', ['from' => $s['date_from'], 'to' => $s['date_to']]) }}" class="btn btn-primary"><i class="bi bi-list-ul me-1"></i> View in Daily Collection List</a>
        @endif
        <form method="POST" action="{{ route('collections.import.cancel') }}">@csrf<button class="btn btn-light border"><i class="bi bi-upload me-1"></i> Load more data</button></form>
    </div>
    @endif
</div>
@endsection
