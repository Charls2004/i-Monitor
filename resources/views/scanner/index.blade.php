@extends('layouts.app')
@section('title', 'Scan QR Code')

@section('content')
{{-- Navy page header — matches Dashboard design system --}}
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
            <p>Allow camera access when prompted.</p>
        </div>
    </div>
    <div class="maint-panel-card__body flex flex-col items-center">
        <div id="reader" class="w-full max-w-md mx-auto rounded-lg overflow-hidden border border-gray-200 shadow-sm"></div>
        <div id="result" class="mt-4 text-center hidden">
            <p class="text-sm text-gray-600 mb-2">QR code detected. Redirecting…</p>
            <a id="result-link" href="#" class="maint-btn-inline">Go to profile manually</a>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        function onScanSuccess(decodedText) {
            html5QrcodeScanner.clear().then(_ => {
                document.getElementById('result').classList.remove('hidden');
                document.getElementById('result-link').href = decodedText;
                window.location.href = decodedText;
            }).catch(error => console.error(error));
        }

        const html5QrcodeScanner = new Html5QrcodeScanner('reader', { fps: 10, qrbox: { width: 250, height: 250 } }, false);
        html5QrcodeScanner.render(onScanSuccess, () => {});
    });
</script>
@endsection
