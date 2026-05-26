    <div class="im-filter-bar__actions">
        @if(filled($search ?? ''))
            <a href="{{ $clearUrl ?? $action }}" class="im-filter-btn im-filter-btn--ghost inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">Clear</a>
        @endif
        <button type="submit" class="im-filter-btn im-filter-btn--primary maint-search-btn inline-flex items-center justify-center rounded-md border border-transparent px-3 py-2 text-sm font-medium text-white shadow-sm">Search</button>
    </div>
</form>
