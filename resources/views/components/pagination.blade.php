@if ($paginator->hasPages())
    <nav aria-label="Pagination" class="@container mt-4 text-sm tabular-nums text-gray-600">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="hidden @3xl:block">
                @if ($paginator->count())
                    Showing <span class="font-medium text-gray-900">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span> of
                @endif
                <span class="font-medium text-gray-900">{{ number_format($paginator->total()) }}</span> results
            </p>

            <div class="flex w-full items-center justify-between gap-1 @3xl:w-auto">
                @if ($paginator->onFirstPage())
                    <span class="page-control" aria-disabled="true">Previous</span>
                @else
                    <a class="page-control" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
                @endif

                <span class="text-xs font-medium @2xl:hidden" aria-current="page">
                    {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
                </span>

                <div class="hidden items-center gap-1 @2xl:flex">
                    @foreach ($elements as $element)
                        @if (is_string($element))
                            <span class="px-1 text-gray-400" aria-hidden="true">…</span>
                        @else
                            @foreach ($element as $page => $url)
                                @if ($page === $paginator->currentPage())
                                    <span class="page-control" aria-current="page">{{ $page }}</span>
                                @else
                                    <a class="page-control" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach
                </div>

                @if ($paginator->hasMorePages())
                    <a class="page-control" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
                @else
                    <span class="page-control" aria-disabled="true">Next</span>
                @endif
            </div>
        </div>
    </nav>
@endif
