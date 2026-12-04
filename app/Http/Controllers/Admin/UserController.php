<?php

namespace App\Http\Controllers\Admin;

use App\Mail\WelcomeEmail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController
{
    public function employees(Request $request): View
    {
        $employees = User::with('role')
            ->whereHas('role', function ($query): void {
                $query->where('name', 'employee');
            });

        if (filled($request->query('search'))) {
            $search = $request->query('search');

            $employees->where(function ($query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (in_array($request->query('status'), ['1', '2'], true)) {
            $employees->where('status', $request->query('status'));
        }

        return view('users.index', [
            'users' => $employees->latest()->paginate(10)->withQueryString(),
            'roles' => Role::orderBy('name')->get(),
            'employeesOnly' => true,
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'role_id' => ['nullable', 'integer', Rule::exists('roles', 'id')],
            'status' => ['nullable', 'integer', 'in:1,2'],
        ]);

        $users = User::with('role');

        if (filled($filters['search'] ?? null)) {
            $search = $filters['search'];

            $users->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['role_id'])) {
            $users->where('role_id', $filters['role_id']);
        }

        if (! empty($filters['status'])) {
            $users->where('status', $filters['status']);
        }

        return view('users.index', [
            'users' => $users->latest()->paginate(10),
            'roles' => Role::orderBy('name')->get(),
            'employeesOnly' => false,
        ]);
    }

    public function create(): View
    {
        return view('users.create', [
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'gender' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'integer', 'in:1,2'],
            'profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('profile')) {
            $profilePath = $request->file('profile')->storePublicly('images/users', 'public');

            if ($profilePath === false) {
                return back()->withErrors(['profile' => 'The profile image could not be saved.'])->withInput();
            }

            $validated['profile'] = $profilePath;
        } else {
            unset($validated['profile']);
        }

        $user = User::create($validated);

        Mail::to($user->email)->send(new WelcomeEmail($user));

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    public function show(User $user): View
    {
        return view('users.show', [
            'user' => $user->load('role'),
        ]);
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user,
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'name' => ['required', 'string'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'gender' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'integer', 'in:1,2'],
            'profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp'],
        ]);

        unset($validated['profile']);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        if ($request->hasFile('profile')) {
            $profilePath = $request->file('profile')->storePublicly('images/users', 'public');

            if ($profilePath === false) {
                return back()->withErrors(['profile' => 'The profile image could not be saved.'])->withInput();
            }

            $previousProfile = $user->profile;
            $validated['profile'] = $profilePath;
        }

        $user->update($validated);

        if (isset($previousProfile) && str_starts_with($previousProfile, 'images/users/')) {
            Storage::disk('public')->delete($previousProfile);
        }

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $hasJobs = DB::table('jobs')
            ->where('customer_id', $user->id)
            ->exists();
        $hasPurchaseOrders = DB::table('purchase_order')
            ->where('supplier_id', $user->id)
            ->exists();

        if ($hasJobs || $hasPurchaseOrders) {
            return redirect()->route('admin.users.index')->with(
                'error',
                'This user cannot be deleted because they are linked to existing jobs or purchase orders.',
            );
        }

        $user->forceDelete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }
}
