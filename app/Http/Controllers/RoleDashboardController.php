<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\CollectionReceipt;
use App\Models\Employee;
use App\Models\FollowUp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Live, role-scoped dashboards (FOS, TCO, Team Leader, Product Manager, TCO Manager, Branch Manager).
 *  - A user sees only the cases that belong to them / their team / their branches.
 *  - Super Admin sees everything and may pick any person ("View as") to see exactly what that person sees.
 */
class RoleDashboardController extends Controller
{
    public const TYPES = [
        'fos' => ['role' => 'FOS', 'title' => 'FOS Dashboard', 'subtitle' => 'Your allocated cases, collections and follow-ups', 'route' => 'fos.dashboard', 'team' => false],
        'tco' => ['role' => 'TCO', 'title' => 'Tele Caller Dashboard', 'subtitle' => 'Your allocated cases, calls and promises', 'route' => 'tco.dashboard', 'team' => false],
        'team-leader' => ['role' => 'TEAM LEADER', 'title' => 'Team Leader Dashboard', 'subtitle' => 'Performance of the FOS mapped to you', 'route' => 'team-leader.dashboard', 'team' => 'FOS'],
        'product-manager' => ['role' => 'Product Manager', 'title' => 'Product Manager Dashboard', 'subtitle' => 'Performance of the FOS mapped to you', 'route' => 'product-manager.dashboard', 'team' => 'FOS'],
        'tco-manager' => ['role' => 'TCO Manager', 'title' => 'TCO Manager Dashboard', 'subtitle' => 'Workload and results of all tele callers', 'route' => 'tco-manager.dashboard', 'team' => 'TCO'],
        'branch-manager' => ['role' => 'Branch Manager', 'title' => 'Branch Manager Dashboard', 'subtitle' => 'Cases and collections of your branches', 'route' => 'branch-manager.dashboard', 'team' => false],
    ];

