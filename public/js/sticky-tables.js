(function () {
    'use strict';

    const tableSelector = 'table:not([data-sticky-table="off"])';
    const wrapperSelector = '.maint-table-card__scroll, .ws-table-wrap, .fuel-report-table-scroll, .overflow-x-auto';
    const shellSelector = '.maint-table-card, .ws-list-card';
    function prepareTable(table) {
        if (table.dataset.stickyTableReady === 'true' || table.closest('[data-sticky-table="off"]')) return;

        const shell = table.closest(shellSelector);
        if (shell && shell.querySelector('table') === table) {
            const content = table.closest(wrapperSelector);
            if (content && shell.contains(content)) {
                content.classList.add('sticky-table', 'sticky-table--standalone');
            } else {
                const wrapper = document.createElement('div');
                wrapper.className = 'sticky-table sticky-table--standalone';
                table.parentNode.insertBefore(wrapper, table);
                wrapper.appendChild(table);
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
        const scrollArea = table.closest('.table-body-scroll');
        if (scrollArea && table.tHead) {
            const updateHeaderHeight = () => {
                scrollArea.style.setProperty('--table-scroll-header-height', `${table.tHead.getBoundingClientRect().height}px`);
            };
            updateHeaderHeight();
            const headerObserver = new ResizeObserver(() => {
                if (!table.isConnected) {
                    headerObserver.disconnect();
                    return;
                }
                updateHeaderHeight();
            });
            headerObserver.observe(table.tHead);
        }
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
