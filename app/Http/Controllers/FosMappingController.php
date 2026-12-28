<?php
namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\FosProductManager;
use App\Support\SheetReader;
use Illuminate\Http\Request;

class FosMappingController extends Controller
{
    /** Headings of the mapping upload file, in order. */
    private const UPLOAD_HEADINGS = ['Emp Id FOS Name', 'Product', 'Emp Id Team Leader Name', 'Emp Id Product Manager Name', 'Emp Id Manager Name', 'Emp Id Tele Caller Name', 'Finance Name'];

    /** Upload headings (as normalised by SheetReader) => column used below. The Download button's headings also work. */
    private const UPLOAD_ALIASES = [
        'emp_id_fos_name' => 'fos_id',
        'emp_idfos_name' => 'fos_id',
        'emp_id_team_leader_name' => 'team_leader',
        'emp_idteam_leader_name' => 'team_leader',
        'emp_id_product_manager_name' => 'product_manager',
        'emp_idproduct_manager_name' => 'product_manager',
        'emp_id_manager_name' => 'manager',
        'emp_idmanager_name' => 'manager',
        'emp_id_tele_caller_name' => 'telecaller_tco',
        'emp_idtele_caller_name' => 'telecaller_tco',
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

    $fosQuery = Employee::query()
        ->with(['officeDetails', 'productManagers'])
        ->whereHas('officeDetails', fn ($q) => $q
            ->where('employee_type', 'FOS')
            ->when($request->filled('branch_name'), fn ($w) =>
                $w->where('branch_name', $request->branch_name)
            )
        )
        ->tap(function ($q) use ($request) {
            foreach ([
                'finance_name',
                'manager_name',
                'team_leader_name',
                'product_manager_name',
                'telecaller_name'
            ] as $field) {
                if ($request->filled($field)) {
                    $this->mappedTo(
                        $q,
                        $field,
                        $request->input($field),
                        $request->input('product')
                    );
                }
            }
        })
        ->when($request->filled('product'), fn ($q) =>
            $q->handlesProduct($request->product)
        )
        ->orderBy('name_as_per_aadhaar');

    // Upload-format Excel download
    if (
        \App\Support\TableExport::wants($request) &&
        $request->query('layout') === 'upload'
    ) {
        $uploadRows = [];

        $codes = Employee::pluck(
            'employee_id',
            'name_as_per_aadhaar'
        );

        $withCode = fn ($code, string $name) =>
            preg_match('/^\d+$/', (string) $code)
                ? $code . '  ' . $name
                : $name;

        $who = fn (?string $name) =>
            $name ? $withCode($codes[$name] ?? '', $name) : null;

        foreach ($fosQuery->reorder()->orderBy('employees.id')->get() as $e) {
            foreach ($e->product_list ?: [null] as $product) {
                $uploadRows[] = [
                    preg_match('/^\d+$/', (string) $e->employee_id)
                        ? $e->employee_id . '  ' . $e->name_as_per_aadhaar
                        : $e->employee_id,
                    $product,
                    $who($e->mappingFor($product, 'team_leader_name')),
                    $who($e->mappingFor($product, 'product_manager_name')),
                    $who($e->mappingFor($product, 'manager_name')),
                    $who($e->mappingFor($product, 'telecaller_name')),
                    $e->mappingFor($product, 'finance_name'),
                ];
            }
        }

        return \App\Support\TableExport::send(
            $request,
            'FOS_Mapping_Upload',
            self::UPLOAD_HEADINGS,
            new class($uploadRows) {
                public function __construct(private array $rows) {}

                public function chunk(int $size, callable $callback): void
                {
                    foreach (array_chunk($this->rows, $size) as $chunk) {
                        $callback($chunk);
                    }
                }
            },
            fn ($row) => $row
        );
    }

    // Show mapped FOS only unless All FOS is selected.
    if ($request->input('show') !== 'all') {
        $fosQuery->where(function ($w) {
            $w->whereHas('productManagers');

            foreach ([
                'manager_name',
                'team_leader_name',
                'product_manager_name',
                'telecaller_name'
            ] as $field) {
                $w->orWhereHas('officeDetails', fn ($o) =>
                    $o->whereNotNull($field)->where($field, '!=', '')
                );
            }
        });
    }

    // Build all FOS/product rows.
    $term = mb_strtolower(trim((string) $request->input('search')));
    $allRows = [];

    foreach ($fosQuery->get() as $e) {
        foreach ($e->product_list ?: [null] as $product) {
            $cells = [
                $e->employee_id,
                $e->name_as_per_aadhaar,
                $e->officeDetails?->branch_name,
                $e->officeDetails?->area_name,
                $e->mappingFor($product, 'finance_name'),
                $product,
                $e->mappingFor($product, 'manager_name'),
                $e->mappingFor($product, 'team_leader_name'),
                $e->mappingFor($product, 'product_manager_name'),
                $e->mappingFor($product, 'telecaller_name'),
            ];

            $allRows[] = [
                'e' => $e,
                'product' => $product,
                'cells' => $cells,
            ];
        }
    }

    // Build filter dropdown options before applying filters.
    // Build filter dropdown options before applying filters.
$filterOptions = [
    'fos' => collect($allRows)->mapWithKeys(fn ($r) => [
        (string) $r['e']->employee_id =>
            $r['e']->name_as_per_aadhaar . ' (' . $r['e']->employee_id . ')'
    ])->sort()->all(),

    'branch' => collect($allRows)->pluck('cells.2')
        ->filter()->unique()->sort()->values()->all(),

    'finance' => collect($allRows)->pluck('cells.4')
        ->filter()->unique()->sort()->values()->all(),

    'product' => collect($allRows)->pluck('cells.5')
        ->filter()->unique()->sort()->values()->all(),

    'manager' => collect($allRows)->pluck('cells.6')
        ->filter()->unique()->sort()->values()->all(),

    'team_leader' => collect($allRows)->pluck('cells.7')
        ->filter()->unique()->sort()->values()->all(),

    'product_manager' => collect($allRows)->pluck('cells.8')
        ->filter()->unique()->sort()->values()->all(),

    'telecaller' => collect($allRows)->pluck('cells.9')
        ->filter()->unique()->sort()->values()->all(),

    // Keep compatibility with existing filter_* references.
    'filter_fos' => collect($allRows)->mapWithKeys(fn ($r) => [
        (string) $r['e']->employee_id =>
            $r['e']->name_as_per_aadhaar . ' (' . $r['e']->employee_id . ')'
    ])->sort()->all(),

    'filter_branch' => collect($allRows)->pluck('cells.2')
        ->filter()->unique()->sort()->values()->all(),

    'filter_finance' => collect($allRows)->pluck('cells.4')
        ->filter()->unique()->sort()->values()->all(),

    'filter_product' => collect($allRows)->pluck('cells.5')
        ->filter()->unique()->sort()->values()->all(),

    'filter_manager' => collect($allRows)->pluck('cells.6')
        ->filter()->unique()->sort()->values()->all(),

    'filter_team_leader' => collect($allRows)->pluck('cells.7')
        ->filter()->unique()->sort()->values()->all(),

    'filter_product_manager' => collect($allRows)->pluck('cells.8')
        ->filter()->unique()->sort()->values()->all(),

    'filter_telecaller' => collect($allRows)->pluck('cells.9')
        ->filter()->unique()->sort()->values()->all(),
];

    // Apply global search and column filters.
    $rows = collect($allRows)->filter(function ($row) use ($request, $term) {

        if ($term !== '' && !str_contains(
            mb_strtolower(implode(' | ', array_map('strval', $row['cells']))),
            $term
        )) {
            return false;
        }

        $selectedFilters = [
            'filter_fos' => (string) $row['e']->employee_id,
            'filter_branch' => (string) ($row['cells'][2] ?? ''),
            'filter_finance' => (string) ($row['cells'][4] ?? ''),
            'filter_product' => (string) ($row['cells'][5] ?? ''),
            'filter_manager' => (string) ($row['cells'][6] ?? ''),
            'filter_team_leader' => (string) ($row['cells'][7] ?? ''),
            'filter_product_manager' => (string) ($row['cells'][8] ?? ''),
            'filter_telecaller' => (string) ($row['cells'][9] ?? ''),
        ];

        foreach ($selectedFilters as $key => $value) {
            if (
                $request->filled($key) &&
                (string) $request->input($key) !== $value
            ) {
                return false;
            }
        }

        return true;

    })->values()->all();

    // Excel / CSV / PDF export of filtered records.
    if (\App\Support\TableExport::wants($request)) {
        return \App\Support\TableExport::send(
            $request,
            'FOS_Mapping',
            [
                'FOS ID',
                'FOS',
                'Branch',
                'Area',
                'Finance',
                'Product',
                'Manager',
                'Team Leader',
                'Product Manager',
                'Telecaller (TCO)'
            ],
            new class(array_column($rows, 'cells')) {
                public function __construct(private array $rows) {}

                public function chunk(int $size, callable $callback): void
                {
                    foreach (array_chunk($this->rows, $size) as $chunk) {
                        $callback($chunk);
                    }
                }
            },
            fn ($row) => $row
        );
    }

    // Pagination after filtering.
    $perPage = 20;
    $page = max(1, (int) $request->query('page', 1));

    $fos = new \Illuminate\Pagination\LengthAwarePaginator(
        array_slice($rows, ($page - 1) * $perPage, $perPage),
        count($rows),
        $perPage,
        $page,
        [
            'path' => $request->url(),
            'query' => $request->query()
        ]
    );

    return view('fos-mapping.index', [
        'fos' => $fos,
        'filterOptions' => $filterOptions,
    ]);
}



