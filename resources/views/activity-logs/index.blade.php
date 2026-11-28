@extends('layouts.app')
@section('title', 'Activity Logs')

@section('content')
<div class="im-navy-page-header mb-6">
    <div>
        <h2 class="im-navy-page-header__title">Activity Logs</h2>
        <p class="im-navy-page-header__sub">Review recorded changes and transaction activity across i-Monitor.</p>
    </div>
    <a href="{{ route('dashboard') }}" class="maint-btn-inline">Back to Dashboard</a>
</div>

<div class="im-page-action-row mb-5">
    @include('partials.list-filter-open', [
        'action' => route('activity-logs.index'),
        'search' => $search,
        'searchPlaceholder' => 'Search user, action, vehicle, or reference...',
        'wide' => true,
        'formId' => 'activityLogFilterForm',
        'manualLiveSearch' => true,
    ])
        <label class="flex flex-col gap-1 text-xs font-semibold text-gray-600">
            <span>Date From</span>
            <input type="date" name="date_from" value="{{ $dateFrom }}" class="im-filter-select" aria-label="Activity date from">
        </label>
        <label class="flex flex-col gap-1 text-xs font-semibold text-gray-600">
            <span>Date To</span>
            <input type="date" name="date_to" value="{{ $dateTo }}" class="im-filter-select" aria-label="Activity date to">
        </label>
    @include('partials.list-filter-close', [
        'action' => route('activity-logs.index'),
        'search' => $search,
        'clearUrl' => route('activity-logs.index'),
        'hasActiveFilters' => filled($dateFrom) || filled($dateTo),
    ])
</div>

<div id="activityLogResults" aria-live="polite">
    @include('activity-logs._results', ['activityLogs' => $activityLogs])
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('activityLogFilterForm');
    const searchInput = form?.querySelector('input[name="search"]');
    const results = document.getElementById('activityLogResults');

    if (!form || !searchInput || !results) return;

    let debounceTimer = null;
    let activeRequest = null;
    let isComposing = false;

    async function updateActivityResults() {
        window.clearTimeout(debounceTimer);
        debounceTimer = null;

        if (activeRequest) {
            activeRequest.abort();
        }

        const requestController = new AbortController();
        activeRequest = requestController;
        const params = new URLSearchParams(new FormData(form));
        const requestUrl = new URL(form.action, window.location.origin);
        requestUrl.search = params.toString();

        try {
            const response = await fetch(requestUrl.toString(), {
                headers: {
                    'Accept': 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: requestController.signal,
            });

            if (!response.ok) {
                throw new Error('Unable to load activity logs.');
            }

            results.innerHTML = await response.text();
            history.replaceState({}, '', requestUrl.pathname + '?' + params.toString());
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error(error);
            }
        } finally {
            if (activeRequest === requestController) {
                activeRequest = null;
            }
        }
    }

    function scheduleActivitySearch() {
        window.clearTimeout(debounceTimer);
        if (activeRequest) {
            activeRequest.abort();
            activeRequest = null;
        }
        debounceTimer = window.setTimeout(updateActivityResults, 400);
    }

    searchInput.addEventListener('compositionstart', function () {
        isComposing = true;
        window.clearTimeout(debounceTimer);
        if (activeRequest) {
            activeRequest.abort();
            activeRequest = null;
        }
    });

    searchInput.addEventListener('compositionend', function () {
        isComposing = false;
        scheduleActivitySearch();
    });

    searchInput.addEventListener('input', function () {
        if (!isComposing) {
            scheduleActivitySearch();
        }
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        updateActivityResults();
    });

    window.setInterval(function () {
        if (document.hidden || activeRequest || debounceTimer || form.contains(document.activeElement)
            || results.contains(document.activeElement)) return;
        updateActivityResults();
    }, 30000);
});
</script>
@endpush
