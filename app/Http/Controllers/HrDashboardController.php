<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\EmployeeOfficeDetail;

class HrDashboardController extends Controller
{
    public function __invoke()
    {
        return view('dashboard.hr-executive', [
            'total' => Employee::count(),
            'active' => Employee::where('employee_status', 'active')->count(),
            'inactive' => Employee::where('employee_status', '!=', 'active')->count(),
            'withLogin' => Employee::whereNotNull('user_id')->count(),
            'joinedThisMonth' => Employee::whereDate('created_at', '>=', now()->startOfMonth())->count(),
            'byType' => EmployeeOfficeDetail::selectRaw('employee_type, COUNT(*) as total')
                ->whereNotNull('employee_type')->where('employee_type', '!=', '')->groupBy('employee_type')->pluck('total', 'employee_type'),
            'recent' => Employee::with('officeDetails')->latest()->take(6)->get(),
        ]);
    }
}