    public function show(Request $request, string $type)
    {
        $cfg = self::TYPES[$type] ?? abort(404);
        $user = $request->user();
        // Super Admin and HR Executive can open every role dashboard and pick any person (view-only).
        $isAdmin = $user->hasAnyRole(['Super Admin', 'HR Executive']);

        // Whose view is this? Own employee record, or (Super Admin only) a chosen person.
        $person = null;
        if ($isAdmin && $request->filled('employee_id')) {
            $person = Employee::with('officeDetails')->find($request->employee_id);
        } elseif (! $isAdmin) {
            $person = Employee::with('officeDetails')->where('user_id', $user->id)->first();
        }
        $everything = $isAdmin && ! $person;           // company-wide view
        $nobody = ! $isAdmin && ! $person;             // login without employee record -> empty, never everything

        $cases = $this->caseScope($type, $person, $everything, $nobody);
        $caseIds = (clone $cases)->select('collection_cases.id');

        $monthStart = now()->startOfMonth()->toDateString();
        $active = (clone $cases)->active();

        $receipts = CollectionReceipt::whereIn('case_id', $caseIds);
        $followUps = FollowUp::whereIn('case_id', $caseIds);

        $activeCount = (clone $active)->count();
        $outstanding = (float) (clone $active)->sum('outstanding_amount');
        $monthCollected = (float) (clone $receipts)->verified()->whereDate('collected_on', '>=', $monthStart)->sum('amount');
        $todayCollected = (float) (clone $receipts)->verified()->whereDate('collected_on', today())->sum('amount');
        $stats = [
            'activeCases' => $activeCount,
            'totalCases' => (clone $cases)->count(),
            'outstanding' => $outstanding,
            'monthCollected' => $monthCollected,
            'todayCollected' => $todayCollected,
            'recovered' => ($monthCollected + $outstanding) > 0 ? round($monthCollected / ($monthCollected + $outstanding) * 100, 1) : 0,
            'pendingReceipts' => (clone $receipts)->where('status', 'pending')->count(),
            'pendingReceiptAmount' => (float) (clone $receipts)->where('status', 'pending')->sum('amount'),
            'approvedReceipts' => (clone $receipts)->verified()->whereDate('collected_on', '>=', $monthStart)->count(),
            'followToday' => (clone $followUps)->dueToday()->count(),
            'followOverdue' => (clone $followUps)->overdue()->count(),
            'promisesOpen' => (clone $cases)->whereHas('followUps', fn ($f) => $f->where('status', 'completed')->where('outcome', 'promise_to_pay')->whereDate('promise_date', '>=', today()))->count(),
        ];

        // Tele-calling progress (TCO / TCO Manager): every active allocated case needs a call each month.
        if (in_array($type, ['tco', 'tco-manager'], true)) {
            $calledCases = FollowUp::where('status', 'completed')->where('mode', 'call')
                ->whereDate('due_date', '>=', $monthStart)
                ->whereIn('case_id', (clone $active)->select('collection_cases.id'))
                ->distinct()->count('case_id');
            $stats['totalCalls'] = $activeCount;
            $stats['calledCases'] = $calledCases;
            $stats['remainingCalls'] = max(0, $activeCount - $calledCases);
        }

        // TCO / FOS: today's and overdue follow-ups to work, and this month's results by PTP Master code
        $workList = collect();
        $ptpSummary = collect();
        $feedbackCases = null;
        if (in_array($type, ['tco', 'fos'], true) && ! $nobody) {
            $mine = FollowUp::whereIn('case_id', $caseIds)
                ->when(! $everything, fn ($q) => $q->where('employee_id', $person->id));
            $workList = (clone $mine)->pending()->whereDate('due_date', '<=', today())
                ->with(['case:id,case_no,loan_account_no,customer_name,mobile,outstanding_amount', 'employee.officeDetails', 'ptpMaster'])
                ->orderBy('due_date')->limit(25)->get();
            // allocation-wise feedback: every active allocated case with its latest feedback
            $feedbackCases = (clone $active)->with(['latestFeedback.ptpMaster', 'followUps' => fn ($q) => $q->pending()->orderBy('due_date')])
                ->when(request('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('customer_name', 'like', "%{$t}%")
                    ->orWhere('loan_account_no', 'like', "%{$t}%")->orWhere('case_no', 'like', "%{$t}%")))
                ->orderByDesc('dpd')->orderByDesc('outstanding_amount')
                ->paginate(15, ['*'], 'cases')->withQueryString();
            $ptpSummary = (clone $mine)->where('status', 'completed')->whereNotNull('ptp_sub_code')
                ->whereDate('completed_at', '>=', $monthStart)
                ->selectRaw('ptp_sub_code, COUNT(*) as total, SUM(promise_amount) as amount')
                ->groupBy('ptp_sub_code')->orderByDesc('total')->get();
        }

        $byBucket = (clone $active)->selectRaw('bucket, COUNT(*) as total, SUM(outstanding_amount) as amount')
            ->groupBy('bucket')->get()->keyBy('bucket');

        $topCases = (clone $active)->with(['currentFos.employee', 'currentTco.employee'])
            ->orderByDesc('dpd')->orderByDesc('outstanding_amount')->limit(8)->get();

        $recentReceipts = (clone $receipts)->with(['case:id,case_no,customer_name', 'collector:id,name_as_per_aadhaar'])
            ->latest('id')->limit(6)->get();

        return view('dashboard.role', [
            'type' => $type,
            'cfg' => $cfg,
            'person' => $person,
            'isAdmin' => $isAdmin,
            'canAddFeedback' => ! $isAdmin && $person && \App\Models\FollowUp::responderRole($user) === strtoupper($type),
            'everything' => $everything,
            'nobody' => $nobody,
            'stats' => $stats,
            'byBucket' => $byBucket,
            'topCases' => $topCases,
            'recentReceipts' => $recentReceipts,
            'workList' => $workList,
            'feedbackCases' => $feedbackCases,
            'ptpSummary' => $ptpSummary,
            'members' => $cfg['team'] === 'TCO' ? $this->memberStats($type, $person, $everything, $nobody, $monthStart) : collect(),
            'dailyRows' => $type === 'tco-manager' ? $this->dailyCollection($caseIds, $request->query('month')) : collect(),
            'dailyMonth' => $type === 'tco-manager' ? $this->monthStart($request->query('month'))->format('Y-m') : null,
            'branchRows' => $type === 'branch-manager' ? $this->branchStats($person, $everything, $nobody, $monthStart) : collect(),
            'pickList' => $isAdmin ? $this->pickList($type) : collect(),
        ]);
    }

