<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\PayoutRule;
use App\Services\PayoutCalculator;
use App\Support\PayoutRuleImporter;
use App\Support\TableExport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** FOS payout: the payout structure (rules) and the monthly payout per FOS. */
class PayoutController extends Controller
{
    /** Same headings as the structure file, so a download can be edited and uploaded back. */
    private const RULE_HEADINGS = [
        'Allocation', 'Branch', 'Finance', 'Product', 'Bucket', 'Case Status', 'Resolution From %', 'Resolution To %', 'Payout  %',
        'PayRate /Case', 'Foreclose  Set Pos', 'Foreclose Set Amt', 'Foreclose', 'Settlement', 'Repo',
        'Cbc Lpp Rate', 'Cbc Lpp Target P', 'Cbc Lpp Below P',
    ];

    /** Monthly payout per FOS. Defaults to the current month. */
    public function index(Request $request, PayoutCalculator $calculator)
    {
        abort_unless($request->user()->can('agency_payout.view'), 403);

        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $from = Carbon::parse($request->input('from', now()->startOfMonth()))->startOfDay();
        $to = Carbon::parse($request->input('to', $from->copy()->endOfMonth()))->startOfDay();

        $result = $calculator->calculate($from, $to, [
            'branch' => $request->input('branch'), 'finance' => $request->input('finance'),
            'fos_id' => $request->filled('fos_id') ? (int) $request->input('fos_id') : null,
        ]);

        if (TableExport::wants($request)) {
            abort_unless($request->user()->can('agency_payout.export'), 403);

            return $this->send($request, 'FOS_Payout',
                ['FOS ID', 'FOS', 'Branch', 'Allocation', 'Finance', 'Product', 'Bucket', 'Allocated', 'Resolved', 'Resolution %', 'Resolved POS', 'No slab', 'Slabs used', 'Payout'],
                collect($result['lines'])->map(fn ($l) => [
                    $l['fos_code'], $l['fos_name'], $l['branch'], $l['allocation'], $l['finance'], $l['product'], $l['bucket'],
                    $l['allocated'], $l['resolved'], $l['resolution_percent'], $l['pos_resolved'], $l['unmatched'], implode(' | ', $l['slabs']), $l['payout'],
                ])->all());
        }

        return view('payouts.index', $result + [
            'from' => $from, 'to' => $to,
            'branches' => EmployeeOfficeDetail::BRANCHES,
            'finances' => PayoutRule::query()->distinct()->orderBy('finance_name')->pluck('finance_name'),
            'fosList' => Employee::whereHas('officeDetails', fn ($q) => $q->where('employee_type', 'FOS'))->orderBy('name_as_per_aadhaar')->get(['id', 'employee_id', 'name_as_per_aadhaar']),
            'ruleCount' => PayoutRule::count(),
            'resolvedStatuses' => PayoutCalculator::RESOLVED,
        ]);
    }

    /** The payout structure, with filters, download and re-upload. */
    public function rules(Request $request)
    {
        abort_unless($request->user()->can('agency_payout.view'), 403);

        $rules = PayoutRule::query()
            ->when($request->filled('branch'), fn ($q) => $q->where('branch_name', $request->branch))
            ->when($request->filled('finance'), fn ($q) => $q->where('finance_name', $request->finance))
            ->when($request->filled('product'), fn ($q) => $q->where('product', $request->product))
            ->when($request->filled('bucket'), fn ($q) => $q->where('bucket', $request->bucket))
            ->when($request->filled('allocation'), fn ($q) => $q->where('allocation_type', $request->allocation))
            ->orderBy('branch_name')->orderBy('finance_name')->orderBy('product')->orderBy('bucket')->orderBy('case_status')->orderBy('slab_from');

        if (TableExport::wants($request)) {
            abort_unless($request->user()->can('agency_payout.export'), 403);

            return TableExport::send($request, 'FOS_Payout_Structure', self::RULE_HEADINGS, $rules->reorder()->orderBy('id'), fn (PayoutRule $r) => [
                $r->allocation_type, $r->branch_name, $r->finance_name, $r->product, $r->bucket ? ($r->bucket === 'MATURE' || $r->bucket === 'WOFF' ? $r->bucket : 'BKT-' . $r->bucket) : null,
                strtoupper($r->case_status), $r->slab_from, $r->slab_to, $r->payout_percent, $r->pay_rate_per_case,
                $r->foreclose_set_pos, $r->foreclose_set_amt, $r->foreclose_percent, $r->settlement_percent, $r->repo_amount,
                $r->cbc_lpp_rate, $r->cbc_lpp_target_percent, $r->cbc_lpp_below_percent,
            ]);
        }

        $distinct = fn (string $col) => PayoutRule::whereNotNull($col)->distinct()->orderBy($col)->pluck($col);

        return view('payouts.rules', [
            'rules' => $rules->paginate(50)->withQueryString(),
            'total' => PayoutRule::count(),
            'branches' => $distinct('branch_name'), 'finances' => $distinct('finance_name'),
            'products' => $distinct('product'), 'buckets' => $distinct('bucket'),
            'allocations' => PayoutRule::ALLOCATION_TYPES,
        ]);
    }

    /** Replace the payout structure with an uploaded file. */
    public function importRules(Request $request, PayoutRuleImporter $importer)
    {
        abort_unless($request->user()->can('agency_payout.calculate'), 403);
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120']], ['file.required' => 'Choose the payout structure file.']);

        try {
            $upload = $request->file('file');
            $result = $importer->import($upload->getRealPath(), $upload->getClientOriginalExtension());
        } catch (\Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return redirect()->route('payouts.rules')
            ->with('success', $result['imported'] . ' payout rules loaded' . ($result['skipped'] ? ', ' . count($result['skipped']) . ' rows skipped' : '') . '.')
            ->with('import_skipped', $result['skipped'])
            ->with('import_warnings', $result['warnings']);
    }

    /** TableExport works on a query; this feeds it an array of ready rows. */
    private function send(Request $request, string $name, array $headings, array $rows)
    {
        $source = new class($rows)
        {
            public function __construct(private array $rows) {}

            public function chunk(int $size, callable $callback): void
            {
                foreach (array_chunk($this->rows, $size) as $chunk) {
                    $callback($chunk);
                }
            }
        };

        return TableExport::send($request, $name, $headings, $source, fn ($row) => $row);
    }
}
