@php
    $sidebarLinks = [
        ['name' => 'Dashboard', 'route' => 'manager.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
    ];
@endphp

<x-layout title="Manager Dashboard" :sidebar-links="$sidebarLinks">
    <section class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-2xl font-semibold text-gray-800">Manager Dashboard</h2>
        <p class="mt-2 text-gray-600">Welcome to the manager dashboard.</p>
    </section>
</x-layout>
