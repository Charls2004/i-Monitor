(function () {
    'use strict';

    const tableSelector = 'table:not([data-sticky-table="off"])';
    const wrapperSelector = '.maint-table-card__scroll, .ws-table-wrap, .fuel-report-table-scroll, .overflow-x-auto';
    const shellSelector = '.maint-table-card, .ws-list-card';
    const rowScrollTables = new Set();

    function sizeRowScroll(table) {
        table.classList.remove('sticky-table--rows');
        const header = table.tHead?.rows[0];
        if (!header || !table.getBoundingClientRect().width) return;
        const widths = Array.from(header.cells, cell => cell.getBoundingClientRect().width);
        const total = widths.reduce((sum, width) => sum + width, 0);
        if (!total || widths.some(width => !width)) return;
        table.style.setProperty('--sticky-table-columns', widths.map(width => `${(width / total * 100).toFixed(4)}%`).join(' '));
        table.classList.add('sticky-table--rows');
        const body = table.tBodies[0];
        table.style.setProperty('--sticky-table-body-gutter', `${body.offsetWidth - body.clientWidth}px`);
    }

    function canScrollRows(table) {
        if (table.tHead?.rows.length !== 1 || table.tBodies.length !== 1 || table.tFoot || !table.tHead.rows[0].cells.length) return false;
        const count = table.tHead.rows[0].cells.length;
        if (Array.from(table.tHead.rows[0].cells).some(cell => cell.colSpan !== 1 || cell.rowSpan !== 1)) return false;
        return Array.from(table.tBodies[0].rows).every(row =>
            Array.from(row.cells).every(cell => cell.rowSpan === 1) &&
            (row.cells.length === count && Array.from(row.cells).every(cell => cell.colSpan === 1) ||
             row.cells.length === 1 && row.cells[0].colSpan === count)
        );
    }
    function prepareTable(table) {
        if (table.dataset.stickyTableReady === 'true' || table.closest('[data-sticky-table="off"]')) return;

        if (canScrollRows(table) && table.getBoundingClientRect().width) {
            table.dataset.stickyTableReady = 'true';
            rowScrollTables.add(table);
            sizeRowScroll(table);
            return;
        }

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
    }

    function prepareAll(root) {
        if (root.matches?.(tableSelector)) prepareTable(root);
        root.querySelectorAll?.(tableSelector).forEach(prepareTable);
    }

    function start() {
        prepareAll(document);
        window.addEventListener('resize', () => {
            rowScrollTables.forEach(table => {
                if (table.isConnected && table.getBoundingClientRect().width) sizeRowScroll(table);
                else if (!table.isConnected) rowScrollTables.delete(table);
            });
        });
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
