<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\ExportController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\JobManagementController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\Dashboard\AdminDashboardController;
use App\Http\Controllers\Dashboard\CustomerDashboardController;
use App\Http\Controllers\Dashboard\EmployeeDashboardController;
use App\Http\Controllers\Dashboard\ManagerDashboardController;
use App\Http\Controllers\Dashboard\SupplierDashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SupplierController;
use Illuminate\Support\Facades\Route;

// ROOT
Route::redirect('/', '/login');

// Auth group router
Route::middleware('auth')->group(function (): void {

    Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');

    Route::patch('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])
        ->name('notifications.read-all');

    Route::middleware('role:admin,manager')->group(function (): void {

        Route::get('/manager/dashboard', [ManagerDashboardController::class, 'index'])
            ->middleware('role:manager')->name('manager.dashboard');
        Route::get('/manager/team', [UserController::class, 'employees'])->middleware('role:manager')->name('manager.team');
        Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
        Route::patch('/tickets/{ticket}/status', [TicketController::class, 'updateStatus'])->name('tickets.status');
        Route::get('/tickets/{ticket}/create-job', [TicketController::class, 'createJob'])->name('tickets.create-job');
        Route::post('/tickets/{ticket}/create-job', [TicketController::class, 'storeJob'])->name('tickets.store-job');

        Route::middleware('job')->group(function (): void {
            Route::get('/jobs', [JobManagementController::class, 'index'])->name('jobs.page');
            Route::get('/jobs/create', [JobManagementController::class, 'create'])->name('jobs.create-page');
            Route::post('/jobs', [JobManagementController::class, 'store'])->name('jobs.store-page');
            Route::get('/jobs/{job}/edit', [JobManagementController::class, 'edit'])->name('jobs.edit');
            Route::put('/jobs/{job}', [JobManagementController::class, 'update'])->name('jobs.update');
            Route::patch('/jobs/{job}/assign', [JobManagementController::class, 'assign'])->name('jobs.assign');
            Route::patch('/jobs/{job}/status', [JobManagementController::class, 'updateStatus'])->name('jobs.status');
        });
    });

    Route::middleware('role:admin')
        ->prefix('admin')
        ->name('admin.')
        ->group(function (): void {

            Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
            Route::get('/exports', [ExportController::class, 'index'])->name('exports.index');
            Route::get('/exports/purchase-orders', [ExportController::class, 'purchaseOrders'])
                ->name('exports.purchase-orders');
            Route::get('/exports/products-inventory', [ExportController::class, 'productsAndInventory'])
                ->name('exports.products-inventory');
            Route::get('/exports/users', [ExportController::class, 'users'])->name('exports.users');
            Route::get('/activity-log', [ActivityLogController::class, 'index'])->name('activity-log.index');
            Route::get('/team/employees', [UserController::class, 'employees'])->name('employees');
            Route::resource('users', UserController::class);
            Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');
            Route::resource('products', ProductController::class);
            Route::patch('/products/{product}/status', [ProductController::class, 'toggleStatus'])
                ->name('products.toggle-status');
            Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
        });

    Route::middleware('role:admin')
        ->prefix('admin')
        ->group(function (): void {

            Route::resource('customers', CustomerController::class);
            Route::resource('employees', EmployeeController::class);
            Route::patch('/employees/{employee}/status', [EmployeeController::class, 'toggleStatus'])
                ->name('employees.toggle-status');
            Route::resource('suppliers', SupplierController::class);
            Route::patch('/suppliers/{supplier}/status', [SupplierController::class, 'toggleStatus'])
                ->name('suppliers.toggle-status');
        });

    Route::middleware('role:admin,supplier')
        ->group(function (): void {

            Route::get('/orders', [OrderController::class, 'index'])->name('admin.orders.index');
            Route::get('/orders/create', [OrderController::class, 'create'])->middleware('role:admin')
                ->name('admin.orders.create');
            Route::get('/orders/{order}/review', [OrderController::class, 'review'])->middleware('role:admin')
                ->name('admin.orders.review');
            Route::get('/orders/{order}', [OrderController::class, 'show'])->name('admin.orders.show');
            Route::patch('/orders/{order}/approve', [OrderController::class, 'approve'])->middleware('role:supplier')
                ->name('admin.orders.approve');
        });

    Route::middleware('role:admin')->group(function (): void {
        Route::post('/orders', [OrderController::class, 'store'])->name('admin.orders.store');
        Route::patch('/orders/{order}/place', [OrderController::class, 'placeOrder'])->name('admin.orders.place');
        Route::patch('/orders/{order}/payment', [OrderController::class, 'updatePayment'])->name('admin.orders.payment');
        Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('admin.orders.cancel');
        Route::post('/orders/{order}/receive', [OrderController::class, 'receive'])->name('admin.orders.receive');
    });

    Route::middleware('role:employee')
        ->prefix('employee')
        ->name('employee.')
        ->group(function (): void {

            Route::get('/dashboard', [EmployeeDashboardController::class, 'index'])->name('dashboard');
            Route::get('/jobs', [EmployeeDashboardController::class, 'jobs'])->name('jobs.index');
            Route::post('/jobs/{job}/claim', [EmployeeDashboardController::class, 'claimJob'])
                ->name('jobs.claim');
            Route::delete('/jobs/{job}/assignment', [EmployeeDashboardController::class, 'unassignJob'])
                ->name('jobs.unassign');
            Route::patch('/jobs/{job}/status', [EmployeeDashboardController::class, 'updateStatus'])
                ->name('jobs.status');
        });

    Route::middleware('role:customer')
        ->prefix('customer')
        ->name('customer.')
        ->group(function (): void {

            Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');
            Route::get('/tickets', [CustomerDashboardController::class, 'tickets'])->name('tickets.index');
            Route::get('/tickets/create', [CustomerDashboardController::class, 'createTicket'])->name('tickets.create');
            Route::post('/tickets', [CustomerDashboardController::class, 'storeTicket'])->name('tickets.store');
            Route::get('/tickets/{ticket}', [CustomerDashboardController::class, 'showTicket'])->name('tickets.show');
            Route::patch('/tickets/{ticket}/close', [CustomerDashboardController::class, 'closeTicket'])->name('tickets.close');
        });

    Route::middleware('role:supplier')->group(function (): void {
        Route::get('/supplier/dashboard', [SupplierDashboardController::class, 'index'])
            ->name('supplier.dashboard');
    });

});
