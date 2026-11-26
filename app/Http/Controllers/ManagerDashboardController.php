<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;
use App\Models\CaseAllocation;
use App\Models\CollectionCase;
use App\Models\CollectionReceipt;
use App\Models\FollowUp;
use Illuminate\Support\Facades\DB;

class ManagerDashboardController extends Controller
{
    public function __invoke()
    {
        $totalEmployees = Employee::count();
        $activeEmployees = Employee::where('employee_status', 'active')->count();
        $withLogin = Employee::whereNotNull('user_id')->count();

        $byType = EmployeeOfficeDetail::selectRaw('employee_type, COUNT(*) as total')
            ->whereNotNull('employee_type')->where('employee_type', '!=', '')
            ->groupBy('employee_type')->pluck('total', 'employee_type');

        $byBranch = EmployeeOfficeDetail::selectRaw('branch_name, COUNT(*) as total')
            ->whereNotNull('branch_name')->where('branch_name', '!=', '')
            ->groupBy('branch_name')->orderByDesc('total')->pluck('total', 'branch_name');

        $pendingDocs = EmployeeOfficeDetail::where('document_status', 'pending')->count();

        // ---- Collections / cases ----
        $monthStart = now()->startOfMonth()->toDateString();
        $active = CollectionCase::active();
        $activeCount = (clone $active)->count();
        $totalOutstanding = (float) (clone $active)->sum('outstanding_amount');
        $monthCollected = (float) CollectionReceipt::verified()->whereDate('collected_on', '>=', $monthStart)->sum('amount');
        $todayCollected = (float) CollectionReceipt::verified()->whereDate('collected_on', today())->sum('amount');
        $pendingReceipts = CollectionReceipt::where('status', 'pending');

        $byBucket = CollectionCase::active()
            ->selectRaw('bucket, COUNT(*) as total, SUM(outstanding_amount) as amount')
            ->groupBy('bucket')->get()->keyBy('bucket');

        $byStatus = CollectionCase::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $topCollectors = CollectionReceipt::verified()
            ->whereDate('collected_on', '>=', $monthStart)
            ->whereNotNull('collected_by')
            ->select('collected_by', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as receipts'))
            ->groupBy('collected_by')->orderByDesc('total')->limit(5)
            ->with('collector:id,name_as_per_aadhaar')->get();

        return view('dashboard.manager', [
            'activeCases' => $activeCount,
            'totalCases' => CollectionCase::count(),
            'totalOutstanding' => $totalOutstanding,
            'monthCollected' => $monthCollected,
            'todayCollected' => $todayCollected,
            // collected this month vs what was still outstanding + collected
            'collectionEfficiency' => ($monthCollected + $totalOutstanding) > 0
                ? round($monthCollected / ($monthCollected + $totalOutstanding) * 100, 1) : 0,
            'unallocatedCases' => CollectionCase::active()->unallocated()->count(),
            'allocatedCases' => CaseAllocation::whereNull('released_at')->distinct('case_id')->count('case_id'),
            'pendingReceiptCount' => (clone $pendingReceipts)->count(),
            'pendingReceiptAmount' => (float) (clone $pendingReceipts)->sum('amount'),
            'followUpsToday' => FollowUp::dueToday()->count(),
            'followUpsOverdue' => FollowUp::overdue()->count(),
            'promisesDue' => FollowUp::where('status', 'completed')->where('outcome', 'promise_to_pay')
                ->whereDate('promise_date', '<=', today())
                ->whereHas('case', fn ($q) => $q->whereIn('status', ['promised']))->count(),
            'byBucket' => $byBucket,
            'byStatus' => $byStatus,
            'topCollectors' => $topCollectors,
            'recentReceipts' => CollectionReceipt::with(['case:id,case_no,customer_name', 'collector:id,name_as_per_aadhaar'])->latest('id')->take(6)->get(),
            'totalEmployees' => $totalEmployees,
            'activeEmployees' => $activeEmployees,
            'inactiveEmployees' => $totalEmployees - $activeEmployees,
            'withLogin' => $withLogin,
            'withoutLogin' => $totalEmployees - $withLogin,
            'pendingDocs' => $pendingDocs,
            'byType' => $byType,
            'byBranch' => $byBranch,
            'agencyCount' => Agency::count(),
            'branchCount' => Branch::count(),
            'recentEmployees' => Employee::with('officeDetails')->latest()->take(6)->get(),
        ]);
    }
}
