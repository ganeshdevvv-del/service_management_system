<x-layout title="Jobs" :sidebar-links="config('sidebars.employee')">
    <div class="mx-auto max-w-6xl space-y-5">
        <div>
            <h1 class="text-2xl font-semibold">My work</h1>
            <p class="text-sm text-gray-500">Manage your assigned and available jobs.</p>
        </div>

        @if (session('success'))
            <p class="bg-green-50 text-green-700 p-3 rounded-lg">{{ session('success') }}</p>
        @endif

        @if ($errors->any())
            <p class="bg-red-50 text-red-700 p-3 rounded-lg">{{ $errors->first() }}</p>
        @endif

        <div class="flex flex-wrap gap-4 border-b border-slate-200 text-sm font-semibold">
            <a href="{{ route('employee.jobs.index', ['tab' => 'assigned', 'priority' => $priorityFilter]) }}"
               class="p-3 border-b-2 {{ $activeTab == 'assigned' ? 'border-blue-600 text-blue-600' : 'border-transparent' }}">Your Jobs</a>

            <a href="{{ route('employee.jobs.index', ['tab' => 'available', 'priority' => $priorityFilter]) }}"
               class="p-3 border-b-2 {{ $activeTab == 'available' ? 'border-blue-600 text-blue-600' : 'border-transparent' }}">Available Jobs</a>
        </div>

        @if ($activeTab == 'assigned')
            <div class="flex flex-wrap gap-3 text-sm font-medium">
                <a href="{{ route('employee.jobs.index', ['tab' => 'assigned', 'priority' => $priorityFilter]) }}"
                   class="rounded-lg px-4 py-2 {{ !$showingCompleted ? 'bg-blue-600 text-white' : 'bg-gray-100' }}">All Assigned</a>

                <a href="{{ route('employee.jobs.index', ['tab' => 'assigned', 'priority' => $priorityFilter, 'completed' => 1]) }}"
                   class="rounded-lg px-4 py-2 {{ $showingCompleted ? 'bg-blue-600 text-white' : 'bg-gray-100' }}">Completed ({{ $completedJobs }})</a>
            </div>
        @endif

        <form method="GET" action="{{ route('employee.jobs.index') }}" class="flex flex-wrap gap-2 text-sm">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            @if ($showingCompleted)
                <input type="hidden" name="completed" value="1">
            @endif
            <select name="priority" aria-label="Filter by priority" class="bg-white border border-slate-300 rounded-lg px-3 py-2">
                <option value="">All Priorities</option>
                <option value="low" {{ $priorityFilter == 'low' ? 'selected' : '' }}>Low</option>
                <option value="medium" {{ $priorityFilter == 'medium' ? 'selected' : '' }}>Medium</option>
                <option value="high" {{ $priorityFilter == 'high' ? 'selected' : '' }}>High</option>
            </select>
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg">Filter</button>
        </form>

        <section class="divide-y divide-slate-100 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <h2 class="flex items-center justify-between bg-slate-50 px-5 py-3 text-sm font-semibold">
                {{ $activeTab === 'available' ? 'Available Jobs' : ($showingCompleted ? 'Completed Jobs' : 'Your Jobs') }}
                <span class="rounded-full bg-slate-200 px-2.5 py-1 text-xs">{{ $jobs->total() }}</span>
            </h2>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm" aria-label="Jobs">
                    <thead class="border-y border-slate-200 bg-slate-50 text-xs tracking-wide text-slate-600 uppercase">
                        <tr>
                            <th scope="col" class="px-4 py-3">Job</th>
                            <th scope="col" class="px-4 py-3">Customer</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Priority</th>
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
                                <x-job-badges :status="$activeTab === 'available' ? 'Available' : ($job->jobStatus?->title ?? 'Pending')" :priority="$job->priority" />
                                <td class="px-4 py-4">
                                    @if ($activeTab === 'available')
                                        <form method="POST" action="{{ route('employee.jobs.claim', $job) }}">
                                            @csrf
                                            <button class="rounded-lg bg-blue-600 px-4 py-2 font-medium text-white hover:bg-blue-700">Claim Job</button>
                                        </form>
                                    @elseif (! $job->isClosed())
                                        <details class="min-w-36 open:w-64 open:rounded-xl open:bg-slate-50 open:p-4">
                                            <summary class="font-medium text-blue-700 hover:underline">Update job</summary>
                                            <form method="POST" action="{{ route('employee.jobs.status', $job) }}" class="mt-4 space-y-3">
                                                @csrf
                                                @method('PATCH')
                                                <div>
                                                    <label for="status-{{ $job->id }}" class="block text-sm font-medium mb-1">Update status</label>
                                                    <select id="status-{{ $job->id }}" name="status" class="w-full border rounded-lg px-3 py-2" required>
                                                        @foreach ($statuses as $status)
                                                            <option value="{{ $status->id }}" {{ $job->status == $status->id ? 'selected' : '' }}>
                                                                {{ $status->title }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div>
                                                    <label for="note-{{ $job->id }}" class="block text-sm font-medium mb-1">Work note</label>
                                                    <textarea id="note-{{ $job->id }}" name="note" rows="2"
                                                              maxlength="1000" class="w-full border rounded-lg px-3 py-2"
                                                              placeholder="Optional update note"></textarea>
                                                </div>
                                                <div class="flex gap-2">
                                                    <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg">Update Status</button>
                                                </div>
                                            </form>
                                            <form method="POST" action="{{ route('employee.jobs.unassign', $job) }}" class="mt-2">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-red-600 text-sm">Remove assignment</button>
                                            </form>
                                        </details>
                                    @else
                                        <span class="text-slate-500">Closed</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-14 text-center text-slate-500">{{ $activeTab === 'available' ? 'No available jobs found.' : 'No assigned jobs found.' }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{ $jobs->onEachSide(1)->links() }}
    </div>
</x-layout>