    /** Sidebar "Product-wise Collection": FOS cases and verified collection by product, for a date range. */
    public function productCollection(Request $request)
    {
        $user = $request->user();
        abort_unless($user->canAny(['fos.view', 'collections.view']), 403);

        $me = Employee::where('user_id', $user->id)->first();
        $isAdmin = $user->hasAnyRole(['Super Admin', 'HR Executive', 'Manager']);
        if ($user->hasRole('FOS') && ! $isAdmin) {
            $scope = 'own'; $ids = collect([$me?->id])->filter();
        } elseif ($user->hasAnyRole(['TEAM LEADER', 'Product Manager']) && ! $isAdmin) {
            $ids = $me ? $this->teamIds($user->hasRole('TEAM LEADER') ? 'team-leader' : 'product-manager', $me, false) : collect();
        } else {
            $ids = Employee::ofType(['FOS'])->pluck('employees.id');
        }
        $showFosFilter = ! ($user->hasRole('FOS') && ! $isAdmin);
        $picked = $showFosFilter && $request->filled('employee_id') && $ids->contains((int) $request->employee_id) ? [(int) $request->employee_id] : $ids->all();

        $parse = function (?string $d, $default) {
            try { return $d ? \Carbon\Carbon::parse($d)->startOfDay() : $default; } catch (\Throwable) { return $default; }
        };
        $from = $parse($request->query('from'), now()->startOfMonth());
        $to = $parse($request->query('to'), now()->startOfDay());
        // one day: the "Date" filter (or the Today / Yesterday buttons) overrides the From / To range
        $day = $request->filled('date') ? $parse($request->query('date'), null) : null;
        if ($day) { $from = $to = $day; }
        if ($to->lt($from)) { [$from, $to] = [$to, $from]; }

        $cases = CollectionCase::query()->whereHas('currentAllocations', fn ($a) => $a->where('role_type', 'FOS')->whereIn('employee_id', $picked));

        $rows = $this->productRows($cases, $from, $to, $request->query('finance_name'), $request->query('product'));

        if (\App\Support\TableExport::wants($request)) {
            $range = $day ? $from->format('d M Y') : $from->format('d M Y') . ' to ' . $to->format('d M Y');
            // TableExport reads rows with ->chunk(); the rows are already in memory, so hand them over in one chunk
            $source = new class($rows) {
                public function __construct(private $rows) {}
                public function chunk(int $n, callable $cb): void { $cb($this->rows); }
            };

            return \App\Support\TableExport::send($request, 'Product_wise_Collection',
                ['Product', 'Active Cases', 'Total Due Amount', 'Receipts', 'Collected Today', 'Collected (' . $range . ')'],
                $source, fn ($r) => [$r->product, $r->cases, $r->outstanding, $r->receipts, $r->today, $r->collected]);
        }

        return view('dashboard.product-collection', [
            'rows' => $rows,
            'day' => $day?->toDateString(),
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'fosList' => $showFosFilter ? Employee::whereIn('id', $ids)->orderBy('name_as_per_aadhaar')->get(['id', 'name_as_per_aadhaar']) : collect(),
            'showFosFilter' => $showFosFilter,
        ]);
    }

    /** Sidebar "FOS Management" > FOS Performance: FOS-wise visits and collection (Team Leader / Product Manager: their FOS; everyone else: all FOS). */
    public function performance(Request $request)
    {
        $user = $request->user();
        abort_unless($user->can('fos.view') && ! $user->hasRole('FOS'), 403);

        $type = $user->hasRole('TEAM LEADER') ? 'team-leader' : 'product-manager';
        $scoped = $user->hasAnyRole(['TEAM LEADER', 'Product Manager']) && ! $user->hasAnyRole(['Super Admin', 'Manager']);
        $person = $scoped ? Employee::where('user_id', $user->id)->first() : null;
        $everything = ! $scoped;
        $nobody = $scoped && ! $person;
        $monthStart = now()->startOfMonth()->toDateString();

        $members = $this->memberStats($type, $person, $everything, $nobody, $monthStart);

        return view('dashboard.fos-performance', [
            'members' => $members,
            'fosMonthly' => $this->fosMonthlyCollection($type, $person, $everything, $nobody),
            'everything' => $everything,
        ]);
    }

