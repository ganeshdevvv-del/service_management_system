<x-layout title="Employee Dashboard" :sidebar-links="config('sidebars.employee')">
    <section class="space-y-6">
        <header>
            <h1 class="text-2xl font-semibold text-gray-900">Employee Dashboard</h1>
            <p class="text-sm text-gray-500">View your job summary and open the jobs section to manage jobs.</p>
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

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ([
                ['title' => 'Assigned Jobs', 'count' => $totalJobs, 'info' => 'Jobs assigned to you'],
                ['title' => 'Pending Jobs', 'count' => $pendingJobs, 'info' => 'Awaiting completion'],
                ['title' => 'Available Jobs', 'count' => $availableJobsCount, 'info' => 'Ready to claim'],
            ] as $stat)
                <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">{{ $stat['title'] }}</p>
                    <p class="mt-2 text-2xl font-semibold text-gray-900">{{ $stat['count'] }}</p>
                    <p class="mt-1 text-sm text-gray-500">{{ $stat['info'] }}</p>
                </article>
            @endforeach
        </div>

        <section class="overflow-hidden rounded-xl bg-white p-4 shadow-sm sm:p-5">
            <h2 class="font-semibold text-gray-900">Recently completed jobs</h2>

            @forelse ($recentCompletedJobs as $job)
                <article class="flex flex-wrap items-center justify-between gap-3 py-4">
                    <div>
                        <p class="font-medium text-gray-900">{{ $job->title }}</p>
                        <p class="text-sm text-gray-500">
                            {{ $job->job_id }} · {{ $job->customer?->name ?? 'Unknown customer' }}
                        </p>
                    </div>
                    <span class="rounded-full bg-amber-50 px-3 py-1 text-sm font-medium capitalize text-amber-700">
                        {{ $job->priority }} priority
                    </span>
                </article>
            @empty
                <p class="py-4 text-sm text-gray-500">No completed jobs yet.</p>
            @endforelse
        </section>
    </section>
</x-layout>
