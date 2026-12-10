<x-layout title="User details" :sidebar-links="config('sidebars.admin')">

    <section class="mx-auto max-w-3xl rounded-xl bg-white p-6 shadow-sm">

        {{-- User Profile --}}
        <div class="mb-6 flex items-center justify-between">

            <div class="flex items-center gap-4">

                @if ($user->profileImageUrl())
                    <img src="{{ $user->profileImageUrl() }}"
                         alt="{{ $user->name }}"
                         class="h-16 w-16 rounded-full object-cover">
                @else
                    <div class="flex h-16 w-16 items-center justify-center rounded-full bg-gray-100 text-xl font-semibold">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif

                <h2 class="text-2xl font-semibold">{{ $user->name }}</h2>

            </div>

            <a href="{{ route('admin.users.edit', $user) }}"
               class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white">
                Edit
            </a>

        </div>

        {{-- User Details --}}
        <div class="grid gap-5 sm:grid-cols-2">

            <div>
                <p class="text-sm text-gray-500">Email</p>
                <p>{{ $user->email }}</p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Role</p>
                <p>{{ $user->role->name ?? 'Unassigned' }}</p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Phone</p>
                <p>{{ $user->phone ?? 'Not provided' }}</p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Gender</p>
                <p>{{ $user->gender ?? 'Not provided' }}</p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Status</p>
                <p>{{ (int) $user->status === 1 ? 'Active' : 'Inactive' }}</p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Address</p>
                <p>{{ $user->address ?? 'Not provided' }}</p>
            </div>

            @if ($user->department || $user->designation)
                <div>
                    <p class="text-sm text-gray-500">Department / Designation</p>
                    <p>{{ $user->department ?: '—' }} / {{ $user->designation ?: '—' }}</p>
                </div>
            @endif

            @if ($user->company_name)
                <div>
                    <p class="text-sm text-gray-500">Company Name</p>
                    <p>{{ $user->company_name }}</p>
                </div>
            @endif

            @if ($user->notes)
                <div class="sm:col-span-2">
                    <p class="text-sm text-gray-500">Notes</p>
                    <p>{{ $user->notes }}</p>
                </div>
            @endif

        </div>

        <a href="{{ route('admin.users.index') }}"
           class="mt-6 inline-block text-blue-600 hover:underline">
            Back to users
        </a>

    </section>

</x-layout>
