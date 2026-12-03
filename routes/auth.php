<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Dashboard\AdminDashboardController;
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
    Route::view('/employees', 'dashboard.employee')->name('employees');
    Route::view('/suppliers', 'dashboard.supplier')->name('suppliers');
    Route::view('/customers', 'dashboard.customer')->name('customers');
});

// Manager routes
Route::view('/manager/dashboard', 'dashboard.manager')
    ->middleware(['auth', 'role:manager'])
    ->name('manager.dashboard');

// Employee routes
Route::view('/employee/dashboard', 'dashboard.employee')
    ->middleware(['auth', 'role:employee'])
    ->name('employee.dashboard');

// Customer routes
Route::view('/customer/dashboard', 'dashboard.customer')
    ->middleware(['auth', 'role:customer'])
    ->name('customer.dashboard');

// Supplier routes
Route::view('/supplier/dashboard', 'dashboard.supplier')
    ->middleware(['auth', 'role:supplier'])
    ->name('supplier.dashboard');
