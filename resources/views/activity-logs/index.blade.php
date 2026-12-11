<x-layout title="Activity Log" :sidebar-links="config('sidebars.admin')">
    <section class="space-y-6">
        <header>
            <h1 class="text-2xl font-semibold text-gray-900">Activity Log</h1>
            <p class="text-sm text-gray-500">Actions performed across the system.</p>
        </header>

        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white">
            @forelse ($activityLogs as $activityLog)
                <article class="flex flex-wrap justify-between gap-2 border-b border-gray-100 p-4 last:border-b-0">
                    <div>
                        <p class="font-medium text-gray-900">{{ $activityLog->action }}</p>
                        <p class="text-sm text-gray-500">{{ $activityLog->user?->name ?? 'System' }}</p>
                    </div>

                    <time class="text-sm text-gray-500" datetime="{{ $activityLog->created_at->toIso8601String() }}">
                        {{ $activityLog->created_at->format('M j, Y · g:i A') }}
                        <span class="text-gray-400">({{ $activityLog->created_at->diffForHumans() }})</span>
                    </time>
                </article>
            @empty
                <p class="p-8 text-center text-sm text-gray-500">No activity recorded yet.</p>
            @endforelse
        </div>

        {{ $activityLogs->links() }}
    </section>
</x-layout>
