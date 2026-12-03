<x-layout title="Users" :sidebar-links="config('sidebars.admin')">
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
            <p role="status" class="rounded-lg bg-green-50 p-3  text-green-800">{{ session('success') }}</p>
        @endif

        @if (session('error'))
            <p role="alert" class="rounded-lg bg-red-50 p-3 text-red-800">{{ session('error') }}</p>
        @endif

        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow-sm">
                <label class="block min-w-56 flex-1">
                    <span class="mb-1 block text-sm font-medium">Search users</span>
                    <input
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Name, email, or phone"
                        class="w-full rounded-lg border border-gray-300 px-3 py-2"
                    >
                </label>
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">Search</button>

                <label class="block">
                    <span class="mb-1 block text-sm font-medium">Role</span>
                    <select name="role_id" class="rounded-lg border border-gray-300 px-3 py-2">
                        <option value="">All roles</option>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected((string) request('role_id') === (string) $role->id)>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                </label>

                <label class="block">
                    <span class="mb-1 block text-sm font-medium">Status</span>
                    <select name="status" class="rounded-lg border border-gray-300 px-3 py-2">
                        <option value="">All statuses</option>
                        <option value="1" @selected(request('status') === '1')>Active</option>
                        <option value="2" @selected(request('status') === '2')>Inactive</option>
                    </select>
                </label>

                <button type="submit" class="rounded-lg border border-gray-300 bg-gray-50 px-4 py-2 text-gray-700 hover:bg-gray-100">Apply filters</button>

                <a href="{{ route('admin.users.index') }}" class="px-2 py-2 text-blue-600 hover:underline">Clear filters</a>
        </form>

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
                            <td class="p-3">
                                <span @class([
                                    'inline-flex rounded-full px-3 py-1 text-sm font-medium',
                                    'bg-green-100 text-green-700' => $user->status === 1,
                                    'bg-red-100 text-red-700' => $user->status !== 1,
                                ])>
                                    {{ $user->status === 1 ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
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
