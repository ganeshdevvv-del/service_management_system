
<x-layout title="Customer Details" :sidebar-links="$sidebarLinks">
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="bg-white border rounded-lg p-6">
            <a href="{{ route('customers.index') }}" class="text-blue-600">Back to Customers</a>
            <h2 class="text-2xl font-semibold mt-2">{{ $customer->name }}</h2>
            <a href="{{ route('customers.edit', $customer) }}" class="text-blue-600">Edit Customer</a>

            <div class="grid gap-4 sm:grid-cols-2 mt-6">
                <div>
                    <p class="text-gray-500 text-sm">Email</p>
                    <p>{{ $customer->email }}</p>
                </div>
                <div>
                    <p class="text-gray-500 text-sm">Phone</p>
                    <p>{{ $customer->phone ?? 'Not provided' }}</p>
                </div>
                <div>
                    <p class="text-gray-500 text-sm">Status</p>
                    <p>{{ $customer->status == 1 ? 'Active' : 'Inactive' }}</p>
                </div>
                <div>
                    <p class="text-gray-500 text-sm">Address</p>
                    <p>{{ $customer->address ?? 'Not provided' }}</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-gray-500 text-sm">Notes</p>
                    <p>{{ $customer->notes ?? 'No notes recorded.' }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white border rounded-lg p-6">
            <h3 class="text-lg font-semibold mb-4">Service Job History</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="p-3">Job ID</th>
                            <th class="p-3">Title</th>
                            <th class="p-3">Employee</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($customer->customerJobs->count() > 0)
                            @foreach ($customer->customerJobs as $job)
                                <tr class="border-t">
                                    <td class="p-3">{{ $job->job_id }}</td>
                                    <td class="p-3">{{ $job->title }}</td>
                                    <td class="p-3">{{ $job->employee ? $job->employee->name : 'Unassigned' }}</td>
                                    <td class="p-3">{{ $job->jobStatus ? $job->jobStatus->title : 'New' }}</td>
                                    <td class="p-3">{{ $job->created_at ? $job->created_at->format('M d, Y') : '' }}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="5" class="p-4 text-center">No service jobs found.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white border rounded-lg p-6">
            <h3 class="text-lg font-semibold mb-4">Support Tickets</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="p-3">Ticket Number</th>
                            <th class="p-3">Subject</th>
                            <th class="p-3">Priority</th>
                            <th class="p-3">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($customer->tickets->count() > 0)
                            @foreach ($customer->tickets as $ticket)
                                <tr class="border-t">
                                    <td class="p-3">
                                        <a href="{{ route('tickets.show', $ticket) }}" class="text-blue-600">
                                            {{ $ticket->ticket_number }}
                                        </a>
                                    </td>
                                    <td class="p-3">{{ $ticket->subject }}</td>
                                    <td class="p-3">{{ $ticket->priority }}</td>
                                    <td class="p-3">{{ $ticket->statusLabel() }}</td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="4" class="p-4 text-center">No tickets found.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layout>
