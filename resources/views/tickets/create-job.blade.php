<x-layout title="Create Job from Ticket" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ route('tickets.show', $ticket) }}" class="text-sm text-blue-600 hover:underline">
                ← Back to ticket {{ $ticket->ticket_number }}
            </a>
            <h2 class="mt-2 text-2xl font-semibold text-gray-900">Create Job for Ticket</h2>
            <p class="text-sm text-gray-500">
                Creating a job for {{ $ticket->ticket_number }} ({{ $ticket->customer?->name ?? 'Customer' }}).
            </p>
        </div>

        <form method="POST" action="{{ route('tickets.store-job', $ticket) }}"
              class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            @csrf

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="job_id" class="block text-sm font-medium text-gray-700">Job ID</label>
                    <input type="text" id="job_id" name="job_id" value="{{ old('job_id', $jobId) }}"
                           required maxlength="150" readonly
                           class="mt-1 w-full rounded-lg border border-gray-300 bg-gray-50 px-3 py-2">
                    @error('job_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Customer</label>
                    <input type="text" value="{{ $ticket->customer?->name ?? 'Unknown customer' }}"
                           disabled
                           class="mt-1 w-full rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-gray-600">
                    @error('customer_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="title" class="block text-sm font-medium text-gray-700">Job Title</label>
                <input type="text" id="title" name="title" value="{{ old('title', $ticket->subject) }}"
                       required maxlength="255"
                       class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                @error('title')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                <textarea id="description" name="description" rows="4"
                          class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">{{ old('description', $ticket->description) }}</textarea>
                @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label for="priority" class="block text-sm font-medium text-gray-700">Priority</label>
                    <select id="priority" name="priority" required
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                        @foreach (\App\Models\Ticket::PRIORITIES as $priority)
                            <option value="{{ $priority }}" @selected(old('priority', $ticket->priority) === $priority)>
                                {{ ucfirst($priority) }}
                            </option>
                        @endforeach
                    </select>
                    @error('priority')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="employee_id" class="block text-sm font-medium text-gray-700">Assign Employee</label>
                    <select id="employee_id" name="employee_id"
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                        <option value="">Unassigned</option>
                        @foreach ($employees as $employee)
                            <option value="{{ $employee->id }}" @selected((string) old('employee_id') === (string) $employee->id)>
                                {{ $employee->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('employee_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700">Initial Status</label>
                    <select id="status" name="status"
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                        <option value="">Auto</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->id }}" @selected((string) old('status') === (string) $status->id)>
                                {{ $status->title }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 border-t pt-4">
                <a href="{{ route('tickets.show', $ticket) }}"
                   class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    Create Job
                </button>
            </div>
        </form>
    </section>
</x-layout>
