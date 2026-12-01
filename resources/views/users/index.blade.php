@php
    $sidebarLinks = [
        ['name' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
        ['name' => 'Users', 'route' => 'admin.users.index', 'icon' => '♙', 'section' => 'Management'],
    ];
@endphp

<x-layout title="Users" :sidebar-links="$sidebarLinks">
    <section class="rounded-xl bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-semibold text-gray-800">Users</h2>
                <p class="mt-1 text-sm text-gray-500">Manage registered users and their roles.</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Add user</a>
        </div>

        @if (session('success'))
            <p class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('success') }}</p>
        @endif

        <div class="overflow-x-auto">
            
          
           // display table card 

        </div>
        <div class="mt-5">{{ $users->links() }}</div>
    </section>
</x-layout>
