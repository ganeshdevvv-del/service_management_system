<x-layout title="Review Purchase Order" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-5xl space-y-6">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <a href="{{ route('admin.orders.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to purchase orders</a>
                <h2 class="mt-2 text-2xl font-semibold text-gray-900">Review Purchase Order: {{ $order->po_number ?: 'PO-'.$order->id }}</h2>
                <p class="mt-1 text-sm text-gray-500">Check the item prices and total before placing this order.</p>
            </div>
            <span class="rounded-full bg-amber-100 px-3 py-1 text-sm font-medium text-amber-800">Draft</span>
        </header>

        @if (session('success'))
            <p class="rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</p>
        @endif

        <div class="grid gap-4 rounded-xl border bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <p class="text-xs text-gray-500">Supplier</p>
                <p class="font-medium text-gray-900">{{ $order->supplier?->name ?? 'Unknown' }}</p>
                @if ($order->supplier?->company_name)
                    <p class="text-sm text-gray-500">{{ $order->supplier->company_name }}</p>
                @endif
            </div>
            <div>
                <p class="text-xs text-gray-500">Order Date</p>
                <p class="font-medium text-gray-900">{{ ($order->order_date ?? $order->created_at)?->format('M d, Y') }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Payment</p>
                <p class="font-medium text-gray-900">{{ $order->paymentStatusLabel() }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Notes</p>
                <p class="text-sm text-gray-700">{{ $order->notes ?: '—' }}</p>
            </div>
        </div>

        <div class="overflow-x-auto rounded-xl border bg-white shadow-sm">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Purchase order product prices and quantities</caption>
                <thead class="bg-gray-50 text-gray-600">
                    <tr>
                        <th scope="col" class="p-4">Product</th>
                        <th scope="col" class="p-4">Unit Price</th>
                        <th scope="col" class="p-4">Quantity</th>
                        <th scope="col" class="p-4 text-right">Line Total</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr class="border-t">
                            <td class="p-4 font-medium text-gray-900">{{ $item->product?->product_name ?? 'Deleted Product' }}</td>
                            <td class="p-4">₹{{ number_format((float) $item->current_price, 2) }}</td>
                            <td class="p-4">{{ $item->quantity }}</td>
                            <td class="p-4 text-right font-medium">₹{{ number_format($item->subtotal(), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="border-t bg-gray-50">
                    <tr>
                        <th scope="row" colspan="3" class="p-4 text-right text-base">Total Price</th>
                        <td class="p-4 text-right text-lg font-semibold text-gray-900">₹{{ number_format((float) $order->total_amount, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-gray-500">This order is saved as a draft and has not been sent to the supplier.</p>
            <div class="flex gap-3">
                <a href="{{ route('admin.orders.index') }}" class="rounded-lg border px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Back to Purchase Orders</a>
                <form method="POST" action="{{ route('admin.orders.place', $order) }}">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                        Place Order
                    </button>
                </form>
            </div>
        </div>
    </section>
</x-layout>
