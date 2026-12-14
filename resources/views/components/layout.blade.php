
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

    @vite(['resources/css/app.css', 'resources/js/notifications.js'])
</head>

<body class="bg-gray-50 text-gray-800">
    <div class="flex min-h-screen">
        <x-sidebar :links="$sidebarLinks" />

        <div class="flex min-w-0 flex-1 flex-col">
            <x-navbar :title="$title" />
            <main class="flex-1 overflow-x-auto p-6">
                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
