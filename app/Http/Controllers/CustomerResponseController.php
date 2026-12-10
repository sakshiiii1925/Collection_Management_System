<?php

namespace App\Http\Controllers;

use App\Models\CollectionCase;
use App\Models\Employee;
use App\Models\FollowUp;
use App\Models\PtpMaster;
use Illuminate\Http\Request;

/**
 * Sidebar "TCO" / "FOS" > Customer Response: case-wise list of what the customer said on a call (TCO) or a visit (FOS).
 *  - TCO / FOS: their own allocated cases, with a form to add the response.
 *  - Team Leader, Product Manager, TCO Manager, Branch Manager, Manager, Super Admin: view-only. They see the responses of
 *    the cases they are allowed to see (CollectionCase::visibleTo). Nobody gets a page without the tco.view / fos.view permission.
 * Saving goes through FollowUpController::addFeedback (PTP Master code, promise, next follow-up).
 */
class CustomerResponseController extends Controller
{
    private const TYPES = [
        'tco' => ['role' => 'TCO', 'title' => 'TCO – My Allocation & Customer Response', 'verb' => 'call', 'modes' => ['call', 'sms', 'whatsapp', 'confirmation'], 'permission' => 'tco.view'],
        'fos' => ['role' => 'FOS', 'title' => 'FOS – My Allocation & Customer Response', 'verb' => 'visit', 'modes' => ['visit'], 'permission' => 'fos.view'],
    ];

    public function __invoke(Request $request, string $type)
    {
        $cfg = self::TYPES[$type] ?? abort(404);
        $user = $request->user();
        abort_unless($user->can($cfg['permission']), 403);

        $role = $cfg['role'];
        $modes = $cfg['modes'];
        $me = Employee::with('officeDetails')->where('user_id', $user->id)->first();
        $isOwnRole = strtoupper((string) $me?->officeDetails?->employee_type) === $role;
        // only the TCO / FOS themselves add responses (on their own allocation); every other role just views them
        $canAdd = $isOwnRole && FollowUp::responderRole($user) === $role;

        $respondedIn = function ($q) use ($modes, $request) {
            $q->where('status', 'completed')->whereIn('mode', $modes)
                ->when($request->filled('from'), fn ($w) => $w->whereDate('completed_at', '>=', $request->from))
                ->when($request->filled('to'), fn ($w) => $w->whereDate('completed_at', '<=', $request->to));
        };

        $base = CollectionCase::query()
            ->visibleTo($user)
            ->active()
            ->whereHas('currentAllocations', fn ($a) => $a->where('role_type', $role)
                ->when($request->filled('employee_id'), fn ($w) => $w->where('employee_id', $request->employee_id)))
            ->when($request->filled('bucket'), fn ($q) => $q->where('bucket', $request->bucket))
            ->when($request->filled('finance_name'), fn ($q) => $q->where('finance_name', $request->finance_name))
            ->when($request->filled('product'), fn ($q) => $q->where('product', $request->product))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim($request->search) . '%';
                $q->where(fn ($w) => $w->where('loan_account_no', 'like', $term)->orWhere('case_no', 'like', $term)->orWhere('customer_name', 'like', $term));
            });

        $answered = $request->input('response');
        $list = (clone $base)
            ->when($answered === 'responded' || $request->filled('from') || $request->filled('to'), fn ($q) => $q->whereHas('followUps', $respondedIn))
            ->when($answered === 'none' && ! $request->filled('from') && ! $request->filled('to'), fn ($q) => $q->whereDoesntHave('followUps', fn ($f) => $f->where('status', 'completed')->whereIn('mode', $modes)))
            ->with([
                'currentAllocations' => fn ($a) => $a->where('role_type', $role)->with('employee:id,employee_id,name_as_per_aadhaar'),
                'followUps' => fn ($f) => $f->where('status', 'completed')->whereIn('mode', $modes)
                    ->with(['ptpMaster', 'employee:id,name_as_per_aadhaar'])->orderByDesc('completed_at')->orderByDesc('id'),
            ])
            ->orderByDesc('dpd')->orderByDesc('outstanding_amount');

        if (\App\Support\TableExport::wants($request)) {
            return \App\Support\TableExport::send($request, strtoupper($type) . '_Customer_Response',
                ['Case No', 'Customer', 'Loan A/C No', 'Finance', 'Product', 'Bucket', 'DPD', 'EMI', 'Total Due', 'Mobile', 'Alternate Mobile', 'Address', 'City', 'Pincode',
                 $role, 'Allocated On', 'Responses', 'Latest Response Date', 'Latest Code', 'Latest Remarks', 'Promise Date', 'Promise Amount'],
                $list->reorder()->orderBy('collection_cases.id'),
                function ($c) {
                    $last = $c->followUps->first();
                    $alloc = $c->currentAllocations->first();

                    return [
                        $c->case_no, $c->customer_name, $c->loan_account_no, $c->finance_name, $c->product, $c->bucket, (int) $c->dpd,
                        (float) $c->emi_amount, (float) $c->outstanding_amount, $c->mobile, $c->alternate_mobile, $c->address, $c->city, $c->pincode,
                        $alloc?->employee?->name_as_per_aadhaar, $alloc?->allocated_at?->format('Y-m-d'), $c->followUps->count(),
                        $last ? ($last->completed_at ?? $last->due_date)?->format('Y-m-d') : null, $last?->ptp_sub_code,
                        $last ? trim(($last->ptpMaster?->remarks ?? '') . ($last->remarks ? ' · ' . $last->remarks : '')) : null,
                        $last?->promise_date?->format('Y-m-d'), $last?->promise_amount !== null ? (float) $last->promise_amount : null,
                    ];
                });
        }

        $list = $list->paginate(20)->withQueryString();

        $withResponse = (clone $base)->whereHas('followUps', fn ($f) => $f->where('status', 'completed')->whereIn('mode', $modes))->count();
        $total = (clone $base)->count();

        return view('customer-responses.index', [
            'type' => $type,
            'cfg' => $cfg,
            'cases' => $list,
            'canAdd' => $canAdd,
            'options' => PtpMaster::optionsFor($role),
            'stats' => ['total' => $total, 'responded' => $withResponse, 'none' => $total - $withResponse],
            'staff' => Employee::ofType([$role])->orderBy('name_as_per_aadhaar')->get(['id', 'name_as_per_aadhaar']),
            'showStaffFilter' => ! $isOwnRole,
            'finances' => \App\Models\EmployeeOfficeDetail::FINANCES,
            'products' => \App\Models\EmployeeOfficeDetail::PRODUCTS,
        ]);
    }
}