    /** Cases this person is responsible for. */
    private function caseScope(string $type, ?Employee $person, bool $everything, bool $nobody)
    {
        $q = CollectionCase::query();

        if ($nobody) {
            return $q->whereRaw('1 = 0');
        }

        switch ($type) {
            case 'fos':
            case 'tco':
                $role = strtoupper($type);
                return $q->whereHas('currentAllocations', fn ($a) => $a->where('role_type', $role)
                    ->when(! $everything, fn ($w) => $w->where('employee_id', $person->id)));

            case 'team-leader':
            case 'product-manager':
                // a Product Manager's cases depend on the case's product (each product of a FOS can have its own manager)
                if (! $everything) {
                    $field = $type === 'team-leader' ? 'team_leader_name' : 'product_manager_name';
                    $direct = $type === 'team-leader' ? 'team_leader_id' : 'product_manager_id';

                    return $q->where(fn ($w) => $w->handledByPerson($field, $person->name_as_per_aadhaar)->orWhere($direct, $person->id));
                }
                $ids = $this->teamIds($type, $person, $everything);
                $direct = $type === 'team-leader' ? 'team_leader_id' : 'product_manager_id';
                return $q->where(fn ($w) => $w
                    ->whereHas('currentAllocations', fn ($a) => $a->where('role_type', 'FOS')->whereIn('employee_id', $ids))
                    ->when(! $everything, fn ($x) => $x->orWhere($direct, $person->id)));

            case 'tco-manager':
                return $q->whereHas('currentAllocations', fn ($a) => $a->where('role_type', 'TCO'));

            case 'branch-manager':
                return $everything ? $q : $q->whereIn('branch_id', Branch::where('branch_manager_id', $person->id)->pluck('id'));
        }

        return $q->whereRaw('1 = 0');
    }

    /** Employee ids of the FOS mapped to this Team Leader / Product Manager (all FOS for the admin overview). */
    private function teamIds(string $type, ?Employee $person, bool $everything)
    {
        $col = $type === 'team-leader' ? 'team_leader_name' : 'product_manager_name';

        $direct = $type === 'team-leader' ? 'team_leader_id' : 'product_manager_id';

        return Employee::ofType(['FOS'])
            ->when(! $everything, fn ($q) => $q->where(fn ($w) => $w
                ->whereHas('officeDetails', fn ($o) => $o->where($col, $person->name_as_per_aadhaar))
                // FOS that have this person for one of their products
                ->orWhereHas('productManagers', fn ($p) => $p->where($col, $person->name_as_per_aadhaar))
                // FOS holding cases that the allocation file assigned to this person directly
                ->orWhereIn('employees.id', \App\Models\CaseAllocation::whereNull('released_at')->where('role_type', 'FOS')
                    ->whereIn('case_id', CollectionCase::where($direct, $person->id)->select('id'))->select('employee_id'))))
            ->pluck('employees.id');
    }

