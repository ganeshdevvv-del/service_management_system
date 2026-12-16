<x-layout title="Add Supplier" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-3xl rounded-xl border bg-white p-6 shadow-sm">
        <a href="{{ route('suppliers.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to suppliers</a>
        <h2 class="mb-4 mt-3 text-2xl font-semibold text-gray-900">Add Supplier</h2>

        <form method="POST" action="{{ route('suppliers.store') }}" class="space-y-6">
            @csrf
            @include('suppliers.form', ['submitLabel' => 'Create Supplier'])
        </form>
    </section>
</x-layout>
