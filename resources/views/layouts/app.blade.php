<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>i-Monitor - @yield('title', 'Dashboard')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-navbar.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo-navbar.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <!-- Font Awesome CDN for icon support -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" integrity="sha512-..." crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        html {
            font-size: 80%; /* Scales down rem units globally */
        }
        body,
        h1, h2, h3, h4, h5, h6,
        input, select, textarea, button {
            font-family: 'Poppins', sans-serif !important;
        }

        .logout-btn-yes {
            background-color: #1e293b;
            transition: all 0.25s ease;
        }
        .logout-btn-yes:hover {
            background-color: #000;
            transform: translateY(-1px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .logout-btn-no {
            background-color: #ffe6eb;
            color: #ff1a43;
            transition: all 0.25s ease;
        }
        .logout-btn-no:hover {
            background-color: #ffd1da;
            transform: translateY(-1px);
        }

        .logout-icon-warn {
            animation: logoutPulse 2s infinite ease-in-out;
        }
        @keyframes logoutPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .nav-sub-item {
            padding-left: 2.75rem !important;
        }

        /* ========== RESPONSIVE SIDEBAR ========== */
        /* On screens smaller than lg (1024px): sidebar becomes a fixed drawer */
        @media (max-width: 1023px) {
            #sidebar {
                position: fixed;
                top: 0;
                left: 0;
                height: 100%;
                z-index: 50;
                transform: translateX(-100%);
                transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }
            #sidebar.sidebar-open {
                transform: translateX(0);
            }
            /* Hide sidebar from flex flow on mobile so content takes full width */
            #sidebar-spacer {
                display: none;
            }
        }
        @media (min-width: 1024px) {
            #sidebar {
                position: relative;
                transform: translateX(0) !important;
            }
            #sidebar-overlay {
                display: none !important;
            }
            #sidebar-spacer {
                display: none;
            }
        }

        /* Overlay backdrop */
        #sidebar-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 40;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.3s ease;
            backdrop-filter: blur(2px);
        }
        #sidebar-overlay.overlay-visible {
            opacity: 1;
            pointer-events: auto;
        }

        /* ========== SIDEBAR LAYOUT (logo + pinned footer, no overlap) ========== */
        #sidebar {
            height: 100%;
            min-height: 0;
        }
        @media (max-width: 1023px) {
            #sidebar {
                height: 100vh;
                height: 100dvh;
            }
        }
        #sidebar .sidebar-logo {
            flex-shrink: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 0.75rem 1px;
            border-bottom: 2px solid #1e293b;
            background: linear-gradient(180deg, #0f172a 0%, #0c1222 100%);
            position: relative;

            /* Added */
            max-height: 120px;
            overflow: hidden;
        }
        #sidebar .sidebar-logo::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(96, 165, 250, 0.2), transparent);
        }
        #sidebar .logo-showcase {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 8rem;
            height: 8rem;
            border-radius: 1.25rem;
            padding: 0;
            background: transparent;
            border: none;
            box-shadow: none;
            transition: all 0.3s ease;
        }
        #sidebar .logo-showcase:hover {
            transform: translateY(-2px);
            box-shadow: none;
        }
        #sidebar .logo-showcase::before {
            display: none;
        }
        #sidebar .logo-showcase img {
            position: relative;
            z-index: 1;
            width: 8rem;
            height: 8rem;
            object-fit: contain;
            border-radius: 0.75rem;
            transition: all 0.3s ease;
        }
        #sidebar .logo-showcase:hover img {
            filter: brightness(1.1);
        }
        #sidebar .sidebar-nav {
            flex: 1 1 auto;
            min-height: 0;
            overflow-x: hidden;
            overflow-y: auto;
            overscroll-behavior: contain;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        #sidebar .sidebar-nav::-webkit-scrollbar {
            width: 0;
            height: 0;
        }
        /* Logo loading feedback removed */
        /* ========== ACTIVE NAV LINK HIGHLIGHT ========== */
        /* Subtle left accent bar + slight background lift for the selected item */
        #sidebar .sidebar-nav a.bg-slate-800 {
            position: relative;
            overflow: visible;
            background-color: rgba(15, 23, 42, 0.75);
        }
        #sidebar .sidebar-nav a.bg-slate-800::before {
            content: '';
            position: absolute;
            left: 0.5rem;
            top: 0.45rem;
            bottom: 0.45rem;
            width: 3px;
            background: linear-gradient(180deg, #60a5fa 0%, #3b82f6 100%);
            border-radius: 2px;
            box-shadow: 0 1px 6px rgba(59,130,246,0.12);
        }
        #sidebar .sidebar-nav a.bg-slate-800 svg {
            color: #60a5fa; /* ensure icon uses the same blue */
        }
        #sidebar .sidebar-footer {
            flex-shrink: 0;
            margin-top: auto;
            background-color: #0f172a;
            border-top: 1px solid #1e293b;
            padding: 0.875rem;
            z-index: 2;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        /* ========== DANGER CONFIRM BUTTON STYLES ========== */
        .maint-btn-confirm--danger {
            background: linear-gradient(180deg, #ef4444 0%, #dc2626 100%) !important;
            box-shadow: 0 2px 8px rgba(220, 38, 38, 0.35) !important;
        }
        .maint-btn-confirm--danger:hover {
            background: linear-gradient(180deg, #dc2626 0%, #b91c1c 100%) !important;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.4) !important;
            transform: translateY(-1px);
        }

        /* Shared loading feedback */
        #im-page-progress {
            position: fixed;
            inset: 0 auto auto 0;
            z-index: 10000;
            width: 0;
            height: 3px;
            opacity: 0;
            pointer-events: none;
            background: linear-gradient(90deg, #2563eb, #60a5fa, #2563eb);
            box-shadow: 0 0 10px rgba(37, 99, 235, .55);
            transition: width .22s ease, opacity .18s ease;
        }
        #im-page-progress.is-active { opacity: 1; }
        #im-page-progress.is-complete { width: 100% !important; opacity: 0; transition: width .16s ease, opacity .25s ease .12s; }
        .im-loading-spinner {
            display: inline-block;
            width: 1rem;
            height: 1rem;
            flex: 0 0 auto;
            border: 2px solid currentColor;
            border-right-color: transparent;
            border-radius: 999px;
            animation: im-loading-spin .7s linear infinite;
        }
        .im-is-submitting { cursor: wait !important; opacity: .78; }
        .im-async-loading { position: relative; min-height: 6rem; pointer-events: none; }
        .im-async-loading::after {
            content: '';
            position: absolute;
            inset: 0;
            z-index: 20;
            background: linear-gradient(105deg, rgba(248,250,252,.72) 20%, rgba(219,234,254,.82) 40%, rgba(248,250,252,.72) 60%);
            background-size: 220% 100%;
            animation: im-loading-shimmer 1.15s linear infinite;
        }
        @keyframes im-loading-spin { to { transform: rotate(360deg); } }
        @keyframes im-loading-shimmer { to { background-position: -220% 0; } }
        @media (prefers-reduced-motion: reduce) {
            #im-page-progress, #im-page-progress.is-complete { transition-duration: .01ms; }
            .im-loading-spinner, .im-async-loading::after { animation: none; }
        }
    </style>

    <link rel="stylesheet" href="{{ asset('css/imonitor-theme.css') }}?v={{ time() }}">
    <link rel="stylesheet" href="{{ asset('css/responsive-overrides.css') }}?v={{ time() }}">
    @yield('page_css')
</head>

<body class="@yield('body_class', 'bg-[#F5F6F8]') text-gray-900 antialiased h-screen overflow-y-auto">
<div id="im-page-progress" role="progressbar" aria-label="Loading page" aria-hidden="true"></div>

<!-- Scripts for modals -->

<!-- ============================================================
     GLOBAL FILE UPLOAD HELPERS (used by _document_upload_field)
     ============================================================ -->
<div id="iMonitorCameraModal" style="display:none;position:fixed;inset:0;z-index:99999;background:rgba(0,0,0,0.75);align-items:center;justify-content:center;">
    <div style="background:#fff;border-radius:1rem;max-width:36rem;width:calc(100% - 2rem);overflow:hidden;box-shadow:0 25px 60px rgba(0,0,0,0.4);">
        <div style="background:linear-gradient(135deg,#0f172a,#1e3a5f);padding:1rem 1.25rem;display:flex;align-items:center;justify-content:space-between;">
            <div>
                <h3 id="iMonitorCameraTitle" style="margin:0;font-size:1rem;font-weight:700;color:#fff;">Take Photo</h3>
                <p style="margin:0.25rem 0 0;font-size:0.75rem;color:#94a3b8;">Position the document and click Capture</p>
            </div>
            <button type="button" onclick="iMonitorCloseCamera()" style="background:rgba(255,255,255,0.1);border:none;border-radius:0.5rem;padding:0.4rem;cursor:pointer;color:#fff;display:flex;align-items:center;">
                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div style="position:relative;background:#0f172a;aspect-ratio:4/3;overflow:hidden;">
            <video id="iMonitorCameraVideo" autoplay playsinline muted style="display:block;width:100%;height:100%;object-fit:cover;"></video>
            <canvas id="iMonitorCameraCanvas" style="display:none;width:100%;height:100%;object-fit:cover;"></canvas>
        </div>
        <div id="iMonitorCameraError" style="display:none;padding:0.75rem 1rem;background:#fef2f2;color:#b91c1c;font-size:0.85rem;text-align:center;"></div>
        <div style="padding:1rem;display:flex;gap:0.75rem;justify-content:flex-end;border-top:1px solid #e5e7eb;">
            <button type="button" id="iMonitorRetakeBtn" onclick="iMonitorRetake()" style="display:none;padding:0.5rem 1rem;border:1px solid #d1d5db;border-radius:0.5rem;background:#fff;font-size:0.875rem;font-weight:600;cursor:pointer;">Retake</button>
            <button type="button" onclick="iMonitorCloseCamera()" style="padding:0.5rem 1rem;border:1px solid #d1d5db;border-radius:0.5rem;background:#fff;font-size:0.875rem;font-weight:600;cursor:pointer;">Cancel</button>
            <button type="button" id="iMonitorCaptureBtn" onclick="iMonitorCapture()" style="padding:0.5rem 1.25rem;border:none;border-radius:0.5rem;background:#1d4ed8;color:#fff;font-size:0.875rem;font-weight:600;cursor:pointer;">
                <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="display:inline;margin-right:0.3rem;vertical-align:middle;"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Capture
            </button>
            <button type="button" id="iMonitorUsePhotoBtn" onclick="iMonitorUsePhoto()" style="display:none;padding:0.5rem 1.25rem;border:none;border-radius:0.5rem;background:#059669;color:#fff;font-size:0.875rem;font-weight:600;cursor:pointer;">
                ✓ Use Photo
            </button>
        </div>
    </div>
</div>

<script>
// ============================================================
// iMonitor Global File Upload Helpers
// ============================================================
var _iMonitorCamStream  = null;
var _iMonitorCamInputId = null;
var _iMonitorCamName    = null;
var _iMonitorCapturedBlob = null;

function iMonitorFileChanged(input, name) {
    if (!input.files || !input.files.length) {
        var hint = document.querySelector('[data-file-hint-for="' + name + '"]');
        var preview = document.querySelector('[data-file-preview-for="' + name + '"]');
        if (hint) { hint.textContent = 'No file chosen'; hint.classList.remove('hidden'); }
        if (preview) preview.classList.add('hidden');
        return;
    }
    var f = input.files[0];
    var hint = document.querySelector('[data-file-hint-for="' + name + '"]');
    var preview = document.querySelector('[data-file-preview-for="' + name + '"]');
    var previewImg = document.querySelector('[data-file-preview-img="' + name + '"]');
    var previewFile = document.querySelector('[data-file-preview-file="' + name + '"]');
    var previewFilename = document.querySelector('[data-file-preview-filename="' + name + '"]');
    if (hint) { hint.textContent = f.name; hint.classList.add('hidden'); }
    if (preview) preview.classList.remove('hidden');
    if (f.type.startsWith('image/')) {
        if (previewImg) { previewImg.src = URL.createObjectURL(f); previewImg.classList.remove('hidden'); }
        if (previewFile) previewFile.classList.add('hidden');
    } else {
        if (previewFile) previewFile.classList.remove('hidden');
        if (previewImg) previewImg.classList.add('hidden');
        if (previewFilename) previewFilename.textContent = f.name;
    }
}

function iMonitorFileClear(inputId, name) {
    var input = document.getElementById(inputId);
    if (input) input.value = '';
    var hint = document.querySelector('[data-file-hint-for="' + name + '"]');
    var preview = document.querySelector('[data-file-preview-for="' + name + '"]');
    var previewImg = document.querySelector('[data-file-preview-img="' + name + '"]');
    if (hint) { hint.textContent = 'No file chosen'; hint.classList.remove('hidden'); }
    if (preview) preview.classList.add('hidden');
    if (previewImg) { previewImg.src = ''; previewImg.classList.add('hidden'); }

    var iframeWrap = document.getElementById(name + '_iframe_wrapper');
    if (iframeWrap) iframeWrap.style.display = 'none';

    var replaceHint = document.querySelector('[data-file-replace-hint-for="' + name + '"]');
    if (replaceHint) replaceHint.classList.add('hidden');
}

function iMonitorTakePhoto(inputId, name, label) {
    _iMonitorCamInputId = inputId;
    _iMonitorCamName    = name;
    _iMonitorCapturedBlob = null;

    var modal = document.getElementById('iMonitorCameraModal');
    var titleEl = document.getElementById('iMonitorCameraTitle');
    var errorEl = document.getElementById('iMonitorCameraError');
    var captureBtn = document.getElementById('iMonitorCaptureBtn');
    var useBtn = document.getElementById('iMonitorUsePhotoBtn');
    var retakeBtn = document.getElementById('iMonitorRetakeBtn');
    var video = document.getElementById('iMonitorCameraVideo');
    var canvas = document.getElementById('iMonitorCameraCanvas');

    if (titleEl) titleEl.textContent = 'Take Photo — ' + (label || name);
    if (errorEl) { errorEl.textContent = ''; errorEl.style.display = 'none'; }
    if (captureBtn) captureBtn.style.display = '';
    if (useBtn) useBtn.style.display = 'none';
    if (retakeBtn) retakeBtn.style.display = 'none';
    if (video) { video.style.display = 'block'; }
    if (canvas) canvas.style.display = 'none';

    modal.style.display = 'flex';
    document.body.style.overflow = 'hidden';

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        // Fallback: just open file picker
        iMonitorCloseCamera();
        var fi = document.getElementById(inputId);
        if (fi) { fi.accept = 'image/*'; fi.click(); }
        return;
    }

    if (_iMonitorCamStream) {
        _iMonitorCamStream.getTracks().forEach(function(t) { t.stop(); });
        _iMonitorCamStream = null;
    }

    navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } }, audio: false })
        .then(function(stream) {
            _iMonitorCamStream = stream;
            var v = document.getElementById('iMonitorCameraVideo');
            if (v) { v.srcObject = stream; v.play(); }
        })
        .catch(function(err) {
            var errorEl = document.getElementById('iMonitorCameraError');
            if (errorEl) { errorEl.textContent = 'Camera not accessible: ' + err.message + '. Use Upload File instead.'; errorEl.style.display = 'block'; }
            var captureBtn = document.getElementById('iMonitorCaptureBtn');
            if (captureBtn) captureBtn.style.display = 'none';
        });
}

