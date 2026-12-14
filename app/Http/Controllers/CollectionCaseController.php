<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\CollectionCase;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CollectionCaseController extends Controller implements HasMiddleware
{
    private const IMPORT_COLUMNS = [
        'case_no', 'customer_name', 'mobile', 'alternate_mobile', 'loan_account_no', 'finance_name',
        'product', 'outstanding_amount', 'emi_amount', 'dpd', 'branch_code', 'city', 'pincode', 'address',
    ];

    public static function middleware(): array
    {
        return [
            new Middleware('permission:cases.view', only: ['index', 'show']),
            new Middleware('permission:cases.create', only: ['create', 'store']),
            new Middleware('permission:cases.edit', only: ['edit', 'update']),
            new Middleware('permission:cases.delete', only: ['destroy']),
            new Middleware('permission:cases.import', only: ['importForm', 'import', 'template']),
        ];
    }

    public function index(Request $request)
    {
        $cases = CollectionCase::query()
            ->visibleTo($request->user())
            ->with(['branch', 'currentFos.employee', 'currentTco.employee'])
            ->withSum(['receipts as verified_total' => fn ($q) => $q->where('status', 'verified')], 'amount')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->search) . '%';
                $q->where(fn ($w) => $w->where('case_no', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('loan_account_no', 'like', $term)
                    ->orWhere('mobile', 'like', $term));
            })
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('bucket'), fn ($q) => $q->where('bucket', $request->bucket))
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id))
            ->when($request->allocation === 'unallocated', fn ($q) => $q->unallocated())
            ->when($request->allocation === 'allocated', fn ($q) => $q->whereHas('currentAllocations'))
            ->latest('id');

        if (\App\Support\TableExport::wants($request)) {
            return \App\Support\TableExport::send($request, 'Cases',
                ['Case No', 'Customer', 'Mobile', 'Loan A/C No', 'Finance', 'Product', 'Total Due Amount', 'Collected (verified)', 'Balance', 'DPD', 'Bucket', 'Branch', 'City', 'FOS', 'TCO', 'Status'],
                $cases->reorder()->orderBy('collection_cases.id'),
                fn ($c) => [
                    $c->case_no, $c->customer_name, $c->mobile, $c->loan_account_no, $c->finance_name, $c->product,
                    (float) $c->outstanding_amount, (float) $c->verified_total, max(0, (float) $c->outstanding_amount - (float) $c->verified_total),
                    (int) $c->dpd, $c->bucket, $c->branch?->name, $c->city,
                    $c->currentFos?->employee?->name_as_per_aadhaar, $c->currentTco?->employee?->name_as_per_aadhaar, ucfirst((string) $c->status),
                ]);
        }

        $cases = $cases->paginate(15)->withQueryString();

        return view('cases.index', [
            'cases' => $cases,
            'branches' => Branch::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create()
    {
        return view('cases.form', $this->formData(new CollectionCase(['status' => 'unpaid', 'dpd' => 0])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['case_no'] = $data['case_no'] ?: $this->nextCaseNo();
        $data['created_by'] = $request->user()->id;
        $data['agency_id'] = $this->agencyFor($data['branch_id'] ?? null);

        $case = CollectionCase::create($data);

        return redirect()->route('cases.show', $case)->with('success', 'Case created successfully.');
    }

    public function show(CollectionCase $case)
    {
        $this->authorizeCase($case);

        $case->load([
            'branch', 'agency',
            'allocations' => fn ($q) => $q->with(['employee', 'allocator'])->latest('id'),
            'followUps' => fn ($q) => $q->with(['employee', 'creator'])->latest('id'),
            'receipts' => fn ($q) => $q->with('collector')->latest('id'),
        ]);

        return view('cases.show', ['case' => $case, 'collected' => $case->verifiedCollected(), 'balance' => $case->balance()]
            + $this->responseData($case));
    }

    /** Full page for one case that only shows the Customer Response (add response + history) - opened from TCO / FOS "Add response". */
    public function response(CollectionCase $case)
    {
        $this->authorizeCase($case);

        return view('cases.response', ['case' => $case] + $this->responseData($case));
    }

    /** Customer Response box data: only the allocated TCO / FOS can add; everyone else who can open the case just reads it. */
    private function responseData(CollectionCase $case): array
    {
        $user = auth()->user();
        $me = \App\Models\Employee::with('officeDetails')->where('user_id', $user->id)->first();
        $myType = strtoupper((string) $me?->officeDetails?->employee_type);
        $responseRole = isset(\App\Models\PtpMaster::TYPES_BY_ROLE[$myType]) ? $myType : null;
        $canRespond = $case->isActive() && \App\Models\FollowUp::responderRole($user) === $responseRole && $responseRole !== null
            && $case->currentAllocations()->where('role_type', $responseRole)->where('employee_id', $me?->id ?? 0)->exists();

        return [
            'canRespond' => $canRespond,
            'responseRole' => $responseRole,
            'ptpOptions' => $canRespond ? \App\Models\PtpMaster::optionsFor($responseRole) : collect(),
            'responses' => $case->followUps()->where('status', 'completed')->whereNotNull('ptp_master_id')
                ->with(['ptpMaster', 'employee:id,name_as_per_aadhaar'])
                ->orderByDesc('completed_at')->orderByDesc('id')->get(),
        ];
    }

    public function edit(CollectionCase $case)
    {
        $this->authorizeCase($case);

        return view('cases.form', $this->formData($case));
    }

    public function update(Request $request, CollectionCase $case)
    {
        $this->authorizeCase($case);

        $data = $this->validated($request, $case);
        $data['case_no'] = $data['case_no'] ?: $case->case_no;
        $data['agency_id'] = $this->agencyFor($data['branch_id'] ?? null);

        $case->update($data);

        return redirect()->route('cases.show', $case)->with('success', 'Case updated successfully.');
    }

    public function destroy(CollectionCase $case)
    {
        $this->authorizeCase($case);

        if ($case->receipts()->exists()) {
            return back()->withErrors(['case' => 'This case has collection receipts and cannot be deleted. Mark it as Withdrawn instead.']);
        }

        $case->delete();

        return redirect()->route('cases.index')->with('success', 'Case deleted successfully.');
    }

    // ---- CSV import -----------------------------------------------------------------

    public function importForm()
    {
        return view('cases.import', ['columns' => self::IMPORT_COLUMNS]);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, self::IMPORT_COLUMNS);
            fputcsv($out, ['CASE-000001', 'Ramesh Patil', '9876543210', '', 'LN-10045', 'HDFC', 'Two Wheeler',
                '25000', '3500', '45', 'PUNE', 'Pune', '411001', 'Plot 4, Shivaji Nagar']);
            fclose($out);
        }, 'cases_import_template.csv', ['Content-Type' => 'text/csv']);
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (! $header) {
            return back()->withErrors(['file' => 'The file is empty.']);
        }
        // strip a UTF-8 BOM and normalise header names
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
        $header = array_map(fn ($h) => strtolower(trim(str_replace([' ', '-'], '_', (string) $h))), $header);

        if (! in_array('customer_name', $header, true) || ! in_array('outstanding_amount', $header, true)) {
            fclose($handle);

            return back()->withErrors(['file' => 'The file must contain at least the customer_name and outstanding_amount columns. Download the template to see all columns.']);
        }

        $branches = Branch::pluck('id', 'code')->mapWithKeys(fn ($id, $code) => [strtoupper($code) => $id]);
        $created = 0;
        $skipped = 0;
        $errors = [];
        $line = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $row = array_pad($row, count($header), null);
            $data = array_map(fn ($v) => is_string($v) ? trim($v) : $v, array_combine($header, array_slice($row, 0, count($header))));

            $v = Validator::make($data, [
                'customer_name' => ['required', 'string', 'max:150'],
                'outstanding_amount' => ['required', 'numeric', 'min:0'],
                'emi_amount' => ['nullable', 'numeric', 'min:0'],
                'dpd' => ['nullable', 'integer', 'min:0'],
                'mobile' => ['nullable', 'digits:10'],
                'alternate_mobile' => ['nullable', 'digits:10'],
                'pincode' => ['nullable', 'digits:6'],
            ]);
            if ($v->fails()) {
                $errors[] = "Row {$line}: " . $v->errors()->first();

                continue;
            }

            $caseNo = strtoupper($data['case_no'] ?? '');
            if ($caseNo !== '' && CollectionCase::withTrashed()->where('case_no', $caseNo)->exists()) {
                $skipped++;

                continue;
            }

            $branchId = $branches[strtoupper($data['branch_code'] ?? '')] ?? null;

            CollectionCase::create([
                'case_no' => $caseNo ?: $this->nextCaseNo(),
                'customer_name' => $data['customer_name'],
                'mobile' => $data['mobile'] ?: null,
                'alternate_mobile' => $data['alternate_mobile'] ?? null ?: null,
                'loan_account_no' => $data['loan_account_no'] ?? null ?: null,
                'finance_name' => $data['finance_name'] ?? null ?: null,
                'product' => $data['product'] ?? null ?: null,
                'outstanding_amount' => $data['outstanding_amount'],
                'emi_amount' => ($data['emi_amount'] ?? '') !== '' ? $data['emi_amount'] : null,
                'dpd' => (int) ($data['dpd'] ?? 0),
                'branch_id' => $branchId,
                'agency_id' => $this->agencyFor($branchId),
                'city' => $data['city'] ?? null ?: null,
                'pincode' => $data['pincode'] ?? null ?: null,
                'address' => $data['address'] ?? null ?: null,
                'status' => 'unpaid',
                'created_by' => $request->user()->id,
            ]);
            $created++;
        }
        fclose($handle);

        return redirect()->route('cases.import')
            ->with('success', "{$created} case(s) imported" . ($skipped ? ", {$skipped} skipped (case number already exists)" : '') . '.')
            ->with('import_errors', array_slice($errors, 0, 50));
    }

    // ---- helpers --------------------------------------------------------------------

    private function nextCaseNo(): string
    {
        return 'CASE-' . str_pad((string) (((int) CollectionCase::withTrashed()->max('id')) + 1), 6, '0', STR_PAD_LEFT);
    }

    private function agencyFor(?int $branchId): ?int
    {
        return $branchId ? Branch::whereKey($branchId)->value('agency_id') : null;
    }

    private function formData(CollectionCase $case): array
    {
        return [
            'case' => $case,
            'branches' => Branch::where('status', 'active')->orWhere('id', $case->branch_id)->orderBy('name')->get(['id', 'name']),
        ];
    }

    private function validated(Request $request, ?CollectionCase $case = null): array
    {
        $request->merge(['case_no' => strtoupper(trim((string) $request->input('case_no')))]);

        return $request->validate([
            'case_no' => ['nullable', 'string', 'max:40', Rule::unique('collection_cases', 'case_no')->ignore($case?->id)],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'finance_name' => ['nullable', 'string', 'max:150'],
            'product' => ['nullable', 'string', 'max:100'],
            'loan_account_no' => ['nullable', 'string', 'max:60'],
            'customer_name' => ['required', 'string', 'max:150'],
            'mobile' => ['nullable', 'digits:10'],
            'alternate_mobile' => ['nullable', 'digits:10'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'digits:6'],
            'outstanding_amount' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'emi_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'dpd' => ['required', 'integer', 'min:0', 'max:3650'],
            'status' => ['required', Rule::in(array_keys(CollectionCase::STATUSES))],
        ]);
    }
}
