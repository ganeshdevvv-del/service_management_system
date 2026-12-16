<?php

namespace App\Http\Controllers\Dashboard;

use App\Models\PurchaseOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SupplierDashboardController
{
    public function index(Request $request): View
    {
        $supplierOrders = PurchaseOrder::visibleToSupplier($request->user()->id);
        $totalOrders = (clone $supplierOrders)->count();
        $unpaidOrders = (clone $supplierOrders)->where('payment_status', PurchaseOrder::PAYMENT_UNPAID)->count();
        $paidOrders = (clone $supplierOrders)->where('payment_status', PurchaseOrder::PAYMENT_PAID)->count();

        return view('dashboard.supplier', [
            'totalOrders' => $totalOrders,
            'unpaidOrders' => $unpaidOrders,
            'paidOrders' => $paidOrders,
        ]);
    }
}
