<x-layout title="Product Details" :sidebar-links="$sidebarLinks ?? config('sidebars.admin')">
    <section class="mx-auto max-w-3xl space-y-6">
        <div class="rounded-xl border bg-white p-6 shadow-sm">
            <div class="mb-6 flex items-center justify-between">
                <a href="{{ route('admin.products.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to products</a>
                <div class="flex gap-2">
                    <a href="{{ route('admin.products.edit', $product) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Edit</a>
                    <form method="POST" action="{{ route('admin.products.toggle-status', $product) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="cursor-pointer rounded-lg border px-4 py-2 text-sm hover:bg-gray-50">
                            Stats toggle.
                        </button>
                    </form>
                </div>
            </div>

            @if (session('success'))
                <p class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</p>
            @endif

            <div class="flex items-start gap-5">
                @if ($product->imageUrl())
                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->product_name }}" class="h-24 w-24 rounded-xl border object-cover">
                @else
                    <div class="flex h-24 w-24 items-center justify-center rounded-xl bg-blue-50 text-xl font-semibold text-blue-600">
                        {{ strtoupper(substr($product->product_name, 0, 2)) }}
                    </div>
                @endif

                <div class="space-y-1">
                    <h2 class="text-2xl font-semibold text-gray-900">{{ $product->product_name }}</h2>
                    <p class="text-sm text-gray-700">{{ $product->description ?: 'No description provided.' }}</p>
                </div>
            </div>

            <div class="mt-6 grid gap-4 border-t pt-4 sm:grid-cols-4">
                <div>
                    <p class="text-xs text-gray-500">Unit Price</p>
                    <p class="font-semibold">₹{{ number_format((float) $product->price, 2) }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Cost Price</p>
                    <p class="font-semibold">₹{{ number_format((float) $product->cost_price, 2) }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Current Stock</p>
                    <p class="font-semibold">{{ $product->stockQuantity() }} units</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Status</p>
                    <p class="font-semibold">{{ $product->statusLabel() }}</p>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.orders.create') }}" class="mt-6 flex items-end gap-3 border-t pt-4">
                <input type="hidden" name="product_id" value="{{ $product->id }}">
                <label class="text-sm font-medium text-gray-700">
                    Quantity to order
                    <input type="number" name="quantity" min="1" value="1" required class="input-field w-40">
                </label>
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                    Create Purchase Order
                </button>
            </form>
            @error('quantity')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
            <p class="mt-2 text-sm text-gray-500">Stock increases when you receive the order.</p>
        </div>
    </section>
</x-layout>
