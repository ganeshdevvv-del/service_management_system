<x-layout title="Supplier Details" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-4xl space-y-6">
        <div class="rounded-xl border bg-white p-6 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <a href="{{ route('suppliers.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to suppliers</a>
                    <h2 class="mt-2 text-2xl font-semibold text-gray-900">{{ $supplier->name }}</h2>
                    <p class="text-sm text-gray-500">{{ $supplier->company_name ?: 'Supplier Account' }}</p>
                </div>
                <a href="{{ route('suppliers.edit', $supplier) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Edit Supplier</a>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-xs text-gray-500">Email</p>
                    <p class="font-medium">{{ $supplier->email }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Phone</p>
                    <p class="font-medium">{{ $supplier->phone ?: 'Not provided' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Status</p>
                    <p class="font-medium">{{ (int) $supplier->status === 1 ? 'Active' : 'Inactive' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Address</p>
                    <p class="font-medium">{{ $supplier->address ?: 'Not provided' }}</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-xs text-gray-500">Notes</p>
                    <p class="text-sm text-gray-700">{{ $supplier->notes ?: 'No notes recorded.' }}</p>
                </div>
            </div>
        </div>

        {{-- Supplied Products --}}
        <div class="rounded-xl border bg-white p-6 shadow-sm">
            <h3 class="mb-3 text-lg font-semibold text-gray-900">Supplied Products</h3>
            @if ($suppliedProducts->isNotEmpty())
                <div class="flex flex-wrap gap-2">
                    @foreach ($suppliedProducts as $product)
                        <a href="{{ route('admin.products.show', $product) }}" class="rounded-lg border bg-gray-50 px-3 py-1.5 text-sm text-blue-700 hover:bg-blue-50">
                            {{ $product->product_name }} ({{ $product->sku ?: 'No SKU' }})
                        </a>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-gray-500">No products supplied via purchase orders yet.</p>
            @endif
        </div>

        {{-- Purchase History --}}
        <div class="rounded-xl border bg-white p-6 shadow-sm">
            <h3 class="mb-4 text-lg font-semibold text-gray-900">Purchase Order History</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="p-3">PO Number</th>
                            <th class="p-3">Date</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Payment</th>
                            <th class="p-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($supplier->supplierOrders as $order)
                            <tr class="border-t">
                                <td class="p-3 font-medium">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="text-blue-600 hover:underline">
                                        {{ $order->po_number ?: 'PO-'.$order->id }}
                                    </a>
                                </td>
                                <td class="p-3 text-gray-500">{{ ($order->order_date ?? $order->created_at)?->format('M d, Y') }}</td>
                                <td class="p-3">{{ $order->statusLabel() }}</td>
                                <td class="p-3">{{ $order->paymentStatusLabel() }}</td>
                                <td class="p-3 text-right">₹{{ number_format((float) $order->total_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-4 text-center text-gray-500">No purchase orders for this supplier.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</x-layout>
