<x-layout title="Inventory Management" :sidebar-links="$sidebarLinks">
    <section class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold text-gray-900">Inventory Management</h2>
                <p class="text-sm text-gray-500">Monitor stock levels and stock transactions.</p>
            </div>
        </header>

        @if (session('success'))
            <p class="rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</p>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-xl border bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Total Stock Units</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900">{{ number_format($totalUnits) }}</p>
            </div>
            <div class="rounded-xl border bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Low-Stock Products</p>
                <p class="mt-1 text-2xl font-semibold {{ $lowStockCount > 0 ? 'text-red-600' : 'text-green-600' }}">{{ $lowStockCount }}</p>
            </div>
        </div>

        {{-- Search & Filter --}}
        <form method="GET" action="{{ route('admin.inventory.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border bg-white p-4 shadow-sm">
            <div class="min-w-56 flex-1">
                <label for="search" class="mb-1 block text-sm font-medium">Search Product</label>
                <input type="search" name="search" id="search" value="{{ request('search') }}" placeholder="Product name" class="w-full rounded-lg border px-3 py-2 text-sm">
            </div>
            <label class="inline-flex items-center gap-2 pb-2 text-sm">
                <input type="checkbox" name="low_stock" value="1" @checked(request()->boolean('low_stock'))>
                <span>Low stock only</span>
            </label>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filter</button>
            <a href="{{ route('admin.inventory.index') }}" class="px-2 py-2 text-sm text-blue-600 hover:underline">Clear</a>
        </form>

        {{-- Current Stock Table --}}
        <div class="overflow-x-auto rounded-xl border bg-white shadow-sm">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-sm text-gray-600">
                    <tr>
                        <th class="p-4">Product</th>
                        <th class="p-4">Current Stock</th>
                        <th class="p-4">Alert Status</th>
                        <th class="p-4">Add Stock</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($inventories as $inventory)
                        <tr class="border-t">
                            <td class="p-4">
                                <p class="font-medium text-gray-900">{{ $inventory->product?->product_name ?? 'Unknown' }}</p>
                            </td>
                            <td class="p-4 text-sm font-semibold">{{ $inventory->quantity }}</td>
                            <td class="p-4">
                                @if ($inventory->quantity === 0)
                                    <span class="rounded-full bg-red-100 px-3 py-1 text-xs text-red-700">Out of Stock</span>
                                @elseif ($inventory->isLowStock())
                                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs text-amber-800">Low Stock</span>
                                @else
                                    <span class="rounded-full bg-green-100 px-3 py-1 text-xs text-green-700">In Stock</span>
                                @endif
                            </td>
                            <td class="p-4">
                                @if ($inventory->product)
                                    <a
                                        href="{{ route('admin.orders.create', ['product_id' => $inventory->product_id]) }}"
                                        class="inline-flex rounded-lg bg-blue-600 px-3 py-2 text-sm text-white hover:bg-blue-700"
                                        aria-label="Place order for {{ $inventory->product->product_name }}"
                                    >
                                        Place Order
                                    </a>
                                @else
                                    <span class="text-sm text-gray-400">Unavailable</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-8 text-center text-sm text-gray-500">No inventory records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $inventories->onEachSide(1)->links() }}

    </section>
</x-layout>
