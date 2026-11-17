@extends('layouts.app')
@section('title', 'Scan QR Code')

@section('page_css')
<style>
    .qr-scanner-shell { width: 100%; max-width: 34rem; margin: 0 auto; }
    #reader { position: relative; min-height: 20rem; overflow: hidden; border: 1px solid #cbd5e1; border-radius: 0.75rem; background: #0f172a; }
    #reader video, #reader canvas { display: block; width: 100% !important; min-height: 20rem; object-fit: cover; transform: none !important; }
    .qr-scanner-placeholder { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.75rem; padding: 2rem; color: #cbd5e1; text-align: center; pointer-events: none; }
    .qr-scanner-placeholder.is-hidden { display: none; }
    .qr-scanner-placeholder svg { width: 3rem; height: 3rem; color: #93c5fd; }
    .qr-scanner-controls { display: flex; justify-content: center; gap: 0.75rem; flex-wrap: wrap; margin-top: 1rem; }
    .qr-scanner-btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem; min-height: 2.5rem; padding: 0.55rem 1rem; border: 1px solid #cbd5e1; border-radius: 0.5rem; background: #fff; color: #334155; font-size: 0.8rem; font-weight: 600; cursor: pointer; }
    .qr-scanner-btn--primary { border-color: #2563eb; background: #2563eb; color: #fff; }
    .qr-scanner-btn--danger { border-color: #fecaca; color: #b91c1c; }
    .qr-scanner-btn:hover:not(:disabled) { filter: brightness(0.96); }
    .qr-scanner-btn:disabled { cursor: not-allowed; opacity: 0.55; }
    .qr-scanner-status { min-height: 1.4rem; margin: 0.8rem 0 0; color: #475569; font-size: 0.78rem; line-height: 1.45; text-align: center; }
    .qr-scanner-status.is-error { color: #b91c1c; }
    .qr-scanner-status.is-success { color: #047857; }
</style>
@endsection

@section('content')
<div class="im-navy-page-header mb-6">
    <div>
        <h2 class="im-navy-page-header__title">QR Code Scanner</h2>
        <p class="im-navy-page-header__sub">Point your camera at a vehicle QR code to open its profile instantly.</p>
    </div>
    <div class="im-header-date flex-shrink-0">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" />
        </svg>
        <span>{{ now()->format('l, F j, Y') }}</span>
    </div>
</div>

<div class="maint-panel-card max-w-2xl mx-auto">
    <div class="maint-panel-card__header">
        <div class="maint-form-card__icon" aria-hidden="true">
            <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
        </div>
        <div>
            <h3>QR Scanner</h3>
            <p>The camera starts automatically when access is available.</p>
        </div>
    </div>

    <div class="maint-panel-card__body flex flex-col items-center">
        <div class="qr-scanner-shell">
            <div id="reader" aria-label="QR code camera preview">
                <div id="scannerPlaceholder" class="qr-scanner-placeholder">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h3l1.5-2h9L18 7h3v12H3V7z"/><circle cx="12" cy="13" r="4"/></svg>
                    <p id="scannerPlaceholderText">Preparing the camera...</p>
                </div>
            </div>

            <p id="scannerStatus" class="qr-scanner-status" role="status" aria-live="polite">Checking camera availability...</p>

            <div class="qr-scanner-controls">
                <button type="button" id="startScannerBtn" class="qr-scanner-btn qr-scanner-btn--primary">Start Camera</button>
                <button type="button" id="stopScannerBtn" class="qr-scanner-btn qr-scanner-btn--danger hidden">Stop Camera</button>
                <label for="qrImageInput" class="qr-scanner-btn">Scan an Image</label>
                <input type="file" id="qrImageInput" class="hidden" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">
            </div>
        </div>

        <div id="result" class="mt-4 text-center hidden">
            <p class="text-sm text-gray-600 mb-2">QR code detected. Redirecting...</p>
            <a id="result-link" href="#" class="maint-btn-inline">Go to profile manually</a>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" type="text/javascript"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const reader = document.getElementById('reader');
        const startButton = document.getElementById('startScannerBtn');
        const stopButton = document.getElementById('stopScannerBtn');
        const imageInput = document.getElementById('qrImageInput');
        const status = document.getElementById('scannerStatus');
        const placeholder = document.getElementById('scannerPlaceholder');
        const placeholderText = document.getElementById('scannerPlaceholderText');
        const result = document.getElementById('result');
        const resultLink = document.getElementById('result-link');
        let scanner = null;
        let cameraRunning = false;
        let scanHandled = false;

        function setStatus(message, type) {
            status.textContent = message;
            status.classList.toggle('is-error', type === 'error');
            status.classList.toggle('is-success', type === 'success');
        }

        function setPlaceholder(message, hidden) {
            placeholderText.textContent = message;
            placeholder.classList.toggle('is-hidden', hidden);
        }

        function describeCameraError(error) {
            const name = error?.name || '';
            const message = String(error?.message || error || '');

            if (name === 'NotAllowedError' || /permission|notallowed/i.test(message)) {
                return 'Camera access is blocked. Open the site information icon beside the address, allow Camera, then press Start Camera.';
            }
            if (name === 'NotFoundError' || /not found|no camera|devices found/i.test(message)) {
                return 'No camera was detected on this device.';
            }
            if (name === 'NotReadableError' || /could not start|notreadable|track start/i.test(message)) {
                return 'The camera is being used by another app or browser tab. Close the other camera and try again.';
            }
            if (name === 'OverconstrainedError' || /constraint/i.test(message)) {
                return 'The preferred camera is unavailable. Press Start Camera to try another camera.';
            }
            if (!window.isSecureContext) {
                return 'Camera access requires HTTPS or localhost. Open this page through localhost or a secure connection.';
            }

            return `Unable to start the camera${message ? `: ${message}` : '.'}`;
        }

        async function stopCamera() {
            if (!scanner || !cameraRunning) return;

            try {
                await scanner.stop();
            } catch (error) {
                console.warn('Unable to stop QR scanner cleanly.', error);
            }

            cameraRunning = false;
            startButton.disabled = false;
            startButton.textContent = 'Start Camera';
            stopButton.classList.add('hidden');
            setPlaceholder('Camera stopped. Press Start Camera to scan again.', false);
        }

        async function handleScanSuccess(decodedText) {
            if (scanHandled) return;
            scanHandled = true;

            let destination;
            try {
                const scannedUrl = new URL(decodedText, window.location.origin);
                if (!/^\/vehicle\/\d+\/?$/.test(scannedUrl.pathname)) {
                    throw new Error('This is not an i-Monitor vehicle QR code.');
                }

                destination = window.location.origin + scannedUrl.pathname + scannedUrl.search + scannedUrl.hash;
            } catch (error) {
                scanHandled = false;
                setStatus(error.message || 'This is not a valid vehicle QR code.', 'error');
                return;
            }

            result.classList.remove('hidden');
            resultLink.href = destination;
            setStatus('QR code detected. Opening the vehicle profile...', 'success');
            await stopCamera();
            window.location.assign(destination);
        }

        function scannerConfig() {
            const size = Math.max(180, Math.min(280, Math.floor(reader.clientWidth * 0.68)));
            return { fps: 10, qrbox: { width: size, height: size }, aspectRatio: 1.333333, disableFlip: true };
        }

        async function startWithAvailableCamera() {
            const cameras = await Html5Qrcode.getCameras();
            if (!cameras.length) {
                throw new DOMException('No camera devices found.', 'NotFoundError');
            }

            const preferredCamera = cameras.find(function (camera) {
                return /back|rear|environment/i.test(camera.label || '');
            }) || cameras[0];

            await scanner.start(preferredCamera.id, scannerConfig(), handleScanSuccess, function () {});
        }

        async function startCamera() {
            if (cameraRunning || startButton.disabled) return;

            scanHandled = false;
            startButton.disabled = true;
            startButton.textContent = 'Starting...';
            setPlaceholder('Starting the camera...', false);
            setStatus('Requesting camera access...');

            try {
                if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
                    throw new Error('Camera API is unavailable in this browser context.');
                }
                if (typeof Html5Qrcode === 'undefined') {
                    throw new Error('The QR scanner library did not load. Check the internet connection and reload the page.');
                }

                if (!scanner) scanner = new Html5Qrcode('reader', false);
                await startWithAvailableCamera();

                cameraRunning = true;
                startButton.textContent = 'Camera Active';
                stopButton.classList.remove('hidden');
                setPlaceholder('', true);
                setStatus('Camera active. Point it at a vehicle QR code.', 'success');
            } catch (error) {
                cameraRunning = false;
                startButton.disabled = false;
                startButton.textContent = 'Retry Camera';
                stopButton.classList.add('hidden');
                setPlaceholder('Camera did not start.', false);
                setStatus(describeCameraError(error), 'error');
                console.error('QR camera failed to start.', error);
            }
        }

        startButton.addEventListener('click', startCamera);
        stopButton.addEventListener('click', stopCamera);

        imageInput.addEventListener('change', async function () {
            const file = imageInput.files?.[0];
            if (!file) return;

            scanHandled = false;
            try {
                await stopCamera();
                if (!scanner) scanner = new Html5Qrcode('reader', false);
                setStatus('Scanning the selected image...');
                const decodedText = await scanner.scanFile(file, true);
                await handleScanSuccess(decodedText);
            } catch (error) {
                setStatus('No readable QR code was found in that image. Try a clearer photo.', 'error');
            } finally {
                imageInput.value = '';
            }
        });

        window.addEventListener('pagehide', function () {
            if (cameraRunning && scanner) scanner.stop().catch(function () {});
        });

        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            startButton.textContent = 'Camera Unavailable';
            startButton.disabled = true;
            setPlaceholder('Camera access is unavailable.', false);
            setStatus(describeCameraError(new Error('Camera API is unavailable in this browser context.')), 'error');
            return;
        }

        startCamera();
    });
</script>
@endsection
