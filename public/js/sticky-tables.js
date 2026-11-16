(function () {
    'use strict';

    const tableSelector = 'table:not([data-sticky-table="off"])';
    const wrapperSelector = '.maint-table-card__scroll, .ws-table-wrap, .fuel-report-table-scroll, .overflow-x-auto';
    const shellSelector = '.maint-table-card, .ws-list-card';
    const titleSelector = ':scope > .maint-table-card__header, :scope > .ws-list-card__header';

    function measureShell(shell) {
        const title = shell.querySelector(titleSelector);
        shell.style.setProperty('--sticky-table-title-height', `${title ? title.offsetHeight : 0}px`);
    }

    function prepareTable(table) {
        if (table.dataset.stickyTableReady === 'true' || table.closest('[data-sticky-table="off"]')) return;

        const shell = table.closest(shellSelector);
        if (shell && shell.querySelector('table') === table) {
            shell.classList.add('sticky-table', 'sticky-table--shell');
            const content = table.closest(wrapperSelector);
            if (content && shell.contains(content)) content.classList.add('sticky-table__content');
            measureShell(shell);

            if ('ResizeObserver' in window && !shell.dataset.stickyResizeObserved) {
                const observer = new ResizeObserver(() => measureShell(shell));
                const title = shell.querySelector(titleSelector);
                observer.observe(title || shell);
                shell.dataset.stickyResizeObserved = 'true';
            }
        } else {
            let wrapper = table.closest(wrapperSelector);
            if (!wrapper) {
                wrapper = document.createElement('div');
                wrapper.className = 'sticky-table sticky-table--standalone';
                table.parentNode.insertBefore(wrapper, table);
                wrapper.appendChild(table);
            } else {
                wrapper.classList.add('sticky-table', 'sticky-table--standalone');
            }
        }

        table.classList.add('sticky-table__table');
        table.dataset.stickyTableReady = 'true';
    }

    function prepareAll(root) {
        if (root.matches?.(tableSelector)) prepareTable(root);
        root.querySelectorAll?.(tableSelector).forEach(prepareTable);
    }

    function start() {
        prepareAll(document);
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => mutation.addedNodes.forEach((node) => {
                if (node.nodeType === Node.ELEMENT_NODE) prepareAll(node);
            }));
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start, { once: true });
    } else {
        start();
    }
})();
