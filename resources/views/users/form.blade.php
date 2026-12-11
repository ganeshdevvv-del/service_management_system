<div class="space-y-6">
    <section class="rounded-xl border-2 border-gray-200 bg-gray-50 p-5">
        <h3 class="border-b border-gray-200 pb-3 text-lg font-semibold">Personal information</h3>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-medium text-gray-700">Full name
                <input name="name" value="{{ old('name', $user->name ?? '') }}" required maxlength="150" class="input-field">
                @error('name') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">Email address
                <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required maxlength="150" class="input-field">
                @error('email') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">Phone
                <input name="phone" value="{{ old('phone', $user->phone ?? '') }}" maxlength="20" class="input-field">
                @error('phone') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">Gender
                <select name="gender" class="input-field">
                    <option value="">Select gender</option>
                    <option value="Female" @selected(old('gender', $user->gender ?? '') === 'Female')>Female</option>
                    <option value="Male" @selected(old('gender', $user->gender ?? '') === 'Male')>Male</option>
                    <option value="Other" @selected(old('gender', $user->gender ?? '') === 'Other')>Other</option>
                    <option value="Prefer not to say" @selected(old('gender', $user->gender ?? '') === 'Prefer not to say')>Prefer not to say</option>
                </select>
                @error('gender') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700 sm:col-span-2">Address
                <textarea name="address" rows="3" class="input-field">{{ old('address', $user->address ?? '') }}</textarea>
                @error('address') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">Department (for employees)
                <input name="department" value="{{ old('department', $user->department ?? '') }}" maxlength="150" class="input-field">
                @error('department') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">Designation (for employees)
                <input name="designation" value="{{ old('designation', $user->designation ?? '') }}" maxlength="150" class="input-field">
                @error('designation') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">Company Name (for suppliers)
                <input name="company_name" value="{{ old('company_name', $user->company_name ?? '') }}" maxlength="150" class="input-field">
                @error('company_name') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700 sm:col-span-2">Notes
                <textarea name="notes" rows="2" class="input-field">{{ old('notes', $user->notes ?? '') }}</textarea>
                @error('notes') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>
        </div>
    </section>

    <section class="rounded-xl border-2 border-gray-200 bg-gray-50 p-5">
        <h3 class="border-b border-gray-200 pb-3 text-lg font-semibold">Account settings</h3>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-medium text-gray-700">Role
                <select name="role_id" required class="input-field">
                    <option value="">Select a role</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected((string) old('role_id', $user->role_id ?? '') === (string) $role->id)>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
                @error('role_id') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">Status
                <select name="status" required class="input-field">
                    <option value="1" @selected((string) old('status', $user->status ?? 1) === '1')>Active</option>
                    <option value="2" @selected((string) old('status', $user->status ?? 1) === '2')>Inactive</option>
                </select>
                @error('status') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700 sm:col-span-2">Profile image
                @if (isset($user) && $user->profileImageUrl())
                    <div class="my-3 flex items-center gap-3">
                        <div class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border border-gray-200 bg-white p-1 shadow-sm">
                            <img src="{{ $user->profileImageUrl() }}" alt="{{ $user->name }}" class="h-full w-full rounded-lg object-cover">
                        </div>
                        <span class="text-sm font-normal text-gray-500">Current profile image</span>
                    </div>
                @endif

                <input type="file" name="profile" accept="image/jpeg,image/png,image/webp" class="input-field">
                <span class="mt-1 block text-sm font-normal text-gray-500">JPG, PNG, or WebP. Maximum size: 2 MB.</span>
                @error('profile') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>
        </div>
    </section>

    @unless (isset($user))
        <section class="rounded-xl border-2 border-gray-200 bg-gray-50 p-5">
            <h3 class="border-b border-gray-200 pb-3 text-lg font-semibold">Password</h3>
            <p class="mt-2 text-sm text-gray-500">Choose a password with at least 8 characters.</p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-medium text-gray-700">Password
                    <input type="password" name="password" minlength="8" required class="input-field">
                    @error('password') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium text-gray-700">Confirm password
                    <input type="password" name="password_confirmation" minlength="8" required class="input-field">
                </label>
            </div>
        </section>
    @endunless

    <div class="flex gap-3 border-t pt-4">
        <a href="{{ route('admin.users.index') }}" class="rounded-lg border px-4 py-2">Cancel</a>
        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white">
            {{ $submitLabel }}
        </button>
    </div>
</div>
