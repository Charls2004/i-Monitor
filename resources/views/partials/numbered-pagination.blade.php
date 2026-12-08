@if($paginator->hasPages() || ($showAlways ?? false))
    @php
        $currentPage = $paginator->currentPage();
        $lastPage = $paginator->lastPage();
        $middlePages = [];

        if ($lastPage > 2) {
            $middleStart = max(2, $currentPage - 1);
            $middleEnd = min($lastPage - 1, $currentPage + 1);
            if ($middleStart <= $middleEnd) {
                $middlePages = range($middleStart, $middleEnd);
            }
        }

        $visiblePages = array_values(array_unique(array_merge([1], $middlePages, [$lastPage])));
        sort($visiblePages);
        $previousVisiblePage = null;
    @endphp

    <nav class="vehicle-pagination" role="navigation" aria-label="{{ $paginationLabel ?? 'Vehicle list pagination' }}">
        <p class="vehicle-pagination__summary">
            Showing {{ $paginator->firstItem() ?? 0 }} to {{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }} {{ $itemLabel ?? 'vehicles' }}
        </p>

        <div class="vehicle-pagination__links">
            @if($paginator->onFirstPage())
                <span class="vehicle-pagination__link is-disabled" aria-disabled="true">Previous</span>
            @else
                <a class="vehicle-pagination__link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
            @endif

            @foreach($visiblePages as $page)
                @if($previousVisiblePage !== null && $page - $previousVisiblePage > 1)
                    <span class="vehicle-pagination__ellipsis" aria-hidden="true">...</span>
                @endif

                @if($page === $currentPage)
                    <span class="vehicle-pagination__link is-current" aria-current="page">{{ $page }}</span>
                @else
                    <a class="vehicle-pagination__link" href="{{ $paginator->url($page) }}" aria-label="Go to page {{ $page }}">{{ $page }}</a>
                @endif

                @php $previousVisiblePage = $page; @endphp
            @endforeach

            @if($paginator->hasMorePages())
                <a class="vehicle-pagination__link" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="vehicle-pagination__link is-disabled" aria-disabled="true">Next</span>
            @endif
        </div>
    </nav>
@endif