    /** Per FOS / TCO: live cases, outstanding and this month's verified collection. */
    private function memberStats(string $type, ?Employee $person, bool $everything, bool $nobody, string $monthStart)
    {
        if ($nobody) {
            return collect();
        }

        $role = $type === 'tco-manager' ? 'TCO' : 'FOS';
        $members = $type === 'tco-manager'
            ? Employee::ofType(['TCO'])->get(['id', 'employee_id', 'name_as_per_aadhaar'])
            : Employee::whereIn('id', $this->teamIds($type, $person, $everything))->get(['id', 'employee_id', 'name_as_per_aadhaar']);

        if ($members->isEmpty()) {
            return collect();
        }
        $ids = $members->pluck('id');

        $work = CaseAllocation::whereNull('case_allocations.released_at')->where('case_allocations.role_type', $role)
            ->whereIn('case_allocations.employee_id', $ids)
            ->join('collection_cases', 'collection_cases.id', '=', 'case_allocations.case_id')
            ->whereNull('collection_cases.deleted_at')
            ->whereIn('collection_cases.status', CollectionCase::ACTIVE_STATUSES)
            ->groupBy('case_allocations.employee_id')
            ->selectRaw('case_allocations.employee_id, COUNT(*) as cases, SUM(collection_cases.outstanding_amount) as outstanding')
            ->get()->keyBy('employee_id');

        $collected = CollectionReceipt::where('collection_receipts.status', 'verified')
            ->whereDate('collection_receipts.collected_on', '>=', $monthStart)
            ->join('case_allocations', function ($j) use ($role, $ids) {
                $j->on('case_allocations.case_id', '=', 'collection_receipts.case_id')
                    ->whereNull('case_allocations.released_at')->where('case_allocations.role_type', $role)
                    ->whereIn('case_allocations.employee_id', $ids);
            })
            ->groupBy('case_allocations.employee_id')
            ->selectRaw('case_allocations.employee_id, SUM(collection_receipts.amount) as total, SUM(CASE WHEN DATE(collection_receipts.collected_on) = ? THEN collection_receipts.amount ELSE 0 END) as today_total', [today()->toDateString()])
            ->get()->keyBy('employee_id');

        // FOS: visits made (completed follow-ups of mode "visit") and promises (PTP) taken this month
        $visits = collect();
        if ($role === 'FOS') {
            $visits = FollowUp::where('status', 'completed')->where('mode', 'visit')
                ->whereIn('employee_id', $ids)->whereDate('completed_at', '>=', $monthStart)
                ->groupBy('employee_id')
                ->selectRaw('employee_id, COUNT(*) as month_visits, SUM(CASE WHEN DATE(completed_at) = ? THEN 1 ELSE 0 END) as today_visits, SUM(CASE WHEN promise_date IS NOT NULL THEN 1 ELSE 0 END) as promises', [today()->toDateString()])
                ->get()->keyBy('employee_id');
        }

        return $members->map(fn ($m) => (object) [
            'employee' => $m,
            'cases' => (int) ($work[$m->id]->cases ?? 0),
            'outstanding' => (float) ($work[$m->id]->outstanding ?? 0),
            'collected' => (float) ($collected[$m->id]->total ?? 0),
            'today' => (float) ($collected[$m->id]->today_total ?? 0),
            'visitsToday' => (int) ($visits[$m->id]->today_visits ?? 0),
            'visitsMonth' => (int) ($visits[$m->id]->month_visits ?? 0),
            'promises' => (int) ($visits[$m->id]->promises ?? 0),
        ])->sortByDesc('collected')->values();
    }

    /** Product Manager: verified collection per FOS for each of the last $n months (current month first). */
    private function fosMonthlyCollection(string $type, ?Employee $person, bool $everything, bool $nobody, int $n = 6): array
    {
        $months = collect(range(0, $n - 1))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
        if ($nobody) {
            return ['months' => $months, 'rows' => collect()];
        }
        $members = Employee::whereIn('id', $this->teamIds($type, $person, $everything))->get(['id', 'employee_id', 'name_as_per_aadhaar']);
        $rows = CollectionReceipt::where('collection_receipts.status', 'verified')
            ->whereDate('collection_receipts.collected_on', '>=', $months->last()->toDateString())
            ->join('case_allocations', function ($j) use ($members) {
                $j->on('case_allocations.case_id', '=', 'collection_receipts.case_id')
                    ->whereNull('case_allocations.released_at')->where('case_allocations.role_type', 'FOS')
                    ->whereIn('case_allocations.employee_id', $members->pluck('id'));
            })
            ->get(['case_allocations.employee_id as emp', 'collection_receipts.collected_on', 'collection_receipts.amount'])
            ->groupBy('emp');

        return ['months' => $months, 'rows' => $members->map(function ($m) use ($rows, $months) {
            $mine = $rows->get($m->id, collect());

            return (object) [
                'employee' => $m,
                'byMonth' => $months->mapWithKeys(fn ($mo) => [$mo->format('Y-m') => (float) $mine
                    ->filter(fn ($r) => \Carbon\Carbon::parse($r->collected_on)->format('Y-m') === $mo->format('Y-m'))->sum('amount')]),
            ];
        })->values()];
    }

