@props(['links' => []])

<aside class="flex min-h-screen w-64 shrink-0 flex-col border-r border-gray-100 bg-white">
    <div class="flex h-16 items-center border-b border-gray-100 px-6">
        <span class="text-2xl font-bold text-blue-600">SMS</span>
        <span class="ml-2 text-sm font-semibold text-gray-700">Service Management</span>
    </div>

    <nav aria-label="Main navigation" class="flex-1 overflow-y-auto px-4 py-5">
        @php($currentSection = null)

        @foreach ($links as $link)
            @if (isset($link['section']) && $link['section'] !== $currentSection)
                @php($currentSection = $link['section'])
                <p class="mb-3 mt-6 px-3 text-xs font-semibold uppercase tracking-wider text-gray-400">
                    {{ $currentSection }}
                </p>
            @endif

            <a href="{{ $link['href'] ?? route($link['route'], $link['parameters'] ?? []) }}"
            
               aria-current="{{ isset($link['route']) && request()->routeIs($link['route']) ? 'page' : 'false' }}"
               class="mb-1 flex items-center gap-3 rounded-lg px-3 py-2.5 text-gray-500 hover:bg-gray-50 hover:text-blue-600">
                <span aria-hidden="true" class="w-5 text-center">{{ $link['icon'] ?? '' }}</span>
                <span class="text-sm">{{ $link['name'] }}</span>
            </a>
        @endforeach
    </nav>
</aside>
