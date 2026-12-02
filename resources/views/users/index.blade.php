@php
    $sidebarLinks = [
        ['name' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
        ['name' => 'Users', 'route' => 'admin.users.index', 'icon' => '♙', 'section' => 'Management'],
    ];
@endphp

<x-layout title="Users" :sidebar-links="$sidebarLinks">
    <section class="space-y-6">
        <header class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-semibold">Users</h2>
                <p class="text-sm text-gray-500">Manage users and their roles.</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-white">
                Add user
            </a>
        </header>

        @if (session('success'))
            <p role="status" class="rounded-lg bg-green-50 p-3 text-green-800">{{ session('success') }}</p>
        @endif

        @if (session('error'))
            <p role="alert" class="rounded-lg bg-red-50 p-3 text-red-800">{{ session('error') }}</p>
        @endif

        <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
            <table class="w-full border-collapse text-center">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-3 text-center">Name</th>
                        <th class="p-3 text-center">Email</th>
                        <th class="p-3 text-center">Role</th>
                        <th class="p-3 text-center">Phone</th>
                        <th class="p-3 text-center">Status</th>
                        <th class="p-3 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr class="border-t">
                            <td class="p-3">{{ $user->name }}</td>
                            <td class="p-3">{{ $user->email }}</td>
                            <td class="p-3">{{ $user->role?->name ?? 'Unassigned' }}</td>
                            <td class="p-3">{{ $user->phone ?: 'Not provided' }}</td>
                            <td class="p-3 text-blue-200">{{ $user->status === 1 ? 'Active' : 'Inactive' }}</td>
                            <td class="p-3">
                                <div class="flex items-center justify-center gap-2">
                                    <a href="{{ route('admin.users.show', $user) }}" class="text-blue-600 hover:underline">View</a>
                                    <a href="{{ route('admin.users.edit', $user) }}" class="text-blue-600 hover:underline">Edit</a>

                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete this user?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-6 text-center text-gray-500">No users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $users->links() }}
        </div>
    </section>
</x-layout>
