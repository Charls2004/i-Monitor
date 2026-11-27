@php
    $searchValue = $search ?? '';
@endphp
<form
    method="GET"
    action="{{ $action }}"
    class="im-filter-bar flex-wrap {{ !empty($wide) ? 'im-filter-bar--wide' : '' }}"
    @if(!empty($formId)) id="{{ $formId }}" @endif
    @if(!empty($liveSearch))
        data-live-search
        data-live-search-results="{{ $liveSearchResults }}"
        data-live-search-defaults="{{ json_encode($liveSearchDefaults ?? []) }}"
        @if(!empty($liveRefresh)) data-live-refresh="{{ $liveRefresh }}" @endif
        @if(!empty($liveRefreshSync)) data-live-refresh-sync="{{ $liveRefreshSync }}" @endif
    @endif
>
    <div class="im-filter-bar__search relative min-w-0">
        <input
            type="text"
            name="search"
            value="{{ $searchValue }}"
            placeholder="{{ $searchPlaceholder ?? 'Search...' }}"
            @if(!empty($searchLabel)) aria-label="{{ $searchLabel }}" @endif
            class="im-filter-input w-full rounded-md border border-gray-300 bg-white pl-10 pr-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"
            @if(!empty($manualLiveSearch) || !empty($liveSearch)) data-manual-live-search="true" @endif
        >
        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
            <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        </div>
    </div>
