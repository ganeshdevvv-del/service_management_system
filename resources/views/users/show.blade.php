<x-layout title="User details" :sidebar-links="config('sidebars.admin')">
    <section class="mx-auto max-w-3xl rounded-xl bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-center justify-between gap-4">
            <div class="flex min-w-0 items-center gap-4">
                @if ($user->profile)
                    @php
                        $profileUrl = filter_var($user->profile, FILTER_VALIDATE_URL)
                            ? $user->profile
                            : (str_starts_with($user->profile, 'images/users/')
                                ? \Illuminate\Support\Facades\Storage::disk('public')->url($user->profile)
                                : asset($user->profile));
                    @endphp
                    <img src="{{ $profileUrl }}" alt="{{ $user->name }}" class="h-16 w-16 shrink-0 rounded-full object-cover">
                @else
                    <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xl font-semibold text-gray-500" aria-hidden="true">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </span>
                @endif

                <h2 class="truncate text-2xl font-semibold">{{ $user->name }}</h2>
            </div>
            <a href="{{ route('admin.users.edit', $user) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white">
                Edit
            </a>
        </div>

        <dl class="grid gap-5 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-gray-500">Email</dt>
                <dd>{{ $user->email }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Role</dt>
                <dd>{{ $user->role?->name ?? 'Unassigned' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Phone</dt>
                <dd>{{ $user->phone ?: 'Not provided' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Gender</dt>
                <dd>{{ $user->gender ?: 'Not provided' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Status</dt>
                <dd>{{ (int) $user->status === 1 ? 'Active' : 'Inactive' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-gray-500">Address</dt>
                <dd>{{ $user->address ?: 'Not provided' }}</dd>
            </div>
        </dl>

        <a href="{{ route('admin.users.index') }}" class="mt-6 inline-block text-blue-600 hover:underline">
            Back to users
        </a>
    </section>
</x-layout>
