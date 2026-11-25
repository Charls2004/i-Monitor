@php
    $time = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('g:i a') : '';
    $reference = $slip->slip_number ?: str_pad((string) $slip->getKey(), 4, '0', STR_PAD_LEFT);
    $logo = base64_encode(file_get_contents(public_path('images/main-report.png')));
    $gasTotal = collect([$slip->gas_balance_a, $slip->gas_issued_b, $slip->gas_purchased_c]);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Driver's Trip Ticket</title>
<style>
    @page { size: A4 portrait; margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #111; }
    .sheet { position: relative; width: 210mm; height: 296mm; overflow: hidden; }
    .ticket { position: absolute; top: 8mm; left: 6mm; width: 95mm; font-size: 6.6pt; line-height: 1.15; }
    .header { width: 95mm; border-collapse: collapse; margin-bottom: 2mm; }
    .header td { vertical-align: middle; }
    .seal { width: 16mm; }
    .seal img { width: 14mm; height: 14mm; }
    .heading { text-align: center; }
    .heading h1 { margin: 2mm 0 0; font-size: 8pt; text-decoration: underline; }
    .date { width: 36mm; margin: 0 0 3mm auto; text-align: center; }
    .date strong { display: block; min-height: 3.5mm; border-bottom: 0.4pt solid #111; }
    .section-title { margin: 2mm 0; font-weight: bold; }
    .row { width: 93mm; margin-left: 2mm; border-collapse: collapse; }
    .row td { height: 5mm; padding: 0; vertical-align: bottom; }
    .row .number { width: 4mm; }
    .row .label { width: 1%; white-space: nowrap; padding-right: 1mm; }
    .row .value { border-bottom: 0.35pt solid #777; text-align: center; font-weight: bold; overflow-wrap: break-word; }
    .row .unit { width: 12mm; padding-left: 1mm; }
    .row--sub, .row--reading { width: 89mm; margin-left: 6mm; }
    .certification { margin: 3mm 0 0; text-align: center; }
    .signature { width: 38mm; margin: 4mm 2mm 0 auto; text-align: center; }
    .signature strong { display: block; min-height: 3.5mm; border-bottom: 0.4pt solid #111; }
    .noted { width: 42mm; margin: 4mm 2mm 0 auto; text-align: center; }
    .approval { margin: 3mm 0 0 2mm; }
    .mayor { width: 38mm; margin-top: 4mm; text-align: center; }
    .mayor strong { display: block; border-bottom: 0.4pt solid #111; }
    .cut-line { position: absolute; top: 260mm; left: 6mm; width: 95mm; border-top: 0.5pt dashed #334155; }
    .reference { position: absolute; top: 270mm; left: 30mm; width: 70mm; height: 14mm; border: 0.5pt solid #334155; text-align: center; padding-top: 2mm; font-size: 7pt; }
    .reference strong { margin-left: 3mm; font-size: 10pt; }
    .reference small { display: block; margin-top: 1mm; font-size: 6pt; }
</style>
</head>
<body>
<div class="sheet">
    <div class="ticket">
        <table class="header"><tr><td class="seal"><img src="data:image/png;base64,{{ $logo }}" alt="Municipality of Carmen seal"></td><td class="heading">Province of Davao del Norte<br>MUNICIPALITY OF CARMEN<h1>DRIVER'S TRIP TICKET</h1></td></tr></table>
        <div class="date"><strong>{{ $slip->date?->format('F d, Y') }}</strong>(Date)</div>
        <div class="section-title">A. To be filled by the administrative Official Authorizing Official Travel:</div>
        @foreach([
            ['Name of Driver of the Vehicle:', $slip->driver_name],
            ['Government Car to be used, Plate No.', $slip->plate_number],
            ['Name of Authorized Passenger', $slip->passenger_name],
            ['Place/s to be Visited/Inspected', $slip->destinations],
            ['Purpose', strtoupper($slip->purpose ?? '')],
        ] as $index => [$label, $value])
            <table class="row row--a"><tr><td class="number">{{ $index + 1 }}.</td><td class="label">{{ $label }}</td><td class="value">{{ $value }}</td></tr></table>
        @endforeach
        <div class="section-title">B. To be Filled by The Driver:</div>
        @foreach([
            ['Time of departure from Office/Garage', $slip->time_departure_office],
            ['Issue by Office from stock', $slip->time_issued_office],
            ['Time of Departure from (per No. 4)', $slip->time_departure_from],
            ['Time of Arrival back to Office/Garage', $slip->time_arrival_office],
        ] as $index => [$label, $value])
            <table class="row"><tr><td class="number">{{ $index + 1 }}.</td><td class="label">{{ $label }}</td><td class="value">{{ $time($value) }}</td><td class="unit">{{ $value ? '' : 'a.m./p.m.' }}</td></tr></table>
        @endforeach
        <table class="row"><tr><td class="number">5.</td><td class="label">Approximate distance Travelled (to and from)</td><td class="value">{{ $slip->approx_distance }}</td><td class="unit">km</td></tr></table>
        <table class="row"><tr><td class="number">6.</td><td class="label">Gasoline issued, purchased and consumed:</td><td class="value" style="border:0"></td><td class="unit"></td></tr></table>
        @foreach([
            ['a.', 'Balance in tank', $slip->gas_balance_a],
            ['b.', 'Issued by Office from Stock', $slip->gas_issued_b],
            ['c.', 'Add-purchased during Trip', $slip->gas_purchased_c],
            ['', 'TOTAL', $gasTotal->contains(fn ($value) => $value !== null) ? number_format($gasTotal->sum(), 2) : ''],
            ['d.', 'Deduct: Used during the trip (to and from)', $slip->gas_used_d],
            ['e.', 'Balance in Tank at the End of Trip', $slip->gas_ending_e],
        ] as [$number, $label, $value])
            <table class="row row--sub"><tr><td class="number">{{ $number }}</td><td class="label">{{ $label }}</td><td class="value">{{ $value }}</td><td class="unit">liters</td></tr></table>
        @endforeach
        @foreach([
            ['7.', 'Gear Oil Issued', $slip->gear_oil],
            ['8.', 'Lubricants Oil Issued', $slip->lube_oil],
            ['9.', 'Grease Issued', $slip->grease],
        ] as [$number, $label, $value])
            <table class="row"><tr><td class="number">{{ $number }}</td><td class="label">{{ $label }}</td><td class="value">{{ $value }}</td><td class="unit">liters</td></tr></table>
        @endforeach
        <table class="row"><tr><td class="number">10.</td><td class="label">Speedometer readings, if any:</td><td class="value" style="border:0"></td><td class="unit"></td></tr></table>
        @foreach([
            ['At beginning of trip', $slip->speedo_begin],
            ['At end of trip', $slip->speedo_end],
            ['Distance travelled (per 5 above)', $slip->speedo_distance],
        ] as [$label, $value])
            <table class="row row--reading"><tr><td class="label">{{ $label }}</td><td class="value">{{ $value }}</td><td class="unit">miles/kms</td></tr></table>
        @endforeach
        <table class="row"><tr><td class="number">11.</td><td class="label">Remarks:</td><td class="value" colspan="2">{{ $slip->trip_remarks }}</td></tr></table>
        <p class="certification">I hereby and certify to the correctness of the above statement of record of travel.</p>
        <div class="signature"><strong>{{ strtoupper($slip->driver_name ?? '') }}</strong>Driver</div>
        <p class="certification">I hereby certify that this vehicle used for official business as stated above.</p>
        <div class="noted">Noted:<div class="signature"><strong>{{ strtoupper($notedByName ?? $slip->departmentHead?->name ?? '') }}</strong>Department Head / Superior</div></div>
        <div class="approval">Approved by:<div class="mayor"><strong>{{ config('fuel_reports.approved_by.name') }}</strong>{{ config('fuel_reports.approved_by.title') }}</div></div>
    </div>
    <div class="cut-line"></div>
    <div class="reference">REQUEST REF. NO.<strong>#{{ $reference }}</strong><small>Generated by i-Monitor</small></div>
</div>
</body>
</html>
