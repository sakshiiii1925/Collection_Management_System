<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Support\SheetReader;
use Illuminate\Http\Request;

class FosMappingController extends Controller
{
    /** Headings of the mapping upload file, in order. */
    private const UPLOAD_HEADINGS = ['Aprov Emp Id', 'Product', 'Team Leader Name', 'Product Manager Name', 'Manager Name', 'Tele Caller Name', 'Finance Name'];

    /** Upload headings (as normalised by SheetReader) => column used below. The Download button's headings also work. */
    private const UPLOAD_ALIASES = [
        'aprov_emp_id' => 'fos_id',
        'team_leader_name' => 'team_leader',
        'product_manager_name' => 'product_manager',
        'manager_name' => 'manager',
        'tele_caller_name' => 'telecaller_tco',
        'finance_name' => 'finance',
    ];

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

        // The same columns as the upload file, so it can be filled in and uploaded back
        if (\App\Support\TableExport::wants($request) && $request->query('layout') === 'upload') {
            return \App\Support\TableExport::send($request, 'FOS_Mapping_Upload', self::UPLOAD_HEADINGS,
                $fos->reorder()->orderBy('employees.id'),
                fn ($e) => [
                    $e->employee_id, implode(', ', $e->product_list), $e->officeDetails?->team_leader_name,
                    $e->officeDetails?->product_manager_name, $e->officeDetails?->manager_name,
                    $e->officeDetails?->telecaller_name, $e->officeDetails?->finance_name,
                ]);
        }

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

        $office = $employee->load('officeDetails')->officeDetails;
        // the upload accepts any employee, so keep the saved name in its list
        $with = fn (array $names, ?string $current) => $current && ! in_array($current, $names, true) ? [...$names, $current] : $names;

        $products = array_map('strtoupper', $employee->product_list);
        // Payout slabs that apply to this FOS (their branch + finance, and their products); only for people who may see payouts
        $payoutRules = $request->user()->can('agency_payout.view') && $office?->branch_name && $office?->finance_name
            ? \App\Models\PayoutRule::active()
                ->where('allocation_type', 'ALLOCATED')
                ->where('branch_name', strtoupper($office->branch_name))
                ->where('finance_name', strtoupper($office->finance_name))
                ->where(fn ($q) => $q->whereNull('product')->orWhereIn('product', $products ?: ['__none__']))
                ->whereNotNull('slab_from')
                ->orderBy('product')->orderBy('bucket')->orderBy('case_status')->orderBy('slab_from')->limit(300)->get()
            : null;

