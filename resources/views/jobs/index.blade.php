
<x-layout title="Jobs" :sidebar-links="$sidebarLinks">
    <div class="space-y-4">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold">Jobs</h2>
                <p class="text-gray-500">Create jobs and assign employees.</p>
            </div>
            <a href="{{ route('jobs.create-page') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">
                Create Job
            </a>
        </header>

        @if (session('success'))
            <p class="text-green-600">{{ session('success') }}</p>
        @endif

        @if ($errors->any())
            <p class="text-red-600">{{ $errors->first() }}</p>
        @endif

        <div class="flex flex-wrap gap-3 border-b">
            <a href="{{ route('jobs.page') }}"
                @class(['border-b-2 border-blue-600 px-3 py-2 text-blue-600' => ! $showingPending && ! $showingAssigned && ! $showingCompleted, 'px-3 py-2 text-gray-600 hover:text-blue-600' => $showingPending || $showingAssigned || $showingCompleted])>
                All Jobs
            </a>
            <a href="{{ route('jobs.page', ['pending' => 1]) }}"
                @class(['border-b-2 border-blue-600 px-3 py-2 text-blue-600' => $showingPending, 'px-3 py-2 text-gray-600 hover:text-blue-600' => ! $showingPending])>
                Pending ({{ $pendingCount }})
            </a>
            <a href="{{ route('jobs.page', ['assigned' => 1]) }}"
                @class(['border-b-2 border-blue-600 px-3 py-2 text-blue-600' => $showingAssigned, 'px-3 py-2 text-gray-600 hover:text-blue-600' => ! $showingAssigned])>
                Assigned ({{ $assignedCount }})
            </a>
            <a href="{{ route('jobs.page', ['completed' => 1]) }}"
                @class(['border-b-2 border-blue-600 px-3 py-2 text-blue-600' => $showingCompleted, 'px-3 py-2 text-gray-600 hover:text-blue-600' => ! $showingCompleted])>
                Completed ({{ $completedCount }})
            </a>
        </div>

        <div class="bg-white border rounded-lg overflow-x-auto">
            <table class="w-full text-center">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="p-3">Job</th>
                        <th class="p-3">Customer</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Priority</th>
                        <th class="p-3">Employee</th>
                        <th class="p-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @if ($jobs->count() > 0)
                        @foreach ($jobs as $job)
                            <tr class="border-t">
                                <td class="p-3">{{ $job->title }} ({{ $job->job_id }})</td>
                                <td class="p-3">{{ $job->customer ? $job->customer->name : 'Unknown' }}</td>
                                <td class="p-3">{{ $job->jobStatus ? $job->jobStatus->title : 'Pending' }}</td>
                                <td class="p-3">{{ $job->priority }}</td>
                                <td class="p-3">
                                    @if ($employees->count() > 0)
                                        <form method="POST" action="{{ route('jobs.assign', $job) }}">
                                            @csrf
                                            @method('PATCH')
                                            <select name="employee_id" class="border rounded p-2">
                                                <option value="">Unassigned</option>
                                                @foreach ($employees as $employee)
                                                    <option value="{{ $employee->id }}" {{ $job->employee_id == $employee->id ? 'selected' : '' }}>
                                                        {{ $employee->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="border rounded p-2">Save</button>
                                        </form>
                                    @else
                                        No employees available
                                    @endif
                                </td>
                                <td class="p-3">
                                    <a href="{{ route('jobs.edit', $job) }}" class="text-blue-600 hover:underline">Edit</a>
                                </td>
                            </tr>
                        @endforeach
                    @else
                        <tr>
                            <td colspan="6" class="p-4">No jobs found.</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>

        {{ $jobs->onEachSide(1)->links() }}
    </div>
</x-layout>