function iMonitorCapture() {
    var video = document.getElementById('iMonitorCameraVideo');
    var canvas = document.getElementById('iMonitorCameraCanvas');
    if (!video || !canvas) return;

    canvas.width  = video.videoWidth  || 1280;
    canvas.height = video.videoHeight || 720;
    canvas.getContext('2d').drawImage(video, 0, 0);

    canvas.toBlob(function(blob) {
        _iMonitorCapturedBlob = blob;
        video.style.display = 'none';
        canvas.style.display = 'block';
        var captureBtn = document.getElementById('iMonitorCaptureBtn');
        var useBtn = document.getElementById('iMonitorUsePhotoBtn');
        var retakeBtn = document.getElementById('iMonitorRetakeBtn');
        if (captureBtn) captureBtn.style.display = 'none';
        if (useBtn) useBtn.style.display = '';
        if (retakeBtn) retakeBtn.style.display = '';
    }, 'image/jpeg', 0.92);
}

function iMonitorRetake() {
    _iMonitorCapturedBlob = null;
    var video = document.getElementById('iMonitorCameraVideo');
    var canvas = document.getElementById('iMonitorCameraCanvas');
    var captureBtn = document.getElementById('iMonitorCaptureBtn');
    var useBtn = document.getElementById('iMonitorUsePhotoBtn');
    var retakeBtn = document.getElementById('iMonitorRetakeBtn');
    if (video) video.style.display = 'block';
    if (canvas) canvas.style.display = 'none';
    if (captureBtn) captureBtn.style.display = '';
    if (useBtn) useBtn.style.display = 'none';
    if (retakeBtn) retakeBtn.style.display = 'none';
}

