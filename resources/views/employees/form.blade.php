<div class="grid gap-4 sm:grid-cols-2">
    <label class="block text-sm font-medium text-gray-700">
        Employee Name
        <input type="text" name="name" value="{{ old('name', $employee->name ?? '') }}" required class="input-field">
        @error('name') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
    </label>

    <label class="block text-sm font-medium text-gray-700">
        Email Address
        <input type="email" name="email" value="{{ old('email', $employee->email ?? '') }}" required class="input-field">
        @error('email') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
    </label>

    <label class="block text-sm font-medium text-gray-700">
        Phone
        <input type="text" name="phone" value="{{ old('phone', $employee->phone ?? '') }}" class="input-field">
    </label>

    <label class="block text-sm font-medium text-gray-700">
        Status
        <select name="status" required class="input-field">
            <option value="1" @selected((string) old('status', $employee->status ?? 1) === '1')>Active</option>
            <option value="2" @selected((string) old('status', $employee->status ?? 1) === '2')>Inactive</option>
        </select>
    </label>

    <label class="block text-sm font-medium text-gray-700">
        Department
        <input type="text" name="department" value="{{ old('department', $employee->department ?? '') }}" class="input-field">
    </label>

    <label class="block text-sm font-medium text-gray-700">
        Designation
        <input type="text" name="designation" value="{{ old('designation', $employee->designation ?? '') }}" class="input-field">
    </label>

    <label class="block text-sm font-medium text-gray-700 sm:col-span-2">
        Address
        <textarea name="address" rows="3" class="input-field">{{ old('address', $employee->address ?? '') }}</textarea>
    </label>

    @unless (isset($employee))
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
    <a href="{{ route('employees.index') }}" class="rounded-lg border px-4 py-2 text-sm">Cancel</a>
    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
        {{ $submitLabel }}
    </button>
</div>
