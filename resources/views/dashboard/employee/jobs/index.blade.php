
<x-layout title="Jobs" :sidebar-links="config('sidebars.employee')">

    <div class="space-y-6">

        <div>
            <h1 class="text-2xl font-semibold">Jobs</h1>
            <p class="text-sm text-gray-500">Manage your assigned and available jobs.</p>
        </div>

        @if (session('success'))
            <p class="rounded-lg bg-green-50 p-3 text-green-800">
                {{ session('success') }}
            </p>
        @endif

        @if ($errors->any())
            <p class="rounded-lg bg-red-50 p-3 text-red-700">
                {{ $errors->first() }}
            </p>
        @endif

        {{-- Tabs --}}
        <div class="flex gap-6">
            <a href="{{ route('employee.jobs.index', ['tab' => 'assigned']) }}"
               class="border-b-2 px-2 py-3 {{ $activeTab === 'assigned' ? 'border-blue-600 font-semibold text-blue-700' : 'border-transparent text-gray-500' }}">
                Your Jobs
            </a>

            <a href="{{ route('employee.jobs.index', ['tab' => 'available']) }}"
               class="border-b-2 px-2 py-3 {{ $activeTab === 'available' ? 'border-blue-600 font-semibold text-blue-700' : 'border-transparent text-gray-500' }}">
                Available Jobs
            </a>
        </div>

        {{-- Filters --}}
        <div class="flex flex-wrap items-center gap-3">

            @if ($activeTab === 'assigned')
                <a href="{{ route('employee.jobs.index', ['tab' => 'assigned']) }}"
                   class="rounded-lg px-4 py-2 {{ ! $showingCompleted ? 'bg-blue-600 text-white' : 'bg-gray-100' }}">
                    All Assigned
                </a>

                <a href="{{ route('employee.jobs.index', ['tab' => 'assigned', 'completed' => 1]) }}"
                   class="rounded-lg px-4 py-2 {{ $showingCompleted ? 'bg-blue-600 text-white' : 'bg-gray-100' }}">
                    Completed ({{ $completedJobs }})
                </a>
            @endif

            <form method="GET" action="{{ route('employee.jobs.index') }}" class="flex gap-2">
                <input type="hidden" name="tab" value="{{ $activeTab }}">

                <select name="priority" class="rounded-lg border px-3 py-2">
                    <option value="">All Priorities</option>
                    <option value="low" @selected($priorityFilter === 'low')>Low</option>
                    <option value="medium" @selected($priorityFilter === 'medium')>Medium</option>
                    <option value="high" @selected($priorityFilter === 'high')>High</option>
                </select>

                <button class="rounded-lg bg-blue-600 px-4 py-2 text-white">
                    Filter
                </button>
            </form>

        </div>

        {{-- Assigned Jobs --}}
        @if ($activeTab === 'assigned')

            <div class="rounded-xl bg-white shadow-sm">

                <h2 class="p-4 font-semibold">
                    {{ $showingCompleted ? 'Completed Jobs' : 'Your Jobs' }}
                </h2>

                @forelse ($assignedJobs as $job)

                    <div class="flex flex-wrap items-center justify-between gap-4 p-4">

                        <div>
                            <h3 class="font-medium">{{ $job->title }}</h3>
                            <p class="text-sm text-gray-500">
                                {{ $job->job_id }} · {{ $job->customer?->name ?? 'Unknown customer' }}
                            </p>
                        </div>

                        <div class="flex gap-3 text-sm">
                            <span class="rounded-full bg-blue-50 px-3 py-1 text-blue-700">
                                {{ $job->jobStatus?->title ?? 'Pending' }}
                            </span>

                            <span>{{ ucfirst($job->priority) }} Priority</span>
                        </div>

                        <a href="{{ route('employee.jobs.show', $job) }}"
                           class="rounded-lg bg-blue-600 px-4 py-2 text-white">
                            Edit
                        </a>

                    </div>

                @empty
                    <p class="p-6 text-center text-gray-500">
                        No assigned jobs found.
                    </p>
                @endforelse

            </div>

        {{-- Available Jobs --}}
        @else

            <div class="rounded-xl bg-white shadow-sm">

                <h2 class="p-4 font-semibold">Available Jobs</h2>

                @forelse ($availableJobs as $job)

                    <div class="flex flex-wrap items-center justify-between gap-4 p-4">

                        <div>
                            <h3 class="font-medium">{{ $job->title }}</h3>
                            <p class="text-sm text-gray-500">
                                {{ $job->job_id }} · {{ $job->customer?->name ?? 'Unknown customer' }}
                            </p>
                        </div>

                        <span class="rounded-full bg-amber-50 px-3 py-1 text-amber-700">
                            {{ ucfirst($job->priority) }} Priority
                        </span>

                        <form method="POST" action="{{ route('employee.jobs.claim', $job) }}">
                            @csrf

                            <button class="rounded-lg bg-blue-600 px-4 py-2 text-white">
                                Claim Job
                            </button>
                        </form>

                    </div>

                @empty
                    <p class="p-6 text-center text-gray-500">
                        No available jobs found.
                    </p>
                @endforelse

            </div>

        @endif

    </div>

</x-layout>
