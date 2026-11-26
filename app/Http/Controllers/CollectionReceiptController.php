<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\CollectionReceipt;
use App\Models\Employee;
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
            new Middleware('permission:collections.view', only: ['index']),
            new Middleware('permission:collections.create', only: ['create', 'store']),
            new Middleware('permission:collections.edit', only: ['destroy']),
            new Middleware('permission:collections.verify', only: ['verify', 'reject']),
            new Middleware('permission:collections.export', only: ['export']),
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
                    ->orWhereHas('case', fn ($c) => $c->where('case_no', 'like', $term)->orWhere('customer_name', 'like', $term)));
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

        if ($receipt->status !== 'pending') {
            return back()->withErrors(['receipt' => 'Only pending receipts can be verified.']);
        }

        $case = $receipt->case;
        if ((float) $receipt->amount > $case->balance() + 0.001) {
            return back()->withErrors(['receipt' => "{$receipt->receipt_no} exceeds the case's remaining balance (other receipts were verified first). Reject it or correct the case amount."]);
        }

        DB::transaction(function () use ($receipt, $case, $request) {
            $receipt->update(['status' => 'verified', 'verified_by' => $request->user()->id, 'verified_at' => now()]);
            $case->refreshPaymentStatus();
        });

        return back()->with('success', "{$receipt->receipt_no} verified.");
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
            $query->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $r) {
                    fputcsv($out, [
                        $r->receipt_no, $r->collected_on->format('Y-m-d'), $r->case?->case_no, $r->case?->customer_name,
                        $r->amount, $r->mode, $r->reference_no, $r->collector?->name_as_per_aadhaar, $r->status,
                    ]);
                }
            });
            fclose($out);
        }, 'collections_' . now()->format('Ymd_His') . '.csv', ['Content-Type' => 'text/csv']);
    }
}
