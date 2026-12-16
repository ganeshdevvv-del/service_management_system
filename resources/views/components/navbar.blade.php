@props([
    'title' => 'Dashboard Overview',
    'subtitle' => 'Welcome to Service Management System',
])

@auth
    @php($unreadCount = auth()->user()->unreadNotifications()->count())
@endauth

<nav
    class="flex h-16 items-center justify-between border-b border-gray-100 bg-white px-6"
    @auth
        data-notification-user-id="{{ auth()->id() }}"
        data-unread-count="{{ $unreadCount }}"
    @endauth
>
    <div>
        <h1 class="text-lg font-semibold text-gray-800">{{ $title }}</h1>
        <p class="text-xs text-gray-400">{{ $subtitle }}</p>
    </div>

    @auth
        <div class="flex items-center gap-4">
            <a href="{{ route('notifications.index') }}" 
            class="relative rounded-lg border border-gray-200 px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-50">
                <span>🔔 Alerts</span>
                <span
                    id="notification-unread-count"
                    @class([
                        'ml-1 rounded-full bg-red-600 px-1.5 py-0.5 text-xs font-semibold text-white',
                        'hidden' => $unreadCount === 0,
                    ])
                    @if ($unreadCount === 0) hidden @endif
                >{{ $unreadCount }}</span>
            </a>

            <a href="{{ route('profile.edit') }}" 
            class="flex items-center gap-2 hover:opacity-80">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-100 font-semibold text-blue-600">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </span>
                <div class="hidden sm:block">
                    <p class="text-sm font-semibold text-gray-700">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-gray-400">{{ auth()->user()->role?->name ?? 'User' }}</p>
                </div>
            </a>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="rounded-lg bg-red-50 px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-100">
                    Log out
                </button>
            </form>
        </div>
    @endauth
</nav>

@auth
    <div
        id="notification-live-region"
        class="hidden fixed bottom-4 right-4 z-50 max-w-sm rounded-lg bg-gray-900 px-4 py-3 text-sm text-white shadow-lg"
        role="status"
        aria-live="polite"
    ></div>
@endauth
