<x-layout title="Jobs" :sidebar-links="config('sidebars.admin')">
    <section class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold">Jobs</h2>
                <p class="text-sm text-gray-500">Create jobs, track pending work, and assign employees.</p>
            </div>
            <a href="{{ route('admin.jobs.create-page') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
                Create job
            </a>
        </header>

        @if (session('success'))
            <p role="status" class="rounded-lg bg-green-50 p-3 text-green-800">{{ session('success') }}</p>
        @endif

        @if ($errors->any())
            <p role="alert" class="rounded-lg bg-red-50 p-3 text-red-700">{{ $errors->first() }}</p>
        @endif

        <nav aria-label="Job filters" class="flex flex-wrap gap-2">
            <a
                href="{{ route('admin.jobs.page') }}"
                @class([
                    'rounded-lg px-4 py-2 text-sm font-medium',
                    'bg-blue-600 text-white' => ! $showingPending,
                    'bg-white text-gray-700 hover:bg-gray-100' => $showingPending,
                ])
            >
                All jobs
            </a>
            <a
                href="{{ route('admin.jobs.page', ['pending' => 1]) }}"
                @class([
                    'rounded-lg px-4 py-2 text-sm font-medium',
                    'bg-blue-600 text-white' => $showingPending,
                    'bg-white text-gray-700 hover:bg-gray-100' => ! $showingPending,
                ])
            >
                Pending ({{ number_format($pendingCount) }})
            </a>
        </nav>

        <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
            <table class="w-full border-collapse text-left">
                <thead class="bg-gray-100 text-sm text-gray-600">
                    <tr>
                        <th class="p-3">Job</th>
                        <th class="p-3">Customer</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Priority</th>
                        <th class="p-3">Assign employee</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($jobs as $job)
                        <tr class="border-t">
                            <td class="p-3">
                                <p class="font-medium text-gray-900">{{ $job->title }}</p>
                                <p class="text-sm text-gray-500">{{ $job->job_id }}</p>
                            </td>
                            <td class="p-3">{{ $job->customer?->name ?? 'Unknown customer' }}</td>
                            <td class="p-3">{{ $job->jobStatus?->title ?? 'Pending' }}</td>
                            <td class="p-3 capitalize">{{ $job->priority }}</td>
                            <td class="p-3">
                                @if ($employees->isNotEmpty())
                                    <form method="POST" action="{{ route('admin.jobs.assign', $job) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <label class="sr-only" for="employee-{{ $job->id }}">Assign {{ $job->job_id }}</label>
                                        <select id="employee-{{ $job->id }}" name="employee_id" class="rounded-lg border border-gray-300 px-2 py-2 text-sm">
                                            <option value="">Unassigned</option>
                                            @foreach ($employees as $employee)
                                                <option value="{{ $employee->id }}" @selected((string) $job->employee_id === (string) $employee->id)>
                                                    {{ $employee->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                            Save
                                        </button>
                                    </form>
                                @else
                                    <span class="text-sm text-gray-500">No active employees</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-gray-500">
                                {{ $showingPending ? 'No pending jobs found.' : 'No jobs found.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $jobs->links() }}
    </section>
</x-layout>
