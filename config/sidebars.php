<?php

return [
    'admin' => [
        ['name' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
        ['name' => 'All Users', 'route' => 'admin.users.index', 'icon' => '♙', 'section' => 'Management'],
        // ['name' => 'Dashboard', 'route' => 'manager.dashboard', 'icon' => '▦',  ],
        // ['name' => 'Dashboard', 'route' => 'employee.dashboard', 'icon' => '▦', ],
        // ['name' => 'Dashboard', 'route' => 'customer.dashboard', 'icon' => '▦', ],
        // ['name' => 'Dashboard', 'route' => 'supplier.dashboard', 'icon' => '▦', ],
        ['name' => 'Tickets', 'route' => 'tickets.index', 'icon' => '◇'],
        ['name' => 'Jobs', 'route' => 'jobs.page', 'icon' => '▣'],
        ['name' => 'Customers', 'route' => 'customers.index', 'icon' => '♧'],
        // ['name' => 'Employees', 'route' => 'employees.index', 'icon' => '♙'],
        ['name' => 'Suppliers', 'route' => 'suppliers.index', 'icon' => '♧'],
        ['name' => 'Products', 'route' => 'admin.products.index', 'icon' => '□'],
        ['name' => 'Purchase Orders', 'route' => 'admin.orders.index', 'icon' => '☷'],

        ['name' => 'Inventory', 'route' => 'admin.inventory.index', 'icon' => '▦'],
        ['name' => 'Export', 'route' => 'admin.exports.index', 'icon' => '⇩'],
        ['name' => 'Activity Log', 'route' => 'admin.activity-log.index', 'icon' => '📄'],
    ],
    'customer' => [
        ['name' => 'Dashboard', 'route' => 'customer.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
        ['name' => 'Tickets', 'route' => 'customer.tickets.index', 'icon' => '◇', 'section' => 'Support'],
    ],
    'employee' => [
        ['name' => 'Dashboard', 'route' => 'employee.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
        ['name' => 'Jobs', 'route' => 'employee.jobs.index', 'icon' => '▣', 'section' => 'Management'],
    ],
    'manager' => [
        ['name' => 'Dashboard', 'route' => 'manager.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],

        ['name' => 'Tickets', 'route' => 'tickets.index', 'icon' => '◇'],
        ['name' => 'Jobs', 'route' => 'jobs.page', 'icon' => '▣'],
    ],
    'supplier' => [
        ['name' => 'Dashboard', 'route' => 'supplier.dashboard', 'icon' => '▦', 'section' => 'Main Menu'],
        ['name' => 'Purchase Orders', 'route' => 'admin.orders.index', 'icon' => '☷'],
    ],
];
