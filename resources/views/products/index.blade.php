<x-layout title="Product Dashboard" :sidebar-links="config('sidebars.admin')">
    <section class="space-y-6">
        {{-- Header --}}
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold text-gray-900">Product Dashboard</h2>
                <p class="text-sm text-gray-500">Manage your product catalog, pricing, and stock levels.</p>
            </div>

            <a href="{{ route('admin.products.create') }}"
               class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                Add product
            </a>
        </header>

        @if (session('success'))
            <p role="status" class="rounded-lg bg-green-50 p-3 text-sm text-green-800">
                {{ session('success') }}
            </p>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            @foreach ([
                ['title' => 'Total Products', 'count' => $totalProducts, 'info' => "$availableProducts available"],
                ['title' => 'Inventory Value', 'count' => '₹' . number_format($totalStockValue, 2), 'info' => 'Current stock value'],
            ] as $stat)
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">{{ $stat['title'] }}</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $stat['count'] }}</p>
                    <p class="mt-1 text-sm text-gray-500">{{ $stat['info'] }}</p>
                </article>
            @endforeach
        </div>

        {{-- Filter sections --}}
        <form method="GET"
              action="{{ route('admin.products.index') }}"
              class="flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
            <div class="min-w-56 flex-1">
                <label for="search" class="mb-1 block text-sm font-medium text-gray-700">Search products</label>
                <input type="search"
                       name="search"
                       id="search"
                       value="{{ $filters['search'] ?? '' }}"
                       placeholder="Product name or description"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
            </div>

            <div>
                <label for="status" class="mb-1 block text-sm font-medium text-gray-700">Status</label>
                <select name="status" id="status" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                    <option value="">All statuses</option>
                    @foreach (\App\Models\Product::STATUS_LABELS as $statusValue => $statusLabel)
                        <option value="{{ $statusValue }}" @selected((string) ($filters['status'] ?? '') === (string) $statusValue)>
                            {{ $statusLabel }}
                        </option>
                    @endforeach
                </select>
            </div>

            <button type="submit"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                Apply
            </button>

            @if (! empty(array_filter($filters ?? [])))
                <a href="{{ route('admin.products.index') }}"
                   class="px-2 py-2 text-sm text-blue-600 hover:underline">
                    Clear
                </a>
            @endif
        </form>

        {{-- Products Table --}}
        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-sm text-gray-600">
                    <tr>
                        <th class="p-4">Product</th>
                        <th class="p-4">Price</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr class="border-t border-gray-100">
                            <td class="p-4">
                                <div class="flex items-center gap-3">
                                    @if ($product->imageUrl())
                                        <img src="{{ $product->imageUrl() }}"
                                             alt="{{ $product->product_name }}"
                                             class="h-12 w-12 shrink-0 rounded-lg border border-gray-200 object-cover">
                                    @else
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-sm font-semibold text-blue-600">
                                            {{ strtoupper(substr($product->product_name, 0, 2)) }}
                                        </div>
                                    @endif

                                    <div class="min-w-0">
                                        <a href="{{ route('admin.products.show', $product) }}"
                                           class="font-medium text-gray-900 hover:text-blue-600">
                                            {{ $product->product_name }}
                                        </a>
                                        <p class="max-w-xs truncate text-xs text-gray-500">
                                            {{ $product->description ?: 'No description provided.' }}
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td class="p-4 text-sm font-medium text-gray-900">
                                ₹{{ number_format((float) $product->price, 2) }}
                            </td>

                            <td class="p-4">
                                <span @class([
                                    'rounded-full px-3 py-1 text-xs font-medium',
                                    'bg-green-100 text-green-700' => $product->isAvailable(),
                                    'bg-red-100 text-red-700' => ! $product->isAvailable(),
                                ])>
                                    {{ $product->statusLabel() }}
                                </span>
                            </td>

                            <td class="p-4">
                                <div class="flex justify-end gap-3 text-sm">
                                    
                                    <form method="POST"
                                          action="{{ route('admin.products.destroy', $product) }}"
                                          onsubmit="return confirm('Delete this product?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="p-8 text-center text-sm text-gray-500">
                                No products found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        <div>
            {{ $products->links() }}
        </div>
    </section>
</x-layout>
