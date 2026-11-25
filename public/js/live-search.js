(function () {
    'use strict';

    function initialiseLiveSearch(form) {
        const searchInput = form.querySelector('input[name="search"], input[name="ws_search"]');
        const resultsSelector = form.dataset.liveSearchResults;
        const clearButton = form.querySelector('[data-live-search-clear]');

        if (!searchInput || !resultsSelector) return;

        let defaults = {};
        try {
            defaults = JSON.parse(form.dataset.liveSearchDefaults || '{}');
        } catch (error) {
            defaults = {};
        }

        let debounceTimer = null;
        let activeRequest = null;
        let requestNumber = 0;
        let isComposing = false;

        function fieldValue(field) {
            if (field.type === 'checkbox' || field.type === 'radio') {
                return field.checked ? field.value : '';
            }

            return field.value;
        }

        function hasActiveFilters() {
            return Array.from(form.elements).some(function (field) {
                if (!field.name || field.disabled || field.type === 'submit' || field.type === 'button') {
                    return false;
                }

                const defaultValue = Object.prototype.hasOwnProperty.call(defaults, field.name)
                    ? String(defaults[field.name])
                    : '';

                return fieldValue(field) !== defaultValue;
            });
        }

        function updateClearButton() {
            if (!clearButton) return;

            const shouldShow = hasActiveFilters();
            clearButton.hidden = !shouldShow;
            clearButton.classList.toggle('hidden', !shouldShow);
        }

        function buildRequestUrl() {
            const url = new URL(form.action, window.location.origin);
            url.search = new URLSearchParams(new FormData(form)).toString();
            return url;
        }

        function cancelPendingRequest() {
            if (activeRequest) {
                activeRequest.abort();
                activeRequest = null;
            }
        }

        async function updateResults() {
            window.clearTimeout(debounceTimer);
            cancelPendingRequest();

            const currentRequest = ++requestNumber;
            const controller = new AbortController();
            const requestUrl = buildRequestUrl();
            activeRequest = controller;
            const loadingResults = document.querySelector(resultsSelector);

            if (loadingResults) {
                loadingResults.classList.add('im-async-loading');
                loadingResults.setAttribute('aria-busy', 'true');
            }

            try {
                const response = await fetch(requestUrl.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'text/html'
                    },
                    credentials: 'same-origin',
                    signal: controller.signal
                });

                if (!response.ok) {
                    throw new Error('Search request failed with status ' + response.status);
                }

                const documentFromResponse = new DOMParser().parseFromString(await response.text(), 'text/html');
                const newResults = documentFromResponse.querySelector(resultsSelector);
                const currentResults = document.querySelector(resultsSelector);

                if (!newResults || !currentResults || currentRequest !== requestNumber) return;

                const inputWasFocused = document.activeElement === searchInput;
                const selectionStart = searchInput.selectionStart;
                const selectionEnd = searchInput.selectionEnd;

                currentResults.innerHTML = newResults.innerHTML;
                history.replaceState({}, '', requestUrl.pathname + requestUrl.search);
                updateClearButton();
                form.dispatchEvent(new CustomEvent('live-search:updated', {
                    bubbles: true,
                    detail: { responseDocument: documentFromResponse }
                }));

                if (inputWasFocused) {
                    searchInput.focus({ preventScroll: true });
                    if (selectionStart !== null && selectionEnd !== null) {
                        searchInput.setSelectionRange(selectionStart, selectionEnd);
                    }
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    console.error('Live search could not update the results.', error);
                }
            } finally {
                if (currentRequest === requestNumber) {
                    activeRequest = null;
                    const loadingResults = document.querySelector(resultsSelector);
                    if (loadingResults) {
                        loadingResults.classList.remove('im-async-loading');
                        loadingResults.removeAttribute('aria-busy');
                    }
                }
            }
        }

        function scheduleUpdate() {
            cancelPendingRequest();
            window.clearTimeout(debounceTimer);
            updateClearButton();
            debounceTimer = window.setTimeout(updateResults, 400);
        }

        function resetFilters() {
            Array.from(form.elements).forEach(function (field) {
                if (!field.name || field.disabled || field.type === 'submit' || field.type === 'button') return;

                const defaultValue = Object.prototype.hasOwnProperty.call(defaults, field.name)
                    ? String(defaults[field.name])
                    : '';

                if (field.type === 'checkbox' || field.type === 'radio') {
                    field.checked = field.value === defaultValue;
                } else {
                    field.value = defaultValue;
                }
            });

            updateClearButton();
            searchInput.focus({ preventScroll: true });
            searchInput.setSelectionRange(0, 0);
            updateResults();
        }

        searchInput.addEventListener('compositionstart', function () {
            isComposing = true;
            window.clearTimeout(debounceTimer);
            cancelPendingRequest();
        });

        searchInput.addEventListener('compositionend', function () {
            isComposing = false;
            scheduleUpdate();
        });

        searchInput.addEventListener('input', function () {
            if (!isComposing) scheduleUpdate();
        });

        if (form.hasAttribute('data-live-search-auto')) {
            form.addEventListener('change', function (event) {
                if (event.target.matches('select')) {
                    updateResults();
                }
            });
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            updateResults();
        });

        if (clearButton) {
            clearButton.addEventListener('click', function (event) {
                event.preventDefault();
                resetFilters();
            });
        }

        updateClearButton();
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form[data-live-search]').forEach(initialiseLiveSearch);
    });
})();
