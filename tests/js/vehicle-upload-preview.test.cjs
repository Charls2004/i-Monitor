const { test } = require('node:test');
const assert = require('node:assert/strict');
const { readFileSync } = require('node:fs');
const vm = require('node:vm');

function setup(file) {
    function element() {
        return { handlers: {}, hidden: false, attributes: {},
            classList: { toggle(name, value) { this[name] = value; } },
            setAttribute(name, value) { this.attributes[name] = value; },
            removeAttribute(name) { delete this[name]; },
            addEventListener(name, handler) { this.handlers[name] = handler; }, appendChild() {} };
    }
    const ids = Object.fromEntries(['vehicleUploadPreview', 'vehicleUploadPreviewTitle', 'vehicleUploadPreviewImage',
        'vehicleUploadPreviewPdf', 'vehicleUploadPreviewOpen', 'vehicleUploadPreviewClose'].map(id => [id, element()]));
    const dialog = ids.vehicleUploadPreview;
    dialog.showModal = () => { dialog.open = true; };
    dialog.close = () => { dialog.open = false; dialog.handlers.close(); };
    const media = element();
    media.closest = () => ({ dataset: { filePreviewFor: 'cr_document' } });
    const input = { type: 'file', name: 'cr_document', files: file ? [file] : [] };
    ids.addVehicleForm = { elements: [input], querySelectorAll: () => [media] };
    const revoked = [];
    vm.runInNewContext(readFileSync('public/js/vehicle-upload-preview.js', 'utf8'), {
        document: { getElementById: id => ids[id], createElement: element },
        URL: { createObjectURL: () => 'blob:selected-file', revokeObjectURL: url => revoked.push(url) },
    });
    return { ids, media, dialog, input, revoked };
}

test('clicking an uploaded image opens its preview and closing releases the URL', () => {
    const page = setup({ name: 'registration.png', type: 'image/png' });
    page.media.handlers.click();
    assert.equal(page.dialog.open, true);
    assert.equal(page.ids.vehicleUploadPreviewImage.src, 'blob:selected-file');
    assert.equal(page.ids.vehicleUploadPreviewPdf.classList.hidden, true);
    assert.equal(page.ids.vehicleUploadPreviewTitle.textContent, 'registration.png');
    page.ids.vehicleUploadPreviewClose.handlers.click();
    assert.equal(page.dialog.open, false);
    assert.deepEqual(page.revoked, ['blob:selected-file']);
    assert.equal(page.ids.vehicleUploadPreviewImage.src, undefined);
});

test('keyboard activation previews a PDF including files with no MIME type', () => {
    const page = setup({ name: 'registration.PDF', type: '' });
    let prevented = false;
    page.media.handlers.keydown({ key: 'Enter', preventDefault: () => { prevented = true; } });
    assert.equal(prevented, true);
    assert.equal(page.dialog.open, true);
    assert.equal(page.ids.vehicleUploadPreviewPdf.src, 'blob:selected-file');
    assert.equal(page.ids.vehicleUploadPreviewImage.classList.hidden, true);
    assert.equal(page.ids.vehicleUploadPreviewOpen.href, 'blob:selected-file');
});

test('missing or removed uploads do not open a stale preview', () => {
    const page = setup();
    page.media.handlers.click();
    assert.equal(Boolean(page.dialog.open), false);
});
