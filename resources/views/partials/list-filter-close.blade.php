    <div class="im-filter-bar__actions">
        @if(!empty($liveSearch) || filled($search ?? '') || !empty($hasActiveFilters))
            <a
                href="{{ $clearUrl ?? $action }}"
                class="im-filter-btn im-filter-btn--ghost inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 {{ filled($search ?? '') || !empty($hasActiveFilters) ? '' : 'hidden' }}"
                @if(!empty($liveSearch)) data-live-search-clear @endif
            >Clear</a>
        @endif
        @if($showSearchButton ?? true)
            <button type="submit" class="im-filter-btn im-filter-btn--primary maint-search-btn inline-flex items-center justify-center rounded-md border border-transparent px-3 py-2 text-sm font-medium text-white shadow-sm">Search</button>
        @endif
        @if($showArchiveButton ?? false)
            <a href="{{ $archiveRoute ?? route('vehicles.archived') }}" class="im-filter-btn inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 gap-1.5 flex-shrink-0 whitespace-nowrap">
                <svg class="h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8"/>
                </svg>
                <span>{{ $archiveLabel ?? 'Archived' }}</span>
            </a>
        @endif
        {!! $extraButtons ?? '' !!}
    </div>
</form>
