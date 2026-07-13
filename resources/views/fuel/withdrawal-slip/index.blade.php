@extends('layouts.app')
@section('title', 'Withdrawal Slip')

@section('page_css')
<style>
/* ========== WITHDRAWAL SLIP PAGE ========== */
.ws-page-header {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin-bottom: 1.5rem;
}
.ws-page-header h2 {
    font-size: 1.5rem;
    font-weight: 700;
    color: #111827;
}
.ws-page-header p {
    font-size: 0.875rem;
    color: #6b7280;
}

/* ========== CARD ========== */
.ws-card {
    background: #fff;
    border-radius: 1rem;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 12px rgba(15,23,42,0.06);
    overflow: visible;
}
.ws-card__header {
    background: linear-gradient(135deg, #1e3a5f 0%, #1e40af 60%, #c0392b 100%);
    border-radius: 1rem 1rem 0 0;
    padding: 1.25rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}
.ws-card__header h3 {
    color: #fff;
    font-size: 1.1rem;
    font-weight: 700;
    letter-spacing: 0.02em;
}
.ws-card__header p {
    color: rgba(255,255,255,0.75);
    font-size: 0.8rem;
}
.ws-card__body {
    padding: 1.75rem 1.5rem;
}

/* ========== FORM GRID ========== */
.ws-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.25rem;
}
@media (max-width: 768px) {
    .ws-form-grid { grid-template-columns: 1fr; }
}
.ws-form-grid--3 {
    grid-template-columns: 1fr 1fr 1fr;
}
@media (max-width: 768px) {
    .ws-form-grid--3 { grid-template-columns: 1fr; }
}

/* ========== FIELD STYLES ========== */
.ws-field {
    display: flex;
    flex-direction: column;
    gap: 0.375rem;
}
.ws-field label {
    font-size: 0.8rem;
    font-weight: 600;
    color: #374151;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.ws-input {
    width: 100%;
    padding: 0.625rem 0.875rem;
    border: 1.5px solid #d1d5db;
    border-radius: 0.75rem;
    font-size: 0.95rem;
    color: #111827;
    background: #fff;
    transition: border-color 0.18s, box-shadow 0.18s;
    outline: none;
}
.ws-input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59,130,246,0.12);
}
.ws-input[readonly] {
    background: #f9fafb;
    color: #6b7280;
}

