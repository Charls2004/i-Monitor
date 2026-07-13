@php
if (!function_exists('numberToWords')) {
    function numberToWords(float $num): string {
        $ones = ['','ONE','TWO','THREE','FOUR','FIVE','SIX','SEVEN','EIGHT','NINE',
                 'TEN','ELEVEN','TWELVE','THIRTEEN','FOURTEEN','FIFTEEN','SIXTEEN',
                 'SEVENTEEN','EIGHTEEN','NINETEEN'];
        $tens = ['','','TWENTY','THIRTY','FORTY','FIFTY','SIXTY','SEVENTY','EIGHTY','NINETY'];

        $belowThousand = function(int $n) use ($ones, $tens, &$belowThousand): string {
            if ($n === 0) return '';
            if ($n < 20) return $ones[$n];
            if ($n < 100) return $tens[(int)($n/10)] . ($n%10 ? '-'.$ones[$n%10] : '');
            return $ones[(int)($n/100)] . ' HUNDRED' . ($n%100 ? ' AND ' . $belowThousand($n%100) : '');
        };

        if ($num < 0) return 'NEGATIVE ' . numberToWords(-$num);

        $whole = (int) floor($num);
        $dec   = (int) round(($num - $whole) * 100);

        $words = '';
        if ($whole === 0) {
            $words = 'ZERO';
        } elseif ($whole < 1000) {
            $words = $belowThousand($whole);
        } elseif ($whole < 1_000_000) {
            $words = $belowThousand((int)($whole/1000)) . ' THOUSAND';
            if ($whole % 1000) $words .= ' ' . $belowThousand($whole % 1000);
        } else {
            $words = $belowThousand((int)($whole/1_000_000)) . ' MILLION';
            $rem = $whole % 1_000_000;
            if ($rem >= 1000) $words .= ' ' . $belowThousand((int)($rem/1000)) . ' THOUSAND';
            if ($rem % 1000) $words .= ' ' . $belowThousand($rem % 1000);
        }

        if ($dec > 0) {
            $words .= ' AND ' . $dec . '/100';
        }

        return $words;
    }
}
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdrawal Slip #{{ $slip->slip_number }}</title>
    <style>
        /* ===============================================
           RESET & BASE
        =============================================== */
        * { margin: 0; padding: 0; box-sizing: border-box; }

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

        /* ===============================================
           SLIP CONTAINER
        =============================================== */
        .slip-page {
            background: #fff;
            width: 210mm;
            max-width: 100%;
            border: 2px solid #1e3a5f;
            border-radius: 4px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(0,0,0,0.18);
        }

        /* ===============================================
           HEADER – Official Philippine Government Style
        =============================================== */
        .slip-header {
            position: relative;
            height: 110px;
            display: flex;
            align-items: center;
            overflow: hidden;
            background: #1E3A8A; /* Deep royal blue fallback */
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* SVG Background */
        .slip-header-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            pointer-events: none;
        }

        .slip-logo {
            position: relative;
            width: 74px;
            height: 74px;
            margin-left: 20px;
            flex-shrink: 0;
            object-fit: contain;
            border-radius: 50%;
            background: #ffffff;
            padding: 3px;
            border: 2px solid #eab308;
            z-index: 2;
        }

        .slip-header-content {
            position: relative;
            z-index: 2;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            text-align: center;
            color: #ffffff;
            padding-right: 80px;
            line-height: 1.3;
        }

        .republic-line {
            font-size: 11pt;
            font-weight: 600;
            letter-spacing: 0.04em;
        }
        .dash-line {
            font-size: 10pt;
            opacity: 0.9;
        }
        .office-line {
            font-size: 20pt;
            font-weight: 900;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        /* ===============================================
           SLIP TITLE AREA
        =============================================== */
        .slip-title-area {
            text-align: center;
            padding: 14px 20px 14px;
        }
        .slip-title {
            font-size: 16pt;
            font-weight: 900;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #111827;
            margin-bottom: 8px;
        }
        .slip-meta {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 3px;
        }
        .slip-meta-row {
            font-size: 11pt;
            color: #111827;
            display: flex;
            align-items: flex-end;
        }
        .slip-meta-row .label {
            display: inline-block;
            width: 45px;
            text-align: right;
            margin-right: 6px;
            padding-bottom: 2px;
        }
        .slip-meta-row span {
            display: inline-block;
            min-width: 140px;
            border-bottom: 1.5px solid #111827;
            padding-bottom: 1px;
            font-weight: 700;
            text-align: left;
            padding-left: 4px;
            min-height: 20px;
        }

        /* ===============================================
           SLIP BODY FIELDS
        =============================================== */
        .slip-body {
            padding: 16px 20px;
        }

        .slip-field-row {
            display: flex;
            align-items: flex-end;
            margin-bottom: 10px;
            gap: 8px;
        }
        .slip-field-label {
            font-size: 11pt;
            font-weight: 700;
            color: #111827;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .slip-field-value {
            flex: 1;
            border-bottom: 1px solid #374151;
            padding-bottom: 2px;
            font-size: 11pt;
            font-weight: 600;
            color: #111827;
            min-height: 22px;
            padding-left: 6px;
        }
        .slip-field-value.is-large {
            font-size: 14pt;
            font-weight: 900;
            text-align: center;
            letter-spacing: 0.1em;
        }

        /* ===============================================
           QUANTITY TABLE
        =============================================== */
        .slip-table-wrap {
            margin: 14px 0;
        }
        .slip-table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid #111827;
        }
        .slip-table th, .slip-table td {
            border: 1px solid #111827;
        }
        .slip-table th {
            background: #000000;
            color: #ffffff;
            font-size: 11pt;
            font-weight: 800;
            text-align: center;
            padding: 7px 10px;
            letter-spacing: 0.06em;
            border: 1px solid #000000;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        .slip-table td {
            border: 1px solid #374151;
            text-align: center;
            font-size: 11.5pt;
            color: #111827;
            padding: 6px 10px;
        }
        .slip-table .row-number td {
            font-weight: 900;
            font-size: 14pt;
            padding: 8px 10px;
        }
        .slip-table .row-words td {
            font-weight: 900;
            font-size: 12pt;
            letter-spacing: 0.04em;
            padding: 6px 10px;
            text-align: center;
        }
        .slip-table .row-empty td {
            height: 26px;
            font-size: 10pt;
        }

        /* ===============================================
           APPROVED BY
        =============================================== */
        .slip-approved {
            margin-top: 18px;
        }
        .slip-approved-label {
            font-size: 11pt;
            font-weight: 700;
            color: #111827;
            margin-bottom: 2px;
        }
        .slip-approved-line {
            border-bottom: 1.5px solid #111827;
            min-width: 280px;
            display: inline-block;
            padding-bottom: 2px;
            font-size: 12pt;
            font-weight: 700;
            color: #111827;
            padding-left: 6px;
            text-align: center;
            min-height: 26px;
        }
        .slip-approved-underarea {
            margin-top: 28px;
            display: flex;
            align-items: flex-end;
            gap: 8px;
        }

        /* ===============================================
           NOTE FOOTER
        =============================================== */
        .slip-note {
            margin-top: 18px;
            padding: 8px 12px;
            border: 1.5px solid #374151;
            border-radius: 4px;
            font-size: 9.5pt;
            color: #374151;
            font-style: italic;
        }
        .slip-note strong {
            font-style: normal;
        }

        /* ===============================================
           PRINT ACTIONS (screen only)
        =============================================== */
        .print-actions {
            text-align: center;
            margin-top: 20px;
            display: flex;
            justify-content: center;
            gap: 12px;
        }
        .print-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 28px;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
        }
        .print-btn--primary {
            background: linear-gradient(180deg, #1d4ed8, #1e40af);
            color: #fff;
            box-shadow: 0 3px 10px rgba(29,78,216,0.35);
        }
        .print-btn--primary:hover {
            background: linear-gradient(180deg, #1e40af, #1e3a8a);
            transform: translateY(-1px);
        }
        .print-btn--secondary {
            background: #f9fafb;
            color: #374151;
            border: 1.5px solid #d1d5db;
        }
        .print-btn--secondary:hover {
            background: #f3f4f6;
        }

        /* ===============================================
           PRINT MEDIA QUERY
        =============================================== */
        @media print {
            body {
                background: #fff;
                padding: 0;
                display: block;
            }
            .slip-page {
                box-shadow: none;
                border: 2px solid #111827;
                width: 100%;
                max-width: none;
            }
            .print-actions { display: none; }

            @page {
                size: A4 portrait;
                margin: 0;
            }
            body {
                padding: 20mm 15mm;
            }
        }
    </style>
</head>
<body>

{{-- ==================== SLIP CARD ==================== --}}
<div>
    <div class="slip-page">

        {{-- HEADER --}}
        <div class="slip-header">
            
            <!-- SVG Background: government header matching reference image -->
            <svg class="slip-header-bg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1000 120" preserveAspectRatio="none">
                <defs>
                    <!-- Base Royal Blue: brighter at top, deeper at bottom -->
                    <linearGradient id="bgBlue" x1="0%" y1="0%" x2="0%" y2="100%">
                        <stop offset="0%"   stop-color="#4A6CC8" />
                        <stop offset="100%" stop-color="#2B4AAE" />
                    </linearGradient>

                    <!-- Red Band: warm red-orange at top, deep crimson at bottom -->
                    <linearGradient id="redBand" x1="0%" y1="0%" x2="0%" y2="100%">
                        <stop offset="0%"   stop-color="#E05A3A" />
                        <stop offset="100%" stop-color="#9E1B10" />
                    </linearGradient>

                    <!-- Dark Navy Diagonal Ribbon -->
                    <linearGradient id="navyRibbon" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%"   stop-color="#1A2D72" />
                        <stop offset="100%" stop-color="#0C1848" />
                    </linearGradient>

                    <!-- Bright White-Gold Highlight on top edge of navy ribbon -->
                    <linearGradient id="ribbonGlow" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%"   stop-color="#FFFFFF" stop-opacity="0.0" />
                        <stop offset="20%"  stop-color="#FFFFFF" stop-opacity="0.6" />
                        <stop offset="50%"  stop-color="#FFFFFF" stop-opacity="1.0" />
                        <stop offset="80%"  stop-color="#FDE68A" stop-opacity="0.8" />
                        <stop offset="100%" stop-color="#FDE68A" stop-opacity="0.3" />
                    </linearGradient>

                    <!-- Subtle gold glow along the red-blue boundary curve -->
                    <linearGradient id="boundaryGlow" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%"   stop-color="#FCD34D" stop-opacity="0.0" />
                        <stop offset="30%"  stop-color="#FDE68A" stop-opacity="0.5" />
                        <stop offset="60%"  stop-color="#FCD34D" stop-opacity="0.8" />
                        <stop offset="100%" stop-color="#F59E0B" stop-opacity="0.4" />
                    </linearGradient>
                </defs>

                <!-- LAYER 1: Base Blue fills entire rectangle -->
                <rect width="1000" height="120" fill="url(#bgBlue)" />

                <!--
                    LAYER 2: Red Band.
                    In the reference: red occupies the lower ~45% of the header.
                    Its top edge curves diagonally — lower on the left (y≈68),
                    sweeping upward to the right (y≈28).
                -->
                <path d="M 0,68 C 250,72 600,55 1000,28 L 1000,120 L 0,120 Z"
                      fill="url(#redBand)" />

                <!-- Gold glow on the red-blue boundary -->
                <path d="M 0,68 C 250,72 600,55 1000,28"
                      fill="none" stroke="url(#boundaryGlow)" stroke-width="2" />

                <!--
                    LAYER 3: Dark Navy Diagonal Ribbon.
                    Sits above both blue and red zones.
                    Top edge:    y≈48 (left) → y≈12 (right)
                    Bottom edge: y≈64 (left) → y≈28 (right)
                    This creates a ribbon ~16-20px tall that cuts diagonally
                    from mid-left to upper-right, exactly as in the reference.
                -->
                <path d="M 0,48 C 300,52 700,22 1000,12 L 1000,28 C 700,38 300,68 0,64 Z"
                      fill="url(#navyRibbon)" />

                <!-- Bright white-gold highlight on top edge of the navy ribbon -->
                <path d="M 0,48 C 300,52 700,22 1000,12"
                      fill="none" stroke="url(#ribbonGlow)" stroke-width="2.5" />

                <!-- Very subtle gloss sheen at the very top of the blue section -->
                <path d="M 0,0 C 500,18 800,8 1000,0 L 1000,12 C 700,20 300,30 0,15 Z"
                      fill="#FFFFFF" opacity="0.07" />
            </svg>

            <img src="{{ asset('images/orglogo.png') }}"
                 alt="Municipality Logo"
                 class="slip-logo">

            <div class="slip-header-content">
                <div class="republic-line">Republic of the Philippines</div>
                <div class="republic-line">Province of Davao del Norte</div>
                <div class="republic-line">Municipality of Carmen</div>
                <div class="dash-line">-oOo-</div>
                <div class="office-line">OFFICE OF THE MAYOR</div>
            </div>

        </div>

        {{-- TITLE --}}
        <div class="slip-title-area">
            <div class="slip-title">WITHDRAWAL SLIP</div>
            <div class="slip-meta">
                <div class="slip-meta-row">
                    <div class="label">No.</div> <span>{{ $slip->slip_number ?? '____' }}</span>
                </div>
                <div class="slip-meta-row">
                    <div class="label">Date :</div> <span>{{ $slip->date ? $slip->date->format('F d, Y') : '________________________' }}</span>
                </div>
            </div>
        </div>

        {{-- BODY FIELDS --}}
        <div class="slip-body">

            {{-- Charged To --}}
            <div class="slip-field-row">
                <div class="slip-field-label">Charged to :</div>
                <div class="slip-field-value is-large">{{ $slip->charged_to ?? '' }}</div>
            </div>

            {{-- Driver/Operator --}}
            <div class="slip-field-row">
                <div class="slip-field-label">Driver/Operator:</div>
                <div class="slip-field-value">{{ $slip->driver_name ?? '' }}</div>
            </div>

            {{-- Plate/Body No --}}
            <div class="slip-field-row">
                <div class="slip-field-label">Plate/Body No.:</div>
                <div class="slip-field-value">{{ $slip->plate_number ?? '' }}</div>
            </div>

            {{-- QUANTITY / UNIT / PARTICULARS TABLE --}}
            <div class="slip-table-wrap">
                <table class="slip-table">
                    <thead>
                        <tr>
                            <th style="width:34%">Quantity</th>
                            <th style="width:33%">Unit</th>
                            <th style="width:33%">Particulars</th>
                        </tr>
                    </thead>
                    <tbody>
                        {{-- Numeric row --}}
                        <tr class="row-number">
                            <td>{{ $slip->quantity ? rtrim(rtrim(number_format((float)$slip->quantity, 2), '0'), '.') : '' }}</td>
                            <td>{{ strtoupper($slip->unit ?? 'LITERS') }}</td>
                            <td>{{ strtoupper($slip->particulars ?? 'XCS') }}</td>
                        </tr>
                        {{-- Words row --}}
                        <tr class="row-words">
                            <td>{{ $slip->quantity ? strtoupper(numberToWords((float)$slip->quantity)) : '' }}</td>
                            <td></td>
                            <td></td>
                        </tr>
                        {{-- Blank rows --}}
                        <tr class="row-empty"><td></td><td></td><td></td></tr>
                        <tr class="row-empty"><td></td><td></td><td></td></tr>
                    </tbody>
                </table>
            </div>

            {{-- APPROVED BY --}}
            <div class="slip-approved">
                <div class="slip-approved-label">Aproved by:</div>
                <div class="slip-approved-underarea">
                    <div class="slip-approved-line">{{ $slip->approved_by ?? '' }}</div>
                </div>
            </div>

            {{-- NOTE --}}
            <div class="slip-note">
                <strong>Note:</strong> Any alteration on this slip is invalid.
            </div>

        </div>{{-- end slip-body --}}
    </div>{{-- end slip-page --}}

    {{-- SCREEN-ONLY ACTIONS --}}
    <div class="print-actions">
        <button class="print-btn print-btn--primary" onclick="window.print()">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
            </svg>
            Print Slip
        </button>
        <a href="{{ route('fuel.withdrawal-slip.index') }}" class="print-btn print-btn--secondary">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
            </svg>
            New Slip
        </a>
    </div>
</div>

<script>
    // Auto-print when page loads (triggered after Save & Print)
    @if(session('success'))
        window.addEventListener('load', function() {
            setTimeout(function() { window.print(); }, 400);
        });
    @endif
</script>
</body>
</html>