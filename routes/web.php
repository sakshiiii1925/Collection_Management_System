<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeImportController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\AgencyController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CollectionCaseController;
use App\Http\Controllers\AllocationController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\CollectionReceiptController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;

// Guest Routes - Login
Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->name('login.store');

});

// Authenticated Routes - Logout
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');


// Protected Dashboard Routes
Route::middleware('auth')->group(function () {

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

    // Employee Photo
    Route::get('/employees/{id}/photo', [EmployeeController::class, 'photo'])
        ->name('employees.photo');

    // Employee Import (must stay above the employees resource)
    Route::middleware('permission:employees.import')->group(function () {
        Route::get('/employees/import', [EmployeeImportController::class, 'index'])->name('employees.import');
        Route::get('/employees/import/template', [EmployeeImportController::class, 'template'])->name('employees.import.template');
        Route::post('/employees/import', [EmployeeImportController::class, 'store'])->name('employees.import.store');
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

    // Agency & Branch (permissions are enforced inside the controllers)
    Route::resource('agencies', AgencyController::class)->except(['show']);
    Route::resource('branches', BranchController::class)->except(['show']);

    // ---- Cases (import routes must stay above the resource) ----
    Route::get('/cases/import', [CollectionCaseController::class, 'importForm'])->name('cases.import');
    Route::post('/cases/import', [CollectionCaseController::class, 'import'])->name('cases.import.store');
    Route::get('/cases/import/template', [CollectionCaseController::class, 'template'])->name('cases.import.template');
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
    Route::post('/allocations/import/cancel', [\App\Http\Controllers\AllocationImportController::class, 'cancel'])->name('allocations.import.cancel');
    Route::get('/allocations/import/template', [\App\Http\Controllers\AllocationImportController::class, 'template'])->name('allocations.import.template');
    Route::get('/allocations', [AllocationController::class, 'index'])->name('allocations.index');
    Route::post('/allocations/assign', [AllocationController::class, 'assign'])->name('allocations.assign');
    Route::get('/allocations/reallocation', [AllocationController::class, 'reallocation'])->name('allocations.reallocation');
    Route::post('/allocations/reallocate', [AllocationController::class, 'reallocate'])->name('allocations.reallocate');
    // Allocation sub-tabs (static paths: keep above the {allocation} route)
    $tools = \App\Http\Controllers\AllocationToolsController::class;
    Route::get('/allocations/list', [$tools, 'list'])->name('allocations.list');
    Route::get('/allocations/report', [$tools, 'report'])->name('allocations.report');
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

    // ---- Follow-ups ----
    Route::get('/follow-ups', [FollowUpController::class, 'index'])->name('follow-ups.index');
    Route::post('/cases/{case}/follow-ups', [FollowUpController::class, 'store'])->name('follow-ups.store');
    Route::put('/follow-ups/{followUp}/complete', [FollowUpController::class, 'complete'])->name('follow-ups.complete');
    Route::put('/follow-ups/{followUp}/cancel', [FollowUpController::class, 'cancel'])->name('follow-ups.cancel');

    // ---- Collections (receipts) ----
    Route::get('/collections', [CollectionReceiptController::class, 'index'])->name('collections.index');
    Route::get('/collections/create', [CollectionReceiptController::class, 'create'])->name('collections.create');
    Route::get('/collections/export', [CollectionReceiptController::class, 'export'])->name('collections.export');
    Route::post('/collections', [CollectionReceiptController::class, 'store'])->name('collections.store');
    Route::post('/collections/{receipt}/verify', [CollectionReceiptController::class, 'verify'])->name('collections.verify');
    Route::post('/collections/{receipt}/reject', [CollectionReceiptController::class, 'reject'])->name('collections.reject');
    Route::delete('/collections/{receipt}', [CollectionReceiptController::class, 'destroy'])->name('collections.destroy');

    // FOS assignment list (manager / TCO / product manager / product)
    Route::get('/fos-mapping', [\App\Http\Controllers\FosMappingController::class, 'index'])->name('fos-mapping.index');
    Route::get('/fos-mapping/{employee}/edit', [\App\Http\Controllers\FosMappingController::class, 'edit'])->name('fos-mapping.edit');
    Route::put('/fos-mapping/{employee}', [\App\Http\Controllers\FosMappingController::class, 'update'])->name('fos-mapping.update');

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

});
