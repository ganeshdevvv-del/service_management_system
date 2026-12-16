<x-layout title="Tickets" :sidebar-links="$sidebarLinks">
    <section class="space-y-6">
        <header>
            <h2 class="text-2xl font-semibold text-gray-900">Customer Tickets</h2>
            <p class="text-sm text-gray-500">Review requested tickets and create service jobs for them.</p>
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
        <nav aria-label="Ticket status filters" 
        class="flex flex-wrap gap-6 border-b border-gray-200">

            <a href="{{ route('tickets.index', array_filter(['priority' => $priorityFilter])) }}"
               @class([
                   'border-b-2 px-2 py-3 text-sm',
                   'border-blue-600 font-semibold text-blue-700' => $statusFilter === null,
                   'border-transparent text-gray-500 hover:text-gray-700' => $statusFilter !== null,
               ])>
                All ({{ $totalTicketsCount }})
            </a>

            @foreach (\App\Models\Ticket::STATUS_LABELS as $statusKey => $statusLabel)
                <a href="{{ route('tickets.index', array_filter(['status' => $statusKey, 'priority' => $priorityFilter])) }}"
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
        <form method="GET" action="{{ route('tickets.index') }}" class="flex flex-wrap items-center gap-3">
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
                <a href="{{ route('tickets.index') }}" class="px-2 py-2 text-sm text-blue-600 hover:underline">
                    Clear
                </a>
            @endif
        </form>

        {{-- Tickets Table --}}
        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-sm text-gray-600">
                    <tr>
                        <th class="p-4">Ticket</th>
                        <th class="p-4">Customer</th>
                        <th class="p-4">Priority</th>
                        <th class="p-4">Status</th>
                        <th class="p-4">Linked Job</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tickets as $ticket)
                        <tr class="border-t">
                            <td class="p-4">
                                <p class="font-medium text-gray-900">{{ $ticket->subject }}</p>
                                <p class="text-sm text-gray-500">
                                    {{ $ticket->ticket_number }} · {{ $ticket->created_at->diffForHumans() }}
                                </p>
                            </td>
                            <td class="p-4 text-sm text-gray-700">
                                <p>{{ $ticket->customer?->name ?? 'Unknown customer' }}</p>
                                <p class="text-xs text-gray-500">{{ $ticket->customer?->email }}</p>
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
                            <td class="p-4 text-sm text-gray-700">
                                @if ($ticket->job)
                                    <span class="font-medium text-gray-900">{{ $ticket->job->job_id }}</span>
                                    <p class="text-xs text-gray-500">{{ $ticket->job->title }}</p>
                                @else
                                    <span class="text-gray-400">Not created</span>
                                @endif
                            </td>
                            <td class="p-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('tickets.show', $ticket) }}"
                                       class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">
                                        View
                                    </a>

                                    @if (! $ticket->job)
                                        <a href="{{ route('tickets.create-job', $ticket) }}"
                                           class="rounded-lg bg-blue-600 px-3 py-1.5 text-sm text-white hover:bg-blue-700">
                                            Create Job
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-sm text-gray-500">
                                No customer tickets found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $tickets->onEachSide(1)->links() }}
    </section>
</x-layout>
