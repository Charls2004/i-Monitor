(function () {
    'use strict';

    const interval = 30000;
    let refreshing = false;

    function liveResultsSelectors() {
        return Array.from(document.querySelectorAll('form[data-live-search]'))
            .map(form => form.dataset.liveSearchResults)
            .filter(Boolean);
    }

    function refreshableTables() {
        const liveResults = liveResultsSelectors();

        return Array.from(document.querySelectorAll('table[data-auto-refresh-table]'))
            .filter(table => !liveResults.some(selector => table.closest(selector)));
    }

    function hasOpenDialog() {
        return Array.from(document.querySelectorAll('[role="dialog"], div[id$="Modal"], .ws-modal-backdrop, #previewDefectModalBackdrop, #adminPreviewDefectModalBackdrop'))
            .some(dialog => dialog.getClientRects().length > 0 && getComputedStyle(dialog).visibility !== 'hidden');
    }

    function isEditing() {
        return document.activeElement?.matches('input, select, textarea, [contenteditable="true"]');
    }

    async function refreshTables() {
        if (refreshing || document.hidden || hasOpenDialog() || isEditing()) return;

        const tables = refreshableTables();
        if (!tables.length) return;

        refreshing = true;
        try {
            const response = await fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            if (!response.ok || response.redirected) return;

            const refreshedDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
            const updatedTables = refreshedDocument.querySelectorAll('table[data-auto-refresh-table]');
            if (updatedTables.length !== tables.length || hasOpenDialog() || isEditing()) return;

            let changed = false;
            tables.forEach((table, index) => {
                if (!table.isConnected || table.contains(document.activeElement)
                    || table.querySelector('details[open], [aria-expanded="true"]')) return;
                const currentBody = table.tBodies[0];
                const updatedBody = updatedTables[index].tBodies[0];
                if (!currentBody || !updatedBody || currentBody.innerHTML === updatedBody.innerHTML
                    || table._autoRefreshHtml === updatedBody.innerHTML) return;

                currentBody.innerHTML = updatedBody.innerHTML;
                table._autoRefreshHtml = updatedBody.innerHTML;
                changed = true;
            });

            if (changed) document.dispatchEvent(new CustomEvent('table-auto-refresh:updated'));
        } catch (error) {
            console.error('Table refresh failed.', error);
        } finally {
            refreshing = false;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!refreshableTables().length) return;
        window.setInterval(refreshTables, interval);
    });
})();
