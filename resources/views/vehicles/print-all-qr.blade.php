<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print All Vehicle QR Codes</title>
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e2e8f0; color: #172033; font-family: Arial, sans-serif; }
        .toolbar { display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem; background: #152e50; color: #fff; }
        .toolbar h1 { margin: 0; font-size: 1.05rem; }
        .toolbar p { margin: 0.3rem 0 0; font-size: 0.82rem; }
        .toolbar button { border: 0; border-radius: 0.4rem; padding: 0.65rem 1rem; background: #fff; color: #152e50; font-weight: 700; cursor: pointer; white-space: nowrap; }
        .qr-sheet { width: 186mm; height: 272mm; margin: 1rem auto; padding: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); grid-template-rows: repeat(3, minmax(0, 1fr)); gap: 5mm; background: #fff; box-shadow: 0 4px 16px rgba(15, 23, 42, 0.15); }
        .qr-card { min-width: 0; min-height: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 2mm; border: 1px solid #cbd5e1; border-radius: 2mm; padding: 4mm; text-align: center; break-inside: avoid; }
        .qr-card img { display: block; width: 54mm; height: 54mm; object-fit: contain; }
        .qr-card__identifier { max-width: 100%; font-size: 11pt; font-weight: 700; overflow-wrap: anywhere; }
        .qr-card__file { max-width: 100%; color: #475569; font-size: 8pt; overflow-wrap: anywhere; }
        .empty { max-width: 35rem; margin: 2rem auto; padding: 2rem; background: #fff; text-align: center; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .qr-sheet { margin: 0; box-shadow: none; break-after: page; page-break-after: always; }
            .qr-sheet:last-child { break-after: auto; page-break-after: auto; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div><h1>Vehicle QR Codes</h1><p>{{ $qrVehicles->count() }} vehicles · 6 QR codes per page</p></div>
        <button type="button" onclick="window.print()">Print</button>
    </div>

    @forelse($qrVehicles->chunk(6) as $page)
        <div class="qr-sheet">
            @foreach($page as $vehicle)
                <div class="qr-card">
                    <img src="{{ $vehicle['qr_data'] }}" alt="QR code for {{ $vehicle['identifier'] }}">
                    <div class="qr-card__identifier">{{ $vehicle['identifier'] }}</div>
                    <div class="qr-card__file">File No. {{ $vehicle['file_no'] ?: '—' }}</div>
                </div>
            @endforeach
        </div>
    @empty
        <div class="empty">No vehicle QR codes are available to print.</div>
    @endforelse

    @if($qrVehicles->isNotEmpty())
        <script>window.addEventListener('load', function () { window.setTimeout(function () { window.print(); }, 300); });</script>
    @endif
</body>
</html>
