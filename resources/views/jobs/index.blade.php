<x-layout title="Jobs" :sidebar-links="$sidebarLinks">
    @php
        $scope = $showingPending ? 'pending' : ($showingAssigned ? 'assigned' : ($showingCompleted ? 'completed' : ''));
        $tabs = ['' => 'All Jobs', 'pending' => "Pending ($pendingCount)", 'assigned' => "Assigned ($assignedCount)", 'completed' => "Completed ($completedCount)"];
    @endphp
    <div class="mx-auto max-w-7xl space-y-5">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-2xl font-semibold tracking-tight">Job management</h2>
            <a href="{{ route('jobs.create-page') }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-700">
                <span aria-hidden="true" class="text-xl leading-none">+</span> Create Job
            </a>
        </header>

        @if (session('success'))
            <p role="status" class="rounded-lg bg-green-50 p-3 text-green-800">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="rounded-lg bg-red-50 p-3 text-red-800">{{ $errors->first() }}</p>
        @endif

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white text-sm shadow-sm">
            <nav aria-label="Job status" class="flex flex-wrap gap-x-6 border-b border-slate-200 px-5">
                @foreach ($tabs as $key => $label)
                    <a href="{{ route('jobs.page', ($key ? [$key => 1] : []) + request()->only('search', 'employee_id')) }}"
                       @if ($scope === $key) aria-current="page" @endif
                       class="border-b-2 py-4 font-semibold {{ $scope === $key ? 'border-blue-600 text-blue-700' : 'border-transparent text-slate-500 hover:text-blue-700' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </nav>
            <form action="{{ route('jobs.page') }}" method="GET" class="flex flex-wrap items-center gap-3 p-5">
                @if ($scope)
                    <input type="hidden" name="{{ $scope }}" value="1">
                @endif
                <label class="relative min-w-44 flex-1">
                    <svg aria-hidden="true" class="absolute top-3 left-3 size-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/>
                    </svg>
                    <input type="search" name="search" aria-label="Search by job ID or title" placeholder="Search by job ID or title"
                           value="{{ request('search') }}" class="h-10 w-full rounded-lg border border-slate-300 pr-3 pl-9">
                </label>
                <select name="employee_id" aria-label="Filter by employee" class="h-10 max-w-52 rounded-lg border border-slate-300 px-3">
                    <option value="">All employees</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" @selected(request('employee_id') == $employee->id)>{{ $employee->name }}</option>
                    @endforeach
                </select>
                <button class="h-10 rounded-lg bg-slate-800 px-4 font-medium text-white hover:bg-slate-700">Filter</button>
                @if (request()->filled('search') || request()->filled('employee_id'))
                    <a class="text-blue-700 hover:underline" href="{{ route('jobs.page', $scope ? [$scope => 1] : []) }}">Clear</a>
                @endif
            </form>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm" aria-label="Jobs">
                    <thead class="border-y border-slate-200 bg-slate-50 text-xs tracking-wide text-slate-600 uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3">Job</th>
                            <th scope="col" class="px-4 py-3">Customer</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Priority</th>
                            <th scope="col" class="px-4 py-3">Employee</th>
                            <th scope="col" class="px-4 py-3">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($jobs as $job)
                            <tr class="hover:bg-slate-50">
                                <th scope="row" class="min-w-44 px-4 py-4 font-semibold wrap-anywhere text-slate-900">
                                    {{ $job->title }}
                                    <span class="mt-1 block font-mono text-xs font-normal text-slate-500">{{ $job->job_id }}</span>
                                </th>
                                <td class="min-w-32 px-4 py-4 wrap-anywhere">{{ $job->customer?->name ?? 'Unknown customer' }}</td>
                                <x-job-badges :status="$job->jobStatus?->title ?? 'Pending'" :priority="$job->priority" />
                                <td class="px-4 py-4">
                                    @if ($employees->isNotEmpty())
                                        <form method="POST" action="{{ route('jobs.assign', $job) }}" class="flex w-56 gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <select name="employee_id" aria-label="Employee for {{ $job->job_id }}" class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-2 py-2">
                                                <option value="">Unassigned</option>
                                                @foreach ($employees as $employee)
                                                    <option value="{{ $employee->id }}" @selected($job->employee_id == $employee->id)>{{ $employee->name }}</option>
                                                @endforeach
                                            </select>
                                            <button class="rounded-lg bg-blue-50 px-3 font-semibold text-blue-700 hover:bg-blue-100">Save</button>
                                        </form>
                                    @else
                                        <p>No employees available</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <a href="{{ route('jobs.edit', $job) }}" class="font-medium text-blue-700 hover:underline">Edit<span class="sr-only"> {{ $job->job_id }}</span></a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-14 text-center text-slate-500">No jobs found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
        {{ $jobs->onEachSide(1)->links() }}
    </div>
</x-layout>
