<div class="grid gap-4 sm:grid-cols-2">

    <div>
        <label>Job ID</label>
        <input type="text" name="job_id" value="{{ old('job_id', $job?->job_id ?? $jobId) }}"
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
                @selected((string) old('customer_id', $job?->customer_id) === (string) $customer->id)>
                {{ $customer->name }}
            </option>
            @endforeach
        </select>
        @error('customer_id') <p class="text-red-500">{{ $message }}</p> @enderror
    </div>
</div>

<div class="grid gap-4 sm:grid-cols-2">
    <label class="block text-sm font-medium">Start date
        <input type="date" name="start_date" value="{{ old('start_date', $job?->start_date?->toDateString()) }}" class="mt-1 w-full rounded-lg border p-2">
        @error('start_date') <span class="text-red-600">{{ $message }}</span> @enderror
    </label>
    <label class="block text-sm font-medium">Expected completion
        <input type="date" name="expected_completion_date" value="{{ old('expected_completion_date', $job?->expected_completion_date?->toDateString()) }}" class="mt-1 w-full rounded-lg border p-2">
        @error('expected_completion_date') <span class="text-red-600">{{ $message }}</span> @enderror
    </label>
</div>

<div>
    <label>Job Title</label>
    <input type="text" name="title" value="{{ old('title', $job?->title) }}"
        required maxlength="255"
        class="mt-1 w-full rounded-lg border p-2">
    @error('title') <p class="text-red-500">{{ $message }}</p> @enderror
</div>

<div>
    <label>Description</label>
    <textarea name="description" rows="4"
        class="mt-1 w-full rounded-lg border p-2">{{ old('description', $job?->description) }}</textarea>
    @error('description') <p class="text-red-500">{{ $message }}</p> @enderror
</div>

<div class="grid gap-4 sm:grid-cols-2">

    <div>
        <label>Priority</label>
        <select name="priority" required class="mt-1 w-full rounded-lg border p-2">
            <option value="low" @selected(old('priority', $job?->priority ?? 'medium') === 'low')>Low</option>
            <option value="medium" @selected(old('priority', $job?->priority ?? 'medium') === 'medium')>Medium</option>
            <option value="high" @selected(old('priority', $job?->priority ?? 'medium') === 'high')>High</option>
        </select>
        @error('priority') <p class="text-red-500">{{ $message }}</p> @enderror
    </div>

    <div>
        <label>Status</label>
        <select name="status" class="mt-1 w-full rounded-lg border p-2">
            <option value="">New</option>
            @foreach ($statuses as $status)
            <option value="{{ $status->id }}"
                @selected((string) old('status', $job?->status) === (string) $status->id)>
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
        <option value="{{ $employee->id }}" @selected((string) old('employee_id', $job?->employee_id) === (string) $employee->id)>{{ $employee->name }}</option>
        @endforeach
    </select>
    @error('employee_id') <p class="text-red-500">{{ $message }}</p> @enderror
</div>

<div>
    <label class="block text-sm font-medium">Internal notes
        <textarea name="internal_notes" rows="3" class="mt-1 w-full rounded-lg border p-2">{{ old('internal_notes', $job?->internal_notes) }}</textarea>
        @error('internal_notes') <span class="text-red-600">{{ $message }}</span> @enderror
    </label>
</div>
