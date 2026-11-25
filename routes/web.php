<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeImportController;
use App\Http\Controllers\RolePermissionController;
use App\Http\Controllers\AgencyController;
use App\Http\Controllers\BranchController;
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
    Route::view('/', 'dashboard.index')
        ->middleware('role_or_super_admin:Super Admin')
        ->name('dashboard');
    // Manager Dashboard
    Route::view('/manager/dashboard', 'dashboard.manager')
        ->middleware('role_or_super_admin:Manager')
        ->name('manager.dashboard');

    // Branch Manager Dashboard
    Route::view('/branch-manager/dashboard', 'dashboard.branch-manager')
        ->middleware('role_or_super_admin:Branch Manager')
        ->name('branch-manager.dashboard');

    // Product Manager Dashboard
    Route::view('/product-manager/dashboard', 'dashboard.product-manager')
        ->middleware('role_or_super_admin:Product Manager')
        ->name('product-manager.dashboard');

    // TCO Manager Dashboard
    Route::view('/tco-manager/dashboard', 'dashboard.tco-manager')
        ->middleware('role_or_super_admin:TCO Manager')
        ->name('tco-manager.dashboard');

    Route::view('/tco/dashboard', 'dashboard.tco')
        ->middleware('role_or_super_admin:TCO')
        ->name('tco.dashboard');

    Route::view('/fos/dashboard', 'dashboard.fos')
        ->middleware('role_or_super_admin:FOS')
        ->name('fos.dashboard');
    // TEAM LEADER Dashboard

    Route::view('/team-leader/dashboard', 'dashboard.team-leader')
    ->middleware('role_or_super_admin:TEAM LEADER')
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

    // Employee Login Creation
    Route::post(
        '/employees/{employeeId}/create-login',
        [\App\Http\Controllers\EmployeeLoginController::class, 'store']
    )->middleware('permission:employee_logins.create')
     ->name('employee-logins.store');

<<<<<<< HEAD
    // Employee Login Edit (email / mobile / role / active / password)
    Route::put(
        '/employees/{employeeId}/login',
        [\App\Http\Controllers\EmployeeLoginController::class, 'update']
    )->middleware('permission:employee_logins.create')
     ->name('employee-logins.update');

});
=======
});
>>>>>>> 55273f24257cdb80a73d383b3c5d8a0784788636
