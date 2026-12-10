<?php

namespace App\Http\Controllers\Admin;

use App\Models\Inventory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class InventoryController
{
    public function index(Request $request): View
    {
        $query = Inventory::with('product');

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->whereHas('product', function (Builder $q) use ($search): void {
                $q->where('product_name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->boolean('low_stock')) {
            $query->whereColumn('quantity', '<=', 'min_stock_level');
        }

        $inventories = $query->orderBy('quantity')->paginate(15)->withQueryString();

        $lowStockCount = Inventory::whereColumn('quantity', '<=', 'min_stock_level')->count();
        $totalUnits = Inventory::sum('quantity');

        return view('inventory.index', [
            'inventories' => $inventories,
            'lowStockCount' => $lowStockCount,
            'totalUnits' => $totalUnits,
            'sidebarLinks' => $this->sidebarLinks($request),
        ]);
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
