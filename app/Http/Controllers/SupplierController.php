<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SupplierController extends RoleAccountController
{
    protected const string ROLE = 'supplier';

    protected const array COUNTS = ['supplierOrders'];

    public function show(Request $request, User $supplier): View
    {
        abort_unless($supplier->hasRole(static::ROLE), 404);

        $supplier->load('supplierOrders.items.product');

        // Collect unique products previously supplied through purchase orders
        $suppliedProducts = Product::whereHas('purchaseOrderItems.purchaseOrder', function (Builder $q) use ($supplier): void {
            $q->where('supplier_id', $supplier->id);
        })->get();

        return view('suppliers.show', [
            'supplier' => $supplier,
            'suppliedProducts' => $suppliedProducts,
            'sidebarLinks' => $request->user()->sidebarLinks(),
        ]);
    }

    public function edit(Request $request, User $supplier): View
    {
        return $this->editAccount($request, $supplier);
    }

    public function update(Request $request, User $supplier): RedirectResponse
    {
        return $this->updateAccount($request, $supplier);
    }

    public function toggleStatus(Request $request, User $supplier): RedirectResponse
    {
        abort_unless($supplier->hasRole(static::ROLE), 404);

        $newStatus = $supplier->nextStatus();
        $supplier->update(['status' => $newStatus]);

        return back()->with('success', 'Supplier status updated.');
    }

    public function destroy(Request $request, User $supplier): RedirectResponse
    {
        abort_unless($supplier->hasRole(static::ROLE), 404);

        if ($supplier->supplierOrders()->exists()) {
            return back()->with('error', 'Supplier has existing purchase orders and cannot be deleted.');
        }

        $supplier->delete();

        return $this->accountResponse($request, $supplier, 'deleted');
    }
}