function iMonitorUsePhoto() {
    if (!_iMonitorCapturedBlob || !_iMonitorCamInputId) return;
    var fileName = 'photo_' + Date.now() + '.jpg';
    var file = new File([_iMonitorCapturedBlob], fileName, { type: 'image/jpeg' });
    var dt = new DataTransfer();
    dt.items.add(file);
    var input = document.getElementById(_iMonitorCamInputId);
    if (input) {
        input.files = dt.files;
        iMonitorFileChanged(input, _iMonitorCamName);
    }
    iMonitorCloseCamera();
}

function iMonitorCloseCamera() {
    if (_iMonitorCamStream) {
        _iMonitorCamStream.getTracks().forEach(function(t) { t.stop(); });
        _iMonitorCamStream = null;
    }
    var modal = document.getElementById('iMonitorCameraModal');
    if (modal) modal.style.display = 'none';
    document.body.style.overflow = '';
    _iMonitorCapturedBlob = null;
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        var modal = document.getElementById('iMonitorCameraModal');
        if (modal && modal.style.display !== 'none') iMonitorCloseCamera();
    }
});
</script>

<script>
(function () {
    const variants = ['danger', 'warning', 'success', 'info'];
    const icons = {
        danger: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/></svg>',
        trash: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18m-2 0-.87 13.14A2 2 0 0 1 16.14 21H7.86a2 2 0 0 1-1.99-1.86L5 6m5 5v6m4-6v6m1-11V4a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v2"/></svg>',
        warning: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 1 0 0-4h14a2 2 0 1 0 0 4M5 8v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8m-9 4h4"/></svg>',
        success: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7"/></svg>',
        info: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 11v5m0-8h.01"/></svg>'
    };
    let activeDialog = null;

    function dialogElements() {
        return {
            modal: document.getElementById('appDialog'),
            panel: document.getElementById('appDialogPanel'),
            icon: document.getElementById('appDialogIcon'),
            title: document.getElementById('appDialogTitle'),
            message: document.getElementById('appDialogMessage'),
            record: document.getElementById('appDialogRecord'),
            cancel: document.getElementById('appDialogCancel'),
            confirm: document.getElementById('appDialogConfirm')
        };
    }

    function finishDialog(result) {
        if (!activeDialog) return;

        const elements = dialogElements();
        const current = activeDialog;
        activeDialog = null;
        elements.modal.classList.add('hidden');
        elements.modal.setAttribute('aria-hidden', 'true');

        if (current.addedBodyLock) {
            document.body.classList.remove('overflow-hidden');
        }

        if (current.previousFocus && current.previousFocus.isConnected) {
            current.previousFocus.focus({ preventScroll: true });
        }

        current.resolve(result);
    }

    function confirmDialog(options = {}) {
        if (activeDialog) {
            finishDialog(false);
        }

        const elements = dialogElements();
        if (!elements.modal) {
            return Promise.resolve(false);
        }

        const variant = variants.includes(options.variant) ? options.variant : 'info';
        elements.title.textContent = options.title || 'Confirm action?';
        elements.message.textContent = options.message || 'Are you sure you want to continue?';
        elements.cancel.textContent = options.cancelText || 'Cancel';
        elements.confirm.textContent = options.confirmText || 'Confirm';
        const destructiveText = `${options.title || ''} ${options.confirmText || ''}`.toLowerCase();
        const iconName = options.icon || (variant === 'danger' && (destructiveText.includes('delete') || destructiveText.includes('remove')) ? 'trash' : variant);
        elements.icon.innerHTML = icons[iconName] || icons[variant];

        const record = options.record || '';
        elements.record.textContent = record;
        elements.record.classList.toggle('hidden', !record);

        variants.forEach((name) => elements.modal.classList.remove(`app-dialog--${name}`));
        elements.modal.classList.add(`app-dialog--${variant}`);
        elements.modal.classList.remove('hidden');
        elements.modal.setAttribute('aria-hidden', 'false');

        return new Promise((resolve) => {
            activeDialog = {
                resolve,
                variant,
                previousFocus: document.activeElement,
                addedBodyLock: !document.body.classList.contains('overflow-hidden')
            };

            document.body.classList.add('overflow-hidden');
            window.setTimeout(() => {
                const safestButton = variant === 'danger' || variant === 'warning'
                    ? elements.cancel
                    : elements.confirm;
                safestButton.focus({ preventScroll: true });
            }, 30);
        });
    }

    function inferVariant(form, confirmText) {
        const explicit = form.dataset.confirmVariant || form.dataset.type;
        if (variants.includes(explicit)) return explicit;

        const normalized = String(confirmText || '').toLowerCase();
        if (normalized.includes('delete') || normalized.includes('remove') || normalized.includes('discard')) return 'danger';
        if (normalized.includes('archive') || normalized.includes('logout') || normalized.includes('log out')) return 'warning';
        if (normalized.includes('approve') || normalized.includes('restore') || normalized.includes('received')) return 'success';
        return 'info';
    }

    function confirmForm(form) {
        const confirmText = form.dataset.confirmText || 'Confirm';
        return confirmDialog({
            title: form.dataset.confirmTitle || form.dataset.title || 'Confirm action?',
            message: form.dataset.confirmMessage || form.dataset.message || 'Are you sure you want to continue?',
            confirmText,
            cancelText: form.dataset.cancelText || 'Cancel',
            variant: inferVariant(form, confirmText),
            icon: form.dataset.confirmIcon || '',
            record: form.dataset.record || form.dataset.badge || ''
        });
    }

    window.AppDialog = Object.freeze({ confirm: confirmDialog });

    window.showToast = function (message, type = 'success') {
        const container = document.getElementById('appToastContainer');
        if (!container) return;

        const variants = {
            success: {
                className: 'im-toast--success',
                role: 'status',
                fallback: 'Action completed.',
                icon: '<svg class="im-toast__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 12 2 2 4-4m6 2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>'
            },
            error: {
                className: 'im-toast--error',
                role: 'alert',
                fallback: 'Something went wrong.',
                icon: '<svg class="im-toast__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>'
            },
            warning: {
                className: 'im-toast--warning',
                role: 'alert',
                fallback: 'Please review this information.',
                icon: '<svg class="im-toast__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9.303 3.376c.866 1.5-.217 3.374-1.948 3.374H4.645c-1.73 0-2.813-1.874-1.948-3.374L10.052 3.38c.865-1.5 3.03-1.5 3.896 0l7.355 12.746ZM12 16.5h.008v.008H12V16.5Z"/></svg>'
            },
            info: {
                className: 'im-toast--info',
                role: 'status',
                fallback: 'Information updated.',
                icon: '<svg class="im-toast__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25 12 10.5m0 0 .75.75M12 10.5v4.5m0 6a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm.008-13.5H12v.008h.008V7.5Z"/></svg>'
            }
        };
        const variant = variants[type] || variants.info;
        const toast = document.createElement('div');
        toast.className = `im-toast ${variant.className}`;
        toast.setAttribute('role', variant.role);
        toast.innerHTML = variant.icon;

        const text = document.createElement('span');
        text.textContent = String(message || variant.fallback);
        toast.appendChild(text);
        container.appendChild(toast);

        window.setTimeout(() => {
            toast.classList.add('im-toast--hide');
            window.setTimeout(() => toast.remove(), 300);
        }, 3500);
    };

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('form.confirm-action, form[data-confirm-message]')) return;

        if (form.dataset.appDialogConfirmed === 'true') {
            delete form.dataset.appDialogConfirmed;
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();
        const submitter = event.submitter;

        confirmForm(form).then((confirmed) => {
            if (!confirmed) return;
            form.dataset.appDialogConfirmed = 'true';
            if (submitter && form.requestSubmit) {
                form.requestSubmit(submitter);
            } else if (form.requestSubmit) {
                form.requestSubmit();
            } else {
                form.submit();
            }
        });
    }, true);

    document.addEventListener('click', function (event) {
        if (event.target.closest('[data-app-dialog-cancel]')) finishDialog(false);
        if (event.target.closest('[data-app-dialog-confirm]')) finishDialog(true);
    });

    document.addEventListener('keydown', function (event) {
        if (!activeDialog) return;

        const elements = dialogElements();
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopImmediatePropagation();
            finishDialog(false);
            return;
        }

        if (event.key === 'Enter') {
            if (activeDialog.variant === 'danger') {
                event.preventDefault();
                event.stopImmediatePropagation();
                return;
            }
            if (document.activeElement !== elements.cancel) {
                event.preventDefault();
                event.stopImmediatePropagation();
                finishDialog(true);
            }
            return;
        }

        if (event.key !== 'Tab') return;
        const focusable = Array.from(elements.panel.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'));
        if (focusable.length === 0) {
            event.preventDefault();
            elements.panel.focus();
            return;
        }

        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (!elements.panel.contains(document.activeElement)) {
            event.preventDefault();
            (event.shiftKey ? last : first).focus();
        } else if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    }, true);
})();
</script>

