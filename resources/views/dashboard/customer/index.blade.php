<x-layout title="Customer Dashboard" :sidebar-links="config('sidebars.customer')">
    <section class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold text-gray-900">Customer Dashboard</h2>
                <p class="text-sm text-gray-500">Track your service jobs and submit support ticket requests.</p>
            </div>

            <a href="{{ route('customer.tickets.create') }}"
               class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                New Ticket Request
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

        {{-- Summary Cards --}}
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            <article class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500 sm:text-sm">Total Tickets</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $totalTickets }}</p>
            </article>

            <article class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500 sm:text-sm">Open Tickets</p>
                <p class="mt-1 text-2xl font-semibold text-blue-700">{{ $openTickets }}</p>
            </article>

            <article class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500 sm:text-sm">Resolved / Closed</p>
                <p class="mt-1 text-2xl font-semibold text-green-700">{{ $resolvedTickets }}</p>
            </article>

            <article class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
                <p class="text-xs text-gray-500 sm:text-sm">Active Service Jobs</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900">{{ $activeJobsCount }}</p>
            </article>
        </div>

        {{-- Recent Tickets & Service Jobs --}}
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            <section class="rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b p-4">
                    <h3 class="font-semibold text-gray-900">Recent Ticket Requests</h3>
                    <a href="{{ route('customer.tickets.index') }}" class="text-sm text-blue-600 hover:underline">
                        View all
                    </a>
                </div>

                @forelse ($recentTickets as $ticket)
                    <article class="flex flex-wrap items-center justify-between gap-3 border-b p-4 last:border-b-0">
                        <div>
                            <a href="{{ route('customer.tickets.show', $ticket) }}"
                               class="font-medium text-gray-900 hover:text-blue-600">
                                {{ $ticket->subject }}
                            </a>
                            <p class="text-sm text-gray-500">
                                {{ $ticket->ticket_number }}
                                @if ($ticket->job)
                                    · {{ $ticket->job->job_id }}
                                @endif
                            </p>
                        </div>

                        <div class="flex items-center gap-2 text-xs font-medium">
                            <span class="rounded-full bg-blue-50 px-3 py-1 text-blue-700">
                                {{ $ticket->statusLabel() }}
                            </span>
                            <span class="rounded-full bg-amber-50 px-3 py-1 capitalize text-amber-700">
                                {{ $ticket->priority }}
                            </span>
                        </div>
                    </article>
                @empty
                    <div class="p-6 text-center text-sm text-gray-500">
                        <p>You have not submitted any ticket requests yet.</p>
                        <a href="{{ route('customer.tickets.create') }}"
                           class="mt-2 inline-block font-medium text-blue-600 hover:underline">
                            Submit your first ticket
                        </a>
                    </div>
                @endforelse
            </section>

            <section class="rounded-xl border border-gray-200 bg-white shadow-sm">
                <div class="border-b p-4">
                    <h3 class="font-semibold text-gray-900">Your Service Jobs</h3>
                </div>

                @forelse ($recentJobs as $job)
                    <article class="flex flex-wrap items-center justify-between gap-3 border-b p-4 last:border-b-0">
                        <div>
                            <p class="font-medium text-gray-900">{{ $job->title }}</p>
                            <p class="text-sm text-gray-500">
                                {{ $job->job_id }} · Technician: {{ $job->employee?->name ?? 'Unassigned' }}
                            </p>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">
                                {{ $job->jobStatus?->title ?? 'Pending' }}
                            </span>
                            <a href="{{ route('customer.tickets.create', ['job_id' => $job->id]) }}"
                               class="text-xs font-medium text-blue-600 hover:underline">
                                Request support
                            </a>
                        </div>
                    </article>
                @empty
                    <p class="p-6 text-center text-sm text-gray-500">
                        No service jobs recorded yet.
                    </p>
                @endforelse
            </section>
        </div>
    </section>
</x-layout>
