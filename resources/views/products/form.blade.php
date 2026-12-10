<div class="space-y-6">
    {{-- Product Details --}}
    <section class="rounded-xl border-2 border-gray-200 bg-gray-50 p-5">
        <h3 class="border-b border-gray-200 pb-3 text-lg font-semibold text-gray-900">Product information</h3>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-medium text-gray-700">
                Product name
                <input type="text"
                       name="product_name"
                       value="{{ old('product_name', $product->product_name ?? '') }}"
                       required
                       maxlength="150"
                       class="input-field">
                @error('product_name')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">
                SKU / Product Code
                <input type="text"
                       name="sku"
                       value="{{ old('sku', $product->sku ?? '') }}"
                       maxlength="100"
                       placeholder="e.g. PART-001"
                       class="input-field">
                @error('sku')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">
                Unit Price (₹)
                <input type="number"
                       name="price"
                       step="0.01"
                       min="0"
                       value="{{ old('price', $product->price ?? '') }}"
                       required
                       class="input-field">
                @error('price')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">
                Cost Price (₹)
                <input type="number"
                       name="cost_price"
                       step="0.01"
                       min="0"
                       value="{{ old('cost_price', $product->cost_price ?? 0) }}"
                       class="input-field">
                @error('cost_price')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700 sm:col-span-2">
                Description
                <textarea name="description" rows="4" class="input-field">{{ old('description', $product->description ?? '') }}</textarea>
                @error('description')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>
        </div>
    </section>

    {{-- Stock and Availability --}}
    <section class="rounded-xl border-2 border-gray-200 bg-gray-50 p-5">
        <h3 class="border-b border-gray-200 pb-3 text-lg font-semibold text-gray-900">Stock &amp; availability</h3>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-medium text-gray-700">
                Stock quantity
                <input type="number"
                       name="quantity"
                       min="0"
                       value="{{ old('quantity', isset($product) ? $product->stockQuantity() : 0) }}"
                       required
                       class="input-field">
                @error('quantity')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">
                Status
                <select name="status" required class="input-field">
                    @foreach (\App\Models\Product::STATUS_LABELS as $statusValue => $statusLabel)
                        <option value="{{ $statusValue }}"
                            @selected((string) old('status', $product->status ?? \App\Models\Product::STATUS_AVAILABLE) === (string) $statusValue)>
                            {{ $statusLabel }}
                        </option>
                    @endforeach
                </select>
                @error('status')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>
        </div>
    </section>

    {{-- Product Image --}}
    <section class="rounded-xl border-2 border-gray-200 bg-gray-50 p-5">
        <h3 class="border-b border-gray-200 pb-3 text-lg font-semibold text-gray-900">Product image</h3>

        <div class="mt-4 space-y-3">
            @if (isset($product) && $product->imageUrl())
                <div class="flex items-center gap-4">
                    <div class="h-20 w-20 shrink-0 overflow-hidden rounded-xl border border-gray-200 bg-white p-1 shadow-sm">
                        <img src="{{ $product->imageUrl() }}"
                             alt="{{ $product->product_name }}"
                             class="h-full w-full rounded-lg object-cover">
                    </div>
                    <div class="space-y-1">
                        <p class="text-sm text-gray-600">Current product image</p>
                        <label class="inline-flex items-center gap-2 text-sm text-red-600">
                            <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                            <span>Remove current image</span>
                        </label>
                    </div>
                </div>
            @endif

            <label class="block text-sm font-medium text-gray-700">
                Upload image
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="input-field">
                <span class="mt-1 block text-sm font-normal text-gray-500">JPG, PNG, or WebP. Maximum size: 2 MB.</span>
                @error('image')
                    <span class="mt-1 block text-sm text-red-600">{{ $message }}</span>
                @enderror
            </label>
        </div>
    </section>

    <div class="flex gap-3 border-t border-gray-200 pt-4">
        <a href="{{ route('admin.products.index') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            Cancel
        </a>
        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
            {{ $submitLabel }}
        </button>
    </div>
</div>
