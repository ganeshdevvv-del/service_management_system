<x-layout title="Product Dashboard" :sidebar-links="$sidebarLinks ?? config('sidebars.admin')">
    <section class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold">Product Dashboard</h2>
                <p class="text-sm text-gray-500">Manage products, prices, and stock.</p>
            </div>
            <a href="{{ route('admin.products.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Add Product</a>
        </header>

        @if (session('success'))
            <p class="rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</p>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @foreach ([
                ['title' => 'Total Products', 'count' => $totalProducts, 'info' => "$availableProducts available"],
                ['title' => 'Inventory Value', 'count' => '₹' . number_format($totalStockValue, 2), 'info' => 'Current stock value'],
            ] as $stat)
                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <p class="text-sm text-gray-500">{{ $stat['title'] }}</p>
                    <p class="mt-2 text-2xl font-semibold">{{ $stat['count'] }}</p>
                    <p class="text-sm text-gray-500">{{ $stat['info'] }}</p>
                </div>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border bg-white p-4 shadow-sm">
            <div class="min-w-56 flex-1">
                <label for="search" class="mb-1 block text-sm">Search Products</label>
                <input type="search" name="search" id="search" value="{{ $filters['search'] ?? '' }}" placeholder="Product name or description" class="w-full rounded-lg border px-3 py-2 text-sm">
            </div>

            <div>
                <label for="status" class="mb-1 block text-sm">Status</label>
                <select name="status" id="status" class="rounded-lg border bg-white px-3 py-2 text-sm">
                    <option value="">All Statuses</option>
                    @foreach (\App\Models\Product::STATUS_LABELS as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') == $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">
                Search
            </button>

            @if (!empty(array_filter($filters ?? [])))
                <a href="{{ route('admin.products.index') }}" class="px-2 py-2 text-sm text-blue-600 hover:underline">
                    Clear
                </a>
            @endif
        </form>

        <div class="overflow-x-auto rounded-xl border bg-white shadow-sm">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-sm text-gray-600">
                    <tr>
                        <th class="p-4">Product</th>
                        <th class="p-4">Price</th>
                        <th class="p-4">Stock</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($products as $product)
                        <tr class="border-t">
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    @if ($product->imageUrl())
                                        <img src="{{ $product->imageUrl() }}" alt="{{ $product->product_name }}" class="h-12 w-12 rounded-lg border object-cover">
                                    @else
                                        <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-blue-50 font-semibold text-blue-600">
                                            {{ strtoupper(substr($product->product_name, 0, 2)) }}
                                        </div>
                                    @endif

                                    <div>
                                        <a href="{{ route('admin.products.show', $product) }}" class="font-medium hover:text-blue-600">
                                            {{ $product->product_name }}
                                        </a>
                                        <p class="max-w-xs truncate text-xs text-gray-500">
                                            {{ $product->description ?: 'No description provided.' }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td class="p-4 text-sm">
                                <p>₹{{ number_format((float) $product->price, 2) }}</p>
                                @if ((float) $product->cost_price > 0)
                                    <p class="text-xs text-gray-400">Cost: ₹{{ number_format((float) $product->cost_price, 2) }}</p>
                                @endif
                            </td>

                            <td class="p-4 text-sm font-medium">{{ $product->stockQuantity() }}</td>

                            <td class="p-4">
                                <form method="POST" action="{{ route('admin.products.toggle-status', $product) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        @class([
                                            'cursor-pointer rounded-full px-3 py-1 text-xs transition hover:ring-2 hover:ring-offset-1',
                                            'bg-green-100 text-green-700 hover:ring-green-300' => $product->isAvailable(),
                                            'bg-red-100 text-red-700 hover:ring-red-300' => ! $product->isAvailable(),
                                        ])
                                        aria-label="{{ $product->isAvailable() ? 'Mark ' . $product->product_name . ' out of stock' : 'Mark ' . $product->product_name . ' available' }}"
                                        title="Click to change status"
                                    >
                                        {{ $product->statusLabel() }}
                                    </button>
                                </form>
                            </td>

                            <td class="p-4 text-right">
                                <div class="flex justify-end gap-3 text-sm">
                                    <a href="{{ route('admin.products.show', $product) }}" class="text-blue-600 hover:underline">View</a>
                                    <a href="{{ route('admin.products.edit', $product) }}" class="text-blue-600 hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('admin.products.destroy', $product) }}" onsubmit="return confirm('Delete this product?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-sm text-gray-500">
                                No products found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $products->onEachSide(1)->links() }}
    </section>
</x-layout>
