<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Driver's Trip Ticket</title>
    <style>
        @page { size: A4 portrait; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #111; background: #e5e7eb; font-family: Arial, sans-serif; }
        .ticket-page { position: relative; width: 210mm; min-height: 297mm; margin: 16px auto; padding: 17mm 18mm; background: white; box-shadow: 0 3px 18px #0002; }
        .ticket-cut-line, .ticket-reference { display: none; }
        .trip-ticket { width: 100%; font-size: 10pt; line-height: 1.25; }
        .trip-ticket__header { display: grid; grid-template-columns: 24mm 1fr 24mm; align-items: center; gap: 4mm; margin-bottom: 5mm; }
        .trip-ticket__logo { width: 23mm; height: 23mm; object-fit: contain; }
        .trip-ticket__heading { grid-column: 2; text-align: center; line-height: 1.35; }
        .trip-ticket__heading h2 { margin: 4mm 0 0; font-size: 13pt; text-decoration: underline; }
        .trip-ticket__date { width: 48mm; margin: 0 0 7mm auto; text-align: center; }
        .trip-ticket__write-line { display: block; min-height: 5mm; border-bottom: 1px solid #111; font-weight: bold; }
        .trip-ticket__section { margin-top: 4mm; }
        .trip-ticket__section-title { margin: 0 0 3mm; font-weight: bold; }
        .trip-ticket__row { display: flex; align-items: baseline; gap: 2mm; min-height: 6mm; margin-left: 6mm; }
        .trip-ticket__number { flex: 0 0 5mm; }
        .trip-ticket__row > span:nth-child(2):not(.trip-ticket__line), .trip-ticket__row--reading > span:first-child { flex: none; white-space: nowrap; }
        .trip-ticket__line { flex: 1; min-width: 12mm; min-height: 4mm; border-bottom: 1px solid #777; text-align: center; overflow-wrap: anywhere; }
        .trip-ticket__line--value { font-weight: bold; }
        .trip-ticket__unit { min-width: 19mm; }
        .trip-ticket__row--sub { margin-left: 18mm; }
        .trip-ticket__row--sub > :first-child { flex: 0 0 4mm; }
        .trip-ticket__row--reading { margin-left: 18mm; }
        .trip-ticket__row--total > :nth-child(2) { min-width: 0; text-align: left; }
        .trip-ticket__certification { margin: 4mm 0 0; text-align: center; }
        .trip-ticket__signature { width: 55mm; margin: 7mm 6mm 0 auto; text-align: center; }
        .trip-ticket__signature-line { display: block; min-height: 5mm; border-bottom: 1px solid #111; font-weight: bold; }
        .trip-ticket__noted { width: 65mm; margin: 6mm 6mm 0 auto; text-align: center; }
        .trip-ticket__approval { margin: 5mm 0 0 6mm; }
        .trip-ticket__mayor { width: 55mm; margin-top: 7mm; text-align: center; }
        .trip-ticket__mayor strong { display: block; border-bottom: 1px solid #111; }
        .print-actions { display: flex; justify-content: center; gap: 12px; margin: 20px; }
        .print-actions button, .print-actions a { padding: 10px 18px; border: 0; border-radius: 6px; background: #1e3a5f; color: white; text-decoration: none; cursor: pointer; }
        @media print {
            html, body { width: 210mm; height: 297mm; margin: 0; background: white; }
            .ticket-page { width: 210mm; height: 297mm; min-height: 0; margin: 0; padding: 8mm 109mm 6mm 6mm; box-shadow: none; overflow: hidden; }
            .trip-ticket { font-size: 7pt; line-height: 1.15; }
            .trip-ticket__header { grid-template-columns: 14mm 1fr; gap: 2mm; margin-bottom: 2mm; }
            .trip-ticket__logo { width: 14mm; height: 14mm; }
            .trip-ticket__heading { grid-column: 2; }
            .trip-ticket__heading h2 { margin-top: 2mm; font-size: 8pt; }
            .trip-ticket__date { width: 36mm; margin-bottom: 3mm; }
            .trip-ticket__write-line { min-height: 3.5mm; }
            .trip-ticket__section { margin-top: 2mm; }
            .trip-ticket__section-title { margin-bottom: 2mm; }
            .trip-ticket__row { gap: 1mm; min-height: 5.8mm; margin-left: 2mm; }
            .trip-ticket__number { flex-basis: 3mm; }
            .trip-ticket__line { min-width: 8mm; min-height: 3mm; }
            .trip-ticket__unit { min-width: 12mm; }
            .trip-ticket__row--sub, .trip-ticket__row--reading { margin-left: 6mm; }
            .trip-ticket__row--sub > :first-child { flex-basis: 3mm; }
            .trip-ticket__certification { margin-top: 3mm; }
            .trip-ticket__signature { width: 38mm; margin: 4mm 2mm 0 auto; }
            .trip-ticket__signature-line { min-height: 3.5mm; }
            .trip-ticket__noted { width: 42mm; margin: 4mm 2mm 0 auto; }
            .trip-ticket__approval { margin: 3mm 0 0 2mm; }
            .trip-ticket__mayor { width: 38mm; margin-top: 4mm; }
            .ticket-cut-line { display: block; position: absolute; top: 260mm; left: 6mm; width: 95mm; border-top: 1px dashed #334155; }
            .ticket-reference { display: flex; position: absolute; top: 270mm; left: 30mm; width: 70mm; min-height: 14mm; border: 1px solid #334155; flex-direction: column; align-items: center; justify-content: center; gap: 1mm; font-size: 7pt; line-height: 1.1; }
            .ticket-reference__number { display: flex; align-items: baseline; gap: 2mm; }
            .ticket-reference__origin { font-size: 6pt; }
            .ticket-reference strong { font-size: 10pt; }
            .print-actions { display: none !important; }
        }
    </style>
</head>
<body>
    <main class="ticket-page">
        @include('fuel.withdrawal-slip.partials.trip-ticket')
        <div class="ticket-cut-line" aria-hidden="true"></div>
        <div class="ticket-reference">
            <div class="ticket-reference__number"><span>REQUEST REF. NO.</span><strong>#{{ $slip->slip_number ?: str_pad((string) $slip->getKey(), 4, '0', STR_PAD_LEFT) }}</strong></div>
            <span class="ticket-reference__origin">Generated by i-Monitor</span>
        </div>
    </main>
    <div class="print-actions">
        <button type="button" onclick="window.print()">Print Ticket</button>
        <a href="{{ route('fuel.withdrawal-slip.index') }}">Back to Tickets</a>
    </div>
    @if(session('auto_print') || request()->has('download'))
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
    @endif
</body>
</html>
