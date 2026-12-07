<?php

use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Dashboard\AdminDashboardController;
use App\Http\Controllers\Dashboard\EmployeeDashboardController;
use Illuminate\Support\Facades\Route;

// Default route
Route::redirect('/', '/login');

// shows Login page...
Route::get('/login', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate'])->name('login.submit');

// show logout page..
Route::post('/logout', [LogoutController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::view('/managers', 'dashboard.manager')->name('managers');
    Route::get('/employees', [UserController::class, 'employees'])->name('employees');
    Route::view('/suppliers', 'dashboard.supplier')->name('suppliers');
    Route::view('/customers', 'dashboard.customer')->name('customers');
});

// Manager routes
Route::view('/manager/dashboard', 'dashboard.manager')
    ->middleware(['auth', 'role:manager'])
    ->name('manager.dashboard');

// Employee routes
Route::get('/employee/dashboard', [EmployeeDashboardController::class, 'index'])
    ->middleware(['auth', 'role:employee'])
    ->name('employee.dashboard');
Route::get('/employee/jobs/{job}', [EmployeeDashboardController::class, 'show'])
    ->middleware(['auth', 'role:employee'])
    ->name('employee.jobs.show');
Route::post('/employee/jobs/{job}/claim', [EmployeeDashboardController::class, 'claimJob'])
    ->middleware(['auth', 'role:employee'])
    ->name('employee.jobs.claim');
Route::delete('/employee/jobs/{job}/assignment', [EmployeeDashboardController::class, 'unassignJob'])
    ->middleware(['auth', 'role:employee'])
    ->name('employee.jobs.unassign');
Route::patch('/employee/jobs/{job}/status', [EmployeeDashboardController::class, 'updateStatus'])
    ->middleware(['auth', 'role:employee'])
    ->name('employee.jobs.status');

// Customer routes
Route::view('/customer/dashboard', 'dashboard.customer')
    ->middleware(['auth', 'role:customer'])
    ->name('customer.dashboard');

// Supplier routes
Route::view('/supplier/dashboard', 'dashboard.supplier')
    ->middleware(['auth', 'role:supplier'])
    ->name('supplier.dashboard');
