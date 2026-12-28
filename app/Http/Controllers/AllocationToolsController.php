<?php

namespace App\Http\Controllers;

use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Support\SimplePdf;
use App\Support\SimpleXlsx;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Allocation sub-tabs: Allocation List, Allocation Report (IR), Allocation Delete,
 * TCO Reallocation and Monthly Allocation.
 */
class AllocationToolsController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:allocations.view', only: ['list', 'listDownload', 'report', 'reportValues', 'reportDownload', 'monthly', 'monthlyDownload', 'download', 'downloadFile']),
            new Middleware('permission:allocations.assign', only: ['deleteIndex', 'deleteRemove', 'tcoReallocation', 'tcoReallocate']),
        ];
    }

    private function fosList()
    {
        return Employee::ofType(['FOS'])->orderBy('name_as_per_aadhaar')->get(['id', 'employee_id', 'name_as_per_aadhaar']);
    }

    private function years(): array
    {
        $now = (int) now()->year;

        return range($now, $now - 5);
    }

    // ------------------------------------------------------------------
    // 1. Allocation List  (filters: finance, product, bucket, product manager)
    // ------------------------------------------------------------------
    /** Filters of the Allocation List (shared by the page and its download). */
    /** Filters of the Allocation List (shared by the page and its download). */
private function listQuery(Request $request)
{
    $mapping = in_array($request->input('mapping'), ['unallocated', 'no_fos', 'no_tco', 'all'], true)
        ? $request->input('mapping')
        : 'allocated';

    return CollectionCase::query()
        ->visibleTo($request->user())
        ->active()

        ->when($mapping === 'unallocated', fn ($q) => $q->unallocated())
        ->when($mapping === 'no_fos', fn ($q) => $q->whereDoesntHave('currentFos'))
        ->when($mapping === 'no_tco', fn ($q) => $q->whereDoesntHave('currentTco'))
        ->when($mapping === 'allocated', fn ($q) => $q->whereHas('currentAllocations'))

        // Existing top filters
        ->when($request->filled('finance_name'), fn ($q) => $q->where('finance_name', $request->finance_name))
        ->when($request->filled('product'), fn ($q) => $q->where('product', $request->product))
        ->when($request->filled('bucket'), fn ($q) => $q->where('bucket', $request->bucket))

        ->when($request->filled('product_manager'), fn ($q) => $q->where(fn ($w) => $w
            ->handledByProductManager($request->product_manager)
            ->orWhereHas('productManager', fn ($o) => $o->where('name_as_per_aadhaar', $request->product_manager))))

        ->when($request->filled('fos_employee_id'), fn ($q) => $q->whereHas(
            'currentFos',
            fn ($a) => $a->where('employee_id', $request->fos_employee_id)
        ))

        ->when($request->filled('tco_employee_id'), fn ($q) => $q->whereHas(
            'currentTco',
            fn ($a) => $a->where('employee_id', $request->tco_employee_id)
        ))

        // Header filters
        ->when($request->filled('filter_loan_no'), fn ($q) =>
            $q->where(fn ($w) => $w
                ->where('loan_account_no', 'like', '%' . trim($request->filter_loan_no) . '%')
                ->orWhere('case_no', 'like', '%' . trim($request->filter_loan_no) . '%')
            )
        )

        ->when($request->filled('filter_customer_name'), fn ($q) =>
            $q->where('customer_name', 'like', '%' . trim($request->filter_customer_name) . '%')
        )

        ->when($request->filled('filter_case_status'), fn ($q) =>
            $q->where(function ($w) use ($request) {
                $term = '%' . trim($request->filter_case_status) . '%';

                $w->where('source_case_status', 'like', $term)
                    ->orWhere('status', 'like', $term);
            })
        )

        ->when($request->filled('filter_fos_name'), fn ($q) =>
            $q->whereHas('currentFos.employee', fn ($e) =>
                $e->where('name_as_per_aadhaar', 'like', '%' . trim($request->filter_fos_name) . '%')
            )
        )

        ->when($request->filled('filter_product'), fn ($q) =>
            $q->where('product', 'like', '%' . trim($request->filter_product) . '%')
        )

        ->when($request->filled('filter_bucket'), fn ($q) =>
            $q->where('bucket', 'like', '%' . trim($request->filter_bucket) . '%')
        )

        ->when($request->filled('filter_address'), fn ($q) =>
            $q->where('address', 'like', '%' . trim($request->filter_address) . '%')
        )

        ->when($request->filled('filter_emi_amount'), fn ($q) =>
            $q->where('emi_amount', 'like', '%' . trim($request->filter_emi_amount) . '%')
        )

        ->when($request->filled('filter_total_due_amount'), fn ($q) =>
            $q->where('outstanding_amount', 'like', '%' . trim($request->filter_total_due_amount) . '%')
        )

        ->when($request->filled('filter_pos'), fn ($q) =>
            $q->where('pos_amount', 'like', '%' . trim($request->filter_pos) . '%')
        )

        ->when($request->filled('filter_finance'), fn ($q) =>
            $q->where('finance_name', 'like', '%' . trim($request->filter_finance) . '%')
        )

        ->when($request->filled('filter_product_manager_name'), fn ($q) =>
            $q->where(function ($w) use ($request) {
                $term = '%' . trim($request->filter_product_manager_name) . '%';

                $w->whereHas('currentFos.employee', fn ($e) =>
                    $e->whereHas('productManagers', fn ($pm) =>
                        $pm->where('name_as_per_aadhaar', 'like', $term)
                    )
                )->orWhereHas('productManager', fn ($pm) =>
                    $pm->where('name_as_per_aadhaar', 'like', $term)
                );
            })
        )

        ->when($request->filled('filter_tco_name'), fn ($q) =>
            $q->whereHas('currentTco.employee', fn ($e) =>
                $e->where('name_as_per_aadhaar', 'like', '%' . trim($request->filter_tco_name) . '%')
            )
        )
        ->when($request->filled('filter_alid'), function ($q) use ($request) {
    $term = '%' . trim($request->filter_alid) . '%';

    $q->where(function ($w) use ($term) {
        $w->whereRaw(
            "JSON_UNQUOTE(JSON_EXTRACT(import_data, '$.alid')) LIKE ?",
            [$term]
        )->orWhereHas('currentFos', function ($fos) use ($term) {
            $fos->where('id', 'like', $term);
        });
    });
})

->when($request->filled('filter_total_due_emi'), function ($q) use ($request) {
    $term = '%' . trim($request->filter_total_due_emi) . '%';

    $q->whereRaw(
        "JSON_UNQUOTE(JSON_EXTRACT(import_data, '$.total_due_emi')) LIKE ?",
        [$term]
    );
})

->when($request->filled('filter_cbc'), function ($q) use ($request) {
    $term = '%' . trim($request->filter_cbc) . '%';

    $q->whereRaw(
        "JSON_UNQUOTE(JSON_EXTRACT(import_data, '$.cbc')) LIKE ?",
        [$term]
    );
})

->when($request->filled('filter_lpp'), function ($q) use ($request) {
    $term = '%' . trim($request->filter_lpp) . '%';

    $q->whereRaw(
        "JSON_UNQUOTE(JSON_EXTRACT(import_data, '$.lpp')) LIKE ?",
        [$term]
    );
})

        // Existing general search
        ->when($request->filled('search'), function ($q) use ($request) {
            $term = '%' . trim($request->search) . '%';

            $q->where(fn ($w) => $w
                ->where('loan_account_no', 'like', $term)
                ->orWhere('case_no', 'like', $term)
                ->orWhere('customer_name', 'like', $term)
            );
        });
}
   
    public function list(Request $request)
    {
        $cases = $this->listQuery($request)
            ->with(['currentFos.employee.officeDetails', 'currentFos.employee.productManagers', 'currentTco.employee', 'productManager'])
            ->orderBy('case_no')
            ->paginate(25)
            ->withQueryString();

        return view('allocations.list', [
            'cases' => $cases,
            'finances' => EmployeeOfficeDetail::FINANCES,
            'products' => EmployeeOfficeDetail::PRODUCTS,
            'productManagers' => EmployeeOfficeDetail::productManagerNames(),
            'fosList' => $this->fosList(),
            'tcoList' => Employee::ofType(['TCO'])->orderBy('name_as_per_aadhaar')->get(['id', 'employee_id', 'name_as_per_aadhaar']),
        ]);
    }

    // ------------------------------------------------------------------
    // 2. Allocation Report (IR) - download by year / month
    // ------------------------------------------------------------------
    public function report(Request $request)
    {
        $filters = $this->irFilters($request);
        $loans = $this->periodQuery($request)->reorder()->distinct()->count('case_allocations.case_id');

        // One page of rows that pass the column filters. The rows are built per loan (several columns come from the FOS and
        // its mapping), so the filters are applied to the built rows, in chunks, and only the requested page is kept.
        [$cases, $rowsFor] = $this->irSource($request, false);
        $perPage = 50;
        $page = max(1, (int) $request->query('page', 1));
        $skip = ($page - 1) * $perPage;
        $matched = 0;
        $rows = [];
        $cases->chunkById(500, function ($chunk) use ($rowsFor, $filters, $skip, $perPage, $loans, &$matched, &$rows) {
            foreach ($rowsFor($chunk) as $row) {
                if (! $this->irMatches($row, $filters)) {
                    continue;
                }
                if ($matched >= $skip && count($rows) < $perPage) {
                    $rows[] = $row;
                }
                $matched++;
            }
            // without filters the total is already known, so stop once the page is full
            if (! $filters && count($rows) >= $perPage) {
                $matched = $loans;

                return false;
            }
        });

        return view('allocations.report', [
            'years' => $this->years(),
            'year' => (int) $request->input('year', now()->year),
            'month' => $request->input('month', now()->month),
            'count' => $this->periodQuery($request)->count(),
            'loans' => $loans,
            'columns' => self::IR_COLUMNS,
            'filters' => $filters,
            'picked' => (array) $request->input('fv', []),
            'texts' => (array) $request->input('f', []),
            'rows' => (new \Illuminate\Pagination\LengthAwarePaginator($rows, $matched, $perPage, $page, ['path' => $request->url(), 'query' => $request->query()])),
            'cell' => fn ($v) => $this->irCell($v),
        ]);
    }

    /** Text of a report cell as shown and as filtered. */
    private function irCell($v): string
    {
        return $v instanceof \DateTimeInterface ? $v->format('d-m-Y') : trim((string) $v);
    }

    /** Marks an empty cell in the value lists. */
    private const BLANK = '__blank__';

    /**
     * Column filters from the page: f[<column>] = text the cell contains, fv[<column>][] = values picked from the
     * column's list (exact). Returns column => ['contains' => ?string, 'in' => ?array].
     */
    private function irFilters(Request $request): array
    {
        $out = [];
        foreach ((array) $request->input('f', []) as $i => $text) {
            if (is_scalar($text) && trim((string) $text) !== '' && isset(self::IR_COLUMNS[(int) $i])) {
                $out[(int) $i]['contains'] = mb_strtolower(trim((string) $text));
            }
        }
        foreach ((array) $request->input('fv', []) as $i => $values) {
            $values = array_values(array_filter((array) $values, 'is_scalar'));
            if ($values && isset(self::IR_COLUMNS[(int) $i])) {
                $out[(int) $i]['in'] = array_map(fn ($v) => $v === self::BLANK ? '' : (string) $v, $values);
            }
        }

        return $out;
    }

    /** True when the row passes every filter (except the one on column $except, used for that column's own list). */
    private function irMatches(array $row, array $filters, ?int $except = null): bool
    {
        foreach ($filters as $i => $f) {
            if ($i === $except) {
                continue;
            }
            $cell = $this->irCell($row[$i] ?? '');
            if (isset($f['contains']) && ! str_contains(mb_strtolower($cell), $f['contains'])) {
                return false;
            }
            if (isset($f['in']) && ! in_array($cell, $f['in'], true)) {
                return false;
            }
        }

        return true;
    }

    /** Values of one column for its header list: every value in the period (other columns' filters still apply). */
    public function reportValues(Request $request)
    {
        $request->validate(['col' => ['required', 'integer', 'between:0,' . (count(self::IR_COLUMNS) - 1)], 'q' => ['nullable', 'string', 'max:100']]);
        $col = (int) $request->col;
        $filters = $this->irFilters($request);
        $q = mb_strtolower(trim((string) $request->q));
        $limit = 300;
        $values = [];

        [$cases, $rowsFor] = $this->irSource($request, false);
        $cases->chunkById(500, function ($chunk) use ($rowsFor, $filters, $col, $q, &$values) {
            foreach ($rowsFor($chunk) as $row) {
                if (! $this->irMatches($row, $filters, $col)) {
                    continue;
                }
                $v = $this->irCell($row[$col] ?? '');
                if ($q === '' || str_contains(mb_strtolower($v), $q)) {
                    $values[$v] = true;
                }
            }
        });

        $values = array_map('strval', array_keys($values));
        natcasesort($values);
        $truncated = count($values) > $limit;

        return response()->json([
            'values' => array_map(fn ($v) => ['value' => $v === '' ? self::BLANK : $v, 'label' => $v === '' ? '(Blanks)' : $v], array_slice(array_values($values), 0, $limit)),
            'truncated' => $truncated,
        ]);
    }

    public function reportDownload(Request $request)
    {
        $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'], 'month' => ['nullable', 'integer', 'between:1,12'],
            'layout' => ['nullable', 'in:ir,history'], 'format' => ['nullable', 'in:xlsx,csv,pdf'],
        ]);

        if ($request->input('layout', 'ir') === 'ir') {
            return $this->irDownload($request);
        }

        $query = $this->periodQuery($request)->with(['case.branch', 'case.productManager', 'employee.officeDetails', 'employee.productManagers', 'allocator']);

        return $this->csv('allocation_report_' . $this->periodLabel($request) . '.csv', [
            'Allocated On', 'Finance', 'Product', 'Bucket', 'Loan No', 'Case No', 'Customer', 'Branch', 'DPD',
            'Total Due Amount', 'Role', 'Employee ID', 'Employee Name', 'Product Manager', 'Manager', 'Status', 'Released On', 'Allocated By', 'Remarks',
        ], $query, fn (CaseAllocation $a) => [
            $a->allocated_at?->format('Y-m-d H:i'), $a->case?->finance_name, $a->case?->product, $a->case?->bucket,
            $a->case?->loan_account_no, $a->case?->case_no, $a->case?->customer_name, $a->case?->branch?->name, $a->case?->dpd,
            $a->case?->outstanding_amount, $a->role_type, $a->employee?->employee_id, $a->employee?->name_as_per_aadhaar,
            $a->employee?->productManagerFor($a->case?->product) ?: $a->case?->productManager?->name_as_per_aadhaar, $a->employee?->mappingFor($a->case?->product, 'manager_name'),
            $a->released_at ? 'Released' : 'Active', $a->released_at?->format('Y-m-d H:i'),
            $a->allocator?->name, $a->remarks,
        ]);
    }

    // ------------------------------------------------------------------
    // Allocation Report (IR): one row per loan allocated in the period, in the allocation-file layout
    // ------------------------------------------------------------------
    /** The allocation file layout: the Allocation Report (IR) download and the Allocation Data Upload template use the same columns. */
    public const IR_COLUMNS = [
        'Loan No', 'Customer Name', 'Emi Amount', 'Total Due Emi', 'Cbc', 'Lpp', 'Total Due Amount', 'Pos', 'Finance',
        'Product', 'Bkt', 'Branch', 'Allocation', 'Case Status', 'Fos Name', 'Agency Name', 'Agency Id', 'Agency Branch',
        'TL Name', 'Product Manager', 'Manager Name', 'Tele Caller', 'Office Address', 'Disbursal Date', 'Foreclosure Amount',
        'No Of Bounces', 'Dpd', 'Current Dpd', 'Tenure', 'Chq No', 'Mad Amt', 'Lbkt Amt', 'Rollback Amt', 'Case Type',
    ];

    /** The loans allocated in the period and the closure that turns a chunk of them into report rows. */
    private function irSource(Request $request, bool $fosOnly): array
    {
        // Monthly Allocation is the same file, limited to FOS allocations (optionally one FOS)
        $periodQuery = fn () => $this->periodQuery($request)
            ->when($fosOnly, fn ($q) => $q->where('case_allocations.role_type', 'FOS'))
            ->when($fosOnly && $request->filled('fos_employee_id'), fn ($q) => $q->where('case_allocations.employee_id', $request->fos_employee_id));

        $caseIds = $periodQuery()->reorder()->select('case_allocations.case_id')->distinct();
        $cases = CollectionCase::withTrashed()->whereIn('id', $caseIds)
            ->with(['branch', 'agency', 'teamLeader', 'productManager', 'currentFos.employee.officeDetails', 'currentFos.employee.productManagers', 'currentTco.employee']);

        $format = $this->allocationFileRow();

        $rowsFor = function ($chunk) use ($periodQuery, $format) {
            // the FOS / TCO each loan was allocated to in this period (latest one), else the current one
            $last = [];
            $employees = collect();
            $allocs = $periodQuery()->reorder()->whereIn('case_allocations.case_id', $chunk->pluck('id'))
                ->orderBy('case_allocations.allocated_at')->orderBy('case_allocations.id')->get(['case_allocations.case_id', 'case_allocations.role_type', 'case_allocations.employee_id']);
            foreach ($allocs as $a) {
                $last[$a->case_id][$a->role_type] = $a->employee_id;
            }
            if ($allocs->isNotEmpty()) {
                $employees = Employee::withTrashed()->with(['officeDetails', 'productManagers'])->whereIn('id', $allocs->pluck('employee_id')->unique())->get()->keyBy('id');
            }

            $rows = [];
            foreach ($chunk as $c) {
                $fos = $employees[$last[$c->id]['FOS'] ?? 0] ?? $c->currentFos?->employee;
                $tco = $employees[$last[$c->id]['TCO'] ?? 0] ?? $c->currentTco?->employee;
                $rows[] = $format($c, $fos, $tco);
            }

            return $rows;
        };

        return [$cases, $rowsFor];
    }

    private function irDownload(Request $request, bool $fosOnly = false)
    {
        $xlsx = $request->input('format', 'xlsx') === 'xlsx';
        $name = ($fosOnly ? 'Monthly_Allocation_' : 'Allocation_Report_IR_') . $this->periodLabel($request);
        $filters = $this->irFilters($request); // the column filters chosen on the page also apply to the file
        [$cases, $rowsFor] = $this->irSource($request, $fosOnly);

        if ($request->input('format') === 'pdf') {
            return $this->irPdf($name, $cases, $rowsFor, $filters);
        }

        return $this->deliver($name, $fosOnly ? 'monthly-allocation' : 'allocation-report-ir', self::IR_COLUMNS, function (\Closure $push) use ($cases, $rowsFor, $filters) {
            $cases->chunkById(500, function ($chunk) use ($push, $rowsFor, $filters) {
                foreach ($rowsFor($chunk) as $row) {
                    if ($this->irMatches($row, $filters)) {
                        $push($row);
                    }
                }
            });
        }, $xlsx);
    }

    /** Largest IR report sent as PDF: the file is built in memory and longer ones run to hundreds of pages. */
    private const PDF_MAX_ROWS = 3000;

    /** The IR report as PDF: every column of the Excel file, continued across pages. */
    private function irPdf(string $name, $cases, \Closure $rowsFor, array $filters)
    {
        $pdf = new SimplePdf(str_replace('_', ' ', $name), array_merge(['#'], self::IR_COLUMNS), 3); // #, Loan No, Customer Name repeat
        $count = 0;
        $cases->chunkById(500, function ($chunk) use ($pdf, $rowsFor, $filters, &$count) {
            foreach ($rowsFor($chunk) as $row) {
                if (! $this->irMatches($row, $filters)) {
                    continue;
                }
                if (++$count > self::PDF_MAX_ROWS) {
                    return false;
                }
                $pdf->addRow(array_merge([$count], array_map(fn ($v) => $this->irCell($v), $row)));
            }
        });

        if ($count > self::PDF_MAX_ROWS) {
            return back()->withErrors(['format' => 'PDF is limited to ' . number_format(self::PDF_MAX_ROWS) . ' rows. Choose a month or filter a column, or download Excel.']);
        }

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $name . '.pdf"',
        ]);
    }

    /** One row of the allocation file layout (the 34 columns of IR_COLUMNS) for a loan, given its FOS and TCO. */
    private function allocationFileRow(): \Closure
    {
        // "1057  NAME": employee code, two spaces, name; a plain name from the FOS mapping is given its code when it matches one employee
        $codeByName = [];
        foreach (Employee::withTrashed()->get(['employee_id', 'name_as_per_aadhaar']) as $e) {
            $k = strtoupper(trim($e->name_as_per_aadhaar));
            $codeByName[$k] = array_key_exists($k, $codeByName) ? false : $e->employee_id; // false = ambiguous
        }
        $coded = fn (?Employee $e) => $e ? trim(($e->employee_id ? $e->employee_id . '  ' : '') . $e->name_as_per_aadhaar) : null;
        $codedName = function (?string $n) use ($codeByName) {
            $n = trim((string) $n);
            if ($n === '' || preg_match('/^\d+\s/', $n)) {
                return $n === '' ? null : $n;
            }
            $code = $codeByName[strtoupper($n)] ?? null;

            return $code ? $code . '  ' . $n : $n;
        };
        $num = fn ($v) => ($v === null || $v === '') ? null : (is_numeric($v) ? $v + 0 : $v);
        $date = function ($v) {
            $v = trim((string) $v);
            if ($v === '') {
                return null;
            }
            if (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) { // Excel serial date saved by the upload
                return Carbon::create(1899, 12, 30)->addDays((int) $v);
            }
            foreach (['d-m-Y', 'd/m/Y', 'Y-m-d', 'd-M-Y', 'd-m-y'] as $f) {
                try {
                    $d = Carbon::createFromFormat($f, $v);
                    if ($d && $d->format($f) === $v) {
                        return $d->startOfDay();
                    }
                } catch (\Throwable) {
                }
            }

            return $v;
        };
        $bucket = fn ($b) => match (true) {
            $b === null || $b === '' => null,
            $b === CollectionCase::WRITE_OFF => 'WOFF',
            (string) $b === '0', $b === CollectionCase::BKT_X => 'BKT-X',
            $b === CollectionCase::MATURE => 'MATURE',
            is_numeric($b) => 'BKT-' . (int) $b,
            default => (string) $b,
        };

        return function (CollectionCase $c, ?Employee $fos, ?Employee $tco) use ($coded, $codedName, $num, $date, $bucket) {
            $office = $fos?->officeDetails;

            return [
                (string) ($c->loan_account_no ?: $c->case_no), $c->customer_name, $num($c->emi_amount), $num($c->extra('total_due_emi')),
                $num($c->extra('cbc')), $num($c->extra('lpp')), $num($c->outstanding_amount), $num($c->pos_amount), $c->finance_name,
                $c->product, $bucket($c->bucket), $c->branch?->name, $c->extra('allocation') ?: 'ALLOCATED',
                $c->source_case_status ?: (CollectionCase::STATUSES[$c->status] ?? $c->status),
                $coded($fos), $c->agency?->name, $c->agency?->code, $c->extra('agency_branch'),
                $coded($c->teamLeader) ?: $codedName($fos?->mappingFor($c->product, 'team_leader_name')),
                $coded($c->productManager) ?: $codedName($fos?->productManagerFor($c->product)),
                $codedName($fos?->mappingFor($c->product, 'manager_name')), $coded($tco),
                $c->extra('office_address'), $date($c->extra('disbursal_date')), $num($c->extra('foreclosure_amount')),
                $num($c->extra('no_of_bounces')), $num($c->dpd ?: null), $num($c->dpd ?: null), $num($c->extra('tenure')), $c->extra('chq_no'),
                $num($c->mad_amount), $num($c->extra('lbkt_amt')), $num($c->extra('rollback_amt')), $c->extra('case_type'),
            ];
        };
    }

    /** Send rows as an Excel (.xlsx) or CSV download. $feed receives a callable that takes one row. */
    private function deliver(string $name, string $sheet, array $headings, \Closure $feed, bool $xlsx)
    {
        if ($xlsx) {
            $book = new SimpleXlsx($sheet, $headings);
            $feed(fn (array $row) => $book->addRow($row));
            $tmp = tempnam(sys_get_temp_dir(), 'dl');
            $book->save($tmp);

            return response()->download($tmp, $name . '.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        }

        return response()->streamDownload(function () use ($headings, $feed) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headings);
            $feed(fn (array $row) => fputcsv($out, array_map(fn ($v) => $v instanceof \DateTimeInterface ? $v->format('d-m-Y') : $v, $row)));
            fclose($out);
        }, $name . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ------------------------------------------------------------------
    // Allocation List download (everything the filters match, not just the page on screen)
    // ------------------------------------------------------------------
    private const LIST_COLUMNS = [
        'Loan No', 'Customer Name', 'Case Status', 'Alid', 'FOS Name', 'Product', 'Bkt', 'Customer Resident Address', 'Emi Amount',
        'Total Due Emi', 'Cbc', 'Lpp', 'Total Due Amount', 'Pos', 'Finance', 'Product Manager', 'TCO Name',
    ];

   
public function listDownload(Request $request)
{
   $choice = in_array($request->input('dl'), [
    'list_xlsx',
    'list_csv',
    'list_pdf',
    'file_xlsx',
    'file_csv',
    'file_pdf',
], true) ? $request->input('dl') : 'list_xlsx';

    [$layout, $type] = explode('_', $choice);

    $query = $this->listQuery($request)
        ->with([
            'currentFos.employee.officeDetails',
            'currentFos.employee.productManagers',
            'currentTco.employee',
            'productManager',
            'teamLeader',
            'branch',
            'agency',
        ])
        ->orderBy('case_no')
        ->orderBy('id');

    if ($layout === 'file') {
        $format = $this->allocationFileRow();

        $row = fn (CollectionCase $c) => $format(
            $c,
            $c->currentFos?->employee,
            $c->currentTco?->employee
        );

        $headings = self::IR_COLUMNS;
    } else {
        $num = fn ($v) => ($v === null || $v === '')
            ? null
            : (is_numeric($v) ? $v + 0 : $v);

        $headings = self::LIST_COLUMNS;

        $row = fn (CollectionCase $c) => [
            (string) ($c->loan_account_no ?: $c->case_no),
            $c->customer_name,
            $c->source_case_status ?: (CollectionCase::STATUSES[$c->status] ?? $c->status),
            $c->extra('alid') ?: $c->currentFos?->id,
            $c->currentFos?->employee?->name_as_per_aadhaar,
            $c->product,
            $c->bucket,
            $c->address,
            $num($c->emi_amount),
            $num($c->extra('total_due_emi')),
            $num($c->extra('cbc')),
            $num($c->extra('lpp')),
            $num($c->outstanding_amount),
            $num($c->pos_amount),
            $c->finance_name,
            $c->currentFos?->employee?->productManagerFor($c->product)
                ?: $c->productManager?->name_as_per_aadhaar,
            $c->currentTco?->employee?->name_as_per_aadhaar,
        ];
    }

    $fileName = 'Allocation_List_' . now()->format('Ymd_His');

    // PDF download - does not require PHP ZIP extension
    if ($type === 'pdf') {
        $pdf = new SimplePdf('Allocation List', $headings);

        $query->chunk(500, function ($chunk) use ($pdf, $row) {
            foreach ($chunk as $c) {
                $pdf->addRow($row($c));
            }
        });

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '.pdf"',
        ]);
    }

    // Excel and CSV downloads
    return $this->deliver(
        $fileName,
        'allocation-list',
        $headings,
        function (\Closure $push) use ($query, $row) {
            $query->chunk(500, function ($chunk) use ($push, $row) {
                foreach ($chunk as $c) {
                    $push($row($c));
                }
            });
        },
        $type === 'xlsx'
    );
}
 

    // ------------------------------------------------------------------
    // 3. Allocation Delete - search a FOS, list his cases, remove them
    // ------------------------------------------------------------------
    public function deleteIndex(Request $request)
    {
        $fos = null;
        $cases = null;
        $term = trim((string) $request->input('fos_name'));

        $matches = collect();
        if ($request->filled('fos_employee_id')) {
            $fos = Employee::ofType(['FOS'])->find($request->fos_employee_id);
        } elseif ($term !== '') {
            $matches = Employee::ofType(['FOS'])
                ->where(fn ($q) => $q->where('name_as_per_aadhaar', 'like', "%{$term}%")->orWhere('employee_id', 'like', "%{$term}%"))
                ->orderBy('name_as_per_aadhaar')->limit(30)->get(['id', 'employee_id', 'name_as_per_aadhaar']);
            if ($matches->count() === 1) {
                $fos = $matches->first();
            }
        }

        if ($fos) {
            $cases = CollectionCase::query()
                ->visibleTo($request->user())
                ->active()
                ->whereHas('currentFos', fn ($a) => $a->where('employee_id', $fos->id))
                ->with(['currentFos'])
                ->orderBy('case_no')
                ->paginate(100)
                ->withQueryString();
        }

        return view('allocations.delete', ['fos' => $fos, 'cases' => $cases, 'matches' => $matches, 'term' => $term]);
    }

    /** Remove (release) the FOS from the selected cases. History stays in case_allocations. */
    public function deleteRemove(Request $request)
    {
        $data = $request->validate([
            'fos_employee_id' => ['required', 'exists:employees,id'],
            'case_ids' => ['required', 'array', 'min:1'],
            'case_ids.*' => ['integer'],
        ], ['case_ids.required' => 'Select at least one case to remove.']);

        $caseIds = CollectionCase::visibleTo($request->user())->whereIn('id', $data['case_ids'])->pluck('id');

        $removed = CaseAllocation::whereIn('case_id', $caseIds)
            ->where('employee_id', $data['fos_employee_id'])
            ->where('role_type', 'FOS')
            ->whereNull('released_at')
            ->update(['released_at' => now()]);

        return redirect()->route('allocations.delete', ['fos_employee_id' => $data['fos_employee_id']])
            ->with('success', "{$removed} case(s) removed from the FOS.");
    }

    // ------------------------------------------------------------------
    // 4. TCO Reallocation (same format as FOS Reallocation)
    // ------------------------------------------------------------------
    public function tcoReallocation(Request $request)
    {
        $loanNos = collect(preg_split('/[\s,;]+/', (string) $request->input('loan_no'), -1, PREG_SPLIT_NO_EMPTY))
            ->map(fn ($v) => trim($v))->unique()->take(2000)->values();

        $query = CollectionCase::query()
            ->visibleTo($request->user())
            ->active()
            ->whereHas('currentTco')
            ->with(['currentFos.employee', 'currentTco.employee'])
            ->when($request->filled('finance_name'), fn ($q) => $q->where('finance_name', $request->finance_name))
            ->when($request->filled('product'), fn ($q) => $q->where('product', $request->product))
            ->when($request->filled('tco_employee_id'), fn ($q) => $q->whereHas(
                'currentTco', fn ($a) => $a->where('employee_id', $request->tco_employee_id)))
            ->when($loanNos->count() > 1, fn ($q) => $q->where(fn ($w) => $w->whereIn('loan_account_no', $loanNos)->orWhereIn('case_no', $loanNos)))
            ->when($loanNos->count() === 1, function ($q) use ($loanNos) {
                $term = '%' . $loanNos->first() . '%';
                $q->where(fn ($w) => $w->where('loan_account_no', 'like', $term)->orWhere('case_no', 'like', $term));
            })
            ->orderBy('case_no');

        $notFound = [];
        if ($loanNos->count() > 1) {
            $found = (clone $query)->get(['loan_account_no', 'case_no'])
                ->flatMap(fn ($c) => [strtoupper((string) $c->loan_account_no), strtoupper((string) $c->case_no)])->all();
            $notFound = $loanNos->reject(fn ($n) => in_array(strtoupper($n), $found, true))->values()->all();
        }

        return view('allocations.tco-reallocation', [
            'cases' => $query->paginate($loanNos->count() > 1 ? 500 : 25)->withQueryString(),
            'notFound' => $notFound,
            'loanCount' => $loanNos->count(),
            'finances' => EmployeeOfficeDetail::FINANCES,
            'products' => EmployeeOfficeDetail::PRODUCTS,
            'tcoList' => Employee::ofType(['TCO'])->orderBy('name_as_per_aadhaar')->get(['id', 'employee_id', 'name_as_per_aadhaar']),
        ]);
    }

    public function tcoReallocate(Request $request)
    {
        $data = $request->validate([
            'case_ids' => ['required', 'array', 'min:1'],
            'case_ids.*' => ['integer', 'exists:collection_cases,id'],
            'tco_employee_id' => ['required', 'exists:employees,id'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ], ['tco_employee_id.required' => 'Choose the TCO to reallocate to.']);

        $tco = Employee::ofType(['TCO'])->find($data['tco_employee_id']);
        if (! $tco) {
            return back()->withErrors(['tco_employee_id' => 'The selected employee is not an active TCO.'])->withInput();
        }

        $caseIds = CollectionCase::visibleTo($request->user())->active()->whereIn('id', $data['case_ids'])->pluck('id');
        if ($caseIds->isEmpty()) {
            return back()->withErrors(['case_ids' => 'None of the selected cases can be reallocated.']);
        }

        $moved = 0;
        DB::transaction(function () use ($caseIds, $tco, $data, $request, &$moved) {
            foreach ($caseIds as $caseId) {
                $current = CaseAllocation::where('case_id', $caseId)->where('role_type', 'TCO')->whereNull('released_at');
                if ((clone $current)->where('employee_id', $tco->id)->exists()) {
                    continue;
                }
                $current->update(['released_at' => now()]);
                CaseAllocation::create([
                    'case_id' => $caseId, 'employee_id' => $tco->id, 'role_type' => 'TCO',
                    'allocated_by' => $request->user()->id, 'allocated_at' => now(),
                    'remarks' => $data['remarks'] ?? 'TCO reallocation',
                ]);
                $moved++;
            }
        });

        return back()->with('success', $moved === 0
            ? 'No change – the case(s) were already with ' . $tco->name_as_per_aadhaar . '.'
            : "{$moved} case(s) reallocated to {$tco->name_as_per_aadhaar}.");
    }

    // ------------------------------------------------------------------
    // 5. Monthly Allocation - year, month, FOS (downloadable)
    // ------------------------------------------------------------------
    public function monthly(Request $request)
    {
        $query = $this->periodQuery($request)->where('case_allocations.role_type', 'FOS')
            ->when($request->filled('fos_employee_id'), fn ($q) => $q->where('case_allocations.employee_id', $request->fos_employee_id));

        return view('allocations.monthly', [
            'years' => $this->years(),
            'year' => (int) $request->input('year', now()->year),
            'month' => $request->input('month', now()->month),
            'fosList' => $this->fosList(),
            'count' => (clone $query)->count(),
            'summary' => (clone $query)->join('collection_cases', 'collection_cases.id', '=', 'case_allocations.case_id')
                ->join('employees', 'employees.id', '=', 'case_allocations.employee_id')
                ->selectRaw('employees.name_as_per_aadhaar as fos_name, employees.employee_id as fos_code, COUNT(*) as cases_count, SUM(collection_cases.outstanding_amount) as outstanding')
                ->groupBy('employees.id', 'employees.name_as_per_aadhaar', 'employees.employee_id')
                ->orderBy('employees.name_as_per_aadhaar')->get(),
        ]);
    }

    /** Same layout as the Allocation Report (IR): one row per loan allocated to FOS in the month. */
    public function monthlyDownload(Request $request)
    {
        $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'between:1,12'],
            'fos_employee_id' => ['nullable', 'exists:employees,id'],
            'format' => ['nullable', 'in:xlsx,csv'],
        ]);

        return $this->irDownload($request, true);
    }

    // ------------------------------------------------------------------
    // 6. Allocation Download - Primary report / CC report
    // ------------------------------------------------------------------
    /** Product values that make up the CC (credit card) report; everything else is the Primary report. */
    private const CC_PRODUCTS = ['CC', 'WOFF-CC'];

    /** Tele callers get a simpler download page (Finance / Product / Bkt) covering all their products. */
    private function isTcoOnly(Request $request): bool
    {
        $u = $request->user();

        return $u->hasRole('TCO') && ! $u->hasAnyRole(['Super Admin', 'Manager', 'HR Executive', 'TCO Manager']);
    }

    private function downloadQuery(Request $request)
    {
        $tco = $this->isTcoOnly($request);
        $cc = ! $tco && $request->input('report_type', 'primary') === 'cc';

        return CollectionCase::query()
            ->visibleTo($request->user())
            ->active()
            ->whereHas('currentAllocations')
            ->when($cc, fn ($q) => $q->whereIn('product', self::CC_PRODUCTS))
            ->when(! $cc && ! $tco, fn ($q) => $q->where(fn ($w) => $w->whereNull('product')->orWhereNotIn('product', self::CC_PRODUCTS)))
            ->when($request->filled('finance_name'), fn ($q) => $q->where('finance_name', $request->finance_name))
            ->when($request->filled('bucket'), fn ($q) => $q->where('bucket', $request->bucket))
            ->when($request->filled('product'), fn ($q) => $q->where('product', $request->product))
            ->when($request->filled('product_manager'), fn ($q) => $q->where(fn ($w) => $w
                ->handledByProductManager($request->product_manager)
                ->orWhereHas('productManager', fn ($o) => $o->where('name_as_per_aadhaar', $request->product_manager))))
            ->orderBy('case_no');
    }

    public function download(Request $request)
    {
        return view('allocations.download', [
            'finances' => EmployeeOfficeDetail::FINANCES,
            'products' => EmployeeOfficeDetail::PRODUCTS,
            'tcoOnly' => $this->isTcoOnly($request),
            'productManagers' => EmployeeOfficeDetail::productManagerNames(),
            'count' => $this->downloadQuery($request)->count(),
        ]);
    }

    public function downloadFile(Request $request): StreamedResponse
    {
        $request->validate(['report_type' => [$this->isTcoOnly($request) ? 'nullable' : 'required', 'in:primary,cc']]);

        $query = $this->downloadQuery($request)->with(['currentFos.employee.officeDetails', 'currentFos.employee.productManagers', 'currentTco.employee', 'productManager']);

        return $this->csv(($this->isTcoOnly($request) ? 'tco_allocation' : $request->report_type . '_report') . '_' . now()->format('Ymd_His') . '.csv', [
            'Loan No', 'Customer Name', 'Case Status', 'Alid', 'FOS Name', 'Product', 'Bkt', 'Customer Resident Address', 'Emi Amount',
            'Total Due Emi', 'Cbc', 'Lpp', 'Total Due Amount', 'Pos', 'Finance', 'Product Manager', 'TCO Name',
        ], $query, fn (CollectionCase $c) => [
            $c->loan_account_no ?: $c->case_no, $c->customer_name,
            $c->source_case_status ?: (CollectionCase::STATUSES[$c->status] ?? $c->status),
            $c->extra('alid') ?: $c->currentFos?->id, $c->currentFos?->employee?->name_as_per_aadhaar, $c->product, $c->bucket, $c->address,
            $c->emi_amount, $c->extra('total_due_emi'), $c->extra('cbc'), $c->extra('lpp'), $c->outstanding_amount, $c->pos_amount,
            $c->finance_name, $c->currentFos?->employee?->productManagerFor($c->product) ?: $c->productManager?->name_as_per_aadhaar, $c->currentTco?->employee?->name_as_per_aadhaar,
        ]);
    }

    // ------------------------------------------------------------------
    // helpers
    // ------------------------------------------------------------------
    /** Allocations made in the chosen year (and month, when given), limited to cases this user may see. */
    private function periodQuery(Request $request)
    {
        $year = (int) $request->input('year', now()->year);

        return CaseAllocation::query()
            ->whereIn('case_allocations.case_id', CollectionCase::withTrashed()->visibleTo($request->user())->select('id'))
            ->whereYear('case_allocations.allocated_at', $year)
            ->when($request->filled('month'), fn ($q) => $q->whereMonth('case_allocations.allocated_at', (int) $request->month))
            ->orderBy('case_allocations.allocated_at')->orderBy('case_allocations.id');
    }

    private function periodLabel(Request $request): string
    {
        return (int) $request->input('year', now()->year) . ($request->filled('month') ? '_' . str_pad((string) (int) $request->month, 2, '0', STR_PAD_LEFT) : '');
    }

    /** Stream a UTF-8 (BOM) CSV so Excel opens it directly. */
    private function csv(string $name, array $headings, \Illuminate\Database\Eloquent\Builder $query, \Closure $row): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $query, $row) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headings);
            $query->chunk(500, function ($rows) use ($out, $row) {
                foreach ($rows as $r) {
                    fputcsv($out, $row($r));
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
    
}