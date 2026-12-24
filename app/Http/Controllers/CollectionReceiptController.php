<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\CollectionReceipt;
use App\Models\Employee;
use App\Support\SimpleXlsx;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CollectionReceiptController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:collections.view', only: ['index', 'daily', 'pending', 'approved', 'sheet']),
            new Middleware('permission:collections.create', only: ['create', 'store']),
            new Middleware('permission:collections.edit', only: ['destroy']),
            new Middleware('permission:collections.verify', only: ['verify', 'reject', 'bulkVerify', 'approval', 'approvalShow', 'approvalSave']),
            new Middleware('permission:collections.export', only: ['export', 'dailyExport', 'cashFormatExport']),
        ];
    }

    private function filtered(Request $request)
    {
        $visible = CollectionCase::visibleTo($request->user())->select('id');

        return CollectionReceipt::query()
            ->whereIn('case_id', $visible)
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->search) . '%';
                $q->where(fn ($w) => $w->where('receipt_no', 'like', $term)
                    ->orWhere('approved_by_name', 'like', $term)
                    ->orWhereHas('case', fn ($c) => $c->where('case_no', 'like', $term)->orWhere('loan_account_no', 'like', $term)->orWhere('customer_name', 'like', $term)->orWhere('mobile', 'like', $term)));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('mode'), fn ($q) => $q->where('mode', $request->mode))
            ->when($request->filled('collected_by'), fn ($q) => $q->where('collected_by', $request->collected_by))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('collected_on', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('collected_on', '<=', $request->to));
    }

    public function index(Request $request)
    {
        $totals = [
            'verified' => (clone $this->filtered($request))->where('status', 'verified')->sum('amount'),
            'pending' => (clone $this->filtered($request))->where('status', 'pending')->sum('amount'),
            'pending_count' => (clone $this->filtered($request))->where('status', 'pending')->count(),
        ];

        return view('collections.index', [
            'receipts' => $this->filtered($request)->with(['case', 'collector'])->latest('id')->paginate(20)->withQueryString(),
            'totals' => $totals,
            'staff' => Employee::ofType(['FOS', 'TCO'])->orderBy('name_as_per_aadhaar')->get(['id', 'name_as_per_aadhaar']),
        ]);
    }

    public function create(Request $request)
    {
        $case = $request->filled('case')
            ? CollectionCase::visibleTo($request->user())->active()->findOrFail($request->case)
            : null;

        return view('collections.form', [
            'selectedCase' => $case,
            'balance' => $case?->balance(),
            'cases' => $case ? collect() : CollectionCase::visibleTo($request->user())->active()->orderBy('case_no')->limit(500)->get(['id', 'case_no', 'customer_name']),
            'staff' => Employee::ofType(['FOS', 'TCO'])->orderBy('name_as_per_aadhaar')->get(['id', 'name_as_per_aadhaar']),
            'myEmployeeId' => $this->currentEmployeeId(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'case_id' => ['required', 'exists:collection_cases,id'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'mode' => ['required', Rule::in(array_keys(CollectionReceipt::MODES))],
            'reference_no' => ['nullable', 'required_unless:mode,cash', 'string', 'max:80'],
            'collected_on' => ['required', 'date', 'before_or_equal:today'],
            'collected_by' => ['nullable', 'exists:employees,id'],
            'remarks' => ['nullable', 'string', 'max:255'],
            'collection_mode' => ['nullable', Rule::in(array_keys(CollectionReceipt::COLLECTION_MODES))],
            'online_mode' => ['nullable', Rule::in(array_keys(CollectionReceipt::ONLINE_MODES))],
            'payee_type' => ['nullable', Rule::in(array_keys(CollectionReceipt::PAYEE_TYPES))],
            'receipt_type' => ['nullable', Rule::in(array_keys(CollectionReceipt::RECEIPT_TYPES))],
            'no_of_emi' => ['nullable', 'integer', 'min:0', 'max:999'],
            'total_emi' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'cbc_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'lpp_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'other_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'fc_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'settlement_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'loan_reenter_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'cheque_date' => ['nullable', 'date'],
            'cheque_no' => ['nullable', 'string', 'max:40'],
            'micr_no' => ['nullable', 'string', 'max:40'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'repo_date' => ['nullable', 'date'],
            'repo_kit_no' => ['nullable', 'string', 'max:60'],
            'parking_date' => ['nullable', 'date'],
            'yard_name' => ['nullable', 'string', 'max:120'],
            'vehicle_model' => ['nullable', 'string', 'max:120'],
            'vehicle_reg_no' => ['nullable', 'string', 'max:40'],
            'vehicle_engine_no' => ['nullable', 'string', 'max:60'],
            'chassis_no' => ['nullable', 'string', 'max:60'],
            'repo_col_type' => ['nullable', 'string', 'max:60'],
            'repo_team' => ['nullable', 'string', 'max:120'],
            'vehicle_handover' => ['nullable', 'boolean'],
        ], ['reference_no.required_unless' => 'A reference / cheque / UTR number is required for non-cash payments.']);

        $case = CollectionCase::visibleTo($request->user())->active()->find($data['case_id']);
        if (! $case) {
            throw ValidationException::withMessages(['case_id' => 'This case is closed or not available to you.']);
        }

        // Pending receipts count against the balance so the same money isn't entered twice
        $open = $case->balance() - (float) $case->receipts()->where('status', 'pending')->sum('amount');
        if ((float) $data['amount'] > $open + 0.001) {
            throw ValidationException::withMessages([
                'amount' => 'Amount exceeds the remaining balance of ₹' . number_format(max($open, 0), 2) . ' (including receipts awaiting verification).',
            ]);
        }

        $data['collected_by'] = $data['collected_by'] ?? $this->currentEmployeeId();

        $receipt = DB::transaction(fn () => CollectionReceipt::create($data + [
            'receipt_no' => CollectionReceipt::nextNumber(),
            'status' => 'pending',
            'created_by' => $request->user()->id,
        ]));

        return redirect()->route('cases.show', $case)
            ->with('success', "Collection {$receipt->receipt_no} recorded and sent for verification.");
    }

    public function verify(Request $request, CollectionReceipt $receipt)
    {
        $this->authorizeCase($receipt->case);
        $data = $this->approvalInput($request);

        if ($receipt->status !== 'pending') {
            return back()->withErrors(['receipt' => 'Only pending receipts can be verified.']);
        }

        $case = $receipt->case;
        if ((float) $receipt->amount > $case->balance() + 0.001) {
            return back()->withErrors(['receipt' => "{$receipt->receipt_no} exceeds the case's remaining balance (other receipts were verified first). Reject it or correct the case amount."]);
        }

        $this->approveReceipt($receipt, $case, $request, $data);

        return back()->with('success', "{$receipt->receipt_no} verified.");
    }

    /** Optional extras on every approval: who approved (free text) and an explicit case status. */
    private function approvalInput(Request $request): array
    {
        return $request->validate([
            'approved_by_name' => ['nullable', 'string', 'max:120'],
            'case_status' => ['nullable', Rule::in(array_keys(CollectionCase::STATUSES))],
        ]);
    }

    /**
     * Approve one receipt. Manager and TCO (tele caller) approve the same receipt record, so an approval by either is
     * visible to both. Records who approved. The case status follows the collections, unless a "case status"
     * (Stable / Rollback / Normal / Flow) is chosen at approval.
     */
    private function approveReceipt(CollectionReceipt $receipt, CollectionCase $case, Request $request, array $data): void
    {
        $user = $request->user();
        $default = Employee::where('user_id', $user->id)->value('name_as_per_aadhaar') ?: $user->name;
        $name = trim((string) ($data['approved_by_name'] ?? '')) ?: $default;

        DB::transaction(function () use ($receipt, $case, $user, $name, $data) {
            $receipt->update([
                'status' => 'verified', 'verified_by' => $user->id, 'verified_at' => now(),
                'approved_by_name' => $name,
                'approved_by_role' => $user->getRoleNames()->first(),
            ]);
            $this->applyChosenStatus($case, $data['case_status'] ?? null);
        });
    }

    /**
     * The status picked in the "Case Status" dropdown when approving. Left on Auto it follows the collections
     * (CollectionCase::resolutionStatus); a picked status is set after the receipt is saved, so it is not recomputed away.
     */
    private function applyChosenStatus(CollectionCase $case, ?string $status): void
    {
        if ($status && isset(CollectionCase::STATUSES[$status])) {
            CollectionCase::find($case->id)?->update(['status' => $status]);
        }
    }

    public function reject(Request $request, CollectionReceipt $receipt)
    {
        $this->authorizeCase($receipt->case);
        $request->validate(['remarks' => ['required', 'string', 'max:255']], ['remarks.required' => 'Give a reason for rejecting the receipt.']);

        if ($receipt->status !== 'pending') {
            return back()->withErrors(['receipt' => 'Only pending receipts can be rejected.']);
        }

        $receipt->update([
            'status' => 'rejected', 'verified_by' => $request->user()->id, 'verified_at' => now(),
            'remarks' => $request->remarks,
        ]);

        return back()->with('success', "{$receipt->receipt_no} rejected.");
    }

    /** Only receipts still awaiting verification can be removed (data-entry mistakes). */
    public function destroy(CollectionReceipt $receipt)
    {
        $this->authorizeCase($receipt->case);

        if ($receipt->status !== 'pending') {
            return back()->withErrors(['receipt' => 'Verified or rejected receipts cannot be deleted.']);
        }

        $receipt->delete();

        return back()->with('success', 'Receipt deleted.');
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request)->with(['case', 'collector'])->latest('id');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Receipt No', 'Date', 'Case No', 'Customer', 'Amount', 'Mode', 'Reference', 'Collected By', 'Status']);
            // stop text such as =HYPERLINK(...) from running as a formula when the file is opened in Excel
            $safe = fn ($v) => (is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) && ! is_numeric($v)) ? "'" . $v : $v;
            $query->chunk(500, function ($rows) use ($out, $safe) {
                foreach ($rows as $r) {
                    fputcsv($out, array_map($safe, [
                        $r->receipt_no, $r->collected_on->format('Y-m-d'), $r->case?->case_no, $r->case?->customer_name,
                        $r->amount, $r->mode, $r->reference_no, $r->collector?->name_as_per_aadhaar, $r->status,
                    ]));
                }
            });
            fclose($out);
        }, 'collections_' . now()->format('Ymd_His') . '.csv', ['Content-Type' => 'text/csv']);
    }

    // ------------------------------------------------------------------
    // Pending for Approval / Approved Collection lists
    // ------------------------------------------------------------------
    /** Shared filters of the two lists (finance, product, loan no, collector, dates, payment mode). */
    private function listQuery(Request $request, ?string $status)
    {
        return $this->filtered($request)
            ->when($status !== null, fn ($q) => $q->where('status', $status))
            ->when($request->filled('finance_name'), fn ($q) => $q->whereHas('case', fn ($c) => $c->where('finance_name', $request->finance_name)))
            ->when($request->filled('product'), fn ($q) => $q->whereHas('case', fn ($c) => $c->where('product', $request->product)))
            ->when($request->filled('loan_no'), fn ($q) => $q->whereHas('case', fn ($c) => $c->where('loan_account_no', 'like', '%' . trim($request->loan_no) . '%')))
            ->when($request->filled('bucket'), fn ($q) => $q->whereHas('case', fn ($c) => $c->where('bucket', $request->bucket)))
            ->when($request->filled('case_status'), fn ($q) => $q->whereHas('case', fn ($c) => $c->where('status', $request->case_status)))
            ->when($request->filled('branch_id'), fn ($q) => $q->whereHas('case', fn ($c) => $c->where('branch_id', $request->branch_id)))
            ->when($request->filled('collection_mode'), fn ($q) => $q->where('collection_mode', $request->collection_mode))
            ->when($request->filled('receipt_type'), fn ($q) => $q->where('receipt_type', $request->receipt_type))
            ->when($request->filled('approved_by'), function ($q) use ($request) {
                $term = '%' . trim($request->approved_by) . '%';
                $q->where(fn ($w) => $w->where('approved_by_name', 'like', $term)->orWhereHas('verifier', fn ($u) => $u->where('name', 'like', $term)));
            })
            ->when($request->filled('amount_min'), fn ($q) => $q->where('amount', '>=', (float) $request->amount_min))
            ->when($request->filled('amount_max'), fn ($q) => $q->where('amount', '<=', (float) $request->amount_max))
            ->with(['case.currentFos.employee', 'case.currentTco.employee', 'case.productManager', 'case.branch', 'collector', 'creator', 'verifier']);
    }

    private function listFilters(): array
    {
        return [
            'finances' => \App\Models\EmployeeOfficeDetail::FINANCES,
            'products' => \App\Models\EmployeeOfficeDetail::PRODUCTS,
            'staff' => Employee::ofType(['FOS', 'TCO'])->orderBy('name_as_per_aadhaar')->get(['id', 'name_as_per_aadhaar']),
            'buckets' => CollectionCase::whereNotNull('bucket')->where('bucket', '!=', '')->distinct()->orderBy('bucket')->pluck('bucket'),
            'branches' => \App\Models\Branch::orderBy('name')->get(['id', 'name']),
            'caseStatuses' => CollectionCase::STATUSES,
        ];
    }

    public function pending(Request $request)
    {
        // `status` is fixed by the page; ignore a stray ?status=
        $request->query->remove('status');
        $request->request->remove('status');
        $query = $this->listQuery($request, 'pending');

        $page = (clone $query)->orderBy('collected_on')->orderBy('id')->paginate(50)->withQueryString();

        return view('collections.pending', $this->listFilters() + [
            'receipts' => $page,
            'rows' => $page->getCollection()->map(fn ($r) => ['id' => $r->id, 'case_id' => $r->case_id, 'cells' => $this->pendingRow($r)]),
            'headings' => array_keys($this->pendingRow(new CollectionReceipt())),
            'total' => (clone $query)->sum('amount'),
            'count' => (clone $query)->count(),
        ]);
    }

    public function approved(Request $request)
    {
        $request->query->remove('status');
        $request->request->remove('status');
        $request->merge([
            'from' => $request->input('from', now()->startOfMonth()->toDateString()),
            'to' => $request->input('to', now()->toDateString()),
        ]);
        $query = $this->listQuery($request, 'verified');

        $page = (clone $query)->orderByDesc('collected_on')->orderByDesc('id')->paginate(50)->withQueryString();

        return view('collections.approved', $this->listFilters() + [
            'receipts' => $page,
            'rows' => $page->getCollection()->map(fn ($r) => ['id' => $r->id, 'case_id' => $r->case_id] + ['cells' => $this->approvedRow($r)]),
            'headings' => array_keys($this->approvedRow(new CollectionReceipt())),
            'total' => (clone $query)->sum('amount'),
            'count' => (clone $query)->count(),
            'from' => $request->input('from'),
            'to' => $request->input('to'),
        ]);
    }

    /** File formats the Approval / Pending sheets can be downloaded in: ?format= */
    private const SHEET_FORMATS = ['xlsx', 'csv', 'tsv', 'json'];

    /**
     * Download of the Pending Approval / Approval sheets: every receipt the filters match (not just the page on screen),
     * with the same columns as the Collection Approval screen. ?status = pending | verified | rejected | all.
     * ?format = xlsx (default) | csv | tsv | json.
     */
    public function sheet(Request $request)
    {
        $request->validate([
            'status' => ['nullable', 'in:pending,verified,rejected,all'],
            'format' => ['nullable', Rule::in(self::SHEET_FORMATS)],
        ]);
        $status = $request->input('status', 'pending');
        $format = $request->input('format', 'xlsx');
        $request->query->remove('status');
        $request->request->remove('status');

        $query = $this->listQuery($request, $status === 'all' ? null : $status)->reorder()->orderBy('collection_receipts.id');
        // Approval Sheet = Approved Collection layout, Pending sheet = Pending for Approval layout; Rejected / all keep the screen layout
        $rowOf = match ($status) {
            'verified' => fn ($r) => $this->approvedRow($r),
            'pending' => fn ($r) => $this->pendingRow($r),
            default => fn ($r) => $this->approvalRow($r),
        };
        $headings = array_keys($rowOf(new CollectionReceipt()));
        $name = ['pending' => 'Pending_Approval_Sheet', 'verified' => 'Approval_Sheet', 'rejected' => 'Rejected_Sheet', 'all' => 'Collection_Sheet'][$status] . '_' . now()->format('Ymd_His');

        $feed = function (\Closure $push) use ($query, $rowOf) {
            $query->chunkById(500, function ($chunk) use ($push, $rowOf) {
                foreach ($chunk as $r) {
                    $push(array_values($rowOf($r)));
                }
            }, 'collection_receipts.id', 'id');
        };
        // spreadsheet formula injection guard for the text formats
        $safe = fn ($v) => (is_string($v) && preg_match('/^[=+\-@]/', $v) && ! is_numeric($v)) ? "'" . $v : $v;

        if ($format === 'csv' || $format === 'tsv') {
            $delim = $format === 'tsv' ? "\t" : ',';

            return response()->streamDownload(function () use ($feed, $headings, $delim, $safe) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8 correctly
                fputcsv($out, $headings, $delim);
                $feed(fn (array $row) => fputcsv($out, array_map($safe, $row), $delim));
                fclose($out);
            }, $name . '.' . $format, ['Content-Type' => $format === 'tsv' ? 'text/tab-separated-values; charset=UTF-8' : 'text/csv; charset=UTF-8']);
        }

        if ($format === 'json') {
            return response()->streamDownload(function () use ($feed, $headings) {
                echo '[';
                $first = true;
                $feed(function (array $row) use (&$first, $headings) {
                    echo ($first ? '' : ',') . "\n" . json_encode(array_combine($headings, $row), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
                    $first = false;
                });
                echo "\n]";
            }, $name . '.json', ['Content-Type' => 'application/json; charset=UTF-8']);
        }

        $book = new \App\Support\SimpleXlsx($status === 'pending' ? 'pending-approval' : 'approval', $headings);
        $feed(fn (array $row) => $book->addRow($row));
        $tmp = tempnam(sys_get_temp_dir(), 'sheet');
        $book->save($tmp);

        return response()->download($tmp, $name . '.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /** Approve or reject many pending receipts at once. */
    public function bulkVerify(Request $request)
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'receipt_ids' => ['required', 'array', 'min:1'],
            'receipt_ids.*' => ['integer'],
            'remarks' => ['required_if:action,reject', 'nullable', 'string', 'max:255'],
            'approved_by_name' => ['nullable', 'string', 'max:120'],
            'case_status' => ['nullable', Rule::in(array_keys(CollectionCase::STATUSES))],
        ], [
            'receipt_ids.required' => 'Tick at least one receipt.',
            'remarks.required_if' => 'Give a reason for rejecting the receipts.',
        ]);

        $receipts = CollectionReceipt::query()
            ->whereIn('id', $data['receipt_ids'])->where('status', 'pending')
            ->whereIn('case_id', CollectionCase::visibleTo($request->user())->select('id'))
            ->with('case')->orderBy('collected_on')->orderBy('id')->get();

        if ($receipts->isEmpty()) {
            return back()->withErrors(['receipt_ids' => 'None of the selected receipts can be processed (already handled, or not available to you).']);
        }

        $done = 0;
        $failed = [];
        foreach ($receipts as $receipt) {
            if ($data['action'] === 'reject') {
                $receipt->update(['status' => 'rejected', 'verified_by' => $request->user()->id, 'verified_at' => now(), 'remarks' => $data['remarks']]);
                $done++;

                continue;
            }
            // Oldest receipts first, so when several exceed the balance the earlier ones win
            $case = CollectionCase::find($receipt->case_id);
            if ((float) $receipt->amount > $case->balance() + 0.001) {
                $failed[] = $receipt->receipt_no;

                continue;
            }
            $this->approveReceipt($receipt, $case, $request, $data);
            $done++;
        }

        $verb = $data['action'] === 'approve' ? 'approved' : 'rejected';
        $back = back()->with('success', "{$done} receipt(s) {$verb}.");
        if ($failed) {
            $back->withErrors(['receipt_ids' => count($failed) . ' receipt(s) were not approved because they exceed the case\'s remaining balance: ' . implode(', ', array_slice($failed, 0, 10)) . (count($failed) > 10 ? ' …' : '') . '.']);
        }

        return $back;
    }

    /** Admin approval screen: every receipt with its full details, approve / reject one or many. */
    /** One receipt on its own approval page (opened by clicking the Loan No on Collection Approval). */
    public function approvalShow(CollectionReceipt $receipt)
    {
        $receipt->load(['case.currentFos.employee', 'collector', 'verifier']);
        $this->authorizeCase($receipt->case);

        return view('collections.approval-show', ['receipt' => $receipt, 'case' => $receipt->case]);
    }

    /** Save from the approval page: approves a pending receipt, or corrects an already approved one. */
    public function approvalSave(Request $request, CollectionReceipt $receipt)
    {
        $this->authorizeCase($receipt->case);

        if (! in_array($receipt->status, ['pending', 'verified'], true)) {
            return back()->withErrors(['receipt' => 'Rejected receipts cannot be edited.']);
        }
        $approved = $receipt->status === 'verified';

        // accept 05-DEC-2026, 05-dec-2026 or 05-Dec-2026
        if (is_string($request->input('cheque_date'))) {
            $request->merge(['cheque_date' => ucwords(strtolower(trim($request->input('cheque_date'))), '-')]);
        }

        $money = ['nullable', 'numeric', 'min:0', 'max:999999999999'];
        $data = $request->validate([
            'total_emi' => $money, 'cbc_amount' => $money, 'lpp_amount' => $money, 'other_amount' => $money,
            'fc_amount' => $money, 'settlement_amount' => $money,
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'loan_reenter_amount' => ['required', 'numeric', 'same:amount'],
            'mode' => ['required', Rule::in(array_keys(CollectionReceipt::MODES))],
            'cheque_no' => ['nullable', 'required_unless:mode,cash', 'string', 'max:40'],
            'cheque_date' => ['nullable', 'date_format:d-M-Y'],
            'micr_no' => ['nullable', 'string', 'max:40'],
            'bank_name' => ['nullable', 'string', 'max:120'],
            'approved_bucket' => ['nullable', Rule::in(CollectionCase::BUCKETS)],
            'case_status' => ['nullable', Rule::in(array_keys(CollectionCase::STATUSES))],
            'remarks' => ['nullable', 'string', 'max:255'],
            'approved_by_name' => ['required', 'string', 'max:120'],
        ], [
            'loan_reenter_amount.same' => 'Re-Enter Amount must match Total Paid Amount.',
            'cheque_no.required_unless' => 'Cheque / DD / TR No is required for non-cash payments.',
            'cheque_date.date_format' => 'Cheque/DD/TR Date must be in DD-MON-YYYY format, e.g. 05-DEC-2026.',
        ]);

        $case = $receipt->case;
        // an approved receipt is already counted against the balance, so add its own amount back
        $limit = $approved
            ? max(0, (float) $case->outstanding_amount - (float) $case->receipts()->verified()->whereKeyNot($receipt->id)->sum('amount'))
            : $case->balance();
        if ((float) $data['amount'] > $limit + 0.001) {
            return back()->withInput()->withErrors(['amount' => 'Total Paid Amount exceeds the remaining balance of ₹' . number_format($limit, 2) . '.']);
        }

        $data['cheque_date'] = empty($data['cheque_date']) ? null : \Carbon\Carbon::createFromFormat('!d-M-Y', $data['cheque_date']);
        if ($data['mode'] !== 'cash') {
            $data['reference_no'] = $data['cheque_no'];
        }

        DB::transaction(function () use ($receipt, $case, $request, $data, $approved) {
            if ($approved) {
                // keep the original approval date and approver account
                $receipt->update(\Illuminate\Support\Arr::except($data, ['case_status']));
                $this->applyChosenStatus($case, $data['case_status'] ?? null);

                return;
            }
            $receipt->update(\Illuminate\Support\Arr::except($data, ['case_status', 'approved_by_name']));
            $this->approveReceipt($receipt, $case, $request, $data);
        });

        return redirect()->route('collections.approval.show', $receipt)
            ->with('success', "{$receipt->receipt_no} " . ($approved ? 'updated.' : 'approved.'));
    }

    /** Collection Approval: approved cases only. Approving happens from Pending for Approval. */
    public function approval(Request $request)
    {
        $request->query->remove('status');
        $request->request->remove('status');
        $query = $this->listQuery($request, 'verified');
        $paginator = (clone $query)->orderByDesc('collected_on')->orderByDesc('id')->paginate(50)->withQueryString();

        return view('collections.approval', $this->listFilters() + [
            'paginator' => $paginator,
            'rows' => $paginator->getCollection()->map(fn ($r) => ['id' => $r->id, 'cells' => $this->approvalRow($r)]),
            'headings' => array_keys($this->approvalRow(new CollectionReceipt())),
        ]);
    }

    /** Columns of the admin approval screen, in display order. */
    /** Approved Collection list / sheet: the agreed 20 columns, in this order. Trid = receipt id; Loan Total Amount = amount to recover on the case. */
    private function approvedRow(CollectionReceipt $r): array
    {
        $c = $r->case;
        $d = fn ($v) => $v?->format('d-m-Y');

        return [
            'Loan No' => $c?->loan_account_no ?: $c?->case_no,
            'Customer Name' => $c?->customer_name,
            'Finance' => $c?->finance_name,
            'Product' => $c?->product,
            'Approval' => ['verified' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected'][$r->status] ?? ucfirst((string) $r->status),
            'Case Status' => CollectionCase::STATUSES[$c?->status] ?? $c?->status,
            'Payment Mode' => CollectionReceipt::MODES[$r->mode] ?? $r->mode,
            'Loan Bucket' => $c?->bucket,
            'Paid Amount' => $r->amount,
            'Total EMI' => $r->total_emi,
            'CBC' => $r->cbc_amount,
            'LPP' => $r->lpp_amount,
            'Loan Pos' => $c?->pos_amount,
            'Collection Mode' => CollectionReceipt::COLLECTION_MODES[$r->collection_mode] ?? $r->collection_mode,
            'Trid' => $r->id,
            'FOS Name' => $r->collector?->name_as_per_aadhaar ?: $c?->currentFos?->employee?->name_as_per_aadhaar,
            'Receipt No' => $r->receipt_no,
            'Receipt Date' => $d($r->collected_on),
            'Loan Total Amount' => $c?->outstanding_amount,
            'Approved By' => $r->approved_by_name ?: $r->verifier?->name,
        ];
    }

    /** Pending for Approval list / sheet: the agreed 39 columns, in this order. */
    private function pendingRow(CollectionReceipt $r): array
    {
        $c = $r->case;
        $d = fn ($v) => $v?->format('d-m-Y');

        return [
            'Loan No' => $c?->loan_account_no ?: $c?->case_no,
            'Customer Name' => $c?->customer_name,
            'Finance' => $c?->finance_name,
            'Product' => $c?->product,
            'Approval' => ['verified' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected'][$r->status] ?? ucfirst((string) $r->status),
            'Collection Mode' => CollectionReceipt::COLLECTION_MODES[$r->collection_mode] ?? $r->collection_mode,
            'Payment Mode' => CollectionReceipt::MODES[$r->mode] ?? $r->mode,
            'Online Mode' => CollectionReceipt::ONLINE_MODES[$r->online_mode] ?? $r->online_mode,
            'Loan Bucket' => $c?->bucket,
            'Paid Amount' => $r->amount,
            'FOS Name' => $r->collector?->name_as_per_aadhaar ?: $c?->currentFos?->employee?->name_as_per_aadhaar,
            'Total EMI' => $r->total_emi,
            'CBC' => $r->cbc_amount,
            'LPP' => $r->lpp_amount,
            'Other Amount' => $r->other_amount,
            'FC Amount' => $r->fc_amount,
            'Settl. Amount' => $r->settlement_amount,
            'Re-Enter Amount' => $r->loan_reenter_amount,
            'Cheque Dd Date' => $d($r->cheque_date),
            'Cheque Dd No' => $r->cheque_no ?: ($r->mode === 'cheque' ? $r->reference_no : null),
            'Cheque Dd Micr No' => $r->micr_no,
            'Cheque Dd Bank Name' => $r->bank_name,
            'Receipts Made By' => CollectionReceipt::PAYEE_TYPES[$r->payee_type] ?? $r->payee_type,
            'Receipts Made Name' => null,
            'Receipt No' => $r->receipt_no,
            'Receipt Date' => $d($r->collected_on),
            'Repo Date' => $d($r->repo_date),
            'Repo Kit No' => $r->repo_kit_no,
            'Yard Parking Date' => $d($r->parking_date),
            'Yard Name' => $r->yard_name,
            'Vehicle Model' => $r->vehicle_model,
            'Vehicle Reg No' => $r->vehicle_reg_no,
            'Vehicle Engin No' => $r->vehicle_engine_no,
            'Vehicle Chasis No' => $r->chassis_no,
            'Repo Col Type' => $r->repo_col_type,
            'Repo Team' => $r->repo_team,
            'Vehicle Handover' => $r->vehicle_handover === null ? null : ($r->vehicle_handover ? 'Yes' : 'No'),
            'Remarks' => $r->remarks,
            'Loan Pos' => $c?->pos_amount,
        ];
    }

    private function approvalRow(CollectionReceipt $r): array
    {
        $c = $r->case;
        $emp = fn ($e) => $e?->name_as_per_aadhaar;
        $d = fn ($v) => $v?->format('d-m-Y');

        return [
            'Loan No' => $c?->loan_account_no ?: $c?->case_no,
            'Finance' => $c?->finance_name,
            'Product' => $c?->product,
            'Customer Name' => $c?->customer_name,
            'Approval' => ['verified' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected'][$r->status] ?? ucfirst((string) $r->status),
            'Collection Mode' => CollectionReceipt::COLLECTION_MODES[$r->collection_mode] ?? $r->collection_mode,
            'Payment Mode' => CollectionReceipt::MODES[$r->mode] ?? $r->mode,
            'Online Mode' => CollectionReceipt::ONLINE_MODES[$r->online_mode] ?? $r->online_mode,
            'Loan Bucket' => $c?->bucket,
            'Case Status' => CollectionCase::STATUSES[$c?->status] ?? $c?->status,
            'FOS Name' => $emp($r->collector) ?: $emp($c?->currentFos?->employee),
            'Paid Amount' => $r->amount,
            'Total EMI' => $r->total_emi,
            'CBC' => $r->cbc_amount,
            'LPP' => $r->lpp_amount,
            'Other Amonut' => $r->other_amount,
            'Loan Reenter Amount' => $r->loan_reenter_amount,
            'Cheque/DD/TR Date' => $d($r->cheque_date),
            'Cheque/DD No' => $r->cheque_no ?: ($r->mode === 'cheque' ? $r->reference_no : null),
            'Bank Name' => $r->bank_name,
            'Payee Type' => CollectionReceipt::PAYEE_TYPES[$r->payee_type] ?? $r->payee_type,
            'Receipt No' => $r->receipt_no,
            'Receipt Date' => $d($r->collected_on),
            'Repo Date' => $d($r->repo_date),
            'Repo Kit No' => $r->repo_kit_no,
            'Parking Date' => $d($r->parking_date),
            'Yard Name' => $r->yard_name,
            'Vehicle Model' => $r->vehicle_model,
            'Repo Col Type' => $r->repo_col_type,
            'Repo Team' => $r->repo_team,
            'Vehicle Handover' => $r->vehicle_handover === null ? null : ($r->vehicle_handover ? 'Yes' : 'No'),
            'Remarks' => $r->remarks,
            'Branch' => $c?->branch?->name,
            'Product Namager' => $emp($c?->productManager),
            'TCO' => $emp($c?->currentTco?->employee),
            'Loan Pos' => $c?->pos_amount,
            'No Emi' => $r->no_of_emi,
            'Receipt Type' => CollectionReceipt::RECEIPT_TYPES[$r->receipt_type] ?? $r->receipt_type,
            'Approved By' => $r->approved_by_name ?: $r->verifier?->name,
        ];
    }

    // ------------------------------------------------------------------
    // Daily Collection List (one row per receipt, date-wise)
    // ------------------------------------------------------------------
    private function dailyQuery(Request $request)
    {
        $from = $request->input('from', now()->toDateString());
        $to = $request->input('to', $from);

        return $this->filtered($request->merge(['from' => $from, 'to' => $to]))
            ->when($request->filled('finance_name'), fn ($q) => $q->whereHas('case', fn ($c) => $c->where('finance_name', $request->finance_name)))
            ->when($request->filled('product'), fn ($q) => $q->whereHas('case', fn ($c) => $c->where('product', $request->product)))
            ->when($request->filled('loan_no'), fn ($q) => $q->whereHas('case', fn ($c) => $c->where('loan_account_no', 'like', '%' . trim($request->loan_no) . '%')))
            ->with(['case.currentFos.employee', 'collector', 'creator']);
    }

    /** Column headings + values, in the order shown on screen and in the CSV. */
    private function dailyRow(CollectionReceipt $r): array
    {
        $c = $r->case;
        $fos = $r->collector?->name_as_per_aadhaar ?: $c?->currentFos?->employee?->name_as_per_aadhaar;
        $d = fn ($v) => $v?->format('d-m-Y');
        $approval = ['verified' => 'Approved', 'pending' => 'Pending', 'rejected' => 'Rejected'][$r->status] ?? ucfirst((string) $r->status);

        return [
            'Loan No' => $c?->loan_account_no ?: $c?->case_no,
            'Customer Name' => $c?->customer_name,
            'Finance' => $c?->finance_name,
            'Product' => $c?->product,
            'Approval' => $approval,
            'Collection Mode' => CollectionReceipt::COLLECTION_MODES[$r->collection_mode] ?? $r->collection_mode,
            'Payment Mode' => CollectionReceipt::MODES[$r->mode] ?? $r->mode,
            'Online Mode' => CollectionReceipt::ONLINE_MODES[$r->online_mode] ?? $r->online_mode,
            'Bucket' => $c?->bucket,
            'FOS Name' => $fos,
            'Paid Amount' => $r->amount,
            'Total EMI' => $r->total_emi,
            'CBC' => $r->cbc_amount,
            'LPP' => $r->lpp_amount,
            'Other Amonut' => $r->other_amount,
            'FC Amount' => $r->fc_amount,
            'Settlement Amount' => $r->settlement_amount,
            'Loan Reenter Amount' => $r->loan_reenter_amount,
            'Cheque/DD/TR Date' => $d($r->cheque_date),
            'Cheque/DD No' => $r->cheque_no ?: ($r->mode === 'cheque' ? $r->reference_no : null),
            'Cheque Dd Micr No' => $r->micr_no,
            'Bank Name' => $r->bank_name,
            'Receipts Made By' => $r->creator?->getRoleNames()->first(),
            'Receipts Made Name' => $r->creator?->name,
            'Payee Type' => CollectionReceipt::PAYEE_TYPES[$r->payee_type] ?? $r->payee_type,
            'Receipt No' => $r->receipt_no,
            'Receipt Date' => $d($r->collected_on),
            'Repo Date' => $d($r->repo_date),
            'Repo Kit No' => $r->repo_kit_no,
            'Parking Date' => $d($r->parking_date),
            'Yard Name' => $r->yard_name,
            'Vehicle Model' => $r->vehicle_model,
            'Vehicle Reg No' => $r->vehicle_reg_no,
            'Vehicle Engin No' => $r->vehicle_engine_no,
            'Chasis No' => $r->chassis_no,
            'Repo Col Type' => $r->repo_col_type,
            'Repo Team' => $r->repo_team,
            'Vehicle Handover' => $r->vehicle_handover === null ? null : ($r->vehicle_handover ? 'Yes' : 'No'),
            'Remarks' => $r->remarks,
            'Loan Pos' => $c?->pos_amount,
        ];
    }

    public function daily(Request $request)
    {
        $query = $this->dailyQuery($request);
        $paginator = (clone $query)->orderBy('collected_on')->orderBy('id')->paginate(50)->withQueryString();

        return view('collections.daily', [
            'rows' => $paginator->through(fn ($r) => $this->dailyRow($r)),
            'paginator' => $paginator,
            'headings' => array_keys($this->dailyRow(new CollectionReceipt())),
            'total' => (clone $query)->sum('amount'),
            'count' => (clone $query)->count(),
            'from' => $request->input('from'),
            'to' => $request->input('to'),
            'finances' => \App\Models\EmployeeOfficeDetail::FINANCES,
            'products' => \App\Models\EmployeeOfficeDetail::PRODUCTS,
            'staff' => Employee::ofType(['FOS', 'TCO'])->orderBy('name_as_per_aadhaar')->get(['id', 'name_as_per_aadhaar']),
        ]);
    }

    public function dailyExport(Request $request): StreamedResponse
    {
        $query = $this->dailyQuery($request)->orderBy('collected_on')->orderBy('id');
        $headings = array_keys($this->dailyRow(new CollectionReceipt()));

        return response()->streamDownload(function () use ($query, $headings) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $headings);
            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, array_values($this->dailyRow($r)));
                }
            });
            fclose($out);
        }, 'daily_collection_' . now()->format('Ymd_His') . '.csv', ['Content-Type' => 'text/csv']);
    }

    // ------------------------------------------------------------------
    // Cash Collection format (Transaction Report): same filters as the Daily Collection List
    // ------------------------------------------------------------------
    private const CASH_FORMAT_COLUMNS = [
        'LOAN_YEAR', 'LOAN_MONTH', 'Loan No', 'Receipt No', 'Payee Type', 'Place Contacted', 'Instrument Type', 'Txn Date & Time',
        'Bank Name', 'NPA STAGE', 'EMI Amount', 'CBC Amount', 'LPP Amount', 'Other Amount', 'Total Amount', 'Remarks', 'CASE_TYPE', 'APPROVED_BY',
    ];

    public function cashFormatExport(Request $request)
    {
        $xlsx = $request->input('format', 'xlsx') !== 'csv';
        $query = $this->dailyQuery($request)->with('verifier')->orderBy('collected_on')->orderBy('id');
        $approverCode = Employee::withTrashed()->whereNotNull('user_id')->pluck('employee_id', 'user_id');
        $num = fn ($v) => ($v === null || $v === '') ? 0 : $v + 0;

        $row = function (CollectionReceipt $r) use ($approverCode, $num) {
            $c = $r->case;
            $bkt = $c?->bucket;
            $when = $r->collected_on ? $r->collected_on->format('d-m-Y') . ' ' . ($r->created_at?->format('H:i') ?? '00:00') : null;

            return [
                $r->collected_on?->year, $r->collected_on?->month, (string) ($c?->loan_account_no ?: $c?->case_no), $r->receipt_no,
                CollectionReceipt::PAYEE_TYPES[$r->payee_type] ?? $r->payee_type,
                CollectionReceipt::COLLECTION_MODES[$r->collection_mode] ?? $r->collection_mode,
                CollectionReceipt::MODES[$r->mode] ?? $r->mode, $when, $r->bank_name,
                is_numeric($bkt) ? 'BKT-' . (int) $bkt : ($bkt === 'X' ? 'BKT-X' : $bkt),
                $num($r->total_emi), $num($r->cbc_amount), $num($r->lpp_amount), $num($r->other_amount), $num($r->amount),
                $r->remarks,
                match ($r->receipt_type) { 'settlement' => 'SETTLEMENT', 'foreclosure' => 'FORECLOUSRE', default => 'REGULAR' },
                $approverCode[$r->verified_by] ?? $r->verifier?->name,
            ];
        };

        $name = 'Cash_Collection_' . now()->format('Ymd_His');
        $feed = function (\Closure $push) use ($query, $row) {
            $query->chunk(500, function ($rows) use ($push, $row) {
                foreach ($rows as $r) {
                    $push($row($r));
                }
            });
        };

        if ($xlsx) {
            $book = new SimpleXlsx('Transaction_Report_1_', self::CASH_FORMAT_COLUMNS);
            $feed(fn (array $r) => $book->addRow($r));
            $tmp = tempnam(sys_get_temp_dir(), 'cc');
            $book->save($tmp);

            return response()->download($tmp, $name . '.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        }

        return response()->streamDownload(function () use ($feed) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, self::CASH_FORMAT_COLUMNS);
            $feed(fn (array $r) => fputcsv($out, $r));
            fclose($out);
        }, $name . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
