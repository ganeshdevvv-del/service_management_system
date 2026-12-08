<?php

return [
    'admin' => [
        ['name' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
        ['name' => 'All Users', 'route' => 'admin.users.index', 'icon' => '♙', 'section' => 'Management'],
        ['name' => 'Managers', 'route' => 'admin.managers', 'parameters' => ['team' => 'manager'], 'icon' => '♙'],
        // ['name' => 'Employees', 'route' => 'admin.employees', 'icon' => '♙'],
        // ['name' => 'Suppliers', 'route' => 'admin.suppliers', 'icon' => '♧'],
        // ['name' => 'Customers', 'route' => 'admin.customers', 'icon' => '♧'],
        // ['name' => 'Team', 'route' => 'admin.employees', 'icon' => '♙'],
        ['name' => 'Tickets', 'route' => 'tickets.index', 'icon' => '◇'],
        ['name' => 'Jobs', 'route' => 'jobs.page', 'icon' => '▣'],
        ['name' => 'Orders', 'href' => '#', 'icon' => '▤'],
        ['name' => 'Order List', 'route' => 'admin.orders.index', 'icon' => '☷'],
        ['name' => 'Products', 'route' => 'admin.products.index', 'icon' => '□'],
        ['name' => 'Inventory', 'route' => 'admin.inventory.index', 'icon' => '▦'],
    ],
    'customer' => [
        ['name' => 'Dashboard', 'route' => 'customer.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
        ['name' => 'My Tickets', 'route' => 'customer.tickets.index', 'icon' => '◇', 'section' => 'Support'],
    ],
    'employee' => [
        ['name' => 'Dashboard', 'route' => 'employee.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
        ['name' => 'Jobs', 'route' => 'employee.jobs.index', 'icon' => '▣', 'section' => 'Management'],
    ],
    'manager' => [
        ['name' => 'Dashboard', 'route' => 'manager.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],

        // ['name' => 'Team', 'route' => 'manager.team', 'icon' => '♙', 'section' => 'Management'],
        ['name' => 'Tickets', 'route' => 'tickets.index', 'icon' => '◇'],
        ['name' => 'Jobs', 'route' => 'jobs.page', 'icon' => '▣'],
    ],
    'supplier' => [
        ['name' => 'Dashboard', 'route' => 'supplier.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
    ],
];
