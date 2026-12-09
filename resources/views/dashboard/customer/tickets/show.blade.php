<x-layout title="Ticket Details" :sidebar-links="config('sidebars.customer')">
    <section class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ route('customer.tickets.index') }}" class="text-sm text-blue-600 hover:underline">
                <- Back to my tickets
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

        <div class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            <div>
                <h3 class="text-sm font-medium text-gray-500">Description</h3>
                <p class="mt-1 whitespace-pre-line text-gray-800">{{ $ticket->description }}</p>
            </div>

            @if ($ticket->job)
                <div class="rounded-lg bg-gray-50 p-4">
                    <h3 class="text-sm font-medium text-gray-500">Related Service Job</h3>
                    <p class="mt-1 font-medium text-gray-900">
                        {{ $ticket->job->job_id }} — {{ $ticket->job->title }}
                    </p>
                    <p class="mt-1 text-sm text-gray-600">
                        Status: {{ $ticket->job->jobStatus?->title ?? 'Pending' }}
                        · Technician: {{ $ticket->job->employee?->name ?? 'Unassigned' }}
                    </p>
                </div>
            @endif

            @unless ($ticket->isClosed())
                <form method="POST" action="{{ route('customer.tickets.close', $ticket) }}"
                      onsubmit="return confirm('Close this ticket request?')"
                      class="border-t pt-4">
                    @csrf
                    @method('PATCH')

                    <button type="submit"
                            class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                        Close Ticket
                    </button>
                </form>
            @endunless
        </div>
    </section>
</x-layout>
