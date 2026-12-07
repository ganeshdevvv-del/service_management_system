<?php

use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\JobManagementController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Dashboard\AdminDashboardController;
use App\Http\Controllers\Dashboard\EmployeeDashboardController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');  // show login page
Route::get('/login', [LoginController::class, 'index'])->name('login');
Route::post('/login', [LoginController::class, 'authenticate'])->name('login.submit');

// group all dashboads in single middleware
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');

    Route::middleware('role:admin')->name('admin.')->group(function () {
        Route::get('/admin/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

        Route::view('/admin/managers', 'dashboard.manager')->name('managers');
        Route::get('/admin/employees', [UserController::class, 'employees'])->name('employees');
        Route::view('/admin/suppliers', 'dashboard.supplier')->name('suppliers');
        Route::view('/admin/customers', 'dashboard.customer')->name('customers');

        Route::resource('users', UserController::class);
        Route::apiResource('orders', OrderController::class);
        Route::apiResource('products', ProductController::class);
        Route::apiResource('tickets', TicketController::class);
        Route::apiResource('inventory', InventoryController::class);
    });

    Route::middleware('job')->group(function () {
        Route::get('jobs', [JobManagementController::class, 'index'])->name('jobs.page');
        Route::get('jobs/create', [JobManagementController::class, 'create'])->name('jobs.create-page');
        Route::post('jobs', [JobManagementController::class, 'store'])->name('jobs.store-page');
        Route::patch('jobs/{job}/assign', [JobManagementController::class, 'assign'])->name('jobs.assign');
    });

    Route::middleware('role:employee')->group(function () {
        Route::get('/employee/dashboard', [EmployeeDashboardController::class, 'index'])->name('employee.dashboard');
        Route::get('/employee/jobs', [EmployeeDashboardController::class, 'jobs'])->name('employee.jobs.index');
        Route::get('/employee/jobs/{job}', [EmployeeDashboardController::class, 'show'])->name('employee.jobs.show');
        Route::post('/employee/jobs/{job}/claim', [EmployeeDashboardController::class, 'claimJob'])->name('employee.jobs.claim');
        Route::delete('/employee/jobs/{job}/assignment', [EmployeeDashboardController::class, 'unassignJob'])->name('employee.jobs.unassign');
        Route::patch('/employee/jobs/{job}/status', [EmployeeDashboardController::class, 'updateStatus'])->name('employee.jobs.status');
    });

    Route::middleware('role:manager')->group(function () {
        Route::view('/manager/dashboard', 'dashboard.manager')->name('manager.dashboard');

        });
    });

    Route::view('/customer/dashboard', 'dashboard.customer')
        ->middleware('role:customer')
        ->name('customer.dashboard');

    Route::view('/supplier/dashboard', 'dashboard.supplier')
        ->middleware('role:supplier')
        ->name('supplier.dashboard');
