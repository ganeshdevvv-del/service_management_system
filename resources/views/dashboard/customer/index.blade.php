<x-layout title="Customer Dashboard" :sidebar-links="config('sidebars.customer')">
    <section class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold text-gray-900">Customer Dashboard</h2>
                <p class="text-sm text-gray-500">Track your jobs and create ticket support Requests.</p>
            </div>

            <a href="{{ route('customer.tickets.create') }}"
               class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
               + New Ticket
            </a>
        </header>

        @if (session('success'))
            <p role="status" class="rounded-lg bg-green-50 p-3 text-green-800">
                {{ session('success') }}
            </p>
        @endif

        @if ($errors->any())
            <p role="alert" class="rounded-lg bg-red-50 p-3 text-red-700">
                {{ $errors->first() }}
            </p>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ([
                ['title' => 'Total Tickets', 'count' => $totalTickets, 'info' => 'All your ticket requests'],
                ['title' => 'Resolved / Closed', 'count' => $resolvedTickets, 'info' => 'Completed ticket requests'],
                ['title' => 'Active Service Jobs', 'count' => $activeJobsCount, 'info' => 'Jobs still in progress'],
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
