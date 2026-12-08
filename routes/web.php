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
use App\Http\Controllers\Dashboard\CustomerDashboardController;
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
        Route::get('/admin/managers', [UserController::class, 'employees'])->name('managers');
        Route::resource('users', UserController::class);
        Route::apiResource('orders', OrderController::class);
        Route::apiResource('products', ProductController::class);
        Route::apiResource('inventory', InventoryController::class);
    });

    // TICKETS (Admin & Manager)
    Route::middleware('role:admin,manager')->prefix('tickets')->name('tickets.')->group(function () {
        Route::get('/', [TicketController::class, 'index'])->name('index');
        Route::get('/{ticket}', [TicketController::class, 'show'])->name('show');
        Route::patch('/{ticket}/status', [TicketController::class, 'updateStatus'])->name('status');
        Route::get('/{ticket}/create-job', [TicketController::class, 'createJob'])->name('create-job');
        Route::post('/{ticket}/create-job', [TicketController::class, 'storeJob'])->name('store-job');
    });

    // JOBS
    Route::middleware('job')->group(function () {
        Route::get('jobs', [JobManagementController::class, 'index'])->name('jobs.page');
        Route::get('jobs/create', [JobManagementController::class, 'create'])->name('jobs.create-page');
        Route::post('jobs', [JobManagementController::class, 'store'])->name('jobs.store-page');
        Route::patch('jobs/{job}/assign', [JobManagementController::class, 'assign'])->name('jobs.assign');
    });

    // Employee-Dashoard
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
        Route::get('/manager/team', [UserController::class, 'employees'])->name('manager.team');
    });

    // Customer Dashboard & Ticket Requests
    Route::middleware('role:customer')->prefix('customer')->name('customer.')->group(function () {
        Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/tickets', [CustomerDashboardController::class, 'tickets'])->name('tickets.index');
        Route::get('/tickets/create', [CustomerDashboardController::class, 'createTicket'])->name('tickets.create');
        Route::post('/tickets', [CustomerDashboardController::class, 'storeTicket'])->name('tickets.store');
        Route::get('/tickets/{ticket}', [CustomerDashboardController::class, 'showTicket'])->name('tickets.show');
        Route::patch('/tickets/{ticket}/close', [CustomerDashboardController::class, 'closeTicket'])->name('tickets.close');
    });
});

Route::view('/supplier/dashboard', 'dashboard.supplier')
    ->middleware('role:supplier')
    ->name('supplier.dashboard');
