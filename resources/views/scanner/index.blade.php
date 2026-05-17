@extends('layouts.app')
@section('title', 'Scan QR Code')

@section('content')
<div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden max-w-2xl mx-auto">
    <div class="p-6 border-b border-gray-200">
        <h2 class="text-xl font-semibold text-gray-800">Scan Vehicle QR Code</h2>
        <p class="text-sm text-gray-500 mt-1">Point your camera at the QR code to view the vehicle profile.</p>
    </div>
    
    <div class="p-6 flex flex-col items-center">
        <div id="reader" width="600px" class="w-full max-w-md mx-auto rounded overflow-hidden shadow-sm"></div>
        <div id="result" class="mt-4 text-center hidden">
            <p class="text-sm text-gray-600 mb-2">QR Code detected. Redirecting...</p>
            <a id="result-link" href="#" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                Go to Profile Manually
            </a>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        function onScanSuccess(decodedText, decodedResult) {
            // Stop scanning and redirect
            html5QrcodeScanner.clear().then(_ => {
                const resultDiv = document.getElementById('result');
                const resultLink = document.getElementById('result-link');
                
                resultDiv.classList.remove('hidden');
                resultLink.href = decodedText;
                
                // Assuming the decodedText is a valid URL to the vehicle profile
                window.location.href = decodedText;
            }).catch(error => {
                console.error("Failed to clear html5QrcodeScanner. ", error);
            });
        }

        function onScanFailure(error) {
            // handle scan failure, usually better to ignore and keep scanning.
            // console.warn(`Code scan error = ${error}`);
        }

        let html5QrcodeScanner = new Html5QrcodeScanner(
            "reader",
            { fps: 10, qrbox: {width: 250, height: 250} },
            /* verbose= */ false);
        
        html5QrcodeScanner.render(onScanSuccess, onScanFailure);
    });
</script>
@endsection
