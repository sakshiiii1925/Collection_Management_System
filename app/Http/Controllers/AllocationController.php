<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class AllocationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:allocations.view', only: ['index']),
            new Middleware('permission:allocations.assign', only: ['assign', 'release']),
        ];
    }

    public function index(Request $request)
    {
        $cases = CollectionCase::query()
            ->visibleTo($request->user())
            ->active()
            ->with(['branch', 'currentFos.employee', 'currentTco.employee'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->search) . '%';
                $q->where(fn ($w) => $w->where('case_no', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('loan_account_no', 'like', $term));
            })
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))
            ->when($request->filled('bucket'), fn ($q) => $q->where('bucket', $request->bucket))
            ->when($request->filled('employee_id'), fn ($q) => $q->whereHas(
                'currentAllocations', fn ($a) => $a->where('employee_id', $request->employee_id)))
            ->when(($request->allocation ?? 'unallocated') === 'unallocated', fn ($q) => $q->unallocated())
            ->when($request->allocation === 'allocated', fn ($q) => $q->whereHas('currentAllocations'))
            ->orderByDesc('dpd')
            ->paginate(25)
            ->withQueryString();

        // Workload per field/tele caller (live allocations on active cases)
        $workload = CaseAllocation::query()
            ->whereNull('case_allocations.released_at')
            ->join('collection_cases', 'collection_cases.id', '=', 'case_allocations.case_id')
            ->whereNull('collection_cases.deleted_at')
            ->whereIn('collection_cases.status', CollectionCase::ACTIVE_STATUSES)
            ->selectRaw('case_allocations.employee_id, case_allocations.role_type, COUNT(*) as cases_count, SUM(collection_cases.outstanding_amount) as outstanding')
            ->groupBy('case_allocations.employee_id', 'case_allocations.role_type')
            ->with('employee:id,employee_id,name_as_per_aadhaar')
            ->orderByDesc('cases_count')
            ->get();

        return view('allocations.index', [
            'cases' => $cases,
            'workload' => $workload,
            'branches' => Branch::orderBy('name')->get(['id', 'name']),
            'fosList' => Employee::ofType(['FOS'])->orderBy('name_as_per_aadhaar')->get(['id', 'employee_id', 'name_as_per_aadhaar']),
            'tcoList' => Employee::ofType(['TCO'])->orderBy('name_as_per_aadhaar')->get(['id', 'employee_id', 'name_as_per_aadhaar']),
            'unallocatedCount' => CollectionCase::visibleTo($request->user())->active()->unallocated()->count(),
        ]);
    }

    /** Bulk (or single) assignment. A case holds at most one live FOS and one live TCO. */
    public function assign(Request $request)
    {
        $data = $request->validate([
            'case_ids' => ['required', 'array', 'min:1'],
            'case_ids.*' => ['integer', 'exists:collection_cases,id'],
            'fos_employee_id' => ['nullable', 'exists:employees,id'],
            'tco_employee_id' => ['nullable', 'exists:employees,id'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ], ['case_ids.required' => 'Select at least one case to allocate.']);

        if (blank($data['fos_employee_id'] ?? null) && blank($data['tco_employee_id'] ?? null)) {
            return back()->withErrors(['fos_employee_id' => 'Choose an FOS, a TCO, or both.'])->withInput();
        }

        $targets = [];
        foreach (['FOS' => 'fos_employee_id', 'TCO' => 'tco_employee_id'] as $type => $field) {
            if (blank($data[$field] ?? null)) {
                continue;
            }
            // Must be an active employee of the right type
            if (! Employee::ofType([$type])->whereKey($data[$field])->exists()) {
                return back()->withErrors([$field => "The selected employee is not an active {$type}."])->withInput();
            }
            $targets[$type] = (int) $data[$field];
        }

        // Only cases the user may see and that are still being worked
        $caseIds = CollectionCase::visibleTo($request->user())->active()
            ->whereIn('id', $data['case_ids'])->pluck('id');

        if ($caseIds->isEmpty()) {
            return back()->withErrors(['case_ids' => 'None of the selected cases can be allocated.']);
        }

        $changed = 0;
        DB::transaction(function () use ($caseIds, $targets, $data, $request, &$changed) {
            foreach ($caseIds as $caseId) {
                foreach ($targets as $type => $employeeId) {
                    $current = CaseAllocation::where('case_id', $caseId)->where('role_type', $type)->whereNull('released_at');
                    if ((clone $current)->where('employee_id', $employeeId)->exists()) {
                        continue; // already with this person
                    }
                    $current->update(['released_at' => now()]);
                    CaseAllocation::create([
                        'case_id' => $caseId,
                        'employee_id' => $employeeId,
                        'role_type' => $type,
                        'allocated_by' => $request->user()->id,
                        'allocated_at' => now(),
                        'remarks' => $data['remarks'] ?? null,
                    ]);
                    $changed++;
                }
            }
        });

        return back()->with('success', "{$changed} allocation(s) made across {$caseIds->count()} case(s).");
    }

    public function release(Request $request, CaseAllocation $allocation)
    {
        $this->authorizeCase($allocation->case);

        if ($allocation->released_at === null) {
            $allocation->update(['released_at' => now()]);
        }

        return back()->with('success', 'Case released from ' . ($allocation->employee?->name_as_per_aadhaar ?? 'employee') . '.');
    }
}
