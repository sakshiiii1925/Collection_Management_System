<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EmployeeController;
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

    // Employee Master
    Route::resource('employees', EmployeeController::class);

    // Employee Login Creation
    Route::post(
        '/employees/{employeeId}/create-login',
        [\App\Http\Controllers\EmployeeLoginController::class, 'store']
    )->middleware('permission:employee_logins.create')
     ->name('employee-logins.store');

});