<form id="logout-form" action="{{ route('logout') }}" method="POST" class="confirm-action hidden" data-confirm-title="Log out?" data-confirm-message="You will need to sign in again." data-confirm-text="Log out" data-cancel-text="Cancel" data-confirm-variant="warning">
    @csrf
</form>

<!-- SIDEBAR OVERLAY (mobile/tablet) -->
<div id="sidebar-overlay" onclick="closeSidebar()"></div>

<!-- MAIN WRAPPER -->
<div id="main-wrapper" class="flex h-screen overflow-hidden transition-all duration-500">

    <!-- SIDEBAR (role‑based, with LARGER ICONS) -->
    <aside id="sidebar" class="w-64 text-white flex-shrink-0 flex flex-col min-h-0 h-full transition-all duration-300 ease-in-out" style="background: linear-gradient(180deg, #0f172a 0%, #0c1222 100%);">
        <button type="button" class="im-drawer-close" onclick="closeSidebar()" aria-label="Close navigation menu">&times;</button>

        <!-- LOGO -->
        <div class="sidebar-logo">
            <div class="logo-showcase">
                <img src="{{ asset('images/logo-navbar.png') }}" alt="i-Monitor">
            </div>
        </div>

        <!-- NAVIGATION -->
        <nav class="sidebar-nav px-3 py-4 space-y-0.5">
    @php
        $role = auth()->user()->currentRole();
        $navLink = fn (bool $active) => 'flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors ' . ($active ? 'bg-slate-800 text-blue-400' : 'text-slate-300 hover:bg-slate-800 hover:text-white');
        $navIcon = 'h-5 w-5 flex-shrink-0';
    @endphp

    @if(in_array($role, ['fuel_staff', 'driver', 'department_head']))

    {{-- ════════════════════════════════════════════ --}}
    {{-- FUEL STAFF SIDEBAR                            --}}
    {{-- ════════════════════════════════════════════ --}}
    @if($role === 'fuel_staff')

    {{-- ── Overview ───────────────────────────────── --}}
    <a href="{{ route('fuel.dashboard') }}" class="{{ $navLink(request()->routeIs('fuel.dashboard')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
        Dashboard
    </a>

    {{-- ── Fuel Management ────────────────────────── --}}
    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Fuel Management</p>
    <a href="{{ route('fuel.assets.index') }}" class="{{ $navLink(request()->routeIs('fuel.assets.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="3" y1="22" x2="15" y2="22"/>
            <path d="M4 9h8"/>
            <path d="M14 22V4a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v18"/>
            <path d="M14 13h2a2 2 0 0 1 2 2v2a2 2 0 0 0 2 2h0a2 2 0 0 0 2-2V9.83a2 2 0 0 0-.59-1.42L18 5"/>
        </svg>
        Managed Assets
    </a>
    <a href="{{ route('fuel.withdrawal-slip.index') }}" class="{{ $navLink(request()->routeIs('fuel.withdrawal-slip.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Withdrawal Slip
        @if(($sidebarCounts['withdrawal_slips'] ?? 0) > 0)
            <span class="ml-auto inline-flex min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold leading-none text-slate-950" aria-label="{{ $sidebarCounts['withdrawal_slips'] }} pending withdrawal slips">{{ $sidebarCounts['withdrawal_slips'] > 99 ? '99+' : $sidebarCounts['withdrawal_slips'] }}</span>
        @endif
    </a>
    <a href="{{ route('fuel.records.index') }}" class="{{ $navLink(request()->routeIs('fuel.records.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
        Fuel Records
    </a>
    <a href="{{ route('fuel.reports.index') }}" class="{{ $navLink(request()->routeIs('fuel.reports.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Fuel Reports
    </a>

    {{-- ── Other ──────────────────────────────────── --}}
    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Other</p>
    <a href="{{ route('notifications.index') }}" class="{{ $navLink(request()->routeIs('notifications.*')) }} relative">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        <span class="flex-1 flex items-center justify-between">Notifications <span id="sidebar-notif-badge" class="hidden ml-2 items-center gap-1.5 text-xs font-bold text-white"><span class="h-2.5 w-2.5 rounded-full bg-rose-500 shadow-[0_0_6px_rgba(244,63,94,0.65)]" aria-hidden="true"></span><span class="sidebar-notif-count"></span></span></span>
    </a>

    @endif

    {{-- ════════════════════════════════════════════ --}}
    {{-- DRIVER SIDEBAR                               --}}
    {{-- ════════════════════════════════════════════ --}}
    @if($role === 'driver')

    {{-- ── Overview ───────────────────────────────── --}}
    <a href="{{ route('fuel.dashboard') }}" class="{{ $navLink(request()->routeIs('fuel.dashboard')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
        Dashboard
    </a>

    {{-- ── Vehicle Registry ───────────────────────── --}}
    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Vehicle Registry</p>
    <a href="{{ route('driver.my-vehicles') }}" class="{{ $navLink(request()->routeIs('driver.my-vehicles*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
            <circle cx="7" cy="17" r="2"/>
            <path d="M9 17h6"/>
            <circle cx="17" cy="17" r="2"/>
        </svg>
        My Vehicles
    </a>
    <a href="{{ route('driver.defects.index') }}" class="{{ $navLink(request()->routeIs('driver.defects.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
            <line x1="12" y1="9" x2="12" y2="13"/>
            <line x1="12" y1="17" x2="12.01" y2="17"/>
        </svg>
        Defect Records
    </a>

    {{-- ── Fuel Management ────────────────────────── --}}
    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Fuel Management</p>
    <a href="{{ route('fuel.withdrawal-slip.index') }}" class="{{ $navLink(request()->routeIs('fuel.withdrawal-slip.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Withdrawal Slip
    </a>

    {{-- ── Other ──────────────────────────────────── --}}
    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Other</p>
    <a href="{{ route('notifications.index') }}" class="{{ $navLink(request()->routeIs('notifications.*')) }} relative">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        <span class="flex-1 flex items-center justify-between">Notifications <span id="sidebar-notif-badge" class="hidden ml-2 items-center gap-1.5 text-xs font-bold text-white"><span class="h-2.5 w-2.5 rounded-full bg-rose-500 shadow-[0_0_6px_rgba(244,63,94,0.65)]" aria-hidden="true"></span><span class="sidebar-notif-count"></span></span></span>
    </a>

    @endif

    {{-- ════════════════════════════════════════════ --}}
    {{-- DEPARTMENT HEAD SIDEBAR                      --}}
    {{-- ════════════════════════════════════════════ --}}
    @if($role === 'department_head')

    {{-- ── Overview ───────────────────────────────── --}}
    <a href="{{ route('fuel.dashboard') }}" class="{{ $navLink(request()->routeIs('fuel.dashboard')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
        Dashboard
    </a>

    {{-- ── User Management ────────────────────────── --}}
    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">User Management</p>
    <a href="{{ route('department-head.drivers.index') }}" class="{{ $navLink(request()->routeIs('department-head.drivers.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        Manage Drivers
    </a>

    {{-- ── Vehicle Registry ───────────────────────── --}}
    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Vehicle Registry</p>
    <a href="{{ route('driver.my-vehicles') }}" class="{{ $navLink(request()->routeIs('driver.my-vehicles*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
            <circle cx="7" cy="17" r="2"/>
            <path d="M9 17h6"/>
            <circle cx="17" cy="17" r="2"/>
        </svg>
        My Vehicles
    </a>
    <a href="{{ route('driver.defects.index') }}" class="{{ $navLink(request()->routeIs('driver.defects.*') || request()->routeIs('department-head.defects.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
            <line x1="12" y1="9" x2="12" y2="13"/>
            <line x1="12" y1="17" x2="12.01" y2="17"/>
        </svg>
        Defect Records
        @if(($sidebarCounts['maintenance'] ?? 0) > 0)
            <span class="ml-auto inline-flex min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold leading-none text-slate-950" aria-label="{{ $sidebarCounts['maintenance'] }} pending defect requests">{{ $sidebarCounts['maintenance'] > 99 ? '99+' : $sidebarCounts['maintenance'] }}</span>
        @endif
    </a>

    {{-- ── Fuel Management ────────────────────────── --}}
    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Fuel Management</p>
    <a href="{{ route('fuel.withdrawal-slip.index') }}" class="{{ $navLink(request()->routeIs('fuel.withdrawal-slip.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Withdrawal Slip
        @if(($sidebarCounts['withdrawal_slips'] ?? 0) > 0)
            <span class="ml-auto inline-flex min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold leading-none text-slate-950" aria-label="{{ $sidebarCounts['withdrawal_slips'] }} pending withdrawal slips">{{ $sidebarCounts['withdrawal_slips'] > 99 ? '99+' : $sidebarCounts['withdrawal_slips'] }}</span>
        @endif
    </a>
    <a href="{{ route('fuel.records.index') }}" class="{{ $navLink(request()->routeIs('fuel.records.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
        Fuel Records
    </a>

    {{-- ── Other ──────────────────────────────────── --}}
    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Other</p>
    <a href="{{ route('notifications.index') }}" class="{{ $navLink(request()->routeIs('notifications.*')) }} relative">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        <span class="flex-1 flex items-center justify-between">Notifications <span id="sidebar-notif-badge" class="hidden ml-2 items-center gap-1.5 text-xs font-bold text-white"><span class="h-2.5 w-2.5 rounded-full bg-rose-500 shadow-[0_0_6px_rgba(244,63,94,0.65)]" aria-hidden="true"></span><span class="sidebar-notif-count"></span></span></span>
    </a>

    @endif

    @else
    {{-- ══════════════════════════════════════════ --}}
    {{-- ADMIN / STAFF SIDEBAR                      --}}
    {{-- ══════════════════════════════════════════ --}}

    <a href="{{ route('dashboard') }}" class="{{ $navLink(request()->routeIs('dashboard')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
        Dashboard
    </a>

    {{-- ── User Management ─────────────────────── --}}
    @if($role === 'admin')
    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">User Management</p>
    <a href="{{ route('users.index') }}" class="{{ $navLink(request()->routeIs('users.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
        Staff &amp; Admin
    </a>
    <a href="{{ route('department-users.index') }}" class="{{ $navLink(request()->routeIs('department-users.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
        Department Heads
    </a>
    @endif

    {{-- ── Vehicle Registry ─────────────────────── --}}
    @if($role === 'admin' || $role === 'staff1')
    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Vehicle Registry</p>
    <a href="{{ route('vehicles.index') }}" class="{{ $navLink(request()->routeIs('vehicles.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
            <circle cx="7" cy="17" r="2"/>
            <path d="M9 17h6"/>
            <circle cx="17" cy="17" r="2"/>
        </svg>
        Vehicles
    </a>
    <a href="{{ route('vehicle-documents.index') }}" class="{{ $navLink(request()->routeIs('vehicle-documents.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
        Registry
    </a>
    <a href="{{ route('scanner.index') }}" class="{{ $navLink(request()->routeIs('scanner.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1v-2a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
        QR Code Scanner
    </a>
    @endif

    {{-- ── Maintenance ──────────────────────────── --}}
    @if($role === 'admin' || $role === 'staff2')
    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Maintenance</p>
    <a href="{{ route('maintenance.index') }}" class="{{ $navLink(request()->routeIs('maintenance.index')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
        </svg>
        Maintenance
        @if(($sidebarCounts['unpaid_maintenance'] ?? 0) > 0)
            <span class="ml-auto inline-flex min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold leading-none text-slate-950" aria-label="{{ $sidebarCounts['unpaid_maintenance'] }} unpaid maintenance records">{{ $sidebarCounts['unpaid_maintenance'] > 99 ? '99+' : $sidebarCounts['unpaid_maintenance'] }}</span>
        @endif
    </a>
    <a href="{{ route('maintenance.defect-requests') }}" class="{{ $navLink(request()->routeIs('maintenance.defect-requests')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
            <line x1="12" y1="9" x2="12" y2="13"/>
            <line x1="12" y1="17" x2="12.01" y2="17"/>
        </svg>
        Maintenance Requests
        @if(($sidebarCounts['maintenance'] ?? 0) > 0)
            <span class="ml-auto inline-flex min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold leading-none text-slate-950" aria-label="{{ $sidebarCounts['maintenance'] }} pending maintenance requests">{{ $sidebarCounts['maintenance'] > 99 ? '99+' : $sidebarCounts['maintenance'] }}</span>
        @endif
    </a>
    @endif

    {{-- ── Fuel Management ──────────────────────── --}}
    @if($role === 'admin')
    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Fuel Management</p>
    <a href="{{ route('fuel.assets.index') }}" class="{{ $navLink(request()->routeIs('fuel.assets.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <line x1="3" y1="22" x2="15" y2="22"/>
            <path d="M4 9h8"/>
            <path d="M14 22V4a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v18"/>
            <path d="M14 13h2a2 2 0 0 1 2 2v2a2 2 0 0 0 2 2h0a2 2 0 0 0 2-2V9.83a2 2 0 0 0-.59-1.42L18 5"/>
        </svg>
        Fuel Assets
    </a>
    <a href="{{ route('fuel.records.index') }}" class="{{ $navLink(request()->routeIs('fuel.records.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
        Fuel Records
    </a>
    <a href="{{ route('fuel.withdrawal-slip.index') }}" class="{{ $navLink(request()->routeIs('fuel.withdrawal-slip.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Withdrawal Slips
        @if(($sidebarCounts['withdrawal_slips'] ?? 0) > 0)
            <span class="ml-auto inline-flex min-w-5 items-center justify-center rounded-full bg-amber-400 px-1.5 py-0.5 text-[10px] font-bold leading-none text-slate-950" aria-label="{{ $sidebarCounts['withdrawal_slips'] }} pending withdrawal slips">{{ $sidebarCounts['withdrawal_slips'] > 99 ? '99+' : $sidebarCounts['withdrawal_slips'] }}</span>
        @endif
    </a>
    <a href="{{ route('fuel.reports.index') }}" class="{{ $navLink(request()->routeIs('fuel.reports.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Fuel Reports
    </a>
    @endif

    {{-- ── Other ────────────────────────────────── --}}
    <p class="px-3 pt-4 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-500">Other</p>

    @if($role === 'staff1')
    <a href="{{ route('notifications.index') }}" class="{{ $navLink(request()->routeIs('notifications.*')) }} relative">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        <span class="flex-1 flex items-center justify-between">Reminders <span id="sidebar-notif-badge" class="hidden ml-2 items-center gap-1.5 text-xs font-bold text-white"><span class="h-2.5 w-2.5 rounded-full bg-rose-500 shadow-[0_0_6px_rgba(244,63,94,0.65)]" aria-hidden="true"></span><span class="sidebar-notif-count"></span></span></span>
    </a>
    @endif

    @if(in_array($role, ['admin', 'staff1', 'staff2']))
    <a href="{{ route('reports.index') }}" class="{{ $navLink(request()->routeIs('reports.*')) }}">
        <svg class="{{ $navIcon }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Reports
    </a>
    @endif
    @endif
