<?php

namespace App\Http\Controllers;

use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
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
            new Middleware('permission:allocations.view', only: ['list', 'report', 'reportDownload', 'monthly', 'monthlyDownload', 'download', 'downloadFile']),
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
    public function list(Request $request)
    {
        $mapping = in_array($request->input('mapping'), ['unallocated', 'no_fos', 'no_tco', 'all'], true) ? $request->input('mapping') : 'allocated';

        $cases = CollectionCase::query()
            ->visibleTo($request->user())
            ->active()
            ->with(['currentFos.employee.officeDetails', 'currentTco.employee', 'productManager'])
            ->when($mapping === 'unallocated', fn ($q) => $q->unallocated())                     // no FOS and no TCO
            ->when($mapping === 'no_fos', fn ($q) => $q->whereDoesntHave('currentFos'))          // no FOS (may have TCO)
            ->when($mapping === 'no_tco', fn ($q) => $q->whereDoesntHave('currentTco'))          // no TCO (may have FOS)
            ->when($mapping === 'allocated', fn ($q) => $q->whereHas('currentAllocations'))      // allocated to someone
            ->when($request->filled('finance_name'), fn ($q) => $q->where('finance_name', $request->finance_name))
            ->when($request->filled('product'), fn ($q) => $q->where('product', $request->product))
            ->when($request->filled('bucket'), fn ($q) => $q->where('bucket', $request->bucket))
            ->when($request->filled('product_manager'), fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('currentFos.employee.officeDetails', fn ($o) => $o->where('product_manager_name', $request->product_manager))
                ->orWhereHas('productManager', fn ($o) => $o->where('name_as_per_aadhaar', $request->product_manager))))
            ->when($request->filled('fos_employee_id'), fn ($q) => $q->whereHas('currentFos', fn ($a) => $a->where('employee_id', $request->fos_employee_id)))
            ->when($request->filled('tco_employee_id'), fn ($q) => $q->whereHas('currentTco', fn ($a) => $a->where('employee_id', $request->tco_employee_id)))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->search) . '%';
                $q->where(fn ($w) => $w->where('loan_account_no', 'like', $term)
                    ->orWhere('case_no', 'like', $term)
                    ->orWhere('customer_name', 'like', $term));
            })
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
        return view('allocations.report', [
            'years' => $this->years(),
            'year' => (int) $request->input('year', now()->year),
            'month' => $request->input('month', now()->month),
            'count' => $this->periodQuery($request)->count(),
        ]);
    }

    public function reportDownload(Request $request): StreamedResponse
    {
        $request->validate(['year' => ['required', 'integer', 'min:2000', 'max:2100'], 'month' => ['nullable', 'integer', 'between:1,12']]);

        $query = $this->periodQuery($request)->with(['case.branch', 'case.productManager', 'employee.officeDetails', 'allocator']);

        return $this->csv('allocation_report_' . $this->periodLabel($request) . '.csv', [
            'Allocated On', 'Finance', 'Product', 'Bucket', 'Loan No', 'Case No', 'Customer', 'Branch', 'DPD',
            'Total Due Amount', 'Role', 'Employee ID', 'Employee Name', 'Product Manager', 'Manager', 'Status', 'Released On', 'Allocated By', 'Remarks',
        ], $query, fn (CaseAllocation $a) => [
            $a->allocated_at?->format('Y-m-d H:i'), $a->case?->finance_name, $a->case?->product, $a->case?->bucket,
            $a->case?->loan_account_no, $a->case?->case_no, $a->case?->customer_name, $a->case?->branch?->name, $a->case?->dpd,
            $a->case?->outstanding_amount, $a->role_type, $a->employee?->employee_id, $a->employee?->name_as_per_aadhaar,
            $a->employee?->officeDetails?->product_manager_name ?: $a->case?->productManager?->name_as_per_aadhaar, $a->employee?->officeDetails?->manager_name,
            $a->released_at ? 'Released' : 'Active', $a->released_at?->format('Y-m-d H:i'),
            $a->allocator?->name, $a->remarks,
        ]);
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

    public function monthlyDownload(Request $request): StreamedResponse
    {
        $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'between:1,12'],
            'fos_employee_id' => ['nullable', 'exists:employees,id'],
        ]);

        $query = $this->periodQuery($request)->where('case_allocations.role_type', 'FOS')
            ->when($request->filled('fos_employee_id'), fn ($q) => $q->where('case_allocations.employee_id', $request->fos_employee_id))
            ->with(['case.branch', 'employee']);

        return $this->csv('monthly_allocation_' . $this->periodLabel($request) . '.csv', [
            'Year', 'Month', 'FOS ID', 'FOS Name', 'Finance', 'Product', 'Bucket', 'Loan No', 'Customer', 'DPD', 'Total Due Amount', 'Allocated On', 'Status',
        ], $query, fn (CaseAllocation $a) => [
            $a->allocated_at?->year, $a->allocated_at?->format('F'), $a->employee?->employee_id, $a->employee?->name_as_per_aadhaar,
            $a->case?->finance_name, $a->case?->product, $a->case?->bucket, $a->case?->loan_account_no ?: $a->case?->case_no,
            $a->case?->customer_name, $a->case?->dpd, $a->case?->outstanding_amount,
            $a->allocated_at?->format('Y-m-d H:i'), $a->released_at ? 'Released' : 'Active',
        ]);
    }

    // ------------------------------------------------------------------
    // 6. Allocation Download - Primary report / CC report
    // ------------------------------------------------------------------
    /** Product values that make up the CC (credit card) report; everything else is the Primary report. */
    private const CC_PRODUCTS = ['CC', 'WOFF-CC'];

    private function downloadQuery(Request $request)
    {
        $cc = $request->input('report_type', 'primary') === 'cc';

        return CollectionCase::query()
            ->visibleTo($request->user())
            ->active()
            ->whereHas('currentAllocations')
            ->when($cc, fn ($q) => $q->whereIn('product', self::CC_PRODUCTS))
            ->when(! $cc, fn ($q) => $q->where(fn ($w) => $w->whereNull('product')->orWhereNotIn('product', self::CC_PRODUCTS)))
            ->when($request->filled('finance_name'), fn ($q) => $q->where('finance_name', $request->finance_name))
            ->when($request->filled('bucket'), fn ($q) => $q->where('bucket', $request->bucket))
            ->when($request->filled('product_manager'), fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('currentFos.employee.officeDetails', fn ($o) => $o->where('product_manager_name', $request->product_manager))
                ->orWhereHas('productManager', fn ($o) => $o->where('name_as_per_aadhaar', $request->product_manager))))
            ->orderBy('case_no');
    }

    public function download(Request $request)
    {
        return view('allocations.download', [
            'finances' => EmployeeOfficeDetail::FINANCES,
            'productManagers' => EmployeeOfficeDetail::productManagerNames(),
            'count' => $this->downloadQuery($request)->count(),
        ]);
    }

    public function downloadFile(Request $request): StreamedResponse
    {
        $request->validate(['report_type' => ['required', 'in:primary,cc']]);

        $query = $this->downloadQuery($request)->with(['currentFos.employee.officeDetails', 'currentTco.employee', 'productManager']);

        return $this->csv($request->report_type . '_report_' . now()->format('Ymd_His') . '.csv', [
            'Loan No', 'Customer Name', 'Case Status', 'Alid', 'FOS Name', 'Product', 'Bkt', 'Customer Resident Address', 'Emi Amount',
            'Total Due Emi', 'Cbc', 'Lpp', 'Total Due Amount', 'Pos', 'Finance', 'Product Manager', 'TCO Name',
        ], $query, fn (CollectionCase $c) => [
            $c->loan_account_no ?: $c->case_no, $c->customer_name,
            $c->source_case_status ?: (CollectionCase::STATUSES[$c->status] ?? $c->status),
            $c->extra('alid') ?: $c->currentFos?->id, $c->currentFos?->employee?->name_as_per_aadhaar, $c->product, $c->bucket, $c->address,
            $c->emi_amount, $c->extra('total_due_emi'), $c->extra('cbc'), $c->extra('lpp'), $c->outstanding_amount, $c->pos_amount,
            $c->finance_name, $c->currentFos?->employee?->officeDetails?->product_manager_name ?: $c->productManager?->name_as_per_aadhaar, $c->currentTco?->employee?->name_as_per_aadhaar,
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
    private function csv(string $name, array $headings, $query, \Closure $row): StreamedResponse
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
