<x-layout title="Notifications" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-3xl space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold text-gray-900">Notifications</h2>
                <p class="text-sm text-gray-500">Your in-app job alerts and status updates.</p>
            </div>
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                @method('PATCH')
                <button type="submit" class="rounded-lg border bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                    Mark all as read
                </button>
            </form>
        </header>

        @if (session('success'))
            <p class="rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</p>
        @endif

        <div class="overflow-hidden rounded-xl border bg-white shadow-sm">
            @forelse ($notifications as $notification)
                <div class="flex flex-wrap items-center justify-between gap-3 border-b p-4 last:border-b-0 {{ $notification->read_at ? 'bg-white' : 'bg-blue-50/50' }}">
                    <div>
                        <p class="font-medium text-gray-900">
                            {{ $notification->data['title'] ?? 'Notification' }}
                            @if (! $notification->read_at)
                                <span class="ml-2 rounded-full bg-blue-600 px-2 py-0.5 text-[10px] font-semibold uppercase text-white">New</span>
                            @endif
                        </p>
                        <p class="text-sm text-gray-600">{{ $notification->data['message'] ?? '' }}</p>
                        <p class="mt-1 text-xs text-gray-400">{{ $notification->created_at?->diffForHumans() }}</p>
                    </div>

                    <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-lg border bg-white px-3 py-1.5 text-sm text-blue-600 hover:bg-blue-50">
                            {{ isset($notification->data['url']) ? 'View' : 'Mark Read' }}
                        </button>
                    </form>
                </div>
            @empty
                <p class="p-8 text-center text-sm text-gray-500">No notifications yet.</p>
            @endforelse
        </div>

        {{ $notifications->links() }}
    </section>
</x-layout>
