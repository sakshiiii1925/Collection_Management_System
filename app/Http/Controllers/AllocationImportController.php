<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Branch;
use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Support\SheetReader;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bulk upload of the finance company's allocation file.
 * Creates (or refreshes) each case from "Loan No" and allocates it to the FOS / TCO named in
 * "Fos Emp Id" / "Tco Emp Id".
 */
class AllocationImportController extends Controller implements HasMiddleware
{
    /** Exact header row of the allocation file. */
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

    public static function middleware(): array
    {
        return [new Middleware('permission:allocations.assign')];
    }

    public function form()
    {
        return view('allocations.import', ['columns' => self::COLUMNS]);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::COLUMNS);
            $sample = array_fill_keys(self::COLUMNS, '');
            $sample = array_merge($sample, [
                'Al Year' => '2025', 'Al Month' => '6', 'Al Date' => '08-06-2025', 'Loan No' => '1010210000123456',
                'Customer Name' => 'AKSHAY NAMDEV RAMGUDE', 'Pos' => '21191', 'Bkt' => '1', 'Finance' => 'HDFC',
                'Branch' => 'SATARA', 'Product' => 'CC', 'Allocation' => 'ALLOCATED', 'Case Status' => 'ROLLBACK',
                'Fos Emp Id' => '1220', 'Agency Name' => 'OM CONSULTANT', 'Agency Id' => '1544800101',
                'Agency Branch' => 'SATARA', 'Tl Emp Id' => '1104', 'Pm Emp Id' => '1129', 'Mgr Emp Id' => '1104',
                'Tco Emp Id' => '1242', 'Created By' => 'BHUMIKA', 'Created Date' => '17-06-2025',
                'Mad Amt' => '3358', 'Lbkt Amt' => '1060',
            ]);
            fputcsv($out, array_values($sample));
            fclose($out);
        }, 'allocation_upload_template.csv', ['Content-Type' => 'text/csv']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,tsv,xlsx', 'max:20480']]);

        try {
            $rows = SheetReader::read($request->file('file')->getRealPath(), $request->file('file')->getClientOriginalExtension());
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }
        if (! $rows) {
            return back()->withErrors(['file' => 'The file has no data rows.']);
        }
        foreach (['loan_no', 'customer_name'] as $need) {
            if (! array_key_exists($need, $rows[0])) {
                return back()->withErrors(['file' => 'Column "' . ucwords(str_replace('_', ' ', $need)) . '" is missing. Download the template to see the expected columns.']);
            }
        }

        $branches = Branch::all();
        $branchByKey = [];
        foreach ($branches as $b) {
            $branchByKey[strtoupper(trim($b->name))] = $b;
            $branchByKey[strtoupper(trim((string) $b->code))] = $b;
        }
        $agencies = Agency::all();
        $employees = [
            'FOS' => $this->employeeMap('FOS'),
            'TCO' => $this->employeeMap('TCO'),
        ];

        $stats = ['created' => 0, 'updated' => 0, 'allocated' => 0];
        $problems = [];
        $line = 1;

        foreach ($rows as $r) {
            $line++;
            $loanNo = $this->loanNo($r['loan_no'] ?? '');
            if ($loanNo === null) {
                $problems[] = "Row {$line}: Loan No \"" . ($r['loan_no'] ?? '') . '" is blank or was converted to scientific notation by Excel. Format the Loan No column as Text and upload again.';

                continue;
            }
            if (($r['customer_name'] ?? '') === '') {
                $problems[] = "Row {$line}: Customer Name is missing.";

                continue;
            }

            $parsed = $this->parseBucket($r['bkt'] ?? '');
            $dpd = $this->num($r['current_dpd'] ?? '') ?? $this->num($r['dpd'] ?? '')
                ?? ($parsed === null || $parsed === CollectionCase::WRITE_OFF ? 0 : $this->dpdForBucket((float) $parsed));
            $bucket = $parsed ?? CollectionCase::bucketFor((int) $dpd);
            $due = $this->num($r['total_due_amount'] ?? '');
            $pos = $this->num($r['pos'] ?? '');

            $branch = $branchByKey[strtoupper(trim($r['branch'] ?? ''))] ?? null;
            if (($r['branch'] ?? '') !== '' && ! $branch) {
                $problems[] = "Row {$line}: Branch \"{$r['branch']}\" not found in Agency & Branch – case saved without a branch.";
            }
            $agencyId = $this->agencyId($agencies, $r) ?? $branch?->agency_id;

            $known = ['loan_no', 'customer_name', 'emi_amount', 'total_due_amount', 'pos', 'bkt', 'finance', 'branch', 'product',
                'customer_resident_address', 'mobile_no1', 'mobile_no2', 'lot_no', 'allocation', 'case_status', 'bank_status',
                'al_date', 'mad_amt', 'dpd', 'current_dpd', 'fos_emp_id', 'tco_emp_id'];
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

            DB::transaction(function () use ($loanNo, $payload, $r, $employees, $request, $line, &$stats, &$problems) {
                $case = CollectionCase::withTrashed()->where('case_no', $loanNo)->first();
                if ($case?->trashed()) {
                    $problems[] = "Row {$line}: case {$loanNo} was deleted earlier – skipped.";

                    return;
                }
                if ($case) {
                    $case->update($payload);
                    $stats['updated']++;
                } else {
                    $case = CollectionCase::create($payload + ['case_no' => $loanNo, 'status' => 'open', 'created_by' => $request->user()->id]);
                    $stats['created']++;
                }

                // Emp Id column, or the "1897  NAME" style Fos Name / Tele Caller columns
                foreach (['FOS' => ['fos_emp_id', 'fos_name'], 'TCO' => ['tco_emp_id', 'tele_caller']] as $type => $cols) {
                    $raw = ($r[$cols[0]] ?? '') !== '' ? $r[$cols[0]] : ($r[$cols[1]] ?? '');
                    $code = $this->empCode(preg_match('/^\s*(\d+)/', (string) $raw, $m) ? $m[1] : $raw);
                    if ($code === '') {
                        continue;
                    }
                    $employeeId = $employees[$type][$code] ?? null;
                    if (! $employeeId) {
                        $problems[] = "Row {$line}: {$type} \"{$raw}\" is not an active {$type} in Employee Master – case saved without a {$type}.";

                        continue;
                    }
                    if ($this->allocate($case->id, $employeeId, $type, $request->user()->id)) {
                        $stats['allocated']++;
                    }
                }
            });
        }

        $msg = "{$stats['created']} case(s) created, {$stats['updated']} updated, {$stats['allocated']} allocation(s) made.";

        return redirect()->route('allocations.import')->with('success', $msg)->with('import_errors', array_slice($problems, 0, 100));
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

    /** employee code (as in the file) => employees.id, for active employees of the given type. */
    private function employeeMap(string $type): array
    {
        $map = [];
        foreach (Employee::ofType([$type])->get(['id', 'employee_id']) as $e) {
            $map[$this->empCode($e->employee_id)] = $e->id;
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

    /** "1", "BKT-3", "7+", "BKT-X" (current), "WOFF" (write off) => '0'..'7' / 'WOFF'; null if unreadable. */
    private function parseBucket($v): ?string
    {
        $v = strtoupper(trim((string) $v));
        if ($v === '') {
            return null;
        }
        if (str_starts_with($v, 'WOFF') || str_starts_with($v, 'WRITE')) {
            return CollectionCase::WRITE_OFF;
        }
        if (preg_match('/^(?:BKT-?)?X$/', $v)) {
            return '0';
        }
        if (preg_match('/^(?:BKT-?)?(\d+)(?:\.0+)?\+?$/', $v, $m)) {
            return (string) min((int) $m[1], 7);
        }

        return null;
    }

    private function dpdForBucket(?float $bkt): int
    {
        return match (true) {
            $bkt === null || $bkt <= 0 => 0, default => (int) (($bkt - 1) * 30 + 1), // 1=>1, 2=>31 ... 7=>181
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
