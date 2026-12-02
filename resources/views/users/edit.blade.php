@php
    $sidebarLinks = [
        ['name' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
        ['name' => 'Users', 'route' => 'admin.users.index', 'icon' => '♙', 'section' => 'Management'],
    ];
@endphp

<x-layout title="Edit User" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-3xl rounded-xl bg-white p-6 shadow-sm">
        <a href="{{ route('admin.users.index') }}" class="text-sm text-blue-600 hover:underline">
            &larr; Back to users
        </a>

        <h2 class="mb-2 mt-4  text-2xl font-semibold">Edit user</h2>
        <p class="mb-6 text-sm text-gray-500">Update {{ $user->name }}'s account details.</p>

        <form method="POST" action="{{ route('admin.users.update', $user) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('users.form', ['submitLabel' => 'Save changes'])
        </form>
    </section>
</x-layout>
