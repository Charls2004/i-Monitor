<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Request Form — {{ $report->ref_number }}</title>
    <style>
        /* ── RESET ───────────────────────────────────── */
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: 'Arial', 'Helvetica Neue', Helvetica, sans-serif;
            background: #e5e7eb;
            display: flex;
            justify-content: center;
            align-items: flex-start;
            min-height: 100vh;
            padding: 24px;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* ── FORM CONTAINER ───────────────────────────── */
        .mrf-page {
            background: #fff;
            width: 210mm;
            max-width: 100%;
            border: 2px solid #1e3a5f;
            border-radius: 4px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(0,0,0,0.18);
        }

        /* ── HEADER ───────────────────────────────────── */
        .mrf-header {
            position: relative;
            width: 100%;
            height: 160px;
            display: flex;
            align-items: center;
            padding: 0 28px;
            overflow: hidden;
            background: linear-gradient(180deg, #1565C0 0%, #1256AD 45%, #0D47A1 100%);
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .mrf-header__decor { position:absolute; inset:0; z-index:1; pointer-events:none; overflow:hidden; }
        .wave--red {
            position:absolute; bottom:0; left:0; width:100%; height:52%;
            background:linear-gradient(175deg,#E65100 0%,#D84315 18%,#C62828 55%,#B71C1C 100%);
            clip-path:polygon(0 32%,12% 36%,28% 30%,48% 20%,68% 10%,88% 4%,100% 0%,100% 100%,0 100%);
        }
        .wave--navy {
            position:absolute; top:26%; left:0; width:100%; height:44%;
            background:linear-gradient(128deg,#0A2370 0%,#0D1B5E 40%,#051040 100%);
            clip-path:polygon(0 58%,18% 62%,38% 44%,58% 26%,78% 12%,100% 2%,100% 32%,78% 42%,55% 58%,32% 72%,0 68%);
        }
        .wave--glow {
            position:absolute; top:26%; left:0; width:100%; height:44%;
            background:linear-gradient(90deg,transparent 0%,rgba(255,255,255,.15) 18%,rgba(255,255,255,.85) 48%,rgba(255,224,130,.75) 72%,rgba(255,183,77,.35) 100%);
            clip-path:polygon(0 58%,18% 62%,38% 44%,58% 26%,78% 12%,100% 2%,100% 8%,78% 18%,55% 32%,32% 46%,0 42%);
            opacity:.9;
        }
        .wave--gloss {
            position:absolute; top:0; left:0; right:0; height:38%;
            background:linear-gradient(180deg,rgba(255,255,255,.2) 0%,rgba(255,255,255,.07) 45%,transparent 100%);
        }
        .mrf-logo {
            position:relative; z-index:5;
            width:110px; height:110px; min-width:110px;
            margin-right:18px; flex-shrink:0;
            object-fit:contain; object-position:center;
            border-radius:50%;
        }
        .mrf-header-content {
            position:relative; z-index:5;
            flex:1; display:flex; flex-direction:column;
            justify-content:center; align-items:center; text-align:center;
            color:#fff; padding:0 12px; line-height:1.28;
        }
        .hdr-republic  { font-size:10.5pt; font-weight:700; letter-spacing:.03em; text-shadow:0 1px 3px rgba(0,0,0,.45); }
        .hdr-dash      { font-size:9pt; font-weight:600; letter-spacing:.15em; margin:2px 0; }
        .hdr-office    { font-size:20pt; font-weight:900; letter-spacing:.14em; text-transform:uppercase; text-shadow:0 1px 4px rgba(0,0,0,.5); }

        /* ── TITLE AREA ───────────────────────────────── */
        .mrf-title-area { text-align:center; padding:14px 24px 10px; border-bottom:2px solid #1e3a5f; }
        .mrf-title { font-size:16pt; font-weight:900; letter-spacing:.06em; text-transform:uppercase; color:#111827; }
        .mrf-ref-row { display:flex; justify-content:center; gap:32px; margin-top:6px; font-size:10.5pt; color:#374151; }
        .mrf-ref-row strong { color:#111827; }

        /* ── BODY ─────────────────────────────────────── */
        .mrf-body { padding:16px 24px 20px; }
        .mrf-section-title {
            font-size:9pt; font-weight:800; text-transform:uppercase;
            letter-spacing:.1em; color:#1e3a5f;
            border-bottom:1.5px solid #1e3a5f;
            padding-bottom:3px; margin-bottom:10px; margin-top:16px;
        }
        .mrf-section-title:first-child { margin-top:0; }

        /* Field rows */
        .mrf-grid { display:grid; grid-template-columns:1fr 1fr; gap:8px 20px; }
        .mrf-field { margin-bottom:6px; }
        .mrf-field--full { grid-column:1 / -1; }
        .mrf-label { font-size:9pt; font-weight:700; color:#374151; display:block; margin-bottom:2px; }
        .mrf-value {
            border-bottom:1.5px solid #111827;
            min-height:24px; padding:2px 4px 2px;
            font-size:12pt; font-weight:700; color:#111827;
            display:block; width:100%;
        }

        /* Description box */
        .mrf-desc-box {
            border:1.5px solid #374151;
            min-height:80px; padding:6px 8px;
            font-size:12pt; font-weight:600; color:#111827;
            line-height:1.5;
        }

        /* Severity checkboxes */
        .mrf-severity-row { display:flex; gap:24px; align-items:center; margin-top:2px; }
        .mrf-severity-option { display:flex; align-items:center; gap:6px; font-size:12pt; font-weight:700; color:#111827; }
        .mrf-checkbox {
            width:16px; height:16px; border:2px solid #111827;
            display:inline-flex; align-items:center; justify-content:center;
            flex-shrink:0; font-size:11pt; line-height:1;
        }

        /* Items Table */
        .mrf-table { width:100%; border-collapse:collapse; margin-top:6px; font-size:10.5pt; }
        .mrf-table th, .mrf-table td { border:1.5px solid #374151; padding:6px 8px; text-align:left; }
        .mrf-table th { background:#f3f4f6; font-weight:800; text-transform:uppercase; font-size:8.5pt; color:#1e3a5f; }
        .mrf-table td.text-center, .mrf-table th.text-center { text-align:center; }
        .mrf-table td.text-right, .mrf-table th.text-right { text-align:right; }

        /* Signature block */
        .mrf-sig-row { display:flex; gap:20px; margin-top:20px; }
        .mrf-sig-box {
            flex:1; border:1.5px solid #374151; border-radius:2px;
            padding:10px 12px;
        }
        .mrf-sig-title { font-size:9pt; font-weight:800; text-transform:uppercase; color:#1e3a5f; letter-spacing:.08em; margin-bottom:8px; }
        .mrf-sig-name { font-size:12pt; font-weight:700; color:#111827; min-height:22px; border-bottom:1px solid #374151; margin-bottom:4px; padding-bottom:2px; }
        .mrf-sig-role { font-size:9pt; color:#6b7280; margin-bottom:14px; }
        .mrf-sig-line { border-bottom:1.5px solid #111827; min-height:36px; margin-bottom:3px; }
        .mrf-sig-line-label { font-size:8.5pt; color:#6b7280; text-align:center; }
        .mrf-date-line { display:flex; align-items:flex-end; gap:6px; margin-top:8px; font-size:9.5pt; font-weight:600; }
        .mrf-date-line .mrf-underline { flex:1; border-bottom:1.5px solid #374151; min-height:18px; }

        /* Footer */
        .mrf-footer {
            border-top:1px solid #d1d5db;
            padding:8px 24px;
            text-align:center;
            font-size:8.5pt; color:#6b7280; font-style:italic;
        }

        /* ── PRINT ACTIONS (screen only) ─────────────── */
        .print-actions {
            text-align:center; margin-top:20px;
            display:flex; justify-content:center; gap:12px;
        }
        .print-btn {
            display:inline-flex; align-items:center; gap:8px;
            padding:10px 28px; border:none; border-radius:10px;
            font-size:14px; font-weight:700; cursor:pointer; transition:all .2s;
        }
        .print-btn--primary { background:linear-gradient(180deg,#1d4ed8,#1e40af); color:#fff; box-shadow:0 3px 10px rgba(29,78,216,.35); }
        .print-btn--primary:hover { background:linear-gradient(180deg,#1e40af,#1e3a8a); transform:translateY(-1px); }
        .print-btn--secondary { background:#f9fafb; color:#374151; border:1.5px solid #d1d5db; text-decoration:none; }
        .print-btn--secondary:hover { background:#f3f4f6; }

        /* ── PRINT MEDIA ──────────────────────────────── */
        @media print {
            body { background:#fff; padding:0; display:block; }
            .mrf-page { box-shadow:none; border:2px solid #111827; width:100%; max-width:none; }
            .print-actions { display:none; }
            @page { size:A4 portrait; margin:12mm 14mm; }
            body { padding:0; }
            .hdr-republic { font-size:9pt; }
            .hdr-office   { font-size:17pt; }
            .mrf-header   { height:148px; }
        }
    </style>
</head>
<body>

<div>
<div class="mrf-page">

    {{-- ── HEADER ────────────────────────────────────── --}}
    <div class="mrf-header">
        <div class="mrf-header__decor" aria-hidden="true">
            <div class="wave--red"></div>
            <div class="wave--navy"></div>
            <div class="wave--glow"></div>
            <div class="wave--gloss"></div>
        </div>
        <img src="{{ asset('images/orglogo.png') }}" alt="Organization Seal" class="mrf-logo">
        <div class="mrf-header-content">
            <div class="hdr-republic">Republic of the Philippines</div>
            <div class="hdr-republic">Province of Davao del Norte</div>
            <div class="hdr-republic">Municipality of Carmen</div>
            <div class="hdr-dash">-oOo-</div>
            <div class="hdr-office">OFFICE OF THE MAYOR</div>
        </div>
    </div>

    {{-- ── TITLE ──────────────────────────────────────── --}}
    <div class="mrf-title-area">
        <div class="mrf-title">Vehicle Maintenance Request Form</div>
        <div class="mrf-ref-row">
            <span>Form No.: <strong>{{ $report->ref_number }}</strong></span>
            <span>Date Filed: <strong>{{ $report->defect_date->format('F d, Y') }}</strong></span>
        </div>
    </div>

    {{-- ── BODY ───────────────────────────────────────── --}}
    <div class="mrf-body">

        {{-- Section 1: Vehicle Information --}}
        <div class="mrf-section-title">Vehicle Information</div>
        <div class="mrf-grid">
            <div class="mrf-field">
                <span class="mrf-label">Plate / Body No.</span>
                <span class="mrf-value">{{ $report->vehicle->plate_number ?? '—' }}</span>
            </div>
            <div class="mrf-field">
                <span class="mrf-label">Vehicle Type</span>
                <span class="mrf-value">{{ $report->vehicle->specific_vehicle_type ?? ucfirst($report->vehicle->vehicle_type ?? '—') }}</span>
            </div>
            <div class="mrf-field">
                <span class="mrf-label">Model / Classification</span>
                <span class="mrf-value">{{ $report->vehicle->classification_model ?? '—' }}</span>
            </div>
            <div class="mrf-field">
                <span class="mrf-label">Assigned To (Unit/Office)</span>
                <span class="mrf-value">{{ $report->vehicle->assigned_to ?? '—' }}</span>
            </div>
        </div>

        {{-- Section 2: Defect Details --}}
        <div class="mrf-section-title">Defect / Problem Details</div>
        <div class="mrf-field mrf-field--full" style="margin-bottom:10px;">
            <span class="mrf-label">Nature of Defect / Problem Observed</span>
            <div class="mrf-desc-box">{{ $report->description }}</div>
        </div>
        <div class="mrf-grid">
            <div class="mrf-field">
                <span class="mrf-label">Severity Level</span>
                <div class="mrf-severity-row" style="margin-top:5px;">
                    @php
                        $sevOptions = [
                            'low'      => 'Low',
                            'medium'   => 'Medium',
                            'high'     => 'High',
                            'critical' => 'Critical',
                        ];
                        // Normalize legacy severities
                        $currSev = match($report->severity) {
                            'minor' => 'low',
                            'moderate' => 'medium',
                            default => $report->severity,
                        };
                    @endphp
                    @foreach($sevOptions as $val => $label)
                    <div class="mrf-severity-option">
                        <div class="mrf-checkbox">{{ $currSev === $val ? '✓' : '' }}</div>
                        {{ $label }}
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="mrf-field">
                <span class="mrf-label">Date Problem Observed</span>
                <span class="mrf-value">{{ $report->defect_date->format('F d, Y') }}</span>
            </div>
            <div class="mrf-field">
                <span class="mrf-label">Reported By (Driver)</span>
                <span class="mrf-value">{{ isset($report->reporter->name) ? strtoupper($report->reporter->name) : '—' }}</span>
            </div>
        </div>

        @if($report->items && $report->items->count())
        {{-- Section 2.5: Items Needed / Materials Requested --}}
        <div class="mrf-section-title">Materials / Items Needed to Fix Defect</div>
        <table class="mrf-table">
            <thead>
                <tr>
                    <th class="text-center" style="width:35px;">#</th>
                    <th class="text-center" style="width:50px;">Qty</th>
                    <th class="text-center" style="width:65px;">Unit</th>
                    <th>Particulars / Description</th>
                    <th class="text-right" style="width:105px;">Est. Cost</th>
                    <th>Remarks</th>
                </tr>
            </thead>
            <tbody>
                @foreach($report->items as $idx => $item)
                <tr>
                    <td class="text-center" style="font-weight:700;">{{ $idx + 1 }}</td>
                    <td class="text-center" style="font-weight:700;">{{ $item->quantity }}</td>
                    <td class="text-center">{{ $item->unit }}</td>
                    <td style="font-weight:600;">{{ $item->particulars }}</td>
                    <td class="text-right">{{ $item->estimated_cost ? ('₱' . number_format($item->estimated_cost, 2)) : '—' }}</td>
                    <td>{{ $item->remarks }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif

        @if($report->additional_notes)
        <div class="mrf-field mrf-field--full" style="margin-top:10px;">
            <span class="mrf-label">Additional Notes / Instructions</span>
            <div class="mrf-desc-box" style="min-height:36px; font-size:11pt;">{{ $report->additional_notes }}</div>
        </div>
        @endif

        {{-- Section 3: Signature Block --}}
        <div class="mrf-section-title">Signatures</div>
        <div class="mrf-sig-row">

            {{-- Requested By --}}
            <div class="mrf-sig-box">
                <div class="mrf-sig-title">Requested By</div>
                <div class="mrf-sig-name">{{ isset($report->reporter->name) ? strtoupper($report->reporter->name) : '—' }}</div>
                <div class="mrf-sig-role">Driver</div>
                <div class="mrf-sig-line"></div>
                <div class="mrf-sig-line-label">(Signature)</div>
                <div class="mrf-date-line">Date: <div class="mrf-underline"></div></div>
            </div>

            {{-- Approved By --}}
            <div class="mrf-sig-box">
                <div class="mrf-sig-title">Approved By</div>
                @php
                    // Try approved_by user first, then fall back to stored text
                    $approverName = $report->approvedBy?->name
                        ? strtoupper($report->approvedBy->name)
                        : strtoupper($report->department_head_name ?? '');
                    $approverTitle = $report->approvedBy?->department ?? 'Department Head';
                @endphp
                <div class="mrf-sig-name" style="font-size:13pt; letter-spacing:.04em;">{{ $approverName ?: '—' }}</div>
                <div class="mrf-sig-role">{{ $approverTitle }}</div>
                <div class="mrf-sig-line"></div>
                <div class="mrf-sig-line-label">(Signature)</div>
                <div class="mrf-date-line">Date: <div class="mrf-underline"></div></div>
            </div>

        </div>

    </div>{{-- end mrf-body --}}

    {{-- FOOTER --}}
    <div class="mrf-footer">
        This form is system-generated via i-Monitor. Any alteration renders this form invalid. &nbsp;|&nbsp;
        Generated: {{ now()->format('F d, Y h:i A') }} &nbsp;|&nbsp; Ref: {{ $report->ref_number }}
    </div>

</div>{{-- end mrf-page --}}

{{-- SCREEN ACTIONS --}}
<div class="print-actions">
    <button class="print-btn print-btn--primary" onclick="window.print()">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
        Print Form
    </button>
    <a href="{{ url()->previous() }}" class="print-btn print-btn--secondary">← Back</a>
</div>
</div>

</body>
</html>
