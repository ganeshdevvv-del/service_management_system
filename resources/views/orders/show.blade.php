<x-layout title="Purchase Order Details" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-4xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <a href="{{ route('admin.orders.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to purchase orders</a>
                <h2 class="mt-2 text-2xl font-semibold text-gray-900">Purchase Order: {{ $order->po_number ?: 'PO-'.$order->id }}</h2>
                <p class="text-sm text-gray-500">Supplier: {{ $order->supplier?->name ?? 'Unknown' }} {{ $order->supplier?->company_name ? "({$order->supplier->company_name})" : '' }}</p>
            </div>
            <div class="flex gap-2">
                <span class="rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800">{{ $order->statusLabel() }}</span>
                <span class="rounded-full px-3 py-1 text-sm font-medium {{ (int) $order->payment_status === 1 ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-800' }}">
                    {{ $order->paymentStatusLabel() }}
                </span>
            </div>
        </div>

        {{-- Supplier Approve Action --}}
        @if ($isSupplier && $order->status === 'sent')
            <form method="POST" action="{{ route('admin.orders.approve', $order) }}"
                  class="rounded-xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
                @csrf
                @method('PATCH')
                <div class="flex flex-wrap items-center gap-4">
                    <p class="text-sm text-gray-700">This purchase order is ready for your approval.</p>
                    <button type="submit"
                            class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">
                        Approve Order
                    </button>
                </div>
            </form>
        @endif

        @if (session('success'))
            <p class="rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</p>
        @endif
        @if ($errors->any())
            <p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</p>
        @endif

        {{-- Summary --}}
        <div class="grid gap-4 rounded-xl border bg-white p-5 shadow-sm sm:grid-cols-3">
            <div>
                <p class="text-xs text-gray-500">Order Date</p>
                <p class="font-medium">{{ ($order->order_date ?? $order->created_at)?->format('M d, Y') }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Total Amount</p>
                <p class="text-lg font-semibold text-gray-900">₹{{ number_format((float) $order->total_amount, 2) }}</p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Notes</p>
                <p class="text-sm text-gray-700">{{ $order->notes ?: '—' }}</p>
            </div>
        </div>
              
        {{-- Update Status --}}
        @unless ($isSupplier)
            <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex flex-wrap items-end gap-4 rounded-xl border bg-white p-5 shadow-sm">
                @csrf
                @method('PATCH')
                <label class="block text-sm font-medium text-gray-700">
                    Order Status
                    <select name="status" class="input-field">
                        @if ($order->status === 'approved')
                            <option value="approved" selected disabled>{{ $order->statusLabel() }} (current status)</option>
                        @endif
                        @foreach (\App\Models\PurchaseOrder::ADMIN_STATUS_LABELS as $key => $label)
                            <option value="{{ $key }}" @selected($order->status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="block text-sm font-medium text-gray-700">
                    Payment Status
                    <select name="payment_status" class="input-field">
                        <option value="2" @selected((int) $order->payment_status === 2)>Not Paid</option>
                        <option value="1" @selected((int) $order->payment_status === 1)>Paid</option>
                    </select>
                </label>

                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                    Update Status
                </button>
            </form>
        @endunless

        {{-- Receive Purchased Products --}}
        <div class="rounded-xl border bg-white p-5 shadow-sm">
            <h3 class="mb-4 text-lg font-semibold text-gray-900">Order Items &amp; Stock Receiving</h3>

            <form method="POST" action="{{ route('admin.orders.receive', $order) }}">
                @csrf
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-gray-50 text-gray-600">
                            <tr>
                                <th class="p-3">Product</th>
                                <th class="p-3">Unit Price</th>
                                <th class="p-3">Ordered</th>
                                <th class="p-3">Received</th>
                                <th class="p-3">Subtotal</th>
                                @unless ($isSupplier)
                                    <th class="p-3">Receive Now</th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr class="border-t">
                                    <td class="p-3 font-medium">{{ $item->product?->product_name ?? 'Deleted Product' }}</td>
                                    <td class="p-3">₹{{ number_format((float) $item->current_price, 2) }}</td>
                                    <td class="p-3">{{ $item->quantity }}</td>
                                    <td class="p-3">{{ $item->received_quantity }}</td>
                                    <td class="p-3 font-medium">₹{{ number_format($item->subtotal(), 2) }}</td>
                                    @unless ($isSupplier)
                                        <td class="p-3">
                                            @if ($item->remainingToReceive() > 0 && $order->status !== 'cancelled')
                                                <input
                                                    type="number"
                                                    name="receive_qty[{{ $item->id }}]"
                                                    min="0"
                                                    max="{{ $item->remainingToReceive() }}"
                                                    value="0"
                                                    class="w-24 rounded-lg border px-2 py-1 text-sm"
                                                >
                                                <span class="text-xs text-gray-400">max {{ $item->remainingToReceive() }}</span>
                                            @else
                                                <span class="text-xs text-green-700">Fully received</span>
                                            @endif
                                        </td>
                                    @endunless
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @unless ($isSupplier)
                    @if ($order->status !== 'received' && $order->status !== 'cancelled')
                        <div class="mt-4 flex justify-end">
                            <button type="submit" class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">
                                Receive Stock &amp; Update Inventory
                            </button>
                        </div>
                    @endif
                @endunless
            </form>
        </div>
    </section>
</x-layout>
