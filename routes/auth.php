
<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {

    // Login Page
    Route::get('/login', [LoginController::class, 'index'])
        ->name('login');

    // Authenticate User
    Route::post('/login', [LoginController::class, 'authenticate'])
        ->name('login.submit');

});
