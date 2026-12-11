<x-layout title="Edit Employee" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-3xl rounded-xl border bg-white p-6 shadow-sm">
        <a href="{{ route('employees.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to employees</a>
        <h2 class="mb-4 mt-3 text-2xl font-semibold text-gray-900">Edit Employee: {{ $employee->name }}</h2>

        <form method="POST" action="{{ route('employees.update', $employee) }}" class="space-y-6">
            @csrf
            @method('PUT')
            @include('employees.form', ['submitLabel' => 'Save Changes'])
        </form>
    </section>
</x-layout>
