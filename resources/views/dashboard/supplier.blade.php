@php
    $sidebarLinks = [
        ['name' => 'Dashboard', 'route' => 'supplier.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
    ];
@endphp

<x-layout title="Supplier Dashboard" :sidebar-links="$sidebarLinks">
    <section class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-2xl font-semibold text-gray-800">Supplier Dashboard</h2>
        <p class="mt-2 text-gray-600">Welcome to the supplier dashboard.</p>
    </section>
    <div></div>
</x-layout>
