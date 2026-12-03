<?php

namespace App\Http\Controllers\Admin;

use App\Models\Inventory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InventoryController
{
    public function index(): JsonResponse
    {
        return response()->json(Inventory::query()->latest()->paginate(15));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('product', 'id')],
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        return response()->json(Inventory::create($validated), 201);
    }

    public function show(Inventory $inventory): JsonResponse
    {
        return response()->json($inventory);
    }

    public function update(Request $request, Inventory $inventory): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['sometimes', 'required', 'integer', Rule::exists('product', 'id')],
            'quantity' => ['sometimes', 'required', 'integer', 'min:0'],
        ]);

        $inventory->update($validated);

        return response()->json($inventory->refresh());
    }

    public function destroy(Inventory $inventory): JsonResponse
    {
        $inventory->delete();

        return response()->json([], 204);
    }
}
