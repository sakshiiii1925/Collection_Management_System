<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\FollowUp;
use App\Models\PtpMaster;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Validation\Rule;

class FollowUpController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:followups.view', only: ['index', 'feedback', 'feedbackDownload']),
            new Middleware('permission:followups.create', only: ['store', 'addFeedback']),
            new Middleware('permission:followups.edit', only: ['complete', 'cancel', 'updateResponse']),
        ];
    }

    public function index(Request $request)
    {
        $tab = 'all'; // no Overdue / Today / Upcoming / Completed tabs: every follow-up is listed
        $visitOnly = (bool) $request->route('visitOnly');
        if ($visitOnly) {
            $request->merge(['mode' => 'visit']); // List Visit page: field visits only
        }
        $visible = CollectionCase::visibleTo($request->user())->select('id');

        $base = FollowUp::query()->whereIn('case_id', $visible)
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->employee_id))
            ->when(array_key_exists((string) $request->input('mode'), self::FEEDBACK_MODES), fn ($q) => $q->where('mode', $request->input('mode')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('due_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('due_date', '<=', $request->input('to')))
            ->when($request->filled('finance_name'), fn ($q) => $q->whereHas('case', fn ($c) => $c->where('finance_name', $request->input('finance_name'))))
            ->when($request->filled('product'), fn ($q) => $q->whereHas('case', fn ($c) => $c->where('product', $request->input('product'))))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->search) . '%';
                $q->whereHas('case', fn ($c) => $c->where('customer_name', 'like', $term)->orWhere('loan_account_no', 'like', $term)
                    ->orWhere('case_no', 'like', $term)->orWhere('mobile', 'like', $term));
            });


        $followUps = (clone $base)
            ->with(['case.latestFeedback.ptpMaster', 'employee.officeDetails', 'ptpMaster'])
            ->when($tab === 'overdue', fn ($q) => $q->overdue()->orderBy('due_date'))
            ->when($tab === 'today', fn ($q) => $q->dueToday())
            ->when($tab === 'upcoming', fn ($q) => $q->pending()->whereDate('due_date', '>', today())->orderBy('due_date'))
            ->when($tab === 'completed', fn ($q) => $q->where('status', 'completed')->latest('completed_at'))
            ->when($tab === 'all', fn ($q) => $q->latest('due_date'));

        if (\App\Support\TableExport::wants($request)) {
            return $this->downloadList($request, $followUps->with(['case.agency', 'case.currentFos.employee'])->reorder()->orderBy('follow_ups.id'));
        }

        $followUps = $followUps->with(['case.agency', 'case.currentFos.employee'])->paginate(20)->withQueryString();
        $rows = $this->feedbackRows($followUps->getCollection()); // same order as the page; one row per follow-up

        return view('followups.index', [
            'followUps' => $followUps,
            'rows' => $rows,
            'columns' => self::LIST_COLUMNS,
            'tab' => $tab,
            'modes' => self::FEEDBACK_MODES,
            'visitOnly' => $visitOnly,
            'finances' => \App\Models\EmployeeOfficeDetail::FINANCES,
            'products' => \App\Models\EmployeeOfficeDetail::PRODUCTS,
            'staff' => Employee::ofType(['FOS', 'TCO'])->orderBy('name_as_per_aadhaar')->get(['id', 'name_as_per_aadhaar']),
        ]);
    }

    /** Schedule a follow-up on a case. */
    public function store(Request $request, CollectionCase $case)
    {
        $this->authorizeCase($case);

        $data = $request->validate([
            'due_date' => ['required', 'date', 'after_or_equal:today'],
            'mode' => ['required', Rule::in(array_keys(FollowUp::MODES))],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        // Default the owner: the caller if they're FOS/TCO, else whoever the case is allocated to
        $data['employee_id'] = $data['employee_id']
            ?? $this->currentEmployeeId()
            ?? $case->currentAllocations()->orderByRaw("role_type = 'FOS' desc")->value('employee_id');

        $case->followUps()->create($data + ['status' => 'pending', 'created_by' => $request->user()->id]);

        return back()->with('success', 'Follow-up scheduled.');
    }

    /** Record the result of a follow-up; optionally schedule the next one. */
    public function complete(Request $request, FollowUp $followUp)
    {
        $this->authorizeCase($followUp->case);
        abort_unless($followUp->status === 'pending', 422, 'This follow-up is already closed.');

        // The result is a PTP Master code: TC codes for a tele caller, FV codes for a FOS (CF codes for both)
        $role = $this->followUpRole($followUp);
        $data = $request->validate([
            'ptp_master_id' => ['required', Rule::exists('ptp_masters', 'id')->whereIn('type', $this->ptpTypes($role))],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'promise_date' => ['nullable', 'date', 'after_or_equal:today'],
            'promise_amount' => ['nullable', 'numeric', 'min:1'],
            'next_due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $ptp = PtpMaster::findOrFail($data['ptp_master_id']);
        $data['outcome'] = PtpMaster::outcomeFor($ptp->sub_code);
        // a promise needs its date and amount, whatever the form sent
        if ($data['outcome'] === 'promise_to_pay' && (empty($data['promise_date']) || empty($data['promise_amount']))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['promise_date' => 'Promise date is required for a PTP code.', 'promise_amount' => 'Promise amount is required for a PTP code.']);
        }

        $paid = $data['outcome'] === 'paid' ? $this->validatedPaid($request, $followUp->case) : null;

        \Illuminate\Support\Facades\DB::transaction(fn () => $followUp->update([
            'status' => 'completed',
            'outcome' => $data['outcome'],
            'ptp_master_id' => $ptp->id,
            'ptp_sub_code' => $ptp->sub_code,
            'remarks' => $data['remarks'] ?? $followUp->remarks,
            'promise_date' => $data['outcome'] === 'promise_to_pay' ? $data['promise_date'] : null,
            'promise_amount' => $data['outcome'] === 'promise_to_pay' ? $data['promise_amount'] : null,
            'completed_at' => now(),
        ]));

        $case = $followUp->case;
        $updates = ['last_follow_up_on' => today()];
        $case->update($updates);

        if ($paid) {
            $this->createPaidReceipt($paid, $case, $followUp->employee_id ?? $this->currentEmployeeId(), $request->user()->id, $followUp);
        }

        if (! empty($data['next_due_date'])) {
            $case->followUps()->create([
                'employee_id' => $followUp->employee_id,
                'due_date' => $data['next_due_date'],
                'mode' => $followUp->mode,
                'status' => 'pending',
                'created_by' => $request->user()->id,
            ]);
        }

        return back()->with('success', $paid ? 'Follow-up recorded. The payment is now in Collections, waiting for approval.' : 'Follow-up recorded.');
    }

    /** Allocation-wise feedback: record a call / visit result straight on an allocated case (no scheduled follow-up needed). */
    public function addFeedback(Request $request, CollectionCase $case)
    {
        $this->authorizeCase($case);

        // Only the TCO / FOS the case is allocated to may add a customer response; every other role just views them.
        $role = FollowUp::responderRole($request->user());
        abort_unless($role, 403, 'Only the allocated TCO / FOS can add a customer response.');
        $me = Employee::where('user_id', $request->user()->id)->firstOrFail();
        abort_unless(
            $case->currentAllocations()->where('role_type', $role)->where('employee_id', $me->id)->exists(),
            403,
            'This case is not allocated to you.'
        );
        $myType = $role;

        $data = $request->validate([
            'ptp_master_id' => ['required', Rule::exists('ptp_masters', 'id')->whereIn('type', $this->ptpTypes($role))],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'promise_date' => ['nullable', 'date', 'after_or_equal:today'],
            'promise_amount' => ['nullable', 'numeric', 'min:1'],
            'next_due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ]);

        $ptp = PtpMaster::findOrFail($data['ptp_master_id']);
        $outcome = PtpMaster::outcomeFor($ptp->sub_code);
        if ($outcome === 'promise_to_pay' && (empty($data['promise_date']) || empty($data['promise_amount']))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'promise_date' => 'Promise date is required for a PTP code.', 'promise_amount' => 'Promise amount is required for a PTP code.']);
        }

        $employeeId = ($myType === $role ? $me?->id : null)
            ?? $case->currentAllocations()->where('role_type', $role)->value('employee_id');
        $paid = $outcome === 'paid' ? $this->validatedPaid($request, $case) : null;

        \Illuminate\Support\Facades\DB::transaction(function () use ($case, $employeeId, $role, $outcome, $ptp, $data, $request, $paid) {
        $followUp = $case->followUps()->create([
            'employee_id' => $employeeId,
            'due_date' => today(),
            'mode' => $role === 'FOS' ? 'visit' : 'call',
            'status' => 'completed',
            'outcome' => $outcome,
            'ptp_master_id' => $ptp->id,
            'ptp_sub_code' => $ptp->sub_code,
            'remarks' => $data['remarks'] ?? null,
            'promise_date' => $outcome === 'promise_to_pay' ? $data['promise_date'] : null,
            'promise_amount' => $outcome === 'promise_to_pay' ? $data['promise_amount'] : null,
            'completed_at' => now(),
            'created_by' => $request->user()->id,
        ]);

        $updates = ['last_follow_up_on' => today()];
        $case->update($updates);

        if ($paid) {
            $this->createPaidReceipt($paid, $case, $employeeId, $request->user()->id, $followUp);
        }

        if (! empty($data['next_due_date'])) {
            $case->followUps()->create([
                'employee_id' => $employeeId, 'due_date' => $data['next_due_date'],
                'mode' => $role === 'FOS' ? 'visit' : 'call', 'status' => 'pending', 'created_by' => $request->user()->id,
            ]);
        }
        });

        return back()->with('success', $paid ? 'Feedback saved. The payment is now in Collections, waiting for approval.' : 'Feedback saved.');
    }

    /** A PAID code needs the money details; checked before anything is saved. Same balance rule as Collections > Add Receipt. */
    private function validatedPaid(Request $request, CollectionCase $case): array
    {
        $paid = $request->validate([
            'paid_amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'paid_mode' => ['required', Rule::in(array_keys(\App\Models\CollectionReceipt::MODES))],
            'paid_reference' => ['nullable', 'required_unless:paid_mode,cash', 'string', 'max:80'],
        ], [
            'paid_amount.required' => 'Enter the paid amount for a PAID code.',
            'paid_reference.required_unless' => 'A reference / cheque / UTR number is required for non-cash payments.',
        ]);

        $open = $case->balance() - (float) $case->receipts()->where('status', 'pending')->sum('amount');
        if ((float) $paid['paid_amount'] > $open + 0.001) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'paid_amount' => 'Amount exceeds the remaining balance of ₹' . number_format(max($open, 0), 2) . ' (including receipts awaiting verification).',
            ]);
        }

        return $paid;
    }

    /** The PAID result becomes a pending collection receipt, so it shows in Collections for the manager to verify. */
    private function createPaidReceipt(array $paid, CollectionCase $case, ?int $employeeId, int $userId, FollowUp $followUp): void
    {
        \App\Models\CollectionReceipt::create([
            'receipt_no' => \App\Models\CollectionReceipt::nextNumber(),
            'case_id' => $case->id,
            'collected_by' => $employeeId,
            'amount' => $paid['paid_amount'],
            'mode' => $paid['paid_mode'],
            'reference_no' => $paid['paid_reference'] ?? null,
            'collected_on' => today(),
            'status' => 'pending',
            'remarks' => \Illuminate\Support\Str::limit(trim('Via PTP ' . $followUp->ptp_sub_code . ($followUp->remarks ? ' - ' . $followUp->remarks : '')), 250, ''),
            'created_by' => $userId,
        ]);
    }

    /** TCO or FOS: the assigned employee's office type, else the logged-in employee's; null (admin) = all codes. */
    private function followUpRole(FollowUp $followUp): ?string
    {
        $employee = $followUp->employee ?? Employee::where('user_id', auth()->id())->first();
        $type = strtoupper((string) $employee?->officeDetails?->employee_type);

        return isset(PtpMaster::TYPES_BY_ROLE[$type]) ? $type : null;
    }

    private function ptpTypes(?string $role): array
    {
        return PtpMaster::TYPES_BY_ROLE[$role] ?? array_merge(...array_values(PtpMaster::TYPES_BY_ROLE));
    }

    /**
     * Edit the response of a follow-up (Call Response / Visit Response pages): result code, remarks, promise date and amount.
     * A follow-up that is still pending becomes completed. A payment cannot be added here (use Record result on the list).
     */
    public function updateResponse(Request $request, FollowUp $followUp)
    {
        $this->authorizeCase($followUp->case);
        abort_if($followUp->status === 'cancelled', 422, 'A cancelled follow-up cannot be edited.');

        $data = $request->validate([
            'ptp_master_id' => ['required', Rule::exists('ptp_masters', 'id')->whereIn('type', $this->ptpTypes($this->followUpRole($followUp)))],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'promise_date' => ['nullable', 'date'],
            'promise_amount' => ['nullable', 'numeric', 'min:1'],
        ]);

        $ptp = PtpMaster::findOrFail($data['ptp_master_id']);
        $outcome = PtpMaster::outcomeFor($ptp->sub_code);
        $messages = [];
        if ($outcome === 'promise_to_pay' && empty($data['promise_date'])) {
            $messages['promise_date'] = 'Promise date is required for a PTP code.';
        }
        if ($outcome === 'promise_to_pay' && empty($data['promise_amount'])) {
            $messages['promise_amount'] = 'Promise amount is required for a PTP code.';
        }
        if ($outcome === 'paid' && $followUp->outcome !== 'paid') {
            $messages['ptp_master_id'] = 'A payment must be recorded with Record result on the follow-up list, so it reaches Collections.';
        }
        if ($messages) {
            throw \Illuminate\Validation\ValidationException::withMessages($messages);
        }

        $wasPending = $followUp->status === 'pending';
        $followUp->update([
            'status' => 'completed',
            'outcome' => $outcome,
            'ptp_master_id' => $ptp->id,
            'ptp_sub_code' => $ptp->sub_code,
            'remarks' => $data['remarks'] ?? null,
            'promise_date' => $outcome === 'promise_to_pay' ? $data['promise_date'] : null,
            'promise_amount' => $outcome === 'promise_to_pay' ? $data['promise_amount'] : null,
            'completed_at' => $followUp->completed_at ?? now(),
        ]);
        if ($wasPending) {
            $followUp->case->update(['last_follow_up_on' => today()]);
        }

        return back()->with('success', 'Response updated.');
    }

    public function cancel(FollowUp $followUp)
    {
        $this->authorizeCase($followUp->case);
        abort_unless($followUp->status === 'pending', 422, 'This follow-up is already closed.');

        $followUp->update(['status' => 'cancelled']);

        return back()->with('success', 'Follow-up cancelled.');
    }

    // ------------------------------------------------------------------
    // Follow-up feedback download
    // ------------------------------------------------------------------
    /** Action code shown for each outcome. */
    private const ACTION_CODES = [
        'promise_to_pay' => 'PTP', 'paid' => 'PAID', 'callback' => 'CB', 'no_answer' => 'NC',
        'wrong_number' => 'WN', 'refused' => 'RTP', 'other' => 'OTH',
    ];

    /** Columns of the Follow-up List (List Visit) page and its download: row key => heading shown. */
    public const LIST_COLUMNS = [
        'Loan No' => 'Loan No', 'Srno' => 'Srno', 'Customer Name' => 'Customer Name', 'Visit Date' => 'Visit Date',
        'Person Contacted' => 'Person Contacted', 'Contact Place' => 'Contact Place', 'Action Code' => 'Action Code',
        'Remark' => 'Remark', 'Followup Date' => 'Followup Date', 'Action Amount' => 'Action Amount', 'Contact Mode' => 'Contact Mode',
        'Contact No' => 'Contact No', 'Agency Id' => 'Agency Id', 'Total EMI' => 'Total  EMI',
        'TCO/FOS Name' => 'TCO/FOS Name', 'Finance' => 'Finance', 'Product' => 'Product',
    ];

    /** Excel / CSV of the Follow-up List in the LIST_COLUMNS layout (every row the filters match). */
    private function downloadList(Request $request, $query)
    {
        $keys = array_keys(self::LIST_COLUMNS);
        $heads = array_values(self::LIST_COLUMNS);
        $name = 'Followup_List_' . now()->format('Ymd_His');
        $line = fn (array $row) => array_map(function ($k) use ($row) {
            $v = $row[$k] ?? null;

            return is_string($v) && preg_match('/^[=+\-@]/', $v) && ! is_numeric($v) ? "'" . $v : $v; // formula-injection guard
        }, $keys);

        if ($request->query('download') === 'csv') {
            return response()->streamDownload(function () use ($query, $heads, $line) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, $heads);
                $query->chunk(500, function ($chunk) use ($out, $line) {
                    foreach ($this->feedbackRows($chunk) as $row) {
                        fputcsv($out, $line($row));
                    }
                });
                fclose($out);
            }, $name . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $book = new \App\Support\SimpleXlsx('followup-list', $heads);
        $query->chunk(500, function ($chunk) use ($book, $line) {
            foreach ($this->feedbackRows($chunk) as $row) {
                $book->addRow($line($row));
            }
        });
        $tmp = tempnam(sys_get_temp_dir(), 'fl');
        $book->save($tmp);

        return response()->download($tmp, $name . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /** Status tabs of the Visit Response page. */
    public const FEEDBACK_TABS = ['overdue' => ['Overdue', 'danger'], 'today' => ['Today', 'warning'], 'upcoming' => ['Upcoming', 'info'], 'completed' => ['Completed', 'success']];

    /** Narrow a follow-up query to one tab (overdue / today / upcoming / completed). */
    private function applyFeedbackTab($q, ?string $tab)
    {
        return match ($tab) {
            'overdue' => $q->overdue(),
            'today' => $q->dueToday(),
            'upcoming' => $q->pending()->whereDate('due_date', '>', today()),
            'completed' => $q->where('status', 'completed'),
            default => $q,
        };
    }

    public function feedbackQuery(Request $request, bool $withTab = true)
    {
        // Filters: Loan No, From / To date and Contact Mode. With no dates / status given, every feedback is included
        $from = $request->input('from') ?: ($request->filled('to') ? '1900-01-01' : null); // only a To date = everything up to it
        $to = $request->input('to') ?: $request->input('from');
        $status = in_array($request->input('status'), ['completed', 'pending', 'all'], true) ? $request->input('status') : 'all';
        // the day a contact happened: completion day, or the scheduled day for one not done yet
        $day = 'COALESCE(DATE(completed_at), due_date)';

        return FollowUp::query()
            ->whereIn('case_id', CollectionCase::visibleTo($request->user())->select('id'))
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($withTab && array_key_exists((string) $request->input('tab'), self::FEEDBACK_TABS), fn ($q) => $this->applyFeedbackTab($q, $request->input('tab')))
            ->when($from, fn ($q) => $q->whereRaw("{$day} BETWEEN ? AND ?", [$from, $to ?: $from]))
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->employee_id))
            ->when(array_key_exists((string) $request->input('mode'), self::FEEDBACK_MODES), fn ($q) => $q->where('mode', $request->input('mode')))
            ->when($request->filled('action_code'), fn ($q) => $q->where(fn ($w) => $w->where('ptp_sub_code', $request->action_code)
                ->orWhere(fn ($o) => $o->whereNull('ptp_sub_code')->where('outcome', array_search($request->action_code, self::ACTION_CODES, true) ?: '-'))))
            ->when($request->filled('finance_name'), fn ($q) => $q->whereHas('case', fn ($c) => $c->where('finance_name', $request->finance_name)))
            ->when($request->filled('product'), fn ($q) => $q->whereHas('case', fn ($c) => $c->where('product', $request->product)))
            ->when($request->filled('loan_no'), fn ($q) => $q->whereHas('case', fn ($c) => $c->where('loan_account_no', trim($request->loan_no))))
            ->with(['case.agency', 'case.currentFos.employee', 'employee', 'ptpMaster'])
            ->orderByRaw("{$day}")->orderBy('id');
    }

    /** Day a follow-up counts for: completion day when done, otherwise its scheduled day. */
    private function feedbackDay(FollowUp $f): string
    {
        return ($f->completed_at ?? $f->due_date)->toDateString();
    }

    /** Turn follow-ups into download rows (column heading => value). Srno and next follow-up date are worked out per loan. */
    public function feedbackRows(Collection $followUps): array
    {
        // every follow-up of these loans, in the order they happened
        $siblings = FollowUp::whereIn('case_id', $followUps->pluck('case_id')->unique())
            ->get(['id', 'case_id', 'status', 'due_date', 'completed_at'])
            ->groupBy('case_id')
            ->map(fn ($g) => $g->sortBy(fn ($x) => [$this->feedbackDay($x), $x->id])->values());

        $rows = [];
        foreach ($followUps as $f) {
            $c = $f->case;
            $list = $siblings[$f->case_id] ?? collect();
            $pos = $list->search(fn ($x) => $x->id === $f->id);
            $done = $list->filter(fn ($x) => $x->status === 'completed')->values();
            $srno = $f->status === 'completed' ? ($done->search(fn ($x) => $x->id === $f->id) + 1) : null;
            $nextDay = $pos === false ? null : ($list[$pos + 1] ?? null)?->due_date?->toDateString();
            // a follow-up not done yet shows the day it is scheduled for
            $nextDay = $f->status === 'pending' ? $f->due_date->toDateString() : ($f->promise_date?->toDateString() ?? $nextDay);

            // contact person / number are saved by the Follow-up Data Upload as "note (Contact: X, No. Y)"
            $note = (string) $f->remarks;
            $person = $phone = null;
            if (preg_match('/^(.*?)\s*\((?:Contact: ([^,)]*?))?(?:,\s*)?(?:No\. ([^)]*))?\)$/s', $note, $m) && trim(($m[2] ?? '') . ($m[3] ?? '')) !== '') {
                $note = $m[1];
                $person = trim($m[2] ?? '') ?: null;
                $phone = trim($m[3] ?? '') ?: null;
            }
            $date = fn (?string $v) => $v ? Carbon::parse($v)->format('d-m-Y') : null;
            $emp = $f->employee ?? $c?->currentFos?->employee;

            $rows[] = [
                'Loan No' => $c?->loan_account_no ?: $c?->case_no,
                'Srno' => $srno,
                'Customer Name' => $c?->customer_name,
                'Visit Date' => $f->status === 'completed' ? $date($this->feedbackDay($f)) : null,
                'Person Contacted' => $person,
                'Contact Place' => null, // not recorded anywhere yet
                // the PTP Master description in simple English (e.g. WRONG NUMBER) is shown instead of the short code; falls back to the code when there is no master row
                'Action Code' => trim((string) $f->ptpMaster?->remarks) ?: ($f->ptp_sub_code ?: (self::ACTION_CODES[$f->outcome] ?? null)),
                'Remark' => trim($note) ?: null,
                'Followup Date' => $date($nextDay),
                'Action Amount' => $f->promise_amount,
                'Contact Mode' => FollowUp::MODES[$f->mode] ?? $f->mode,
                'Contact No' => $phone,
                'Agency Id' => $c?->agency?->code ?: $c?->agency_id,
                'Total EMI' => $c?->emi_amount,
                'TCO/FOS Name' => $emp?->name_as_per_aadhaar,
                'Finance' => $c?->finance_name,
                'Product' => $c?->product,
            ];
        }

        return $rows;
    }

    /** Contact modes offered in the Feedback filters (besides "All"). */
    public const FEEDBACK_MODES = ['call' => 'Calling', 'visit' => 'Visit', 'confirmation' => 'Confirmation'];

    public const FEEDBACK_HEADINGS = [
        'Loan No', 'Srno', 'Customer Name', 'Visit Date', 'Person Contacted', 'Contact Place', 'Action Code', 'Remark',
        'Followup Date', 'Action Amount', 'Contact Mode', 'Contact No', 'Agency Id', 'Total EMI', 'TCO/FOS Name', 'Finance', 'Product',
    ];

    /** Columns of the Feedback Download file, exactly as in the Feedback_Download.xlsx format (note the two spaces in "Total  EMI"). */
    private const FEEDBACK_FILE_COLUMNS = [
        'Loan No' => 'Loan No', 'Srno' => 'Srno', 'Customer Name' => 'Customer Name', 'Visit Date' => 'Visit Date',
        'Person Contacted' => 'Person Contacted', 'Contact Place' => 'Contact Place', 'Action Code' => 'Action Code', 'Remark' => 'Remark',
        'Followup Date' => 'Followup Date', 'Action Amount' => 'Action Amount', 'Contact Mode' => 'Contact Mode', 'Contact No' => 'Contact No',
        'Agency Id' => 'Agency Id', 'Total EMI' => 'Total  EMI', 'TCO/FOS Name' => 'TCO/FOS Name', 'Finance' => 'Finance', 'Product' => 'Product',
    ];

    public function feedback(Request $request)
    {
        // Visit Response / Call Response pages: one contact mode only, one status tab at a time (default: Completed = the responses)
        $responseMode = $request->route('callOnly') ? 'call' : ($request->route('visitOnly') ? 'visit' : null);
        $visitOnly = $responseMode !== null; // "response page" flag used by the view for tabs and titles
        if ($visitOnly) {
            $request->merge(['mode' => $responseMode, 'tab' => array_key_exists((string) $request->input('tab'), self::FEEDBACK_TABS) || $request->input('tab') === 'all' ? $request->input('tab') : 'completed']);
        }
        $query = $this->feedbackQuery($request);
        $tabCounts = [];
        if ($visitOnly) {
            foreach (array_keys(self::FEEDBACK_TABS) as $t) {
                $tabCounts[$t] = $this->applyFeedbackTab($this->feedbackQuery($request, false)->reorder(), $t)->count();
            }
        }
        $page = (clone $query)->paginate(50)->withQueryString();

        // Loan No dropdown: every loan that has feedback (limited to the cases this user may see)
        $forLoans = clone $request;
        $forLoans->query->remove('loan_no');
        $forLoans->request->remove('loan_no');
        $loanNos = CollectionCase::whereIn('id', $this->feedbackQuery($forLoans)->reorder()->select('case_id'))
            ->whereNotNull('loan_account_no')->distinct()->orderBy('loan_account_no')->limit(2000)->pluck('loan_account_no');

        return view('followups.feedback', [
            'loanNos' => $loanNos,
            'visitOnly' => $visitOnly,
            'responseMode' => $responseMode,
            'tab' => $request->input('tab'),
            'tabCounts' => $tabCounts,
            'headings' => self::FEEDBACK_HEADINGS,
            'modes' => self::FEEDBACK_MODES,
            'rows' => $this->feedbackRows($page->getCollection()),
            'items' => $page->items(), // the follow-ups behind each row, same order (for the Edit button)
            'columns' => $visitOnly ? array_diff_key(self::LIST_COLUMNS, ['Remark' => true]) : array_combine(self::FEEDBACK_HEADINGS, self::FEEDBACK_HEADINGS),
            'paginator' => $page,
            'count' => (clone $query)->count(),
            'actionCodes' => self::ACTION_CODES,
            'finances' => \App\Models\EmployeeOfficeDetail::FINANCES,
            'products' => \App\Models\EmployeeOfficeDetail::PRODUCTS,
            'staff' => Employee::ofType(['FOS', 'TCO'])->orderBy('name_as_per_aadhaar')->get(['id', 'name_as_per_aadhaar']),
        ]);
    }

    /** Excel file in the Feedback_Download.xlsx layout (one sheet "feedback-download", 17 columns). */
    public function feedbackDownload(Request $request)
    {
        $query = $this->feedbackQuery($request);
        $keys = array_keys(self::FEEDBACK_FILE_COLUMNS);
        $name = 'Feedback_Download_' . now()->format('Ymd_His');

        if ($request->input('format') === 'csv') {
            return response()->streamDownload(function () use ($query, $keys) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, array_values(self::FEEDBACK_FILE_COLUMNS));
                $query->chunk(500, function ($chunk) use ($out, $keys) {
                    foreach ($this->feedbackRows($chunk) as $row) {
                        fputcsv($out, array_map(fn ($k) => $row[$k] ?? null, $keys));
                    }
                });
                fclose($out);
            }, $name . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $book = new \App\Support\SimpleXlsx('feedback-download', array_values(self::FEEDBACK_FILE_COLUMNS));
        $query->chunk(500, function ($chunk) use ($book, $keys) {
            foreach ($this->feedbackRows($chunk) as $row) {
                $book->addRow(array_map(fn ($k) => $row[$k] ?? null, $keys));
            }
        });
        $tmp = tempnam(sys_get_temp_dir(), 'fb');
        $book->save($tmp);

        return response()->download($tmp, $name . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
