
<x-layout title="Create Job" :sidebar-links="$sidebarLinks">

    <div class="mx-auto max-w-3xl space-y-6">

        <div>
            <a href="{{ route('jobs.page') }}" class="text-blue-600">
            <i class="fa-solid fa-arrow-left" style="color: rgb(0, 163, 215);">Back to jobs</i>
            </a>
            <h2 class="mt-3 text-2xl font-semibold">Create Job</h2>
            <p class="text-sm text-gray-500">Enter job details below.</p>
        </div>

        <form action="{{ route('jobs.store-page') }}" method="POST"
              class="space-y-5 rounded-xl bg-white p-6 shadow-sm">
            @csrf
            <div class="grid gap-4 sm:grid-cols-2">

                <div>
                    <label>Job ID</label>
                    <input type="text" name="job_id" value="{{ old('job_id', $jobId) }}"
                           required maxlength="150" readonly
                           class="mt-1 w-full rounded-lg border p-2">
                    @error('job_id') <p class="text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label>Customer</label>
                    <select name="customer_id" required class="mt-1 w-full rounded-lg border p-2">
                        <option value="">Select Customer</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}"
                                {{ old('customer_id') == $customer->id ? 'selected' : '' }}>
                                {{ $customer->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('customer_id') <p class="text-red-500">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <label class="block text-sm font-medium">Start date
                    <input type="date" name="start_date" value="{{ old('start_date') }}" class="mt-1 w-full rounded-lg border p-2">
                    @error('start_date') <span class="text-red-600">{{ $message }}</span> @enderror
                </label>
                <label class="block text-sm font-medium">Expected completion
                    <input type="date" name="expected_completion_date" value="{{ old('expected_completion_date') }}" class="mt-1 w-full rounded-lg border p-2">
                    @error('expected_completion_date') <span class="text-red-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <div>
                <label>Job Title</label>
                <input type="text" name="title" value="{{ old('title') }}"
                       required maxlength="255"
                       class="mt-1 w-full rounded-lg border p-2">
                @error('title') <p class="text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label>Description</label>
                <textarea name="description" rows="4"
                          class="mt-1 w-full rounded-lg border p-2">{{ old('description') }}</textarea>
                @error('description') <p class="text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">


                <div>
                    <label>Priority</label>
                    <select name="priority" required class="mt-1 w-full rounded-lg border p-2">
                        <option value="low" {{ old('priority', 'medium') == 'low' ? 'selected' : '' }}>Low</option>
                        <option value="medium" {{ old('priority', 'medium') == 'medium' ? 'selected' : '' }}>Medium</option>
                        <option value="high" {{ old('priority', 'medium') == 'high' ? 'selected' : '' }}>High</option>
                    </select>
                    @error('priority') <p class="text-red-500">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label>Status</label>
                    <select name="status" class="mt-1 w-full rounded-lg border p-2">
                        <option value="">New</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->id }}"
                                {{ old('status') == $status->id ? 'selected' : '' }}>
                                {{ $status->title }}
                            </option>
                        @endforeach
                    </select>
                    @error('status') <p class="text-red-500">{{ $message }}</p> @enderror
                </div>

            </div>

            <div>
                <label for="employee_id" class="block text-sm font-medium">Assign employee</label>
                <select id="employee_id" name="employee_id" class="mt-1 w-full rounded-lg border p-2">
                    <option value="">Unassigned</option>
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" @selected((string) old('employee_id') === (string) $employee->id)>{{ $employee->name }}</option>
                    @endforeach
                </select>
                @error('employee_id') <p class="text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium">Internal notes
                    <textarea name="internal_notes" rows="3" class="mt-1 w-full rounded-lg border p-2">{{ old('internal_notes') }}</textarea>
                    @error('internal_notes') <span class="text-red-600">{{ $message }}</span> @enderror
                </label>
            </div>

            <div class="flex gap-3 border-t pt-4">
                <a href="{{ route('jobs.page') }}"
                   class="rounded-lg border px-4 py-2">
                    Cancel
                </a>

                <button type="submit"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-white">
                    Create Job
                </button>
            </div>
        </form>
    </div>

</x-layout>
