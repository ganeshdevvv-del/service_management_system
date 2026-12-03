<?php

namespace App\Http\Controllers\Admin;

use App\Models\PurchaseOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController
{
    public function index(): JsonResponse
    {
        return response()->json(PurchaseOrder::query()->latest()->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'payment_status' => ['sometimes', 'integer', 'in:1,2'],
            'total_amount' => ['sometimes', 'numeric', 'min:0'],
        ]);

        return response()->json(PurchaseOrder::create($validated), 201);
    }

    public function show(PurchaseOrder $order): JsonResponse
    {
        return response()->json($order);
    }

    public function update(Request $request, purchase_order $order): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['sometimes', 'required', 'integer', Rule::exists('users', 'id')],
            'payment_status' => ['sometimes', 'integer', 'in:1,2'],
            'total_amount' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $order->update($validated);

        return response()->json($order->refresh());
    }

    public function destroy(purchase_order $order): JsonResponse
    {
        $order->delete();

        return response()->json(status: 204);
    }
}
