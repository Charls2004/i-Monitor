const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const view = fs.readFileSync(path.join(__dirname, '../../resources/views/fuel/withdrawal-slip/index.blade.php'), 'utf8');
const start = view.indexOf("document.getElementById('openWsModalBtn')");
const bindings = view.slice(start, view.indexOf('// Re-open modal if', start));

for (const hasCreateButton of [false, true]) {
    test(`modal listeners initialize with create button ${hasCreateButton ? 'present' : 'absent for drivers'}`, () => {
        const handlers = new Map();
        const element = id => ({ addEventListener: (event, handler) => handlers.set(`${id}:${event}`, handler) });
        let opened = 0;
        let reset = 0;
        const context = {
            document: {
                getElementById: id => id === 'openWsModalBtn' && !hasCreateButton ? null : element(id),
                addEventListener: (event, handler) => handlers.set(`document:${event}`, handler),
            },
            backdrop: element('backdrop'),
            closeModal() {},
            openModal() { opened++; },
            resetModalToCreate() { reset++; },
        };
        assert.doesNotThrow(() => vm.runInNewContext(bindings, context));
        assert.ok(handlers.has('closeWsModalBtn:click'));
        assert.ok(handlers.has('closeWsModalBtn2:click'));
        assert.ok(handlers.has('document:keydown'));
        if (hasCreateButton) {
            handlers.get('openWsModalBtn:click')();
            assert.equal(opened, 1);
            assert.equal(reset, 1);
        }
    });
}
