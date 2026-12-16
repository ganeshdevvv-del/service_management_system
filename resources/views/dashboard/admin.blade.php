<x-layout title="Admin Dashboard" :sidebar-links="config('sidebars.admin')">

    <section class="space-y-6">

        <div>
            <h2 class="text-2xl font-semibold text-gray-900">
                Admin Dashboard
            </h2>
            <p class="text-sm text-gray-500">
                Overview of your service management system.
            </p>
        </div>

        {{-- Summary cards --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">

            @foreach ([
                ['title' => 'Total Users', 'count' => $totalUsers, 'info' => "$activeUsers active"],
                ['title' => 'Products', 'count' => $totalProducts, 'info' => "$outOfStockProducts out of stock"],
                ['title' => 'Jobs', 'count' => $totalJobs, 'info' => 'All recorded jobs'],
                ['title' => 'Orders', 'count' => $totalOrders, 'info' => "$unpaidOrders unpaid"],
                ['title' => 'Tickets', 'count' => $totalTickets ?? '—', 'info' => $totalTickets === null ? 'Not configured' : 'All recorded tickets'],
                ['title' => 'Low Stock', 'count' => $lowStockItems, 'info' => 'At or below minimum stock level'],
            ] as $stat)

                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">{{ $stat['title'] }}</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $stat['count'] }}</p>
                    <p class="mt-1 text-sm text-gray-500">{{ $stat['info'] }}</p>
                </article>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-6">
            <section class="rounded-xl border border-gray-200 bg-white">
                <h3 class="border-b p-4 font-semibold text-gray-900">
                    Recent Jobs
                </h3>

                @forelse ($recentJobs as $job)
                    <div class="flex justify-between gap-4 border-b p-4">
                        <div>
                            <p class="font-medium text-gray-800">
                                {{ $job->title }}
                            </p>
                            <p class="text-sm text-gray-500">
                                {{ $job->job_id }}
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-gray-700">
                                {{ $job->status_title}}
                            </p>

                            <p class="text-xs text-gray-500">
                                {{ $job->priority }} priority
                            </p>
                        </div>
                    </div>
                @empty
                    <p class="p-6 text-center text-sm text-gray-500">
                        No jobs found.
                    </p>

                @endforelse

            </section>

        </div>
    </section>
</x-layout>