        return view('fos-mapping.edit', [
            'payoutRules' => $payoutRules,
            'employee' => $employee,
            'office' => $office,
            'managers' => $with(EmployeeOfficeDetail::managerNames(), $office?->manager_name),
            'teamLeaders' => $with(EmployeeOfficeDetail::namesByType('TLD'), $office?->team_leader_name),
            'productManagers' => $with(EmployeeOfficeDetail::productManagerNames(), $office?->product_manager_name),
            'telecallers' => $with(EmployeeOfficeDetail::namesByType('TCO'), $office?->telecaller_name),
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

    /**
     * Bulk mapping from an Excel / CSV file with the same columns as the Download button.
     * Rows are matched on FOS ID. A blank cell keeps the current value. A row with any wrong value is skipped whole.
     */
    public function upload(Request $request)
    {
        abort_unless($request->user()->can('employees.edit'), 403);
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120']], [
            'file.required' => 'Choose a file to upload.',
        ]);

        try {
            $upload = $request->file('file');
            $rows = SheetReader::read($upload->getRealPath(), $upload->getClientOriginalExtension());
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }
        $rows = array_map(function (array $row) {
            $out = [];
            foreach ($row as $heading => $value) {
                $out[self::UPLOAD_ALIASES[$heading] ?? $heading] = $value;
            }

            return $out;
        }, $rows);
        if (! $rows || ! array_key_exists('fos_id', $rows[0])) {
            return back()->withErrors(['file' => 'The file needs an "Aprov Emp Id" column in the first line, followed by the data. Use the Download button to get the format.']);
        }

        // file column => [office detail field, label]
        $columns = [
            'finance' => ['finance_name', 'Finance'],
            'manager' => ['manager_name', 'Manager'],
            'team_leader' => ['team_leader_name', 'Team Leader'],
            'product_manager' => ['product_manager_name', 'Product Manager'],
            'telecaller_tco' => ['telecaller_name', 'Telecaller (TCO)'],
        ];
        if (! array_intersect(array_keys($rows[0]), [...array_keys($columns), 'product'])) {
            return back()->withErrors(['file' => 'No mapping column was found (Finance, Product, Manager, Team Leader, Product Manager, Telecaller (TCO)).']);
        }

        // Case and extra spaces do not matter; the value is saved as it is spelt in the master list
        $key = fn ($v) => mb_strtoupper(trim(preg_replace('/\s+/u', ' ', (string) $v)));
        $match = function (string $value, array $allowed) use ($key) {
            foreach ($allowed as $a) {
                if ($key($a) === $key($value)) {
                    return $a;
                }
            }

            return null;
        };
        // Excel drops leading zeros and may add ".0" to numeric IDs
        $code = function ($v) use ($key) {
            $v = (string) preg_replace('/^(\d+)\.0+$/', '$1', $key($v));

            return preg_match('/^0+\d/', $v) ? ltrim($v, '0') : $v;
        };

        $everyone = Employee::with('officeDetails')->get();
        $byCode = $everyone->keyBy(fn ($e) => $code($e->employee_id));
        $byName = $everyone->keyBy(fn ($e) => $key($e->name_as_per_aadhaar));
        // The ID cell may carry the name too ("1220  INHOUSE SATARA")
        $find = fn (string $v) => $byCode->get($code($v))
            ?? (preg_match('/^\s*(\d+)[\s\-]+\D/u', $v, $m) ? $byCode->get($code($m[1])) : null);

        // Manager, team leader, product manager and telecaller: any employee in Employee Master, written as
        // name, "1057  NAME" or just the code. Returns [name, null] or [null, reason].
        $person = function (string $value) use ($key, $code, $byCode, $byName) {
            preg_match('/^\s*(\d+)(?:\.0+)?(?:[\s\-]+(.*))?$/u', $value, $m);
            $name = trim($m ? ($m[2] ?? '') : $value);
            if ($m && ($e = $byCode->get($code($m[1])))) {
                return $name === '' || $key($name) === $key($e->name_as_per_aadhaar)
                    ? [$e->name_as_per_aadhaar, null]
                    : [null, 'ID ' . $m[1] . ' belongs to ' . $e->name_as_per_aadhaar . ' in Employee Master'];
            }
            $e = $name === '' ? null : $byName->get($key($name));

            return $e ? [$e->name_as_per_aadhaar, null] : [null, 'not in Employee Master'];
        };

        // A FOS can have several rows (one per product): collect them, then save each FOS once
        $found = [];
        $problems = [];
        foreach ($rows as $i => $row) {
            $id = $row['fos_id'] ?? '';
            $number = $i + 2;
            $line = 'Row ' . $number . ($id !== '' ? " ($id)" : '');
            $employee = $find($id);
            if (! $employee || $employee->officeDetails?->employee_type !== 'FOS') {
                $problems[] = $line . ': ' . match (true) {
                    $id === '' => 'Emp Id is blank',
                    ! $employee => 'not in Employee Master',
                    default => 'Employee Type is "' . ($employee->officeDetails?->employee_type ?: 'blank') . '", not FOS',
                };
                continue;
            }

            $values = [];
            $errors = [];
            foreach ($columns as $column => [$field, $label]) {
                $value = trim($row[$column] ?? '');
                if ($value === '') {
                    continue;
                }
                if ($field === 'finance_name') {
                    [$name, $why] = [$match($value, EmployeeOfficeDetail::FINANCES), 'not found'];
                } elseif ($key($value) === $key($employee->officeDetails->$field)) {
                    [$name, $why] = [$employee->officeDetails->$field, null];
                } else {
                    [$name, $why] = $person($value);
                }
                $name === null ? $errors[] = "$label \"$value\" $why" : $values[$field] = $name;
            }

            $products = [];
            foreach (array_filter(array_map('trim', explode(',', $row['product'] ?? '')), 'strlen') as $value) {
                $product = $match($value, EmployeeOfficeDetail::PRODUCTS);
                $product === null ? $errors[] = "Product \"$value\" not found" : $products[] = $product;
            }

            if ($errors) {
                $problems[] = $line . ': ' . implode(', ', $errors);
                continue;
            }

            $found[$employee->id] ??= ['employee' => $employee, 'values' => [], 'products' => []];
            array_push($found[$employee->id]['products'], ...$products);
            foreach ($values as $field => $name) {
                $found[$employee->id]['values'][$field][$name][] = $number;
            }
        }

        $updated = 0;
        $unchanged = 0;
        $warnings = [];
        $labels = array_column($columns, 1, 0);
        foreach ($found as ['employee' => $employee, 'values' => $values, 'products' => $products]) {
            $office = [];
            foreach ($values as $field => $names) {
                // one FOS holds one value per field: the first row wins, and the difference is reported
                $office[$field] = (string) array_key_first($names);
                if (count($names) > 1) {
                    $warnings[] = "{$employee->employee_id} {$employee->name_as_per_aadhaar}: different {$labels[$field]} on different rows ("
                        . implode(', ', array_keys($names)) . "). Saved \"{$office[$field]}\".";
                }
            }

            if ($products) {
                $employee->product = array_values(array_unique($products));
            }
            $employee->officeDetails->fill($office);
            if (! $employee->isDirty() && ! $employee->officeDetails->isDirty()) {
                $unchanged++;
                continue;
            }
            $employee->save();
            $employee->officeDetails->save();
            $updated++;
        }

        return redirect()->route('fos-mapping.index')
            ->with('success', "Mapping upload finished: $updated updated, $unchanged unchanged, " . count($problems) . ' skipped.')
            ->with('upload_problems', $problems)
            ->with('upload_warnings', $warnings);
    }

    private function ensureFos(Employee $employee): void
    {
        abort_unless($employee->officeDetails?->employee_type === 'FOS', 404);
    }
}
