@php
    $sidebarLinks = [
        ['name' => 'Dashboard', 'route' => 'employee.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
    ];
@endphp

<x-layout title="Employee Dashboard" :sidebar-links="$sidebarLinks">
    <section class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-2xl font-semibold text-gray-800">Employee Dashboard</h2>
        <p class="mt-2 text-gray-600">Welcome to the employee dashboard.</p>
    </section>
</x-layout>