</nav>

        <!-- USER PROFILE (pinned bottom) -->
        <div class="sidebar-footer space-y-3">
            @php $__au = auth()->user(); $__ar = $__au->currentRole(); @endphp

            <div class="relative" id="sidebarUserCardWrap">
                <button type="button" id="sidebarUserCardBtn" class="w-full flex items-center gap-3 min-w-0 rounded-lg bg-slate-800/60 px-2 py-2 hover:bg-slate-700/80 transition-colors group" title="Account menu">
                    <div class="w-9 h-9 flex-shrink-0 rounded-full bg-gradient-to-br from-blue-500 to-blue-700 flex items-center justify-center text-white text-sm font-bold shadow-md ring-2 ring-blue-400/30 group-hover:ring-blue-300/50">
                        {{ substr($__au->name, 0, 1) }}
                    </div>
                    <div class="min-w-0 flex-1 text-left">
                        <p class="text-sm font-medium text-white truncate group-hover:text-blue-100">{{ $__au->name }}</p>
                        <p class="text-xs text-slate-400 truncate group-hover:text-slate-300">
                            @if($__ar === "admin") Administrator
                            @elseif($__ar === "staff1") Staff &middot; Registration
                            @elseif($__ar === "staff2") Staff &middot; Maintenance
                            @elseif($__ar === "fuel_staff") Fuel Staff
                            @elseif($__ar === "driver") Driver
                            @elseif($__ar === "department_head") Department Head
                            @endif
                            @if($__au->canSwitchRole())
                            <span class="ml-1 inline-flex items-center rounded px-1 py-0.5 text-[10px] font-semibold bg-blue-900/60 text-blue-300 ring-1 ring-blue-700/50">DUAL</span>
                            @endif
                        </p>
                    </div>
                    <svg id="sidebarChevron" class="h-4 w-4 flex-shrink-0 text-slate-500 group-hover:text-slate-300 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                <div id="sidebarUserDropdown" class="hidden absolute left-0 right-0 rounded-lg bg-slate-800 border border-slate-700 shadow-2xl overflow-hidden" style="bottom: calc(100% + 8px); left: 0; right: 0; z-index: 50;">
                    @if($__au->canSwitchRole())
                    <div class="px-4 pt-2.5 pb-1">
                        <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Switch Role</p>
                    </div>
                    @foreach($__au->availableRoles() as $__sr)
                        @if($__sr !== $__ar)
                        <form method="POST" action="{{ route('switch-role') }}">
                            @csrf
                            <input type="hidden" name="role" value="{{ $__sr }}">
                            <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2.5 text-sm font-medium text-blue-300 hover:bg-blue-600/20 hover:text-white transition-colors cursor-pointer text-left">
                                <svg class="h-4 w-4 text-blue-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                <span>Switch to {{ $__sr === "admin" ? "Administrator" : "Department Head" }}</span>
                            </button>
                        </form>
                        @endif
                    @endforeach
                    <div class="border-t border-slate-700/80 my-1"></div>
                    @endif

                    <a href="{{ route('settings.index') }}" class="flex items-center gap-2.5 px-4 py-2.5 text-sm text-slate-300 hover:bg-slate-700 hover:text-white transition-colors">
                        <svg class="h-4 w-4 text-slate-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Account Settings</span>
                    </a>
                </div>
            </div>

            <button type="button" id="logoutSidebarBtn" class="w-full flex items-center justify-center gap-2 px-3 py-2.5 border border-slate-600 rounded-lg text-sm font-semibold text-slate-200 bg-slate-800 hover:bg-red-950/40 hover:text-red-300 hover:border-red-500/40 transition-all duration-200 group cursor-pointer">
                <svg class="h-5 w-5 flex-shrink-0 text-slate-400 group-hover:text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                Logout
            </button>
        </div>
    </aside>

    <!-- MAIN CONTENT AREA -->
    <div class="flex-1 flex flex-col">
        @hasSection('hide_app_header')
        <header class="im-app-topbar im-app-topbar--profile bg-white shadow-sm flex items-center justify-between px-4 py-2">
            <button type="button" id="mobileMenuBtn" class="p-2 rounded-lg text-gray-600" aria-label="Open navigation menu">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <span class="im-app-topbar__user">{{ auth()->user()->name }}</span>
            <img src="{{ asset('images/orglogo.png') }}" alt="GSO Logo" width="32" height="32" class="h-8 w-8 rounded-full object-cover">
        </header>
        @else
        <header class="im-app-topbar bg-white shadow-sm h-16 flex items-center justify-between px-6 z-10 py-2">
            <div class="flex items-center">
                <button id="mobileMenuBtn"
                        class="lg:hidden mr-3 flex-shrink-0 p-2 -ml-1 rounded-lg text-gray-500 hover:text-gray-700 hover:bg-gray-100 transition-colors"
                        aria-label="Open navigation menu">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h1 class="text-2xl font-bold text-gray-800">
                    <span class="hidden sm:inline">Vehicle Transaction and Maintenance Tracking</span>
                    <span class="sm:hidden">i-Monitor</span>
                </h1>
            </div>
            <div class="im-app-topbar__identity flex items-center gap-3 ml-auto">
                <span class="im-app-topbar__user">{{ auth()->user()->name }}</span>
                <div class="text-sm text-slate-700 font-semibold whitespace-nowrap">GSO Carmen</div>
                <img src="{{ asset('images/orglogo.png') }}" alt="GSO Logo" width="32" height="32" class="h-8 w-8 rounded-full object-cover shadow-sm border border-gray-200">
            </div>
        </header>
        @endif

        <main class="flex-1 overflow-y-auto overflow-x-hidden @yield('main_class', 'bg-gray-50') @yield('main_padding', 'p-6')">
            <div class="max-w-7xl mx-auto w-full space-y-6 min-w-0">
                @yield('content')
            </div>
        </main>
    </div>
