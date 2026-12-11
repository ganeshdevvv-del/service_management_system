<x-layout title="Employee Details" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-4xl space-y-6">
        <div class="rounded-xl border bg-white p-6 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <div>
                    <a href="{{ route('employees.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to employees</a>
                    <h2 class="mt-2 text-2xl font-semibold text-gray-900">{{ $employee->name }}</h2>
                    <p class="text-sm text-gray-500">{{ $employee->designation ?: 'Employee' }} · {{ $employee->department ?: 'General' }}</p>
                </div>
                <a href="{{ route('employees.edit', $employee) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Edit Employee</a>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <p class="text-xs text-gray-500">Email</p>
                    <p class="font-medium">{{ $employee->email }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Phone</p>
                    <p class="font-medium">{{ $employee->phone ?: 'Not provided' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Status</p>
                    <p class="font-medium">{{ (int) $employee->status === 1 ? 'Active' : 'Inactive' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Address</p>
                    <p class="font-medium">{{ $employee->address ?: 'Not provided' }}</p>
                </div>
            </div>
        </div>

        <div class="rounded-xl border bg-white p-6 shadow-sm">
            <h3 class="mb-4 text-lg font-semibold text-gray-900">Assigned Active Jobs ({{ $activeJobs->count() }})</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="p-3">Job ID</th>
                            <th class="p-3">Title</th>
                            <th class="p-3">Customer</th>
                            <th class="p-3">Status</th>
                            <th class="p-3">Priority</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($activeJobs as $job)
                            <tr class="border-t">
                                <td class="p-3 font-medium">
                                    <span class="font-medium">{{ $job->job_id }}</span>
                                </td>
                                <td class="p-3">{{ $job->title }}</td>
                                <td class="p-3">{{ $job->customer?->name ?? 'Unknown' }}</td>
                                <td class="p-3">{{ $job->jobStatus?->title ?? 'New' }}</td>
                                <td class="p-3 capitalize">{{ $job->priority }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="p-4 text-center text-gray-500">No active jobs assigned.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border bg-white p-6 shadow-sm">
            <h3 class="mb-4 text-lg font-semibold text-gray-900">Work History (Completed Jobs: {{ $completedJobs->count() }})</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 text-gray-600">
                        <tr>
                            <th class="p-3">Job ID</th>
                            <th class="p-3">Title</th>
                            <th class="p-3">Customer</th>
                            <th class="p-3">Completed Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($completedJobs as $job)
                            <tr class="border-t">
                                <td class="p-3 font-medium">
                                    <span class="font-medium">{{ $job->job_id }}</span>
                                </td>
                                <td class="p-3">{{ $job->title }}</td>
                                <td class="p-3">{{ $job->customer?->name ?? 'Unknown' }}</td>
                                <td class="p-3 text-gray-500">{{ $job->updated_at?->format('M d, Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="p-4 text-center text-gray-500">No completed jobs yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</x-layout>
