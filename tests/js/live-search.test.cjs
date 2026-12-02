const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const vm = require('node:vm');

function setup() {
    const listeners = {};
    const windowListeners = {};
    const input = { matches: () => true, addEventListener() {}, focus() {}, selectionStart: null, selectionEnd: null };
    const button = { matches: () => false };
    const results = { innerHTML: 'pending', querySelector: () => null };
    const counts = { innerHTML: '2 pending' };
    const form = {
        dataset: { liveSearchResults: '#results', liveRefreshSync: '#counts', liveRefresh: '30000' },
        elements: [],
        querySelector: selector => selector.startsWith('input') ? input : null,
        contains: element => element === button || element === input,
        addEventListener() {}, hasAttribute: () => false, dispatchEvent() {},
    };
    const document = {
        hidden: false, activeElement: button,
        addEventListener: (name, callback) => { listeners[name] = callback; },
        querySelector: selector => selector === '#results' ? results : counts,
        querySelectorAll: selector => selector === 'form[data-live-search]' ? [form] : [],
    };
    let poll;
    let requests = 0;
    const context = {
        document, URL, AbortController, console,
        getComputedStyle: () => ({ visibility: 'visible' }),
        CustomEvent: class {},
        window: {
            location: { href: 'https://example.test/tickets?ws_status=pending_staff' },
            setInterval: callback => { poll = callback; },
            addEventListener: (name, callback) => { windowListeners[name] = callback; },
        },
        fetch: async () => {
            requests++;
            return { ok: true, text: async () => 'updated' };
        },
        DOMParser: class {
            parseFromString() {
                return { querySelector: selector => ({ innerHTML: selector === '#results' ? 'approved' : '1 pending' }) };
            }
        },
    };
    vm.runInNewContext(readFileSync('public/js/live-search.js', 'utf8'), context);
    listeners.DOMContentLoaded();
    return { document, input, results, counts, listeners, windowListeners, poll: () => poll(), requests: () => requests };
}

const settle = () => new Promise(resolve => setImmediate(resolve));

test('retained Search button focus permits polling and refreshes rows and counts', async () => {
    const app = setup();
    app.poll();
    await settle();
    assert.equal(app.requests(), 1);
    assert.equal(app.results.innerHTML, 'approved');
    assert.equal(app.counts.innerHTML, '1 pending');
});

test('idle search input permits refresh without replacing the input', async () => {
    const app = setup();
    app.document.activeElement = app.input;
    app.poll();
    await settle();
    assert.equal(app.requests(), 1);
    assert.equal(app.document.activeElement, app.input);
});

test('editing outside filters and recent interactions pause refresh', () => {
    const app = setup();
    app.document.activeElement = { matches: () => true };
    app.poll();
    assert.equal(app.requests(), 0);
    app.document.activeElement = null;
    app.listeners.pointerdown();
    app.poll();
    assert.equal(app.requests(), 0);
});

test('open dialogs pause refresh until closed', async () => {
    const app = setup();
    const originalQuery = app.document.querySelectorAll;
    app.document.querySelectorAll = selector => selector === 'form[data-live-search]'
        ? originalQuery(selector) : [{ getClientRects: () => [1] }];
    app.poll();
    assert.equal(app.requests(), 0);
    app.document.querySelectorAll = originalQuery;
    app.poll();
    await settle();
    assert.equal(app.requests(), 1);
});

test('returning to a visible tab refreshes immediately', async () => {
    const app = setup();
    app.document.hidden = true;
    app.poll();
    assert.equal(app.requests(), 0);
    app.document.hidden = false;
    app.listeners.visibilitychange();
    await settle();
    assert.equal(app.requests(), 1);
});
