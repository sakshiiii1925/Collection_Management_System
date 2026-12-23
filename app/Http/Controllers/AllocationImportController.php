<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Branch;
use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\User;
use App\Support\SheetReader;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Allocation data upload, as a 4-step wizard:
 *   1 Data Load Source  ->  2 Data / Table Mapping  ->  3 Data Validation  ->  4 Data Load Results
 * Each row becomes (or refreshes) a case, matched on "Loan No", and is allocated to the FOS / TCO named in it.
 */
class AllocationImportController extends Controller implements HasMiddleware
{
    /** Exact header row of the allocation file (used for the template). */
    public const COLUMNS = [
        'Al Year', 'Al Month', 'Al Date', 'Loan No', 'Customer Name', 'Emi Amount', 'Total Due Emi', 'Cbc', 'Lpp',
        'Total Due Amount', 'Pos', 'Bkt', 'Finance', 'Branch', 'Product', 'Model', 'Reg No', 'Eng No', 'Chasis No',
        'Customer Resident Address', 'Mobile No1', 'Mobile No2', 'Lot No', 'Lot Date', 'Allocation', 'Case Status',
        'Bank Status', 'Fos Emp Id', 'Agency Name', 'Agency Id', 'Agency Branch', 'Tl Emp Id', 'Pm Emp Id',
        'Mgr Emp Id', 'Tco Emp Id', 'Office Address', 'Refrenc Name 01', 'Refence Mob No1', 'Refrenc Name 02',
        'Refence Mob No2', 'Disbursal Amount', 'Disbursal Date', 'Foreclosure Amount', 'No Of Bounces', 'Dpd',
        'Current Dpd', 'Tenure', 'Npa Stage', 'Chq No', 'Chq Bouncing Reason', 'Created By', 'Created Date',
        'Mad Amt', 'Lbkt Amt', 'Rollback Amt',
    ];

    /** Fields the loader understands: key => [label, required]. Everything else in the file is kept as extra data. */
    public const TARGETS = [
        'loan_no' => ['Loan No (case number)', true],
        'customer_name' => ['Customer Name', false],
        'total_due_amount' => ['Total Due Amount', false],
        'pos' => ['Pos', false],
        'emi_amount' => ['Emi Amount', false],
        'bkt' => ['Bkt (bucket)', false],
        'dpd' => ['Dpd', false],
        'current_dpd' => ['Current Dpd', false],
        'finance' => ['Finance', false],
        'product' => ['Product', false],
        'branch' => ['Branch', false],
        'agency_name' => ['Agency Name', false],
        'agency_id' => ['Agency Id', false],
        'fos_emp_id' => ['Fos Emp Id', false],
        'fos_name' => ['Fos Name (code + name)', false],
        'tco_emp_id' => ['Tco Emp Id', false],
        'tl_emp_id' => ['Tl Emp Id (Team Leader)', false],
        'pm_emp_id' => ['Pm Emp Id (Product Manager)', false],
        'tele_caller' => ['Tele Caller (code + name)', false],
        'al_date' => ['Al Date (allocation date)', false],
        'lot_no' => ['Lot No', false],
        'allocation' => ['Allocation', false],
        'case_status' => ['Case Status', false],
        'bank_status' => ['Bank Status', false],
        'mad_amt' => ['Mad Amt', false],
        'customer_resident_address' => ['Customer Resident Address', false],
        'mobile_no1' => ['Mobile No1', false],
        'mobile_no2' => ['Mobile No2', false],
    ];

    /** Other spellings of a field, for the automatic mapping. */
    private const ALIASES = [
        'loan_no' => ['loan_account', 'loan_account_no', 'loan_number', 'loanno', 'loan_acc_no'],
        'customer_name' => ['name', 'customer'],
        'total_due_amount' => ['total_due', 'due_amount'],
        'tele_caller' => ['telecaller', 'tco_name'],
        'fos_name' => ['fos'],
        'bkt' => ['bucket'],
        'tl_emp_id' => ['tl_name', 'team_leader', 'team_leader_name'],
        'pm_emp_id' => ['product_manager', 'pm_name', 'product_manager_name'],
    ];

    private const SEPARATORS = ['tab' => "\t", 'comma' => ',', 'semicolon' => ';', 'pipe' => '|', 'space' => ' '];

    public static function middleware(): array
    {
        return [new Middleware('permission:allocations.import|allocations.assign')];
    }

    // ------------------------------------------------------------------ step 1: data load source

    public function form()
    {
        return view('allocations.import', ['step' => 1, 'columns' => self::COLUMNS]);
    }

