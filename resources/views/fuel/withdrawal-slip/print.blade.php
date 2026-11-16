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
           HEADER – Municipality of Carmen Official Banner
        =============================================== */
        .slip-header {
            position: relative;
            width: 100%;
            height: 168px;
            min-height: 150px;
            max-height: 180px;
            display: flex;
            align-items: center;
            padding: 0 28px;
            overflow: hidden;
            background: linear-gradient(180deg, #1565C0 0%, #1256AD 45%, #0D47A1 100%);
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .slip-header__decor {
            position: absolute;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            overflow: hidden;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        /* Red bottom sweep – rises diagonally toward the right */
        .slip-header__wave--red {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 52%;
            background: linear-gradient(175deg, #E65100 0%, #D84315 18%, #C62828 55%, #B71C1C 100%);
            clip-path: polygon(0 32%, 12% 36%, 28% 30%, 48% 20%, 68% 10%, 88% 4%, 100% 0%, 100% 100%, 0 100%);
        }

        /* Orange accent ribbon overlapping the red zone */
        .slip-header__wave--orange {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 68%;
            height: 40%;
            background: linear-gradient(100deg, transparent 0%, rgba(230, 81, 0, 0.55) 35%, #E65100 70%, #EF6C00 100%);
            clip-path: polygon(0 55%, 30% 42%, 55% 28%, 80% 14%, 100% 6%, 100% 100%, 0 100%);
            opacity: 0.92;
        }

        /* Dark navy diagonal ribbon swoosh */
        .slip-header__wave--navy {
            position: absolute;
            top: 26%;
            left: 0;
            width: 100%;
            height: 44%;
            background: linear-gradient(128deg, #0A2370 0%, #0D1B5E 40%, #051040 100%);
            clip-path: polygon(0 58%, 18% 62%, 38% 44%, 58% 26%, 78% 12%, 100% 2%, 100% 32%, 78% 42%, 55% 58%, 32% 72%, 0 68%);
        }

        /* Gold-white edge highlight on navy ribbon */
        .slip-header__wave--ribbon-glow {
            position: absolute;
            top: 26%;
            left: 0;
            width: 100%;
            height: 44%;
            background: linear-gradient(90deg,
                transparent 0%,
                rgba(255, 255, 255, 0.15) 18%,
                rgba(255, 255, 255, 0.85) 48%,
                rgba(255, 224, 130, 0.75) 72%,
                rgba(255, 183, 77, 0.35) 100%);
            clip-path: polygon(0 58%, 18% 62%, 38% 44%, 58% 26%, 78% 12%, 100% 2%, 100% 8%, 78% 18%, 55% 32%, 32% 46%, 0 42%);
            opacity: 0.9;
        }

        /* Bright blue radial accent – upper right depth */
        .slip-header__wave--blue {
            position: absolute;
            top: -10%;
            right: -5%;
            width: 58%;
            height: 85%;
            background: radial-gradient(ellipse 75% 65% at 72% 38%,
                rgba(66, 165, 245, 0.55) 0%,
                rgba(30, 136, 229, 0.28) 35%,
                transparent 72%);
        }

        /* White-to-light-blue highlight between wave layers */
        .slip-header__wave--highlight {
            position: absolute;
            top: 18%;
            left: 5%;
            width: 92%;
            height: 32%;
            background: linear-gradient(95deg,
                transparent 0%,
                rgba(255, 255, 255, 0.12) 20%,
                rgba(187, 222, 251, 0.5) 50%,
                rgba(255, 255, 255, 0.28) 78%,
                transparent 100%);
            clip-path: polygon(0 72%, 22% 78%, 46% 52%, 70% 28%, 100% 12%, 100% 38%, 72% 50%, 48% 68%, 22% 82%, 0 76%);
        }

        /* Subtle glossy overlay on upper banner */
        .slip-header__gloss {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 38%;
            background: linear-gradient(180deg,
                rgba(255, 255, 255, 0.2) 0%,
                rgba(255, 255, 255, 0.07) 45%,
                transparent 100%);
        }

        .slip-logo {
            position: relative;
            z-index: 5;
            width: 118px;
            height: 118px;
            min-width: 118px;
            margin-right: 18px;
            flex-shrink: 0;
            object-fit: contain;
            object-position: center;
            border-radius: 50%;
        }

        .slip-header-content {
            position: relative;
            z-index: 5;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: #ffffff;
            padding: 0 12px;
            line-height: 1.26;
        }

        .republic-line {
            font-size: 11pt;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.45), 0 2px 6px rgba(0, 0, 0, 0.25);
        }

        .dash-line {
            font-size: 9pt;
            font-weight: 600;
            letter-spacing: 0.15em;
            margin: 2px 0;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.4);
        }

        .office-line {
            font-size: 22pt;
            font-weight: 900;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            margin-top: 1px;
            width: 100%;
            text-shadow: 0 1px 4px rgba(0, 0, 0, 0.5), 0 2px 8px rgba(0, 0, 0, 0.3);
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

        /*
         * Paper alternatives:
         * Short bond quarter: 4.25in x 5.5in
         * Long bond quarter:  4.25in x 6.5in
         * A4 quarter:          105mm x 148.5mm
         * Current compact slip: 4in x 5.18in
         */
        :root {
            --print-sheet-width: 8in;
            --print-sheet-height: 10.5in;
            --slip-width: 4in;
            --slip-height: 5.18in;
            --slip-padding: 0.15in;
            --slip-scale: 0.84;
            --panel-gap: 0.12in;
        }

        @page {
            size: Letter portrait;
            margin: 0.25in;
        }

        html,
        body {
            min-height: 100%;
        }

        body {
            min-width: calc(var(--print-sheet-width) + 0.5in);
            padding: 0.25in;
        }

        .print-preview {
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .print-sheet {
            display: grid;
            grid-template-columns: minmax(0, 43fr) minmax(0, 57fr);
            column-gap: var(--panel-gap);
            width: var(--print-sheet-width);
            height: var(--print-sheet-height);
            padding: 0;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.18);
            page-break-inside: avoid;
            break-inside: avoid-page;
        }

        @media screen and (max-width: 767px) {
            html, body { width: 100%; max-width: 100%; overflow-x: hidden; }
            body { min-width: 0; padding: 0.5rem; }
            .print-preview { width: 100%; min-width: 0; overflow-x: auto; align-items: flex-start; -webkit-overflow-scrolling: touch; }
            .print-sheet { flex: 0 0 auto; }
            .print-actions { max-width: 100%; flex-wrap: wrap; }
            .print-btn { min-height: 44px; }
        }

        .slip-panel {
            min-width: 0;
            overflow: hidden;
        }

        .slip-scale {
            width: var(--slip-width);
            height: 4.3512in;
            transform: scale(var(--slip-scale));
            transform-origin: top left;
        }

        .slip-page {
            display: flex;
            flex-direction: column;
            width: var(--slip-width);
            max-width: none;
            height: var(--slip-height);
            padding: var(--slip-padding);
            overflow: hidden;
            border: 1pt solid #1e3a5f;
            border-radius: 0;
            page-break-after: avoid;
            page-break-inside: avoid;
            break-after: avoid-page;
            break-inside: avoid-page;
        }

        /* 0.98in is about 19% of the compact slip height. */
        .slip-header {
            flex: 0 0 0.98in;
            height: 0.98in;
            min-height: 0;
            max-height: none;
            padding: 0 0.1in;
        }

        .slip-logo {
            flex: 0 0 0.72in;
            width: 0.72in;
            min-width: 0;
            height: 0.72in;
            margin-right: 0.08in;
        }

        .slip-header-content {
            min-width: 0;
            padding: 0 0.03in 0 0;
            line-height: 1.08;
        }

        .republic-line {
            font-size: 6.5pt;
            letter-spacing: 0.02em;
        }

        .dash-line {
            margin: 0.01in 0;
            font-size: 6.5pt;
            letter-spacing: 0.12em;
        }

        .office-line {
            margin-top: 0.01in;
            font-size: 11pt;
            letter-spacing: 0.06em;
            white-space: nowrap;
        }

        .slip-title-area {
            flex: 0 0 auto;
            padding: 0.07in 0 0.055in;
        }

        .slip-title {
            margin-bottom: 0.035in;
            font-size: 11.5pt;
            letter-spacing: 0.045em;
        }

        .slip-meta {
            gap: 0.015in;
        }

        .slip-meta-row {
            font-size: 7pt;
            line-height: 1.05;
        }

        .slip-meta-row .label {
            width: 0.38in;
            margin-right: 0.04in;
            padding-bottom: 0.01in;
        }

        .slip-meta-row span {
            min-width: 1.35in;
            min-height: 0.14in;
            padding: 0 0.03in 0.01in;
            border-bottom-width: 0.75pt;
        }

        .slip-body {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            min-height: 0;
            padding: 0.045in 0 0;
        }

        .slip-field-row {
            flex: 0 0 auto;
            gap: 0.045in;
            min-height: 0.19in;
            margin-bottom: 0.035in;
        }

        .slip-field-label {
            padding-bottom: 0.015in;
            font-size: 7pt;
            line-height: 1.05;
        }

        .slip-field-value,
        .slip-field-value.is-large {
            min-width: 0;
            min-height: 0.16in;
            padding: 0 0.035in 0.015in;
            overflow-wrap: anywhere;
            border-bottom-width: 0.75pt;
            font-size: 7pt;
            line-height: 1.05;
        }

        .slip-field-value.is-large {
            font-size: 7.5pt;
            letter-spacing: 0.025em;
        }

        .slip-table-wrap {
            flex: 0 0 auto;
            margin: 0.045in 0 0.055in;
        }

        .slip-table {
            table-layout: fixed;
            border-width: 1pt;
        }

        .slip-table th,
        .slip-table td {
            padding: 0.025in 0.035in;
            overflow-wrap: anywhere;
            border-width: 0.75pt;
            font-size: 7pt;
            line-height: 1.05;
            vertical-align: middle;
        }

        .slip-table th {
            height: 0.26in;
            font-size: 7pt;
            letter-spacing: 0.035em;
        }

        .slip-table .row-number td {
            height: 0.3in;
            padding: 0.025in 0.035in;
            font-size: 7.5pt;
        }

        .slip-table .row-words td {
            height: 0.33in;
            padding: 0.025in 0.035in;
            font-size: 6.5pt;
            letter-spacing: 0.015em;
        }

        .slip-table .row-empty td {
            height: 0.28in;
            padding: 0;
            font-size: 6.5pt;
        }

        .slip-approved {
            flex: 0 0 auto;
            margin-top: 0.02in;
        }

        .slip-approved-label {
            margin-bottom: 0;
            font-size: 7pt;
            line-height: 1;
        }

        .slip-approved-underarea {
            min-height: 0.38in;
            margin-top: 0.02in;
        }

        .slip-approved-line {
            min-width: 2.05in;
            min-height: 0.13in;
            margin-left: 0.22in;
            padding: 0 0.035in 0.01in;
            overflow-wrap: anywhere;
            border-bottom-width: 0.75pt;
            font-size: 7pt;
            line-height: 1.05;
        }

        .slip-note {
            flex: 0 0 auto;
            margin-top: auto;
            padding: 0.04in 0.06in;
            border-width: 0.75pt;
            border-radius: 2px;
            font-size: 6.5pt;
            line-height: 1.1;
        }

        .print-actions {
            margin-top: 18px;
        }

        .print-btn {
            padding: 10px 24px;
            text-decoration: none;
        }

        /* ===============================================
           DRIVER'S TRIP TICKET
        =============================================== */
        .trip-ticket {
            width: 100%;
            height: 100%;
            padding: 0.28in 0.08in 0.12in 0.16in;
            overflow: hidden;
            border-left: 0.75pt solid #9ca3af;
            color: #000;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8pt;
            line-height: 1.14;
            page-break-inside: avoid;
            break-inside: avoid-page;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .trip-ticket__header {
            display: grid;
            grid-template-columns: 0.9in minmax(0, 1fr);
            align-items: center;
            gap: 0.14in;
            min-height: 0.95in;
            margin-bottom: 0.02in;
        }

        .trip-ticket__logo {
            display: block;
            width: 0.88in;
            height: 0.88in;
            object-fit: contain;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        .trip-ticket__heading {
            text-align: center;
            font-size: 8.4pt;
            line-height: 1.25;
        }

        .trip-ticket__heading h2 {
            margin: 0.16in 0 0;
            color: #000;
            font-size: 9.2pt;
            font-weight: 800;
            text-decoration: underline;
        }

        .trip-ticket__date {
            display: flex;
            width: 1.65in;
            margin: 0.01in 0 0.22in auto;
            flex-direction: column;
            align-items: center;
            font-size: 7.4pt;
        }

        .trip-ticket__write-line {
            width: 100%;
            min-height: 0.18in;
            padding: 0 0.03in 0.01in;
            border-bottom: 0.75pt solid #000;
            text-align: center;
            font-size: 8pt;
        }

        .trip-ticket__section + .trip-ticket__section {
            margin-top: 0.04in;
        }

        .trip-ticket__section-title {
            margin: 0 0 0.04in;
            font-size: 7.8pt;
        }

        .trip-ticket__row {
            display: flex;
            min-width: 0;
            min-height: 0.18in;
            align-items: flex-end;
            gap: 0.035in;
            margin-left: 0.28in;
            font-size: 7.7pt;
            white-space: nowrap;
        }

        .trip-ticket__number {
            width: 0.17in;
            flex: 0 0 0.17in;
            text-align: right;
        }

        .trip-ticket__line {
            min-width: 0.18in;
            flex: 1 1 auto;
            min-height: 0.13in;
            padding: 0 0.025in 0.005in;
            overflow: hidden;
            border-bottom: 0.6pt solid #777;
            text-align: center;
            text-overflow: ellipsis;
        }

        .trip-ticket__line--value {
            font-weight: 700;
        }

        .trip-ticket__unit {
            min-width: 0.47in;
            flex: 0 0 auto;
        }

        .trip-ticket__row--label {
            align-items: center;
        }

        .trip-ticket__row--sub {
            margin-left: 0.72in;
        }

        .trip-ticket__row--sub > :first-child {
            width: 0.14in;
            flex: 0 0 0.14in;
            text-align: right;
        }

        .trip-ticket__row--total > :nth-child(2) {
            flex: 1 1 auto;
            text-align: center;
        }

        .trip-ticket__row--reading {
            margin-left: 0.73in;
        }

        .trip-ticket__certification {
            margin: 0.08in 0.1in 0;
            text-align: center;
            font-size: 7.5pt;
        }

        .trip-ticket__signature {
            display: flex;
            width: 1.75in;
            margin: 0.28in 0.22in 0 auto;
            flex-direction: column;
            align-items: center;
            font-size: 7.4pt;
        }

        .trip-ticket__signature-line {
            display: inline-block;
            width: 100%;
            min-height: 0.15in;
            border-bottom: 0.75pt solid #000;
            text-align: center;
            font-weight: 700;
        }

        .trip-ticket__certification--vehicle {
            margin-top: 0.22in;
        }

        .trip-ticket__noted {
            display: grid;
            grid-template-columns: auto 1.8in;
            justify-content: end;
            align-items: end;
            column-gap: 0.05in;
            margin: 0.22in 0.18in 0 0;
            font-size: 7.5pt;
        }

        .trip-ticket__noted-title {
            grid-column: 2;
            text-align: center;
        }

        .trip-ticket__approval {
            margin: 0.27in 0 0 0.28in;
            font-size: 7.7pt;
        }

        .trip-ticket__mayor {
            display: flex;
            width: 1.75in;
            margin-top: 0.3in;
            flex-direction: column;
            align-items: center;
            text-align: center;
        }

        .trip-ticket__mayor strong {
            width: 100%;
            padding-bottom: 0.015in;
            border-bottom: 0.75pt solid #000;
            font-size: 7.8pt;
        }

        .trip-ticket__mayor span {
            margin-top: 0.015in;
            font-size: 7.5pt;
            font-weight: 700;
        }

        @media print {
            html,
            body {
                width: var(--print-sheet-width);
                height: var(--print-sheet-height);
                min-width: 0;
                min-height: 0;
                overflow: hidden;
                background: #fff;
            }

            body {
                display: block;
                padding: 0;
                margin: 0;
            }

            .print-preview {
                display: block;
            }

            .print-sheet {
                width: var(--print-sheet-width);
                height: var(--print-sheet-height);
                margin: 0;
                box-shadow: none;
                page-break-after: avoid;
                page-break-inside: avoid;
                break-after: avoid-page;
                break-inside: avoid-page;
            }

            .slip-page {
                width: var(--slip-width);
                height: var(--slip-height);
                padding: var(--slip-padding);
                margin: 0;
                border-width: 1pt;
                box-shadow: none;
            }

            .slip-header {
                height: 0.98in;
                padding: 0 0.1in;
            }

            .slip-logo {
                width: 0.72in;
                min-width: 0;
                height: 0.72in;
            }

            .republic-line,
            .dash-line {
                font-size: 6.5pt;
            }

            .office-line {
                font-size: 11pt;
            }

            .print-actions {
                display: none !important;
            }
        }
    </style>
</head>
<body>

<div class="print-preview">
    <main class="print-sheet">
        <section class="slip-panel" aria-label="Withdrawal Slip">
            <div class="slip-scale">
                {{-- ==================== SLIP CARD ==================== --}}
                <div class="slip-page">

        {{-- HEADER – Municipality of Carmen official banner --}}
        <div class="slip-header">

            <div class="slip-header__decor" aria-hidden="true">
                <div class="slip-header__wave slip-header__wave--red"></div>
                <div class="slip-header__wave slip-header__wave--orange"></div>
                <div class="slip-header__wave slip-header__wave--navy"></div>
                <div class="slip-header__wave slip-header__wave--ribbon-glow"></div>
                <div class="slip-header__wave slip-header__wave--blue"></div>
                <div class="slip-header__wave slip-header__wave--highlight"></div>
                <div class="slip-header__gloss"></div>
            </div>

            <img src="{{ asset('images/orglogo.png') }}"
                 alt="Municipality of Carmen Seal"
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
            <div style="font-size:7pt;margin-bottom:.04in;">
                Driver from: {{ strtoupper($slip->homeDepartment?->name ?? 'UNRESOLVED') }} |
                Requested by: {{ strtoupper($slip->requestingDepartment?->name ?? 'ADMIN FALLBACK') }} |
                Charged to: {{ strtoupper($slip->charged_to ?? 'M.O') }}
            </div>
            <div class="slip-field-row">
                <div class="slip-field-label">Charged to :</div>
                <div class="slip-field-value is-large">{{ strtoupper($slip->charged_to ?? '') }}</div>
            </div>

            {{-- Driver/Operator --}}
            <div class="slip-field-row">
                <div class="slip-field-label">Driver/Operator:</div>
                <div class="slip-field-value">{{ strtoupper($slip->driver_name ?? '') }}</div>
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
                <div class="slip-approved-label">Approved by:</div>
                <div class="slip-approved-underarea">
                    <div class="slip-approved-line">{{ strtoupper($slip->approved_by ?? '') }}</div>
                </div>
            </div>

            {{-- NOTE --}}
            <div class="slip-note">
                <strong>Note:</strong> Any alteration on this slip is invalid.
            </div>

        </div>{{-- end slip-body --}}
                </div>{{-- end slip-page --}}
            </div>{{-- end slip-scale --}}
        </section>

        @include('fuel.withdrawal-slip.partials.trip-ticket')
    </main>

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
</div>{{-- end print-preview --}}

<script>
    // Auto-open print dialog when arriving from the form
    @if(session('auto_print') || request()->has('download'))
        window.addEventListener('load', function() {
            setTimeout(function() { window.print(); }, 400);
        });
    @endif
</script>
</body>
</html>
