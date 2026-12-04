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

Route::middleware(['auth', 'job'])->group(function () {
    Route::get('jobs', [JobManagementController::class, 'index'])->name('jobs.page');
    Route::get('jobs/create', [JobManagementController::class, 'create'])->name('jobs.create-page');
    Route::post('jobs', [JobManagementController::class, 'store'])->name('jobs.store-page');
    // Route::apiResource('jobs', JobController::class);
    Route::patch('jobs/{job}/assign', [JobManagementController::class, 'assign'])->name('jobs.assign');
});

Route::middleware(['auth', 'role:admin'])->name('admin.')->group(function () {
    Route::resource('users', UserController::class);

    Route::apiResource('orders', OrderController::class);
    Route::apiResource('products', ProductController::class);
    Route::apiResource('tickets', TicketController::class);
    Route::apiResource('inventory', InventoryController::class);
    Route::apiResource('admin/tickets', TicketController::class)->names([
        'index' => 'tickets.index',
        'store' => 'tickets.store',
        'show' => 'tickets.show',
        'update' => 'tickets.update',
        'destroy' => 'tickets.destroy',
    ]);
});

Route::middleware(['auth', 'role:manager'])->name('manager.')->group(function () {

    Route::apiResource('manager/tickets', TicketController::class)->names([
        'index' => 'tickets.index',
        'store' => 'tickets.store',
        'show' => 'tickets.show',
        'update' => 'tickets.update',
        'destroy' => 'tickets.destroy',
    ]);
});
