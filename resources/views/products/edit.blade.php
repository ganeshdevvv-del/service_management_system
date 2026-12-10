<x-layout title="Edit Product" :sidebar-links="$sidebarLinks ?? config('sidebars.admin')">
    <section class="mx-auto max-w-3xl rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <a href="{{ route('admin.products.index') }}" class="text-sm text-blue-600 hover:underline">
            &larr; Back to products
        </a>

        <h2 class="mb-2 mt-4 text-2xl font-semibold text-gray-900">Edit product</h2>
        <p class="mb-6 text-sm text-gray-500">Update {{ $product->product_name }}'s details and stock count.</p>

        <form method="POST" action="{{ route('admin.products.update', $product) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('products.form', ['submitLabel' => 'Save changes'])
        </form>
    </section>
</x-layout>
