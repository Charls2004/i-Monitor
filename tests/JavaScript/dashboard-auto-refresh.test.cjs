const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('public/js/dashboard-auto-refresh.js', 'utf8');

function setup() {
    let now = 0;
    const listeners = {};
    const regions = [region('stats', 'old total'), region('renewals', 'old alerts')];
    const nextRegions = [region('stats', 'new total'), region('renewals', 'new alerts')];
    const state = { requests: 0, dialogs: [], selection: false, scrolls: [], chartUpdates: [] };
    const chart = { data: { datasets: [{ hidden: true }] }, update: mode => state.chartUpdates.push(mode) };
    const document = {
        hidden: false,
        activeElement: { matches: () => false },
        querySelector: () => regions[0],
        querySelectorAll: selector => selector === '[data-dashboard-region]' ? regions : state.dialogs,
        addEventListener: (name, callback) => { listeners[name] = callback; },
    };
    const nextDocument = {
        querySelectorAll: () => nextRegions,
        getElementById: () => ({ textContent: JSON.stringify({ expenses: [{ staff: 'Fuel', amount: 123 }], activity: [] }) }),
    };
    const window = {
        location: { href: 'https://example.test/dashboard?year=2026' },
        scrollX: 0, scrollY: 400,
        getSelection: () => ({ isCollapsed: !state.selection }),
        scrollTo: (...args) => state.scrolls.push(args),
        setInterval: (callback, delay) => { state.tick = callback; assert.equal(delay, 5000); },
        Chart: { getChart: id => id === 'staffExpenseChart' ? chart : null },
    };
    vm.runInNewContext(source, {
        document, window, Date: { now: () => now }, console,
        getComputedStyle: () => ({ visibility: 'visible' }),
        DOMParser: class { parseFromString() { return nextDocument; } },
        fetch: async (url, options) => {
            state.requests++;
            assert.equal(url, window.location.href);
            assert.equal(options.cache, 'no-store');
            if (state.duringRequest) state.duringRequest();
            return { ok: true, redirected: false, text: async () => '' };
        },
    });
    listeners.DOMContentLoaded();
    return { state, regions, nextRegions, document, window, chart, listeners, at: value => { now = value; } };
}

function region(key, html) {
    return {
        dataset: { dashboardRegion: key }, innerHTML: html,
        scrollTop: 0, scrollLeft: 0, children: [],
        querySelectorAll: () => [], querySelector: () => null, matches: () => false,
    };
}

test('refreshes after one minute, preserves viewport and chart visibility, and restarts the timer', async () => {
    const app = setup();
    app.at(59000);
    await app.state.tick();
    assert.equal(app.state.requests, 0);
    app.at(60000);
    await app.state.tick();
    assert.equal(app.regions[0].innerHTML, 'new total');
    assert.equal(app.regions[1].innerHTML, 'new alerts');
    assert.deepEqual(app.state.scrolls, [[0, 400]]);
    assert.equal(app.chart.data.datasets[0].hidden, true);
    assert.equal(app.chart.data.datasets[0].data[0], 123);
    assert.deepEqual(app.state.chartUpdates, ['none']);
    app.at(65000);
    await app.state.tick();
    assert.equal(app.state.requests, 1);
});

test('defers during editing, hidden tabs, open dialogs, selection and scrolling, then retries', async () => {
    const app = setup();
    app.at(60000);
    app.document.activeElement.matches = () => true;
    await app.state.tick();
    app.document.activeElement.matches = () => false;
    app.document.hidden = true;
    await app.state.tick();
    app.document.hidden = false;
    app.state.dialogs = [{ getClientRects: () => [1] }];
    await app.state.tick();
    app.state.dialogs = [];
    app.state.selection = true;
    await app.state.tick();
    app.state.selection = false;
    app.listeners.scroll();
    await app.state.tick();
    assert.equal(app.state.requests, 0);
    app.at(65000);
    await app.state.tick();
    assert.equal(app.state.requests, 1);
});

test('discards a response if the user starts typing while it is loading', async () => {
    const app = setup();
    app.at(60000);
    app.state.duringRequest = () => app.listeners.input();
    await app.state.tick();
    assert.equal(app.regions[0].innerHTML, 'old total');
    assert.equal(app.state.chartUpdates.length, 0);
    app.state.duringRequest = null;
    app.at(65000);
    await app.state.tick();
    assert.equal(app.regions[0].innerHTML, 'new total');
});

test('leaves focused regions and regions containing tables or controls untouched', async () => {
    const app = setup();
    app.at(60000);
    app.regions[0].querySelector = () => ({ tagName: 'TABLE' });
    app.regions[1].matches = () => true;
    await app.state.tick();
    assert.equal(app.regions[0].innerHTML, 'old total');
    assert.equal(app.regions[1].innerHTML, 'old alerts');
});

test('does not apply a mismatched dashboard response', async () => {
    const app = setup();
    app.at(60000);
    app.nextRegions[0].dataset.dashboardRegion = 'another-role';
    await app.state.tick();
    assert.equal(app.regions[0].innerHTML, 'old total');
    assert.equal(app.state.chartUpdates.length, 0);
});
