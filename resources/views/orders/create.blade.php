<x-layout title="Create Purchase Order" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-4xl rounded-xl border bg-white p-6 shadow-sm">
        <a href="{{ route('admin.orders.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to purchase orders</a>
        <h2 class="mb-4 mt-3 text-2xl font-semibold text-gray-900">Create Purchase Order</h2>

        @if ($errors->any())
            <p class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</p>
        @endif

        <form method="POST" action="{{ route('admin.orders.store') }}" class="space-y-6">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-medium text-gray-700">
                    PO Number
                    <input type="text" name="po_number" value="{{ old('po_number', $poNumber) }}" readonly required class="input-field bg-gray-50">
                </label>

                <label class="block text-sm font-medium text-gray-700">
                    Supplier
                    <select name="supplier_id" required class="input-field">
                        <option value="">Select Supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) old('supplier_id') === (string) $supplier->id)>
                                {{ $supplier->name }} {{ $supplier->company_name ? "({$supplier->company_name})" : '' }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label class="block text-sm font-medium text-gray-700">
                    Order Date
                    <input type="date" name="order_date" value="{{ old('order_date', date('Y-m-d')) }}" required class="input-field">
                </label>

                <label class="block text-sm font-medium text-gray-700">
                    Initial Status
                    <select name="status" required class="input-field">
                        <option value="draft">Draft</option>
                        <option value="sent" selected>Sent</option>
                    </select>
                </label>

                <label class="block text-sm font-medium text-gray-700">
                    Payment Status
                    <select name="payment_status" required class="input-field">
                        <option value="2">Not Paid</option>
                        <option value="1">Paid</option>
                    </select>
                </label>

                <label class="block text-sm font-medium text-gray-700 sm:col-span-2">
                    Notes
                    <textarea name="notes" rows="2" class="input-field">{{ old('notes') }}</textarea>
                </label>
            </div>

            <div class="rounded-xl border bg-gray-50 p-4">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-base font-semibold text-gray-900">Order Products</h3>
                    <button type="button" onclick="addProductRow()" class="rounded-lg border bg-white px-3 py-1.5 text-sm font-medium text-blue-600 hover:bg-blue-50">
                        + Add Product Row
                    </button>
                </div>

                <div id="items-container" class="space-y-3">
                    <div class="item-row grid gap-3 rounded-lg border bg-white p-3 sm:grid-cols-4">
                        <label class="block text-xs font-medium text-gray-700 sm:col-span-2">
                            Product
                            <select name="items[0][product_id]" required class="input-field text-sm">
                                <option value="">Select Product</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">
                                        {{ $product->product_name }} (₹{{ $product->cost_price > 0 ? $product->cost_price : $product->price }})
                                    </option>
                                @endforeach
                            </select>
                        </label>

                        <label class="block text-xs font-medium text-gray-700">
                            Quantity
                            <input type="number" name="items[0][quantity]" min="1" value="1" required class="input-field text-sm">
                        </label>

                        <label class="block text-xs font-medium text-gray-700">
                            Unit Price (₹)
                            <input type="number" name="items[0][current_price]" step="0.01" min="0" value="0" required class="input-field text-sm">
                        </label>
                    </div>
                </div>
            </div>

            <div class="flex gap-3 border-t pt-4">
                <a href="{{ route('admin.orders.index') }}" class="rounded-lg border px-4 py-2 text-sm">Cancel</a>
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Create Purchase Order
                </button>
            </div>
        </form>
    </section>

    <script>
        let rowIndex = 1;
        function addProductRow() {
            const container = document.getElementById('items-container');
            const firstRow = container.querySelector('.item-row');
            const newRow = firstRow.cloneNode(true);

            newRow.querySelectorAll('select, input').forEach((field) => {
                const name = field.getAttribute('name');
                field.setAttribute('name', name.replace(/\[\d+\]/, '[' + rowIndex + ']'));
                if (field.tagName === 'INPUT') {
                    field.value = field.type === 'number' && name.includes('quantity') ? '1' : '0';
                } else {
                    field.selectedIndex = 0;
                }
            });

            container.appendChild(newRow);
            rowIndex++;
        }
    </script>
</x-layout>
