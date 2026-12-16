<x-layout title="Purchase Orders" :sidebar-links="$sidebarLinks">
    <section class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold text-gray-900">Purchase Orders</h2>
                <p class="text-sm text-gray-500">Manage supplier purchase orders and stock receiving.</p>
            </div>
            @unless ($isSupplier)
                <a href="{{ route('admin.orders.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    + New Purchase Order
                </a>
            @endunless
        </header>

        @if (session('success'))
            <p class="rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</p>
        @endif

        <form method="GET" action="{{ route('admin.orders.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border bg-white p-4 shadow-sm">
            <div>
                <label for="status" class="mb-1 block text-sm font-medium">Order Status</label>
                <select name="status" id="status" class="rounded-lg border bg-white px-3 py-2 text-sm">
                    <option value="">All Statuses</option>
                    @foreach (\App\Models\PurchaseOrder::FILTER_STATUS_LABELS as $key => $label)
                        @if (! $isSupplier || $key !== 'draft')
                            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                        @endif
                    @endforeach
                </select>
            </div>

            @unless ($isSupplier)
                <div>
                    <label for="supplier_id" class="mb-1 block text-sm font-medium">Supplier</label>
                    <select name="supplier_id" id="supplier_id" class="rounded-lg border bg-white px-3 py-2 text-sm">
                        <option value="">All Suppliers</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) request('supplier_id') === (string) $supplier->id)>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endunless

            <div>
                <label for="payment_status" class="mb-1 block text-sm font-medium">Payment</label>
                <select name="payment_status" id="payment_status" class="rounded-lg border bg-white px-3 py-2 text-sm">
                    <option value="">All</option>
                    <option value="1" @selected(request('payment_status') === '1')>Paid</option>
                    <option value="2" @selected(request('payment_status') === '2')>Not Paid</option>
                </select>
            </div>

            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filter</button>
            <a href="{{ route('admin.orders.index') }}" class="px-2 py-2 text-sm text-blue-600 hover:underline">Clear</a>
        </form>

        <div class="overflow-x-auto rounded-xl border bg-white shadow-sm">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-sm text-gray-600">
                    <tr>
                        <th class="p-4">PO Number</th>
                        @unless ($isSupplier)
                            <th class="p-4">Supplier</th>
                        @endunless
                        <th class="p-4">Order Date</th>
                        <th class="p-4">Items</th>
                        <th class="p-4">Total Amount</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Payment</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        <tr class="border-t">
                            <td class="p-4 font-medium text-gray-900">{{ $order->po_number ?: 'PO-'.$order->id }}</td>
                            @unless ($isSupplier)
                                <td class="p-4 text-sm">{{ $order->supplier?->name ?? 'Unknown' }}</td>
                            @endunless
                            <td class="p-4 text-sm text-gray-500">{{ ($order->order_date ?? $order->created_at)?->format('M d, Y') }}</td>
                            <td class="p-4 text-sm">{{ $order->items_count }} items</td>
                            <td class="p-4 text-sm font-semibold">₹{{ number_format((float) $order->total_amount, 2) }}</td>
                            <td class="p-4">
                                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs text-blue-700">
                                    {{ $order->statusLabel() }}
                                </span>
                            </td>
                            <td class="p-4">
                                <span class="rounded-full px-3 py-1 text-xs {{ (int) $order->payment_status === 1 ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $order->paymentStatusLabel() }}
                                </span>
                            </td>
                            <td class="p-4 text-right text-sm">
                                @if (! $isSupplier && $order->status === 'draft')
                                    <a href="{{ route('admin.orders.review', $order) }}" class="text-blue-600 hover:underline">Review Draft</a>
                                @else
                                    <a href="{{ route('admin.orders.show', $order) }}" class="text-blue-600 hover:underline">View / Receive</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $isSupplier ? 7 : 8 }}" class="p-8 text-center text-sm text-gray-500">No purchase orders found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $orders->onEachSide(1)->links() }}
    </section>
</x-layout>
