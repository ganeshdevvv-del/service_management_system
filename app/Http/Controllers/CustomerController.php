<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController
{
    public function index(Request $request): View
    {
        $query = User::whereHas('role', function (Builder $q): void {
            $q->whereRaw('LOWER(name) = ?', ['customer']);
        })->withCount(['customerJobs', 'tickets']);

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (in_array($request->status, ['1', '2'], true)) {
            $query->where('status', (int) $request->status);
        }

        return view('customers.index', [
            'customers' => $query->latest()->paginate(10)->withQueryString(),
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function create(Request $request): View
    {
        return view('customers.create', [
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', 'in:1,2'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $customerRole = Role::whereRaw('LOWER(name) = ?', ['customer'])->firstOrFail();

        $customer = User::create([
            'role_id' => $customerRole->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => (int) $validated['status'],
            'password' => $validated['password'],
        ]);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Created customer {$customer->name}",
        ]);

        return redirect()->route('customers.index')
            ->with('success', 'Customer created successfully.');
    }

    public function show(Request $request, User $customer): View
    {
        abort_unless($customer->hasRole('customer'), 404);

        $customer->load([
            'customerJobs.jobStatus',
            'customerJobs.employee',
            'tickets',
        ]);

        return view('customers.show', [
            'customer' => $customer,
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function edit(Request $request, User $customer): View
    {
        abort_unless($customer->hasRole('customer'), 404);

        return view('customers.edit', [
            'customer' => $customer,
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function update(Request $request, User $customer): RedirectResponse
    {
        abort_unless($customer->hasRole('customer'), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($customer->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', 'in:1,2'],
        ]);

        $customer->update($validated);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Updated customer {$customer->name}",
        ]);

        return redirect()->route('customers.index')
            ->with('success', 'Customer updated successfully.');
    }

    public function destroy(Request $request, User $customer): RedirectResponse
    {
        abort_unless($customer->hasRole('customer'), 404);

        if ($customer->customerJobs()->exists() || $customer->tickets()->exists()) {
            return back()->with('error', 'Customer has existing jobs or tickets and cannot be deleted.');
        }

        $name = $customer->name;
        $customer->delete();

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Deleted customer {$name}",
        ]);

        return redirect()->route('customers.index')
            ->with('success', 'Customer deleted successfully.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sidebarLinks(Request $request): array
    {
        $role = strtolower(trim($request->user()?->role?->name ?? 'admin'));

        return config("sidebars.{$role}", config('sidebars.admin'));
    }
}
