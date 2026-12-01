@php
    $sidebarLinks = [
        ['name' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
        ['name' => 'All Users', 'route' => 'admin.users.index', 'icon' => '♙'],
        ['name' => 'Managers', 'route' => 'admin.managers', 'icon' => '♙', 'section' => 'Management'],
        ['name' => 'Employees', 'route' => 'admin.employees', 'icon' => '♙'],
        ['name' => 'Suppliers', 'route' => 'admin.suppliers', 'icon' => '♧'],
        ['name' => 'Customers', 'route' => 'admin.customers', 'icon' => '♧'],
        
    ];
@endphp 

<x-layout title="Admin Dashboard" :sidebar-links="$sidebarLinks">

    <section class="rounded-xl bg-white p-6 shadow-sm">
        <h2 class="text-2xl font-semibold text-gray-800">Admin Dashboard</h2>
        <p class="mt-2 text-gray-600">Welcome to the admin dashboard.</p>
    </section>

    
</x-layout>
