@props([
    'title' => 'Dashboard Overview',
    'subtitle' => 'Welcome to Service Management System',
])

<nav class="flex h-16 items-center justify-between border-b border-gray-100 bg-white px-6">
    <div>
        <h1 class="text-lg font-semibold text-gray-800">{{ $title }}</h1>
        <p class="text-xs text-gray-400">{{ $subtitle }}</p>
    </div>

    @auth
        <div class="flex items-center gap-4">
            <div class="flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-100 font-semibold text-blue-600">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </span>
                <div class="hidden sm:block">
                    <p class="text-sm font-semibold text-gray-700">{{ auth()->user()->name }}</p>
                    <p class="text-xs text-gray-400">{{ auth()->user()->role?->name ?? 'User' }}</p>
                </div>
            </div>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="rounded-lg bg-red-50 px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-100">
                    Log out
                </button>
            </form>
        </div>
    @endauth
</nav>
