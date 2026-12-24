<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\CollectionReceipt;
use App\Models\Employee;
use App\Models\User;
use App\Support\SheetReader;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Loan collection data upload, as a 4-step wizard:
 *   1 Data Load Source  ->  2 Data / Table Mapping  ->  3 Data Validation  ->  4 Data Load Results
 * Each row becomes one collection receipt, matched to its case on "Loan No".
 */
class CollectionImportController extends Controller implements HasMiddleware
{
    /** Header row of the template: the Transaction Report format. */
    public const COLUMNS = [
        'LOAN_YEAR', 'LOAN_MONTH', 'Loan No', 'Receipt No', 'Payee Type', 'Place Contacted', 'Instrument Type', 'Txn Date & Time',
        'Bank Name', 'NPA STAGE', 'EMI Amount', 'CBC Amount', 'LPP Amount', 'Other Amount', 'Total Amount', 'Remarks', 'CASE_TYPE', 'APPROVED_BY',
    ];

    /** Fields the loader understands: key => [label, required]. */
    public const TARGETS = [
        'loan_no' => ['Loan No', true],
        'paid_amount' => ['Total Amount (Paid Amount)', true],
        'receipt_date' => ['Txn Date & Time (Receipt Date)', true],
        'loan_year' => ['LOAN_YEAR', false],
        'loan_month' => ['LOAN_MONTH', false],
        'place_contacted' => ['Place Contacted', false],
        'npa_stage' => ['NPA STAGE', false],
        'approved_by' => ['APPROVED_BY (employee id or name)', false],
        'receipt_no' => ['Receipt No (blank = generated)', false],
        'payment_mode' => ['Instrument Type (cash / upi / cheque / neft)', false],
        'reference_no' => ['Reference / UTR No', false],
        'collection_mode' => ['Collection Mode', false],
        'online_mode' => ['Online Mode', false],
        'payee_type' => ['Payee Type', false],
        'receipt_type' => ['CASE_TYPE (Receipt Type)', false],
        'no_of_emi' => ['No Emi', false],
        'approval' => ['Approval (Approved / Pending / Rejected)', false],
        'fos_emp_id' => ['Fos Emp Id', false],
        'fos_name' => ['Fos Name (code or name)', false],
        'total_emi' => ['EMI Amount (Total EMI)', false],
        'cbc' => ['CBC Amount', false],
        'lpp' => ['LPP Amount', false],
        'other_amount' => ['Other Amount', false],
        'fc_amount' => ['FC Amount', false],
        'settlement_amount' => ['Settlement Amount', false],
        'loan_reenter_amount' => ['Loan Reenter Amount', false],
        'cheque_date' => ['Cheque/DD/TR Date', false],
        'cheque_no' => ['Cheque/DD No', false],
        'micr_no' => ['Cheque Dd Micr No', false],
        'bank_name' => ['Bank Name', false],
        'repo_date' => ['Repo Date', false],
        'repo_kit_no' => ['Repo Kit No', false],
        'parking_date' => ['Parking Date', false],
        'yard_name' => ['Yard Name', false],
        'vehicle_model' => ['Vehicle Model', false],
        'vehicle_reg_no' => ['Vehicle Reg No', false],
        'vehicle_engine_no' => ['Vehicle Engine No', false],
        'chassis_no' => ['Chassis No', false],
        'repo_col_type' => ['Repo Col Type', false],
        'repo_team' => ['Repo Team', false],
        'vehicle_handover' => ['Vehicle Handover (Yes / No)', false],
        'remarks' => ['Remarks', false],
    ];

    /** Other spellings of a field (normalised headings), so the Daily Collection List download can be loaded back. */
    private const ALIASES = [
        'loan_no' => ['loan_account_no', 'loan_account', 'loan_number', 'loanno', 'case_no'],
        'paid_amount' => ['total_amount', 'amount', 'collected_amount', 'paid'],
        'receipt_date' => ['txn_date_time', 'txn_date__time', 'txn_date_and_time', 'txn_date', 'collected_on', 'collection_date', 'date'],
        'payment_mode' => ['instrument_type', 'mode'],
        'receipt_type' => ['case_type'],
        'total_emi' => ['emi_amount', 'emi'],
        'reference_no' => ['reference', 'utr_no', 'utr', 'ref_no'],
        'fos_name' => ['fos', 'collected_by'],
        'no_of_emi' => ['no_emi', 'emi_count', 'no_of_emis'],
        'cbc' => ['cbc_amount'],
        'lpp' => ['lpp_amount'],
        'approved_by' => ['approvedby', 'approved_by_emp_id'],
        'other_amount' => ['other_amonut'],
        'cheque_date' => ['chequeddtr_date', 'cheque_dd_tr_date', 'chequedd_tr_date'],
        'cheque_no' => ['chequedd_no', 'cheque_dd_no'],
        'micr_no' => ['cheque_dd_micr_no', 'micr'],
        'vehicle_engine_no' => ['vehicle_engin_no', 'engine_no', 'eng_no'],
        'chassis_no' => ['chasis_no'],
    ];