/* ========== QUANTITY DISPLAY ========== */
.ws-qty-wrap {
    display: flex;
    flex-direction: column;
    gap: 0.375rem;
}
.ws-qty-words {
    padding: 0.5rem 0.875rem;
    background: linear-gradient(135deg, #eff6ff, #f0f9ff);
    border: 1.5px solid #bfdbfe;
    border-radius: 0.75rem;
    font-size: 0.875rem;
    font-weight: 700;
    color: #1d4ed8;
    letter-spacing: 0.06em;
    min-height: 2.25rem;
    display: flex;
    align-items: center;
}

/* ========== SEARCHABLE DROPDOWN (custom) ========== */
.ws-dropdown-wrap {
    position: relative;
    width: 100%;
}
.ws-dropdown-wrap.is-open {
    z-index: 60;
}
.ws-dropdown-toggle {
    width: 100%;
    min-height: 2.75rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.625rem 0.875rem;
    border: 1.5px solid #d1d5db;
    border-radius: 0.75rem;
    background: #fff;
    color: #111827;
    text-align: left;
    font-size: 0.95rem;
    cursor: pointer;
    transition: border-color 0.18s, box-shadow 0.18s;
}
.ws-dropdown-toggle:hover {
    border-color: #9ca3af;
}
.ws-dropdown-wrap.is-open .ws-dropdown-toggle {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59,130,246,0.12);
}
.ws-dropdown-toggle .placeholder {
    color: #9ca3af;
}
.ws-dropdown-caret {
    flex-shrink: 0;
    width: 1rem;
    height: 1rem;
    color: #6b7280;
    transition: transform 0.18s;
}
.ws-dropdown-wrap.is-open .ws-dropdown-caret {
    transform: rotate(180deg);
}
.ws-dropdown-panel {
    position: absolute;
    top: calc(100% + 6px);
    left: 0;
    right: 0;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 0.875rem;
    box-shadow: 0 12px 30px rgba(15,23,42,0.12);
    z-index: 50;
    overflow: hidden;
    display: none;
}
.ws-dropdown-wrap.is-open .ws-dropdown-panel {
    display: block;
}
.ws-dropdown-search-wrap {
    padding: 0.65rem 0.75rem 0.5rem;
    border-bottom: 1px solid #f3f4f6;
}
.ws-dropdown-search {
    width: 100%;
    padding: 0.5rem 0.875rem 0.5rem 2.25rem;
    border: 1.5px solid #d1d5db;
    border-radius: 0.625rem;
    background: #f9fafb;
    font-size: 0.9rem;
    outline: none;
    transition: border-color 0.18s;
}
.ws-dropdown-search:focus {
    border-color: #3b82f6;
    background: #fff;
}
.ws-dropdown-search-icon {
    position: absolute;
    left: 1.375rem;
    top: 50%;
    transform: translateY(-50%);
    width: 0.9rem;
    height: 0.9rem;
    color: #9ca3af;
    pointer-events: none;
}
.ws-dropdown-list {
    max-height: 10rem;
    overflow-y: auto;
    padding: 0.35rem;
}
.ws-dropdown-item {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.55rem 0.75rem;
    border-radius: 0.625rem;
    font-size: 0.9rem;
    cursor: pointer;
    color: #111827;
    text-align: left;
    transition: background-color 0.12s;
}
.ws-dropdown-item:hover {
    background: #f3f4f6;
}
.ws-dropdown-item.is-selected {
    background: #eff6ff;
    color: #1d4ed8;
    font-weight: 600;
}
.ws-dropdown-item-label {
    flex: 1;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.ws-dropdown-item-del {
    flex-shrink: 0;
    width: 1.25rem;
    height: 1.25rem;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: transparent;
    color: #d1d5db;
    font-size: 0.75rem;
    transition: background 0.12s, color 0.12s;
    margin-left: 0.25rem;
    cursor: pointer;
    border: none;
    line-height: 1;
}
.ws-dropdown-item-del:hover {
    background: #fee2e2;
    color: #dc2626;
}
.ws-dropdown-empty {
    padding: 0.5rem 0.875rem;
    font-size: 0.8rem;
    color: #9ca3af;
}
.ws-dropdown-footer {
    padding: 0.6rem 0.75rem;
    border-top: 1px solid #f3f4f6;
    display: flex;
    gap: 0.5rem;
    align-items: center;
}
.ws-dropdown-add-input {
    flex: 1;
    padding: 0.45rem 0.75rem;
    border: 1.5px solid #d1d5db;
    border-radius: 0.625rem;
    font-size: 0.875rem;
    outline: none;
    transition: border-color 0.18s;
}
.ws-dropdown-add-input:focus {
    border-color: #3b82f6;
}
.ws-dropdown-add-btn {
    padding: 0.45rem 0.875rem;
    background: #1d4ed8;
    color: #fff;
    border: none;
    border-radius: 0.625rem;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    transition: background 0.15s;
}
.ws-dropdown-add-btn:hover {
    background: #1e40af;
}

/* ========== TABLE ========== */
.ws-table {
    width: 100%;
    border-collapse: collapse;
    border: 1.5px solid #374151;
    border-radius: 0.5rem;
    overflow: hidden;
}
.ws-table th {
    background: #1f2937;
    color: #fff;
    font-size: 0.8rem;
    font-weight: 700;
    text-align: center;
    padding: 0.6rem 1rem;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    border: 1px solid #374151;
}
.ws-table td {
    border: 1px solid #d1d5db;
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
    text-align: center;
    color: #111827;
}
.ws-table tr.is-words td {
    font-weight: 700;
    font-size: 0.95rem;
    letter-spacing: 0.04em;
    color: #111827;
    padding: 0.4rem 0.75rem;
}
.ws-table tr.is-empty td {
    height: 2rem;
}

/* ========== DIVIDER ========== */
.ws-divider {
    border: none;
    border-top: 1.5px solid #e5e7eb;
    margin: 1.5rem 0;
}

/* ========== ACTION BUTTONS ========== */
.ws-actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.75rem;
    margin-top: 1.5rem;
}
.ws-btn-save {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.65rem 1.5rem;
    background: linear-gradient(180deg,#1d4ed8 0%,#1e40af 100%);
    color: #fff;
    border: none;
    border-radius: 0.75rem;
    font-size: 0.9rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 2px 8px rgba(29,78,216,0.3);
    transition: all 0.2s;
}
.ws-btn-save:hover {
    background: linear-gradient(180deg,#1e40af 0%,#1e3a8a 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(29,78,216,0.4);
}
.ws-btn-print {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.65rem 1.5rem;
    background: #f9fafb;
    color: #374151;
    border: 1.5px solid #d1d5db;
    border-radius: 0.75rem;
    font-size: 0.9rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s;
}
.ws-btn-print:hover {
    background: #f3f4f6;
    border-color: #9ca3af;
    transform: translateY(-1px);
}

/* Slip number badge */
.ws-slip-no-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.25rem 0.75rem;
    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 999px;
    color: #fff;
    font-size: 0.8rem;
    font-weight: 600;
}

/* Section title */
.ws-section-title {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #6b7280;
    margin-bottom: 0.875rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.ws-section-title::after {
    content: '';
    flex: 1;
    height: 1px;
    background: #e5e7eb;
}
</style>
@endsection

@section('content')
<div class="ws-page-header">
    <h2>Withdrawal Slip</h2>
    <p>Create and print a fuel withdrawal slip for a driver/operator.</p>
</div>

@if($errors->any())
<div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
    <ul class="list-disc list-inside space-y-1">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</div>
@endif

<form method="POST" action="{{ route('fuel.withdrawal-slip.store') }}" id="withdrawalSlipForm">
    @csrf

    <div class="ws-card">
        {{-- Header --}}
        <div class="ws-card__header">
            <img src="{{ asset('images/orglogo.png') }}" alt="Org Logo" style="width:52px;height:52px;object-fit:contain;border-radius:6px;background:#fff;padding:2px;">
            <div style="flex:1">
                <div style="font-size:0.7rem;color:rgba(255,255,255,0.8);font-weight:500;letter-spacing:0.04em;margin-bottom:2px;">Republic of the Philippines · Province of Davao del Norte · Municipality of Carmen</div>
                <h3>OFFICE OF THE MAYOR – Withdrawal Slip</h3>
            </div>
            <div class="ws-slip-no-badge">
                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                Slip #<span id="slipNoDisplay">{{ $nextSlipNumber }}</span>
            </div>
        </div>

        <div class="ws-card__body">
            {{-- ===== SLIP META (No. & Date) ===== --}}
            <div class="ws-section-title">Slip Details</div>
            <div class="ws-form-grid" style="margin-bottom:1.25rem;">
                <div class="ws-field">
                    <label for="slip_number">No.</label>
                    <input id="slip_number" type="text" name="slip_number" class="ws-input"
                        value="{{ old('slip_number', $nextSlipNumber) }}"
                        oninput="document.getElementById('slipNoDisplay').textContent = this.value || '—'">
                </div>
                <div class="ws-field">
                    <label for="date">Date</label>
                    <input id="date" type="date" name="date" class="ws-input"
                        value="{{ old('date', $today) }}" required>
                </div>
            </div>

            {{-- ===== CHARGED TO & DRIVER ===== --}}
            <div class="ws-section-title">Vehicle & Personnel</div>
            <div class="ws-form-grid" style="margin-bottom:1.25rem;">
                {{-- Charged To --}}
                <div class="ws-field">
                    <label>Charged To</label>
                    <input type="hidden" name="charged_to" id="charged_to_val" value="{{ old('charged_to', 'M.O') }}">
                    @include('fuel.withdrawal-slip._dropdown', [
                        'dropId'   => 'chargedToDropdown',
                        'options'  => $chargedToOptions,
                        'selected' => old('charged_to', 'M.O'),
                        'placeholder' => 'Select charged to...',
                        'hiddenId' => 'charged_to_val',
                    ])
                </div>
                {{-- Driver/Operator --}}
                <div class="ws-field">
                    <label>Driver / Operator</label>
                    <input type="hidden" name="driver_name" id="driver_name_val" value="{{ old('driver_name', '') }}">
                    @include('fuel.withdrawal-slip._dropdown', [
                        'dropId'   => 'driverDropdown',
                        'options'  => $driverOptions,
                        'selected' => old('driver_name', ''),
                        'placeholder' => 'Select or add driver...',
                        'hiddenId' => 'driver_name_val',
                    ])
                </div>
            </div>

            {{-- Plate/Body No. --}}
            <div class="ws-field" style="margin-bottom:1.25rem;">
                <label>Plate / Body No.</label>
                <input type="hidden" name="plate_number" id="plate_number_val" value="{{ old('plate_number', '') }}">
                @php
                    $plateOptions = $managedAssets->map(fn($a) => $a->fuel_identifier)->toArray();
                @endphp
                @include('fuel.withdrawal-slip._dropdown', [
                    'dropId'   => 'plateDropdown',
                    'options'  => $plateOptions,
                    'selected' => old('plate_number', ''),
                    'placeholder' => 'Select plate/body no....',
                    'hiddenId' => 'plate_number_val',
                    'allowAdd' => false,
                ])
            </div>

            <hr class="ws-divider">

            {{-- ===== QUANTITY / UNIT / PARTICULARS TABLE ===== --}}
            <div class="ws-section-title">Fuel Details</div>
            <div class="ws-form-grid ws-form-grid--3" style="margin-bottom:1.25rem;">
                {{-- Quantity --}}
                <div class="ws-qty-wrap">
                    <label class="ws-field" style="gap:0.375rem;">
                        <span style="font-size:0.8rem;font-weight:600;color:#374151;text-transform:uppercase;letter-spacing:0.04em;">Quantity</span>
                        <input id="ws_quantity" type="number" name="quantity" class="ws-input"
                            min="0" step="0.01" placeholder="e.g. 3"
                            value="{{ old('quantity', '') }}"
                            oninput="updateQtyWords(this.value)">
                    </label>
                    <div class="ws-qty-words" id="ws_qty_words">
                        {{ old('quantity') ? '' : 'Amount in words' }}
                    </div>
                </div>

                {{-- Unit --}}
                <div class="ws-field">
                    <label>Unit</label>
                    <input type="hidden" name="unit" id="unit_val" value="{{ old('unit', 'LITERS') }}">
                    @include('fuel.withdrawal-slip._dropdown', [
                        'dropId'   => 'unitDropdown',
                        'options'  => $unitOptions,
                        'selected' => old('unit', 'LITERS'),
                        'placeholder' => 'Select unit...',
                        'hiddenId' => 'unit_val',
                    ])
                </div>

                {{-- Particulars --}}
                <div class="ws-field">
                    <label>Particulars</label>
                    <input type="hidden" name="particulars" id="particulars_val" value="{{ old('particulars', 'XCS') }}">
                    @include('fuel.withdrawal-slip._dropdown', [
                        'dropId'   => 'particularsDropdown',
                        'options'  => $particularsOptions,
                        'selected' => old('particulars', 'XCS'),
                        'placeholder' => 'Select particulars...',
                        'hiddenId' => 'particulars_val',
                    ])
                </div>
            </div>

            {{-- Live preview table (matches print layout) --}}
            <div style="margin-bottom:1.5rem;overflow-x:auto;">
                <table class="ws-table">
                    <thead>
                        <tr>
                            <th style="width:33%">Quantity</th>
                            <th style="width:33%">Unit</th>
                            <th style="width:33%">Particulars</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr id="previewNumRow">
                            <td id="prev_qty">—</td>
                            <td id="prev_unit">LITERS</td>
                            <td id="prev_particulars">XCS</td>
                        </tr>
                        <tr class="is-words">
                            <td id="prev_words" style="text-align:center;">—</td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr class="is-empty"><td></td><td></td><td></td></tr>
                        <tr class="is-empty"><td></td><td></td><td></td></tr>
                    </tbody>
                </table>
            </div>

            <hr class="ws-divider">

            {{-- ===== APPROVED BY ===== --}}
            <div class="ws-section-title">Authorization</div>
            <div class="ws-form-grid" style="margin-bottom:0.5rem;">
                <div class="ws-field">
                    <label for="approved_by">Approved By</label>
                    <input id="approved_by" type="text" name="approved_by" class="ws-input"
                        value="{{ old('approved_by', $staffName) }}" required>
                </div>
            </div>

        </div>{{-- end card body --}}
    </div>

    {{-- Actions --}}
    <div class="ws-actions">
        <button type="submit" name="_action" value="save" class="ws-btn-save">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/></svg>
            Save Slip
        </button>
        <button type="submit" name="_action" value="print" class="ws-btn-print" id="saveAndPrintBtn">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Save &amp; Print
        </button>
    </div>
</form>
@endsection

@section('scripts')
<script>
// ===================== NUMBER TO WORDS =====================
const ones = ['','ONE','TWO','THREE','FOUR','FIVE','SIX','SEVEN','EIGHT','NINE',
              'TEN','ELEVEN','TWELVE','THIRTEEN','FOURTEEN','FIFTEEN','SIXTEEN',
              'SEVENTEEN','EIGHTEEN','NINETEEN'];
const tens = ['','','TWENTY','THIRTY','FORTY','FIFTY','SIXTY','SEVENTY','EIGHTY','NINETY'];

function belowThousand(n) {
    if (n === 0) return '';
    if (n < 20) return ones[n];
    if (n < 100) return tens[Math.floor(n/10)] + (n%10 ? '-'+ones[n%10] : '');
    return ones[Math.floor(n/100)] + ' HUNDRED' + (n%100 ? ' AND ' + belowThousand(n%100) : '');
}

function numberToWords(num) {
    if (num === null || num === '' || isNaN(num)) return '';
    const n = parseFloat(num);
    if (n < 0) return 'NEGATIVE ' + numberToWords(-n);
    const whole = Math.floor(n);
    const dec = Math.round((n - whole) * 100);

    let words = '';
    if (whole === 0) {
        words = 'ZERO';
    } else if (whole < 1000) {
        words = belowThousand(whole);
    } else if (whole < 1000000) {
        words = belowThousand(Math.floor(whole/1000)) + ' THOUSAND';
        if (whole % 1000) words += ' ' + belowThousand(whole % 1000);
    } else {
        words = belowThousand(Math.floor(whole/1000000)) + ' MILLION';
        const rem = whole % 1000000;
        if (rem >= 1000) words += ' ' + belowThousand(Math.floor(rem/1000)) + ' THOUSAND';
        if (rem % 1000) words += ' ' + belowThousand(rem % 1000);
    }

    if (dec > 0) {
        words += ' AND ' + dec + '/100';
    }
    return words;
}

function updateQtyWords(val) {
    const words = numberToWords(val);
    const el = document.getElementById('ws_qty_words');
    const prevNum = document.getElementById('prev_qty');
    const prevWords = document.getElementById('prev_words');

    el.textContent = words || 'Amount in words';
    prevNum.textContent = val || '—';
    prevWords.textContent = words || '—';
}

// Update preview for unit & particulars
function updatePreviewUnit(val)        { document.getElementById('prev_unit').textContent = val || '—'; }
function updatePreviewParticulars(val) { document.getElementById('prev_particulars').textContent = val || '—'; }

// On page load, initialize preview from old() values
(function() {
    const qty = document.getElementById('ws_quantity').value;
    if (qty) updateQtyWords(qty);

    const unitHidden = document.getElementById('unit_val');
    if (unitHidden) updatePreviewUnit(unitHidden.value);

    const partHidden = document.getElementById('particulars_val');
    if (partHidden) updatePreviewParticulars(partHidden.value);
})();

// ===================== DROPDOWN LOGIC =====================
document.querySelectorAll('.ws-dropdown-wrap').forEach(function(wrap) {
    const toggle    = wrap.querySelector('.ws-dropdown-toggle');
    const panel     = wrap.querySelector('.ws-dropdown-panel');
    const searchEl  = wrap.querySelector('.ws-dropdown-search');
    const list      = wrap.querySelector('.ws-dropdown-list');
    const emptyEl   = wrap.querySelector('.ws-dropdown-empty');
    const addInput  = wrap.querySelector('.ws-dropdown-add-input');
    const addBtn    = wrap.querySelector('.ws-dropdown-add-btn');
    const hiddenId  = wrap.dataset.hiddenId;
    const previewFn = wrap.dataset.previewFn;
    const hidden    = hiddenId ? document.getElementById(hiddenId) : null;
    const toggleVal = toggle.querySelector('.ws-toggle-val');

    function getCurrentOptions() {
        return Array.from(list.querySelectorAll('.ws-dropdown-item')).map(el => ({
            value: el.dataset.value,
            deletable: el.dataset.deletable === '1',
        }));
    }

    function renderList(filter) {
        filter = (filter || '').toLowerCase();
        let visible = 0;
        list.querySelectorAll('.ws-dropdown-item').forEach(function(item) {
            const match = item.dataset.value.toLowerCase().includes(filter);
            item.style.display = match ? '' : 'none';
            if (match) visible++;
        });
        if (emptyEl) emptyEl.style.display = visible === 0 ? '' : 'none';
    }

    function selectValue(val) {
        if (hidden) hidden.value = val;
        toggleVal.textContent = val || toggle.dataset.placeholder;
        toggleVal.classList.toggle('placeholder', !val);
        list.querySelectorAll('.ws-dropdown-item').forEach(function(item) {
            item.classList.toggle('is-selected', item.dataset.value === val);
        });
        closePanel();
        // preview callbacks
        if (previewFn === 'unit') updatePreviewUnit(val);
        if (previewFn === 'particulars') updatePreviewParticulars(val);
    }

    function addOption(val) {
        val = val.trim();
        if (!val) return;
        const exists = Array.from(list.querySelectorAll('.ws-dropdown-item')).some(i => i.dataset.value.toLowerCase() === val.toLowerCase());
        if (exists) { selectValue(val); return; }
        const item = createItem(val, true);
        list.appendChild(item);
        selectValue(val);
        if (addInput) addInput.value = '';
    }

    function createItem(val, deletable) {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'ws-dropdown-item';
        item.dataset.value = val;
        item.dataset.deletable = deletable ? '1' : '0';
        item.innerHTML = `<span class="ws-dropdown-item-label">${val}</span>` +
            (deletable ? `<span class="ws-dropdown-item-del" title="Remove">✕</span>` : '');
        item.addEventListener('click', function(e) {
            if (e.target.classList.contains('ws-dropdown-item-del')) {
                if (hidden && hidden.value === val) selectValue('');
                item.remove();
                renderList(searchEl ? searchEl.value : '');
                return;
            }
            selectValue(val);
        });
        return item;
    }

    // Populate initial items
    const initOptions = JSON.parse(wrap.dataset.options || '[]');
    const initSelected = wrap.dataset.selected || '';
    initOptions.forEach(function(opt) {
        list.appendChild(createItem(opt, true));
    });
    // Set initial value display
    if (initSelected) {
        toggleVal.textContent = initSelected;
        toggleVal.classList.remove('placeholder');
        list.querySelectorAll('.ws-dropdown-item').forEach(function(item) {
            item.classList.toggle('is-selected', item.dataset.value === initSelected);
        });
    } else {
        toggleVal.textContent = toggle.dataset.placeholder;
        toggleVal.classList.add('placeholder');
    }

    function openPanel() {
        wrap.classList.add('is-open');
        if (searchEl) { searchEl.value = ''; searchEl.focus(); renderList(''); }
    }
    function closePanel() { wrap.classList.remove('is-open'); }

    toggle.addEventListener('click', function(e) {
        e.stopPropagation();
        wrap.classList.contains('is-open') ? closePanel() : openPanel();
    });
    if (searchEl) searchEl.addEventListener('input', function() { renderList(this.value); });
    if (addInput) addInput.addEventListener('keydown', function(e) { if (e.key === 'Enter') { e.preventDefault(); addOption(this.value); } });
    if (addBtn) addBtn.addEventListener('click', function() { addOption(addInput ? addInput.value : ''); });

    document.addEventListener('click', function(e) {
        if (!wrap.contains(e.target)) closePanel();
    });

    renderList('');
});
</script>
@endsection
