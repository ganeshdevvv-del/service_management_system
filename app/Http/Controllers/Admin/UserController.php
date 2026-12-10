<?php

namespace App\Http\Controllers\Admin;

use App\Mail\WelcomeEmail;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['1', '2'])],
        ]);
        $teamRole = $validatedFilters['team'] ?? 'employee';
        $users = User::with('role')
            ->whereHas('role', function (Builder $query) use ($teamRole): void {
                $query->whereRaw('LOWER(name) = ?', [$teamRole]);
            });

        $users = $this->applySearch($users, $request);

        if (isset($validatedFilters['status'])) {
            $users->where('status', (int) $validatedFilters['status']);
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

    public function index(Request $request): View
    {
        $validatedFilters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
            'status' => ['nullable', Rule::in(['1', '2'])],
        ]);

        $users = User::with('role');
        $users = $this->applySearch($users, $request);

        if (isset($validatedFilters['role_id'])) {
            $users->where('role_id', (int) $validatedFilters['role_id']);
        }

        if (isset($validatedFilters['status'])) {
            $users->where('status', (int) $validatedFilters['status']);
        }

        return view('users.index', [
            'users' => $users->latest()->paginate(10)->withQueryString(),
            'roles' => Role::all(),
            'employeesOnly' => false,
            'sidebarLinks' => config('sidebars.admin'),
        ]);
    }

    public function create(): View
    {
        return view('users.create', [
            'roles' => Role::all(),
            'sidebarLinks' => config('sidebars.admin'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'gender' => ['nullable', Rule::in(['Female', 'Male', 'Other', 'Prefer not to say'])],
            'department' => ['nullable', 'string', 'max:150'],
            'designation' => ['nullable', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', 'in:1,2'],
            'profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('profile')) {
            $data['profile'] = $request->file('profile')
                ->store('images/users', 'public');
        }

        $user = User::create($data);

        try {
            Mail::to($user->email)->send(new WelcomeEmail($user));
        } catch (\Throwable) {
            // Do not crash if local mail server is not configured.
        }

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Created user {$user->name} ({$user->email})",
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    public function show(User $user): View
    {
        return view('users.show', [
            'user' => $user->load('role'),
            'sidebarLinks' => config('sidebars.admin'),
        ]);
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user,
            'roles' => Role::all(),
            'sidebarLinks' => config('sidebars.admin'),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'gender' => ['nullable', Rule::in(['Female', 'Male', 'Other', 'Prefer not to say'])],
            'department' => ['nullable', 'string', 'max:150'],
            'designation' => ['nullable', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', 'in:1,2'],
            'profile' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $targetRole = Role::findOrFail($data['role_id']);
        $willRemainActiveAdministrator = strtolower(trim($targetRole->name)) === 'admin'
            && (int) $data['status'] === 1;

        if ($user->id === $request->user()?->id && (int) $data['status'] !== 1) {
            return back()->withErrors(['status' => 'You cannot deactivate your own account.'])->withInput();
        }

        if ($this->isActiveAdministrator($user)
            && ! $willRemainActiveAdministrator
            && ! $this->hasOtherActiveAdministrators($user)) {
            return back()->withErrors(['role_id' => 'At least one active administrator account must remain.'])->withInput();
        }

        $oldProfile = null;

        if ($request->hasFile('profile')) {
            $oldProfile = $user->profile;
            $data['profile'] = $request->file('profile')->store('images/users', 'public');
        } else {
            unset($data['profile']);
        }

        $user->update($data);

        if ($oldProfile) {
            Storage::disk('public')->delete($oldProfile);
        }

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Updated user {$user->name}",
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $newStatus = (int) $user->status === 1 ? 2 : 1;

        if ($user->id === $request->user()?->id && $newStatus !== 1) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        if ($this->isActiveAdministrator($user)
            && $newStatus !== 1
            && ! $this->hasOtherActiveAdministrators($user)) {
            return back()->with('error', 'At least one active administrator account must remain.');
        }

        $user->update(['status' => $newStatus]);

        $statusLabel = $newStatus === 1 ? 'Active' : 'Inactive';

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Changed user {$user->name} status to {$statusLabel}",
        ]);

        return back()->with('success', "User {$user->name} is now {$statusLabel}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($this->isActiveAdministrator($user) && ! $this->hasOtherActiveAdministrators($user)) {
            return back()->with('error', 'At least one active administrator account must remain.');
        }

        $hasJobs = DB::table('jobs')
            ->where('customer_id', $user->id)
            ->orWhere('employee_id', $user->id)
            ->exists();

        $hasTickets = DB::table('tickets')->where('customer_id', $user->id)->exists();

        $hasOrders = DB::table('purchase_order')
            ->where('supplier_id', $user->id)
            ->exists();

        if ($hasJobs || $hasTickets || $hasOrders) {
            return back()->with('error', 'This user is linked to jobs, tickets, or purchase orders and cannot be deleted.');
        }

        $profilePath = $user->profile;
        $actor = $request->user();
        $isDeletingCurrentAccount = $actor?->is($user) ?? false;
        $userName = $user->name;
        $user->delete();

        if ($profilePath) {
            Storage::disk('public')->delete($profilePath);
        }

        ActivityLog::create([
            'user_id' => $actor?->id,
            'action' => "Deleted user {$userName}",
        ]);

        if ($isDeletingCurrentAccount) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Your account has been deleted.');
        }

        return back()->with('success', 'User deleted successfully.');
    }

    private function applySearch(Builder $users, Request $request): Builder
    {
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));

            $users->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return $users;
    }

    private function isActiveAdministrator(User $user): bool
    {
        return (int) $user->status === 1 && strtolower(trim($user->role?->name ?? '')) === 'admin';
    }

    private function hasOtherActiveAdministrators(User $user): bool
    {
        return User::where('id', '!=', $user->id)
            ->where('status', 1)
            ->whereHas('role', function (Builder $query): void {
                $query->whereRaw('LOWER(name) = ?', ['admin']);
            })
            ->exists();
    }
}