    /** Names for the bulk screen dropdowns. */
    private function bulkLists(): array
    {
        return [
            'managers' => EmployeeOfficeDetail::managerNames(),
            'teamLeaders' => EmployeeOfficeDetail::namesByType('TLD'),
            'telecallers' => EmployeeOfficeDetail::namesByType('TCO'),
            'productManagers' => EmployeeOfficeDetail::productManagerNames(),
        ];
    }

    /**
     * Create page: pick a FOS, a product and who looks after it, then Create. A FOS can be mapped many times
     * (once per product); after each Create the page comes back with that FOS selected and its mappings listed.
     */
    public function create(Request $request)
    {
        abort_unless($request->user()->can('employees.edit'), 403);

        $employee = $request->filled('fos')
            ? Employee::with(['officeDetails', 'productManagers'])->whereKey($request->fos)->first()
            : null;
        if ($employee) {
            $this->ensureFos($employee);
        }

        return view('fos-mapping.create', [
            'employee' => $employee,
            'fosList' => Employee::whereHas('officeDetails', fn ($q) => $q->where('employee_type', 'FOS'))
                ->orderBy('name_as_per_aadhaar')->get(['id', 'employee_id', 'name_as_per_aadhaar']),
            'products' => EmployeeOfficeDetail::PRODUCTS,
            'finances' => EmployeeOfficeDetail::FINANCES,
        ] + $this->bulkLists());
    }

