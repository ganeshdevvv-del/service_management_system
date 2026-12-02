@php
    $sidebarLinks = [
        ['name' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
        ['name' => 'Users', 'route' => 'admin.users.index', 'icon' => '♙', 'section' => 'Management'],
    ];
@endphp

<x-layout title="Add User" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-3xl rounded-xl bg-white p-6 shadow-sm">
        <h2 class="mb-6 text-2xl font-semibold">Add user</h2>

        <form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data">
            @csrf
            @include('users.form', ['submitLabel' => 'Create user'])
        </form>
    </section>
</x-layout>
