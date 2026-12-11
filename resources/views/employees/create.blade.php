<x-layout title="Add Employee" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-3xl rounded-xl border bg-white p-6 shadow-sm">
        <a href="{{ route('employees.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to employees</a>
        <h2 class="mb-4 mt-3 text-2xl font-semibold text-gray-900">Add Employee</h2>

        <form method="POST" action="{{ route('employees.store') }}" class="space-y-6">
            @csrf
            @include('employees.form', ['submitLabel' => 'Create Employee'])
        </form>
    </section>
</x-layout>