    public function store(Request $request)
    {
        abort_unless($request->user()->can('employees.edit'), 403);
        $lists = $this->bulkLists();
        $in = fn (array $names) => ['nullable', 'string', \Illuminate\Validation\Rule::in($names)];

        $data = $request->validate([
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'product' => ['required', 'in:' . implode(',', EmployeeOfficeDetail::PRODUCTS)],
            'team_leader_name' => $in($lists['teamLeaders']),
            'product_manager_name' => $in($lists['productManagers']),
            'manager_name' => $in($lists['managers']),
            'telecaller_name' => $in($lists['telecallers']),
            'finance_name' => ['nullable', 'in:' . implode(',', EmployeeOfficeDetail::FINANCES)],
        ], [
            'employee_id.required' => 'Choose the FOS.',
            'product.required' => 'Choose the product.',
        ]);

        $employee = Employee::with(['officeDetails', 'productManagers'])->findOrFail($data['employee_id']);
        $this->ensureFos($employee);

        $fields = array_filter(array_intersect_key($data, array_flip(FosProductManager::FIELDS)), 'filled');
        if (! $fields) {
            return back()->withInput()->withErrors(['team_leader_name' => 'Choose at least one of Team Leader, Product Manager, Manager, Telecaller or Finance.']);
        }
        if ($employee->productManagers->contains(fn ($r) => strtoupper(trim($r->product)) === $data['product'])) {
            return back()->withInput()->withErrors(['product' => $employee->name_as_per_aadhaar . ' is already mapped for ' . $data['product'] . '. Use Edit on the list below to change it.']);
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($employee, $data, $fields) {
            if (! in_array($data['product'], $employee->product_list, true)) {
                $employee->update(['product' => [...$employee->product_list, $data['product']]]);
            }
            $employee->productManagers()->create(['product' => $data['product']] + $fields);
            // the first mapping of a FOS also becomes its default for anything left blank
            $office = $employee->officeDetails;
            foreach ($fields as $field => $value) {
                if (blank($office->$field)) {
                    $office->$field = $value;
                }
            }
            $office->save();
        });

        return redirect()->route('fos-mapping.create', ['fos' => $employee->id])
            ->with('success', $employee->name_as_per_aadhaar . ' mapped for ' . $data['product'] . '. Add another product below, or go back to the list.');
    }

