
@props([
    'title' => 'Service Management System',
    'sidebarLinks' => [],
])

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>{{ $title }}</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="bg-gray-50 text-gray-800">

    <div class="flex min-h-screen">
        
        <x-sidebar :links="$sidebarLinks" />

        {{-- Main Area --}}
        <div class="flex-1 min-w-0 flex flex-col">

            <x-navbar :title="$title" />

            {{-- Page Content --}}
            <main class="flex-1 p-6 overflow-x-auto">

                {{ $slot }}

            </main>

        </div>
    </div>
</body>
</html>
