<x-layout title="Employee Dashboard" :sidebar-links="config('sidebars.employee')">
    <section class="space-y-6">
        <header>
            <h2 class="text-2xl font-semibold text-gray-900">Employee Dashboard</h2>
            <p class="mt-1 text-sm text-gray-500">Here are the jobs assigned to you.</p>
        </header>

        @if (session('success'))
            <p role="status" class="rounded-lg bg-green-50 p-3 text-green-800">{{ session('success') }}</p>
        @endif

        @if ($errors->any())
            <p role="alert" class="rounded-lg bg-red-50 p-3 text-red-700">{{ $errors->first() }}</p>
        @endif

        <div class="grid gap-4 sm:grid-cols-2">
            <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Assigned jobs</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900">{{ number_format($totalJobs) }}</p>
            </article>
            <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Pending jobs</p>
                <p class="mt-1 text-2xl font-semibold text-gray-900">{{ number_format($pendingJobs) }}</p>
            </article>
        </div>

        <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <h3 class="border-b border-gray-200 p-4 font-semibold text-gray-900">Your jobs</h3>

            @forelse ($assignedJobs as $job)
                <article class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 p-4 last:border-0">
                    <div>
                        <p class="font-medium text-gray-900">{{ $job->title }}</p>
                        <p class="text-sm text-gray-500">{{ $job->job_id }} · {{ $job->customer?->name ?? 'Unknown customer' }}</p>
                    </div>
                    <div class="text-sm text-gray-600">
                        <span class="capitalize">{{ $job->jobStatus?->title ?? 'Pending' }}</span>
                        <span class="mx-1">·</span>
                        <span class="capitalize">{{ $job->priority }} priority</span>
                    </div>
                    @if ($statuses->isNotEmpty())
                        <form method="POST" action="{{ route('employee.jobs.status', $job) }}" class="flex items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <label class="sr-only" for="status-{{ $job->id }}">Update status for {{ $job->job_id }}</label>
                            <select id="status-{{ $job->id }}" name="status" class="rounded-lg border border-gray-300 px-2 py-2 text-sm">
                                @foreach ($statuses as $status)
                                    <option value="{{ $status->id }}" @selected($job->status === $status->id)>
                                        {{ $status->title }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" class="rounded-lg bg-blue-600 px-3 py-2 text-sm text-white hover:bg-blue-700">
                                Save
                            </button>
                        </form>
                    @endif
                </article>
            @empty
                <p class="p-6 text-center text-sm text-gray-500">You have no assigned jobs yet.</p>
            @endforelse

        </section>
    </section>
</x-layout>
