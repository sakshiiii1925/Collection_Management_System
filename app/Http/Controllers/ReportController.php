<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\CollectionReceipt;
use App\Models\Employee;
use App\Models\FollowUp;
use App\Support\SimpleXlsx;
use App\Support\TableExport;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Collection;

/**
 * Reports sidebar: Manager Approval summary and Follow-up Summary.
 * Both respect CollectionCase::visibleTo(), so every role only sees its own cases.
 */
class ReportController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:reports.view', except: ['resolution']),
            // Resolution is also open to FOS / collection users (they only see their own cases, see CollectionCase::visibleTo)
            new Middleware('permission:reports.view|fos.view|collections.view', only: ['resolution']),
            new Middleware('permission:reports.export', only: ['managerApprovalDownload', 'managerCheckingDownload', 'followUpSummaryDownload']),
        ];
    }

    public function index()
    {
        return redirect()->route('reports.manager-approval');
    }

    /** Resolution sidebar item: bucket-wise Flow / Stable / Normal / Rollback / Resolution, filtered by finance, product and FOS. */
    public function resolution(Request $request, \App\Services\ResolutionReport $report)
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $from = Carbon::parse($request->input('from', now()->startOfMonth()))->startOfDay();
        $to = Carbon::parse($request->input('to', $from->copy()->endOfMonth()))->startOfDay();

        $result = $report->build($request->user(), $from, $to, [
            'finance' => $request->input('finance'), 'product' => $request->input('product'),
            'fos_id' => $request->filled('fos_id') ? (int) $request->input('fos_id') : null,
            'allocation' => $request->input('allocation') ?: \App\Services\ResolutionReport::ALLOCATION_TYPES[0], // one of the four; ALLOCATED by default
        ]);

        if (TableExport::wants($request)) {
            abort_unless($request->user()->can('reports.export'), 403);

            $detail = $request->boolean('detail');
            $rows = $detail ? $report->flattenDetails($result) : $report->flatten($result);
            $source = new class($rows) {
                public function __construct(private array $rows) {}

                public function chunk(int $size, callable $callback): void
                {
                    foreach (array_chunk($this->rows, $size) as $chunk) {
                        $callback($chunk);
                    }
                }
            };

            return TableExport::send($request, $detail ? 'FOS_Resolution_Detail' : 'FOS_Resolution',
                $detail ? \App\Services\ResolutionReport::DETAIL_HEADINGS : ['Bkt', 'Catg', 'Flow', 'Stable', 'Normal', 'Rollback', 'Resolution', 'Total'], $source, fn ($r) => $r);
        }

        $caseCol = fn (string $col) => CollectionCase::query()->whereNotNull($col)->where($col, '!=', '')
            ->selectRaw('UPPER(TRIM(' . $col . ') ) as v')->distinct()->orderBy('v')->pluck('v');

        return view('resolution.index', $result + [
            'from' => $from, 'to' => $to,
            'finances' => $caseCol('finance_name'), 'products' => $caseCol('product'),
            'allocations' => \App\Services\ResolutionReport::ALLOCATION_TYPES,
            'fosList' => Employee::whereHas('officeDetails', fn ($q) => $q->where('employee_type', 'FOS'))->orderBy('name_as_per_aadhaar')->get(['id', 'employee_id', 'name_as_per_aadhaar']),
        ]);
    }

    // ------------------------------------------------------------------
    // Manager Approval report
    // ------------------------------------------------------------------
    private function dates(Request $request): array
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();

        return [$from, $to];
    }

    /** One row per approving manager + a "Pending" row, for receipts collected in the date range. */
    private function approvalData(Request $request): array
    {
        [$from, $to] = $this->dates($request);
        $visible = CollectionCase::visibleTo($request->user())->select('id');

        $receipts = CollectionReceipt::query()
            ->whereIn('case_id', $visible)
            ->whereDate('collected_on', '>=', $from->toDateString())->whereDate('collected_on', '<=', $to->toDateString())
            ->with(['verifier:id,name', 'case.currentFos.employee.officeDetails', 'case.currentFos.employee.productManagers', 'collector.officeDetails'])
            ->get(['id', 'case_id', 'collected_by', 'status', 'amount', 'verified_by', 'verified_at', 'created_at', 'collected_on']);

        // "Manager" of a receipt = the manager set on the FOS Mapping of the case's FOS (else of the collector)
        $managerOf = fn ($r) => $this->managerName($r);
        $byManager = $receipts->groupBy($managerOf)->map(function (Collection $g, $name) {
            $sum = fn ($st) => (float) $g->where('status', $st)->sum('amount');

            return [
                'manager' => $name,
                'pending_count' => $g->where('status', 'pending')->count(), 'pending_amount' => $sum('pending'),
                'approved_count' => $g->where('status', 'verified')->count(), 'approved_amount' => $sum('verified'),
                'rejected_count' => $g->where('status', 'rejected')->count(), 'rejected_amount' => $sum('rejected'),
            ];
        })->sortByDesc('pending_count')->values();

        $pending = $receipts->where('status', 'pending');
        $decided = $receipts->whereIn('status', ['verified', 'rejected']);

        $managers = $decided->groupBy(fn ($r) => $r->verified_by ?? 0)->map(function (Collection $g) {
            $approved = $g->where('status', 'verified');
            $rejected = $g->where('status', 'rejected');
            $hours = $g->filter(fn ($r) => $r->verified_at && $r->created_at)
                ->map(fn ($r) => $r->created_at->diffInMinutes($r->verified_at, false) / 60);

            return [
                'manager' => $g->first()->verifier?->name ?? 'Unknown / system',
                'approved_count' => $approved->count(),
                'approved_amount' => (float) $approved->sum('amount'),
                'rejected_count' => $rejected->count(),
                'rejected_amount' => (float) $rejected->sum('amount'),
                'total' => $g->count(),
                'avg_hours' => $hours->isEmpty() ? null : round($hours->avg(), 1),
                'last_action' => $g->max('verified_at'),
            ];
        })->sortByDesc('total')->values();

        $aging = [
            '0-1 days' => 0, '2-3 days' => 0, '4-7 days' => 0, '8+ days' => 0,
        ];
        $agingAmount = $aging;
        foreach ($pending as $r) {
            $days = (int) $r->collected_on->diffInDays(today());
            $k = $days <= 1 ? '0-1 days' : ($days <= 3 ? '2-3 days' : ($days <= 7 ? '4-7 days' : '8+ days'));
            $aging[$k]++;
            $agingAmount[$k] += (float) $r->amount;
        }

        return [
            'from' => $from, 'to' => $to,
            'managers' => $managers,
            'byManager' => $byManager,
            'aging' => collect($aging)->map(fn ($c, $k) => ['bucket' => $k, 'count' => $c, 'amount' => $agingAmount[$k]])->values(),
            'totals' => [
                'receipts' => $receipts->count(),
                'approved_count' => $decided->where('status', 'verified')->count(),
                'approved_amount' => (float) $decided->where('status', 'verified')->sum('amount'),
                'rejected_count' => $decided->where('status', 'rejected')->count(),
                'pending_count' => $pending->count(),
                'pending_amount' => (float) $pending->sum('amount'),
            ],
        ];
    }

    private function managerName(CollectionReceipt $r): string
    {
        // the manager of the case's product (FOS Mapping), else the FOS default, else the collector's
        $fos = $r->case?->currentFos?->employee;
        $name = $fos?->mappingFor($r->case?->product, 'manager_name') ?: $r->collector?->officeDetails?->manager_name;

        return trim((string) $name) ?: 'No manager mapped';
    }

    /** Manager checking sheet: one row per receipt, grouped by Manager (FOS Mapping). ?status=pending|verified|rejected|all, ?manager= */
    public function managerCheckingDownload(Request $request)
    {
        $request->validate(['status' => ['nullable', 'in:pending,verified,rejected,all'], 'manager' => ['nullable', 'string', 'max:150']]);
        [$from, $to] = $this->dates($request);
        $status = $request->input('status', 'pending');
        $visible = CollectionCase::visibleTo($request->user())->select('id');

        $rows = CollectionReceipt::query()
            ->whereIn('case_id', $visible)
            ->whereDate('collected_on', '>=', $from->toDateString())->whereDate('collected_on', '<=', $to->toDateString())
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->with(['case.currentFos.employee.officeDetails', 'case.currentFos.employee.productManagers', 'case.productManager', 'collector.officeDetails'])
            ->orderBy('id')->get()
            ->map(fn ($r) => [$this->managerName($r), $r])
            ->when($request->filled('manager'), fn ($c) => $c->filter(fn ($p) => $p[0] === $request->manager))
            ->sortBy(fn ($p) => $p[0] . str_pad((string) $p[1]->id, 12, '0', STR_PAD_LEFT));

        $label = ['verified' => 'Approved', 'pending' => 'Pending Approval', 'rejected' => 'Rejected'];
        $book = new SimpleXlsx('manager-checking', [
            'Trid', 'Loan No', 'Customer Name', 'Receipt No', 'Receipt Date', 'Paid Amount', 'Total Emi', 'Lpp', 'Cbc', 'Approval', 'Product Manager', 'Manager',
        ]);
        foreach ($rows as [$manager, $r]) {
            $c = $r->case;
            $book->addRow([$r->id, $c?->loan_account_no ?: $c?->case_no, $c?->customer_name, $r->receipt_no, $r->collected_on?->format('d-m-Y'),
                (float) $r->amount, $r->total_emi, $r->lpp_amount, $r->cbc_amount, $label[$r->status] ?? $r->status,
                $c?->productManager?->name_as_per_aadhaar, $manager]);
        }

        return $this->xlsx($book, 'Manager_Checking');
    }

    public function managerApproval(Request $request)
    {
        return view('reports.manager-approval', $this->approvalData($request));
    }

    public function managerApprovalDownload(Request $request)
    {
        $d = $this->approvalData($request);
        $book = new SimpleXlsx('manager-approval', [
            'Manager', 'Approved', 'Approved Amount', 'Rejected', 'Rejected Amount', 'Total Actioned', 'Avg Approval Time (hrs)', 'Last Action',
        ]);
        foreach ($d['managers'] as $m) {
            $book->addRow([$m['manager'], $m['approved_count'], $m['approved_amount'], $m['rejected_count'], $m['rejected_amount'],
                $m['total'], $m['avg_hours'], $m['last_action']?->format('d-m-Y H:i')]);
        }
        $book->addRow([]);
        $book->addRow(['Pending ageing', 'Receipts', 'Amount']);
        foreach ($d['aging'] as $a) {
            $book->addRow([$a['bucket'], $a['count'], $a['amount']]);
        }

        return $this->xlsx($book, 'Manager_Approval_Report');
    }

    // ------------------------------------------------------------------
    // Follow-up Summary report
    // ------------------------------------------------------------------
    private function followUpData(Request $request): array
    {
        [$from, $to] = $this->dates($request);
        $visible = CollectionCase::visibleTo($request->user())->select('id');

        $rows = FollowUp::query()
            ->whereIn('case_id', $visible)
            ->whereDate('due_date', '>=', $from->toDateString())->whereDate('due_date', '<=', $to->toDateString())
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->employee_id))
            ->when($request->filled('mode'), fn ($q) => $q->where('mode', $request->mode))
            ->with('employee:id,name_as_per_aadhaar')
            ->get(['id', 'employee_id', 'due_date', 'mode', 'status', 'outcome', 'promise_amount']);

        $isOverdue = fn ($f) => $f->status === 'pending' && $f->due_date->lt(today());

        $staff = $rows->groupBy(fn ($f) => $f->employee_id ?? 0)->map(function (Collection $g) use ($isOverdue) {
            $done = $g->where('status', 'completed');
            $valid = $g->where('status', '!=', 'cancelled')->count();

            return [
                'employee' => $g->first()->employee?->name_as_per_aadhaar ?? 'Unassigned',
                'total' => $g->count(),
                'completed' => $done->count(),
                'pending' => $g->where('status', 'pending')->count(),
                'overdue' => $g->filter($isOverdue)->count(),
                'cancelled' => $g->where('status', 'cancelled')->count(),
                'ptp' => $done->where('outcome', 'promise_to_pay')->count(),
                'ptp_amount' => (float) $done->where('outcome', 'promise_to_pay')->sum('promise_amount'),
                'paid' => $done->where('outcome', 'paid')->count(),
                'completion' => $valid ? round($done->count() / $valid * 100, 1) : 0.0,
            ];
        })->sortByDesc('total')->values();

        $done = $rows->where('status', 'completed');

        return [
            'from' => $from, 'to' => $to,
            'staff' => $staff,
            'outcomes' => collect(FollowUp::OUTCOMES)->map(fn ($label, $k) => ['label' => $label, 'count' => $done->where('outcome', $k)->count()])->values(),
            'modes' => collect(FollowUp::MODES)->map(fn ($label, $k) => ['label' => $label, 'count' => $rows->where('mode', $k)->count()])->values(),
            'totals' => [
                'total' => $rows->count(),
                'completed' => $done->count(),
                'pending' => $rows->where('status', 'pending')->count(),
                'overdue' => $rows->filter($isOverdue)->count(),
                'cancelled' => $rows->where('status', 'cancelled')->count(),
                'ptp_amount' => (float) $done->where('outcome', 'promise_to_pay')->sum('promise_amount'),
            ],
            'employees' => Employee::ofType(['FOS', 'TCO'])->orderBy('name_as_per_aadhaar')->get(['id', 'name_as_per_aadhaar']),
        ];
    }

    /** Request carrying the summary page's effective From / To (defaults filled in) and a valid Contact Mode only. */
    private function feedbackRequest(Request $request): Request
    {
        [$from, $to] = $this->dates($request);
        $r = clone $request;
        $r->merge([
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'mode' => array_key_exists((string) $request->input('mode'), \App\Http\Controllers\FollowUpController::FEEDBACK_MODES) ? $request->input('mode') : null,
        ]);

        return $r;
    }

    /** Columns of the Feedback Report (Feedback_Report.pdf layout), in order. */
    private const REPORT_CODES = [
        'Nc', 'Paid', 'Nitp', 'Moratorium', 'Oot', 'Ptp', 'Bp', 'Icc', 'Jobloss', 'Lmcb', 'Wrongcontact', 'Rtp', 'Exp', 'Adc',
        'Bizloss', 'Lien', 'Bpset', 'Dispute', 'Repo', 'Srreschedulement', 'Emailupd', 'Delaysalary', 'Clb', 'Sett', 'Skip',
    ];

    /** Which Feedback Report column each recorded outcome counts under ("Other" is an extra column, not in the PDF). */
    private const OUTCOME_CODE = [
        'no_answer' => 'Nc', 'paid' => 'Paid', 'promise_to_pay' => 'Ptp', 'callback' => 'Lmcb',
        'wrong_number' => 'Wrongcontact', 'refused' => 'Rtp', 'other' => 'Other',
    ];

    /** Completed follow-ups counted per employee and action code, with a Sum row. */
    private function feedbackReportData(Request $request): array
    {
        $r = $this->feedbackRequest($request);
        $r->merge(['status' => 'completed']);
        $columns = array_merge(self::REPORT_CODES, ['Other']);
        $blank = array_fill_keys($columns, 0);

        $people = [];
        app(\App\Http\Controllers\FollowUpController::class)->feedbackQuery($r)->reorder()
            ->chunkById(500, function ($chunk) use (&$people, $blank) {
                foreach ($chunk as $f) {
                    $name = ($f->employee ?? $f->case?->currentFos?->employee)?->name_as_per_aadhaar ?? 'Unassigned';
                    $people[$name] ??= $blank;
                    // a recorded PTP Master code counts under its own column; older rows fall back to the outcome
                    $col = $f->ptp_sub_code ? ucfirst(strtolower(preg_replace('/[^A-Za-z]/', '', $f->ptp_sub_code))) : (self::OUTCOME_CODE[$f->outcome] ?? 'Other');
                    $col = $col === 'Reschedulement' ? 'Srreschedulement' : $col;
                    $people[$name][array_key_exists($col, $blank) ? $col : 'Other']++;
                }
            });
        ksort($people);

        $rows = [];
        $sum = $blank;
        foreach ($people as $name => $counts) {
            $rows[] = ['name' => $name, 'counts' => $counts, 'total' => array_sum($counts)];
            foreach ($counts as $k => $n) {
                $sum[$k] += $n;
            }
        }

        return ['columns' => $columns, 'rows' => $rows, 'sum' => ['name' => 'Sum', 'counts' => $sum, 'total' => array_sum($sum)]];
    }

    public function followUpSummary(Request $request)
    {
        $fbRequest = $this->feedbackRequest($request);

        return view('reports.follow-up-summary', $this->followUpData($fbRequest) + [
            'feedbackReport' => $this->feedbackReportData($request),
            'feedbackModes' => \App\Http\Controllers\FollowUpController::FEEDBACK_MODES,
        ]);
    }

    public function followUpSummaryDownload(Request $request)
    {
        // ?format=report → the Feedback Report matrix (employee x action code) as Excel
        if ($request->input('format') === 'report') {
            $d = $this->feedbackReportData($request);
            $book = new SimpleXlsx('feedback-report', array_merge(['Name'], $d['columns'], ['Total']));
            foreach (array_merge($d['rows'], [$d['sum']]) as $row) {
                $book->addRow(array_merge([$row['name']], array_values($row['counts']), [$row['total']]));
            }

            return $this->xlsx($book, 'Feedback_Report');
        }

        // ?format=feedback → the Feedback_Download.xlsx layout (xlsx, or csv with &file=csv), same filters
        if ($request->input('format') === 'feedback') {
            $fbRequest = $this->feedbackRequest($request);
            $fbRequest->merge(['format' => $request->input('file')]);

            return app(\App\Http\Controllers\FollowUpController::class)->feedbackDownload($fbRequest);
        }

        $d = $this->followUpData($request);
        $book = new SimpleXlsx('follow-up-summary', [
            'Employee', 'Total', 'Completed', 'Pending', 'Overdue', 'Cancelled', 'Completion %', 'Promise to Pay', 'PTP Amount', 'Paid / Will Deposit',
        ]);
        foreach ($d['staff'] as $s) {
            $book->addRow([$s['employee'], $s['total'], $s['completed'], $s['pending'], $s['overdue'], $s['cancelled'],
                $s['completion'], $s['ptp'], $s['ptp_amount'], $s['paid']]);
        }
        $book->addRow([]);
        $book->addRow(['Outcome', 'Completed follow-ups']);
        foreach ($d['outcomes'] as $o) {
            $book->addRow([$o['label'], $o['count']]);
        }

        return $this->xlsx($book, 'Follow_Up_Summary');
    }

    private function xlsx(SimpleXlsx $book, string $name)
    {
        $tmp = tempnam(sys_get_temp_dir(), 'rep');
        $book->save($tmp);

        return response()->download($tmp, $name . '_' . now()->format('Ymd_His') . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
