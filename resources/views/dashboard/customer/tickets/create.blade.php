<x-layout title="New Ticket Request" :sidebar-links="config('sidebars.customer')">
    <section class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ route('customer.tickets.index') }}" class="text-sm text-blue-600 hover:underline">
                ← Back to my tickets
            </a>
            <h2 class="mt-2 text-2xl font-semibold text-gray-900">New Ticket Request</h2>
            <p class="text-sm text-gray-500">Describe your issue or service request and our team will assist you.</p>
        </div>

        <form method="POST" action="{{ route('customer.tickets.store') }}"
              class="space-y-5 rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            @csrf

            <div>
                <label for="subject" class="block text-sm font-medium text-gray-700">Subject</label>
                <input type="text" id="subject" name="subject" value="{{ old('subject') }}"
                       required maxlength="255"
                       placeholder="Brief summary of your request"
                       class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                @error('subject')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="priority" class="block text-sm font-medium text-gray-700">Priority</label>
                    <select id="priority" name="priority" required
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                        @foreach (\App\Models\Ticket::PRIORITIES as $priority)
                            <option value="{{ $priority }}" @selected(old('priority', 'medium') === $priority)>
                                {{ ucfirst($priority) }}
                            </option>
                        @endforeach
                    </select>
                    @error('priority')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="job_id" class="block text-sm font-medium text-gray-700">Related Service Job (Optional)</label>
                    <select id="job_id" name="job_id"
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">
                        <option value="">General Inquiry (No specific job)</option>
                        @foreach ($customerJobs as $job)
                            <option value="{{ $job->id }}" @selected((string) old('job_id', $selectedJobId) === (string) $job->id)>
                                {{ $job->job_id }} — {{ $job->title }}
                            </option>
                        @endforeach
                    </select>
                    @error('job_id')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
                <textarea id="description" name="description" rows="5" required
                          placeholder="Provide full details about what you need help with..."
                          class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2">{{ old('description') }}</textarea>
                @error('description')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-3 border-t pt-4">
                <a href="{{ route('customer.tickets.index') }}"
                   class="rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>
                <button type="submit"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                    Submit Ticket
                </button>
            </div>
        </form>
    </section>
</x-layout>
