
<x-layout title="New Ticket Request" :sidebar-links="config('sidebars.customer')">
    <div class="max-w-3xl mx-auto space-y-6">
        <div>
            <a href="{{ route('customer.tickets.index') }}" class="text-blue-600">Back to My Tickets</a>
            <h2 class="text-2xl font-semibold mt-2">New Ticket Request</h2>
            <p class="text-sm text-gray-500">Describe your issue.</p>
        </div>
        <form method="POST" action="{{ route('customer.tickets.store') }}" 
              class="bg-white border rounded-lg p-6 space-y-4">
            @csrf
            <div>
                <label for="subject">Subject</label>
                <input type="text" id="subject" name="subject" value="{{ old('subject') }}" 
                required maxlength="255" 
                placeholder="Enter subject" 
                class="mt-1 w-full border rounded-lg p-2">
                @error('subject')
                    <p class="text-red-600 text-sm">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="priority">Priority</label>
                <select id="priority" name="priority" required class="mt-1 w-full border rounded-lg p-2">
                    @foreach (\App\Models\Ticket::PRIORITIES as $priority)
                        <option value="{{ $priority }}" {{ old('priority', 'medium') == $priority ? 'selected' : '' }}>
                            {{ ucfirst($priority) }}
                        </option>
                    @endforeach
                </select>
                @error('priority')
                    <p class="text-red-600 text-sm">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="job_id">Related Service Job (Optional)</label>
                <select id="job_id" name="job_id" class="mt-1 w-full border rounded-lg p-2">
                    <option value="">General Inquiry (No specific job)</option>
                    @foreach ($customerJobs as $job)
                        <option value="{{ $job->id }}" {{ old('job_id', $selectedJobId) == $job->id ? 'selected' : '' }}>
                            {{ $job->job_id }} - {{ $job->title }}
                        </option>
                    @endforeach
                </select>
                @error('job_id')
                    <p class="text-red-600 text-sm">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="5" required 
                placeholder="Describe your issue in detail" 
                class="mt-1 w-full border rounded-lg p-2">{{ old('description') }}</textarea>
                @error('description')
                    <p class="text-red-600 text-sm">{{ $message }}</p>
                @enderror
            </div>
            <div class="flex gap-3 border-t pt-4">
                <a href="{{ route('customer.tickets.index') }}" 
                class="border rounded-lg px-4 py-2">Cancel</a>
                <button type="submit" class="bg-blue-600 text-white rounded-lg px-4 py-2">Submit Ticket</button>
            </div>
        </form>
    </div>
</x-layout>
