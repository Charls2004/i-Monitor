const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const views = path.join(__dirname, '../../resources/views');

for (const page of ['vehicles/index.blade.php', 'vehicle-documents/index.blade.php']) {
    test(`${page} opens live camera rather than the upload picker`, () => {
        const text = fs.readFileSync(path.join(views, page), 'utf8');
        const start = text.indexOf('async function openCameraCapture(');
        const code = text.slice(start, text.indexOf('function captureCameraPhoto()', start));
        let call;
        const input = { id: 'registration-photo' };
        vm.runInNewContext(code + '\nopenCameraCapture("or_document", "Official Receipt");', {
            getFileInput: () => input, iMonitorTakePhoto: (...args) => { call = args; },
        });
        assert.deepEqual(call, ['registration-photo', 'or_document', 'Official Receipt']);
    });
}

test('maintenance receipt opens the shared camera', () => {
    const text = fs.readFileSync(path.join(views, 'maintenance/index.blade.php'), 'utf8');
    const start = text.indexOf('function openCamera(inputId, previewId)');
    const code = text.slice(start, text.indexOf('function closeCamera()', start));
    let call;
    vm.runInNewContext(code + '\nopenCamera("paidReceipt", "paidReceiptPreview");', {
        document: { getElementById: () => ({ name: 'receipt' }) },
        iMonitorTakePhoto: (...args) => { call = args; },
    });
    assert.deepEqual(call, ['paidReceipt', 'receipt', 'Maintenance receipt']);
});

test('asset camera and upload buttons use separate entry points', () => {
    const text = fs.readFileSync(path.join(views, 'fuel/assets/index.blade.php'), 'utf8');
    const start = text.indexOf("document.addEventListener('click', function(e)");
    const code = text.slice(start, text.indexOf("document.addEventListener('change'", start));
    let listener;
    let clicks = 0;
    let calls = 0;
    const input = { id: 'asset_photo', name: 'vehicle_image', click() { clicks++; }, removeAttribute() {} };
    vm.runInNewContext(code, {
        document: { addEventListener: (type, handler) => { listener = handler; } },
        iMonitorTakePhoto(id) { assert.equal(id, 'asset_photo'); calls++; },
    });
    const click = action => listener({ target: { closest: () => ({ dataset: { fileAction: action, fileTarget: 'vehicle_image' },
        closest: () => ({ querySelector: () => input }) }) } });
    click('camera');
    assert.equal(calls, 1);
    assert.equal(clicks, 0);
    click('upload');
    assert.equal(clicks, 1);
});

test('defect evidence opens the camera and retains the dedicated upload button', () => {
    const handlers = new Map();
    function node(key) {
        return { hidden: false, files: [], name: 'evidence_image', id: 'defectEvidence',
            addEventListener(type, handler) { handlers.set(key + ':' + type, handler); },
            removeAttribute() {}, click() { handlers.set('picker-opened', true); } };
    }
    const input = node('input');
    const controls = Object.fromEntries(['zone', 'card', 'thumb', 'name', 'size', 'view', 'error', 'camera', 'choose', 'replace', 'remove']
        .map(key => [key, node(key)]));
    const uploader = { querySelector: selector => selector === 'input[type="file"]' ? input : controls[selector.slice('[data-evidence-'.length, -1)] };
    let ready;
    let call;
    vm.runInNewContext(fs.readFileSync(path.join(__dirname, '../../public/js/defect-evidence-upload.js'), 'utf8'), {
        document: { addEventListener: (type, handler) => { ready = handler; }, querySelectorAll: () => [uploader] },
        iMonitorTakePhoto: (...args) => { call = args; }, URL: {},
    });
    ready();
    handlers.get('camera:click')({ stopPropagation() {} });
    assert.deepEqual(call, ['defectEvidence', 'evidence_image', 'Vehicle defect']);
    assert.equal(handlers.has('picker-opened'), false);
    handlers.get('choose:click')({ stopPropagation() {} });
    assert.equal(handlers.get('picker-opened'), true);
});
