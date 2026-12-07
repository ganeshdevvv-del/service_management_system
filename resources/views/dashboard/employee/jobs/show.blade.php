<x-layout title="Assigned Job" :sidebar-links="config('sidebars.employee')">

    <section class="mx-auto max-w-3xl space-y-6">

        <div>
            <a href="{{ route('employee.dashboard') }}" class="text-sm text-blue-700">
                ← Back to dashboard
            </a>

            <h2 class="mt-2 text-2xl font-semibold">{{ $job->title }}</h2>
            <p class="text-sm text-gray-500">{{ $job->job_id }}</p>
            <span class="text-sm text-gray-600">
                {{ $job->jobStatus?->title ?? 'Pending' }}
            </span>
        </div>

        @if (session('success'))
            <p class="rounded bg-green-50 p-3 text-green-700">
                {{ session('success') }}
            </p>
        @endif

        @if ($errors->any())
            <p class="rounded bg-red-50 p-3 text-red-700">
                {{ $errors->first() }}
            </p>
        @endif

        <div class="space-y-5 rounded-xl border bg-white p-6">

            <div>
                <p class="text-sm text-gray-500">Customer</p>
                <p>{{ $job->customer?->name ?? 'Unknown customer' }}</p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Priority</p>
                <p class="capitalize">{{ $job->priority }}</p>
            </div>

            <div>
                <p class="text-sm text-gray-500">Description</p>
                <p>{{ $job->description ?: 'No description provided.' }}</p>
            </div>

            <form method="POST" action="{{ route('employee.jobs.unassign', $job) }}">
                @csrf
                @method('DELETE')

                <button class="rounded border px-3 py-2 text-sm">
                    Remove from my jobs
                </button>
            </form>

            @if ($statuses->isNotEmpty())

                <form method="POST" action="{{ route('employee.jobs.status', $job) }}">
                    @csrf
                    @method('PATCH')

                    <label for="status" class="block text-sm font-medium">
                        Update status
                    </label>

                    <select name="status" id="status" class="mt-2 rounded border p-2">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->id }}"
                                @selected($job->status == $status->id)>
                                {{ $status->title }}
                            </option>
                        @endforeach
                    </select>

                    <button class="ml-2 rounded bg-blue-600 px-4 py-2 text-white">
                        Save
                    </button>
                </form>

            @endif

        </div>

    </section>

</x-layout>