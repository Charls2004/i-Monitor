<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Withdrawal Slip</title>
    <style>
        * { box-sizing: border-box; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        body { margin: 0; background: #e5e7eb; color: #111; font-family: Arial, sans-serif; }
        .sheet { width: 210mm; min-height: 297mm; margin: 12px auto; background: white; padding: 18mm 18mm; box-shadow: 0 2px 12px #0002; }
        .slip { border: 1.5px solid #111; width: 100%; min-height: 218mm; position: relative; }
        .banner { height: 37mm; position: relative; color: white; text-align: center; padding-top: 1.5mm; font-weight: bold; overflow: hidden; }
        .banner-art { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: fill; z-index: 0; }
        .banner .location { position: relative; z-index: 1; font-size: 13px; line-height: 1.08; letter-spacing: .2px; }
        .banner .ornament { position: absolute; z-index: 1; top: 14mm; left: 0; right: 0; font-size: 13px; letter-spacing: 1px; text-shadow: 1px 1px 2px #17315b; }
        .banner .office { position: absolute; z-index: 1; left: 2mm; right: 2mm; bottom: 2mm; font-size: 28px; letter-spacing: 1px; text-shadow: 1px 1px 2px #17315b; }
        .seal { position: absolute; z-index: 1; left: 4mm; top: 10mm; width: 27mm; height: 27mm; object-fit: contain; clip-path: circle(48% at 50% 50%); }
        .content { padding: 6mm 8mm 15mm; }
        h1 { text-align: center; font-size: 24px; letter-spacing: 1px; margin: 0 0 3mm; }
        .meta { width: 52%; margin-left: auto; font-size: 16px; }
        .meta div { display: flex; align-items: baseline; gap: 7px; margin: 2mm 0; }
        .line { border-bottom: 1px solid #111; min-height: 7mm; flex: 1; text-align: center; font-weight: bold; padding: 1mm 2mm; }
        .details { margin-top: 9mm; font-size: 16px; }
        .details .row { display: flex; gap: 8px; align-items: baseline; margin-bottom: 2mm; }
        .details .label { width: 46mm; flex: none; font-weight: bold; }
        .details .line { text-align: left; }
        table { width: 100%; border-collapse: collapse; margin-top: 9mm; table-layout: fixed; font-size: 17px; text-align: center; }
        th { background: #111; color: #fff; padding: 2mm; }
        td { border: 1px solid #111; height: 11mm; font-weight: bold; }
        .words { text-align: center; font-size: 14px; }
        .approved { margin-top: 3mm; font-size: 16px; font-weight: bold; }
        .signature { width: 65%; margin: 18mm auto 0; border-bottom: 1px solid #111; text-align: center; font-size: 15px; font-weight: bold; min-height: 8mm; }
        .note { position: absolute; bottom: 5mm; left: 8mm; font-size: 16px; }
        .actions { text-align: center; margin: 15px; }
        .actions button, .actions a { background: #1e3a5f; color: white; border: 0; border-radius: 6px; padding: 10px 16px; text-decoration: none; cursor: pointer; font: 14px Arial, sans-serif; }
        @page { size: A4 portrait; margin: 0; }
        @media print {
            body { background: white; }
            .sheet { margin: 0; padding: 0; box-shadow: none; }
            .slip { width: 174mm; transform: scale(.6); transform-origin: top left; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <main class="sheet">
        <div class="slip">
            <header class="banner">
                <img class="banner-art" src="{{ asset('images/withdrawal_header.jpeg') }}" alt="">
                <img class="seal" src="{{ asset('images/orglogo.png') }}" alt="Carmen municipal seal">
                <div class="location">Republic of the Philippines<br>Province of Davao del Norte<br>Municipality of Carmen</div>
                <div class="ornament" aria-hidden="true">-oOo-</div>
                <div class="office">OFFICE OF THE MAYOR</div>
            </header>
            <div class="content">
                <h1>WITHDRAWAL SLIP</h1>
                <div class="meta">
                    <div><span>No.</span><span class="line"></span></div>
                    <div><span>Date:</span><span class="line">{{ $slip->date?->format('F j, Y') }}</span></div>
                </div>
                <div class="details">
                    <div class="row"><span class="label">Charged to:</span><span class="line">{{ $slip->charged_to }}</span></div>
                    <div class="row"><span class="label">Driver/Operator:</span><span class="line">{{ $slip->driver_name }}</span></div>
                    <div class="row"><span class="label">Plate/Body No.:</span><span class="line">{{ $slip->plate_number }}</span></div>
                </div>
                <table>
                    <thead><tr><th>Quantity</th><th>Unit</th><th>Particulars</th></tr></thead>
                    <tbody>
                        <tr><td>{{ rtrim(rtrim(number_format((float) $slip->quantity, 2, '.', ''), '0'), '.') }}</td><td>{{ $slip->unit }}</td><td>{{ $slip->particulars }}</td></tr>
                        <tr><td class="words">{{ $quantityWords }}</td><td></td><td></td></tr>
                        <tr><td></td><td></td><td></td></tr>
                        <tr><td></td><td></td><td></td></tr>
                    </tbody>
                </table>
                <div class="approved">Approved by:</div>
                <div class="signature"></div>
            </div>
            <div class="note">Note: Any alteration on this slip is invalid.</div>
        </div>
    </main>
    <div class="actions"><button type="button" onclick="window.print()">Print Withdrawal Slip</button> <a href="{{ route('fuel.withdrawal-slip.index') }}">Back to Tickets</a></div>
    @if(session('auto_print'))<script>window.addEventListener('load', () => setTimeout(() => window.print(), 350));</script>@endif
</body>
</html>
