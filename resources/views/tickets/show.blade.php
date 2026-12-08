<x-layout title="Ticket Details" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ route('tickets.index') }}" class="text-sm text-blue-600 hover:underline">
                ← Back to tickets
            </a>

            <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-semibold text-gray-900">{{ $ticket->subject }}</h2>
                    <p class="text-sm text-gray-500">
                        {{ $ticket->ticket_number }} · Submitted {{ $ticket->created_at->format('M d, Y h:i A') }}
                    </p>
                </div>

                <div class="flex items-center gap-2 text-sm font-medium">
                    <span class="rounded-full bg-blue-50 px-3 py-1 text-blue-700">
                        {{ $ticket->statusLabel() }}
                    </span>
                    <span class="rounded-full bg-amber-50 px-3 py-1 capitalize text-amber-700">
                        {{ $ticket->priority }} priority
                    </span>
                </div>
            </div>
        </div>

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

        {{-- Ticket & Customer Information --}}
        <div class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-sm text-gray-500">Customer</p>
                    <p class="font-medium text-gray-900">{{ $ticket->customer?->name ?? 'Unknown customer' }}</p>
                    @if ($ticket->customer?->email)
                        <p class="text-sm text-gray-500">{{ $ticket->customer->email }}</p>
                    @endif
                </div>

                <div>
                    <p class="text-sm text-gray-500">Phone</p>
                    <p class="text-gray-800">{{ $ticket->customer?->phone ?: 'Not provided' }}</p>
                </div>
            </div>

            <div>
                <h3 class="text-sm font-medium text-gray-500">Description</h3>
                <p class="mt-1 whitespace-pre-line text-gray-800">{{ $ticket->description }}</p>
            </div>

            {{-- Update Ticket Status --}}
            <form method="POST" action="{{ route('tickets.status', $ticket) }}" class="flex flex-wrap items-end gap-3 border-t pt-4">
                @csrf
                @method('PATCH')

                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700">Ticket Status</label>
                    <select id="status" name="status" class="mt-1 rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        @foreach (\App\Models\Ticket::STATUS_LABELS as $statusKey => $statusLabel)
                            <option value="{{ $statusKey }}" @selected($ticket->status === $statusKey)>
                                {{ $statusLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Update Status
                </button>
            </form>
        </div>

        {{-- Linked Job or Create Job Action --}}
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            @if ($ticket->job)
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-gray-500">Linked Service Job</p>
                        <h3 class="mt-1 text-lg font-semibold text-gray-900">
                            {{ $ticket->job->job_id }} — {{ $ticket->job->title }}
                        </h3>
                        <p class="mt-1 text-sm text-gray-600">
                            Status: {{ $ticket->job->jobStatus?->title ?? 'Pending' }}
                            · Technician: {{ $ticket->job->employee?->name ?? 'Unassigned' }}
                        </p>
                    </div>

                    <a href="{{ route('jobs.page') }}"
                       class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                        Manage Jobs
                    </a>
                </div>
            @else
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h3 class="font-semibold text-gray-900">No Service Job Linked</h3>
                        <p class="text-sm text-gray-500">Create a service job from this ticket request and optionally assign an employee.</p>
                    </div>

                    <a href="{{ route('tickets.create-job', $ticket) }}"
                       class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                        Create Job for Ticket
                    </a>
                </div>
            @endif
        </div>
    </section>
</x-layout>
