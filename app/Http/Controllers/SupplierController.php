<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SupplierController
{
    public function index(Request $request): View
    {
        $query = User::whereHas('role', function (Builder $q): void {
            $q->whereRaw('LOWER(name) = ?', ['supplier']);
        })->withCount('supplierOrders');

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (in_array($request->status, ['1', '2'], true)) {
            $query->where('status', (int) $request->status);
        }

        return view('suppliers.index', [
            'suppliers' => $query->latest()->paginate(10)->withQueryString(),
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function create(Request $request): View
    {
        return view('suppliers.create', [
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', 'in:1,2'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $supplierRole = Role::whereRaw('LOWER(name) = ?', ['supplier'])->firstOrFail();

        $supplier = User::create([
            'role_id' => $supplierRole->id,
            'name' => $validated['name'],
            'company_name' => $validated['company_name'] ?? null,
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'status' => (int) $validated['status'],
            'password' => $validated['password'],
        ]);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Created supplier {$supplier->name}",
        ]);

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier created successfully.');
    }

    public function show(Request $request, User $supplier): View
    {
        abort_unless($supplier->hasRole('supplier'), 404);

        $supplier->load('supplierOrders.items.product');

        // Collect unique products previously supplied through purchase orders
        $suppliedProducts = Product::whereHas('purchaseOrderItems.purchaseOrder', function (Builder $q) use ($supplier): void {
            $q->where('supplier_id', $supplier->id);
        })->get();

        return view('suppliers.show', [
            'supplier' => $supplier,
            'suppliedProducts' => $suppliedProducts,
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function edit(Request $request, User $supplier): View
    {
        abort_unless($supplier->hasRole('supplier'), 404);

        return view('suppliers.edit', [
            'supplier' => $supplier,
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
    }

    public function update(Request $request, User $supplier): RedirectResponse
    {
        abort_unless($supplier->hasRole('supplier'), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($supplier->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'status' => ['required', 'in:1,2'],
        ]);

        $supplier->update($validated);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Updated supplier {$supplier->name}",
        ]);

        return redirect()->route('suppliers.index')
            ->with('success', 'Supplier updated successfully.');
    }

    public function toggleStatus(Request $request, User $supplier): RedirectResponse
    {
        abort_unless($supplier->hasRole('supplier'), 404);

        $newStatus = (int) $supplier->status === 1 ? 2 : 1;
        $supplier->update(['status' => $newStatus]);

        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => "Changed supplier {$supplier->name} status to ".($newStatus === 1 ? 'Active' : 'Inactive'),
        ]);

        return back()->with('success', 'Supplier status updated.');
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
