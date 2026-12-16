
<x-layout title="Activity Log" :sidebar-links="config('sidebars.admin')">
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-semibold">Activity Log</h1>
            <p class="text-sm text-gray-500">
                Actions performed across the system.
            </p>
        </div>

        <div class="bg-white border rounded-xl">
            @if ($activityLogs->count() > 0)
                @foreach ($activityLogs as $log)
                    <div class="flex justify-between p-4 border-b">
                        <div>
                            <p class="font-medium">
                                {{ $log->action }}
                            </p>
                            <p class="text-sm text-gray-500">
                                {{ $log->user ? $log->user->name : 'System' }}
                            </p>
                        </div>
                        <div class="text-sm text-gray-500">
                            {{ $log->created_at->format('d M Y, h:i A') }}
                        </div>
                    </div>
                @endforeach
                
            @else
                <p class="p-8 text-center text-gray-500">
                    No activity recorded yet.
                </p>
            @endif
        </div>
        <div>
            {{ $activityLogs->onEachSide(1)->links() }}
        </div>
    </div>
</x-layout>
