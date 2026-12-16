<x-layout title="Create Job" :sidebar-links="$sidebarLinks">

    <div class="mx-auto max-w-3xl space-y-6">

        <div>
            <a href="{{ route('jobs.page') }}" class="text-blue-600">
            <i class="fa-solid fa-arrow-left" style="color: rgb(0, 163, 215);">Back to jobs</i>
            </a>
            <h2 class="mt-3 text-2xl font-semibold">Create Job</h2>
            <p class="text-sm text-gray-500">Enter job details below.</p>
        </div>

        <form action="{{ route('jobs.store-page') }}" method="POST"
              class="space-y-5 rounded-xl bg-white p-6 shadow-sm">
            @csrf
            @include('jobs.form', ['job' => null])

            <div class="flex gap-3 border-t pt-4">
                <a href="{{ route('jobs.page') }}"
                   class="rounded-lg border px-4 py-2">
                    Cancel
                </a>

                <button type="submit"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-white">
                    Create Job
                </button>
            </div>
        </form>
    </div>

</x-layout>