</div>

@php
    $flashType = collect(['success', 'error', 'warning', 'info', 'status'])
        ->first(fn (string $type) => session()->has($type));
    $flashMessage = $flashType ? session($flashType) : null;
    $toastType = $flashType === 'status' ? 'info' : $flashType;
@endphp
<div id="appToastContainer" class="im-toast-container" aria-live="polite" aria-atomic="true">
    @if($flashMessage)
        <div id="im-toast"
             class="im-toast im-toast--{{ $toastType }}"
             role="{{ in_array($toastType, ['error', 'warning'], true) ? 'alert' : 'status' }}">
            @if($toastType === 'success')
                <svg class="im-toast__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            @elseif($toastType === 'error')
                <svg class="im-toast__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            @elseif($toastType === 'warning')
                <svg class="im-toast__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9.303 3.376c.866 1.5-.217 3.374-1.948 3.374H4.645c-1.73 0-2.813-1.874-1.948-3.374L10.052 3.38c.865-1.5 3.03-1.5 3.896 0l7.355 12.746ZM12 16.5h.008v.008H12V16.5Z"/></svg>
            @else
                <svg class="im-toast__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25 12 10.5m0 0 .75.75M12 10.5v4.5m0 6a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm.008-13.5H12v.008h.008V7.5Z"/></svg>
            @endif
            <span>{{ $flashMessage }}</span>
        </div>
    @endif
