<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Branch;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class BranchController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:branches.view', only: ['index']),
            new Middleware('permission:branches.create', only: ['create', 'store']),
            new Middleware('permission:branches.edit', only: ['edit', 'update']),
            new Middleware('permission:branches.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $branches = Branch::query()
            ->with(['agency', 'manager'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->search) . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term)
                    ->orWhere('city', 'like', $term));
            })
            ->when($request->filled('agency_id'), fn ($q) => $q->where('agency_id', $request->agency_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderBy('name');

        if (\App\Support\TableExport::wants($request)) {
            return \App\Support\TableExport::send($request, 'Branches',
                ['Code', 'Branch', 'Agency', 'Branch Manager', 'City', 'Status'], $branches,
                fn ($b) => [$b->code, $b->name, $b->agency?->name, $b->manager?->name_as_per_aadhaar, $b->city, ucfirst((string) $b->status)]);
        }

        $branches = $branches->paginate(15)->withQueryString();

        $agencies = Agency::orderBy('name')->get(['id', 'name']);

        return view('branches.index', compact('branches', 'agencies'));
    }

    public function create()
    {
        return view('branches.form', $this->formData(new Branch(['status' => 'active'])));
    }

    public function store(Request $request)
    {
        Branch::create($this->validated($request));

        return redirect()->route('branches.index')->with('success', 'Branch created successfully.');
    }

    public function edit(Branch $branch)
    {
        return view('branches.form', $this->formData($branch));
    }

    public function update(Request $request, Branch $branch)
    {
        $branch->update($this->validated($request, $branch));

        return redirect()->route('branches.index')->with('success', 'Branch updated successfully.');
    }

    public function destroy(Branch $branch)
    {
        $branch->delete();

        return redirect()->route('branches.index')->with('success', 'Branch deleted successfully.');
    }

    private function formData(Branch $branch): array
    {
        return [
            'branch' => $branch,
            'agencies' => Agency::where('status', 'active')->orWhere('id', $branch->agency_id)->orderBy('name')->get(['id', 'name']),
            'managers' => Employee::where('employee_status', 'active')->orderBy('name_as_per_aadhaar')
                ->get(['id', 'employee_id', 'name_as_per_aadhaar']),
        ];
    }

    private function validated(Request $request, ?Branch $branch = null): array
    {
        // Normalise the code first so the duplicate check sees the stored form
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'agency_id' => ['required', 'exists:agencies,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30', Rule::unique('branches', 'code')->ignore($branch?->id)],
            'branch_manager_id' => ['nullable', 'exists:employees,id'],
            'mobile' => ['nullable', 'digits:10'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'digits:6'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        return $data;
    }
}
