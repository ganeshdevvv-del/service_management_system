<x-layout title="My Tickets" :sidebar-links="config('sidebars.customer')">
    <section class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold text-gray-900">My Ticket Requests</h2>
                <p class="text-sm text-gray-500">View and track all support tickets you have submitted.</p>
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

        {{-- Status Tabs --}}
        <nav aria-label="Ticket status filters" class="flex flex-wrap gap-6 border-b border-gray-200">
            <a href="{{ route('customer.tickets.index', array_filter(['priority' => $priorityFilter])) }}"
               @class([
                   'border-b-2 px-2 py-3 text-sm',
                   'border-blue-600 font-semibold text-blue-700' => $statusFilter === null,
                   'border-transparent text-gray-500 hover:text-gray-700' => $statusFilter !== null,
               ])>
                All ({{ $totalTicketsCount }})
            </a>

            @foreach (\App\Models\Ticket::STATUS_LABELS as $statusKey => $statusLabel)
                <a href="{{ route('customer.tickets.index', array_filter(['status' => $statusKey, 'priority' => $priorityFilter])) }}"
                   @class([
                       'border-b-2 px-2 py-3 text-sm',
                       'border-blue-600 font-semibold text-blue-700' => $statusFilter === $statusKey,
                       'border-transparent text-gray-500 hover:text-gray-700' => $statusFilter !== $statusKey,
                   ])>
                    {{ $statusLabel }} ({{ $statusCounts[$statusKey] ?? 0 }})
                </a>
            @endforeach
        </nav>

        {{-- Priority Filter --}}
        <form method="GET" action="{{ route('customer.tickets.index') }}" class="flex flex-wrap items-center gap-3">
            @if ($statusFilter)
                <input type="hidden" name="status" value="{{ $statusFilter }}">
            @endif

            <label for="priority" class="sr-only">Priority</label>
            <select id="priority" name="priority" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm">
                <option value="">All Priorities</option>
                @foreach (\App\Models\Ticket::PRIORITIES as $priority)
                    <option value="{{ $priority }}" @selected($priorityFilter === $priority)>
                        {{ ucfirst($priority) }} Priority
                    </option>
                @endforeach
            </select>

            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">
                Filter
            </button>

            @if ($statusFilter || $priorityFilter)
                <a href="{{ route('customer.tickets.index') }}" class="px-2 py-2 text-sm text-blue-600 hover:underline">
                    Clear
                </a>
            @endif
        </form>

        {{-- Tickets List --}}
        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-sm text-gray-600">
                    <tr>
                        <th class="p-4">Ticket</th>
                        <th class="p-4">Related Job</th>
                        <th class="p-4">Priority</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Submitted</th>
                        <th class="p-4 text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tickets as $ticket)
                        <tr class="border-t">
                            <td class="p-4">
                                <p class="font-medium text-gray-900">{{ $ticket->subject }}</p>
                                <p class="text-sm text-gray-500">{{ $ticket->ticket_number }}</p>
                            </td>
                            <td class="p-4 text-sm text-gray-600">
                                {{ $ticket->job ? "{$ticket->job->job_id} — {$ticket->job->title}" : 'General Inquiry' }}
                            </td>
                            <td class="p-4">
                                <span class="rounded-full bg-amber-50 px-3 py-1 text-xs font-medium capitalize text-amber-700">
                                    {{ $ticket->priority }}
                                </span>
                            </td>
                            <td class="p-4">
                                <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">
                                    {{ $ticket->statusLabel() }}
                                </span>
                            </td>
                            <td class="p-4 text-sm text-gray-500">
                                {{ $ticket->created_at->diffForHumans() }}
                            </td>
                            <td class="p-4 text-right">
                                <a href="{{ route('customer.tickets.show', $ticket) }}"
                                   class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-sm text-gray-500">
                                No ticket requests found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $tickets->links() }}
    </section>
</x-layout>