</div>

<script>
    // ===================== NOTIFICATION COUNT =====================
    function updateNotificationCount() {
        @if(auth()->user() && in_array(auth()->user()->currentRole(), ['staff1', 'fuel_staff', 'driver', 'department_head']))
        fetch('{{ route("notifications.unread-count") }}')
            .then(response => response.json())
            .then(data => {
                const badge = document.getElementById('sidebar-notif-badge');
                if (badge) {
                    if (data.count > 0) {
                        const count = badge.querySelector('.sidebar-notif-count');
                        if (count) count.textContent = data.count > 99 ? '99+' : data.count;
                        badge.classList.remove('hidden');
                        badge.classList.add('inline-flex');
                    } else {
                        badge.classList.add('hidden');
                        badge.classList.remove('inline-flex');
                    }
                }
            })
            .catch(err => console.error('Failed to fetch notification count:', err));
        @endif
    }

    // Fetch count on page load
    document.addEventListener('DOMContentLoaded', function() {
        updateNotificationCount();
        // Update every 30 seconds
        setInterval(updateNotificationCount, 30000);
    });

    // ===================== SIDEBAR TOGGLE =====================
    const sidebar        = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebar-overlay');

    function openSidebar() {
        sidebar.classList.add('sidebar-open');
        sidebarOverlay.classList.add('overlay-visible');
        document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
        sidebar.classList.remove('sidebar-open');
        sidebarOverlay.classList.remove('overlay-visible');
        document.body.style.overflow = '';
    }

    // ===================== EVENT LISTENERS =====================
    document.addEventListener('DOMContentLoaded', function() {

        const flashToast = document.getElementById('im-toast');
        if (flashToast) {
            window.setTimeout(function() {
                flashToast.classList.add('im-toast--hide');
                window.setTimeout(function() {
                    flashToast.remove();
                }, 300);
            }, 3000);
        }

        // Hamburger button
        const menuBtn = document.getElementById('mobileMenuBtn');
        if (menuBtn) {
            menuBtn.addEventListener('click', openSidebar);
        }

        // Close sidebar when any nav link is clicked (mobile UX)
        sidebar.querySelectorAll('a').forEach(function(link) {
            link.addEventListener('click', function() {
                if (window.innerWidth < 1024) closeSidebar();
            });
        });

        // Sidebar logout button opens the unified confirm modal
        const logoutBtn = document.getElementById('logoutSidebarBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', function(e) {
                e.preventDefault();
                if (window.innerWidth < 1024) closeSidebar();
                const form = document.getElementById('logout-form');
                if (form) {
                    form.requestSubmit();
                }
            });
        }

        // Escape closes the mobile sidebar when no higher-priority dialog handles it.
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                if (typeof closeSidebar === 'function') {
                    closeSidebar();
                }
            }
        });

        // On resize to desktop, always reset sidebar state
        window.addEventListener('resize', function() {
            if (window.innerWidth >= 1024) {
                closeSidebar();
                document.body.style.overflow = '';
            }
        });
        // Logo loading feedback removed; no JS handler for logo animation

        // Automatically submit list searches after the user pauses typing.
        // Modal/dropdown searches use different field names and continue to
        // filter their visible options locally without a page reload.
        document.querySelectorAll('input[name="search"]:not([data-manual-live-search]), input[name="ws_search"]:not([data-manual-live-search])').forEach(function(input) {
            const form = input.closest('form');
            if (!form || String(form.method).toLowerCase() !== 'get') return;

            let debounceTimer = null;
            let isComposing = false;
            const focusKey = 'im-live-search-focus:' + window.location.pathname + ':' + input.name;

            if (sessionStorage.getItem(focusKey) === '1') {
                sessionStorage.removeItem(focusKey);
                window.requestAnimationFrame(function() {
                    input.focus();
                    const end = input.value.length;
                    input.setSelectionRange(end, end);
                });
            }

            function submitLiveSearch() {
                window.clearTimeout(debounceTimer);
                sessionStorage.setItem(focusKey, '1');
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.submit();
                }
            }

            input.addEventListener('compositionstart', function() {
                isComposing = true;
                window.clearTimeout(debounceTimer);
            });

            input.addEventListener('compositionend', function() {
                isComposing = false;
                debounceTimer = window.setTimeout(submitLiveSearch, 400);
            });

            input.addEventListener('input', function() {
                if (isComposing) return;
                window.clearTimeout(debounceTimer);
                debounceTimer = window.setTimeout(submitLiveSearch, 400);
            });

            form.addEventListener('submit', function() {
                window.clearTimeout(debounceTimer);
            });
        });
    });
