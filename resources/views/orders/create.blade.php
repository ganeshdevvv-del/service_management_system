<x-layout title="Create Purchase Order" :sidebar-links="$sidebarLinks">
    <div class="max-w-4xl mx-auto bg-white border rounded-lg p-6">
        <a href="{{ route('admin.orders.index') }}" class="text-blue-600">← Back to purchase orders</a>
        <h2 class="text-2xl font-semibold my-4">Create Purchase Order</h2>

        @if ($errors->any())
            <p class="text-red-600 mb-4">{{ $errors->first() }}</p>
        @endif

        <form method="POST" action="{{ route('admin.orders.store') }}">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <label>
                    PO Number
                    <input type="text" name="po_number" value="{{ old('po_number', $poNumber) }}" readonly required class="input-field">
                </label>

                <label>
                    Supplier
                    <select name="supplier_id" required class="input-field">
                        <option value="">Select Supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" {{ old('supplier_id') == $supplier->id ? 'selected' : '' }}>
                                {{ $supplier->name }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label>
                    Order Date
                    <input type="date" name="order_date" value="{{ old('order_date', date('Y-m-d')) }}" required class="input-field">
                </label>

                <label>
                    Payment Status
                    <select name="payment_status" required class="input-field">
                        <option value="2">Not Paid</option>
                        <option value="1">Paid</option>
                    </select>
                </label>

                <label class="sm:col-span-2">
                    Notes
                    <textarea name="notes" rows="2" class="input-field">{{ old('notes') }}</textarea>
                </label>
            </div>

            @php
                $oldItems = old('items', []);
                $itemRows = array_is_list($oldItems) && count($oldItems) > 0
                    ? $oldItems
                    : [['product_id' => $selectedProductId, 'quantity' => $selectedQuantity, 'current_price' => $selectedProductPrice ?? 0]];
                $requestedRowCount = max(count($itemRows), min((int) request('rows', 0), 20));
            @endphp

            <div class="border rounded-lg bg-gray-50 p-4 mt-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                    <h3 class="font-semibold">Order Products</h3>
                    <a href="{{ route('admin.orders.create', ['rows' => min($requestedRowCount + 1, 20), 'product_id' => $selectedProductId, 'quantity' => $selectedQuantity]) }}" id="add-product-row" class="text-blue-600">+ Add Product Row</a>
                </div>

                <p class="mb-3 text-sm text-gray-500">Adding a row reloads the form, so re-check product selections and quantities before adding more rows.</p>

                <div id="items-container">
                    @for ($index = 0; $index < $requestedRowCount; $index++)
                        @php
                            $item = $itemRows[$index] ?? ['product_id' => null, 'quantity' => 1, 'current_price' => 0];
                            $rowProductId = $item['product_id'] ?? null;
                        @endphp

                        <div class="item-row grid gap-3 border rounded-lg bg-white p-3 mb-3 sm:grid-cols-4">
                            <label class="sm:col-span-2">
                                Product
                                <select name="items[{{ $index }}][product_id]" required class="input-field product-select">
                                    <option value="">Select Product</option>
                                    @foreach ($products as $product)
                                        <option
                                            value="{{ $product->id }}"
                                            @selected((string) $rowProductId === (string) $product->id)
                                        >
                                            {{ $product->product_name }} (₹{{ $product->cost_price > 0 ? $product->cost_price : $product->price }})
                                        </option>
                                    @endforeach
                                </select>
                            </label>

                            <label>
                                Quantity
                                <input type="number" name="items[{{ $index }}][quantity]" min="1" value="{{ $item['quantity'] ?? 1 }}" required class="input-field">
                            </label>

                            <label>
                                Unit Price (₹)
                                <input type="number" name="items[{{ $index }}][current_price]" min="0" step="0.01" value="{{ $item['current_price'] ?? 0 }}" required class="input-field unit-price">
                            </label>
                        </div>
                    @endfor
                </div>
            </div>

            <div class="flex gap-3 mt-6">
                <a href="{{ route('admin.orders.index') }}" class="border rounded-lg px-4 py-2">Cancel</a>
                <button type="submit" class="bg-blue-600 text-white rounded-lg px-4 py-2">Review Purchase Order</button>
            </div>
        </form>
    </div>

</x-layout>