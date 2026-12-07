<x-layout title="Jobs" :sidebar-links="config('sidebars.employee')">
    <section class="space-y-6">
        <header>
            <h1 class="text-2xl font-semibold text-gray-900">Jobs</h1>
            <p class="text-sm text-gray-500">Manage your assigned jobs and find available jobs.</p>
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

        <nav aria-label="Job sections" class="flex flex-wrap items-center gap-6 border-b border-gray-200">
            <a href="{{ route('employee.jobs.index', ['tab' => 'assigned', 'priority' => $priorityFilter]) }}"
               class="border-b-2 px-1 py-3 text-sm font-medium {{ $activeTab === 'assigned' ? 'border-blue-600 text-blue-700' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Your jobs
            </a>
            <a href="{{ route('employee.jobs.index', ['tab' => 'available', 'priority' => $priorityFilter]) }}"
               class="border-b-2 px-1 py-3 text-sm font-medium {{ $activeTab === 'available' ? 'border-blue-600 text-blue-700' : 'border-transparent text-gray-500 hover:text-gray-700' }}">
                Available jobs
            </a>
        </nav>

        <div class="flex flex-wrap items-center gap-2">
            @if ($activeTab === 'assigned')
                <a href="{{ route('employee.jobs.index', ['tab' => 'assigned', 'priority' => $priorityFilter]) }}"
                   class="rounded-lg px-4 py-2 text-sm {{ ! $showingCompleted ? 'bg-blue-600 text-white' : 'bg-white text-gray-700' }}">
                    All assigned
                </a>
                <a href="{{ route('employee.jobs.index', ['tab' => 'assigned', 'completed' => 1, 'priority' => $priorityFilter]) }}"
                   class="rounded-lg px-4 py-2 text-sm {{ $showingCompleted ? 'bg-blue-600 text-white' : 'bg-white text-gray-700' }}">
                    Completed ({{ $completedJobs }})
                </a>
            @endif

            <form method="GET" action="{{ route('employee.jobs.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="tab" value="{{ $activeTab }}">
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
        </div>

        @if ($activeTab === 'assigned')
            <section class="overflow-hidden rounded-xl bg-white shadow-sm">
                <h2 class="p-4 font-semibold">{{ $showingCompleted ? 'Completed jobs' : 'Your jobs' }}</h2>

                @forelse ($assignedJobs as $job)
                    <article class="flex flex-wrap items-center gap-3 p-4">
                        <div class="min-w-0 flex-1">
                            <p class="font-medium text-gray-900">{{ $job->title }}</p>
                            <p class="text-sm text-gray-500">
                                {{ $job->job_id }} · {{ $job->customer?->name ?? 'Unknown customer' }}
                            </p>
                        </div>

                        <div class="flex flex-1 flex-wrap items-center justify-center gap-2 text-center text-sm text-gray-600">
                            <span class="rounded-full bg-blue-50 px-3 py-1 font-medium capitalize text-blue-700">
                                {{ $job->jobStatus?->title ?? 'Pending' }}
                            </span>
                            <span class="capitalize">{{ $job->priority }} priority</span>
                        </div>

                        <a href="{{ route('employee.jobs.show', $job) }}"
                           class="rounded-lg bg-blue-600 px-3 py-2 text-sm font-medium text-white hover:bg-blue-700">
                            Edit
                        </a>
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
        @else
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

                        <span class="rounded-full bg-amber-50 px-3 py-1 text-sm font-medium capitalize text-amber-700">
                            {{ $job->priority }} priority
                        </span>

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
        @endif
    </section>
</x-layout>
