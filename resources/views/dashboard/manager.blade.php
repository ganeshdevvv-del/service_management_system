<x-layout title="Manager Dashboard" :sidebar-links="config('sidebars.manager')">
    <section class="space-y-6">
        <header>
            <h2 class="text-2xl font-semibold text-gray-900">Manager Dashboard</h2>
            <p class="text-sm text-gray-500">Overview of your team and service activity.</p>
        </header>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ([
                ['title' => 'Team Members', 'count' => $teamMembers, 'info' => 'Employees on your team'],
                ['title' => 'Jobs', 'count' => $totalJobs, 'info' => "$activeJobs active"],
                ['title' => 'Open Tickets', 'count' => $openTickets, 'info' => 'Awaiting resolution'],
            ] as $stat)
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">{{ $stat['title'] }}</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $stat['count'] }}</p>
                    <p class="mt-1 text-sm text-gray-500">{{ $stat['info'] }}</p>
                </article>
            @endforeach
        </div>
    </section>
</x-layout>
