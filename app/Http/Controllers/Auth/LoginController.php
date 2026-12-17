<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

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
            'password' => 'required|string',
        ]);

        $key = 'login:'.hash('sha256', strtolower($validated['email']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors([
                'email' => 'Too many login attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
            ])->onlyInput('email');
        }

        $user = User::where('email', $validated['email'])->first();

        if (! $user || (int) $user->status !== 1) {
            RateLimiter::hit($key, 60);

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
            RateLimiter::hit($key, 60);

            return back()->withErrors([
                'email' => 'Invalid email or password.',
            ])->onlyInput('email');
        }

        $route = $user->dashboardRoute();

        if ($route === null) {
            return back()->withErrors([
                'email' => 'This account does not have a valid role.',
            ])->onlyInput('email');
        }

        RateLimiter::clear($key);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($route);
    }
}
