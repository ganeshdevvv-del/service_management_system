@php
    $sidebarLinks = [
        ['name' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
        ['name' => 'Users', 'route' => 'admin.users.index', 'icon' => '♙', 'section' => 'Management'],
    ];
@endphp

<x-layout title="Users" :sidebar-links="$sidebarLinks">
    <section class="space-y-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-semibold text-gray-900">Users</h2>
                <p class="mt-1 text-sm text-gray-500">Manage registered users and their roles.</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="inline-flex items-center justify-center rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">Add user</a>
        </div>

        @if (session('success'))
            <p role="status" class="rounded-lg border border-green-200 bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</p>
        @endif

        <div class="grid grid-cols-1 items-stretch gap-5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
            @forelse ($users as $user)
            <article class="flex h-full flex-col overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm shadow-blue-100/60 transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex flex-1 flex-col gap-4 p-5">
                    <div class="flex justify-center">
                        <div class="h-28 w-28 rounded-full border-4 border-blue-500 p-1">
                            @if ($user->profile)
                                <img
                                    src="{{ filter_var($user->profile, FILTER_VALIDATE_URL) ? $user->profile : asset($user->profile) }}"
                                    alt="{{ $user->name }}"
                                    class="h-full w-full rounded-full object-cover"
                                >
                            @else
                                <div class="flex h-full w-full items-center justify-center rounded-full bg-blue-50 text-3xl font-semibold text-blue-700" aria-hidden="true">
                                    {{ strtoupper(substr($user->name, 0, 1)) }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="flex min-w-0 flex-col items-center text-center">
                            <div class="min-w-0">
                                <h3 class="break-words text-xl font-semibold text-gray-900">{{ $user->name }}</h3>
                                <p class="mt-1 break-all text-sm text-gray-500">{{ $user->email }}</p>
                            </div>
                            <span class="mt-3 inline-flex w-fit shrink-0 items-center gap-2 rounded-full {{ $user->status === 1 ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }} px-3 py-1.5 text-xs font-semibold">
                                <span class="h-2.5 w-2.5 rounded-full {{ $user->status === 1 ? 'bg-green-600' : 'bg-gray-500' }}"></span>
                                {{ $user->status === 1 ? 'Active' : 'Inactive' }}
                            </span>
                        </div>

                        <dl class="mt-1 grid gap-3 text-sm text-gray-700">
                            <div class="flex min-w-0 items-center gap-3">
                                <svg class="h-5 w-5 shrink-0 text-slate-600" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.62 10.79a15.05 15.05 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.01-.24c1.12.37 2.33.56 3.58.56.55 0 1 .45 1 1V20c0 .55-.45 1-1 1C10.61 21 3 13.39 3 4c0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.19 2.46.56 3.58a1 1 0 0 1-.25 1.01l-2.19 2.2Z"/></svg>
                                <dd class="break-all">{{ $user->phone ?: 'Phone not provided' }}</dd>
                            </div>
                            <div class="flex min-w-0 items-center gap-3">
                                <svg class="h-5 w-5 shrink-0 text-slate-600" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 6h-4V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2H4a2 2 0 0 0-2 2v3h20V8a2 2 0 0 0-2-2ZM10 4h4v2h-4V4Zm12 9H13v1h-2v-1H2v7a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-7Z"/></svg>
                                <dd><span class="rounded-full bg-blue-50 px-3 py-1 font-semibold text-blue-700">{{ $user->role?->name ?? 'Unassigned' }}</span></dd>
                            </div>
                            <div class="flex min-w-0 items-start gap-3">
                                <svg class="mt-0.5 h-5 w-5 shrink-0 text-slate-600" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a8 8 0 0 0-8 8c0 5.25 8 12 8 12s8-6.75 8-12a8 8 0 0 0-8-8Zm0 11a3 3 0 1 1 0-6 3 3 0 0 1 0 6Z"/></svg>
                                <dd class="break-words">{{ $user->address ?: 'Address not provided' }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="mt-auto border-t border-blue-100 px-4 py-4">
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        <a href="{{ route('admin.users.show', $user) }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-slate-700 px-3 py-2 text-sm font-semibold text-white transition hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                            View
                        </a>
                        <a href="{{ route('admin.users.edit', $user) }}" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-blue-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m16 4 4 4M4 20l4-.8L20 7.2 16.8 4 4.8 16 4 20Z"/></svg>
                            Edit
                        </a>
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm('Delete this user?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-red-600 px-3 py-2 text-sm font-semibold text-white transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2m3 0-.8 14H5.8L5 6m5 4v6m4-6v6"/></svg>
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            </article>
            @empty
                <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center sm:col-span-2 xl:col-span-3 2xl:col-span-4">
                    <p class="text-base font-semibold text-gray-800">No users found</p>
                    <p class="mt-1 text-sm text-gray-500">Add a user to see their profile here.</p>
                </div>
            @endforelse
        </div>

        @if ($users->hasPages())
            <div>{{ $users->links() }}</div>
        @endif
    </section>
</x-layout>
