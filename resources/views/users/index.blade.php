
<x-layout :title="$employeesOnly ? ($teamRole === 'manager' ? 'Managers' : 'Employees') : 'Users'" :sidebar-links="$sidebarLinks ?? config('sidebars.admin')">

    <section class="space-y-6">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-semibold">
                    {{ $employeesOnly ? ($teamRole === 'manager' ? 'Managers' : 'Employees') : 'All Users' }}</h2>
                <p class="text-sm text-gray-500">
                    {{ $employeesOnly ? 'View team accounts.' : 'Search accounts, review roles, and manage access.' }}
                    <span class="ml-1 font-medium text-gray-700">
                    {{ number_format($users->total()) }} {{ $users->total() === 1 ? 'account' : 'accounts' }}</span>
                </p>
            </div>

            @if ($canManageUsers ?? true)
                <a href="{{ route('admin.users.create') }}"
                   class="rounded-lg bg-blue-600 px-4 py-2 text-white">
                    Add user
                </a>    
            @endif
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

        @if ($errors->any())
            <div role="alert" class="rounded-lg bg-red-50 p-3 text-sm text-red-700">
                <p>{{ $errors->first() }}</p>
            </div>
        @endif

        @if ($employeesOnly)
            <nav aria-label="Team members" class="flex gap-6">
                <a href="{{ route($teamRouteName, ['team' => 'employee']) }}"
                   class="border-b-2 px-2 py-3 {{ $teamRole === 'employee' ? 'border-blue-600 font-semibold text-blue-700' : 'border-transparent text-gray-500' }}">
                    Employees
                </a>
                <a href="{{ route($teamRouteName, ['team' => 'manager']) }}"
                   class="border-b-2 px-2 py-3 {{ $teamRole === 'manager' ? 'border-blue-600 font-semibold text-blue-700' : 'border-transparent text-gray-500' }}">
                    Managers
                </a>
            </nav>
        @endif

        {{-- Search and Filters --}}
        <form method="GET" action="{{ $employeesOnly ? route($teamRouteName ?? 'admin.employees') : route('admin.users.index') }}"
              class="flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow-sm">

            @if ($employeesOnly)
                <input type="hidden" name="team" value="{{ $teamRole }}">
            @endif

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

            <a href="{{ $employeesOnly ? route($teamRouteName ?? 'admin.employees', ['team' => $teamRole]) : route('admin.users.index') }}"
               class="px-2 py-2 text-blue-600">
                Clear
            </a>
        </form>

        {{-- Users Table --}}
        <div class="overflow-x-auto rounded-lg bg-white shadow-sm">

            <table class="w-full text-center">

                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-3 text-left">User</th>
                        <th class="p-3 text-left">Role</th>
                        <th class="p-3">Phone</th>
                        <th class="p-3">Status</th>
                        @if ($canManageUsers ?? true)
                            <th class="p-3">Actions</th>
                        @endif
                    </tr>
                </thead>

                <tbody>
                    @forelse ($users as $user)
                        <tr class="border-t">

                            <td class="p-3 text-left">
                                <div class="flex items-center gap-3">
                                    
                                    @if ($user->profileImageUrl())
                                        <img src="{{ $user->profileImageUrl() }}" alt="" class="h-10 w-10 rounded-full object-cover">
                                    @else
                                        <span aria-hidden="true" class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 font-semibold text-blue-700">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-gray-900">{{ $user->name }}</p>
                                        <p class="truncate text-sm text-gray-500">{{ $user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="p-3 text-left">{{ $user->role?->name ?? 'Unassigned' }}</td>
                            <td class="p-3">{{ $user->phone ?: 'Not provided' }}</td>

                            <td class="p-3">
                                @if (($canManageUsers ?? true) && $user->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" @class([
                                            'rounded-full px-3 py-1 text-sm transition hover:ring-2 hover:ring-offset-1',
                                            'bg-green-100 text-green-700 hover:ring-green-300' => $user->status == 1,
                                            'bg-red-100 text-red-700 hover:ring-red-300' => $user->status != 1,
                                        ]) aria-label="{{ $user->status == 1 ? 'Set ' . $user->name . ' inactive' : 'Set ' . $user->name . ' active' }}">
                                            {{ $user->status == 1 ? 'Active' : 'Inactive' }}
                                        </button>
                                    </form>
                                @else
                                    <span @class([
                                        'rounded-full px-3 py-1 text-sm',
                                        'bg-green-100 text-green-700' => $user->status == 1,
                                        'bg-red-100 text-red-700' => $user->status != 1,
                                    ])>
                                        {{ $user->status == 1 ? 'Active' : 'Inactive' }}
                                    </span>
                                @endif
                            </td>

                            @if ($canManageUsers ?? true)
                                <td class="p-3">
                                    <div class="flex flex-wrap items-center justify-center gap-5">

                                    <a href="{{ route('admin.users.show', $user) }}"
                                       class="text-blue-600 hover:underline">View</a>

                                    <a href="{{ route('admin.users.edit', $user) }}"
                                       class="text-blue-600 hover:underline">Edit</a>

                                    <form method="POST"
                                          action="{{ route('admin.users.destroy', $user) }}"
                                          onsubmit="return confirm('Delete this user account?')">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                    </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($canManageUsers ?? true) ? 6 : 5 }}" class="p-6 text-gray-500">
                                No users found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $users->links() }}
    </section>

</x-layout>
