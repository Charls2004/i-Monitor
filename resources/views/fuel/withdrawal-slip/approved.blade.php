@extends('layouts.app')
@section('title', 'Approved Withdrawal Slips')

@section('page_css')
<style>
/* ========== WITHDRAWAL SLIP PAGE ========== */
.ws-page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
}
.ws-page-header__left h2 {
    font-size: 1.5rem;
    font-weight: 700;
    color: #111827;
}
.ws-page-header__left p {
    font-size: 0.875rem;
    color: #6b7280;
    margin-top: 2px;
}

/* New Slip button */
.ws-new-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.5rem 1rem;
    background: #2563eb;
    color: #fff;
    border: none;
    border-radius: 0.6rem;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
    box-shadow: 0 2px 8px rgba(37,99,235,0.25);
    transition: all 0.18s;
    letter-spacing: 0.01em;
}
.ws-new-btn:hover {
    background: #1d4ed8;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(29,78,216,0.3);
}

/* ========== SAVED SLIPS LIST ========== */
.ws-list-card {
    background: #fff;
    border-radius: 1rem;
    border: 1px solid #e5e7eb;
    box-shadow: 0 2px 12px rgba(15,23,42,0.06);
    overflow: hidden;
}
.ws-list-card__header {
    background: #1e3a5f;
    padding: 1rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}
.ws-list-card__header h3 {
    color: #fff;
    font-size: 1rem;
    font-weight: 700;
}
.ws-list-card__header p {
    color: rgba(255,255,255,0.72);
    font-size: 0.78rem;
}
.ws-slip-count {
    margin-left: auto;
    background: rgba(255,255,255,0.18);
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 999px;
    color: #fff;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.2rem 0.65rem;
}

/* Table */
.ws-table-wrap {
    overflow-x: auto;
}
.ws-slip-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
}
.ws-slip-table thead tr {
    background: #f8fafc;
    border-bottom: 2px solid #e5e7eb;
}
.ws-slip-table th {
    padding: 0.75rem 1rem;
    text-align: left;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #6b7280;
    white-space: nowrap;
}
.ws-slip-table td {
    padding: 0.75rem 1rem;
    border-bottom: 1px solid #f3f4f6;
    color: #374151;
    vertical-align: middle;
}
.ws-slip-table tbody tr:last-child td {
    border-bottom: none;
}
.ws-slip-table tbody tr:hover td {
    background: #f8fafc;
}

/* Slip number badge */
.ws-slip-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    background: linear-gradient(135deg, #eff6ff, #dbeafe);
    border: 1px solid #bfdbfe;
    border-radius: 999px;
    color: #1d4ed8;
    font-size: 0.75rem;
    font-weight: 700;
    padding: 0.2rem 0.65rem;
}