</script>

<script src="{{ asset('js/live-search.js') }}"></script>

@yield('scripts')
<script>
(function () {
    var btn = document.getElementById('sidebarUserCardBtn');
    var dropdown = document.getElementById('sidebarUserDropdown');
    var chevron = document.getElementById('sidebarChevron');
    if (!btn || !dropdown) return;
    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        var hidden = dropdown.classList.contains('hidden');
        dropdown.classList.toggle('hidden', !hidden);
        if (chevron) chevron.style.transform = hidden ? 'rotate(180deg)' : '';
    });
    document.addEventListener('click', function () {
        dropdown.classList.add('hidden');
        if (chevron) chevron.style.transform = '';
    });
    dropdown.addEventListener('click', function (e) { e.stopPropagation(); });
})();
</script>
@stack('scripts')

<div id="appDialog" class="app-dialog hidden app-dialog--info" role="dialog" aria-modal="true" aria-hidden="true" aria-labelledby="appDialogTitle" aria-describedby="appDialogMessage">
    <div class="app-dialog__backdrop" data-app-dialog-cancel></div>
    <div id="appDialogPanel" class="app-dialog__panel" tabindex="-1">
        <div id="appDialogIcon" class="app-dialog__icon" aria-hidden="true"></div>
        <h2 id="appDialogTitle" class="app-dialog__title">Confirm action?</h2>
        <p id="appDialogMessage" class="app-dialog__message">Are you sure you want to continue?</p>
        <div id="appDialogRecord" class="app-dialog__record hidden"></div>
        <div class="app-dialog__footer">
            <button type="button" id="appDialogCancel" class="app-dialog__button app-dialog__button--cancel" data-app-dialog-cancel>Cancel</button>
            <button type="button" id="appDialogConfirm" class="app-dialog__button app-dialog__button--confirm" data-app-dialog-confirm>Confirm</button>
        </div>
        <div class="app-dialog__hint"><kbd>Esc</kbd> to cancel</div>
    </div>
</div>
<script src="{{ asset('js/sticky-tables.js') }}"></script>
<script>
(function () {
    'use strict';

    const progress = document.getElementById('im-page-progress');
    let progressTimer = null;

    function startProgress() {
        if (!progress) return;
        window.clearTimeout(progressTimer);
        progress.classList.remove('is-complete');
        progress.classList.add('is-active');
        progress.setAttribute('aria-hidden', 'false');
        progress.style.width = '18%';
        window.requestAnimationFrame(function () { progress.style.width = '72%'; });
        progressTimer = window.setTimeout(function () { progress.style.width = '88%'; }, 900);
    }

    function finishProgress() {
        if (!progress) return;
        window.clearTimeout(progressTimer);
        progress.classList.add('is-complete');
        window.setTimeout(function () {
            progress.classList.remove('is-active', 'is-complete');
            progress.style.width = '0';
            progress.setAttribute('aria-hidden', 'true');
        }, 420);
    }

    function loadingText(button) {
        if (button.dataset.loadingText) return button.dataset.loadingText;
        const text = button.textContent.trim().toLowerCase();
        if (text.includes('save') || text.includes('update')) return 'Saving...';
        if (text.includes('delete') || text.includes('remove') || text.includes('archive')) return 'Processing...';
        if (text.includes('download') || text.includes('export') || text.includes('generate')) return 'Generating...';
        if (text.includes('login') || text.includes('sign in')) return 'Signing in...';
        if (text.includes('add') || text.includes('create') || text.includes('submit')) return 'Submitting...';
        return 'Processing...';
    }

    function markSubmitting(form) {
        const button = form.querySelector('button[type="submit"], input[type="submit"]');
        if (!button || button.dataset.noLoading !== undefined) return;

        const label = loadingText(button);
        button.disabled = true;
        button.classList.add('im-is-submitting');
        button.setAttribute('aria-busy', 'true');

        if (button.tagName === 'INPUT') {
            button.dataset.originalValue = button.value;
            button.value = label;
        } else {
            button.dataset.originalHtml = button.innerHTML;
            button.innerHTML = '<span class="im-loading-spinner" aria-hidden="true"></span><span>' + label + '</span>';
        }
    }

    document.addEventListener('click', function (event) {
        const link = event.target.closest('a[href]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (link.target === '_blank' || link.hasAttribute('download') || link.dataset.noLoading !== undefined) return;

        const url = new URL(link.href, window.location.href);
        if (!['http:', 'https:'].includes(url.protocol) || url.origin !== window.location.origin) return;
        if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return;
        startProgress();
    });

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented || form.dataset.noLoading !== undefined || form.hasAttribute('data-live-search')) return;
        markSubmitting(form);
        startProgress();
    });

    window.addEventListener('pageshow', finishProgress);
    window.addEventListener('pagehide', startProgress);
    window.iMonitorLoading = { start: startProgress, finish: finishProgress };
})();
</script>
</body>
</html>