    private const SEPARATORS = ['tab' => "\t", 'comma' => ',', 'semicolon' => ';', 'pipe' => '|', 'space' => ' '];

    public static function middleware(): array
    {
        return [new Middleware('permission:collections.import')];
    }

    // ------------------------------------------------------------------ step 1: data load source

    public function form()
    {
        return view('collections.import', ['step' => 1, 'canVerify' => auth()->user()->can('collections.verify')]);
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
            'has_header' => ['nullable', 'boolean'],
            'advanced' => ['nullable', 'boolean'],
            'file_separator' => ['nullable', 'in:auto,tab,comma,semicolon,pipe'],
            'file_enclosure' => ['nullable', 'string', 'max:1'],
            'receipt_status' => ['nullable', 'in:pending,verified'],
        ], [
            'file.required_if' => 'Choose a file to upload.',
            'paste_data.required_if' => 'Paste the data to load.',
            'separator.required_if' => 'Choose the separator used in the pasted data.',
            'custom_separator.required_if' => 'Type the separator character.',
        ]);

        $hasHeader = $request->boolean('has_header');
        $advanced = $request->boolean('advanced');
        $status = ($advanced && $request->receipt_status === 'verified' && $request->user()->can('collections.verify')) ? 'verified' : 'pending';

        try {
            if ($request->import_from === 'file') {
                $upload = $request->file('file');
                $fileSep = $advanced && ($request->file_separator ?? 'auto') !== 'auto' ? self::SEPARATORS[$request->file_separator] : null;
                $rows = SheetReader::read($upload->getRealPath(), $upload->getClientOriginalExtension(), $hasHeader, $fileSep,
                    $advanced ? (string) ($request->file_enclosure ?? '"') : '"');
                $label = $upload->getClientOriginalName();
            } else {
                $sep = $request->separator === 'other' ? $request->custom_separator : self::SEPARATORS[$request->separator];
                $rows = SheetReader::readText((string) $request->paste_data, $sep, (string) ($request->enclosure ?? ''), $hasHeader);
                $label = 'Pasted data';
            }
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()])->withInput();
        }
        if (! $rows) {
            return back()->withErrors([$request->import_from === 'file' ? 'file' : 'paste_data' => 'No data rows were found.'
                . ($hasHeader ? ' The first line must be the column headings, followed by the data.' : '')])->withInput();
        }

        $this->discard($request);
        $token = bin2hex(random_bytes(12));
        File::ensureDirectoryExists(storage_path('app/collection_upload'));
        file_put_contents($this->path($token), json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));

        $headers = array_keys($rows[0]);
        $request->session()->put('coll_import', [
            'token' => $token, 'label' => $label, 'rows' => count($rows), 'has_header' => $hasHeader,
            'status' => $status, 'headers' => $headers, 'mapping' => $this->autoMap($headers),
        ]);

        return redirect()->route('collections.import.mapping');
    }

    // ------------------------------------------------------------------ step 2: data / table mapping

    public function mapping(Request $request)
    {
        if (! ($state = $this->state($request))) {
            return redirect()->route('collections.import')->withErrors(['file' => 'Start by choosing the data to load.']);
        }
        $rows = $this->loadRows($state);

        return view('collections.import', [
            'step' => 2, 'state' => $state, 'targets' => self::TARGETS,
            'sample' => $rows[0] ?? [], 'preview' => array_slice($rows, 0, 3),
        ]);
    }

    public function saveMapping(Request $request)
    {
        if (! ($state = $this->state($request))) {
            return redirect()->route('collections.import');
        }
        $mapping = [];
        foreach (array_keys(self::TARGETS) as $key) {
            $src = (string) ($request->input("mapping.{$key}") ?? '');
            if ($src !== '' && in_array($src, $state['headers'], true)) {
                $mapping[$key] = $src;
            }
        }
        $state['mapping'] = $mapping;
        $request->session()->put('coll_import', $state);

        foreach (['loan_no', 'paid_amount', 'receipt_date'] as $key) {
            if (! isset($mapping[$key])) {
                return back()->withErrors(['mapping' => self::TARGETS[$key][0] . ' must be mapped to a column of your data.']);
            }
        }

        return redirect()->route('collections.import.validate');
    }

    // ------------------------------------------------------------------ step 3: data validation

    public function validateData(Request $request)
    {
        if (! ($state = $this->state($request))) {
            return redirect()->route('collections.import');
        }
        $result = $this->process($this->canonical($this->loadRows($state), $state), $state, false, $request->user());

        return view('collections.import', ['step' => 3, 'state' => $state, 'result' => $result]);
    }

    // ------------------------------------------------------------------ step 4: data load results

    public function import(Request $request)
    {
        if (! ($state = $this->state($request))) {
            return redirect()->route('collections.import');
        }
        $result = $this->process($this->canonical($this->loadRows($state), $state), $state, true, $request->user());
        $result['label'] = $state['label'];
        $this->discard($request);
        $request->session()->put('coll_import_result', $result);

        return redirect()->route('collections.import.results');
    }

    public function results(Request $request)
    {
        $result = $request->session()->get('coll_import_result');
        if (! $result) {
            return redirect()->route('collections.import');
        }

        return view('collections.import', ['step' => 4, 'result' => $result]);
    }

    public function cancel(Request $request)
    {
        $this->discard($request);
        $request->session()->forget('coll_import_result');

        return redirect()->route('collections.import');
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::COLUMNS);
            $sample = array_fill_keys(self::COLUMNS, '');
            $sample = array_merge($sample, [
                'LOAN_YEAR' => now()->format('Y'), 'LOAN_MONTH' => now()->format('n'), 'Loan No' => '1010210000123456',
                'Receipt No' => '', 'Payee Type' => 'Customer', 'Instrument Type' => 'Cash', 'Txn Date & Time' => now()->format('d-m-Y H:i'),
                'EMI Amount' => '4000', 'CBC Amount' => '500', 'LPP Amount' => '500', 'Other Amount' => '0', 'Total Amount' => '5000',
                'Remarks' => 'EMI collected', 'CASE_TYPE' => 'REGULAR', 'APPROVED_BY' => '',
            ]);
            fputcsv($out, array_values($sample));
            fclose($out);
        }, 'collection_transaction_template.csv', ['Content-Type' => 'text/csv']);
    }

    // ------------------------------------------------------------------ wizard state

    private function path(string $token): string
    {
        return storage_path('app/collection_upload/' . preg_replace('/[^a-f0-9]/', '', $token) . '.json');
    }

    private function state(Request $request): ?array
    {
        $state = $request->session()->get('coll_import');

        return ($state && is_file($this->path($state['token']))) ? $state : null;
    }

    private function loadRows(array $state): array
    {
        return json_decode((string) file_get_contents($this->path($state['token'])), true) ?: [];
    }

    private function discard(Request $request): void
    {
        if ($state = $request->session()->pull('coll_import')) {
            @unlink($this->path($state['token']));
        }
    }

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

    /** Re-key the uploaded rows by field, using the chosen mapping. */
    private function canonical(array $rows, array $state): array
    {
        $out = [];
        foreach ($rows as $row) {
            $new = [];
            foreach ($state['mapping'] as $key => $col) {
                $new[$key] = $row[$col] ?? '';
            }
            $out[] = $new;
        }

        return $out;
    }

    // ------------------------------------------------------------------ the loader (validate or commit)

    private function process(array $rows, array $state, bool $commit, User $user): array
    {
        $canVerify = $user->can('collections.verify');
        $defaultStatus = ($state['status'] ?? 'pending') === 'verified' && $canVerify ? 'verified' : 'pending';

        // Cases named in the file that this user may see (matched on loan account no, then case no)
        $wanted = collect($rows)->map(fn ($r) => $this->loanNo($r['loan_no'] ?? ''))->filter()->unique()->values();
        $cases = [];
        foreach ($wanted->chunk(500) as $chunk) {
            CollectionCase::visibleTo($user)
                ->where(fn ($q) => $q->whereIn('loan_account_no', $chunk)->orWhereIn('case_no', $chunk))
                ->get(['id', 'case_no', 'loan_account_no', 'status', 'outstanding_amount'])
                ->each(function ($c) use (&$cases) {
                    if ($c->loan_account_no) {
                        $cases[strtoupper($c->loan_account_no)] = $c;
                    }
                    $cases[strtoupper($c->case_no)] ??= $c;
                });
        }

        // FOS / TCO by employee code and by name
        $byCode = $byName = [];
        foreach (Employee::ofType(['FOS', 'TCO'])->get(['id', 'employee_id', 'name_as_per_aadhaar']) as $e) {
            $byCode[$this->empCode($e->employee_id)] = $e->id;
            $byName[strtoupper(trim($e->name_as_per_aadhaar))][] = $e->id;
        }

        $existingNos = array_flip(CollectionReceipt::whereIn('receipt_no', collect($rows)->pluck('receipt_no')->filter()->map(fn ($v) => trim($v))->all())->pluck('receipt_no')->all());
        $fosOf = [];
        $open = []; // case id => balance still collectable (verified receipts and pending ones both count)
        $seenNos = [];
        $toWrite = [];
        $touched = [];

        $stats = ['rows' => count($rows), 'created' => 0, 'skipped' => 0, 'warnings' => 0, 'amount' => 0.0, 'verified' => 0, 'pending' => 0, 'rejected' => 0];
        $problems = [];
        $preview = [];
        $dates = [];
        $line = $state['has_header'] ?? true ? 1 : 0;

        $err = function (int $row, string $msg) use (&$problems, &$stats) {
            $problems[] = ['level' => 'error', 'row' => $row, 'msg' => $msg . ' Row skipped.'];
            $stats['skipped']++;
        };
        $warn = function (int $row, string $msg) use (&$problems, &$stats) {
            $problems[] = ['level' => 'warning', 'row' => $row, 'msg' => $msg];
            $stats['warnings']++;
        };

        foreach ($rows as $r) {
            $line++;

            $loanNo = $this->loanNo($r['loan_no'] ?? '');
            if ($loanNo === null) {
                $err($line, 'Loan No "' . ($r['loan_no'] ?? '') . '" is blank or was converted to scientific notation by Excel (format the column as Text).');

                continue;
            }
            $case = $cases[strtoupper($loanNo)] ?? null;
            if (! $case) {
                $err($line, "Loan No {$loanNo} was not found among the cases available to you.");

                continue;
            }
            if (! $case->isActive()) {
                $err($line, "Case {$loanNo} is closed ({$case->status}); no more collections can be added.");

                continue;
            }

            $amount = $this->num($r['paid_amount'] ?? '');
            if ($amount === null || $amount <= 0) {
                $err($line, 'Paid Amount "' . ($r['paid_amount'] ?? '') . '" must be a number greater than 0.');

                continue;
            }

            $date = $this->date($r['receipt_date'] ?? '');
            if ($date === null) {
                $err($line, 'Receipt Date "' . ($r['receipt_date'] ?? '') . '" is blank or not a valid date (use dd-mm-yyyy).');

                continue;
            }
            if ($date > now()->toDateString()) {
                $err($line, "Receipt Date {$date} is in the future.");

                continue;
            }

            $mode = $this->paymentMode($r['payment_mode'] ?? '');
            if ($mode === false) {
                $err($line, 'Payment Mode "' . $r['payment_mode'] . '" is not recognised (use cash, upi, cheque or neft).');

                continue;
            }

            $receiptNo = trim((string) ($r['receipt_no'] ?? ''));
            if (preg_match('/^0+(\.0+)?$/', $receiptNo)) {
                $receiptNo = ''; // 0 in the Transaction Report means "no receipt number": one is generated
            }
            if ($receiptNo !== '') {
                $key = strtoupper($receiptNo);
                if (isset($existingNos[$receiptNo]) || isset($seenNos[$key])) {
                    $err($line, "Receipt No {$receiptNo} already exists.");

                    continue;
                }
                $seenNos[$key] = true;
            }

            // Same rule as the Record Collection screen: cannot collect more than what is left on the case
            if (! isset($open[$case->id])) {
                $open[$case->id] = $case->balance() - (float) $case->receipts()->where('status', 'pending')->sum('amount');
            }

            // Approval: only people who may verify can load receipts as approved / rejected
            $status = $defaultStatus;
            $approval = $this->approval($r['approval'] ?? '');
            if ($approval === false) {
                $warn($line, 'Approval "' . $r['approval'] . '" is not recognised; the default is used.');
            } elseif ($approval !== null) {
                if ($canVerify) {
                    $status = $approval;
                } elseif ($approval !== 'pending') {
                    $warn($line, 'You cannot approve / reject receipts; loaded as Pending for verification.');
                    $status = 'pending';
                }
            }

            // APPROVED_BY (Transaction Report): the receipt is approved by that employee, unless the Approval column says otherwise
            $approvedByName = $approvedByRole = null;
            $approvedRaw = trim((string) ($r['approved_by'] ?? ''));
            if ($approvedRaw !== '' && ! preg_match('/^0+(\.0+)?$/', $approvedRaw)) {
                $who = $this->approver($approvedRaw);
                if ($approval === null || $approval === 'verified') {
                    if ($canVerify) {
                        $status = 'verified';
                        [$approvedByName, $approvedByRole] = $who;
                    } else {
                        $warn($line, 'You cannot approve receipts; APPROVED_BY ignored and loaded as Pending for verification.');
                    }
                }
            }

            if ($status !== 'rejected') {
                if ($amount > $open[$case->id] + 0.001) {
                    $err($line, 'Paid Amount ₹' . number_format($amount, 2) . ' exceeds the remaining balance of ₹' . number_format(max($open[$case->id], 0), 2) . " on case {$loanNo} (including receipts awaiting verification).");

                    continue;
                }
                $open[$case->id] -= $amount;
            }

            // Collector
            $collector = null;
            $raw = ($r['fos_emp_id'] ?? '') !== '' ? $r['fos_emp_id'] : ($r['fos_name'] ?? '');
            if (trim((string) $raw) !== '') {
                $code = $this->empCode(preg_match('/^\s*(\d+)/', (string) $raw, $m) ? $m[1] : $raw);
                $nameKey = strtoupper(trim(preg_replace('/^\s*\d+\s*/', '', (string) $raw)));
                $collector = $byCode[$code] ?? (count($byName[$nameKey] ?? []) === 1 ? $byName[$nameKey][0] : null);
                if (! $collector) {
                    $warn($line, 'FOS "' . trim((string) $raw) . '" is not an active FOS / TCO in Employee Master. Receipt loaded without a collector.');
                }
            }

            // The Transaction Report has no FOS column: the receipt goes to the FOS the case is allocated to
            if (! $collector && trim((string) $raw) === '') {
                $collector = $fosOf[$case->id] ??= \App\Models\CaseAllocation::where('case_id', $case->id)->whereNull('released_at')->where('role_type', 'FOS')->orderByDesc('id')->value('employee_id');
            }

            $reference = ($r['reference_no'] ?? '') !== '' ? $r['reference_no'] : null;
            if ($mode !== 'cash' && ! $reference && ($r['cheque_no'] ?? '') === '') {
                $warn($line, 'No reference / cheque / UTR number for a non-cash payment.');
            }

            $data = [
                'case_id' => $case->id,
                'collected_by' => $collector,
                'amount' => $amount,
                'mode' => $mode,
                'reference_no' => $reference ? substr($reference, 0, 80) : null,
                'collected_on' => $date,
                'status' => $status,
                'approved_by_name' => $approvedByName,
                'approved_by_role' => $approvedByRole,
                'remarks' => ($r['remarks'] ?? '') !== '' ? substr($r['remarks'], 0, 255) : null,
                'created_by' => $user->id,
                'collection_mode' => $this->pick($r['collection_mode'] ?? '', CollectionReceipt::COLLECTION_MODES, ['direct' => 'online', 'bank' => 'online'], 'Collection Mode', $line, $warn),
                'online_mode' => $this->pick($r['online_mode'] ?? '', CollectionReceipt::ONLINE_MODES, ['gpay' => 'upi', 'phonepe' => 'upi', 'paytm' => 'upi', 'bhim' => 'upi', 'transfer' => 'neft'], 'Online Mode', $line, $warn),
                'receipt_type' => $this->pick($r['receipt_type'] ?? '', CollectionReceipt::RECEIPT_TYPES, ['regular' => 'emi', 'forecl' => 'foreclosure', 'fc' => 'foreclosure', 'close' => 'foreclosure', 'settle' => 'settlement', 'partial' => 'part_payment', 'part' => 'part_payment', 'repo' => 'repo_release'], 'Receipt Type', $line, $warn),
                'no_of_emi' => ($n = $this->num($r['no_of_emi'] ?? '')) !== null && $n >= 0 && $n <= 999 ? (int) $n : null,
                'payee_type' => $this->pick($r['payee_type'] ?? '', CollectionReceipt::PAYEE_TYPES, ['borrower' => 'customer', 'co applicant' => 'guarantor'], 'Payee Type', $line, $warn),
                'cheque_date' => $this->date($r['cheque_date'] ?? ''),
                'cheque_no' => $this->text($r['cheque_no'] ?? '', 40),
                'micr_no' => $this->text($r['micr_no'] ?? '', 40),
                'bank_name' => $this->text($r['bank_name'] ?? '', 120),
                'repo_date' => $this->date($r['repo_date'] ?? ''),
                'repo_kit_no' => $this->text($r['repo_kit_no'] ?? '', 60),
                'parking_date' => $this->date($r['parking_date'] ?? ''),
                'yard_name' => $this->text($r['yard_name'] ?? '', 120),
                'vehicle_model' => $this->text($r['vehicle_model'] ?? '', 120),
                'vehicle_reg_no' => $this->text($r['vehicle_reg_no'] ?? '', 40),
                'vehicle_engine_no' => $this->text($r['vehicle_engine_no'] ?? '', 60),
                'chassis_no' => $this->text($r['chassis_no'] ?? '', 60),
                'repo_col_type' => $this->text($r['repo_col_type'] ?? '', 60),
                'repo_team' => $this->text($r['repo_team'] ?? '', 120),
                'vehicle_handover' => $this->yesNo($r['vehicle_handover'] ?? ''),
            ];
            foreach (['total_emi', 'cbc' => 'cbc_amount', 'lpp' => 'lpp_amount', 'other_amount', 'fc_amount', 'settlement_amount', 'loan_reenter_amount'] as $k => $col) {
                $src = is_int($k) ? $col : $k;
                $v = $this->num($r[$src] ?? '');
                if (($r[$src] ?? '') !== '' && ($v === null || $v < 0)) {
                    $warn($line, self::TARGETS[$src][0] . ' "' . $r[$src] . '" is not a valid amount; ignored.');
                    $v = null;
                }
                $data[$col] = $v;
            }
            $parts = (float) $data['total_emi'] + (float) $data['cbc_amount'] + (float) $data['lpp_amount'] + (float) $data['other_amount'];
            if ($parts > 0 && abs($parts - $amount) > 0.01) {
                $warn($line, 'EMI + CBC + LPP + Other (₹' . number_format($parts, 2) . ') is not equal to Total Amount (₹' . number_format($amount, 2) . '). Total Amount is used.');
            }

            $stats['created']++;
            $stats[$status]++;
            $stats['amount'] += $amount;
            $dates[] = $date;
            $touched[$case->id] = $case;
            $toWrite[] = [$receiptNo !== '' ? $receiptNo : null, $data];

            if (count($preview) < 15) {
                $preview[] = [
                    'row' => $line, 'loan_no' => $loanNo, 'receipt_no' => $receiptNo !== '' ? $receiptNo : '(auto)', 'date' => $date,
                    'amount' => $amount, 'mode' => CollectionReceipt::MODES[$mode] ?? $mode, 'status' => $status,
                ];
            }
        }

        if ($commit && $toWrite) {
            DB::transaction(function () use ($toWrite, $touched) {
                foreach ($toWrite as [$no, $data]) {
                    CollectionReceipt::create($data + ['receipt_no' => $no ?? CollectionReceipt::nextNumber()]
                        + ($data['status'] !== 'pending' ? ['verified_by' => $data['created_by'], 'verified_at' => now()] : []));
                }
            });
        }

        $stats['valid'] = $stats['rows'] - $stats['skipped'];
        $stats['date_from'] = $dates ? min($dates) : null;
        $stats['date_to'] = $dates ? max($dates) : null;
        usort($problems, fn ($a, $b) => [$a['level'] === 'error' ? 0 : 1, $a['row']] <=> [$b['level'] === 'error' ? 0 : 1, $b['row']]);

        return ['stats' => $stats, 'problems' => array_slice($problems, 0, 200), 'problem_total' => count($problems), 'preview' => $preview];
    }

    // ------------------------------------------------------------------ helpers

    private function empCode($v): string
    {
        $v = strtoupper(trim((string) $v));
        if (preg_match('/^\d+\.0+$/', $v)) {
            $v = explode('.', $v)[0];
        }

        return ltrim($v, '0') === '' && $v !== '' ? '0' : ltrim($v, '0');
    }

    /** [name, role] of the employee in APPROVED_BY (an employee id or a name); an unknown value is kept as written. */
    private function approver(string $raw): array
    {
        $code = $this->empCode(preg_match('/^\s*(\d+)/', $raw, $m) ? $m[1] : $raw);
        $e = Employee::query()->get(['id', 'employee_id', 'name_as_per_aadhaar', 'user_id'])
            ->first(fn ($x) => $this->empCode($x->employee_id) === $code || strtoupper(trim($x->name_as_per_aadhaar)) === strtoupper(trim($raw)));
        if (! $e) {
            return [substr($raw, 0, 120), null];
        }
        $role = $e->user_id ? User::find($e->user_id)?->getRoleNames()->first() : null;

        return [substr($e->name_as_per_aadhaar, 0, 120), $role];
    }

    private function loanNo($v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        if (preg_match('/^(\d+)(?:\.(\d+))?E\+(\d+)$/i', $v, $m)) {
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

    private function text($v, int $max): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : substr($v, 0, $max);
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
        $v = preg_replace('/\s+\d{1,2}:\d{2}(:\d{2})?$/', '', $v); // drop a time part
        foreach (['d-m-Y', 'd/m/Y', 'Y-m-d', 'd-M-Y', 'd-m-y', 'd/m/y'] as $f) {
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

    /** cash / upi / cheque / neft; blank = cash; false = unrecognised. */
    private function paymentMode($v): string|false
    {
        $v = strtolower(trim((string) $v));
        if ($v === '') {
            return 'cash';
        }
        $map = [
            'cash' => 'cash', 'upi' => 'upi', 'qr' => 'upi', 'gpay' => 'upi', 'phonepe' => 'upi', 'paytm' => 'upi',
            'cheque' => 'cheque', 'check' => 'cheque', 'chq' => 'cheque', 'dd' => 'cheque', 'demand draft' => 'cheque',
            'neft' => 'neft', 'rtgs' => 'neft', 'imps' => 'neft', 'online' => 'neft', 'transfer' => 'neft', 'tr' => 'neft', 'neft / online' => 'neft',
        ];

        return $map[$v] ?? false;
    }

    /** 'verified' / 'pending' / 'rejected'; null = blank; false = unrecognised. */
    private function approval($v): string|false|null
    {
        $v = strtolower(trim((string) $v));
        if ($v === '') {
            return null;
        }

        return ['approved' => 'verified', 'verified' => 'verified', 'yes' => 'verified', 'pending' => 'pending', 'rejected' => 'rejected'][$v] ?? false;
    }

    private function yesNo($v): ?bool
    {
        $v = strtolower(trim((string) $v));

        return match (true) {
            in_array($v, ['yes', 'y', 'true', '1'], true) => true,
            in_array($v, ['no', 'n', 'false', '0'], true) => false,
            default => null,
        };
    }

    /** Match free text to one of the allowed options (by key, label or an alias); warn and return null if it matches none. */
    private function pick($v, array $options, array $aliases, string $label, int $line, \Closure $warn): ?string
    {
        $v = strtolower(trim((string) $v));
        if ($v === '') {
            return null;
        }
        foreach ($options as $key => $text) {
            if ($v === $key || $v === strtolower($text)) {
                return $key;
            }
        }
        foreach ($aliases as $needle => $key) {
            if (str_contains($v, $needle)) {
                return $key;
            }
        }
        foreach ($options as $key => $text) {
            if (str_contains($v, $key)) {
                return $key;
            }
        }
        $warn($line, "{$label} \"{$v}\" is not recognised; left blank.");

        return null;
    }
}
