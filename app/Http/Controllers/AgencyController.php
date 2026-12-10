<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class AgencyController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:agencies.view', only: ['index']),
            new Middleware('permission:agencies.create', only: ['create', 'store']),
            new Middleware('permission:agencies.edit', only: ['edit', 'update']),
            new Middleware('permission:agencies.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $agencies = Agency::query()
            ->withCount('branches')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->search) . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)
                    ->orWhere('code', 'like', $term)
                    ->orWhere('owner_name', 'like', $term)
                    ->orWhere('city', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderBy('name');

        if (\App\Support\TableExport::wants($request)) {
            return \App\Support\TableExport::send($request, 'Agencies',
                ['Code', 'Agency', 'Owner', 'Mobile', 'City', 'Branches', 'Status'], $agencies,
                fn ($a) => [$a->code, $a->name, $a->owner_name, $a->mobile, $a->city, (int) $a->branches_count, ucfirst((string) $a->status)]);
        }

        $agencies = $agencies->paginate(15)->withQueryString();

        return view('agencies.index', compact('agencies'));
    }

    public function create()
    {
        return view('agencies.form', ['agency' => new Agency(['status' => 'active'])]);
    }

    public function store(Request $request)
    {
        Agency::create($this->validated($request));

        return redirect()->route('agencies.index')->with('success', 'Agency created successfully.');
    }

    public function edit(Agency $agency)
    {
        return view('agencies.form', compact('agency'));
    }

    public function update(Request $request, Agency $agency)
    {
        $agency->update($this->validated($request, $agency));

        return redirect()->route('agencies.index')->with('success', 'Agency updated successfully.');
    }

    public function destroy(Agency $agency)
    {
        if ($agency->branches()->exists()) {
            return back()->withErrors(['agency' => 'This agency still has branches. Remove or move its branches first.']);
        }

        $agency->delete();

        return redirect()->route('agencies.index')->with('success', 'Agency deleted successfully.');
    }

    private function validated(Request $request, ?Agency $agency = null): array
    {
        // Normalise the code first so the duplicate check sees the stored form
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'code' => ['required', 'string', 'max:30', Rule::unique('agencies', 'code')->ignore($agency?->id)],
            'owner_name' => ['nullable', 'string', 'max:150'],
            'mobile' => ['nullable', 'digits:10'],
            'email' => ['nullable', 'email', 'max:150'],
            'gst_number' => ['nullable', 'string', 'max:20'],
            'pan_number' => ['nullable', 'string', 'max:15'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'digits:6'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        return $data;
    }
}
