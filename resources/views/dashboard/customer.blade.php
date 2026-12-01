@php
    $sidebarLinks = [
        ['name' => 'Dashboard', 'route' => 'customer.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
    ];
@endphp

<x-layout title="Customer Dashboard" :sidebar-links="$sidebarLinks">
    <section class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-2xl font-semibold text-gray-800">Customer Dashboard</h2>
        <p class="mt-2 text-gray-600">Welcome to the customer dashboard.</p>
    </section>
</x-layout>
