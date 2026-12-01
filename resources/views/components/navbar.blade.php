
@props([
    'title' => 'Dashboard Overview',
    'subtitle' => 'Welcome to Service Management System',
])

<nav class="h-16 bg-white border-b border-gray-100 flex items-center justify-between px-6">

    {{-- Page Title --}}
    <div>
        <h1 class="text-lg font-semibold text-gray-800">
            {{ $title }}
        </h1>
        <p class="text-xs text-gray-400">
            {{ $subtitle }}
        </p>
    </div>

    {{-- Right Section --}}
    <div class="flex items-center gap-5">

        {{-- Search --}}
        <div class="hidden md:flex items-center bg-gray-50 border border-gray-100
                    rounded-lg px-3 py-2 w-64">

            <svg class="w-4 h-4 text-gray-400" fill="none"
                 stroke="currentColor" viewBox="0 0 24 24">
                <circle cx="11" cy="11" r="7"/>
                <path d="m16 16 4 4"/>
            </svg>

            <input type="text"
                   placeholder="Search anything..."
                   class="bg-transparent outline-none text-sm ml-2 w-full">
        </div>

        {{-- Notifications --}}
        <span class="relative text-gray-500" aria-label="Notifications">

            <svg class="w-5 h-5" fill="none" stroke="currentColor"
                 viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                      stroke-width="1.6"
                      d="M18 8a6 6 0 00-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>
            </svg>

            <span class="absolute top-0 right-0 w-2 h-2
                         bg-red-500 rounded-full"></span>
        </span>

        {{-- Profile --}}
        <div class="flex items-center gap-2 border-l pl-5 border-gray-100">

            <div class="w-9 h-9 rounded-full bg-blue-100 flex
                        items-center justify-center text-blue-600 font-semibold">

                {{ strtoupper(substr(auth()->user()?->name ?? 'G', 0, 1)) }}

            </div>

            <div class="hidden sm:block">
                <p class="text-sm font-semibold text-gray-700">
                    {{ auth()->user()?->name ?? 'Guest' }}
                </p>

                <p class="text-xs text-gray-400">
                    {{ auth()->user()?->role?->name ?? 'User' }}
                </p>
            </div>

        </div>

        {{-- Logout --}}
        @auth
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                        class="rounded-lg bg-red-50 px-3 py-2 text-sm font-medium text-red-600
                               hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-red-500">
                    Log out
                </button>
            </form>
        @endauth

    </div>

</nav>
