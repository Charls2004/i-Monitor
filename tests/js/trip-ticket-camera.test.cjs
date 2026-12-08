const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const views = path.join(__dirname, '../../resources/views');
const layout = fs.readFileSync(path.join(views, 'layouts/app.blade.php'), 'utf8');
const cameraStart = layout.indexOf('var _iMonitorCamStream');
const cameraCode = layout.slice(cameraStart, layout.indexOf('</script>', cameraStart));
const ticket = fs.readFileSync(path.join(views, 'fuel/withdrawal-slip/index.blade.php'), 'utf8');

function setup(getUserMedia) {
    const ids = {};
    for (const id of ['iMonitorCameraModal', 'iMonitorCameraTitle', 'iMonitorCameraError',
        'iMonitorCaptureBtn', 'iMonitorUsePhotoBtn', 'iMonitorRetakeBtn', 'iMonitorCameraVideo',
        'iMonitorCameraCanvas', 'mayor_request_document', 'defectEvidence', 'vehicle_image',
        'or_document', 'cr_document', 'insurance_document', 'paidReceipt', 'asset_photo']) {
        ids[id] = { style: {}, files: [], events: [], clicks: 0, play() {},
            click() { this.clicks++; }, dispatchEvent(event) { this.events.push(event); } };
    }
    ids.iMonitorCameraModal.style.display = 'none';
    ids.iMonitorCameraVideo.videoWidth = 640;
    ids.iMonitorCameraVideo.videoHeight = 480;
    ids.iMonitorCameraCanvas.getContext = () => ({ drawImage() {} });
    ids.iMonitorCameraCanvas.toBlob = callback => callback({ type: 'image/jpeg', size: 100 });
    const body = { style: { overflow: 'hidden' } };
    const context = {
        document: { getElementById: id => ids[id], body, addEventListener() {} },
        navigator: getUserMedia ? { mediaDevices: { getUserMedia } } : {},
        Event: class { constructor(type, options) { this.type = type; Object.assign(this, options); } },
        File: class { constructor(parts, name, options) { this.name = name; this.type = options.type; } },
        DataTransfer: class {
            constructor() { this.files = []; this.items = { add: file => this.files.push(file) }; }
        },
    };
    vm.createContext(context);
    vm.runInContext(cameraCode, context);
    return { ids, context, body };
}

test('Take Photo delegates to the camera instead of the file picker', () => {
    const start = ticket.indexOf('function takeMayorRequestPhoto()');
    const code = ticket.slice(start, ticket.indexOf('function setMayorRequestError', start));
    let call;
    const context = { iMonitorTakePhoto: (...args) => { call = args; } };
    vm.runInNewContext(code + '\ntakeMayorRequestPhoto();', context);
    assert.equal(call[0], 'mayor_request_document');
    assert.match(call[2], /Mayor/);
});

for (const inputId of ['mayor_request_document', 'defectEvidence', 'vehicle_image', 'or_document', 'cr_document', 'insurance_document', 'paidReceipt', 'asset_photo']) {
test(`camera capture attaches a JPEG and dispatches change to ${inputId}`, async () => {
    let stopped = 0;
    const stream = { getTracks: () => [{ stop() { stopped++; } }] };
    const page = setup(async () => stream);
    page.context.iMonitorTakePhoto(inputId, inputId, 'Document photo');
    await Promise.resolve();
    assert.equal(page.ids.iMonitorCameraVideo.srcObject, stream);
    assert.equal(page.ids[inputId].clicks, 0);
    page.context.iMonitorCapture();
    page.context.iMonitorUsePhoto();
    const input = page.ids[inputId];
    assert.equal(input.files[0].type, 'image/jpeg');
    assert.equal(input.events[0].type, 'change');
    assert.equal(input.events[0].bubbles, true);
    assert.equal(stopped, 1);
    assert.equal(page.body.style.overflow, 'hidden', 'Underlying trip-ticket modal keeps its scroll lock');
});
}

test('unavailable camera shows an error without opening Upload File', () => {
    const page = setup();
    page.context.iMonitorTakePhoto('mayor_request_document', 'mayor_request_document', 'Mayor request');
    assert.match(page.ids.iMonitorCameraError.textContent, /not available/);
    assert.equal(page.ids.iMonitorCaptureBtn.style.display, 'none');
    assert.equal(page.ids.mayor_request_document.clicks, 0);
});

test('permission denial stays in the camera dialog and explains the failure', async () => {
    const page = setup(async () => { throw new Error('Permission denied'); });
    page.context.iMonitorTakePhoto('mayor_request_document', 'mayor_request_document', 'Mayor request');
    await Promise.resolve();
    await Promise.resolve();
    assert.match(page.ids.iMonitorCameraError.textContent, /Permission denied/);
    assert.equal(page.ids.mayor_request_document.clicks, 0);
});

test('closing while camera permission is pending stops the arriving stream', async () => {
    let resolveCamera;
    let stopped = 0;
    const page = setup(() => new Promise(resolve => { resolveCamera = resolve; }));
    page.context.iMonitorTakePhoto('mayor_request_document', 'mayor_request_document', 'Mayor request');
    page.context.iMonitorCloseCamera();
    resolveCamera({ getTracks: () => [{ stop() { stopped++; } }] });
    await Promise.resolve();
    assert.equal(stopped, 1);
    assert.equal(page.ids.iMonitorCameraModal.style.display, 'none');
});

test('keyboard events on camera and upload buttons do not trigger the drop-zone picker', () => {
    const start = ticket.indexOf("mayorRequestUploadZone.addEventListener('keydown'");
    const code = ticket.slice(start, ticket.indexOf("document.getElementById('withdrawalSlipForm')", start));
    let handler;
    let chosen = 0;
    const zone = { addEventListener(type, callback) { handler = callback; } };
    vm.runInNewContext(code, { mayorRequestUploadZone: zone, chooseMayorRequestFile() { chosen++; } });
    handler({ target: {}, key: 'Enter', preventDefault() {} });
    assert.equal(chosen, 0);
    handler({ target: zone, key: 'Enter', preventDefault() {} });
    assert.equal(chosen, 1);
});