    /** Product-wise active cases, total due and verified collection for the given (already scoped) cases. */
    private function productRows($cases, \Carbon\Carbon $from, \Carbon\Carbon $to, ?string $finance, ?string $product)
    {
        $base = (clone $cases)
            ->when($finance, fn ($q) => $q->where('collection_cases.finance_name', $finance))
            ->when($product, fn ($q) => $q->where('collection_cases.product', $product));

        $prodCases = (clone $base)->active()
            ->selectRaw("COALESCE(NULLIF(collection_cases.product, ''), 'Unassigned') as product, COUNT(*) as cases, SUM(collection_cases.outstanding_amount) as outstanding")
            ->groupBy('product')->get()->keyBy('product');
        $prodColl = CollectionReceipt::query()->where('collection_receipts.status', 'verified')
            ->join('collection_cases', 'collection_cases.id', '=', 'collection_receipts.case_id')
            ->whereIn('collection_receipts.case_id', (clone $base)->select('collection_cases.id'))
            ->whereBetween('collection_receipts.collected_on', [$from->toDateString(), $to->toDateString()])
            ->selectRaw("COALESCE(NULLIF(collection_cases.product, ''), 'Unassigned') as product, SUM(collection_receipts.amount) as month_total, SUM(CASE WHEN DATE(collection_receipts.collected_on) = ? THEN collection_receipts.amount ELSE 0 END) as today_total, COUNT(*) as receipts", [today()->toDateString()])
            ->groupBy('product')->get()->keyBy('product');

        return $prodCases->keys()->merge($prodColl->keys())->unique()->map(fn ($n) => (object) [
            'product' => $n,
            'cases' => (int) ($prodCases[$n]->cases ?? 0),
            'outstanding' => (float) ($prodCases[$n]->outstanding ?? 0),
            'today' => (float) ($prodColl[$n]->today_total ?? 0),
            'collected' => (float) ($prodColl[$n]->month_total ?? 0),
            'receipts' => (int) ($prodColl[$n]->receipts ?? 0),
        ])->sortByDesc('collected')->values();
    }

    private function monthStart(?string $month): \Carbon\Carbon
    {
        try {
            return $month && preg_match('/^\d{4}-\d{2}$/', $month)
                ? \Carbon\Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfDay()
                : now()->startOfMonth();
        } catch (\Throwable) {
            return now()->startOfMonth();
        }
    }

    /** TCO Manager: verified collection on tele-caller cases, day by day for the chosen month. */
    private function dailyCollection($caseIds, ?string $month)
    {
        $from = $this->monthStart($month);
        $to = $from->copy()->endOfMonth();

        return CollectionReceipt::verified()->whereIn('case_id', $caseIds)
            ->whereBetween('collected_on', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('DATE(collected_on) as day, COUNT(*) as receipts, COUNT(DISTINCT case_id) as cases, SUM(amount) as total')
            ->groupBy('day')->orderByDesc('day')->get();
    }

    private function branchStats(?Employee $person, bool $everything, bool $nobody, string $monthStart)
    {
        if ($nobody) {
            return collect();
        }

        return Branch::query()
            ->when(! $everything, fn ($q) => $q->where('branch_manager_id', $person->id))
            ->orderBy('name')->get(['id', 'name'])
            ->map(function ($b) use ($monthStart) {
                $cases = CollectionCase::where('branch_id', $b->id);
                $act = (clone $cases)->active();

                return (object) [
                    'branch' => $b,
                    'cases' => (clone $act)->count(),
                    'outstanding' => (float) (clone $act)->sum('outstanding_amount'),
                    'collected' => (float) CollectionReceipt::verified()->whereDate('collected_on', '>=', $monthStart)
                        ->whereIn('case_id', (clone $cases)->select('id'))->sum('amount'),
                ];
            });
    }

    /** Super Admin "view as" list. */
    private function pickList(string $type)
    {
        $role = self::TYPES[$type]['role'];

        return match ($type) {
            'fos', 'tco' => Employee::ofType([strtoupper($type)])->orderBy('name_as_per_aadhaar')->get(['id', 'employee_id', 'name_as_per_aadhaar']),
            'tco-manager' => collect(),
            default => Employee::whereHas('user.roles', fn ($r) => $r->where('name', $role))
                ->orderBy('name_as_per_aadhaar')->get(['id', 'employee_id', 'name_as_per_aadhaar']),
        };
    }
    public function tcoPerformance(Request $request)
{
    $user = $request->user();

    abort_unless(
        $user->hasAnyRole(['TCO Manager', 'Super Admin', 'HR Executive', 'Manager']),
        403
    );

    $isAdmin = $user->hasAnyRole([
        'Super Admin',
        'HR Executive',
        'Manager'
    ]);

    $person = null;

    if (! $isAdmin) {
        $person = Employee::where('user_id', $user->id)->first();
    }

    $everything = $isAdmin;
    $nobody = ! $isAdmin && ! $person;

    $monthStart = now()->startOfMonth()->toDateString();

    $members = $this->memberStats(
        'tco-manager',
        $person,
        $everything,
        $nobody,
        $monthStart
    );

    return view('dashboard.tco-performance', [
        'members' => $members,
        'everything' => $everything,
    ]);
}
}
