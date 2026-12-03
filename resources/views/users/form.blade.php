@php
    $inputClass = 'mt-2 block w-full rounded-lg border-2 border-gray-300 bg-white px-3 py-2.5 text-gray-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-200';
    $isEditing = isset($user);
@endphp

<div class="space-y-6">
    <section class="rounded-xl border-2 border-gray-200 bg-gray-50 p-5">
        <h3 class="border-b border-gray-200 pb-3 text-lg font-semibold">Personal information</h3>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-medium text-gray-700">Full name
                <input name="name" value="{{ old('name', $user->name ?? '') }}" required maxlength="150" class="{{ $inputClass }}">
                @error('name') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">Email address
                <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required maxlength="150" class="{{ $inputClass }}">
                @error('email') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">Phone
                <input name="phone" value="{{ old('phone', $user->phone ?? '') }}" maxlength="20" class="{{ $inputClass }}">
                @error('phone') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">Gender
                <select name="gender" class="{{ $inputClass }}">
                    <option value="">Select gender</option>
                    <option value="Female" @selected(old('gender', $user->gender ?? '') === 'Female')>Female</option>
                    <option value="Male" @selected(old('gender', $user->gender ?? '') === 'Male')>Male</option>
                    <option value="Other" @selected(old('gender', $user->gender ?? '') === 'Other')>Other</option>
                    <option value="Prefer not to say" @selected(old('gender', $user->gender ?? '') === 'Prefer not to say')>Prefer not to say</option>
                </select>
                @error('gender') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700 sm:col-span-2">Address
                <textarea name="address" rows="3" class="{{ $inputClass }}">{{ old('address', $user->address ?? '') }}</textarea>
                @error('address') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>
        </div>
    </section>

    <section class="rounded-xl border-2 border-gray-200 bg-gray-50 p-5">
        <h3 class="border-b border-gray-200 pb-3 text-lg font-semibold">Account settings</h3>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-medium text-gray-700">Role
                <select name="role_id" required class="{{ $inputClass }}">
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
                <select name="status" required class="{{ $inputClass }}">
                    <option value="1" @selected((string) old('status', $user->status ?? 1) === '1')>Active</option>
                    <option value="2" @selected((string) old('status', $user->status ?? 1) === '2')>Inactive</option>
                </select>
                @error('status') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700 sm:col-span-2">Profile image
                @if ($isEditing && $user->profile)
                    @php
                        $profileUrl = filter_var($user->profile, FILTER_VALIDATE_URL)
                            ? $user->profile
                            : (str_starts_with($user->profile, 'images/users/')
                                ? \Illuminate\Support\Facades\Storage::disk('public')->url($user->profile)
                                : asset($user->profile));
                    @endphp
                    <div class="my-3 flex items-center gap-3">
                        <div class="h-16 w-16 shrink-0 overflow-hidden rounded-xl border border-gray-200 bg-white p-1 shadow-sm">
                            <img src="{{ $profileUrl }}" alt="{{ $user->name }}" class="h-full w-full rounded-lg object-cover">
                        </div>
                        <span class="text-sm font-normal text-gray-500">Current profile image</span>
                    </div>
                @endif

                <input type="file" name="profile" accept="image/jpeg,image/png,image/webp" class="{{ $inputClass }}">
                <span class="mt-1 block text-sm font-normal text-gray-500">JPG, PNG, or WebP. Maximum size: 2 MB.</span>
                @error('profile') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>
        </div>
    </section>

    <section class="rounded-xl border-2 border-gray-200 bg-gray-50 p-5">
        <h3 class="border-b border-gray-200 pb-3 text-lg font-semibold">Password</h3>
        <p class="mt-2 text-sm text-gray-500">
            {{ $isEditing ? 'Leave both fields blank to keep the current password.' : 'Choose a password with at least 8 characters.' }}
        </p>

        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-medium text-gray-700">Password
                <input type="password" name="password" minlength="8" {{ $isEditing ? '' : 'required' }} class="{{ $inputClass }}">
                @error('password') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">Confirm password
                <input type="password" name="password_confirmation" minlength="8" {{ $isEditing ? '' : 'required' }} class="{{ $inputClass }}">
            </label>
        </div>
    </section>

    <div class="flex gap-3 border-t pt-4">
        <a href="{{ route('admin.users.index') }}" class="rounded-lg border px-4 py-2">Cancel</a>
        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white">
            {{ $submitLabel }}
        </button>
    </div>
</div>
