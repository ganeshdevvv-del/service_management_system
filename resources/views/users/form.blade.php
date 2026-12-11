<div class="space-y-6">
    <section class="border rounded-lg bg-gray-50 p-5">
        <h3 class="text-lg font-semibold mb-4">Personal Information</h3>

        <div class="grid gap-4 sm:grid-cols-2">
            <label>Full Name
                <input type="text" name="name" value="{{ old('name', $user->name ?? '') }}" required class="input-field">
                @error('name') <span class="text-red-600">{{ $message }}</span> @enderror
            </label>

            <label>Email
                <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required class="input-field">
                @error('email') <span class="text-red-600">{{ $message }}</span> @enderror
            </label>

            <label>Phone
                <input type="text" name="phone" value="{{ old('phone', $user->phone ?? '') }}" class="input-field">
                @error('phone') <span class="text-red-600">{{ $message }}</span> @enderror
            </label>

            <label>Gender
                <select name="gender" class="input-field">
                    <option value="">Select Gender</option>
                    <option value="Female" {{ old('gender', $user->gender ?? '') == 'Female' ? 'selected' : '' }}>Female</option>
                    <option value="Male" {{ old('gender', $user->gender ?? '') == 'Male' ? 'selected' : '' }}>Male</option>
                    <option value="Other" {{ old('gender', $user->gender ?? '') == 'Other' ? 'selected' : '' }}>Other</option>
                    <option value="Prefer not to say" {{ old('gender', $user->gender ?? '') == 'Prefer not to say' ? 'selected' : '' }}>Prefer not to say</option>
                </select>
                @error('gender') <span class="text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="sm:col-span-2">Address
                <textarea name="address" rows="3" class="input-field">{{ old('address', $user->address ?? '') }}</textarea>
                @error('address') <span class="text-red-600">{{ $message }}</span> @enderror
            </label>

            <label>Department
                <input type="text" name="department" value="{{ old('department', $user->department ?? '') }}" class="input-field">
                @error('department') <span class="text-red-600">{{ $message }}</span> @enderror
            </label>

            <label>Designation
                <input type="text" name="designation" value="{{ old('designation', $user->designation ?? '') }}" class="input-field">
                @error('designation') <span class="text-red-600">{{ $message }}</span> @enderror
            </label>

            <label>Company Name
                <input type="text" name="company_name" value="{{ old('company_name', $user->company_name ?? '') }}" class="input-field">
                @error('company_name') <span class="text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="sm:col-span-2">Notes
                <textarea name="notes" rows="2" class="input-field">{{ old('notes', $user->notes ?? '') }}</textarea>
                @error('notes') <span class="text-red-600">{{ $message }}</span> @enderror
            </label>
        </div>
    </section>

    <section class="border rounded-lg bg-gray-50 p-5">
        <h3 class="text-lg font-semibold mb-4">Account Settings</h3>

        <div class="grid gap-4 sm:grid-cols-2">
            <label>Role
                <select name="role_id" required class="input-field">
                    <option value="">Select Role</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" {{ old('role_id', $user->role_id ?? '') == $role->id ? 'selected' : '' }}>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
                @error('role_id') <span class="text-red-600">{{ $message }}</span> @enderror
            </label>

            <label>Status
                <select name="status" required class="input-field">
                    <option value="1" {{ old('status', $user->status ?? 1) == 1 ? 'selected' : '' }}>Active</option>
                    <option value="2" {{ old('status', $user->status ?? 1) == 2 ? 'selected' : '' }}>Inactive</option>
                </select>
                @error('status') <span class="text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="sm:col-span-2">Profile Image
                @if (isset($user))
                    @if ($user->profileImageUrl())
                        <div class="my-3">
                            <img src="{{ $user->profileImageUrl() }}" alt="Profile" class="h-16 w-16 rounded-lg object-cover">
                            <p class="text-sm text-gray-500">Current Profile Image</p>
                        </div>
                    @endif
                @endif

                <input type="file" name="profile" accept="image/jpeg,image/png,image/webp" class="input-field">
                <p class="text-sm text-gray-500">JPG, PNG or WebP. Maximum size: 2 MB.</p>
                @error('profile') <span class="text-red-600">{{ $message }}</span> @enderror
            </label>
        </div>
    </section>

    @if (!isset($user))
        <section class="border rounded-lg bg-gray-50 p-5">
            <h3 class="text-lg font-semibold mb-4">Password</h3>

            <div class="grid gap-4 sm:grid-cols-2">
                <label>Password
                    <input type="password" name="password" minlength="8" required class="input-field">
                    @error('password') <span class="text-red-600">{{ $message }}</span> @enderror
                </label>

                <label>Confirm Password
                    <input type="password" name="password_confirmation" minlength="8" required class="input-field">
                </label>
            </div>
        </section>
    @endif

    <div class="flex gap-3 border-t pt-4">
        <a href="{{ route('admin.users.index') }}" class="border rounded-lg px-4 py-2">Cancel</a>

        <button type="submit" class="bg-blue-600 text-white rounded-lg px-4 py-2">
            {{ $submitLabel }}
        </button>
    </div>
</div>