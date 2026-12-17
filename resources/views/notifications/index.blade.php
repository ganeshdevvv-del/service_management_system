
<x-layout title="Notifications" :sidebar-links="$sidebarLinks">
    <div class="max-w-3xl mx-auto space-y-4">
        <h2 class="text-2xl font-semibold">Notifications</h2>
        <p class="text-sm text-gray-500">Your latest alerts and updates.</p>

        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            @method('PATCH')
            <button type="submit" class="border rounded-lg px-4 py-2">Mark All as Read</button>
        </form>

        @if (session('success'))
            <p class="text-green-600">{{ session('success') }}</p>
        @endif

        <div class="bg-white border rounded-xl">
            @if ($notifications->count() > 0)
                @foreach ($notifications as $notification)
                    <div class="border-b p-4">
                        <h3 class="font-semibold">{{ $notification->data['title'] ?? 'Notification' }}</h3>
                        <p class="text-sm text-gray-600">{{ $notification->data['message'] ?? '' }}</p>
                        <p class="text-xs text-gray-400">{{ $notification->created_at->diffForHumans() }}</p>

                        @if (!$notification->read_at)
                            <p class="text-blue-600 text-sm">New</p>
                        @endif

                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="text-blue-600 text-sm mt-2">
                                Mark as Read
                            </button>
                        </form>
                    </div>
                @endforeach
            @else
                <p class="p-6 text-center text-gray-500">No notifications yet.</p>
            @endif
        </div>

        {{ $notifications->onEachSide(1)->links() }}
    </div>
</x-layout>
