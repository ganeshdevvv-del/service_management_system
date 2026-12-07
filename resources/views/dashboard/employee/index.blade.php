<x-layout title="Employee Dashboard" :sidebar-links="config('sidebars.employee')">
    <section class="space-y-6">
        <header>
            <h1 class="text-2xl font-semibold text-gray-900">Employee Dashboard</h1>
            <p class="text-sm text-gray-500">Here are the jobs assigned to you.</p>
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

        <div class="flex gap-3">
            <article class="min-w-0 flex-1 rounded-xl bg-white p-3 shadow-sm sm:p-5">
                <p class="truncate text-xs text-gray-500 sm:text-sm">Assigned jobs</p>
                <p class="mt-1 text-xl font-semibold sm:text-2xl">{{ $totalJobs }}</p>
            </article>
            <article class="min-w-0 flex-1 rounded-xl bg-white p-3 shadow-sm sm:p-5">
                <p class="truncate text-xs text-gray-500 sm:text-sm">Pending jobs</p>
                <p class="mt-1 text-xl font-semibold sm:text-2xl">{{ $pendingJobs }}</p>
            </article>
            <article class="min-w-0 flex-1 rounded-xl bg-white p-3 shadow-sm sm:p-5">
                <p class="truncate text-xs text-gray-500 sm:text-sm">Completed jobs</p>
                <p class="mt-1 text-xl font-semibold sm:text-2xl">{{ $completedJobs }}</p>
            </article>
        </div>

        <nav aria-label="Job filters" class="flex flex-wrap items-center gap-2">
            <a href="{{ route('employee.dashboard', ['priority' => $priorityFilter]) }}"
               class="rounded-lg px-4 py-2 text-sm {{ $showingCompleted ? 'bg-white text-gray-700' : 'bg-blue-600 text-white' }}">
                All jobs
            </a>
            <a href="{{ route('employee.dashboard', ['completed' => 1, 'priority' => $priorityFilter]) }}"
               class="rounded-lg px-4 py-2 text-sm {{ $showingCompleted ? 'bg-blue-600 text-white' : 'bg-white text-gray-700' }}">
                Completed ({{ $completedJobs }})
            </a>

            <form method="GET" action="{{ route('employee.dashboard') }}" class="flex items-center gap-2">
                @if ($showingCompleted)
                    <input type="hidden" name="completed" value="1">
                @endif

                <label for="priority" class="sr-only">Filter by priority</label>
                <select id="priority" name="priority" class="rounded-lg border px-3 py-2">
                    <option value="">All priorities</option>
                    <option value="low" @selected($priorityFilter === 'low')>Low</option>
                    <option value="medium" @selected($priorityFilter === 'medium')>Medium</option>
                    <option value="high" @selected($priorityFilter === 'high')>High</option>
                </select>
                <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">
                    Filter
                </button>
            </form>
        </nav>

        <section class="overflow-hidden rounded-xl bg-white shadow-sm">
            <h2 class="p-4 font-semibold">
                {{ $showingCompleted ? 'Completed jobs' : 'Your jobs' }}
            </h2>

            @forelse ($assignedJobs as $job)
                <article class="flex flex-wrap items-center justify-between gap-3 p-4">
                    <div>
                        <a href="{{ route('employee.jobs.show', $job) }}" class="font-medium text-blue-700 hover:underline">
                            {{ $job->title }}
                        </a>
                        <p class="text-sm text-gray-500">
                            {{ $job->job_id }} · {{ $job->customer?->name ?? 'Unknown customer' }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-sm text-gray-600">
                        <span class="rounded-full bg-blue-50 px-3 py-1 font-medium capitalize text-blue-700">
                            {{ $job->jobStatus?->title ?? 'Pending' }}
                        </span>
                        <span class="capitalize">{{ $job->priority }} priority</span>
                    </div>
                </article>
            @empty
                <p class="p-6 text-center text-sm text-gray-500">
                    @if ($priorityFilter)
                        No {{ $priorityFilter }} priority jobs found.
                    @elseif ($showingCompleted)
                        You have no completed jobs.
                    @else
                        You have no assigned jobs yet.
                    @endif
                </p>
            @endforelse
        </section>

        @unless ($showingCompleted)
            <section class="overflow-hidden rounded-xl bg-white shadow-sm">
                <h2 class="p-4 font-semibold">Available jobs</h2>

                @forelse ($availableJobs as $job)
                    <article class="flex flex-wrap items-center justify-between gap-3 p-4">
                        <div>
                            <p class="font-medium">{{ $job->title }}</p>
                            <p class="text-sm text-gray-500">
                                {{ $job->job_id }} · {{ $job->customer?->name ?? 'Unknown customer' }}
                            </p>
                        </div>

                        <form method="POST" action="{{ route('employee.jobs.claim', $job) }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-sm text-white hover:bg-blue-700">
                                Claim job
                            </button>
                        </form>
                    </article>
                @empty
                    <p class="p-6 text-center text-sm text-gray-500">No jobs are currently available.</p>
                @endforelse
            </section>
        @endunless
    </section>
</x-layout>
