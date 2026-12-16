<x-layout title="Add Product" :sidebar-links="$sidebarLinks ?? config('sidebars.admin')">
    <section class="mx-auto max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <a href="{{ route('admin.products.index') }}" class="text-sm text-blue-600 hover:underline">
            &larr; Back to products
        </a>

        <h2 class="mb-2 mt-4 text-2xl font-semibold text-gray-900">Add product</h2>
        <p class="mb-6 text-sm text-gray-500">Create a new product and set its initial inventory count.</p>

        <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
            @csrf
            @include('products.form', ['submitLabel' => 'Create product'])
        </form>
    </section>
</x-layout>
