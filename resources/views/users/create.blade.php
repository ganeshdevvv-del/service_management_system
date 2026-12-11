<x-layout title="Add User" :sidebar-links="config('sidebars.admin')">
    <section class="mx-auto max-w-3xl rounded-xl bg-white p-6 shadow-sm">
        <h2 class="mb-6 text-2xl font-semibold">Add user</h2>

        <form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data">
            @csrf
            @include('users.form', ['submitLabel' => 'Create user'])
        </form>
    </section>
</x-layout>
