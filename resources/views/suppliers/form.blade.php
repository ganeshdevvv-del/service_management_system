<div class="grid gap-4 sm:grid-cols-2">
    <label class="block text-sm font-medium text-gray-700">
        Contact Name
        <input type="text" name="name" value="{{ old('name', $supplier->name ?? '') }}" required class="input-field">
        @error('name') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
    </label>

    <label class="block text-sm font-medium text-gray-700">
        Company Name
        <input type="text" name="company_name" value="{{ old('company_name', $supplier->company_name ?? '') }}" class="input-field">
    </label>

    <label class="block text-sm font-medium text-gray-700">
        Email Address
        <input type="email" name="email" value="{{ old('email', $supplier->email ?? '') }}" required class="input-field">
        @error('email') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
    </label>

    <label class="block text-sm font-medium text-gray-700">
        Phone
        <input type="text" name="phone" value="{{ old('phone', $supplier->phone ?? '') }}" class="input-field">
    </label>

    <label class="block text-sm font-medium text-gray-700">
        Status
        <select name="status" required class="input-field">
            <option value="1" @selected((string) old('status', $supplier->status ?? 1) === '1')>Active</option>
            <option value="2" @selected((string) old('status', $supplier->status ?? 1) === '2')>Inactive</option>
        </select>
    </label>

    <label class="block text-sm font-medium text-gray-700 sm:col-span-2">
        Supplier Address
        <textarea name="address" rows="2" class="input-field">{{ old('address', $supplier->address ?? '') }}</textarea>
    </label>

    <label class="block text-sm font-medium text-gray-700 sm:col-span-2">
        Notes / Product Details
        <textarea name="notes" rows="2" class="input-field">{{ old('notes', $supplier->notes ?? '') }}</textarea>
    </label>

    @unless (isset($supplier))
        <label class="block text-sm font-medium text-gray-700">
            Login Password
            <input type="password" name="password" minlength="8" required class="input-field">
            @error('password') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
        </label>

        <label class="block text-sm font-medium text-gray-700">
            Confirm Password
            <input type="password" name="password_confirmation" minlength="8" required class="input-field">
        </label>
    @endunless
</div>

<div class="flex gap-3 border-t pt-4">
    <a href="{{ route('suppliers.index') }}" class="rounded-lg border px-4 py-2 text-sm">Cancel</a>
    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
        {{ $submitLabel }}
    </button>
</div>
