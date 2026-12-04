
<x-layout :title="$employeesOnly ? 'Employees' : 'Users'" :sidebar-links="config('sidebars.admin')">

    <section class="space-y-6">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-semibold">{{ $employeesOnly ? 'Employees' : 'Users' }}</h2>
                <p class="text-sm text-gray-500">{{ $employeesOnly ? 'View and manage employee accounts.' : 'Manage users and their roles.' }}</p>
            </div>

            <a href="{{ route('admin.users.create') }}"
               class="rounded-lg bg-blue-600 px-4 py-2 text-white">
                Add user
            </a>
        </div>

        {{-- Messages --}}
        @if (session('success'))
            <p class="rounded-lg bg-green-50 p-3 text-green-800">
                {{ session('success') }}
            </p>
        @endif

        @if (session('error'))
            <p class="rounded-lg bg-red-50 p-3 text-red-800">
                {{ session('error') }}
            </p>
        @endif

        {{-- Search and Filters --}}
        <form method="GET" action="{{ $employeesOnly ? route('admin.employees') : route('admin.users.index') }}"
              class="flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow-sm">

            <div class="min-w-56 flex-1">
                <label for="search" class="mb-1 block text-sm font-medium">Search users</label>
                <input type="search" name="search" id="search"
                       value="{{ request('search') }}"
                       placeholder="Name, email, or phone"
                       class="w-full rounded-lg border px-3 py-2">
            </div>

            @unless ($employeesOnly)
                <div>
                <label for="role_id" class="mb-1 block text-sm font-medium">Role</label>
                <select name="role_id" id="role_id" class="rounded-lg border px-3 py-2">
                    <option value="">All roles</option>

                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}"
                            @selected(request('role_id') == $role->id)>
                            {{ $role->name }}
                        </option>
                    @endforeach
                </select>
                </div>
            @endunless

            <div>
                <label for="status" class="mb-1 block text-sm font-medium">Status</label>
                <select name="status" id="status" class="rounded-lg border px-3 py-2">
                    <option value="">All statuses</option>
                    <option value="1" @selected(request('status') == '1')>Active</option>
                    <option value="2" @selected(request('status') == '2')>Inactive</option>
                </select>
            </div>

            <button type="submit"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-white">
                Apply
            </button>

            <a href="{{ $employeesOnly ? route('admin.employees') : route('admin.users.index') }}"
               class="px-2 py-2 text-blue-600">
                Clear
            </a>
        </form>

        {{-- Users Table --}}
        <div class="overflow-x-auto rounded-lg bg-white shadow-sm">

            <table class="w-full text-center">

                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-3">Name</th>
                        <th class="p-3">Email</th>
                        <th class="p-3">Role</th>
                        <th class="p-3">Phone</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Actions</th>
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
                                <span class="rounded-full px-3 py-1 text-sm
                                    {{ $user->status == 1
                                        ? 'bg-green-100 text-green-700'
                                        : 'bg-red-100 text-red-700' }}">
                                    {{ $user->status == 1 ? 'Active' : 'Inactive' }}
                                </span>
                            </td>

                            <td class="p-3">
                                <div class="flex justify-center gap-2">

                                    <a href="{{ route('admin.users.show', $user) }}"
                                       class="text-blue-600">View</a>

                                    <a href="{{ route('admin.users.edit', $user) }}"
                                       class="text-blue-600">Edit</a>

                                    <form method="POST"
                                          action="{{ route('admin.users.destroy', $user) }}"
                                          onsubmit="return confirm('Delete this user?')">

                                        @method('DELETE')

                                        <button type="submit" class="text-red-600">
                                            Delete
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-6 text-gray-500">
                                No users found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</x-layout>
