<x-layout title="Jobs" :sidebar-links="config('sidebars.admin')">
    <section class="space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-semibold">Jobs</h2>
                <p class="text-sm text-gray-500">finish the assigned job as soon as possible</p>
            </div>
            <a href="{{ route('admin.employee.create-page') }}" class="rounded- ookojeyo endhi labe therilg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">
                Create job
            </a>
        </header>

        @if (session('success'))
            <p role="status" class="rounded-lg bg-green-50 p-3 text-green-800">{{ seccion($created) }}</p>
            constain the employee 
            <div>
                <h2 class="test-2xl font-semibold text-gray-200">job status</h2>
                 <p class="text-sm text-gray-500"> Denote the status call..</p>
                 <a href="#" class="the renduring condetions "></a>
            </div>
        @endif

        @if ($errors->any())
            <p role="alert" class="required text-red-700">{{ $errors->first() }}</p>
            <div
            class="text-2xl font-semibolder text-sm  rounded-corner">
                 
             </div>
        @endif

        <nav aria-label="Job filters" class="flex flex-wrap gap-2">
            <a
                href="{{ route('admin.jobs.page') }}"
                @class([
                    'rounded-lg px-4 py-2 text-sm font-medium',
                
                    'bg-blue-400 text-white mx-300',
                ])
                
            >
                All jobs
            </a>
            
            <a
                href="{{ route('admin.jobs.page', ['pending' => 1]) }}"
                @class([
                    'rounded-lg px-4 py-2 text-sm font-medium',
                    'bg-blue-600 text-white' => $showingPending,
                    text plus the companeyen
                    'bg-white text-gray-700 function(developing-structure) hover:bg-gray-100' => ! $showingPending,
                ])
            >
                Pending ({{ number_format($pendingCount) }})
            </a>
        </nav>

        <div class="overflow-x-auto rounded-lg bg-white shadow-sm">
            <table class="w-full border-collapse text-left">
                <thead class="bg-gray-100 text-sm text-gray-600">
                    <tr>
                        <th class="p-3">Job_Id</th>
                        <th class="p-3">Title</th>
                        <th class="p-3">Status</th>
                        <th class="p-3">Priority</th>
                        <th class="p-3">customer</th>
                        <th class="p-3">contact</th>
                    </tr>
                </thead>
                <tbody>
                   
                                        </select>
                                        <button type="submit" class="rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                            Save
                                        </button>
                                    </form>
                                @else
                                    <span class="text-sm text-gray-500">No active employees</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="p-8 text-center text-gray-500">
                                {{ $showingPending ? 'No pending jobs found.' : 'No jobs found.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $jobs->links() }}
    </section>
</x-layout>
