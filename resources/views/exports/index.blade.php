
<x-layout title="Export Data" :sidebar-links="$sidebarLinks">

    <section class="space-y-6">

        <div>
            <h2 class="text-2xl font-semibold">Export Data</h2>
            <p class="text-sm text-gray-500">Download system records as Excel files.</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">

            @foreach ([
                ['Purchase Orders', 'Orders, suppliers, totals and items.', 'admin.exports.purchase-orders'],
                ['Products & Inventory', 'Products, prices and stock details.', 'admin.exports.products-inventory'],
                ['Users & Contacts', 'Users, contact details and roles.', 'admin.exports.users'],
            ] as [$title, $description, $route])

                <div class="rounded-xl border bg-white p-5 shadow-sm">
                    <h3 class="text-lg font-semibold">{{ $title }}</h3>
                    <p class="mt-2 text-sm text-gray-500">{{ $description }}</p>
                    <a href="{{ route($route) }}"
                       class="mt-4 inline-flex rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">
                        Expot to Excel
                    </a>
                </div>
            @endforeach
        </div>
    </section>
</x-layout>