    /** Remove the mapping of one product of a FOS (the product then uses the FOS defaults). */
    public function destroyProduct(Request $request, Employee $employee, string $product)
    {
        abort_unless($request->user()->can('employees.edit'), 403);
        $this->ensureFos($employee);

        $employee->productManagers()->where('product', $product)->delete();

        return redirect()->route('fos-mapping.create', ['fos' => $employee->id])
            ->with('success', "$product mapping removed for {$employee->name_as_per_aadhaar}.");
    }

    /** Restrict FOS to those mapped to $value for a field: as the FOS default, or for a product (the given one, if any). */
    private function mappedTo($q, string $field, string $value, ?string $product = null)
    {
        return $q->where(fn ($w) => $w
            ->whereHas('officeDetails', fn ($o) => $o->where($field, $value))
            ->orWhereHas('productManagers', fn ($p) => $p->where($field, $value)->when($product, fn ($x) => $x->where('product', $product))));
    }

    /**
     * Bulk "assign by product": filter the FOS, tick many, choose a product and who looks after it (Product Manager,
     * Team Leader, Manager, Telecaller, Finance), save once. The people chosen apply to that product only.
     */
    public function bulk(Request $request)
    {
        abort_unless($request->user()->can('employees.edit'), 403);

        $fos = Employee::query()
            ->with(['officeDetails', 'productManagers'])
            ->whereHas('officeDetails', fn ($q) => $q->where('employee_type', 'FOS')
                ->when($request->filled('branch_name'), fn ($w) => $w->where('branch_name', $request->branch_name)))
            ->tap(function ($q) use ($request) {
                foreach (['finance_name', 'manager_name', 'team_leader_name', 'telecaller_name'] as $field) {
                    if ($request->filled($field)) {
                        $this->mappedTo($q, $field, $request->input($field), $request->input('has_product'));
                    }
                }
            })
            ->when($request->filled('has_product'), fn ($q) => $q->handlesProduct($request->has_product))
            ->when($request->input('show') === 'no_pm' && $request->filled('has_product'), fn ($q) => $q
                ->whereDoesntHave('productManagers', fn ($p) => $p->where('product', $request->has_product)->whereNotNull('product_manager_name')->where('product_manager_name', '!=', '')))
            ->orderBy('name_as_per_aadhaar');

        $limit = 500;
        $total = (clone $fos)->count();

        return view('fos-mapping.bulk', [
            'fos' => $fos->limit($limit)->get(),
            'total' => $total,
            'limit' => $limit,
            'branches' => EmployeeOfficeDetail::BRANCHES,
            'finances' => EmployeeOfficeDetail::FINANCES,
            'products' => EmployeeOfficeDetail::PRODUCTS,
        ] + $this->bulkLists());
    }

