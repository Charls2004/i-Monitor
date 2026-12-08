(function () {
    'use strict';

    function initialiseLiveSearch(form) {
        const searchInput = form.querySelector('input[name="search"], input[name="ws_search"]');
        const resultsSelector = form.dataset.liveSearchResults;
        const clearButton = form.querySelector('[data-live-search-clear]');
        const refreshInterval = Number(form.dataset.liveRefresh || 30000);
        const syncSelector = form.dataset.liveRefreshSync;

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
        let lastInteractionAt = 0;

        // A clicked Search/print button can retain focus indefinitely. Pause for
        // the interaction, rather than treating that retained focus as editing.
        document.addEventListener('pointerdown', function () { lastInteractionAt = Date.now(); });
        document.addEventListener('keydown', function () { lastInteractionAt = Date.now(); });

        function fieldValue(field) {
            if (field.type === 'checkbox' || field.type === 'radio') {
                return field.checked ? field.value : '';
            }

            return field.value;
        }

        function hasActiveFilters() {
            return Array.from(form.elements).some(function (field) {
                if (!field.name || field.disabled || field.type === 'submit' || field.type === 'button' || field.hasAttribute('data-live-search-ignore-clear')) {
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

        function hasOpenDialog() {
            return Array.from(document.querySelectorAll('[role="dialog"], div[id$="Modal"], .ws-modal-backdrop, #previewDefectModalBackdrop, #adminPreviewDefectModalBackdrop')).some(function (dialog) {
                return dialog.getClientRects().length > 0 && getComputedStyle(dialog).visibility !== 'hidden';
            });
        }

        function isEditingOrInspecting() {
            const active = document.activeElement;
            const results = document.querySelector(resultsSelector);
            return (active?.matches('input, select, textarea, [contenteditable="true"]') && !form.contains(active))
                || Date.now() - lastInteractionAt < 1500
                || !!results?.querySelector('tr[id^="dept-row-"]:not(.hidden), details[open], [aria-expanded="true"]');
        }

        async function updateResults(passive = false) {
            if (passive) {
                if (document.hidden || activeRequest || debounceTimer || isComposing || hasOpenDialog() || isEditingOrInspecting()) return;
            } else {
                window.clearTimeout(debounceTimer);
                debounceTimer = null;
                cancelPendingRequest();
            }

            const currentRequest = ++requestNumber;
            const controller = new AbortController();
            const requestUrl = passive ? new URL(window.location.href) : buildRequestUrl();
            activeRequest = controller;
            const loadingResults = document.querySelector(resultsSelector);

            if (loadingResults && !passive) {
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
                    cache: 'no-store',
                    signal: controller.signal
                });

                if (!response.ok) {
                    throw new Error('Search request failed with status ' + response.status);
                }

                const documentFromResponse = new DOMParser().parseFromString(await response.text(), 'text/html');
                const newResults = documentFromResponse.querySelector(resultsSelector);
                const currentResults = document.querySelector(resultsSelector);

                if (!newResults || !currentResults || currentRequest !== requestNumber
                    || (passive && requestUrl.toString() !== window.location.href)) return;

                if (passive && (document.hidden || hasOpenDialog() || isEditingOrInspecting())) return;

                const inputWasFocused = document.activeElement === searchInput;
                const selectionStart = searchInput.selectionStart;
                const selectionEnd = searchInput.selectionEnd;

                if (!passive || currentResults.innerHTML !== newResults.innerHTML) {
                    currentResults.innerHTML = newResults.innerHTML;
                }
                if (syncSelector) {
                    const currentSync = document.querySelector(syncSelector);
                    const newSync = documentFromResponse.querySelector(syncSelector);
                    if (currentSync && newSync && currentSync.innerHTML !== newSync.innerHTML) {
                        currentSync.innerHTML = newSync.innerHTML;
                    }
                }
                if (!passive) history.replaceState({}, '', requestUrl.pathname + requestUrl.search);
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
                    if (loadingResults && !passive) {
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
            debounceTimer = window.setTimeout(function () { updateResults(); }, 400);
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
        if (Number.isFinite(refreshInterval) && refreshInterval >= 5000) {
            window.setInterval(function () { updateResults(true); }, refreshInterval);
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) updateResults(true);
            });
            window.addEventListener('focus', function () { updateResults(true); });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('form[data-live-search]').forEach(initialiseLiveSearch);
    });
})();
