<x-layout title="My Profile" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-2xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <h2 class="text-2xl font-semibold text-gray-900">My Profile</h2>
        <p class="mb-6 text-sm text-gray-500">Update your contact details or change your password.</p>

        @if (session('success'))
            <p class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</p>
        @endif

        <form method="POST" action="{{ route('profile.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <label class="block text-sm font-medium text-gray-700">
                Full Name
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="input-field">
                @error('name') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">
                Email (read-only)
                <input type="email" value="{{ $user->email }}" readonly class="input-field bg-gray-100">
            </label>

            <label class="block text-sm font-medium text-gray-700">
                Phone
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" class="input-field">
                @error('phone') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <label class="block text-sm font-medium text-gray-700">
                Address
                <textarea name="address" rows="3" class="input-field">{{ old('address', $user->address) }}</textarea>
                @error('address') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
            </label>

            <div class="grid gap-4 border-t border-gray-200 pt-4 sm:grid-cols-2">
                <label class="block text-sm font-medium text-gray-700">
                    New Password (optional)
                    <input type="password" name="password" minlength="8" class="input-field">
                    @error('password') <span class="text-sm text-red-600">{{ $message }}</span> @enderror
                </label>

                <label class="block text-sm font-medium text-gray-700">
                    Confirm New Password
                    <input type="password" name="password_confirmation" minlength="8" class="input-field">
                </label>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    Save Changes
                </button>
            </div>
        </form>
    </section>
</x-layout>