    public function bulkSave(Request $request)
    {
        abort_unless($request->user()->can('employees.edit'), 403);
        $lists = $this->bulkLists();
        $in = fn (array $names) => ['nullable', 'string', \Illuminate\Validation\Rule::in($names)];

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'action' => ['required', 'in:assign,clear'],
            'product' => ['required', 'in:' . implode(',', EmployeeOfficeDetail::PRODUCTS)],
            'product_manager_name' => $in($lists['productManagers']),
            'add_product' => ['nullable', 'boolean'],
            'manager_name' => $in($lists['managers']),
            'team_leader_name' => $in($lists['teamLeaders']),
            'telecaller_name' => $in($lists['telecallers']),
            'finance_name' => ['nullable', 'in:' . implode(',', EmployeeOfficeDetail::FINANCES)],
        ], [
            'ids.required' => 'Tick at least one FOS.',
        ]);
        // what to set for this product: only the boxes that were filled in (a blank box keeps the current value)
        $set = array_filter(array_intersect_key($data, array_flip(FosProductManager::FIELDS)), 'filled');
        if ($data['action'] === 'assign' && ! $set) {
            return back()->withInput()->withErrors(['product_manager_name' => 'Choose at least the Product Manager (or Team Leader, Manager, Telecaller, Finance) of ' . $data['product'] . '.']);
        }

        $employees = Employee::with(['officeDetails', 'productManagers'])
            ->whereIn('id', $data['ids'])
            ->whereHas('officeDetails', fn ($q) => $q->where('employee_type', 'FOS'))
            ->get();

        $done = 0;
        $skipped = [];
        \Illuminate\Support\Facades\DB::transaction(function () use ($employees, $data, $set, &$done, &$skipped) {
            foreach ($employees as $employee) {
                $product = $data['product'];
                if ($data['action'] === 'clear') {
                    $employee->productManagers()->where('product', $product)->delete();
                } else {
                    if (! in_array($product, $employee->product_list, true)) {
                        if (empty($data['add_product'])) {
                            $skipped[] = $employee->employee_id . ' ' . $employee->name_as_per_aadhaar;
                            continue;
                        }
                        $employee->update(['product' => [...$employee->product_list, $product]]);
                    }
                    $employee->productManagers()->updateOrCreate(['product' => $product], $set);
                }
                $done++;
            }
        });

        $msg = $data['action'] === 'clear'
            ? "{$data['product']} mapping cleared for $done FOS (they use their default mapping for it now)."
            : "{$data['product']} mapping saved for $done FOS.";
        if ($skipped) {
            $msg .= ' Skipped ' . count($skipped) . ' that do not handle ' . $data['product'] . ' (tick "Also add this product" to include them): ' . implode(', ', array_slice($skipped, 0, 10)) . (count($skipped) > 10 ? '…' : '');
        }

        return redirect()->route('fos-mapping.bulk', $request->only(['branch_name', 'finance_name', 'manager_name', 'team_leader_name', 'telecaller_name', 'has_product', 'show', 'search']))
            ->with('success', $msg);
    }

    /** Edit the mapping of one FOS (a sub-part of Employee Master). */
    public function edit(Request $request, Employee $employee)
    {
        abort_unless($request->user()->can('employees.edit'), 403);
        $this->ensureFos($employee);

        $office = $employee->load(['officeDetails', 'productManagers'])->officeDetails;
        // the upload accepts any employee, so keep the saved name in its list
        $with = fn (array $names, ?string $current) => $current && ! in_array($current, $names, true) ? [...$names, $current] : $names;
        $lists = [
            'managers' => $with(EmployeeOfficeDetail::managerNames(), $office?->manager_name),
            'teamLeaders' => $with(EmployeeOfficeDetail::namesByType('TLD'), $office?->team_leader_name),
            'productManagers' => $with(EmployeeOfficeDetail::productManagerNames(), $office?->product_manager_name),
            'telecallers' => $with(EmployeeOfficeDetail::namesByType('TCO'), $office?->telecaller_name),
        ];
        // every name already saved for a product stays selectable
        foreach (['managers' => 'manager_name', 'teamLeaders' => 'team_leader_name', 'productManagers' => 'product_manager_name', 'telecallers' => 'telecaller_name'] as $list => $field) {
            foreach ($employee->productManagers as $row) {
                $lists[$list] = $with($lists[$list], $row->$field);
            }
        }

        return view('fos-mapping.edit', [
            'employee' => $employee,
            'office' => $office,
            'productMap' => $employee->productManagers->mapWithKeys(fn ($r) => [strtoupper(trim($r->product)) => $r->only(FosProductManager::FIELDS)])->all(),
        ] + $lists);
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
            'product_map' => ['nullable', 'array'],
            'product_map.*' => ['nullable', 'array'],
            'product_map.*.finance_name' => ['nullable', 'in:' . implode(',', EmployeeOfficeDetail::FINANCES)],
            'product_map.*.manager_name' => ['nullable', 'string', 'max:150'],
            'product_map.*.team_leader_name' => ['nullable', 'string', 'max:150'],
            'product_map.*.product_manager_name' => ['nullable', 'string', 'max:150'],
            'product_map.*.telecaller_name' => ['nullable', 'string', 'max:150'],
        ]);

        $employee->update(['product' => $data['product'] ?? null]);
        // Mapping per product: only for the products ticked; a blank box falls back to the FOS default above
        $perProduct = [];
        foreach ($data['product'] ?? [] as $product) {
            $fields = array_filter(array_map('trim', array_intersect_key($data['product_map'][$product] ?? [], array_flip(FosProductManager::FIELDS))), 'strlen');
            if ($fields) {
                $perProduct[$product] = $fields;
            }
        }
        $this->savePerProduct($employee, $perProduct);
        unset($data['product'], $data['product_map']);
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
            return back()->withErrors(['file' => 'The file needs an "Emp Id FOS Name" column in the first line, followed by the data. Use the Download button to get the format.']);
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

        $everyone = Employee::with(['officeDetails', 'productManagers'])->get();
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

        // A FOS has one row per product, each with its own Team Leader, Product Manager, Manager, Telecaller and Finance:
        // collect the rows, then save each FOS once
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
                } elseif ($saved = collect([$employee->officeDetails->$field])->merge($employee->productManagers->pluck($field))
                    ->first(fn ($v) => filled($v) && in_array($key($v), [$key($value), $key(preg_replace('/^\s*\d+(?:\.0+)?[\s\-]+/u', '', $value))], true))) {
                    // already saved for this FOS (the default or a product): accepted as it is
                    [$name, $why] = [$saved, null];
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

            $found[$employee->id] ??= ['employee' => $employee, 'defaults' => [], 'first' => [], 'products' => [], 'per' => []];
            array_push($found[$employee->id]['products'], ...$products);
            foreach ($values as $field => $name) {
                // the first row's value becomes the FOS default when the FOS has none yet
                $found[$employee->id]['first'][$field] ??= $name;
                if (! $products) {
                    // a row without a product sets the FOS default
                    $found[$employee->id]['defaults'][$field][$name][] = $number;
                }
                // a row with a product sets that product's own mapping
                foreach ($products as $product) {
                    $found[$employee->id]['per'][$product][$field][$name][] = $number;
                }
            }
        }

        $updated = 0;
        $unchanged = 0;
        $warnings = [];
        $labels = array_column($columns, 1, 0);
        $fields = FosProductManager::FIELDS;
        // [product => [field => name]] with every field present, for comparing what is saved with what the file says
        $norm = function (array $map) use ($fields) {
            $out = [];
            foreach ($map as $product => $values) {
                $out[strtoupper(trim($product))] = array_map(fn ($f) => ($values[$f] ?? null) ?: null, array_combine($fields, $fields));
            }
            ksort($out);

            return $out;
        };
        foreach ($found as ['employee' => $employee, 'defaults' => $defaults, 'first' => $first, 'products' => $products, 'per' => $per]) {
            $office = [];
            foreach ($defaults as $field => $names) {
                // one FOS holds one default per field: the first row wins, and the difference is reported
                $office[$field] = (string) array_key_first($names);
                if (count($names) > 1) {
                    $warnings[] = "{$employee->employee_id} {$employee->name_as_per_aadhaar}: different {$labels[$field]} on different rows ("
                        . implode(', ', array_keys($names)) . "). Saved \"{$office[$field]}\".";
                }
            }
            foreach ($first as $field => $name) {
                if (! isset($office[$field]) && blank($employee->officeDetails->$field)) {
                    $office[$field] = $name;
                }
            }

            if ($products) {
                $employee->product = array_values(array_unique($products));
            }

            $current = $employee->productManagers->mapWithKeys(fn ($r) => [$r->product => $r->only($fields)])->all();
            $new = $current;
            foreach ($per as $product => $perField) {
                foreach ($perField as $field => $names) {
                    // a blank cell keeps the value the product has now; two different values for one product: first row wins
                    $new[$product][$field] = (string) array_key_first($names);
                    if (count($names) > 1) {
                        $warnings[] = "{$employee->employee_id} {$employee->name_as_per_aadhaar}: different {$labels[$field]} for {$product} on different rows ("
                            . implode(', ', array_keys($names)) . "). Saved \"{$new[$product][$field]}\".";
                    }
                }
            }
            // a product the FOS no longer has keeps no mapping
            $new = array_filter($new, fn ($values, $product) => in_array($product, $employee->product_list, true), ARRAY_FILTER_USE_BOTH);
            $perChanged = $norm($new) !== $norm($current);

            $employee->officeDetails->fill($office);
            if (! $perChanged && ! $employee->isDirty() && ! $employee->officeDetails->isDirty()) {
                $unchanged++;
                continue;
            }
            $employee->save();
            $employee->officeDetails->save();
            if ($perChanged) {
                $this->savePerProduct($employee, $new);
            }
            $updated++;
        }

        return redirect()->route('fos-mapping.index')
            ->with('success', "Mapping upload finished: $updated updated, $unchanged unchanged, " . count($problems) . ' skipped.')
            ->with('upload_problems', $problems)
            ->with('upload_warnings', $warnings);
    }

    /** Make the per-product mapping rows of a FOS exactly [product => [field => name]] (rows with nothing in them are dropped). */
    private function savePerProduct(Employee $employee, array $perProduct): void
    {
        $perProduct = array_filter(array_map(fn ($v) => array_filter(array_intersect_key($v, array_flip(FosProductManager::FIELDS)), 'filled'), $perProduct));
        $employee->productManagers()->whereNotIn('product', array_keys($perProduct) ?: ['__none__'])->delete();
        foreach ($perProduct as $product => $fields) {
            // fields left out of the array are cleared, so the row mirrors what was given
            $employee->productManagers()->updateOrCreate(['product' => $product], array_merge(array_fill_keys(FosProductManager::FIELDS, null), $fields));
        }
    }

    private function ensureFos(Employee $employee): void
    {
        abort_unless($employee->officeDetails?->employee_type === 'FOS', 404);
    }
}
