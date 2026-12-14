<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ProductsInventoryExport;
use App\Exports\PurchaseOrdersExport;
use App\Exports\UsersExport;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController
{
    public function index(): View
    {
        return view('exports.index', [
            'sidebarLinks' => config('sidebars.admin'),
        ]);
    }

    public function purchaseOrders(): BinaryFileResponse
    {
        return Excel::download(new PurchaseOrdersExport, 'purchase-orders.xlsx');
    }

    public function productsAndInventory(): BinaryFileResponse
    {
        return Excel::download(new ProductsInventoryExport, 'products-and-inventory.xlsx');
    }

    public function users(): BinaryFileResponse
    {
        return Excel::download(new UsersExport, 'users-and-contacts.xlsx');
    }
}
