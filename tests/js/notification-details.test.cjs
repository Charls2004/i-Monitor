const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const tick = () => new Promise(setImmediate);

function element() {
    const node = { children: [], handlers: {}, dataset: {}, attributes: {}, style: {}, className: '', hidden: false,
        setAttribute(key, value) { this.attributes[key] = value; },
        removeAttribute(key) { delete this.attributes[key]; },
        append(...items) { this.children.push(...items); },
        replaceChildren(...items) { this.children = items; },
        addEventListener(type, handler) { this.handlers[type] = handler; },
        focus() { this.focused = true; },
        querySelectorAll(selector) { return this.children.filter(child => child.classList?.contains(selector.slice(1))); },
    };
    node.classList = {
        contains: name => node.className.split(' ').includes(name),
        add(name) { if (!this.contains(name)) node.className += ' ' + name; },
        remove(name) { node.className = node.className.split(' ').filter(value => value !== name).join(' '); },
        toggle(name, force) { if (force) this.add(name); else this.remove(name); },
    };
    return node;
}

async function setup({ detailsFail = false } = {}) {
    const selectors = ['toggle', 'panel', 'count', 'list', 'mark-all'];
    const ui = Object.fromEntries(selectors.map(name => [name, element()]));
    const modal = element();
    const details = Object.fromEntries(['body', 'title', 'time', 'message', 'status', 'fields'].map(name => [name, element()]));
    const closeButton = element();
    modal.querySelector = selector => details[selector.match(/details-(\w+)/)[1]];
    modal.querySelectorAll = () => [closeButton];
    modal.showModal = () => { modal.open = true; };
    modal.close = () => { modal.open = false; modal.handlers.close(); };
    const root = { dataset: { feedUrl: '/feed', markAllUrl: '/mark-all', csrfToken: 'test' },
        querySelector: selector => ui[selector.slice('[data-notification-'.length, -1)], contains: () => false };
    const calls = [];
    const navigation = [];
    const body = { style: { overflow: '' } };
    let read = false;
    let ready;
    let interval;
    const context = {
        document: { hidden: false, body, querySelector: () => root, getElementById: () => modal,
            createElement: element, addEventListener(type, handler) { if (type === 'DOMContentLoaded') ready = handler; } },
        window: { setInterval(handler) { interval = handler; }, location: { assign: url => navigation.push(url) } },
        fetch: async (url, options = {}) => {
            calls.push({ url, options });
            if (url === '/feed') return { ok: true, json: async () => ({ count: read ? 0 : 1, items: [{
                id: 7, title: 'Vehicle request', message: 'Vehicle: HR-100', time: 'Today', is_read: read,
                read_url: '/read/7', details_url: '/details/7',
            }] }) };
            if (url === '/details/7') return { ok: !detailsFail, json: async () => ({ id: 7, title: 'Your vehicle requested',
                message: 'Requested by PESO', time: 'Today', fields: [{ label: 'Purpose', value: '<img src=x onerror=alert(1)>' }] }) };
            if (url === '/read/7') { read = true; return { ok: true, json: async () => ({ count: 0 }) }; }
            throw new Error('Unexpected URL: ' + url);
        },
    };
    vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../public/js/notification-dropdown.js'), 'utf8'), context);
    ready();
    await tick();
    const button = () => ui.list.children.find(child => child.dataset.notificationId === '7');
    return { ui, modal, details, closeButton, body, calls, navigation, button, interval: () => interval() };
}

test('bell click shows full details, highlights the alert and marks it read without navigation', async () => {
    const page = await setup();
    page.button().handlers.click();
    await tick();
    assert.equal(page.modal.open, true);
    assert.equal(page.details.title.textContent, 'Your vehicle requested');
    assert.equal(page.details.fields.children[1].textContent, '<img src=x onerror=alert(1)>');
    assert.equal(page.details.fields.children[1].children.length, 0, 'Detail values remain plain text');
    assert.ok(page.button().classList.contains('im-notification-panel__item--selected'));
    assert.equal(page.button().attributes['aria-current'], 'true');
    assert.equal(page.ui.count.hidden, true);
    assert.deepEqual(JSON.parse(page.calls.find(call => call.url === '/read/7').options.body), { follow: false });
    assert.deepEqual(page.navigation, []);
    page.closeButton.handlers.click();
    assert.equal(page.modal.open, false);
    assert.equal(page.body.style.overflow, '');
});

test('the selected notification remains highlighted after the feed refreshes', async () => {
    const page = await setup();
    page.button().handlers.click();
    await tick();
    page.closeButton.handlers.click();
    page.interval();
    await tick();
    assert.ok(page.button().classList.contains('im-notification-panel__item--selected'));
    assert.ok(!page.button().classList.contains('im-notification-panel__item--unread'));
});

test('failed details leave the notification unread and show an error inside the modal', async () => {
    const page = await setup({ detailsFail: true });
    page.button().handlers.click();
    await tick();
    assert.match(page.details.status.textContent, /Unable to load/);
    assert.equal(page.calls.filter(call => call.url === '/read/7').length, 0);
    assert.equal(page.button().disabled, false);
    assert.deepEqual(page.navigation, []);
});
