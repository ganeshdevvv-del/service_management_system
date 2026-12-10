<?php

namespace App\Http\Controllers\Auth;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController
{
    public function index(): View
    {
        return view('auth.login');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || (int) $user->status !== 1) {
            return back()->withErrors([
                'email' => 'Invalid email or password.',
            ])->onlyInput('email');
        }

        $storedPassword = $user->password;
        $inputPassword = $validated['password'];

        if (Hash::isHashed($storedPassword)) {
            $isValid = Hash::check($inputPassword, $storedPassword);
        } else {
            $isValid = hash_equals($storedPassword, $inputPassword);

            if ($isValid) {
                $user->password = Hash::make($inputPassword);
                $user->save();
            }
        }

        if (! $isValid) {
            return back()->withErrors([
                'email' => 'Invalid email or password.',
            ])->onlyInput('email');
        }

        $role = strtolower(trim($user->role?->name ?? ''));

        $routes = [
            'admin' => 'admin.dashboard',
            'manager' => 'manager.dashboard',
            'customer' => 'customer.dashboard',
            'employee' => 'employee.dashboard',
            'supplier' => 'supplier.dashboard',
        ];

        if (! isset($routes[$role])) {
            return back()->withErrors([
                'email' => 'This account does not have a valid role.',
            ])->onlyInput('email');
        }

        Auth::login($user);
        $request->session()->regenerate();

        ActivityLog::create([
            'user_id' => $user->id,
            'action' => 'User logged in',
        ]);

        return redirect()->route($routes[$role]);
    }
}
