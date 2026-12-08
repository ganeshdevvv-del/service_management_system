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
                <p class="truncate text-xs text-gray-500 sm:text-sm">Available jobs</p>
                <p class="mt-1 text-xl font-semibold sm:text-2xl">{{ $availableJobsCount }}</p>
            </article>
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
