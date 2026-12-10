<x-layout title="Customer Details" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-4xl space-y-6">
        <div class="rounded-xl border bg-white p-6 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <a href="{{ route('customers.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to customers</a>
                    <h2 class="mt-2 text-2xl font-semibold text-gray-900">{{ $customer->name }}</h2>
                </div>
                <a href="{{ route('customers.edit', $customer) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Edit Customer</a>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-xs text-gray-500">Email</p>
                    <p class="font-medium">{{ $customer->email }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Phone</p>
                    <p class="font-medium">{{ $customer->phone ?: 'Not provided' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Status</p>
                    <p class="font-medium">{{ (int) $customer->status === 1 ? 'Active' : 'Inactive' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Address</p>
                    <p class="font-medium">{{ $customer->address ?: 'Not provided' }}</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-xs text-gray-500">Notes</p>
                    <p class="text-sm text-gray-700">{{ $customer->notes ?: 'No notes recorded.' }}</p>
                </div>
            </div>
        </div>

        {{-- Customer Job History --}}
        <div class="rounded-xl border bg-white p-6 shadow-sm">
            <h3 class="mb-4 text-lg font-semibold text-gray-900">Service Job History</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="p-3">Job ID</th>
                            <th class="p-3">Title</th>
                            <th class="p-3">Assigned Employee</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customer->customerJobs as $job)
                            <tr class="border-t">
                                <td class="p-3 font-medium">
                                    <span class="font-medium">{{ $job->job_id }}</span>
                                </td>
                                <td class="p-3">{{ $job->title }}</td>
                                <td class="p-3">{{ $job->employee?->name ?? 'Unassigned' }}</td>
                                <td class="p-3">{{ $job->jobStatus?->title ?? 'New' }}</td>
                                <td class="p-3 text-gray-500">{{ $job->created_at?->format('M d, Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-4 text-center text-gray-500">No service jobs for this customer.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Customer Ticket History --}}
        <div class="rounded-xl border bg-white p-6 shadow-sm">
            <h3 class="mb-4 text-lg font-semibold text-gray-900">Support Tickets</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="p-3">Ticket #</th>
                            <th class="p-3">Subject</th>
                            <th class="p-3">Priority</th>
                            <th class="p-3">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customer->tickets as $ticket)
                            <tr class="border-t">
                                <td class="p-3 font-medium">
                                    <a href="{{ route('tickets.show', $ticket) }}" class="text-blue-600 hover:underline">{{ $ticket->ticket_number }}</a>
                                </td>
                                <td class="p-3">{{ $ticket->subject }}</td>
                                <td class="p-3 capitalize">{{ $ticket->priority }}</td>
                                <td class="p-3">{{ $ticket->statusLabel() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-4 text-center text-gray-500">No tickets found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</x-layout>
