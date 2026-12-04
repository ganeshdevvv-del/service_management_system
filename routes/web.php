<?php

use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\JobController;
use App\Http\Controllers\Admin\JobManagementController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php'; // redirect to auth router

Route::middleware(['auth', 'role:admin'])->name('admin.')->group(function () {
    Route::resource('users', UserController::class);
    Route::get('admin/jobs', [JobManagementController::class, 'index'])->name('jobs.page');
    Route::get('admin/jobs/create', [JobManagementController::class, 'create'])->name('jobs.create-page');
    Route::post('admin/jobs', [JobManagementController::class, 'store'])->name('jobs.store-page');
    Route::patch('admin/jobs/{job}/assign', [JobManagementController::class, 'assign'])->name('jobs.assign');
    Route::apiResource('orders', OrderController::class);
    Route::apiResource('products', ProductController::class);
    Route::apiResource('jobs', JobController::class);
    Route::apiResource('tickets', TicketController::class);
    Route::apiResource('inventory', InventoryController::class);
});
