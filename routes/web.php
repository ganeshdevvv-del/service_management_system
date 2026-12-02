<?php

use App\Http\Controllers\tables\UserController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php'; // redirect to auth router

Route::middleware(['auth', 'role:admin'])->name('admin.')->group(function () {
    Route::resource('users', UserController::class);
});
