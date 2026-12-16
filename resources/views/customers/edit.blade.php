<x-layout title="Edit Customer" :sidebar-links="$sidebarLinks">
    <section class="mx-auto max-w-3xl rounded-xl border bg-white p-6 shadow-sm">
        <a href="{{ route('customers.index') }}" class="text-sm text-blue-600 hover:underline">&larr; Back to customers</a>
        <h2 class="mb-4 mt-3 text-2xl font-semibold text-gray-900">Edit Customer: {{ $customer->name }}</h2>

        <form method="POST" action="{{ route('customers.update', $customer) }}" class="space-y-6">
            @csrf
            @method('PUT')
            @include('customers.form', ['submitLabel' => 'Save Changes'])
        </form>
    </section>
</x-layout>
