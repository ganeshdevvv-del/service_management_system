<div class="grid gap-5 sm:grid-cols-2">
    <label class="text-sm font-medium">Name
        <input name="name" value="{{ old('name', $user->name ?? '') }}" required maxlength="150" class="mt-1 block w-full rounded-lg border-gray-300">
        @error('name')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
    </label>
    <label class="text-sm font-medium">Email
        <input type="email" name="email" value="{{ old('email', $user->email ?? '') }}" required maxlength="150" class="mt-1 block w-full rounded-lg border-gray-300">
        @error('email')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
    </label>
    <label class="text-sm font-medium">Role
        <select name="role_id" required class="mt-1 block w-full rounded-lg border-gray-300">
            <option value="">Choose a role</option>
            @foreach ($roles as $role)
                <option value="{{ $role->id }}" @selected((string) old('role_id', $user->role_id ?? '') === (string) $role->id)>{{ $role->name }}</option>
            @endforeach
        </select>
        @error('role_id')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
    </label>
    <label class="text-sm font-medium">Phone
        <input name="phone" value="{{ old('phone', $user->phone ?? '') }}" maxlength="20" class="mt-1 block w-full rounded-lg border-gray-300">
        @error('phone')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
    </label>
    <label class="text-sm font-medium">Gender
        <input name="gender" value="{{ old('gender', $user->gender ?? '') }}" maxlength="20" class="mt-1 block w-full rounded-lg border-gray-300">
        @error('gender')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
    </label>
    <label class="text-sm font-medium">Status
        <select name="status" required class="mt-1 block w-full rounded-lg border-gray-300">
            <option value="1" @selected((string) old('status', $user->status ?? 1) === '1')>Active</option>
            <option value="2" @selected((string) old('status', $user->status ?? 1) === '2')>Inactive</option>
        </select>
        @error('status')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
    </label>
    <label class="text-sm font-medium sm:col-span-2">Address
        <textarea name="address" rows="3" class="mt-1 block w-full rounded-lg border-gray-300">{{ old('address', $user->address ?? '') }}</textarea>
        @error('address')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
    </label>
    <label class="text-sm font-medium sm:col-span-2">Profile image path (optional)
        <input name="profile" value="{{ old('profile', $user->profile ?? '') }}" maxlength="100" class="mt-1 block w-full rounded-lg border-gray-300">
        @error('profile')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
    </label>
    <label class="text-sm font-medium sm:col-span-2">Password {{ isset($user) ? '(leave blank to keep current password)' : '' }}
        <input type="password" name="password" {{ isset($user) ? '' : 'required' }} minlength="8" autocomplete="new-password" class="mt-1 block w-full rounded-lg border-gray-300">
        @error('password')<span class="text-xs text-red-600">{{ $message }}</span>@enderror
    </label>
    <label class="text-sm font-medium sm:col-span-2">Confirm password
        <input type="password" name="password_confirmation" {{ isset($user) ? '' : 'required' }} minlength="8" autocomplete="new-password" class="mt-1 block w-full rounded-lg border-gray-300">
    </label>
</div>
<div class="mt-6 flex gap-3">
    <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">{{ $submitLabel }}</button>
    <a href="{{ route('admin.users.index') }}" class="rounded-lg border px-4 py-2 text-sm">Cancel</a>
</div>
