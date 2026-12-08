(function () {
    'use strict';

    const interval = 60000;
    let lastRefresh = Date.now();
    let lastInteraction = 0;
    let refreshing = false;

    function isBusy() {
        const selection = window.getSelection();
        return document.hidden || Date.now() - lastInteraction < 5000
            || document.activeElement?.matches('input, select, textarea, [contenteditable="true"]')
            || (selection && !selection.isCollapsed)
            || Array.from(document.querySelectorAll('[role="dialog"], dialog[open], div[id$="Modal"], .ws-modal-backdrop, #previewDefectModalBackdrop, #adminPreviewDefectModalBackdrop, details[open], [aria-expanded="true"]'))
                .some(element => element.getClientRects().length > 0 && getComputedStyle(element).visibility !== 'hidden');
    }

    function updateCharts(nextDocument) {
        const payload = nextDocument.getElementById('dashboard-chart-data');
        if (!payload || !window.Chart) return;
        const data = JSON.parse(payload.textContent);
        const expense = window.Chart.getChart('staffExpenseChart');
        if (expense) {
            expense.data.labels = data.expenses.map(row => row.staff);
            expense.data.datasets[0].data = data.expenses.map(row => row.amount);
            expense.update('none');
        }
        const activity = window.Chart.getChart('activityChart');
        if (activity) {
            activity.data.labels = data.activity.map(row => row.month);
            ['registration', 'insurance', 'maintenance', 'fuel'].forEach((key, index) => {
                activity.data.datasets[index].data = data.activity.map(row => row[key]);
            });
            activity.update('none');
        }
    }

    async function refreshDashboard() {
        if (refreshing || Date.now() - lastRefresh < interval || isBusy()) return;
        refreshing = true;
        const requestedUrl = window.location.href;
        try {
            const response = await fetch(requestedUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            if (!response.ok || response.redirected) return;
            const nextDocument = new DOMParser().parseFromString(await response.text(), 'text/html');
            // Recheck after the request: the user may have started working meanwhile.
            if (isBusy() || window.location.href !== requestedUrl) return;
            const regions = Array.from(document.querySelectorAll('[data-dashboard-region]'));
            const nextRegions = Array.from(nextDocument.querySelectorAll('[data-dashboard-region]'));
            if (!regions.length || regions.length !== nextRegions.length
                || regions.some((region, index) => region.dataset.dashboardRegion !== nextRegions[index].dataset.dashboardRegion)) return;

            const scrollX = window.scrollX;
            const scrollY = window.scrollY;
            regions.forEach((region, index) => {
                const next = nextRegions[index];
                // Only replace display regions. Keep controls, tables and their state intact.
                if (region.matches(':focus-within') || region.querySelector('input, select, textarea, form, table, canvas, button')) return;
                if (region.innerHTML === next.innerHTML) return;
                const scrollPositions = [region, ...region.querySelectorAll('*')]
                    .filter(element => element.scrollTop || element.scrollLeft)
                    .map(element => {
                        const path = [];
                        for (let node = element; node !== region; node = node.parentElement) {
                            path.unshift(Array.from(node.parentElement.children).indexOf(node));
                        }
                        return { path, top: element.scrollTop, left: element.scrollLeft };
                    });
                region.innerHTML = next.innerHTML;
                scrollPositions.forEach(position => {
                    const element = position.path.reduce((parent, index) => parent?.children[index], region);
                    if (element) {
                        element.scrollTop = position.top;
                        element.scrollLeft = position.left;
                    }
                });
            });
            updateCharts(nextDocument);
            window.scrollTo(scrollX, scrollY);
            lastRefresh = Date.now();
        } catch (error) {
            console.error('Dashboard refresh failed.', error);
        } finally {
            refreshing = false;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!document.querySelector('[data-dashboard-region]')) return;
        ['pointerdown', 'pointermove', 'keydown', 'input', 'wheel', 'touchmove', 'scroll'].forEach(event => {
            document.addEventListener(event, () => { lastInteraction = Date.now(); }, { passive: true, capture: true });
        });
        // Retry deferred refreshes once the dashboard has been idle for five seconds.
        window.setInterval(refreshDashboard, 5000);
    });
})();
