<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use Illuminate\Http\Request;

class FosMappingController extends Controller
{
    /** List of FOS with their assigned finance, product, manager, team leader, product manager and telecaller. */
    public function index(Request $request)
    {
        abort_unless($request->user()->can('fos.view'), 403);

        $fos = Employee::query()
            ->with('officeDetails')
            ->whereHas('officeDetails', function ($q) use ($request) {
                $q->where('employee_type', 'FOS')
                    ->when($request->filled('branch_name'), fn ($w) => $w->where('branch_name', $request->branch_name))
                    ->when($request->filled('finance_name'), fn ($w) => $w->where('finance_name', $request->finance_name))
                    ->when($request->filled('manager_name'), fn ($w) => $w->where('manager_name', $request->manager_name))
                    ->when($request->filled('telecaller_name'), fn ($w) => $w->where('telecaller_name', $request->telecaller_name))
                    ->when($request->filled('product_manager_name'), fn ($w) => $w->where('product_manager_name', $request->product_manager_name));
            })
            ->when($request->filled('product'), fn ($q) => $q->handlesProduct($request->product))
            ->when($request->filled('search'), function ($q) use ($request) {
                $t = '%' . trim($request->search) . '%';
                $q->where(fn ($w) => $w->where('name_as_per_aadhaar', 'like', $t)->orWhere('employee_id', 'like', $t));
            })
            ->orderBy('name_as_per_aadhaar');

        if (\App\Support\TableExport::wants($request)) {
            return \App\Support\TableExport::send($request, 'FOS_Mapping',
                ['FOS ID', 'FOS', 'Branch', 'Area', 'Finance', 'Product', 'Manager', 'Team Leader', 'Product Manager', 'Telecaller (TCO)'],
                $fos->reorder()->orderBy('employees.id'),
                fn ($e) => [
                    $e->employee_id, $e->name_as_per_aadhaar, $e->officeDetails?->branch_name, $e->officeDetails?->area_name,
                    $e->officeDetails?->finance_name, implode(', ', $e->product_list), $e->officeDetails?->manager_name,
                    $e->officeDetails?->team_leader_name, $e->officeDetails?->product_manager_name, $e->officeDetails?->telecaller_name,
                ]);
        }

        $fos = $fos->paginate(20)->withQueryString();

        $distinct = fn (string $col) => EmployeeOfficeDetail::where('employee_type', 'FOS')
            ->whereNotNull($col)->where($col, '!=', '')->distinct()->orderBy($col)->pluck($col);

        $total = Employee::whereHas('officeDetails', fn ($q) => $q->where('employee_type', 'FOS'))->count();
        $unmapped = Employee::whereHas('officeDetails', fn ($q) => $q->where('employee_type', 'FOS')
            ->where(fn ($w) => $w->whereNull('manager_name')->orWhereNull('telecaller_name')->orWhereNull('product_manager_name')
                ->orWhere('manager_name', '')->orWhere('telecaller_name', '')->orWhere('product_manager_name', '')))->count();

        return view('fos-mapping.index', [
            'fos' => $fos,
            'total' => $total,
            'unmapped' => $unmapped,
            'branches' => EmployeeOfficeDetail::BRANCHES,
            'finances' => EmployeeOfficeDetail::FINANCES,
            'products' => EmployeeOfficeDetail::PRODUCTS,
            'managers' => $distinct('manager_name'),
            'telecallers' => $distinct('telecaller_name'),
            'productManagers' => $distinct('product_manager_name'),
        ]);
    }

    /** Edit the mapping of one FOS (a sub-part of Employee Master). */
    public function edit(Request $request, Employee $employee)
    {
        abort_unless($request->user()->can('employees.edit'), 403);
        $this->ensureFos($employee);

        return view('fos-mapping.edit', [
            'employee' => $employee->load('officeDetails'),
            'office' => $employee->officeDetails,
            'managers' => EmployeeOfficeDetail::managerNames(),
            'teamLeaders' => EmployeeOfficeDetail::namesByType('TLD'),
            'productManagers' => EmployeeOfficeDetail::productManagerNames(),
            'telecallers' => EmployeeOfficeDetail::namesByType('TCO'),
        ]);
    }

    public function update(Request $request, Employee $employee)
    {
        abort_unless($request->user()->can('employees.edit'), 403);
        $this->ensureFos($employee);

        $data = $request->validate([
            'finance_name' => ['nullable', 'in:' . implode(',', EmployeeOfficeDetail::FINANCES)],
            'manager_name' => ['nullable', 'string', 'max:150'],
            'team_leader_name' => ['nullable', 'string', 'max:150'],
            'product_manager_name' => ['nullable', 'string', 'max:150'],
            'telecaller_name' => ['nullable', 'string', 'max:150'],
            'product' => ['nullable', 'array'],
            'product.*' => ['string', 'in:' . implode(',', EmployeeOfficeDetail::PRODUCTS)],
        ]);

        $employee->update(['product' => $data['product'] ?? null]);
        unset($data['product']);
        $employee->officeDetails()->update(array_map(fn ($v) => $v === '' ? null : $v, $data));

        return redirect()->route('fos-mapping.index')->with('success', 'FOS mapping updated for ' . $employee->name_as_per_aadhaar . '.');
    }

    private function ensureFos(Employee $employee): void
    {
        abort_unless($employee->officeDetails?->employee_type === 'FOS', 404);
    }
}