/* Action buttons */
.ws-action-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.4rem 0.85rem;
    border-radius: 0.5rem;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
    text-decoration: none;
    border: none;
    white-space: nowrap;
}
.ws-action-btn--primary {
    background: linear-gradient(135deg, #059669, #047857);
    color: #fff;
    box-shadow: 0 1px 4px rgba(5,150,105,0.3);
}
.ws-action-btn--primary:hover {
    background: linear-gradient(135deg, #047857, #065f46);
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(5,150,105,0.4);
}
.ws-action-btn--print {
    background: #1e3a5f;
    color: #fff;
    border: 1px solid #1e3a5f;
    box-shadow: 0 1px 4px rgba(15,23,42,0.18);
}
.ws-action-btn--print:hover {
    background: #1e3a8a;
    border-color: #1e3a8a;
}
.ws-action-btn--used {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
    cursor: not-allowed;
    box-shadow: none;
    pointer-events: none;
}
.ws-action-btn--danger {
    background: #fff;
    color: #dc2626;
    border: 1.5px solid #fca5a5;
    box-shadow: 0 1px 3px rgba(220,38,38,0.1);
}
.ws-action-btn--danger:hover {
    background: #dc2626;
    color: #fff;
    border-color: #dc2626;
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(220,38,38,0.35);
}
.ws-slip-row--used {
    background: #fef2f2;
}
.ws-slip-row--used td {
    color: #6b7280;
}

/* Empty state */
.ws-empty {
    padding: 3rem 2rem;
    text-align: center;
}
.ws-empty__icon {
    width: 3rem;
    height: 3rem;
    margin: 0 auto 1rem;
    color: #d1d5db;
}
.ws-empty__title {
    font-size: 1rem;
    font-weight: 600;
    color: #374151;
    margin-bottom: 0.25rem;
}
.ws-empty__text {
    font-size: 0.875rem;
    color: #9ca3af;
}

/* ========== MODAL ========== */
.ws-modal-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(15,23,42,0.55);
    backdrop-filter: blur(3px);
    z-index: 100;
    display: none;
    align-items: flex-start;
    justify-content: center;
    padding: 2rem 1rem;
    overflow-y: auto;
}
.ws-modal-backdrop.is-open {
    display: flex;
}
.ws-modal {
    background: #fff;
    border-radius: 1rem;
    width: 100%;
    max-width: 780px;
    box-shadow: 0 20px 60px rgba(15,23,42,0.25);
    overflow: hidden;
    animation: ws-modal-in 0.22s ease;
    margin: auto;
}
@keyframes ws-modal-in {
    from { opacity: 0; transform: translateY(-18px) scale(0.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}

/* CARD inside modal */
.ws-card__header {
    background: #1e3a5f;
    padding: 1.1rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
}
.ws-card__header h3 {
    color: #fff;
    font-size: 1rem;
    font-weight: 700;
    letter-spacing: 0.02em;
}
.ws-card__header p {
    color: rgba(255,255,255,0.75);
    font-size: 0.78rem;
}
.ws-card__body {
    padding: 1.5rem 1.5rem 1.25rem;
}
.ws-modal-close {
    margin-left: auto;
    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 50%;
    width: 2rem;
    height: 2rem;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    color: #fff;
    font-size: 1rem;
    line-height: 1;
    transition: background 0.15s;
    flex-shrink: 0;
}
.ws-modal-close:hover {
    background: rgba(255,255,255,0.28);
}

/* ========== FORM GRID ========== */
.ws-form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.1rem;
}
@media (max-width: 640px) {
    .ws-form-grid { grid-template-columns: 1fr; }
}
.ws-form-grid--3 {
    grid-template-columns: 1fr 1fr 1fr;
}
@media (max-width: 640px) {
    .ws-form-grid--3 { grid-template-columns: 1fr; }
}

/* ========== FIELD STYLES ========== */
.ws-field {
    display: flex;
    flex-direction: column;
    gap: 0.35rem;
}
.ws-field label {
    font-size: 0.78rem;
    font-weight: 600;
    color: #374151;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}
.ws-input {
    width: 100%;
    padding: 0.575rem 0.875rem;
    border: 1.5px solid #d1d5db;
    border-radius: 0.65rem;
    font-size: 0.93rem;
    color: #111827;
    background: #fff;
    transition: border-color 0.18s, box-shadow 0.18s;
    outline: none;
}
.ws-input:focus {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59,130,246,0.12);
}

/* ========== QUANTITY DISPLAY ========== */
.ws-qty-words {
    padding: 0.45rem 0.875rem;
    background: linear-gradient(135deg, #eff6ff, #f0f9ff);
    border: 1.5px solid #bfdbfe;
    border-radius: 0.65rem;
    font-size: 0.82rem;
    font-weight: 700;
    color: #1d4ed8;
    letter-spacing: 0.05em;
    min-height: 2.1rem;
    display: flex;
    align-items: center;
}

/* ========== SEARCHABLE DROPDOWN (custom) ========== */
.ws-dropdown-wrap {
    position: relative;
    width: 100%;
}
.ws-dropdown-wrap.is-open {
    z-index: 200;
}
.ws-dropdown-toggle {
    width: 100%;
    min-height: 2.6rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.575rem 0.875rem;
    border: 1.5px solid #d1d5db;
    border-radius: 0.65rem;
    background: #fff;
    color: #111827;
    text-align: left;
    font-size: 0.93rem;
    cursor: pointer;
    transition: border-color 0.18s, box-shadow 0.18s;
}
.ws-dropdown-toggle:hover { border-color: #9ca3af; }
.ws-dropdown-wrap.is-open .ws-dropdown-toggle {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59,130,246,0.12);
}
.ws-dropdown-toggle .placeholder { color: #9ca3af; }
.ws-dropdown-caret {
    flex-shrink: 0;
    width: 1rem;
    height: 1rem;
    color: #6b7280;
    transition: transform 0.18s;
}
.ws-dropdown-wrap.is-open .ws-dropdown-caret { transform: rotate(180deg); }
.ws-dropdown-panel {
    position: absolute;
    top: calc(100% + 5px);
    left: 0;
    right: 0;
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 0.75rem;
    box-shadow: 0 12px 30px rgba(15,23,42,0.12);
    z-index: 200;
    overflow: hidden;
    display: none;
}
.ws-dropdown-wrap.is-open .ws-dropdown-panel { display: block; }
.ws-dropdown-search-wrap {
    padding: 0.6rem 0.75rem 0.45rem;
    border-bottom: 1px solid #f3f4f6;
    position: relative;
}
.ws-dropdown-search {
    width: 100%;
    padding: 0.45rem 0.875rem 0.45rem 2.1rem;
    border: 1.5px solid #d1d5db;
    border-radius: 0.5rem;
    background: #f9fafb;
    font-size: 0.875rem;
    outline: none;
}
.ws-dropdown-search:focus { border-color: #3b82f6; background: #fff; }
.ws-dropdown-search-icon {
    position: absolute;
    left: 1.3rem;
    top: 50%;
    transform: translateY(-50%);
    width: 0.85rem;
    height: 0.85rem;
    color: #9ca3af;
    pointer-events: none;
}
.ws-dropdown-list {
    max-height: 9rem;
    overflow-y: auto;
    padding: 0.3rem;
}
.ws-dropdown-item {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.5rem 0.65rem;
    border-radius: 0.5rem;
    font-size: 0.875rem;
    cursor: pointer;
    color: #111827;
    text-align: left;
    transition: background-color 0.12s;
}
.ws-dropdown-item:hover { background: #f3f4f6; }
.ws-dropdown-item.is-selected { background: #eff6ff; color: #1d4ed8; font-weight: 600; }
.ws-dropdown-item-label { flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ws-dropdown-item-del {
    flex-shrink: 0;
    width: 1.2rem;
    height: 1.2rem;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: transparent;
    color: #d1d5db;
    font-size: 0.7rem;
    margin-left: 0.2rem;
    cursor: pointer;
    border: none;
    line-height: 1;
    transition: background 0.12s, color 0.12s;
}
.ws-dropdown-item-del:hover { background: #fee2e2; color: #dc2626; }
.ws-dropdown-empty { padding: 0.45rem 0.75rem; font-size: 0.78rem; color: #9ca3af; }
.ws-dropdown-footer {
    padding: 0.5rem 0.65rem;
    border-top: 1px solid #f3f4f6;
    display: flex;
    gap: 0.4rem;
    align-items: center;
}
.ws-dropdown-add-input {
    flex: 1;
    padding: 0.4rem 0.65rem;
    border: 1.5px solid #d1d5db;
    border-radius: 0.5rem;
    font-size: 0.84rem;
    outline: none;
}
.ws-dropdown-add-input:focus { border-color: #3b82f6; }
.ws-dropdown-add-btn {
    padding: 0.4rem 0.75rem;
    background: #2563eb;
    color: #fff;
    border: none;
    border-radius: 0.5rem;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    white-space: nowrap;
}
.ws-dropdown-add-btn:hover { background: #1d4ed8; }

/* ========== TABLE in modal preview ========== */
.ws-table {
    width: 100%;
    border-collapse: collapse;
    border: 1.5px solid #374151;
    overflow: hidden;
}
.ws-table th {
    background: #1f2937;
    color: #fff;
    font-size: 0.75rem;
    font-weight: 700;
    text-align: center;
    padding: 0.5rem 0.75rem;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    border: 1px solid #374151;
}
.ws-table td {
    border: 1px solid #d1d5db;
    padding: 0.45rem 0.65rem;
    font-size: 0.84rem;
    text-align: center;
    color: #111827;
}
.ws-table tr.is-words td {
    font-weight: 700;
    font-size: 0.875rem;
    letter-spacing: 0.03em;
}
.ws-table tr.is-empty td { height: 1.75rem; }

/* Divider */
.ws-divider { border: none; border-top: 1.5px solid #e5e7eb; margin: 1.1rem 0; }

/* Section title */
.ws-section-title {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: #6b7280;
    margin-bottom: 0.75rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.ws-section-title::after { content: ''; flex: 1; height: 1px; background: #e5e7eb; }

/* Action row */
.ws-modal-actions {
    display: flex;
    justify-content: flex-end;
    gap: 0.65rem;
    padding: 1rem 1.5rem;
    border-top: 1px solid #f3f4f6;
    background: #fafafa;
}
.ws-btn-save {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.575rem 1.25rem;
    background: #2563eb;
    color: #fff;
    border: none;
    border-radius: 0.65rem;
    font-size: 0.875rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 2px 8px rgba(37,99,235,0.25);
    transition: background 0.2s;
}
.ws-btn-save:hover {
    background: #1d4ed8;
}
.ws-btn-cancel {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.575rem 1.1rem;
    background: #fff;
    color: #374151;
    border: 1.5px solid #d1d5db;
    border-radius: 0.65rem;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s;
}
.ws-btn-cancel:hover { background: #f9fafb; border-color: #9ca3af; }

/* Slip number badge */
.ws-slip-no-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.2rem 0.65rem;
    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.3);
    border-radius: 999px;
    color: #fff;
    font-size: 0.75rem;
    font-weight: 600;
}

/* Alert */
.ws-alert-success {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    padding: 0.75rem 1rem;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 0.75rem;
    color: #166534;
    font-size: 0.875rem;
    font-weight: 500;
    margin-bottom: 1.25rem;
}
</style>
@endsection

@section('content')
{{-- Page Header --}}
<div class="ws-page-header">
    <div class="ws-page-header__left">
        <h2>Approved Withdrawal Slips</h2>
        <p>View past withdrawal slips that have been approved.</p>
    </div>
    <div style="display:flex;gap:0.5rem;align-items:center;">
        <a href="{{ route('fuel.withdrawal-slip.archived') }}" class="ws-btn-cancel" style="background: #fff; text-decoration:none;">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
            Archived Slips
        </a>
        <a href="{{ route('fuel.withdrawal-slip.index') }}" class="ws-btn-cancel" style="background: #fff; text-decoration:none;">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back to Active Slips
        </a>
    </div>
</div>

{{-- Success alert --}}
@if(session('success'))
<div class="ws-alert-success" id="wsSuccessAlert">
    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    {{ session('success') }}
</div>
@endif

@if(session('error'))
<div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
    {{ session('error') }}
</div>
@endif

@if($errors->any())
<div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
    <ul class="list-disc list-inside space-y-1">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</div>
@endif

{{-- ===== SEARCH / SORT BAR ===== --}}
<form method="GET" action="{{ route('fuel.withdrawal-slip.approved') }}" class="ws-filter-bar" style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;margin-bottom:1rem;">
    <div style="position:relative;flex:1;min-width:180px;">
        <svg style="position:absolute;left:0.6rem;top:50%;transform:translateY(-50%);width:14px;height:14px;color:#9ca3af;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        <input type="text" name="ws_search" value="{{ $wsSearch ?? '' }}" placeholder="Search slip #, driver, plate..."
               style="width:100%;padding:0.45rem 0.75rem 0.45rem 2rem;border:1px solid #d1d5db;border-radius:0.5rem;font-size:0.82rem;outline:none;">
    </div>
    <select name="ws_sort" onchange="this.form.submit()" style="padding:0.45rem 0.75rem;border:1px solid #d1d5db;border-radius:0.5rem;font-size:0.82rem;background:#fff;">
        <option value="latest"      {{ ($wsSort ?? 'latest') === 'latest'      ? 'selected' : '' }}>Latest First</option>
        <option value="oldest"      {{ ($wsSort ?? '') === 'oldest'            ? 'selected' : '' }}>Oldest First</option>
        <option value="slip_number" {{ ($wsSort ?? '') === 'slip_number'       ? 'selected' : '' }}>Slip Number</option>
        <option value="driver"      {{ ($wsSort ?? '') === 'driver'            ? 'selected' : '' }}>Driver Name</option>
    </select>
    <button type="submit" style="padding:0.45rem 1rem;background:#2563eb;color:#fff;border:none;border-radius:0.5rem;font-size:0.82rem;font-weight:600;cursor:pointer;">Search</button>
    @if(filled($wsSearch ?? ''))
        <a href="{{ route('fuel.withdrawal-slip.approved') }}" style="padding:0.45rem 0.75rem;border:1px solid #d1d5db;border-radius:0.5rem;font-size:0.82rem;color:#374151;text-decoration:none;background:#fff;">Clear</a>
    @endif
</form>

{{-- ===== SAVED SLIPS LIST ===== --}}
<div class="ws-list-card">
    <div class="ws-list-card__header">
        <div>
            <h3>Approved Slips</h3>
        </div>
        <span class="ws-slip-count">{{ $approvedSlips->count() }} {{ Str::plural('Slip', $approvedSlips->count()) }}</span>
    </div>

    <div class="ws-table-wrap">
        @if($approvedSlips->isEmpty())
        <div class="ws-empty">
            <svg class="ws-empty__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <div class="ws-empty__title">No Withdrawal Slips Yet</div>
            <div class="ws-empty__text">There are no Approved Slips at the moment.</div>
        </div>
        @else
        <table class="ws-slip-table">
            <thead>
                <tr>
                    <th>Slip #</th>
                    <th>Date</th>
                    <th>Driver / Operator</th>
                    <th>Plate / Body No.</th>
                    <th>Qty</th>
                    <th>Unit</th>
                    <th>Particulars</th>
                    <th>Status</th>
                    <th style="text-align:center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach($approvedSlips as $slip)
                <tr class="{{ $slip->isUsedInRecord() ? 'ws-slip-row--used' : '' }}">
                    <td>
                        <span class="ws-slip-badge">
                            <svg width="10" height="10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                            {{ $slip->slip_number ?? '—' }}
                        </span>
                    </td>
                    <td>{{ $slip->date ? $slip->date->format('m/d/Y') : '—' }}</td>
                    <td>{{ $slip->driver_name ?? '—' }}</td>
                    <td>{{ $slip->plate_number ?? '—' }}</td>
                    <td style="font-weight:600;">{{ $slip->quantity ? number_format($slip->quantity, 2) : '—' }}</td>
                    <td>{{ $slip->unit ?? '—' }}</td>
                    <td>{{ $slip->particulars ?? '—' }}</td>
                    <td>
                        @if($slip->isPending())
                            <span style="display:inline-flex;align-items:center;padding:0.2rem 0.5rem;background:#fef3c7;color:#92400e;font-size:0.75rem;font-weight:600;border-radius:999px;">Pending</span>
                        @else
                            <span style="display:inline-flex;align-items:center;padding:0.2rem 0.5rem;background:#dcfce7;color:#166534;font-size:0.75rem;font-weight:600;border-radius:999px;">Approved</span>
                        @endif
                    </td>
                    <td style="text-align:center; white-space:nowrap;">
                        <div style="display:flex;gap:0.4rem;justify-content:center;align-items:center;">
                            @if(!$slip->isUsedInRecord())
                                <a href="{{ route('fuel.records.create', [
                                        'ws_id'           => $slip->fuel_withdrawal_slip_id,
                                        'ws_slip_number'  => $slip->slip_number,
                                        'ws_date'         => $slip->date?->format('Y-m-d'),
                                        'ws_charged_to'   => $slip->charged_to,
                                        'ws_driver_name'  => $slip->driver_name,
                                        'ws_plate_number' => $slip->plate_number,
                                        'ws_quantity'     => $slip->quantity,
                                        'ws_unit'         => $slip->unit,
                                        'ws_particulars'  => $slip->particulars,
                                        'ws_approved_by'  => $slip->approved_by,
                                    ]) }}"
                                   class="ws-action-btn ws-action-btn--primary"
                                   title="Use this slip to create a Fuel Record">
                                    <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                    Use in Record
                                </a>
                            @endif

                            {{-- Print slip --}}
                            <a href="{{ route('fuel.withdrawal-slip.print', $slip->fuel_withdrawal_slip_id) }}"
                               class="ws-action-btn ws-action-btn--print"
                               title="Print this slip"
                               target="_blank">
                                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                Print
                            </a>

                            {{-- Download slip --}}
                            <a href="{{ route('fuel.withdrawal-slip.print', $slip->fuel_withdrawal_slip_id) }}?download=1"
                               class="ws-action-btn ws-action-btn--download"
                               title="Download this slip"
                               target="_blank" style="background:#0ea5e9;color:#fff;border-color:#0284c7;">
                                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                Download
                            </a>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>
</div>


@endsection
