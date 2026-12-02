@php
    $sidebarLinks = [
        ['name' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
        ['name' => 'Users', 'route' => 'admin.users.index', 'icon' => '♙', 'section' => 'Management'],
    ];
@endphp

<x-layout title="User details" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-3xl rounded-xl bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-center justify-between">
            <h2 class="text-2xl font-semibold">{{ $user->name }}</h2>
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
