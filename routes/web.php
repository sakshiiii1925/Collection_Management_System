<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeImportController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\CollectionCaseController;
use App\Http\Controllers\AllocationController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\CollectionReceiptController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;

// Public Help Center (reachable before login)
Route::get('/help', [\App\Http\Controllers\HelpCenterController::class, 'index'])
    ->name('help');
// Guest Routes - Login
Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');

});

// Authenticated Routes - Logout
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');


// Protected Dashboard Routes
Route::middleware('auth')->group(function () {

    // Change Password (any logged-in user)
    Route::get('/change-password', [\App\Http\Controllers\Auth\ChangePasswordController::class, 'edit'])->name('password.change');
    Route::put('/change-password', [\App\Http\Controllers\Auth\ChangePasswordController::class, 'update'])->name('password.change.update');

    // Super Admin Dashboard
    Route::get('/', \App\Http\Controllers\ManagerDashboardController::class)
        ->middleware('role_or_super_admin:Super Admin')
        ->name('dashboard');
    // Manager Dashboard
    Route::get('/manager/dashboard', \App\Http\Controllers\ManagerDashboardController::class)
        ->middleware('role_or_super_admin:Manager,HR Executive')
        ->name('manager.dashboard');

    // Branch Manager Dashboard
    Route::get('/branch-manager/dashboard', [\App\Http\Controllers\RoleDashboardController::class, 'show'])
        ->defaults('type', 'branch-manager')
        ->middleware('role_or_super_admin:Branch Manager,HR Executive')
        ->name('branch-manager.dashboard');

    // Product Manager Dashboard
    Route::get('/product-manager/dashboard', [\App\Http\Controllers\RoleDashboardController::class, 'show'])
        ->defaults('type', 'product-manager')
        ->middleware('role_or_super_admin:Product Manager,HR Executive')
        ->name('product-manager.dashboard');

    // TCO Manager Dashboard
    Route::get('/tco-manager/dashboard', [\App\Http\Controllers\RoleDashboardController::class, 'show'])
        ->defaults('type', 'tco-manager')
        ->middleware('role_or_super_admin:TCO Manager,HR Executive')
        ->name('tco-manager.dashboard');

    Route::get('/tco/dashboard', [\App\Http\Controllers\RoleDashboardController::class, 'show'])
        ->defaults('type', 'tco')
        ->middleware('role_or_super_admin:TCO,HR Executive')
        ->name('tco.dashboard');

    Route::get('/fos/dashboard', [\App\Http\Controllers\RoleDashboardController::class, 'show'])
        ->defaults('type', 'fos')
        ->middleware('role_or_super_admin:FOS,HR Executive')
        ->name('fos.dashboard');
    // HR Executive Dashboard
    Route::get('/hr-executive/dashboard', \App\Http\Controllers\HrDashboardController::class)
        ->middleware('role_or_super_admin:HR Executive')
        ->name('hr-executive.dashboard');

    // TEAM LEADER Dashboard

    Route::get('/team-leader/dashboard', [\App\Http\Controllers\RoleDashboardController::class, 'show'])
        ->defaults('type', 'team-leader')
        ->middleware('role_or_super_admin:TEAM LEADER,HR Executive')
        ->name('team-leader.dashboard');

    // Agency & Branch (permissions are enforced inside the controllers)
    Route::resource('agencies', \App\Http\Controllers\AgencyController::class)->except(['show']);
    Route::resource('branches', \App\Http\Controllers\BranchController::class)->except(['show']);

    // Employee Photo
    Route::get('/employees/{id}/photo', [EmployeeController::class, 'photo'])
        ->name('employees.photo');

    // Employee Import (must stay above the employees resource)
    Route::middleware('permission:employees.import')->group(function () {
        Route::get('/employees/import', [EmployeeImportController::class, 'index'])->name('employees.import');
        Route::get('/employees/import/template', [EmployeeImportController::class, 'template'])->name('employees.import.template');
        Route::post('/employees/import', [EmployeeImportController::class, 'store'])->name('employees.import.store');
        Route::delete('/employees/import', [EmployeeImportController::class, 'undo'])->name('employees.import.undo');
        Route::get('/employees/import/credentials', [EmployeeImportController::class, 'credentials'])->name('employees.import.credentials');
    });

    // Employee Master
    Route::resource('employees', EmployeeController::class);

    // Role Permissions (Super Admin / users holding permissions.assign)
    Route::get('/role-permissions', [RolePermissionController::class, 'index'])
        ->middleware('permission:permissions.assign')
        ->name('role-permissions.index');
    Route::put('/role-permissions/{role}', [RolePermissionController::class, 'update'])
        ->middleware('permission:permissions.assign')
        ->name('role-permissions.update');

    // ---- Cases (import routes must stay above the resource) ----
    Route::get('/cases/import', [CollectionCaseController::class, 'importForm'])->name('cases.import');
    Route::post('/cases/import', [CollectionCaseController::class, 'import'])->name('cases.import.store');
    Route::get('/cases/import/template', [CollectionCaseController::class, 'template'])->name('cases.import.template');
    Route::get('/cases/{case}/response', [CollectionCaseController::class, 'response'])->name('cases.response');
    Route::resource('cases', CollectionCaseController::class)
        ->parameters(['cases' => 'case']);

    // ---- Allocation (permissions are enforced inside the controller) ----
    Route::get('/allocations/import', [\App\Http\Controllers\AllocationImportController::class, 'form'])->name('allocations.import');
    Route::post('/allocations/import/source', [\App\Http\Controllers\AllocationImportController::class, 'source'])->name('allocations.import.source');
    Route::get('/allocations/import/mapping', [\App\Http\Controllers\AllocationImportController::class, 'mapping'])->name('allocations.import.mapping');
    Route::post('/allocations/import/mapping', [\App\Http\Controllers\AllocationImportController::class, 'saveMapping'])->name('allocations.import.mapping.save');
    Route::get('/allocations/import/validate', [\App\Http\Controllers\AllocationImportController::class, 'validateData'])->name('allocations.import.validate');
    Route::post('/allocations/import', [\App\Http\Controllers\AllocationImportController::class, 'import'])->name('allocations.import.store');
    Route::get('/allocations/import/results', [\App\Http\Controllers\AllocationImportController::class, 'results'])->name('allocations.import.results');
    Route::get('/allocations/import/changes/{token}', [\App\Http\Controllers\AllocationImportController::class, 'changeReport'])->name('allocations.import.changes');
    Route::post('/allocations/import/cancel', [\App\Http\Controllers\AllocationImportController::class, 'cancel'])->name('allocations.import.cancel');
    Route::get('/allocations/import/template', [\App\Http\Controllers\AllocationImportController::class, 'template'])->name('allocations.import.template');
    Route::get('/allocations', [AllocationController::class, 'index'])->name('allocations.index');
    Route::post('/allocations/assign', [AllocationController::class, 'assign'])->name('allocations.assign');
    Route::get('/allocations/reallocation', [AllocationController::class, 'reallocation'])->name('allocations.reallocation');
    Route::post('/allocations/reallocate', [AllocationController::class, 'reallocate'])->name('allocations.reallocate');
    // Allocation sub-tabs (static paths: keep above the {allocation} route)
    $tools = \App\Http\Controllers\AllocationToolsController::class;
    Route::get('/allocations/list', [$tools, 'list'])->name('allocations.list');
    Route::get('/allocations/list/download', [$tools, 'listDownload'])->name('allocations.list.download');
    Route::get('/allocations/report', [$tools, 'report'])->name('allocations.report');
    Route::get('/allocations/report/values', [$tools, 'reportValues'])->name('allocations.report.values');
    Route::get('/allocations/report/download', [$tools, 'reportDownload'])->name('allocations.report.download');
    Route::get('/allocations/delete', [$tools, 'deleteIndex'])->name('allocations.delete');
    Route::post('/allocations/delete', [$tools, 'deleteRemove'])->name('allocations.delete.remove');
    Route::get('/allocations/tco-reallocation', [$tools, 'tcoReallocation'])->name('allocations.tco-reallocation');
    Route::post('/allocations/tco-reallocate', [$tools, 'tcoReallocate'])->name('allocations.tco-reallocate');
    Route::get('/allocations/monthly', [$tools, 'monthly'])->name('allocations.monthly');
    Route::get('/allocations/download', [$tools, 'download'])->name('allocations.download');
    Route::get('/allocations/download/file', [$tools, 'downloadFile'])->name('allocations.download.file');
    Route::get('/allocations/monthly/download', [$tools, 'monthlyDownload'])->name('allocations.monthly.download');
    Route::post('/allocations/{allocation}/release', [AllocationController::class, 'release'])->name('allocations.release');

    // ---- Reports ----
    $reports = \App\Http\Controllers\ReportController::class;
    Route::get('/reports', [$reports, 'index'])->name('reports.index');
    Route::get('/reports/manager-approval', [$reports, 'managerApproval'])->name('reports.manager-approval');
    Route::get('/reports/manager-approval/download', [$reports, 'managerApprovalDownload'])->name('reports.manager-approval.download');
    Route::get('/reports/manager-approval/checking', [$reports, 'managerCheckingDownload'])->name('reports.manager-checking.download');
    $ptp = \App\Http\Controllers\PtpMasterController::class;
    Route::get('/reports/ptp-master', [$ptp, 'index'])->name('reports.ptp-master');
    Route::get('/reports/ptp-master/download', [$ptp, 'download'])->name('reports.ptp-master.download');
    Route::post('/reports/ptp-master', [$ptp, 'store'])->name('reports.ptp-master.store');
    Route::get('/reports/ptp-master/{ptp}/edit', [$ptp, 'edit'])->name('reports.ptp-master.edit');
    Route::put('/reports/ptp-master/{ptp}', [$ptp, 'update'])->name('reports.ptp-master.update');
    Route::get('/reports/follow-up-summary', [$reports, 'followUpSummary'])->name('reports.follow-up-summary');
    Route::get('/reports/follow-up-summary/download', [$reports, 'followUpSummaryDownload'])->name('reports.follow-up-summary.download');
    Route::get('/resolution', [$reports, 'resolution'])->name('resolution.index');

    // ---- Follow-ups ----
    // A Product Manager sees only Customer Visit Response; the follow-up pages redirect there.
    Route::middleware(\App\Http\Middleware\ProductManagerVisitResponseOnly::class)->group(function () {
    Route::get('/follow-ups', [FollowUpController::class, 'index'])->name('follow-ups.index');
    Route::get('/follow-ups/feedback', [FollowUpController::class, 'feedback'])->name('follow-ups.feedback');
    // Visit-only pages: "List Visit" and "Visit Response" (From / To / Product / Finance filters)
    Route::get('/follow-ups/visits', [FollowUpController::class, 'index'])->defaults('visitOnly', true)->name('follow-ups.visits');
    Route::get('/follow-ups/visit-response', [FollowUpController::class, 'feedback'])->defaults('visitOnly', true)->name('follow-ups.visit-response');
    Route::get('/follow-ups/call-response', [FollowUpController::class, 'feedback'])->defaults('callOnly', true)->name('follow-ups.call-response');
    Route::get('/follow-ups/feedback/download', [FollowUpController::class, 'feedbackDownload'])->name('follow-ups.feedback.download');
    // Follow-up data upload wizard (permission enforced inside the controller)
    $fuImport = \App\Http\Controllers\FollowUpImportController::class;
    Route::get('/follow-ups/import', [$fuImport, 'form'])->name('follow-ups.import');
    Route::post('/follow-ups/import/source', [$fuImport, 'source'])->name('follow-ups.import.source');
    Route::get('/follow-ups/import/mapping', [$fuImport, 'mapping'])->name('follow-ups.import.mapping');
    Route::post('/follow-ups/import/mapping', [$fuImport, 'saveMapping'])->name('follow-ups.import.mapping.save');
    Route::get('/follow-ups/import/validate', [$fuImport, 'validateData'])->name('follow-ups.import.validate');
    Route::post('/follow-ups/import', [$fuImport, 'import'])->name('follow-ups.import.store');
    Route::get('/follow-ups/import/results', [$fuImport, 'results'])->name('follow-ups.import.results');
    Route::post('/follow-ups/import/cancel', [$fuImport, 'cancel'])->name('follow-ups.import.cancel');
    Route::get('/follow-ups/import/template', [$fuImport, 'template'])->name('follow-ups.import.template');
    });
    Route::post('/cases/{case}/follow-ups', [FollowUpController::class, 'store'])->middleware(\App\Http\Middleware\LockCollections::class)->name('follow-ups.store');
    // Customer Response (case-wise call / visit result, PTP Master codes): TCO = calls, FOS = visits
    Route::get('/tco/responses', \App\Http\Controllers\CustomerResponseController::class)->defaults('type', 'tco')->name('tco.responses');
    Route::get('/fos/performance', [\App\Http\Controllers\RoleDashboardController::class, 'performance'])->name('fos.performance');
    Route::get('/tco/performance', [\App\Http\Controllers\RoleDashboardController::class, 'tcoPerformance'])->name('tco.performance');
    Route::get('/fos/product-collection', [\App\Http\Controllers\RoleDashboardController::class, 'productCollection'])->name('fos.product-collection');
    Route::get('/fos/responses', \App\Http\Controllers\CustomerResponseController::class)->defaults('type', 'fos')->name('fos.responses');
    Route::post('/cases/{case}/follow-ups/feedback', [FollowUpController::class, 'addFeedback'])->middleware(\App\Http\Middleware\LockCollections::class)->name('follow-ups.feedback.store');
    Route::put('/follow-ups/{followUp}/complete', [FollowUpController::class, 'complete'])->middleware(\App\Http\Middleware\LockCollections::class)->name('follow-ups.complete');
    Route::put('/follow-ups/{followUp}/response', [FollowUpController::class, 'updateResponse'])->middleware(\App\Http\Middleware\LockCollections::class)->name('follow-ups.response.update');
    Route::put('/follow-ups/{followUp}/cancel', [FollowUpController::class, 'cancel'])->name('follow-ups.cancel');

    // ---- Collections (receipts) ----
    Route::get('/collections', [CollectionReceiptController::class, 'index'])->name('collections.index');
    Route::get('/collections/create', [CollectionReceiptController::class, 'create'])->name('collections.create');
    Route::get('/collections/approval', [CollectionReceiptController::class, 'approval'])->name('collections.approval');
    Route::get('/collections/pending', [CollectionReceiptController::class, 'pending'])->name('collections.pending');
    Route::get('/collections/sheet', [CollectionReceiptController::class, 'sheet'])->name('collections.sheet');
    Route::get('/collections/approved', [CollectionReceiptController::class, 'approved'])->name('collections.approved');
    Route::post('/collections/bulk-verify', [CollectionReceiptController::class, 'bulkVerify'])->middleware(\App\Http\Middleware\LockCollections::class)->name('collections.bulk-verify');
    Route::get('/collections/daily', [CollectionReceiptController::class, 'daily'])->name('collections.daily')->middleware(\App\Http\Middleware\ProductManagerVisitResponseOnly::class);
    Route::get('/collections/daily/export', [CollectionReceiptController::class, 'dailyExport'])->name('collections.daily.export')->middleware(\App\Http\Middleware\ProductManagerVisitResponseOnly::class);
    Route::get('/collections/daily/cash-format', [CollectionReceiptController::class, 'cashFormatExport'])->name('collections.daily.cash-format')->middleware(\App\Http\Middleware\ProductManagerVisitResponseOnly::class);
    // Loan collection data upload wizard (permissions are enforced inside the controller)
    $collImport = \App\Http\Controllers\CollectionImportController::class;
    Route::get('/collections/import', [$collImport, 'form'])->name('collections.import');
    Route::post('/collections/import/source', [$collImport, 'source'])->name('collections.import.source');
    Route::get('/collections/import/mapping', [$collImport, 'mapping'])->name('collections.import.mapping');
    Route::post('/collections/import/mapping', [$collImport, 'saveMapping'])->name('collections.import.mapping.save');
    Route::get('/collections/import/validate', [$collImport, 'validateData'])->name('collections.import.validate');
    Route::post('/collections/import', [$collImport, 'import'])->middleware(\App\Http\Middleware\LockCollections::class)->name('collections.import.store');
    Route::get('/collections/import/results', [$collImport, 'results'])->name('collections.import.results');
    Route::post('/collections/import/cancel', [$collImport, 'cancel'])->name('collections.import.cancel');
    Route::get('/collections/import/template', [$collImport, 'template'])->name('collections.import.template');
    Route::get('/collections/export', [CollectionReceiptController::class, 'export'])->name('collections.export');
    Route::post('/collections', [CollectionReceiptController::class, 'store'])->middleware(\App\Http\Middleware\LockCollections::class)->name('collections.store');
    Route::get('/collections/{receipt}/approval', [CollectionReceiptController::class, 'approvalShow'])->whereNumber('receipt')->name('collections.approval.show');
    Route::post('/collections/{receipt}/approval', [CollectionReceiptController::class, 'approvalSave'])->whereNumber('receipt')->middleware(\App\Http\Middleware\LockCollections::class)->name('collections.approval.save');
    Route::post('/collections/{receipt}/verify', [CollectionReceiptController::class, 'verify'])->middleware(\App\Http\Middleware\LockCollections::class)->name('collections.verify');
    Route::post('/collections/{receipt}/reject', [CollectionReceiptController::class, 'reject'])->middleware(\App\Http\Middleware\LockCollections::class)->name('collections.reject');
    Route::delete('/collections/{receipt}', [CollectionReceiptController::class, 'destroy'])->middleware(\App\Http\Middleware\LockCollections::class)->name('collections.destroy');

    // FOS Mapping: Super Admin and Manager only
    Route::middleware('role_or_super_admin:Manager')->group(function () {
        Route::get('/fos-mapping', [\App\Http\Controllers\FosMappingController::class, 'index'])->name('fos-mapping.index');
        Route::get('/fos-mapping/create', [\App\Http\Controllers\FosMappingController::class, 'create'])->name('fos-mapping.create');
        Route::post('/fos-mapping', [\App\Http\Controllers\FosMappingController::class, 'store'])->name('fos-mapping.store');
        Route::delete('/fos-mapping/{employee}/product/{product}', [\App\Http\Controllers\FosMappingController::class, 'destroyProduct'])->name('fos-mapping.product.destroy');
        Route::get('/fos-mapping/bulk', [\App\Http\Controllers\FosMappingController::class, 'bulk'])->name('fos-mapping.bulk');
        Route::post('/fos-mapping/bulk', [\App\Http\Controllers\FosMappingController::class, 'bulkSave'])->name('fos-mapping.bulk.save');
        Route::post('/fos-mapping/upload', [\App\Http\Controllers\FosMappingController::class, 'upload'])->name('fos-mapping.upload');
        Route::get('/fos-mapping/{employee}/edit', [\App\Http\Controllers\FosMappingController::class, 'edit'])->name('fos-mapping.edit');
        Route::put('/fos-mapping/{employee}', [\App\Http\Controllers\FosMappingController::class, 'update'])->name('fos-mapping.update');
    });

    // Employee Login Creation
    Route::post(
        '/employees/{employeeId}/create-login',
        [\App\Http\Controllers\EmployeeLoginController::class, 'store']
    )->middleware('permission:employee_logins.create')
     ->name('employee-logins.store');

    // Employee Login Edit (email / mobile / role / active / password)
    Route::put(
        '/employees/{employeeId}/login',
        [\App\Http\Controllers\EmployeeLoginController::class, 'update']
    )->middleware('permission:employee_logins.create')
     ->name('employee-logins.update');

    // Employee Password Change (admin dashboard, any employee with a login)
    Route::put(
        '/employees/{employeeId}/password',
        [\App\Http\Controllers\EmployeeLoginController::class, 'changePassword']
    )->middleware('permission:employee_logins.create')
     ->name('employee-logins.password');

});
