<x-layout title="Customers" :sidebar-links="$sidebarLinks">
    <section class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold text-gray-900">Customers</h2>
                <p class="text-sm text-gray-500">Manage customer accounts, notes, and service history.</p>
            </div>
            <a href="{{ route('customers.create') }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">
                + Add Customer
            </a>
        </header>

        @if (session('success'))
            <p class="rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</p>
        @endif

        <form method="GET" action="{{ route('customers.index') }}" class="flex flex-wrap items-end gap-3 rounded-xl border bg-white p-4 shadow-sm">
            <div class="min-w-56 flex-1">
                <label for="search" class="mb-1 block text-sm font-medium">Search</label>
                <input type="search" name="search" id="search" value="{{ request('search') }}" placeholder="Name, email, or phone" class="w-full rounded-lg border px-3 py-2 text-sm">
            </div>

            <div>
                <label for="status" class="mb-1 block text-sm font-medium">Status</label>
                <select name="status" id="status" class="rounded-lg border bg-white px-3 py-2 text-sm">
                    <option value="">All Statuses</option>
                    <option value="1" @selected(request('status') === '1')>Active</option>
                    <option value="2" @selected(request('status') === '2')>Inactive</option>
                </select>
            </div>

            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm text-white hover:bg-blue-700">Filter</button>
            <a href="{{ route('customers.index') }}" class="px-2 py-2 text-sm text-blue-600 hover:underline">Clear</a>
        </form>

        <div class="overflow-x-auto rounded-xl border bg-white shadow-sm">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-sm text-gray-600">
                    <tr>
                        <th class="p-4">Name</th>
                        <th class="p-4">Email &amp; Phone</th>
                        <th class="p-4">Jobs</th>
                        <th class="p-4">Tickets</th>
                        <th class="p-4">Status</th>
                        <th class="p-4 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr class="border-t">
                            <td class="p-4 font-medium text-gray-900">{{ $customer->name }}</td>
                            <td class="p-4 text-sm text-gray-600">
                                <p>{{ $customer->email }}</p>
                                <p class="text-xs text-gray-400">{{ $customer->phone ?: 'No phone' }}</p>
                            </td>
                            <td class="p-4 text-sm">{{ $customer->customer_jobs_count }}</td>
                            <td class="p-4 text-sm">{{ $customer->tickets_count }}</td>
                            <td class="p-4">
                                <span class="rounded-full px-3 py-1 text-xs {{ (int) $customer->status === 1 ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                                    {{ (int) $customer->status === 1 ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="p-4 text-right">
                                <div class="flex justify-end gap-3 text-sm">
                                    <a href="{{ route('customers.show', $customer) }}" class="text-blue-600 hover:underline">View</a>
                                    <a href="{{ route('customers.edit', $customer) }}" class="text-blue-600 hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Delete this customer?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:underline">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-8 text-center text-sm text-gray-500">No customers found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $customers->links() }}
    </section>
</x-layout>