    public function source(Request $request)
    {
        $request->validate([
            'import_from' => ['required', 'in:file,paste'],
            'file' => ['required_if:import_from,file', 'nullable', 'file', 'mimes:csv,txt,tsv,xlsx', 'max:20480'],
            'paste_data' => ['required_if:import_from,paste', 'nullable', 'string'],
            'separator' => ['required_if:import_from,paste', 'nullable', 'in:tab,comma,semicolon,pipe,space,other'],
            'custom_separator' => ['required_if:separator,other', 'nullable', 'string', 'max:1'],
            'enclosure' => ['nullable', 'string', 'max:1'],
        ], [
            'file.required_if' => 'Choose a file to upload.',
            'paste_data.required_if' => 'Paste the data to load (first line = column headings).',
            'separator.required_if' => 'Choose the separator used in the pasted data.',
            'custom_separator.required_if' => 'Type the separator character.',
        ]);

        try {
            if ($request->import_from === 'file') {
                $upload = $request->file('file');
                $rows = SheetReader::read($upload->getRealPath(), $upload->getClientOriginalExtension());
                $label = $upload->getClientOriginalName();
            } else {
                $sep = $request->separator === 'other' ? $request->custom_separator : self::SEPARATORS[$request->separator];
                $rows = SheetReader::readText((string) $request->paste_data, $sep, (string) ($request->enclosure ?? ''));
                $label = 'Pasted data';
            }
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()])->withInput();
        }
        if (! $rows) {
            return back()->withErrors([$request->import_from === 'file' ? 'file' : 'paste_data' => 'No data rows were found. The first line must be the column headings, followed by the data.'])->withInput();
        }

        $this->discard($request);
        $token = bin2hex(random_bytes(12));
        File::ensureDirectoryExists(storage_path('app/allocation_upload'));
        file_put_contents($this->path($token), json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));

        $headers = array_keys($rows[0]);
        $request->session()->put('alloc_import', [
            'token' => $token, 'label' => $label, 'rows' => count($rows),
            'headers' => $headers, 'mapping' => $this->autoMap($headers),
        ]);

        return redirect()->route('allocations.import.mapping');
    }

    // ------------------------------------------------------------------ step 2: data / table mapping

    public function mapping(Request $request)
    {
        if (! ($state = $this->state($request))) {
            return redirect()->route('allocations.import')->withErrors(['file' => 'Start by choosing the data to load.']);
        }
        $rows = $this->loadRows($state);

        return view('allocations.import', [
            'step' => 2, 'state' => $state, 'targets' => self::TARGETS,
            'sample' => $rows[0] ?? [], 'preview' => array_slice($rows, 0, 3),
        ]);
    }

    public function saveMapping(Request $request)
    {
        if (! ($state = $this->state($request))) {
            return redirect()->route('allocations.import');
        }
        $mapping = [];
        foreach (array_keys(self::TARGETS) as $key) {
            $src = (string) ($request->input("mapping.{$key}") ?? '');
            if ($src !== '' && in_array($src, $state['headers'], true)) {
                $mapping[$key] = $src;
            }
        }
        foreach (['loan_no' => 'Loan No'] as $key => $label) {
            if (! isset($mapping[$key])) {
                $state['mapping'] = $mapping;
                $request->session()->put('alloc_import', $state);

                return back()->withErrors(['mapping' => "{$label} must be mapped to a column of your data."]);
            }
        }
        $state['mapping'] = $mapping;
        $request->session()->put('alloc_import', $state);

        return redirect()->route('allocations.import.validate');
    }

    // ------------------------------------------------------------------ step 3: data validation

    public function validateData(Request $request)
    {
        if (! ($state = $this->state($request))) {
            return redirect()->route('allocations.import');
        }
        $result = $this->process($this->canonical($this->loadRows($state), $state), false, $request->user());

        return view('allocations.import', ['step' => 3, 'state' => $state, 'result' => $result]);
    }

    // ------------------------------------------------------------------ step 4: data load results

    public function import(Request $request)
    {
        if (! ($state = $this->state($request))) {
            return redirect()->route('allocations.import');
        }
        // large allocation files take longer than PHP's default 30 s; finish even if the browser is closed
        @set_time_limit(0);
        ignore_user_abort(true);

        $rows = $this->canonical($this->loadRows($state), $state);
        $result = DB::transaction(fn () => $this->process($rows, true, $request->user()));
        $result['label'] = $state['label'];
        $this->saveChangeReport($result);
        $this->discard($request);
        $request->session()->put('alloc_import_result', $result);

        return redirect()->route('allocations.import.results');
    }

    /** Keeps the change log in a file (not in the session, it can be large) and notes its token in the result. */
    private function saveChangeReport(array &$result): void
    {
        $log = $result['change_log'] ?? [];
        unset($result['change_log']);
        if (! $log) {
            return;
        }
        $dir = storage_path('app/alloc-changes');
        File::ensureDirectoryExists($dir);
        foreach (File::files($dir) as $old) {   // reports are kept for 30 days
            if ($old->getMTime() < now()->subDays(30)->getTimestamp()) {
                File::delete($old->getPathname());
            }
        }
        $token = Str::random(32);
        $out = fopen($dir . '/' . $token . '.csv', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Loan No', 'Customer Name', 'Changed Field', 'Old Value', 'New Value', 'File Row']);
        foreach ($log as $row) {
            fputcsv($out, $row);
        }
        fclose($out);
        $result['change_report'] = $token;
        $result['change_count'] = count($log);
    }

    public function changeReport(string $token)
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{32}$/', $token) && is_file($path = storage_path('app/alloc-changes/' . $token . '.csv')), 404);

        return response()->download($path, 'Allocation_Changes_' . date('Y-m-d_His', filemtime($path)) . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function results(Request $request)
    {
        $result = $request->session()->get('alloc_import_result');
        if (! $result) {
            return redirect()->route('allocations.import');
        }

        return view('allocations.import', ['step' => 4, 'result' => $result]);
    }

    public function cancel(Request $request)
    {
        $this->discard($request);
        $request->session()->forget('alloc_import_result');

        return redirect()->route('allocations.import');
    }

    // ------------------------------------------------------------------ template

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, AllocationToolsController::IR_COLUMNS);
            fclose($out);
        }, 'allocation_upload_template.csv', ['Content-Type' => 'text/csv']);
    }

    // ------------------------------------------------------------------ wizard state

    private function path(string $token): string
    {
        return storage_path('app/allocation_upload/' . preg_replace('/[^a-f0-9]/', '', $token) . '.json');
    }

    private function state(Request $request): ?array
    {
        $state = $request->session()->get('alloc_import');

        return ($state && is_file($this->path($state['token']))) ? $state : null;
    }

    private function loadRows(array $state): array
    {
        return json_decode((string) file_get_contents($this->path($state['token'])), true) ?: [];
    }

    private function discard(Request $request): void
    {
        if ($state = $request->session()->pull('alloc_import')) {
            @unlink($this->path($state['token']));
        }
    }

    /** Pre-select the column whose heading matches each field. */
    private function autoMap(array $headers): array
    {
        $map = [];
        foreach (array_keys(self::TARGETS) as $key) {
            foreach (array_merge([$key], self::ALIASES[$key] ?? []) as $candidate) {
                if (in_array($candidate, $headers, true)) {
                    $map[$key] = $candidate;
                    break;
                }
            }
        }

        return $map;
    }

    /** Re-key the uploaded rows by field, using the chosen mapping. Unmapped columns are kept as extra data. */
    private function canonical(array $rows, array $state): array
    {
        $mapping = $state['mapping'];
        $used = array_flip($mapping);
        $out = [];
        foreach ($rows as $row) {
            $new = [];
            foreach ($row as $col => $value) {
                if (! isset($used[$col])) {
                    $new[array_key_exists($col, self::TARGETS) ? 'src_' . $col : $col] = $value;
                }
            }
            foreach ($mapping as $key => $col) {
                $new[$key] = $row[$col] ?? '';
            }
            $out[] = $new;
        }

        return $out;
    }

    // ------------------------------------------------------------------ the loader (validate or commit)

    /**
     * @return array{stats: array, problems: array, preview: array}
     */
    private function process(array $rows, bool $commit, User $user): array
    {
        $branchByKey = [];
        foreach (Branch::all() as $b) {
            $branchByKey[strtoupper(trim($b->name))] = $b;
            $branchByKey[strtoupper(trim((string) $b->code))] = $b;
        }
        $agencies = Agency::all();
        $employees = ['FOS' => $this->employeeMap('FOS'), 'TCO' => $this->employeeMap('TCO')];
        // FOS Mapping: FOS code => the telecaller (TCO) mapped to that FOS, per product ('' = the FOS default),
        // used when the file names no TCO
        $mappedTco = [];
        $tcoByName = [];
        foreach ($employees['TCO'] as $t) {
            $tcoByName[strtoupper(trim($t['name']))] = $t;
        }
        $tcoOf = fn (?string $name) => $tcoByName[strtoupper(trim((string) $name))] ?? null;
        foreach (Employee::ofType(['FOS'])->with(['officeDetails:id,employee_id,telecaller_name', 'productManagers:id,employee_id,product,telecaller_name'])->get(['id', 'employee_id']) as $f) {
            $code = $this->empCode($f->employee_id);
            if ($t = $tcoOf($f->officeDetails?->telecaller_name)) {
                $mappedTco[$code][''] = $t;
            }
            foreach ($f->productManagers as $row) {
                if ($t = $tcoOf($row->telecaller_name)) {
                    $mappedTco[$code][strtoupper(trim($row->product))] = $t;
                }
            }
        }
        $everyone = [];
        foreach (Employee::get(['id', 'employee_id']) as $e) {
            $everyone[$this->empCode($e->employee_id)] = $e->id;
        }
        $existing = CollectionCase::withTrashed()->pluck('deleted_at', 'case_no')->all();
        $live = CaseAllocation::whereNull('released_at')->get(['case_id', 'role_type', 'employee_id'])
            ->groupBy('case_id');
        $caseIds = CollectionCase::withTrashed()->pluck('id', 'case_no')->all();

        $stats = ['rows' => count($rows), 'created' => 0, 'updated' => 0, 'unchanged' => 0, 'allocated' => 0, 'skipped' => 0, 'warnings' => 0];

        // The loans already in the system, as they are now: a re-uploaded file is compared with them so only real changes count
        $labels = [
            'customer_name' => 'Customer Name', 'finance_name' => 'Finance', 'product' => 'Product', 'mobile' => 'Mobile No1',
            'alternate_mobile' => 'Mobile No2', 'address' => 'Address', 'outstanding_amount' => 'Total Due Amount', 'emi_amount' => 'Emi Amount',
            'pos_amount' => 'Pos', 'mad_amount' => 'Mad Amt', 'dpd' => 'Dpd', 'bucket' => 'Bkt', 'branch_id' => 'Branch', 'agency_id' => 'Agency',
            'allocation_date' => 'Al Date', 'lot_no' => 'Lot No', 'bank_status' => 'Bank Status', 'source_case_status' => 'Case Status',
            'import_data' => 'Other columns', 'team_leader_id' => 'TL', 'product_manager_id' => 'Product Manager',
        ];
        $current = [];
        $fileLoans = [];
        foreach ($rows as $r) {
            if ($no = $this->loanNo($r['loan_no'] ?? '')) {
                $fileLoans[$no] = true;
            }
        }
        foreach (array_chunk(array_keys($fileLoans), 1000) as $chunk) {
            foreach (CollectionCase::whereIn('case_no', array_map('strval', $chunk))->get(['id', 'case_no', 'loan_account_no', ...array_keys($labels)]) as $c) {
                $current[$c->case_no] = $c;
            }
        }
        $problems = [];
        $preview = [];
        $seen = [];
        $line = 1;

        // Change report: one entry per changed value of an already loaded loan (old value -> value in the file)
        $changeLog = [];
        // the names an allocation file may use for Branch and Agency Name (as saved in Agency & Branch, in capitals)
        $branchNamesList = Branch::pluck('name')->map(fn ($n) => strtoupper(trim($n)))->unique()->sort()->values()->all();
        $agencyNamesList = $agencies->pluck('name')->map(fn ($n) => strtoupper(trim($n)))->unique()->sort()->values()->all();
        $branchNames = Branch::pluck('name', 'id')->all();
        $agencyNames = $agencies->pluck('name', 'id')->all();
        $employeeNames = null;
        $shown = function (string $field, $v) use (&$employeeNames, $branchNames, $agencyNames): string {
            if ($v === null || $v === '') {
                return '';
            }
            if ($v instanceof \DateTimeInterface) {
                return $v->format('Y-m-d');
            }
            if ($field === 'branch_id') {
                return $branchNames[$v] ?? (string) $v;
            }
            if ($field === 'agency_id') {
                return $agencyNames[$v] ?? (string) $v;
            }
            if (in_array($field, ['team_leader_id', 'product_manager_id'], true)) {
                $employeeNames ??= Employee::withTrashed()->pluck('name_as_per_aadhaar', 'id')->all();

                return $employeeNames[$v] ?? (string) $v;
            }

            return is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (string) $v;
        };

        foreach ($rows as $r) {
            $line++;
            $loanNo = $this->loanNo($r['loan_no'] ?? '');
            // Only Loan No is required. Case Status, Allocation, Branch and Agency Name may be blank, but when they are filled in they
            // must be written exactly in the fixed capital-letter format, else the row is not uploaded
            $fileStatus = trim((string) ($r['case_status'] ?? ''));
            $fileAllocation = trim((string) ($r['allocation'] ?? ''));
            $formatErrors = [];
            if ($fileStatus !== '' && ! in_array($fileStatus, CollectionCase::FILE_CASE_STATUSES, true)) {
                $formatErrors[] = 'Case Status "' . $fileStatus . '" must be one of ' . implode(', ', CollectionCase::FILE_CASE_STATUSES) . ' (capital letters)';
            }
            if ($fileAllocation !== '' && $fileAllocation !== CollectionCase::FILE_ALLOCATION) {
                $formatErrors[] = 'Allocation "' . $fileAllocation . '" must be ' . CollectionCase::FILE_ALLOCATION . ' (capital letters)';
            }
            // Branch and Agency Name: capital letters, spelled exactly as in Agency & Branch
            $fileBranch = trim((string) ($r['branch'] ?? ''));
            if ($fileBranch !== '' && ($fileBranch !== strtoupper($fileBranch) || ! isset($branchByKey[$fileBranch]))) {
                $formatErrors[] = 'Branch "' . $fileBranch . '" must be one of ' . implode(', ', $branchNamesList) . ' (capital letters, same spelling as Agency & Branch)';
            }
            $fileAgency = trim((string) ($r['agency_name'] ?? ''));
            if ($fileAgency !== '' && ($fileAgency !== strtoupper($fileAgency) || ! in_array($fileAgency, $agencyNamesList, true))) {
                $formatErrors[] = 'Agency Name "' . $fileAgency . '" must be one of ' . implode(', ', $agencyNamesList) . ' (capital letters, same spelling as Agency & Branch)';
            }
            if ($formatErrors && $loanNo !== null) {
                $problems[] = ['level' => 'error', 'row' => $line, 'msg' => 'Loan ' . $loanNo . ': ' . implode('; ', $formatErrors) . '. Row skipped.'];
                $stats['skipped']++;

                continue;
            }
            if ($loanNo === null) {
                $problems[] = ['level' => 'error', 'row' => $line, 'msg' => 'Loan No "' . ($r['loan_no'] ?? '') . '" is blank or was converted to scientific notation by Excel (format the column as Text). Row skipped.'];
                $stats['skipped']++;

                continue;
            }
            // a blank Customer Name keeps the name already saved for the loan (new loans start without one)
            if (trim((string) ($r['customer_name'] ?? '')) === '') {
                $r['customer_name'] = ($current[$loanNo] ?? null)?->customer_name ?? '';
            }
            if (array_key_exists($loanNo, $existing) && $existing[$loanNo] !== null) {
                $problems[] = ['level' => 'error', 'row' => $line, 'msg' => "Case {$loanNo} was deleted earlier. Row skipped."];
                $stats['skipped']++;

                continue;
            }

            $parsed = $this->parseBucket($r['bkt'] ?? '');
            $dpd = $this->num($r['current_dpd'] ?? '') ?? $this->num($r['dpd'] ?? '')
                ?? (! is_numeric($parsed) ? 0 : $this->dpdForBucket((float) $parsed));
            $bucket = $parsed ?? CollectionCase::bucketFor((int) $dpd);
            $due = $this->num($r['total_due_amount'] ?? '');
            $pos = $this->num($r['pos'] ?? '');

            $branch = $branchByKey[strtoupper(trim($r['branch'] ?? ''))] ?? null;
            if (($r['branch'] ?? '') !== '' && ! $branch) {
                $problems[] = ['level' => 'warning', 'row' => $line, 'msg' => "Branch \"{$r['branch']}\" not found (valid branches: Baramati, Pandharpur, Satara, Ahmednagar). Case loaded without a branch."];
                $stats['warnings']++;
            }
            $agencyId = $this->agencyId($agencies, $r) ?? $branch?->agency_id;

            $known = ['loan_no', 'customer_name', 'emi_amount', 'total_due_amount', 'pos', 'bkt', 'finance', 'branch', 'product',
                'customer_resident_address', 'mobile_no1', 'mobile_no2', 'lot_no', 'case_status', 'bank_status',
                'al_date', 'mad_amt', 'dpd', 'current_dpd', 'fos_emp_id', 'tco_emp_id', 'tl_emp_id', 'pm_emp_id'];
            $extra = array_filter(array_diff_key($r, array_flip($known)), fn ($v) => $v !== '');

            $payload = [
                'customer_name' => $r['customer_name'],
                'loan_account_no' => $loanNo,
                'finance_name' => ($r['finance'] ?? '') ?: null,
                'product' => ($r['product'] ?? '') ?: null,
                'mobile' => $this->mobile($r['mobile_no1'] ?? ''),
                'alternate_mobile' => $this->mobile($r['mobile_no2'] ?? ''),
                'address' => ($r['customer_resident_address'] ?? '') ?: null,
                'outstanding_amount' => ($due !== null && $due > 0) ? $due : ($pos ?? 0),
                'emi_amount' => $this->num($r['emi_amount'] ?? ''),
                'pos_amount' => $pos,
                'mad_amount' => $this->num($r['mad_amt'] ?? ''),
                'dpd' => (int) $dpd,
                'bucket' => $bucket,
                'branch_id' => $branch?->id,
                'agency_id' => $agencyId,
                'allocation_date' => $this->date($r['al_date'] ?? ''),
                'lot_no' => ($r['lot_no'] ?? '') ?: null,
                'bank_status' => ($r['bank_status'] ?? '') ?: null,
                'source_case_status' => ($r['case_status'] ?? '') ?: null,
                'import_data' => $extra ?: null,
            ];

            // A loan that is already loaded is updated only in the columns the file fills in: a column that is missing or
            // blank keeps its saved value (so a file with just Loan No and the changed columns is a valid update).
            if ($saved = $current[$loanNo] ?? null) {
                $filled = fn (string ...$cols) => collect($cols)->contains(fn ($c) => trim((string) ($r[$c] ?? '')) !== '');
                $fieldSource = [
                    'customer_name' => ['customer_name'], 'finance_name' => ['finance'], 'product' => ['product'],
                    'mobile' => ['mobile_no1'], 'alternate_mobile' => ['mobile_no2'], 'address' => ['customer_resident_address'],
                    'outstanding_amount' => ['total_due_amount', 'pos'], 'emi_amount' => ['emi_amount'], 'pos_amount' => ['pos'],
                    'mad_amount' => ['mad_amt'], 'dpd' => ['bkt', 'dpd', 'current_dpd'], 'bucket' => ['bkt', 'dpd', 'current_dpd'],
                    'branch_id' => ['branch'], 'agency_id' => ['branch', 'agency_name', 'agency_id'], 'allocation_date' => ['al_date'],
                    'lot_no' => ['lot_no'], 'bank_status' => ['bank_status'], 'source_case_status' => ['case_status'],
                ];
                foreach ($fieldSource as $field => $cols) {
                    if (! $filled(...$cols)) {
                        unset($payload[$field]);
                    }
                }
                // other columns of the file are merged into the ones saved before
                $payload['import_data'] = $extra ? array_merge((array) $saved->import_data, $extra) : $saved->import_data;
            }

            // Team Leader / Product Manager named in the file: they see the case even if the FOS has no FOS Mapping
            foreach (['team_leader_id' => 'tl_emp_id', 'product_manager_id' => 'pm_emp_id'] as $field => $col) {
                $code = $this->empCode(preg_match('/^\s*(\d+)/', (string) ($r[$col] ?? ''), $m) ? $m[1] : ($r[$col] ?? ''));
                if ($code === '') {
                    continue;
                }
                if (isset($everyone[$code])) {
                    $payload[$field] = $everyone[$code];
                } else {
                    $problems[] = ['level' => 'warning', 'row' => $line, 'msg' => ($field === 'team_leader_id' ? 'Team Leader' : 'Product Manager') . " \"" . trim((string) $r[$col]) . "\" not found in Employee Master. Case loaded without it."];
                    $stats['warnings']++;
                }
            }

            // Who gets the case: Emp Id column, or the "1897  NAME" style Fos Name / Tele Caller columns
            $targets = [];
            $names = ['FOS' => '-', 'TCO' => '-'];
            $fosCode = null;
            foreach (['FOS' => ['fos_emp_id', 'fos_name'], 'TCO' => ['tco_emp_id', 'tele_caller']] as $type => $cols) {
                $raw = ($r[$cols[0]] ?? '') !== '' ? $r[$cols[0]] : ($r[$cols[1]] ?? '');
                $code = $this->empCode(preg_match('/^\s*(\d+)/', (string) $raw, $m) ? $m[1] : $raw);
                $mapped = isset($fosCode) ? ($mappedTco[$fosCode][strtoupper(trim((string) ($r['product'] ?? '')))] ?? $mappedTco[$fosCode][''] ?? null) : null;
                if ($code === '' && $type === 'TCO' && $mapped) {
                    // no TCO in the file: take the telecaller mapped to this FOS (for this product) in FOS Mapping
                    $targets['TCO'] = $mapped['id'];
                    $names['TCO'] = $mapped['name'];

                    continue;
                }
                if ($code === '') {
                    continue;
                }
                if ($type === 'FOS') {
                    $fosCode = $code;
                }
                $emp = $employees[$type][$code] ?? null;
                if (! $emp) {
                    $problems[] = ['level' => 'warning', 'row' => $line, 'msg' => "{$type} \"" . trim((string) $raw) . "\" is not an active {$type} in Employee Master. Case loaded without a {$type}."];
                    $stats['warnings']++;

                    continue;
                }
                $targets[$type] = $emp['id'];
                $names[$type] = $emp['name'];
            }

            $isUpdate = array_key_exists($loanNo, $existing) || isset($seen[$loanNo]);
            $seen[$loanNo] = true;

            $newAlloc = 0;
            $changes = [];
            foreach ($targets as $type => $employeeId) {
                $cid = $caseIds[$loanNo] ?? null;
                $has = $cid && $live->has($cid) && $live[$cid]->contains(fn ($a) => $a->role_type === $type && (int) $a->employee_id === (int) $employeeId);
                if (! $has) {
                    $newAlloc++;
                    if ($isUpdate) {
                        $changes[] = $type;
                        $before = $cid && $live->has($cid) ? $live[$cid]->first(fn ($a) => $a->role_type === $type) : null;
                        $employeeNames ??= Employee::withTrashed()->pluck('name_as_per_aadhaar', 'id')->all();
                        $changeLog[] = [$loanNo, $r['customer_name'], $type . ' (allocation)', $before ? ($employeeNames[$before->employee_id] ?? '') : '', $names[$type], $line];
                    }
                }
            }

            // what in the file differs from the loan as it is now (a new FOS / TCO counts too)
            $probe = $current[$loanNo] ?? null;
            if ($probe) {
                $before = $probe->getOriginal();
                foreach (array_keys($probe->fill($payload)->getDirty()) as $field) {
                    $changes[] = $labels[$field] ?? $field;
                    if (! $isUpdate) {
                        continue;
                    }
                    if ($field === 'import_data') {
                        // the other columns of the file: one entry per column that changed
                        $old = (array) ($before[$field] ?? []);
                        $new = (array) ($payload[$field] ?? []);
                        foreach (array_unique([...array_keys($old), ...array_keys($new)]) as $key) {
                            if ((string) ($old[$key] ?? '') !== (string) ($new[$key] ?? '')) {
                                $changeLog[] = [$loanNo, $r['customer_name'], (string) $key, (string) ($old[$key] ?? ''), (string) ($new[$key] ?? ''), $line];
                            }
                        }

                        continue;
                    }
                    $changeLog[] = [$loanNo, $r['customer_name'], $labels[$field] ?? $field, $shown($field, $before[$field] ?? null), $shown($field, $payload[$field] ?? null), $line];
                }
            }
            if ($isUpdate) {
                $changed = $changes !== [];
                $changed ? $stats['updated']++ : $stats['unchanged']++;
            } else {
                $stats['created']++;
            }
            // later rows of the same loan are compared with this one
            if ($probe) {
                $probe->syncOriginal();
            } else {
                $current[$loanNo] = tap((new CollectionCase)->fill($payload))->syncOriginal();
            }

            if ($commit) {
                $cid = $caseIds[$loanNo] ?? null;
                $case = $cid ? CollectionCase::find($cid) : null;
                if ($case) {
                    $case->update($payload);          // no query when nothing changed
                    $case->refreshResolution();       // new Total Due / Mad Amt / Rollback Amt can change the status
                } else {
                    $case = CollectionCase::create($payload + ['case_no' => $loanNo, 'status' => 'unpaid', 'created_by' => $user->id]);
                }
                foreach ($targets as $type => $employeeId) {
                    $already = $live->has($case->id) && $live[$case->id]->contains(fn ($a) => $a->role_type === $type && (int) $a->employee_id === (int) $employeeId);
                    if ($already) {
                        continue;
                    }
                    if ($this->allocate($case->id, $employeeId, $type, $user->id)) {
                        $stats['allocated']++;
                    }
                    // keep the in-memory view of live allocations current for repeated loan numbers
                    $kept = ($live[$case->id] ?? collect())->reject(fn ($a) => $a->role_type === $type);
                    $live[$case->id] = $kept->push((object) ['case_id' => $case->id, 'role_type' => $type, 'employee_id' => $employeeId]);
                }
                $existing[$loanNo] = null;
                $caseIds[$loanNo] = $case->id;
            } else {
                $stats['allocated'] += $newAlloc;
            }

            $action = ! $isUpdate ? 'Create' : ($changes ? 'Update' : 'No change');
            // the preview lists real creations and changes first; unchanged loans only fill it up a little
            if (count($preview) < 15 && ($action !== 'No change' || $stats['unchanged'] <= 3)) {
                $preview[] = [
                    'row' => $line, 'loan_no' => $loanNo, 'customer' => $r['customer_name'], 'bucket' => $bucket,
                    'amount' => $payload['outstanding_amount'], 'branch' => $branch?->name ?? '-',
                    'fos' => $names['FOS'], 'tco' => $names['TCO'], 'action' => $action, 'changes' => implode(', ', array_unique($changes)),
                ];
            }
        }

        $stats['valid'] = $stats['rows'] - $stats['skipped'];
        usort($problems, fn ($a, $b) => [$a['level'] === 'error' ? 0 : 1, $a['row']] <=> [$b['level'] === 'error' ? 0 : 1, $b['row']]);

        return ['stats' => $stats, 'problems' => array_slice($problems, 0, 200), 'problem_total' => count($problems), 'preview' => $preview, 'change_log' => $changeLog];
    }

    // ------------------------------------------------------------------ helpers

    private function allocate(int $caseId, int $employeeId, string $type, int $userId): bool
    {
        $current = CaseAllocation::where('case_id', $caseId)->where('role_type', $type)->whereNull('released_at');
        if ((clone $current)->where('employee_id', $employeeId)->exists()) {
            return false;
        }
        $current->update(['released_at' => now()]);
        CaseAllocation::create([
            'case_id' => $caseId, 'employee_id' => $employeeId, 'role_type' => $type,
            'allocated_by' => $userId, 'allocated_at' => now(), 'remarks' => 'Allocation file upload',
        ]);

        return true;
    }

    /** employee code (as in the file) => ['id' => employees.id, 'name' => name], for active employees of the given type. */
    private function employeeMap(string $type): array
    {
        $map = [];
        foreach (Employee::ofType([$type])->get(['id', 'employee_id', 'name_as_per_aadhaar']) as $e) {
            $map[$this->empCode($e->employee_id)] = ['id' => $e->id, 'name' => $e->name_as_per_aadhaar];
        }

        return $map;
    }

    private function empCode($v): string
    {
        $v = strtoupper(trim((string) $v));
        if (preg_match('/^\d+\.0+$/', $v)) {
            $v = explode('.', $v)[0];
        }

        return ltrim($v, '0') === '' && $v !== '' ? '0' : ltrim($v, '0');
    }

    private function loanNo($v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        if (preg_match('/^(\d+)(?:\.(\d+))?E\+(\d+)$/i', $v, $m)) {
            // Excel turned a long number into scientific notation; only recoverable if full precision is present
            if (strlen($m[1] . ($m[2] ?? '')) < 12) {
                return null;
            }

            return sprintf('%.0f', (float) $v);
        }
        if (preg_match('/^\d+\.0+$/', $v)) {
            $v = explode('.', $v)[0];
        }

        return strtoupper(substr($v, 0, 40));
    }

    private function num($v): ?float
    {
        $v = str_replace([',', '₹', ' '], '', (string) $v);

        return $v !== '' && is_numeric($v) ? (float) $v : null;
    }

    private function mobile($v): ?string
    {
        $d = preg_replace('/\D/', '', (string) $v);
        $d = strlen($d) > 10 ? substr($d, -10) : $d;

        return strlen($d) === 10 ? $d : null;
    }

    private function date($v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        if (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) { // Excel serial date
            return Carbon::create(1899, 12, 30)->addDays((int) $v)->toDateString();
        }
        foreach (['d-m-Y', 'd/m/Y', 'Y-m-d', 'd-M-Y', 'd-m-y'] as $f) {
            try {
                $d = Carbon::createFromFormat($f, $v);
                if ($d && $d->format($f) === $v) {
                    return $d->toDateString();
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }

    /** "1" to "12", "BKT-3", "12+", "BKT-X", "MATURE", "WOFF" => '1'..'12' / 'X' / 'MATURE' / 'WOFF'; null if unreadable. */
    private function parseBucket($v): ?string
    {
        $v = strtoupper(trim((string) $v));
        if ($v === '') {
            return null;
        }
        if (str_starts_with($v, 'WOFF') || str_starts_with($v, 'WRITE')) {
            return CollectionCase::WRITE_OFF;
        }
        if (str_starts_with($v, 'MATUR') || str_starts_with($v, 'MUTUR')) {
            return CollectionCase::MATURE;
        }
        if (preg_match('/^(?:BKT-?)?X$/', $v)) {
            return CollectionCase::BKT_X;
        }
        if (preg_match('/^(?:BKT-?)?(\d+)(?:\.0+)?\+?$/', $v, $m)) {
            return (string) max(1, min((int) $m[1], 12));
        }

        return null;
    }

    private function dpdForBucket(?float $bkt): int
    {
        return match (true) {
            $bkt === null || $bkt <= 0 => 0, default => (int) (($bkt - 1) * 30 + 1), // 1=>1, 2=>31 ... 12=>331
        };
    }

    private function agencyId($agencies, array $r): ?int
    {
        $code = trim($r['agency_id'] ?? '');
        $name = strtoupper(trim($r['agency_name'] ?? ''));
        foreach ($agencies as $a) {
            if (($code !== '' && strtoupper((string) $a->code) === strtoupper($code)) || ($name !== '' && strtoupper(trim($a->name)) === $name)) {
                return $a->id;
            }
        }

        return null;
    }
}
