<x-layout title="Jobs" :sidebar-links="config('sidebars.employee')">
    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-semibold">Jobs</h1>
            <p class="text-sm text-gray-500">Manage your assigned and available jobs.</p>
        </div>

        @if (session('success'))
            <p class="bg-green-50 text-green-700 p-3 rounded-lg">{{ session('success') }}</p>
        @endif

        @if ($errors->any())
            <p class="bg-red-50 text-red-700 p-3 rounded-lg">{{ $errors->first() }}</p>
        @endif

        <div class="flex gap-4">
            <a href="{{ route('employee.jobs.index', ['tab' => 'assigned', 'priority' => $priorityFilter]) }}"
               class="p-3 border-b-2 {{ $activeTab == 'assigned' ? 'border-blue-600 text-blue-600' : 'border-transparent' }}">Your Jobs</a>

            <a href="{{ route('employee.jobs.index', ['tab' => 'available', 'priority' => $priorityFilter]) }}"
               class="p-3 border-b-2 {{ $activeTab == 'available' ? 'border-blue-600 text-blue-600' : 'border-transparent' }}">Available Jobs</a>
        </div>

        @if ($activeTab == 'assigned')
            <div class="flex gap-3">
                <a href="{{ route('employee.jobs.index', ['tab' => 'assigned', 'priority' => $priorityFilter]) }}"
                   class="rounded-lg px-4 py-2 {{ !$showingCompleted ? 'bg-blue-600 text-white' : 'bg-gray-100' }}">All Assigned</a>

                <a href="{{ route('employee.jobs.index', ['tab' => 'assigned', 'priority' => $priorityFilter, 'completed' => 1]) }}"
                   class="rounded-lg px-4 py-2 {{ $showingCompleted ? 'bg-blue-600 text-white' : 'bg-gray-100' }}">Completed ({{ $completedJobs }})</a>
            </div>
        @endif

        <form method="GET" action="{{ route('employee.jobs.index') }}" class="flex gap-2">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            @if ($showingCompleted)
                <input type="hidden" name="completed" value="1">
            @endif
            <select name="priority" class="border rounded-lg px-3 py-2">
                <option value="">All Priorities</option>
                <option value="low" {{ $priorityFilter == 'low' ? 'selected' : '' }}>Low</option>
                <option value="medium" {{ $priorityFilter == 'medium' ? 'selected' : '' }}>Medium</option>
                <option value="high" {{ $priorityFilter == 'high' ? 'selected' : '' }}>High</option>
            </select>
            <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg">Filter</button>
        </form>

        @if ($activeTab == 'assigned')
            <div class="bg-white rounded-xl shadow-sm">
                <h2 class="font-semibold p-4">{{ $showingCompleted ? 'Completed Jobs' : 'Your Jobs' }}</h2>
                @if ($jobs->count() > 0)
                    @foreach ($jobs as $job)
                        <div class="border-t p-4">
                            <h3 class="font-medium">{{ $job->title }}</h3>
                            <p class="text-sm text-gray-500">{{ $job->job_id }} - {{ $job->customer ? $job->customer->name : 'Unknown customer' }}</p>
                            <p class="text-sm mt-2">Status: {{ $job->jobStatus ? $job->jobStatus->title : 'Pending' }}</p>
                            <p class="text-sm">Priority: {{ ucfirst($job->priority) }}</p>
                            @unless ($job->isClosed())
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
                            @endunless
                        </div>
                    @endforeach
                @else
                    <p class="p-6 text-center text-gray-500">No assigned jobs found.</p>
                @endif
            </div>
        @else
            <div class="bg-white rounded-xl shadow-sm">
                <h2 class="font-semibold p-4">Available Jobs</h2>
                @if ($jobs->count() > 0)
                    @foreach ($jobs as $job)
                        <div class="border-t p-4">
                            <h3 class="font-medium">{{ $job->title }}</h3>
                            <p class="text-sm text-gray-500">{{ $job->job_id }} - {{ $job->customer ? $job->customer->name : 'Unknown customer' }}</p>
                            <p class="text-sm mt-2">Priority: {{ ucfirst($job->priority) }}</p>
                            <form method="POST" action="{{ route('employee.jobs.claim', $job) }}" class="mt-3">
                                @csrf
                                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg">Claim Job</button>
                            </form>
                        </div>
                    @endforeach
                @else
                    <p class="p-6 text-center text-gray-500">No available jobs found.</p>
                @endif
            </div>
        @endif

        {{ $jobs->onEachSide(1)->links() }}
    </div>
</x-layout>
