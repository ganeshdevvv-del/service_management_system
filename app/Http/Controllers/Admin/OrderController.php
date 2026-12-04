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
        return response()->json(PurchaseOrder::latest()->paginate(15));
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

    public function update(Request $request, PurchaseOrder $order): JsonResponse
    {
        $validated = $request->validate([
            'supplier_id' => ['sometimes', 'required', 'integer', Rule::exists('users', 'id')],
            'payment_status' => ['sometimes', 'integer', 'in:1,2'],
            'total_amount' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $order->update($validated);

        return response()->json($order);
    }

    public function destroy(PurchaseOrder $order): JsonResponse
    {
        $order->delete();

        return response()->json(status: 204);
    }
}
