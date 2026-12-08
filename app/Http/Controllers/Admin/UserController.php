<?php

namespace App\Http\Controllers\Admin;

use App\Mail\WelcomeEmail;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController
{
    public function employees(Request $request): View
    {
        $roleName = strtolower(trim($request->user()->role?->name ?? ''));
        $validatedFilters = $request->validate([
            'team' => ['nullable', Rule::in(['employee', 'manager'])],
        ]);
        $teamRole = $validatedFilters['team'] ?? 'employee';
        $users = User::with('role')
            ->whereHas('role', fn ($query) => $query->whereRaw('LOWER(name) = ?', [$teamRole]));

        if ($request->search) {
            $users->where(function ($query) use ($request) {
                $query->where('name', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%")
                    ->orWhere('phone', 'like', "%{$request->search}%");
            });
        }

        if (in_array($request->status, ['1', '2'], true)) {
            $users->where('status', $request->status);
        }

        return view('users.index', [
            'users' => $users->latest()->paginate(10)->withQueryString(),
            'roles' => Role::all(),
            'employeesOnly' => true,
            'sidebarLinks' => config($roleName === 'manager' ? 'sidebars.manager' : 'sidebars.admin'),
            'teamRole' => $teamRole,
            'teamRouteName' => $roleName === 'manager' ? 'manager.team' : 'admin.employees',
            'canManageUsers' => $roleName === 'admin',
        ]);
    }

    public function index(Request $request)
    {
        $users = User::with('role');
        if ($request->search) {
            $users->where(function ($query) use ($request) {
                $query->where('name', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%")
                    ->orWhere('phone', 'like', "%{$request->search}%");
            });
        }
        if ($request->role_id) {
            $users->where('role_id', $request->role_id);
        }
        if ($request->status) {
            $users->where('status', $request->status);
        }

        return view('users.index', [
            'users' => $users->latest()->paginate(10)->withQueryString(),
            'roles' => Role::all(),
            'employeesOnly' => false,
        ]);
    }

    public function create()
    {
        return view('users.create', [
            'roles' => Role::all(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'gender' => ['nullable', 'string'],
            'status' => ['required', 'in:1,2'],
            'profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('profile')) {
            $data['profile'] = $request->file('profile')
                ->store('images/users', 'public');
        }

        $user = User::create($data);
        Mail::to($user->email)->send(new WelcomeEmail($user));

        return redirect()->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    public function show(User $user)
    {
        return view('users.show', [
            'user' => $user->load('role'),
        ]);
    }

    public function edit(User $user)
    {
        return view('users.edit', [
            'user' => $user,
            'roles' => Role::all(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', Rule::unique('users')->ignore($user->id)],
            'password' => ['nullable', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'gender' => ['nullable', 'string'],
            'status' => ['required', 'in:1,2'],
            'profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($request->hasFile('profile')) {
            if ($user->profile) {
                Storage::disk('public')->delete($user->profile);
            }

            $data['profile'] = $request->file('profile')
                ->store('images/users', 'public');
        } else {
            unset($data['profile']);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    public function destroy(User $user)
    {
        $hasJobs = DB::table('jobs')
            ->where('customer_id', $user->id)
            ->exists();

        $hasOrders = DB::table('purchase_order')
            ->where('supplier_id', $user->id)
            ->exists();

        if ($hasJobs || $hasOrders) {
            return back()->with('error', 'User is linked to existing records and cannot be deleted.');
        }

        if ($user->profile) {
            Storage::disk('public')->delete($user->profile);
        }

        $user->delete();

        return back()->with('success', 'User deleted successfully.');
    }
}
