<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Authentication') - Service Management</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-gray-50 px-4 py-10 text-gray-800">
    <main class="w-full max-w-md">
        <header class="mb-6 text-center">
            <h1 class="text-2xl font-bold text-gray-900">Service Management</h1>
            <p class="mt-2 text-sm text-gray-500">Manage your services efficiently.</p>
        </header>

        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            @yield('content')
        </section>

        <footer class="mt-6 text-center text-xs text-gray-500">
            &copy; {{ date('Y') }} Service Management System
        </footer>
    </main>
</body>
</html>
