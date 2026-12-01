<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Redirect\AdminController;
use App\Http\Controllers\Redirect\CustomerController;
use App\Http\Controllers\Redirect\EmployeeController;
use App\Http\Controllers\Redirect\ManagerController;
use App\Http\Controllers\Redirect\SupplierController;
use App\Http\Controllers\tables\UserController;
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
    Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
    Route::get('/managers', [AdminController::class, 'showManagers'])->name('managers');
    Route::get('/employees', [AdminController::class, 'showEmployees'])->name('employees');
    Route::get('/suppliers', [AdminController::class, 'showSuppliers'])->name('suppliers');
    Route::get('/customers', [AdminController::class, 'showCustomers'])->name('customers');
    Route::resource('users', UserController::class);
});

// Manager routes
Route::get('/manager/dashboard', [ManagerController::class, 'index'])
    ->middleware(['auth', 'role:manager'])
    ->name('manager.dashboard');

// Employee routes
Route::get('/employee/dashboard', [EmployeeController::class, 'index'])
    ->middleware(['auth', 'role:employee'])
    ->name('employee.dashboard');

// Customer routes
Route::get('/customer/dashboard', [CustomerController::class, 'index'])
    ->middleware(['auth', 'role:customer'])
    ->name('customer.dashboard');

// Supplier routes
Route::get('/supplier/dashboard', [SupplierController::class, 'index'])
    ->middleware(['auth', 'role:supplier'])
    ->name('supplier.dashboard');
