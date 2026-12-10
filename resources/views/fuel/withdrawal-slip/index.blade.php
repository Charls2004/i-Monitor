@extends('layouts.app')
@section('title', "Driver's Trip Ticket")
@section('body_class', auth()->user()->hasRole('driver') ? 'driver-trip-page bg-[#F5F6F8]' : 'bg-[#F5F6F8]')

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
.ws-camera-btn {
    align-self: flex-start;
    padding: 0.45rem 0.75rem;
    border: 1px solid #93b4dc;
    border-radius: 0.5rem;
    background: #eff6ff;
    color: #1e3a5f;
    font-size: 0.82rem;
    font-weight: 600;
    cursor: pointer;
}
.ws-camera-btn:hover { background: #dbeafe; }

/* ========== SAVED SLIPS LIST ========== */
.ws-filter-search { position: relative; flex: 1; min-width: 180px; }
@media (min-width: 1024px) {
    .ws-filter-search { flex: 0 1 320px; max-width: 320px; }
}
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
.ws-list-card__header .ws-ticket-instruction {
    flex: 1;
    text-align: center;
    font-weight: 600;
}
@media (max-width: 640px) {
    .ws-list-card__header { flex-wrap: wrap; }
    .ws-list-card__header .ws-ticket-instruction {
        order: 3;
        flex-basis: 100%;
        text-align: left;
    }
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
#withdrawalSlipsLiveResults > .ws-table-wrap {
    max-height: clamp(15rem, calc(100dvh - 26rem), 32rem);
    overflow: auto;
    overscroll-behavior: contain;
    scrollbar-gutter: auto;
}
#withdrawalSlipsLiveResults thead th {
    position: sticky;
    top: 0;
    z-index: 2;
    background: #162d4a;
}
.ws-table-wrap {
    overflow-x: auto;
    padding-right: 0;
    margin-right: 0;
    scrollbar-width: thin;
    scrollbar-color: #94a3b8 transparent;
}
.ws-table-wrap::-webkit-scrollbar {
    height: 8px;
}
.ws-table-wrap::-webkit-scrollbar-track {
    background: transparent;
}
.ws-table-wrap::-webkit-scrollbar-thumb {
    background: #94a3b8;
    border-radius: 8px;
}
.ws-slip-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.8rem;
}
.ws-slip-table thead tr {
    background: #162d4a;
    border-bottom: 2px solid #e5e7eb;
}
.ws-slip-table th {
    background: #162d4a;
    padding: 0.65rem 0.7rem;
    text-align: left;
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #f8fafc;
    white-space: nowrap;
}
.ws-slip-table.sticky-table__table > thead > tr > th {
    color: #fff;
}
.ws-slip-table td {
    padding: 0.65rem 0.7rem;
    border-bottom: 1px solid #f3f4f6;
    color: #374151;
    vertical-align: middle;
    white-space: nowrap;
}
@media (min-width: 640px) {
    .ws-slip-table {
        min-width: max-content;
    }
    .ws-slip-table--approved {
        min-width: max(100%, 1080px);
        table-layout: auto;
        font-size: 0.875rem;
    }
    .ws-slip-table--approved th:nth-child(2),
    .ws-slip-table--approved td:nth-child(2) {
        min-width: 7.5rem;
        white-space: nowrap;
    }
    .ws-slip-table--approved th {
        padding: 0.75rem 1rem;
    }
    .ws-slip-table--approved td {
        padding: 0.75rem 0.65rem;
    }
}
.ws-slip-table td .text-xs {
    white-space: nowrap;
}
.ws-slip-table td .text-red-600,
.ws-slip-table td .ws-previous-feedback {
    white-space: normal;
}
.ws-slip-table tbody tr:last-child td {
    border-bottom: none;
}
.ws-slip-table tbody tr:hover td {
    background: #f8fafc;
}
.ws-slip-table tbody tr:hover {
    background: #f8fafc;
}

.ws-slip-row--declined,
.ws-slip-row--declined td,
.ws-slip-row--declined:hover td {
    background: #fff5f5;
}
.ws-slip-row--revised,
.ws-slip-row--revised td,
.ws-slip-row--revised:hover td {
    background: #fff8e1;
}
.ws-slip-row--revised td:first-child {
    border-left: 4px solid #f59e0b;
}
.ws-revised-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.2rem 0.5rem;
    background: #fef3c7;
    color: #92400e;
    border: 1px solid #f59e0b;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 700;
}
.ws-revised-date {
    margin-top: 0.25rem;
    color: #92400e;
    font-size: 0.7rem;
    font-weight: 600;
}
.ws-previous-feedback {
    margin-top: 0.2rem;
    color: #78350f;
    font-size: 0.75rem;
    font-weight: 500;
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
.ws-approved-badge {
    display: inline-flex;
    align-items: center;
    padding: 0.2rem 0.5rem;
    background: #e8f1fb;
    color: #1e3a5f;
    border: 1px solid #bfd3eb;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 600;
}
.ws-approved-badge--created {
    background: #dcfce7;
    color: #166534;
    border-color: #86efac;
}
.ws-approved-badge--awaiting {
    background: #fef3c7;
    color: #92400e;
    border-color: #fcd34d;
}
.ws-slip-table--approved .ws-action--view-slip {
    --action-accent: #1d4ed8;
    --action-accent-hover: #1e40af;
    --action-tint: #eff6ff;
    --action-tint-hover: #dbeafe;
    --action-border: #93c5fd;
}
.ws-slip-table--approved .ws-action--view-slip:hover { border-color: #2563eb; }
.ws-slip-table--approved .ws-action--create-slip {
    --action-accent: #c2410c;
    --action-accent-hover: #9a3412;
    --action-tint: #fff7ed;
    --action-tint-hover: #ffedd5;
    --action-border: #fdba74;
}
.ws-slip-table--approved .ws-action--create-slip:hover {
    border-color: #fb923c;
}
.ws-slip-table--approved .ws-action--record {
    --action-accent: #475569;
    --action-accent-hover: #334155;
    --action-tint: #fff;
    --action-tint-hover: #f1f5f9;
    --action-border: #94a3b8;
}
.ws-slip-table--approved .ws-action--view-slip:focus-visible,
.ws-slip-table--approved .ws-action--create-slip:focus-visible,
.ws-slip-table--approved .ws-action--record:focus-visible {
    outline-width: 2px;
    outline-offset: 2px;
}
.ws-slip-table--approved .ws-action--view-slip:focus-visible { outline-color: #1d4ed8; }
.ws-slip-table--approved .ws-action--create-slip:focus-visible { outline-color: #c2410c; }
.ws-slip-table--approved .ws-action--record:focus-visible { outline-color: #475569; }

.ws-slip-row--used {
    background: #fef2f2;
}
.ws-slip-row--used td {
    color: #6b7280;
}
.ws-slip-table tbody tr.ws-slip-row--external-dept,
.ws-slip-table tbody tr.ws-slip-row--external-dept:hover { background: #eff6ff; }
.ws-slip-table tbody tr.ws-slip-row--external-dept > td,
.ws-slip-table tbody tr.ws-slip-row--external-dept:hover > td { background: #eff6ff; }
.ws-slip-row--external-dept td:first-child { border-left: 4px solid #1e3a5f; }
.ws-slip-table tbody tr.ws-slip-row--upcoming,
.ws-slip-table tbody tr.ws-slip-row--upcoming:hover,
.ws-slip-table tbody tr.ws-slip-row--upcoming > td,
.ws-slip-table tbody tr.ws-slip-row--upcoming:hover > td { background: #fffbeb; }
.ws-slip-table tbody tr.ws-slip-row--upcoming > td:first-child { border-left: 4px solid #f59e0b; }
.ws-external-dept-badge {
    display: inline-flex; align-items: center; margin-top: 0.25rem; padding: 0.12rem 0.42rem;
    border: 1px solid #bfdbfe; border-radius: 999px; background: #dbeafe; color: #1e3a5f;
    font-size: 0.68rem; font-weight: 700;
}
.ws-status-filters .im-status-filter:not(.is-active) {
    background: #f8fafc;
    border-color: #e2e8f0;
    color: #334155;
}
.ws-status-filters .im-status-filter:not(.is-active):hover { background: #f1f5f9; }
@media (min-width: 640px) {
    .ws-status-filters .im-status-filter {
        min-height: 2rem;
        gap: 0.45rem;
        padding: 0.4rem 0.85rem;
        font-size: 0.8rem;
    }
    .ws-status-filters .im-status-filter__count {
        min-width: 1.3rem;
        padding: 0.14rem 0.4rem;
        font-size: 0.72rem;
    }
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
.ws-dropdown-search::-webkit-search-cancel-button,
.ws-dropdown-search::-webkit-search-decoration {
    -webkit-appearance: none;
    appearance: none;
    display: none;
}
.ws-dropdown-search::-ms-clear,
.ws-dropdown-search::-ms-reveal {
    display: none;
    width: 0;
    height: 0;
}
.ws-dropdown-field,
.ws-dropdown-field:focus {
    flex: 1;
    min-width: 0;
    padding: 0;
    border: 0;
    border-radius: 0;
    background: transparent;
    box-shadow: none;
    color: #111827;
}
.ws-driver-picker .ws-dropdown-toggle { cursor: text; }
.ws-driver-picker .ws-dropdown-toggle:focus-within { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59,130,246,0.12); }
.ws-driver-picker .ws-dropdown-field { outline: none; cursor: text; }
.ws-driver-picker .ws-dropdown-field::placeholder { color: #9ca3af; }
.ws-required { color: #dc2626; margin-left: 0.15rem; }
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
    max-height: 15rem;
    overflow-y: auto;
    padding: 0.3rem;
}
.ws-vehicle-group__title {
    display: block;
    padding: 0.5rem 0.65rem;
    color: #1e3a5f;
    font-size: 0.72rem;
    font-weight: 700;
    background: #d3e1f2;
    border-top: 1px solid #b7cbe4;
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
.ws-dropdown-item:disabled { color: #9ca3af; cursor: not-allowed; background: #f9fafb; }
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
.ws-preview-value {
    min-height: 2.45rem;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
    font-weight: 600;
    background: #f8fafc;
}
.ws-preview-value--multiline { min-height: 3.5rem; }
.ws-mayor-request-preview {
    padding: 1rem;
    border: 1px solid #9eb8d6;
    border-left: 4px solid #1e3a5f;
    border-radius: 0.65rem;
    background: #edf4fc;
}
.ws-mayor-request-preview .ws-mayor-request-link {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    align-self: flex-start;
    padding: 0.55rem 0.8rem;
    border-radius: 0.45rem;
    background: #1e3a5f;
    color: #fff;
    font-size: 0.82rem;
    font-weight: 700;
    text-decoration: none;
}
.ws-mayor-request-preview .ws-mayor-request-link:hover { background: #152b48; }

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
.ws-section-title--with-option::after { display: none; }
.ws-driver-section-heading {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
}
.ws-driver-section-heading .ws-section-title { flex: 1 1 16rem; margin-bottom: 0; }
.ws-driver-section-heading .ws-btn-cancel { margin-left: auto; }
.ws-driver-present-option {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    margin-left: auto;
    padding: 0.4rem 0.65rem;
    border: 1px solid #bfdbfe;
    border-radius: 0.5rem;
    background: #eff6ff;
    color: #1e3a5f;
    font-size: 0.76rem;
    font-weight: 700;
    letter-spacing: normal;
    text-transform: none;
    cursor: pointer;
}
.ws-driver-present-option input { width: 1rem; height: 1rem; accent-color: #1d4ed8; }
#driverPartBFields { min-width: 0; margin: 0; padding: 0; border: 0; }
#driverPartBFields:disabled .ws-input { background: #f3f4f6; color: #94a3b8; cursor: not-allowed; }

/* Action row */
.ws-modal-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.65rem;
    padding: 1rem 1.5rem;
    border-top: 1px solid #f3f4f6;
    background: #fafafa;
}
.ws-outside-lgu-option {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    margin-right: 0.5rem;
    color: #1e3a5f;
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
}
.ws-outside-lgu-option input { margin: 0; }
.ws-outside-lgu-block { margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #e5e7eb; }
.ws-outside-lgu-option { margin-right: 0; font-size: 0.9rem; }
.ws-outside-lgu-option input { width: 1rem; height: 1rem; accent-color: #1d4ed8; }
.ws-outside-lgu-help { margin: 0.4rem 0 0; color: #64748b; font-size: 0.82rem; line-height: 1.45; }
.ws-upload-zone { margin-top: 0.45rem; border: 2px dashed #93b4d8; border-radius: 0.75rem; padding: 1.15rem; background: #f8fbff; text-align: center; transition: border-color .15s, background .15s; }
.ws-upload-zone.is-dragging { border-color: #2563eb; background: #eff6ff; }
.ws-upload-zone__icon { width: 34px; height: 34px; margin: 0 auto 0.55rem; color: #1e3a5f; }
.ws-upload-zone__actions { display: flex; justify-content: center; flex-wrap: wrap; gap: 0.55rem; margin: 0.75rem 0; }
.ws-upload-action { display: inline-flex; align-items: center; justify-content: center; min-height: 42px; padding: 0.6rem 0.9rem; border: 1px solid #1e3a5f; border-radius: 0.5rem; background: #fff; color: #1e3a5f; font-size: 0.84rem; font-weight: 700; cursor: pointer; }
.ws-upload-action--primary { background: #1e3a5f; color: #fff; }
.ws-upload-rules { margin: 0; color: #475569; font-size: 0.85rem; }
.ws-upload-card { display: grid; grid-template-columns: 64px minmax(0,1fr) auto; gap: 0.85rem; align-items: center; margin-top: 0.45rem; padding: 0.8rem; border: 1px solid #bfdbfe; border-radius: 0.75rem; background: #f8fbff; }
.ws-upload-card__thumb { width: 64px; height: 64px; display: grid; place-items: center; overflow: hidden; border-radius: 0.5rem; background: #eaf2fb; color: #1e3a5f; font-weight: 800; }
.ws-upload-card__thumb img { width: 100%; height: 100%; object-fit: cover; }
.ws-upload-card__info { min-width: 0; }
.ws-upload-card__name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: #1e293b; font-size: 0.86rem; font-weight: 700; }
.ws-upload-card__size { margin-top: 0.15rem; color: #64748b; font-size: 0.78rem; }
.ws-upload-card__links { display: flex; flex-wrap: wrap; gap: 0.55rem; margin-top: 0.45rem; align-items: center; }
.ws-upload-card__links a, .ws-upload-card__links button { border: 0; padding: 0; background: none; color: #1d4ed8; font-size: 0.8rem; font-weight: 700; cursor: pointer; text-decoration: none; }
.ws-upload-card__remove { width: 32px; height: 32px; border: 1px solid #fecaca; border-radius: 0.45rem; background: #fff; color: #dc2626; font-size: 1rem; cursor: pointer; }
.ws-upload-progress { height: 5px; margin-top: 0.65rem; overflow: hidden; border-radius: 999px; background: #dbeafe; }
.ws-upload-progress span { display: block; width: 38%; height: 100%; border-radius: inherit; background: #2563eb; animation: ws-upload-progress 1s linear infinite; }
.ws-upload-error { min-height: 1.1rem; margin-top: 0.4rem; color: #dc2626; font-size: 0.8rem; font-weight: 600; }
@keyframes ws-upload-progress { from { transform: translateX(-110%); } to { transform: translateX(270%); } }
@media (max-width: 640px) {
    .ws-upload-zone__actions { flex-direction: column; }
    .ws-upload-action { width: 100%; }
    .ws-upload-card { grid-template-columns: 52px minmax(0,1fr) auto; }
    .ws-upload-card__thumb { width: 52px; height: 52px; }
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
.ws-pending-notice {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.7rem 1rem;
    border-bottom: 1px solid #bfdbfe;
    background: #eff6ff;
    color: #1e3a5f;
    font-size: 0.8rem;
    font-weight: 600;
}
.ws-pending-notice a { color: #1d4ed8; font-weight: 700; white-space: nowrap; }
.ws-pending-notice a:hover, .ws-pending-notice a:focus-visible { text-decoration: underline; }

/* Alert */
</style>
@if(auth()->user()->hasRole('driver'))
<link rel="stylesheet" href="{{ asset('css/driver-trip-tickets.css') }}?v={{ filemtime(public_path('css/driver-trip-tickets.css')) }}">
@endif
@endsection

@section('content')
{{-- Page Header --}}
<div class="ws-page-header">
    <div class="ws-page-header__left">
        <h2>Driver's Trip Tickets</h2>
        <p>Manage and track official travel tickets.</p>
    </div>
    <div style="display:flex;gap:0.5rem;align-items:center;">
        @unless(auth()->user()->hasRole('driver'))
        <button type="button" class="ws-new-btn" id="openWsModalBtn">
            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            New Driver's Trip Ticket
        </button>
        @endunless
    </div>
</div>

@if($errors->any())
<div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
    <ul class="list-disc list-inside space-y-1">
        @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
    </ul>
</div>
@endif

{{-- ===== SEARCH / SORT BAR ===== --}}
<form method="GET" action="{{ route('fuel.withdrawal-slip.index') }}" class="ws-filter-bar" style="display:flex;flex-wrap:wrap;gap:0.5rem;align-items:center;margin-bottom:1rem;" data-live-search data-live-search-results="#withdrawalSlipsLiveResults" data-live-search-defaults="{{ json_encode(['ws_status' => $wsStatus ?? 'pending_staff', 'ws_sort' => 'latest', 'ws_slip_filter' => 'all']) }}" data-live-refresh="30000" data-live-refresh-sync=".ws-status-filters">
    <input type="hidden" name="ws_status" value="{{ $wsStatus ?? 'pending_staff' }}">
    <div class="ws-filter-search">
        <svg style="position:absolute;left:0.6rem;top:50%;transform:translateY(-50%);width:14px;height:14px;color:#9ca3af;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        <input type="text" name="ws_search" value="{{ $wsSearch ?? '' }}" aria-label="Search trip tickets" placeholder="Search slip #, driver, plate..." data-manual-live-search="true"
               style="width:100%;padding:0.45rem 0.75rem 0.45rem 2rem;border:1px solid #d1d5db;border-radius:0.5rem;font-size:0.82rem;outline:none;">
    </div>
    @if(($wsStatus ?? 'pending_staff') === 'approved')
    <select name="ws_slip_filter" aria-label="Filter approved tickets by withdrawal slip" onchange="this.form.requestSubmit()" style="padding:0.45rem 0.75rem;border:1px solid #d1d5db;border-radius:0.5rem;font-size:0.82rem;background:#fff;">
        <option value="all" {{ ($wsSlipFilter ?? 'all') === 'all' ? 'selected' : '' }}>All</option>
        <option value="awaiting" {{ ($wsSlipFilter ?? 'all') === 'awaiting' ? 'selected' : '' }}>Awaiting Slip</option>
        <option value="created" {{ ($wsSlipFilter ?? 'all') === 'created' ? 'selected' : '' }}>Slip Created</option>
    </select>
    @endif
    <select name="ws_sort" aria-label="Sort trip tickets" onchange="this.form.requestSubmit()" style="padding:0.45rem 0.75rem;border:1px solid #d1d5db;border-radius:0.5rem;font-size:0.82rem;background:#fff;">
        <option value="latest"      {{ ($wsSort ?? 'latest') === 'latest'      ? 'selected' : '' }}>Latest First</option>
        <option value="oldest"      {{ ($wsSort ?? '') === 'oldest'            ? 'selected' : '' }}>Oldest First</option>
        <option value="slip_number" {{ ($wsSort ?? '') === 'slip_number'       ? 'selected' : '' }}>Slip Number</option>
        <option value="driver"      {{ ($wsSort ?? '') === 'driver'            ? 'selected' : '' }}>Driver Name</option>
    </select>
    <button type="submit" style="padding:0.45rem 1rem;background:#2563eb;color:#fff;border:none;border-radius:0.5rem;font-size:0.82rem;font-weight:600;cursor:pointer;">Search</button>
    <a href="{{ route('fuel.withdrawal-slip.index') }}" data-live-search-clear class="{{ filled($wsSearch ?? '') || (($wsSort ?? 'latest') !== 'latest') || (($wsSlipFilter ?? 'all') !== 'all') ? '' : 'hidden' }}" style="padding:0.45rem 0.75rem;border:1px solid #d1d5db;border-radius:0.5rem;font-size:0.82rem;color:#374151;text-decoration:none;background:#fff;">Clear</a>
</form>

@php
    $withdrawalStatusPills = ['pending_staff' => 'Pending Request', 'approved' => 'Approved', 'declined' => 'Declined'];
@endphp
<nav class="im-status-filter-row ws-status-filters" aria-label="Withdrawal slip status filters">
    @foreach($withdrawalStatusPills as $statusValue => $statusLabel)
        <a href="{{ route('fuel.withdrawal-slip.index', array_merge(request()->except(['page', 'ws_status', 'ws_slip_filter']), ['ws_status' => $statusValue])) }}"
           class="im-status-filter {{ ($wsStatus ?? 'pending_staff') === $statusValue ? 'is-active' : '' }}"
           @if(($wsStatus ?? 'pending_staff') === $statusValue) aria-current="page" @endif>
            <span>{{ $statusLabel }}</span>
            <span class="im-status-filter__count">{{ $statusCounts[$statusValue] ?? 0 }}</span>
        </a>
    @endforeach
</nav>

{{-- ===== SAVED SLIPS LIST ===== --}}
<div id="withdrawalSlipsLiveResults" class="ws-list-card">
    @if(auth()->user()->hasRole('driver') && ($wsStatus ?? 'pending_staff') !== 'pending_staff' && ($statusCounts['pending_staff'] ?? 0) > 0)
        <div class="ws-pending-notice" role="status">
            <span>You have {{ $statusCounts['pending_staff'] }} pending {{ Str::plural('trip ticket', $statusCounts['pending_staff']) }}.</span>
            <a href="{{ route('fuel.withdrawal-slip.index', array_merge(request()->except(['page', 'ws_status', 'ws_search']), ['ws_status' => 'pending_staff'])) }}">View pending requests</a>
        </div>
    @endif
    <div class="ws-list-card__header">
        <div>
            <h3>{{ match ($wsStatus ?? 'pending_staff') {
                'approved' => 'Approved Driver Trip Tickets - Awaiting Fuel Record',
                'declined' => 'Declined Driver Trip Tickets',
                default => 'Driver Trip Ticket Request - Pending for Withdrawal Slip',
            } }}</h3>
        </div>
        @if(auth()->user()->hasRole('driver') && ($wsStatus ?? 'pending_staff') === 'pending_staff')
            <p class="ws-ticket-instruction">Get your Driver's Trip Ticket from the office shown under "Requested by".</p>
        @endif
        <span class="ws-slip-count">{{ $recentSlips->total() }} {{ Str::plural('Slip', $recentSlips->total()) }}</span>
    </div>

    <div class="ws-table-wrap table-body-scroll" tabindex="0" role="region" aria-label="Driver trip tickets table">
        @if($recentSlips->isEmpty())
        <div class="ws-empty">
            <svg class="ws-empty__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <div class="ws-empty__title">No Withdrawal Slips Yet</div>
            <div class="ws-empty__text">{{ auth()->user()->hasRole('driver') ? 'No trip tickets are available yet.' : 'Click "New Driver\'s Trip Ticket" above to create your first slip.' }}</div>
        </div>
        @else
        <table class="ws-slip-table im-mobile-cards {{ ($wsStatus ?? 'approved') === 'approved' ? 'ws-slip-table--approved' : '' }}">
            <thead>
                <tr>
                    <th>Request Ref. #</th>
                    <th>Date</th>
                    <th>Driver / Operator</th>
                    <th>Plate / Body No.</th>
                    <th>Authorized Passenger</th>
                    <th>Places to Visit</th>
                    <th>Purpose</th>
                    @if(($wsStatus ?? 'pending_staff') !== 'approved')
                        <th>Status</th>
                    @endif
                    <th style="text-align:right;"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($recentSlips as $slip)
                @php
                    $canEditDeclined = $slip->isDeclined()
                        && auth()->user()->hasRole('department_head') && (
                            (int) $slip->created_by === (int) auth()->id()
                            || ($slip->created_by_role === 'driver'
                                && (int) ($slip->requesting_department_id ?: $slip->creator?->department_id) === (int) auth()->user()->department_id)
                        );
                    $viewer = auth()->user();
                    $isExternalDepartmentRequest = $slip->created_by_role === 'department_head'
                        && (int) $slip->created_by !== (int) $viewer->user_id
                        && (int) $slip->driver_home_department_id !== (int) $slip->requesting_department_id
                        && (($viewer->hasRole('driver') && (int) $slip->user_id === (int) $viewer->user_id)
                            || ($viewer->hasRole('department_head') && (int) $slip->driver_home_department_id === (int) $viewer->department_id));
                    $rowClasses = collect([
                        $slip->isUsedInRecord() ? 'ws-slip-row--used' : null,
                        $slip->isDeclined() ? 'ws-slip-row--declined' : null,
                        $slip->isRevised() ? 'ws-slip-row--revised' : null,
                        $isExternalDepartmentRequest ? 'ws-slip-row--external-dept' : null,
                        $viewer->hasAnyRole(['driver', 'department_head']) && $slip->needsTripReminder() ? 'ws-slip-row--upcoming' : null,
                    ])->filter()->implode(' ');
                    $driverLockReason = $slip->isDeclined()
                        ? 'This ticket was declined. Your Department Head must correct and resubmit it first.'
                        : ($slip->isUsedInRecord() ? 'This ticket is already linked to a Fuel Record.' : '');
                    $driverCanEdit = $viewer->can('updateDriverSection', $slip) && $driverLockReason === '';
                    $vehicleType = $slip->vehicle?->specific_vehicle_type
                        ?: ($slip->vehicle?->vehicle_type ? ucwords(str_replace('_', ' ', $slip->vehicle->vehicle_type)) : null);
                    $vehicleDisplay = $slip->plate_number.($vehicleType ? ' - '.$vehicleType : '');
                @endphp
                <tr class="{{ $rowClasses }}"
                    data-dept_head_id="{{ $slip->dept_head_id }}"
                    data-dept_head_name="{{ $slip->departmentHead?->name }}"
                    data-dept_head_department="{{ $slip->departmentHead?->department }}"
                    data-owner_department="{{ $slip->creator?->department }}"
                    data-created_by_role="{{ $slip->created_by_role }}">
                    <td data-label="Request Ref. #">
                        <span class="ws-slip-badge">
                            <svg width="10" height="10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                            {{ $slip->slip_number ?? '—' }}
                        </span>
                    </td>
                    <td data-label="Date">
                        <span>{{ $slip->date ? $slip->date->format($viewer->hasAnyRole(['driver', 'department_head']) ? 'M d, Y' : 'm/d/Y') : '—' }}</span>
                    </td>
                    <td data-label="Driver / Operator">
                        <div>{{ $slip->driver_name ?? '—' }}</div>
                        <div class="text-xs text-gray-500">Driver from: {{ $slip->homeDepartment?->name ?? 'Unresolved' }}</div>
                        <span class="ws-external-dept-badge">Requested by: {{ $slip->requestingDepartment?->name ?? 'Admin fallback' }}</span>
                    </td>
                    <td data-label="Plate / Body No.">{{ $slip->plate_number ?? '—' }}</td>
                    <td data-label="Authorized Passenger">{{ $slip->passenger_name ?? '—' }}</td>
                    <td data-label="Places to Visit">{{ $slip->destinations ?? '—' }}</td>
                    <td data-label="Purpose">{{ $slip->purpose ?? '—' }}</td>
                    @if(($wsStatus ?? 'pending_staff') !== 'approved')
                    <td data-label="Status">
                        @if($slip->isRevised())
                            <span class="ws-revised-badge">Revised</span>
                            <div class="ws-revised-date">Resubmitted {{ $slip->resubmitted_at->format('M d, Y g:i A') }}</div>
                        @elseif($slip->status === 'pending_dept_head' || ($slip->status === 'pending' && $slip->creator?->role === 'driver'))
                            <span style="display:inline-flex;align-items:center;padding:0.2rem 0.5rem;background:#fef3c7;color:#92400e;font-size:0.75rem;font-weight:600;border-radius:999px;">
                                Pending Dept Head
                            </span>
                        @elseif($slip->status === 'pending_staff' || $slip->status === 'pending')
                            <span style="display:inline-flex;align-items:center;padding:0.2rem 0.5rem;background:#dbeafe;color:#1e40af;font-size:0.75rem;font-weight:600;border-radius:999px;">
                                Pending Fuel Staff
                            </span>
                        @elseif($slip->isApproved())
                            <span class="ws-approved-badge {{ $slip->quantity !== null ? 'ws-approved-badge--created' : 'ws-approved-badge--awaiting' }}">
                                {{ $slip->quantity !== null ? 'Approved - Slip Created' : 'Approved - Awaiting Slip' }}
                            </span>
                        @elseif($slip->isDeclined())
                            <span style="display:inline-flex;align-items:center;padding:0.2rem 0.5rem;background:#fee2e2;color:#991b1b;font-size:0.75rem;font-weight:600;border-radius:999px;">
                                Declined
                            </span>
                        @else
                            <span style="display:inline-flex;align-items:center;padding:0.2rem 0.5rem;background:#f3f4f6;color:#374151;font-size:0.75rem;font-weight:600;border-radius:999px;">
                                {{ ucfirst($slip->status) }}
                            </span>
                        @endif
                        @if($slip->isDeclined() && $slip->feedback)
                            <div class="text-xs text-red-600 mt-1 font-medium">Feedback: {{ $slip->feedback }}</div>
                        @elseif($slip->isRevised() && $slip->feedback)
                            <div class="ws-previous-feedback">Previous feedback: {{ $slip->feedback }}</div>
                        @endif
                    </td>
                    @endif
                    <td data-label="Actions" style="text-align:right; white-space:nowrap;">
                        <div class="maint-row-actions">
                            @if(auth()->user()->hasRole('driver'))
                                <button type="button" class="maint-icon-btn maint-icon-btn--view ws-view-ticket-btn" aria-label="View trip ticket" title="View trip ticket"
                                        data-id="{{ $slip->fuel_withdrawal_slip_id }}"
                                        data-date_display="{{ $slip->date?->format('M d, Y') ?? '—' }}"
                                        data-driver_name="{{ $slip->driver_name }}"
                                        data-plate-display="{{ $vehicleDisplay }}"
                                        data-quantity="{{ $slip->quantity }}"
                                        data-unit="{{ $slip->unit }}"
                                        data-particulars="{{ $slip->particulars }}"
                                        data-purpose="{{ $slip->purpose }}"
                                        data-passenger_name="{{ $slip->passenger_name }}"
                                        data-destinations="{{ $slip->destinations }}"
                                        data-outside-lgu="{{ $slip->outside_lgu ? '1' : '0' }}"
                                        data-has-mayor-request="{{ $slip->mayor_request_document_path ? '1' : '0' }}"
                                        data-mayor-request-name="{{ $slip->mayor_request_document_name }}"
                                        data-mayor-request-size="{{ $slip->mayor_request_document_size }}"
                                        data-trip-details="{{ json_encode($slip->only(\App\Models\FuelWithdrawalSlip::DRIVER_SECTION_FIELDS)) }}"
                                        data-status="{{ $slip->status }}"
                                        data-can-driver-edit="{{ $driverCanEdit ? '1' : '0' }}"
                                        data-lock-reason="{{ $driverLockReason }}"
                                        data-can_edit="0"
                                        data-can_approve="0"
                                        onclick="openPreviewWsModal(this.dataset)">
                                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    <span class="ws-view-ticket-label" aria-hidden="true">View ticket</span>
                                </button>
                                @if($driverCanEdit)
                                    <button type="button" class="maint-icon-btn maint-icon-btn--edit ws-update-ticket-btn"
                                            aria-label="Update trip details" title="Update trip details"
                                            onclick="openPreviewWsModal(this.closest('tr').querySelector('.ws-view-ticket-btn').dataset, true)">
                                        @include('partials.action-icons', ['name' => 'edit'])
                                    </button>
                                @endif
                            @else
                                {{-- Non-Driver Roles: Department Head, Admin, Fuel Staff --}}
                                @if($canEditDeclined)
                                    <button type="button" class="maint-icon-btn maint-icon-btn--edit" aria-label="Edit and resubmit" title="Edit and resubmit"
                                            data-id="{{ $slip->fuel_withdrawal_slip_id }}"
                                            data-status="{{ $slip->status }}"
                                            data-slip_number="{{ $slip->slip_number }}"
                                            data-date="{{ $slip->date?->format('Y-m-d') }}"
                                            data-driver_name="{{ $slip->driver_name }}"
                                            data-user_id="{{ $slip->user_id }}"
                                            data-plate_number="{{ $slip->plate_number }}"
                                            data-purpose="{{ $slip->purpose }}"
                                            data-passenger_name="{{ $slip->passenger_name }}"
                                            data-destinations="{{ $slip->destinations }}"
                                            data-outside-lgu="{{ $slip->outside_lgu ? '1' : '0' }}"
                                            data-has-mayor-request="{{ $slip->mayor_request_document_path ? '1' : '0' }}"
                                            data-mayor-request-name="{{ $slip->mayor_request_document_name }}"
                                            data-mayor-request-size="{{ $slip->mayor_request_document_size }}"
                                            data-trip-details="{{ json_encode($slip->only(\App\Models\FuelWithdrawalSlip::DRIVER_SECTION_FIELDS)) }}"
                                            data-vehicle-id="{{ $slip->vehicle_id }}"
                                            data-dept_head_id="{{ $slip->dept_head_id }}"
                                            data-dept_head_name="{{ $slip->departmentHead?->name }}"
                                            data-dept_head_department="{{ $slip->departmentHead?->department }}"
                                            data-owner_department="{{ $slip->creator?->department }}"
                                            data-created_by_role="{{ $slip->created_by_role }}"
                                            onclick="handleEditWsBtn(this.dataset)">
                                        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>
                                    </button>
                                @endif
                                @if(!$slip->isApproved())
                                    @if((auth()->user()->hasRole('department_head') && $slip->isPendingDeptHead()) || ((auth()->user()->hasRole('fuel_staff') || auth()->user()->hasRole('admin')) && $slip->isPendingStaff()))
                                    {{-- Approval opens the existing preview, where the final decision is made. --}}
                                    <button type="button" class="maint-icon-btn maint-icon-btn--approve maint-icon-btn--labeled" aria-label="Review and approve" title="Review request"
                                            data-id="{{ $slip->fuel_withdrawal_slip_id }}"
                                            data-slip_number="{{ $slip->slip_number }}"
                                            data-date="{{ $slip->date ? $slip->date->format('Y-m-d') : '' }}"
                                            data-date_display="{{ $slip->date ? $slip->date->format('M d, Y') : '—' }}"
                                            data-charged_to="{{ $slip->charged_to }}"
                                            data-driver_name="{{ $slip->driver_name }}"
                                            data-user_id="{{ $slip->user_id }}"
                                            data-plate_number="{{ $slip->plate_number }}"
                                            data-quantity="{{ $slip->quantity }}"
                                            data-unit="{{ $slip->unit }}"
                                            data-particulars="{{ $slip->particulars }}"
                                            data-purpose="{{ $slip->purpose }}"
                                            data-passenger_name="{{ $slip->passenger_name }}"
                                            data-destinations="{{ $slip->destinations }}"
                                            data-outside-lgu="{{ $slip->outside_lgu ? '1' : '0' }}"
                                            data-has-mayor-request="{{ $slip->mayor_request_document_path ? '1' : '0' }}"
                                            data-mayor-request-name="{{ $slip->mayor_request_document_name }}"
                                            data-mayor-request-size="{{ $slip->mayor_request_document_size }}"
                                            data-trip-details="{{ json_encode($slip->only(\App\Models\FuelWithdrawalSlip::DRIVER_SECTION_FIELDS)) }}"
                                            data-vehicle-id="{{ $slip->vehicle_id }}"
                                            data-status="{{ $slip->status }}"
                                            data-issued_by="{{ $slip->issued_by ?? $slip->creator?->name ?? '—' }}"
                                            data-is_approved="{{ $slip->isApproved() ? '1' : '0' }}"
                                             data-dept_head_id="{{ $slip->dept_head_id }}"
                                             data-dept_head_name="{{ $slip->departmentHead?->name }}"
                                             data-dept_head_department="{{ $slip->departmentHead?->department }}"
                                             data-owner_department="{{ $slip->creator?->department }}"
                                             data-created_by_role="{{ $slip->created_by_role }}"
                                            data-can_edit="{{ !auth()->user()->hasRole('fuel_staff') && (!$slip->isDeclined() || $canEditDeclined) ? '1' : '0' }}"
                                            data-can_approve="{{ (auth()->user()->hasRole('department_head') && $slip->isPendingDeptHead()) || ((auth()->user()->hasRole('fuel_staff') || auth()->user()->hasRole('admin')) && $slip->isPendingStaff()) ? '1' : '0' }}"
                                            data-approve_url="{{ auth()->user()->hasRole('department_head') ? route('fuel.withdrawal-slip.dept-head-approve', $slip) : route('fuel.withdrawal-slip.approve', $slip) }}"
                                            onclick="openPreviewWsModal(this.dataset)">
                                        Approve
                                    </button>
                                    <button type="button" class="maint-icon-btn maint-icon-btn--cancel maint-icon-btn--labeled"
                                            onclick="openDeclineWsModal({{ $slip->fuel_withdrawal_slip_id }})"
                                            title="Decline this slip" aria-label="Decline this slip">
                                        Decline
                                    </button>
                                    @endif

                                    @if(auth()->user()->hasRole('department_head') && $slip->isPendingStaff() && auth()->user()->can('print', $slip))
                                        <a href="{{ route('fuel.withdrawal-slip.print', $slip->fuel_withdrawal_slip_id) }}"
                                           class="maint-icon-btn maint-icon-btn--print" title="Print Driver's Trip Ticket" aria-label="Print Driver's Trip Ticket" target="_blank">
                                            @include('partials.action-icons', ['name' => 'print'])
                                        </a>
                                        <a href="{{ route('fuel.withdrawal-slip.download', $slip->fuel_withdrawal_slip_id) }}"
                                           class="maint-icon-btn maint-icon-btn--download" title="Download Driver's Trip Ticket" aria-label="Download Driver's Trip Ticket" target="_blank">
                                            @include('partials.action-icons', ['name' => 'download'])
                                        </a>
                                    @endif

                                @else
                                    {{-- Approved Slips Actions (Print & Download only, plus Create Record if applicable) --}}
                                    @if(auth()->user()->hasAnyRole(['admin', 'fuel_staff']) && ($slip->quantity !== null || !$slip->isUsedInRecord()))
                                        <a href="{{ $slip->quantity !== null ? route('fuel.withdrawal-slip.fuel-slip.print', $slip) : route('fuel.withdrawal-slip.issue-fuel', $slip) }}"
                                           class="maint-icon-btn maint-icon-btn--labeled {{ $slip->quantity !== null ? 'ws-action--view-slip' : 'ws-action--create-slip' }}"
                                           title="{{ $slip->quantity !== null ? 'View or print the completed Withdrawal Slip' : 'Create the Withdrawal Slip' }}"
                                           aria-label="{{ $slip->quantity !== null ? 'View or print the completed Withdrawal Slip' : 'Create the Withdrawal Slip' }}">
                                            {{ $slip->quantity !== null ? 'View / Print Slip' : 'Create Withdrawal Slip' }}
                                        </a>
                                    @endif
                                    @if($slip->quantity !== null && !$slip->isUsedInRecord() && !auth()->user()->hasRole('department_head'))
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
                                           class="maint-icon-btn maint-icon-btn--labeled ws-action--record" title="Create a Fuel Record" aria-label="Create a Fuel Record">
                                            <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                            Create Record
                                        </a>
                                    @endif

                                    @unless(auth()->user()->hasRole('department_head'))
                                        <a href="{{ route('fuel.withdrawal-slip.print', $slip->fuel_withdrawal_slip_id) }}"
                                           class="maint-icon-btn maint-icon-btn--print" title="Print this slip" aria-label="Print this slip" target="_blank">
                                            @include('partials.action-icons', ['name' => 'print'])
                                        </a>
                                        <a href="{{ route('fuel.withdrawal-slip.download', $slip->fuel_withdrawal_slip_id) }}"
                                           class="maint-icon-btn maint-icon-btn--download" title="Download this slip" aria-label="Download this slip" target="_blank">
                                            @include('partials.action-icons', ['name' => 'download'])
                                        </a>
                                    @endunless
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>
    @include('partials.numbered-pagination', [
        'paginator' => $recentSlips,
        'paginationLabel' => 'Driver trip tickets pagination',
        'itemLabel' => 'trip tickets',
        'showAlways' => true,
    ])
</div>

{{-- ===== NEW / EDIT WITHDRAWAL SLIP MODAL ===== --}}
<div class="ws-modal-backdrop" id="wsModalBackdrop">
    <div class="ws-modal" id="wsModal">
        {{-- Modal Header (styled like card header) --}}
        <div class="ws-card__header">
            <img src="{{ asset('images/orglogo.png') }}" alt="Org Logo" style="width:44px;height:44px;object-fit:contain;border-radius:6px;background:#fff;padding:2px;">
            <div style="flex:1">
                <div style="font-size:0.68rem;color:rgba(255,255,255,0.78);font-weight:500;letter-spacing:0.04em;margin-bottom:2px;">Republic of the Philippines · Province of Davao del Norte · Municipality of Carmen</div>
                <h3 id="wsModalHeaderTitle">OFFICE OF THE MAYOR – New Driver's Trip Ticket</h3>
            </div>
            <button type="button" class="ws-modal-close" id="closeWsModalBtn" title="Close" aria-label="Close"><x-icon name="close" size="heading" /></button>
        </div>

        <form method="POST" action="{{ route('fuel.withdrawal-slip.store') }}" id="withdrawalSlipForm" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="_method" id="wsFormMethod" value="POST">
            <input type="hidden" name="resubmit_declined" id="resubmit_declined" value="0">
            <div class="ws-card__body">
                <div class="ws-section-title">A. To be filled by the administrative Official Authorizing Official Travel · Required</div>
                <div class="ws-form-grid" style="margin-bottom:1rem;">
                    <div class="ws-field" style="display:none">
                        <label for="requesting_department_id">Requesting Department</label>
                        @if(auth()->user()->hasAnyRole(['driver', 'department_head']))
                            <input type="text" class="ws-input"
                                   value="{{ auth()->user()->department ?: 'No department assigned' }}"
                                   readonly
                                   style="background:#f3f4f6;cursor:not-allowed;color:#374151;font-weight:600;">
                            <select id="requesting_department_id" name="requesting_department_id" hidden required>
                                <option value="{{ auth()->user()->department_id }}" data-name="{{ auth()->user()->department }}" selected>
                                    {{ auth()->user()->department }}
                                </option>
                            </select>
                        @else
                            <select id="requesting_department_id" name="requesting_department_id" class="ws-input" required>
                                @foreach($departments as $department)
                                    <option value="{{ $department->department_id }}" data-name="{{ $department->name }}"
                                        @selected((string) old('requesting_department_id', auth()->user()->department_id) === (string) $department->department_id)>
                                        {{ $department->name }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="ws-field" style="display:none">
                        <label for="department_head_select_field">Department Head</label>
                        <select id="department_head_select_field" class="ws-input" aria-describedby="department_head_help">
                            @if(auth()->user()->hasAnyRole(['admin', 'fuel_staff']))
                                <option value="">Select Department Head first...</option>
                                @foreach($selectableDepartmentHeads->groupBy('department') as $headDepartment => $heads)
                                    <optgroup label="{{ $headDepartment }}">
                                        @foreach($heads as $head)
                                            <option value="{{ $head->user_id }}" data-department-id="{{ $head->department_id }}" data-department="{{ $headDepartment }}">{{ $head->name }} — {{ $headDepartment }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                                @foreach($departments->filter(fn($department) => !$selectableDepartmentHeads->contains('department_id', $department->department_id)) as $department)
                                    <option value="fallback-{{ $department->department_id }}" data-department-id="{{ $department->department_id }}" data-department="{{ $department->name }}">Admin fallback — {{ $department->name }} (no active head)</option>
                                @endforeach
                            @else
                                <option value="">Requesting department routing</option>
                            @endif
                        </select>
                        <input type="hidden" id="department_head_id" name="department_head_id" value="{{ old('department_head_id') }}">
                        <div id="department_head_help" class="text-xs mt-1 text-gray-500"></div>
                    </div>
                    <div class="ws-field">
                        <label for="{{ auth()->user()->hasRole('driver') ? 'driver_name_val' : 'driverPickerInput' }}">Name of Driver of the Vehicle <span class="ws-required" aria-hidden="true">*</span></label>
                        @if(auth()->user()->hasRole('driver'))
                            {{-- Auto-filled and locked for driver users --}}
                            <input type="text" name="driver_name" id="driver_name_val"
                                   class="ws-input"
                                   value="{{ old('driver_name', auth()->user()->name) }}"
                                   readonly
                                   style="background:#f3f4f6;cursor:not-allowed;color:#374151;font-weight:600;"
                                   required>
                        @else
                            <div class="ws-driver-picker" id="driverPicker" style="position:relative;">
                                <div class="ws-dropdown-toggle" id="driverPickerToggle">
                                    <input type="text" id="driverPickerInput" class="ws-dropdown-field" placeholder="Select or search driver..." autocomplete="off" role="combobox" aria-haspopup="listbox" aria-controls="driverPickerList" aria-expanded="false">
                                    <svg class="ws-dropdown-caret" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.03l3.71-3.8a.75.75 0 1 1 1.08 1.04l-4.24 4.34a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/></svg>
                                </div>
                                <div class="ws-dropdown-panel" id="driverPickerPanel">
                                    <div id="driverPickerList" class="ws-dropdown-list" role="listbox"></div>
                                    <p id="driverPickerEmpty" class="ws-dropdown-empty" style="display:none;">No drivers found.</p>
                                </div>
                            </div>
                            <select id="driver_select_field" name="driver_id" data-old-driver-id="{{ old('driver_id') }}" style="display:none" required>
                                <option value="" disabled selected>Select Driver...</option>
                                <optgroup label="My Department">
                                    @foreach($groupedDrivers['my_department'] as $d)
                                        <option value="{{ $d['user_id'] }}" data-name="{{ $d['name'] }}" data-department="{{ $d['department'] }}" data-department-id="{{ $d['department_id'] }}" @selected(old('driver_id') == $d['user_id'])>{{ $d['name'] }}</option>
                                    @endforeach
                                </optgroup>
                                <optgroup label="Other Departments">
                                    @foreach($groupedDrivers['other_departments'] as $d)
                                        <option value="{{ $d['user_id'] }}" data-name="{{ $d['name'] }}" data-department="{{ $d['department'] }}" data-department-id="{{ $d['department_id'] }}" @selected(old('driver_id') == $d['user_id'])>{{ $d['name'] }} — {{ $d['department'] }}</option>
                                    @endforeach
                                </optgroup>
                            </select>
                            <input type="hidden" name="driver_name" id="driver_name_val" value="{{ old('driver_name', '') }}" required>
                        @endif
                    </div>
                    <div class="ws-field">
                        <label for="date">Date <span class="ws-required" aria-hidden="true">*</span></label>
                        <input id="date" type="date" name="date" class="ws-input"
                            value="{{ old('date', $today) }}" required>
                    </div>
                </div>

                {{-- Plate/Body No. --}}
                <div class="ws-field" style="margin-bottom:1rem;">
                    <label>Government Car to be used, Plate No. <span class="ws-required" aria-hidden="true">*</span></label>
                    <input type="hidden" name="vehicle_id" id="vehicle_id_val" value="{{ old('vehicle_id') }}">
                    <input type="text" name="plate_number" id="plate_number_val" value="{{ old('plate_number', '') }}" style="opacity:0; position:absolute; bottom:0; left:50%; width:1px; height:1px; padding:0; margin:0; pointer-events:none; z-index:-1;" required>
                    @include('fuel.withdrawal-slip._dropdown', [
                        'dropId'   => 'plateDropdown',
                        'options'  => [],
                        'selected' => old('plate_number', ''),
                        'placeholder' => 'Search plate or department...',
                        'hiddenId' => 'plate_number_val',
                        'searchAsField' => true,
                        'allowAdd' => false,
                    ])
                </div>

                <hr class="ws-divider">

                <div class="ws-section-title">Travel Details</div>
                <div class="ws-field" style="margin-bottom:1rem;">
                    <label for="passenger_name">Name of Authorized Passenger <span class="ws-required" aria-hidden="true">*</span></label>
                    <input id="passenger_name" name="passenger_name" type="text" class="ws-input" maxlength="255" value="{{ old('passenger_name') }}" required>
                </div>
                <div class="ws-field" style="margin-bottom:1rem;">
                    <label for="destinations">Place/s to be Visited/Inspected <span class="ws-required" aria-hidden="true">*</span></label>
                    <textarea id="destinations" name="destinations" class="ws-input" rows="2" maxlength="2000" required>{{ old('destinations') }}</textarea>
                </div>
                <div class="ws-field" style="margin-bottom:1rem;">
                    <label for="purpose">Purpose <span class="ws-required" aria-hidden="true">*</span></label>
                    <textarea id="purpose" name="purpose" class="ws-input" rows="2" maxlength="1000" required>{{ old('purpose') }}</textarea>
                </div>

                <hr class="ws-divider">
                <div class="ws-section-title{{ auth()->user()->hasAnyRole(['admin', 'department_head', 'fuel_staff']) ? ' ws-section-title--with-option' : '' }}">
                    <span>B. To be Filled by the Driver · Optional</span>
                    @if(auth()->user()->hasAnyRole(['admin', 'department_head', 'fuel_staff']))
                        <label for="driver_present" class="ws-driver-present-option">
                            <input id="driver_present" name="driver_present" type="checkbox" value="1" onchange="syncDriverPresencePartB()" @checked(old('driver_present'))>
                            Driver present?
                        </label>
                    @endif
                </div>
                <fieldset id="driverPartBFields"
                          @if(auth()->user()->hasAnyRole(['admin', 'department_head', 'fuel_staff']) && !old('driver_present')) hidden @endif
                          @disabled(auth()->user()->hasAnyRole(['admin', 'department_head', 'fuel_staff']) && !old('driver_present'))>
                <div class="ws-form-grid" style="margin-bottom:1rem;">
                    @foreach([
                        'time_departure_office' => '1. Time of departure from Office/Garage',
                        'time_issued_office' => '2. Issue by Office from stock',
                        'time_departure_from' => '3. Time of Departure from (per No. 4)',
                        'time_arrival_office' => '4. Time of Arrival back to Office/Garage',
                    ] as $field => $label)
                        <div class="ws-field">
                            <label for="{{ $field }}">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="time" class="ws-input" value="{{ old($field) }}">
                        </div>
                    @endforeach
                    <div class="ws-field">
                        <label for="approx_distance">5. Approximate distance Travelled (to and from), km</label>
                        <input id="approx_distance" name="approx_distance" type="number" min="0" step="0.01" class="ws-input" value="{{ old('approx_distance') }}">
                    </div>
                </div>
                <div class="ws-section-title">6. Gasoline issued, purchased and consumed</div>
                <div class="ws-form-grid" style="margin-bottom:1rem;">
                    @foreach([
                        'gas_balance_a' => 'a. Balance in tank, liters',
                        'gas_issued_b' => 'b. Issued by Office from Stock, liters',
                        'gas_purchased_c' => 'c. Add-purchased during Trip, liters',
                        'gas_used_d' => 'd. Deduct: Used during the trip, liters',
                        'gas_ending_e' => 'e. Balance in Tank at the End of Trip, liters',
                    ] as $field => $label)
                        <div class="ws-field">
                            <label for="{{ $field }}">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="number" min="0" step="0.01" class="ws-input" value="{{ old($field) }}">
                        </div>
                    @endforeach
                </div>
                <div class="ws-form-grid" style="margin-bottom:1rem;">
                    @foreach([
                        'gear_oil' => '7. Gear Oil Issued, liters',
                        'lube_oil' => '8. Lubricants Oil Issued, liters',
                        'grease' => '9. Grease Issued, liters',
                        'speedo_begin' => '10. Speedometer at beginning, km',
                        'speedo_end' => '10. Speedometer at end, km',
                        'speedo_distance' => '10. Distance travelled, km',
                    ] as $field => $label)
                        <div class="ws-field">
                            <label for="{{ $field }}">{{ $label }}</label>
                            <input id="{{ $field }}" name="{{ $field }}" type="number" min="0" step="0.01" class="ws-input" value="{{ old($field) }}">
                        </div>
                    @endforeach
                </div>
                <div class="ws-field">
                    <label for="trip_remarks">11. Remarks</label>
                    <textarea id="trip_remarks" name="trip_remarks" class="ws-input" rows="2" maxlength="2000">{{ old('trip_remarks') }}</textarea>
                </div>
                </fieldset>
                <div class="ws-outside-lgu-block">
                    <label for="outside_lgu" class="ws-outside-lgu-option">
                        <input id="outside_lgu" name="outside_lgu" type="checkbox" value="1" {{ old('outside_lgu') ? 'checked' : '' }} onchange="syncOutsideLguRequest()">
                        Request outside the LGU?
                    </label>
                    <p class="ws-outside-lgu-help">Check this if the request is for outside the LGU. A document signed by the Mayor is needed.</p>
                </div>
                <div class="ws-field" id="mayorRequestDocumentField" style="margin-top:0.9rem;display:none;">
                    <label>Request document signed by the Mayor <span class="ws-required" aria-hidden="true">*</span></label>
                    <input id="mayor_request_document" name="mayor_request_document" type="file" accept="application/pdf,image/jpeg,image/png" hidden>
                    <input id="mayor_request_document_remove" name="mayor_request_document_remove" type="hidden" value="0">
                    <div id="mayorRequestUploadZone" class="ws-upload-zone" tabindex="0" role="button" aria-label="Choose or drop the Mayor-signed request document">
                        <svg class="ws-upload-zone__icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0L7.5 8.5M12 4l4.5 4.5M5 14v4a2 2 0 002 2h10a2 2 0 002-2v-4"/></svg>
                        <strong>Attach the signed request document</strong>
                        <div class="ws-upload-zone__actions">
                            <button type="button" class="ws-upload-action" onclick="takeMayorRequestPhoto()">Take Photo</button>
                            <button type="button" class="ws-upload-action ws-upload-action--primary" onclick="chooseMayorRequestFile()">Upload File</button>
                        </div>
                        <p class="ws-upload-rules">PDF, JPG, or PNG. Maximum 10 MB.</p>
                    </div>
                    <div id="mayorRequestPreviewCard" class="ws-upload-card" hidden>
                        <div id="mayorRequestThumb" class="ws-upload-card__thumb">PDF</div>
                        <div class="ws-upload-card__info">
                            <div id="mayorRequestFileName" class="ws-upload-card__name"></div>
                            <div id="mayorRequestFileSize" class="ws-upload-card__size"></div>
                            <div class="ws-upload-card__links">
                                <a id="existingMayorRequestDocument" href="#" target="_blank" rel="noopener">View</a>
                                <button type="button" onclick="chooseMayorRequestFile()">Replace</button>
                                <button type="button" id="rotateMayorRequestPhoto" onclick="rotateMayorRequestPhoto()" hidden>Rotate photo</button>
                            </div>
                        </div>
                        <button type="button" class="ws-upload-card__remove" onclick="removeMayorRequestFile()" aria-label="Remove document" title="Remove document">&times;</button>
                    </div>
                    <div id="mayorRequestUploadProgress" class="ws-upload-progress" hidden><span></span></div>
                    <div id="mayorRequestUploadError" class="ws-upload-error" role="alert">@error('mayor_request_document'){{ $message }}@enderror</div>
                </div>
            </div>{{-- end card body --}}

            <div class="ws-modal-actions">
                <button type="button" class="ws-btn-cancel" id="closeWsModalBtn2">Cancel</button>
                <button type="submit" class="ws-btn-save" id="wsSaveButton">
                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Save Ticket
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.querySelector('.ws-filter-bar')?.addEventListener('live-search:updated', (event) => {
    const currentBadge = document.getElementById('pending-trip-ticket-badge');
    const newBadge = event.detail.responseDocument.getElementById('pending-trip-ticket-badge');
    if (!currentBadge || !newBadge) return;

    currentBadge.textContent = newBadge.textContent;
    currentBadge.setAttribute('aria-label', newBadge.getAttribute('aria-label'));
    currentBadge.classList.toggle('hidden', newBadge.classList.contains('hidden'));
});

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
    if (dec > 0) words += ' AND ' + dec + '/100';
    return words;
}

const fuelDepartmentHeads = @json($departmentHeadMap ?? []);
const fuelDriverDepartments = @json($driverDepartmentMap ?? []);
const fuelCurrentUserDepartment = @json(auth()->user()->department);
const fuelCurrentUserRole = @json(auth()->user()->currentRole());
const fuelViewerMayEditHead = ['admin', 'fuel_staff'].includes(fuelCurrentUserRole);
const tripDriverFields = @json(\App\Models\FuelWithdrawalSlip::DRIVER_SECTION_FIELDS);
let fuelHeadLockedForRequest = true;
let fuelTripTicketFormMode = 'create';

function syncDriverPresencePartB() {
    const fields = document.getElementById('driverPartBFields');
    if (!fields) return;

    if (!['admin', 'department_head', 'fuel_staff'].includes(fuelCurrentUserRole)) {
        fields.hidden = false;
        fields.disabled = false;
        return;
    }

    const driverPresent = document.getElementById('driver_present');
    const hideForNewRequest = fuelTripTicketFormMode === 'create' && !driverPresent?.checked;
    fields.hidden = hideForNewRequest;
    fields.disabled = hideForNewRequest;
}

syncDriverPresencePartB();

function configureFuelDepartmentHead(department, savedHead = null, locked = true) {
    const headSelect = document.getElementById('department_head_select_field');
    const headHidden = document.getElementById('department_head_id');
    const help = document.getElementById('department_head_help');
    const saveButton = document.getElementById('wsSaveButton');
    if (!headSelect || !headHidden) return;

    const heads = [...(fuelDepartmentHeads[department] || [])];
    if (savedHead?.id && savedHead.department === department && !heads.some(head => String(head.user_id) === String(savedHead.id))) {
        heads.unshift({ user_id: savedHead.id, name: savedHead.name || 'Saved Department Head', department });
    }

    headSelect.innerHTML = '';
    if (!department) {
        headSelect.innerHTML = '<option value="">Select Driver first...</option>';
    } else if (heads.length === 0) {
        headSelect.innerHTML = '<option value="">No department head assigned</option>';
    }

    heads.forEach(head => {
        const option = document.createElement('option');
        option.value = head.user_id;
        option.textContent = `${head.name} - ${head.department}`;
        headSelect.appendChild(option);
    });

    const preferredId = savedHead?.id && heads.some(head => String(head.user_id) === String(savedHead.id))
        ? String(savedHead.id)
        : (heads[0] ? String(heads[0].user_id) : '');
    headSelect.value = preferredId;
    headHidden.value = preferredId;
    headSelect.disabled = locked || heads.length === 0;
    headSelect.style.background = headSelect.disabled ? '#f3f4f6' : '#fff';
    headSelect.style.cursor = headSelect.disabled ? 'not-allowed' : 'pointer';

    if (help) {
        help.textContent = !department
            ? 'Select a driver to determine the department head.'
            : (heads.length === 0
                ? `No department head assigned to ${department}. Saving is blocked.`
                : (locked ? 'Locked to the request department.' : `Showing department heads for ${department} only.`));
        help.className = `text-xs mt-1 ${heads.length === 0 && department ? 'text-red-600 font-semibold' : 'text-gray-500'}`;
    }
    if (saveButton) saveButton.disabled = false;
}

const mayorRequestMaxBytes = 10 * 1024 * 1024;
const mayorRequestAllowedTypes = ['application/pdf', 'image/jpeg', 'image/png'];
const mayorRequestFileInput = document.getElementById('mayor_request_document');
let mayorRequestObjectUrl = '';
let mayorRequestHadSavedDocument = false;
let mayorRequestSavedName = '';
let mayorRequestSavedSize = 0;

function syncOutsideLguRequest() {
    const checked = document.getElementById('outside_lgu').checked;
    const field = document.getElementById('mayorRequestDocumentField');
    field.style.display = checked ? 'block' : 'none';
    mayorRequestFileInput.disabled = !checked;
    if (checked) renderMayorRequestPreview();
}

function chooseMayorRequestFile() {
    mayorRequestFileInput.removeAttribute('capture');
    mayorRequestFileInput.accept = 'application/pdf,image/jpeg,image/png';
    mayorRequestFileInput.click();
}

function takeMayorRequestPhoto() {
    iMonitorTakePhoto('mayor_request_document', 'mayor_request_document', 'Mayor-signed request document');
}

function setMayorRequestError(message = '') {
    document.getElementById('mayorRequestUploadError').textContent = message;
}

function formatMayorRequestSize(bytes) {
    if (!bytes) return 'Saved document';
    return bytes >= 1048576 ? `${(bytes / 1048576).toFixed(2)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

function assignMayorRequestFile(file) {
    const transfer = new DataTransfer();
    transfer.items.add(file);
    mayorRequestFileInput.files = transfer.files;
}

function resetMayorRequestUpload() {
    mayorRequestFileInput.value = '';
    document.getElementById('mayor_request_document_remove').value = '0';
    mayorRequestHadSavedDocument = false;
    mayorRequestSavedName = '';
    mayorRequestSavedSize = 0;
    if (mayorRequestObjectUrl) URL.revokeObjectURL(mayorRequestObjectUrl);
    mayorRequestObjectUrl = '';
    setMayorRequestError('');
    renderMayorRequestPreview();
}

function setExistingMayorRequest(data) {
    mayorRequestFileInput.value = '';
    document.getElementById('mayor_request_document_remove').value = '0';
    mayorRequestHadSavedDocument = data.hasMayorRequest === '1';
    mayorRequestSavedName = data.mayorRequestName || 'Mayor-signed request document';
    mayorRequestSavedSize = Number(data.mayorRequestSize || 0);
    const link = document.getElementById('existingMayorRequestDocument');
    link.href = `/fuel/withdrawal-slip/${data.id}/mayor-request`;
    setMayorRequestError('');
    renderMayorRequestPreview();
}

function renderMayorRequestPreview() {
    const file = mayorRequestFileInput.files[0];
    const hasDocument = Boolean(file) || (mayorRequestHadSavedDocument && document.getElementById('mayor_request_document_remove').value !== '1');
    const zone = document.getElementById('mayorRequestUploadZone');
    const card = document.getElementById('mayorRequestPreviewCard');
    zone.hidden = hasDocument;
    card.hidden = !hasDocument;
    if (!hasDocument) return;

    const name = file?.name || mayorRequestSavedName;
    const size = file?.size || mayorRequestSavedSize;
    const type = file?.type || '';
    document.getElementById('mayorRequestFileName').textContent = name;
    document.getElementById('mayorRequestFileSize').textContent = formatMayorRequestSize(size);
    const thumb = document.getElementById('mayorRequestThumb');
    const viewLink = document.getElementById('existingMayorRequestDocument');
    const rotate = document.getElementById('rotateMayorRequestPhoto');
    thumb.innerHTML = 'PDF';
    rotate.hidden = !file || !type.startsWith('image/');
    if (file) {
        if (mayorRequestObjectUrl) URL.revokeObjectURL(mayorRequestObjectUrl);
        mayorRequestObjectUrl = URL.createObjectURL(file);
        viewLink.href = mayorRequestObjectUrl;
        if (type.startsWith('image/')) {
            const image = document.createElement('img');
            image.src = mayorRequestObjectUrl;
            image.alt = '';
            thumb.replaceChildren(image);
        }
    }
}

async function compressMayorRequestPhoto(file) {
    if (!file.type.startsWith('image/') || file.size <= mayorRequestMaxBytes) return file;
    const image = await createImageBitmap(file);
    let width = image.width;
    let height = image.height;
    let quality = 0.86;
    let blob = file;
    for (let attempt = 0; attempt < 6 && blob.size > mayorRequestMaxBytes; attempt++) {
        const scale = attempt === 0 ? Math.min(1, 2400 / Math.max(width, height)) : 0.82;
        width = Math.max(1, Math.round(width * scale));
        height = Math.max(1, Math.round(height * scale));
        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        canvas.getContext('2d').drawImage(image, 0, 0, width, height);
        blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));
        quality = Math.max(0.55, quality - 0.08);
    }
    image.close();
    return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: Date.now() });
}

async function handleMayorRequestFile(file) {
    setMayorRequestError('');
    if (!file) return;
    const normalizedType = file.type === 'image/jpg' ? 'image/jpeg' : file.type;
    if (!mayorRequestAllowedTypes.includes(normalizedType)) {
        mayorRequestFileInput.value = '';
        setMayorRequestError('Only PDF, JPG, or PNG files are allowed.');
        return;
    }
    try {
        const prepared = await compressMayorRequestPhoto(file);
        if (prepared.size > mayorRequestMaxBytes) {
            mayorRequestFileInput.value = '';
            setMayorRequestError('This file is more than 10 MB. Choose a smaller file.');
            return;
        }
        assignMayorRequestFile(prepared);
        document.getElementById('mayor_request_document_remove').value = '0';
        renderMayorRequestPreview();
    } catch (error) {
        mayorRequestFileInput.value = '';
        setMayorRequestError('This photo could not be prepared. Choose another file.');
    }
}

function removeMayorRequestFile() {
    mayorRequestFileInput.value = '';
    if (mayorRequestHadSavedDocument) document.getElementById('mayor_request_document_remove').value = '1';
    if (mayorRequestObjectUrl) URL.revokeObjectURL(mayorRequestObjectUrl);
    mayorRequestObjectUrl = '';
    renderMayorRequestPreview();
}

async function rotateMayorRequestPhoto() {
    const file = mayorRequestFileInput.files[0];
    if (!file?.type.startsWith('image/')) return;
    const image = await createImageBitmap(file);
    const canvas = document.createElement('canvas');
    canvas.width = image.height;
    canvas.height = image.width;
    const context = canvas.getContext('2d');
    context.translate(canvas.width, 0);
    context.rotate(Math.PI / 2);
    context.drawImage(image, 0, 0);
    const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', 0.9));
    image.close();
    assignMayorRequestFile(new File([blob], file.name.replace(/\.[^.]+$/, '') + '-rotated.jpg', { type: 'image/jpeg', lastModified: Date.now() }));
    renderMayorRequestPreview();
}

mayorRequestFileInput.addEventListener('change', event => {
    mayorRequestFileInput.removeAttribute('capture');
    handleMayorRequestFile(event.target.files[0]);
});
const mayorRequestUploadZone = document.getElementById('mayorRequestUploadZone');
['dragenter', 'dragover'].forEach(name => mayorRequestUploadZone.addEventListener(name, event => {
    event.preventDefault();
    mayorRequestUploadZone.classList.add('is-dragging');
}));
['dragleave', 'drop'].forEach(name => mayorRequestUploadZone.addEventListener(name, event => {
    event.preventDefault();
    mayorRequestUploadZone.classList.remove('is-dragging');
}));
mayorRequestUploadZone.addEventListener('drop', event => handleMayorRequestFile(event.dataTransfer.files[0]));
mayorRequestUploadZone.addEventListener('keydown', event => {
    if (event.target !== mayorRequestUploadZone) return;
    if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); chooseMayorRequestFile(); }
});
document.getElementById('withdrawalSlipForm').addEventListener('submit', event => {
    const outsideLgu = document.getElementById('outside_lgu').checked;
    const savedDocumentAvailable = mayorRequestHadSavedDocument
        && document.getElementById('mayor_request_document_remove').value !== '1';
    if (outsideLgu && !mayorRequestFileInput.files.length && !savedDocumentAvailable) {
        event.preventDefault();
        setMayorRequestError('Upload the request document signed by the Mayor.');
        const field = document.getElementById('mayorRequestDocumentField');
        field.scrollIntoView({ behavior: 'smooth', block: 'center' });
        document.getElementById('mayorRequestUploadZone').focus({ preventScroll: true });
        return;
    }
    if (!outsideLgu && mayorRequestHadSavedDocument
        && !window.confirm('The saved document will be removed. Continue?')) {
        event.preventDefault();
        return;
    }
    if (!outsideLgu) mayorRequestFileInput.disabled = true;
    document.getElementById('mayorRequestUploadProgress').hidden = false;
});
document.addEventListener('DOMContentLoaded', syncOutsideLguRequest);

function resetModalToCreate() {
    vehicleFetchGeneration++;
    fuelTripTicketFormMode = 'create';
    const form = document.getElementById('withdrawalSlipForm');
    form.action = "{{ route('fuel.withdrawal-slip.store') }}";
    document.getElementById('wsFormMethod').value = 'POST';
    document.getElementById('resubmit_declined').value = '0';
    document.getElementById('wsModalHeaderTitle').textContent = "OFFICE OF THE MAYOR – New Driver's Trip Ticket";

    document.getElementById('date').value = "{{ $today }}";
    document.getElementById('passenger_name').value = '';
    document.getElementById('destinations').value = '';
    document.getElementById('purpose').value = '';
    document.getElementById('outside_lgu').checked = false;
    resetMayorRequestUpload();
    syncOutsideLguRequest();
    document.getElementById('passenger_name').required = true;
    document.getElementById('destinations').required = true;
    document.getElementById('purpose').required = true;
    tripDriverFields.forEach(field => { document.getElementById(field).value = ''; });
    const driverPresent = document.getElementById('driver_present');
    if (driverPresent) driverPresent.checked = false;
    syncDriverPresencePartB();
    setFuelStaffEditLocks(false);

    const driverSelect = document.getElementById('driver_select_field');
    if (driverSelect) {
        driverSelect.selectedIndex = 0;
        document.getElementById('driver_name_val').value = '';
        syncFuelDriverPickerSelection();
    }
    const headSelect = document.getElementById('department_head_select_field');
    fuelHeadLockedForRequest = ['driver', 'department_head'].includes(fuelCurrentUserRole) || !fuelViewerMayEditHead;
    const initialDepartment = ['driver', 'department_head'].includes(fuelCurrentUserRole) ? fuelCurrentUserDepartment : '';
    if (fuelViewerMayEditHead) {
        const headSelect = document.getElementById('department_head_select_field');
        if (headSelect) headSelect.selectedIndex = 0;
        document.getElementById('department_head_id').value = '';
        const plateWrap = document.getElementById('plateDropdown');
        if (plateWrap) {
            setDropdownVal(plateWrap, '');
            const plateList = plateWrap.querySelector('.ws-dropdown-list');
            if (plateList) plateList.innerHTML = '';
        }
    } else {
        configureFuelDepartmentHead(initialDepartment, null, fuelHeadLockedForRequest);
        fetchDriverVehicles(@json(auth()->id()));
    }
}

function onDriverSelectChange(selectEl) {
    const opt = selectEl.options[selectEl.selectedIndex];
    if (opt && opt.dataset.name) {
        document.getElementById('driver_name_val').value = opt.dataset.name;
    }
    const driverId = selectEl.value;
    const requestingSelect = document.getElementById('requesting_department_id');
    if (fuelViewerMayEditHead && opt?.dataset.departmentId && requestingSelect) {
        requestingSelect.value = opt.dataset.departmentId;
    }
    const department = requestingSelect?.options[requestingSelect.selectedIndex]?.dataset.name || '';
    configureFuelDepartmentHead(department, null, fuelHeadLockedForRequest);
    if (driverId) {
        fetchDriverVehicles(driverId);
    }
}

function filterFuelDrivers(value) {
    const needle = String(value || '').toLowerCase();
    let visible = 0;
    document.querySelectorAll('#driverPickerList .ws-driver-option').forEach(option => {
        const match = needle === '' || option.textContent.toLowerCase().includes(needle);
        option.style.display = match ? '' : 'none';
        if (match) visible++;
    });
    document.querySelectorAll('#driverPickerList .ws-driver-group').forEach(group => {
        group.style.display = [...group.querySelectorAll('.ws-driver-option')]
            .some(option => option.style.display !== 'none') ? '' : 'none';
    });
    const empty = document.getElementById('driverPickerEmpty');
    if (empty) empty.style.display = visible ? 'none' : '';
}

function regroupFuelDrivers(preferredDepartmentId) {
    const select = document.getElementById('driver_select_field');
    if (!select) return;
    const groups = select.querySelectorAll('optgroup');
    const mine = groups[0];
    const others = groups[1];
    if (!mine || !others) return;
    [...select.querySelectorAll('option[value]')].filter(option => option.value).forEach(option => {
        (String(option.dataset.departmentId) === String(preferredDepartmentId) ? mine : others).appendChild(option);
    });
    const selected = select.options[select.selectedIndex];
    if (selected?.value && String(selected.dataset.departmentId) !== String(preferredDepartmentId)) {
        select.value = '';
        document.getElementById('driver_name_val').value = '';
        syncFuelDriverPickerSelection();
    }
    renderFuelDriverPicker(preferredDepartmentId);
}

function renderFuelDriverPicker(preferredDepartmentId = '') {
    const select = document.getElementById('driver_select_field');
    const list = document.getElementById('driverPickerList');
    if (!select || !list) return;
    list.innerHTML = '';
    const groups = new Map();
    const options = [...select.querySelectorAll('option[value]')]
        .filter(option => option.value)
        .sort((left, right) => {
            const leftPreferred = String(left.dataset.departmentId) === String(preferredDepartmentId);
            const rightPreferred = String(right.dataset.departmentId) === String(preferredDepartmentId);
            if (leftPreferred !== rightPreferred) return leftPreferred ? -1 : 1;
            const departmentOrder = (left.dataset.department || '').localeCompare(right.dataset.department || '');
            return departmentOrder || (left.dataset.name || '').localeCompare(right.dataset.name || '');
        });

    options.forEach(option => {
        const isPreferred = String(option.dataset.departmentId) === String(preferredDepartmentId);
        const department = option.dataset.department || 'Unassigned';
        const groupKey = option.dataset.departmentId || department;
        if (!groups.has(groupKey)) {
            const group = document.createElement('div');
            group.className = 'ws-driver-group';
            const title = document.createElement('strong');
            title.className = 'ws-driver-group-label ws-vehicle-group__title';
            title.textContent = isPreferred ? 'YOUR DEPARTMENT' : department.toUpperCase();
            group.appendChild(title);
            list.appendChild(group);
            groups.set(groupKey, group);
        }
        const item = document.createElement('button');
        item.type = 'button';
        item.className = 'ws-dropdown-item ws-driver-option';
        item.dataset.driverId = option.value;
        item.textContent = option.dataset.name || option.textContent;
        item.addEventListener('click', () => {
            select.value = option.value;
            document.getElementById('driverPickerInput').value = option.dataset.name || option.textContent;
            document.getElementById('driverPickerPanel').style.display = 'none';
            document.getElementById('driverPickerInput').setAttribute('aria-expanded', 'false');
            onDriverSelectChange(select);
        });
        groups.get(groupKey).appendChild(item);
    });
}

function syncFuelDriverPickerSelection() {
    const select = document.getElementById('driver_select_field');
    const input = document.getElementById('driverPickerInput');
    if (!select || !input) return;
    const option = select.options[select.selectedIndex];
    input.value = option?.value ? (option.dataset.name || option.textContent) : '';
}

(function initializeFuelDriverPicker() {
    const picker = document.getElementById('driverPicker');
    const toggle = document.getElementById('driverPickerToggle');
    const panel = document.getElementById('driverPickerPanel');
    const input = document.getElementById('driverPickerInput');
    if (!picker || !toggle || !panel || !input) return;
    const requesting = document.getElementById('requesting_department_id');
    renderFuelDriverPicker(requesting?.value || '');
    syncFuelDriverPickerSelection();
    toggle.addEventListener('click', event => {
        event.stopPropagation();
        if (input.disabled) return;
        const wasClosed = panel.style.display !== 'block';
        panel.style.display = 'block';
        input.setAttribute('aria-expanded', 'true');
        filterFuelDrivers('');
        if (event.target !== input) input.focus();
        if (wasClosed && document.getElementById('driver_select_field').value) input.select();
    });
    input.addEventListener('input', () => {
        document.getElementById('driver_select_field').value = '';
        document.getElementById('driver_name_val').value = '';
        panel.style.display = 'block';
        input.setAttribute('aria-expanded', 'true');
        filterFuelDrivers(input.value);
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            panel.style.display = 'none';
            input.setAttribute('aria-expanded', 'false');
            syncFuelDriverPickerSelection();
        }
    });
    document.addEventListener('click', event => {
        if (!picker.contains(event.target)) {
            panel.style.display = 'none';
            input.setAttribute('aria-expanded', 'false');
            if (!document.getElementById('driver_select_field').value) syncFuelDriverPickerSelection();
        }
    });
})();

const requestingDepartmentSelect = document.getElementById('requesting_department_id');
if (requestingDepartmentSelect) {
    requestingDepartmentSelect.addEventListener('change', () => {
        const department = requestingDepartmentSelect.options[requestingDepartmentSelect.selectedIndex]?.dataset.name || '';
        configureFuelDepartmentHead(department, null, ['driver', 'department_head'].includes(fuelCurrentUserRole));
        regroupFuelDrivers(requestingDepartmentSelect.value);
        fetchDriverVehicles('');
    });
}

let vehicleFetchGeneration = 0;
function fetchDriverVehicles(driverId, preselectPlate = null, preselectVehicleId = null) {
    const generation = ++vehicleFetchGeneration;
    const requesting = document.getElementById('requesting_department_id');
    const departmentId = requesting?.value || '';
    const useDriverAssignments = fuelCurrentUserRole === 'driver';
    const url = useDriverAssignments
        ? '/fuel/withdrawal-slip/driver-vehicles/' + (driverId || @json(auth()->id()))
        : departmentId
            ? '/fuel/withdrawal-slip/department-vehicles/' + departmentId + (driverId ? '?driver_id=' + encodeURIComponent(driverId) : '')
            : '/fuel/withdrawal-slip/driver-vehicles/' + driverId;
    return fetch(url)
        .then(res => { if (!res.ok) throw new Error('Vehicle list unavailable'); return res.json(); })
        .then(vehicles => {
            if (generation !== vehicleFetchGeneration) return;
            const wrap = document.getElementById('plateDropdown');
            if (!wrap) return;
            const list = wrap.querySelector('.ws-dropdown-list');
            if (!list) return;
            list.innerHTML = '';
            const groups = new Map();
            vehicles.forEach(v => {
                const department = v.department || 'Unassigned';
                const groupKey = v.is_driver_assigned ? '__assigned_driver__' : department;
                if (!groups.has(groupKey)) {
                    const group = document.createElement('div');
                    group.className = 'ws-vehicle-group';
                    const title = document.createElement('strong');
                    title.className = 'ws-vehicle-group__title';
                    title.textContent = v.is_driver_assigned ? 'ASSIGNED VEHICLES' : (v.is_requesting_department ? 'YOUR DEPARTMENT' : department);
                    group.appendChild(title);
                    list.appendChild(group);
                    groups.set(groupKey, group);
                }
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'ws-dropdown-item';
                item.dataset.value = v.identifier;
                item.dataset.search = `${v.display || v.identifier} ${department} ${v.is_driver_assigned ? 'assigned vehicle' : ''}`.toLowerCase();
                item.dataset.vehicleId = v.id;
                item.disabled = Boolean(v.restriction);
                if (v.restriction) item.title = v.restriction;
                const label = document.createElement('span');
                label.className = 'ws-dropdown-item-label';
                label.textContent = (v.display || v.identifier) + (v.is_driver_assigned ? ' - Assigned vehicle' : '') + (v.restriction ? ` - ${v.restriction}` : '');
                item.appendChild(label);
                item.addEventListener('click', function(e) {
                    e.preventDefault();
                    setDropdownVal(wrap, v.identifier, v.id, v.display);
                });
                groups.get(groupKey).appendChild(item);
            });
            const selected = vehicles.find(v => !v.restriction && String(v.id) === String(preselectVehicleId))
                || vehicles.find(v => !v.restriction && v.identifier === preselectPlate);
            if (selected) setDropdownVal(wrap, selected.identifier, selected.id, selected.display);
            else setDropdownVal(wrap, '');
        });
}

function setDropdownVal(wrap, val, vehicleId = null, displayVal = null) {
    const hiddenId = wrap.dataset.hiddenId;
    const hidden = hiddenId ? document.getElementById(hiddenId) : null;
    const toggleVal = wrap.querySelector('.ws-toggle-val');
    const field = wrap.dataset.searchAsField === '1' ? wrap.querySelector('.ws-dropdown-field') : null;
    const toggle = wrap.querySelector('.ws-dropdown-toggle');
    const list = wrap.querySelector('.ws-dropdown-list');

    if (hidden) hidden.value = val;
    if (wrap.id === 'plateDropdown') document.getElementById('vehicle_id_val').value = vehicleId || '';
    if (field) field.value = displayVal || val || '';
    if (toggleVal) {
        toggleVal.textContent = displayVal || val || (toggle ? toggle.dataset.placeholder : '');
        toggleVal.classList.toggle('placeholder', !val);
    }
    if (list) {
        list.querySelectorAll('.ws-dropdown-item').forEach(item => {
            item.classList.toggle('is-selected', item.dataset.value === val);
        });
    }
    wrap.classList.remove('is-open');
}

function openEditWsModal(slip) {
    fuelTripTicketFormMode = 'edit';
    const slipId = slip.id;
    const slipNumber = slip.slipNumber || slip.slip_number || '';
    const dateVal = slip.date || '';
    const purpose = slip.purpose || '';
    const passengerName = slip.passengerName || slip.passenger_name || '';
    const destinations = slip.destinations || '';
    const driverName = slip.driverName || slip.driver_name || '';
    const userId = slip.userId || slip.user_id || '';
    const plateNumber = slip.plateNumber || slip.plate_number || '';
    const department = slip.ownerDepartment || slip.owner_department || '';
    const savedHeadId = slip.deptHeadId || slip.dept_head_id || '';
    const savedHeadName = slip.deptHeadName || slip.dept_head_name || '';
    const savedHeadDepartment = slip.deptHeadDepartment || slip.dept_head_department || department;
    const creatorRole = slip.createdByRole || slip.created_by_role || '';
    const isDeclined = ['declined', 'rejected'].includes(slip.status || '');

    const form = document.getElementById('withdrawalSlipForm');
    form.action = '/fuel/withdrawal-slip/' + slipId;
    document.getElementById('wsFormMethod').value = 'PUT';
    document.getElementById('resubmit_declined').value = isDeclined ? '1' : '0';
    document.getElementById('wsModalHeaderTitle').textContent = "OFFICE OF THE MAYOR – Edit Driver's Trip Ticket #" + (slipNumber || slipId);

    document.getElementById('date').value = dateVal;
    setFuelStaffEditLocks(true);
    document.getElementById('passenger_name').value = passengerName;
    document.getElementById('destinations').value = destinations;
    document.getElementById('purpose').value = purpose;
    document.getElementById('outside_lgu').checked = slip.outsideLgu === '1' || slip.outside_lgu === '1';
    setExistingMayorRequest(slip);
    syncOutsideLguRequest();
    document.getElementById('passenger_name').required = Boolean(passengerName);
    document.getElementById('destinations').required = Boolean(destinations);
    document.getElementById('purpose').required = Boolean(passengerName);
    const tripDetails = JSON.parse(slip.tripDetails || slip.trip_details || '{}');
    tripDriverFields.forEach(field => {
        const value = tripDetails[field] ?? '';
        document.getElementById(field).value = field.startsWith('time_') && value ? String(value).slice(0, 5) : value;
    });
    const driverPresent = document.getElementById('driver_present');
    if (driverPresent) {
        driverPresent.checked = tripDriverFields.some(field => {
            const value = tripDetails[field];
            return value !== null && value !== undefined && String(value).trim() !== '';
        });
    }
    syncDriverPresencePartB();

    const driverSelect = document.getElementById('driver_select_field');
    if (driverSelect) {
        let found = false;
        for (let i = 0; i < driverSelect.options.length; i++) {
            if (driverSelect.options[i].dataset.name === driverName || driverSelect.options[i].value == userId) {
                driverSelect.selectedIndex = i;
                found = true;
                break;
            }
        }
        document.getElementById('driver_name_val').value = driverName;
        syncFuelDriverPickerSelection();
        if (found && driverSelect.value) {
            fetchDriverVehicles(driverSelect.value, plateNumber, slip.vehicleId || slip.vehicle_id || null);
        } else {
            const plateWrap = document.getElementById('plateDropdown');
            if (plateWrap) setDropdownVal(plateWrap, plateNumber);
        }
    } else {
        const plateWrap = document.getElementById('plateDropdown');
        if (plateWrap) setDropdownVal(plateWrap, plateNumber);
    }

    const creatorLocksHead = !creatorRole || ['driver', 'department_head'].includes(creatorRole);
    fuelHeadLockedForRequest = creatorLocksHead || !fuelViewerMayEditHead;
    configureFuelDepartmentHead(department, {
        id: savedHeadId,
        name: savedHeadName,
        department: savedHeadDepartment,
    }, fuelHeadLockedForRequest);

    openModal();
}

function setFuelStaffEditLocks(isEditing) {
    if (fuelCurrentUserRole !== 'fuel_staff') return;

    const locked = Boolean(isEditing);
    const dateInput = document.getElementById('date');
    if (dateInput) {
        dateInput.readOnly = locked;
        dateInput.style.background = locked ? '#f3f4f6' : '';
        dateInput.style.cursor = locked ? 'not-allowed' : '';
    }

    const driverInput = document.getElementById('driverPickerInput');
    if (driverInput) {
        driverInput.disabled = locked;
        driverInput.parentElement.style.background = locked ? '#f3f4f6' : '';
        driverInput.parentElement.style.cursor = locked ? 'not-allowed' : '';
    }

    const plateToggle = document.querySelector('#plateDropdown .ws-dropdown-toggle');
    if (plateToggle) {
        plateToggle.disabled = locked;
        plateToggle.style.background = locked ? '#f3f4f6' : '';
        plateToggle.style.cursor = locked ? 'not-allowed' : '';
    }
}

const fuelHeadSelect = document.getElementById('department_head_select_field');
if (fuelHeadSelect) {
    fuelHeadSelect.addEventListener('change', () => {
        const option = fuelHeadSelect.options[fuelHeadSelect.selectedIndex];
        const fallback = String(fuelHeadSelect.value).startsWith('fallback-');
        document.getElementById('department_head_id').value = fallback ? '' : fuelHeadSelect.value;
        const departmentId = option?.dataset.departmentId || '';
        const requesting = document.getElementById('requesting_department_id');
        if (requesting && departmentId) requesting.value = departmentId;
        regroupFuelDrivers(departmentId);
        if (departmentId) fetchDriverVehicles('');
        const help = document.getElementById('department_head_help');
        if (help) help.textContent = fallback
            ? 'No active eligible Department Head; this request will use Admin fallback.'
            : (option?.dataset.department ? `Requesting department: ${option.dataset.department}` : '');
    });

    const initialDriver = document.getElementById('driver_select_field');
    if (initialDriver?.value) {
        fuelHeadLockedForRequest = ['driver', 'department_head'].includes(fuelCurrentUserRole) || !fuelViewerMayEditHead;
        configureFuelDepartmentHead(
            initialDriver.options[initialDriver.selectedIndex]?.dataset.department || fuelDriverDepartments[initialDriver.value] || '',
            { id: @json(old('department_head_id')), name: '', department: initialDriver.options[initialDriver.selectedIndex]?.dataset.department || '' },
            fuelHeadLockedForRequest,
        );
    } else if (fuelCurrentUserRole === 'driver') {
        fuelHeadLockedForRequest = true;
        configureFuelDepartmentHead(fuelCurrentUserDepartment, { id: @json(old('department_head_id')), name: '', department: fuelCurrentUserDepartment }, true);
    }
}

// ===================== MODAL =====================
const backdrop = document.getElementById('wsModalBackdrop');
const modal    = document.getElementById('wsModal');

function openModal() {
    backdrop.classList.add('is-open');
    document.body.style.overflow = 'hidden';
}
function closeModal() {
    backdrop.classList.remove('is-open');
    document.body.style.overflow = '';
}

document.getElementById('openWsModalBtn')?.addEventListener('click', function() {
    resetModalToCreate();
    openModal();
});
document.getElementById('closeWsModalBtn').addEventListener('click', closeModal);
document.getElementById('closeWsModalBtn2').addEventListener('click', closeModal);
backdrop.addEventListener('click', function(e) {
    if (e.target === backdrop) closeModal();
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});

// Re-open modal if there are validation errors (form was submitted but failed)
@if($errors->any())
openModal();
fetchDriverVehicles(@json(old('driver_id', auth()->id())), @json(old('plate_number')), @json(old('vehicle_id')));
@endif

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
    const searchAsField = wrap.dataset.searchAsField === '1';

    function showValue(val) {
        if (searchAsField && searchEl) {
            searchEl.value = val || '';
            return;
        }
        toggleVal.textContent = val || toggle.dataset.placeholder;
        toggleVal.classList.toggle('placeholder', !val);
    }

    function renderList(filter) {
        filter = (filter || '').toLowerCase();
        let visible = 0;
        list.querySelectorAll('.ws-dropdown-item').forEach(function(item) {
            const match = (item.dataset.search || item.dataset.value.toLowerCase()).includes(filter);
            item.style.display = match ? '' : 'none';
            if (match) visible++;
        });
        list.querySelectorAll('.ws-vehicle-group').forEach(group => {
            group.style.display = [...group.querySelectorAll('.ws-dropdown-item')].some(item => item.style.display !== 'none') ? '' : 'none';
        });
        if (emptyEl) emptyEl.style.display = visible === 0 ? '' : 'none';
    }

    function selectValue(val) {
        if (hidden) hidden.value = val;
        showValue(val);
        list.querySelectorAll('.ws-dropdown-item').forEach(function(item) {
            item.classList.toggle('is-selected', item.dataset.value === val);
        });
        closePanel();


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
        const label = document.createElement('span');
        label.className = 'ws-dropdown-item-label';
        label.textContent = val;
        item.appendChild(label);
        if (deletable) {
            const remove = document.createElement('span');
            remove.className = 'ws-dropdown-item-del';
            remove.title = 'Remove';
            remove.textContent = '✕';
            item.appendChild(remove);
        }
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

    const initOptions = JSON.parse(wrap.dataset.options || '[]');
    const initSelected = wrap.dataset.selected || '';
    const allowDelete = wrap.dataset.allowDelete !== '0';
    initOptions.forEach(function(opt) {
        list.appendChild(createItem(opt, allowDelete));
    });
    if (initSelected) {
        showValue(initSelected);
        list.querySelectorAll('.ws-dropdown-item').forEach(function(item) {
            item.classList.toggle('is-selected', item.dataset.value === initSelected);
        });
    } else {
        showValue('');
    }

    function openPanel() {
        wrap.classList.add('is-open');
        if (searchEl) {
            if (!searchAsField) searchEl.value = '';
            searchEl.focus();
            renderList('');
        }
    }
    function closePanel() { wrap.classList.remove('is-open'); }

    toggle.addEventListener('click', function(e) {
        e.stopPropagation();
        if (searchAsField && e.target === searchEl) {
            openPanel();
            return;
        }
        wrap.classList.contains('is-open') ? closePanel() : openPanel();
    });
    if (searchEl) {
        searchEl.addEventListener('focus', openPanel);
        searchEl.addEventListener('input', function() {
            if (searchAsField && hidden) hidden.value = '';
            if (wrap.id === 'plateDropdown') document.getElementById('vehicle_id_val').value = '';
            wrap.classList.add('is-open');
            renderList(this.value);
        });
    }
    if (addInput) addInput.addEventListener('keydown', function(e) { if (e.key === 'Enter') { e.preventDefault(); addOption(this.value); } });
    if (addBtn) addBtn.addEventListener('click', function() { addOption(addInput ? addInput.value : ''); });

    document.addEventListener('click', function(e) {
        if (!wrap.contains(e.target)) closePanel();
    });

    renderList('');
});

</script>

<!-- Read-only Driver's Trip Ticket approval preview -->
<div class="ws-modal-backdrop" id="previewWsModalBackdrop">
    <div class="ws-modal">
        <div class="ws-card__header">
            <img src="{{ asset('images/orglogo.png') }}" alt="Org Logo" style="width:44px;height:44px;object-fit:contain;border-radius:6px;background:#fff;padding:2px;">
            <div style="flex:1">
                <div style="font-size:0.68rem;color:rgba(255,255,255,0.78);font-weight:500;letter-spacing:0.04em;margin-bottom:2px;">Republic of the Philippines · Province of Davao del Norte · Municipality of Carmen</div>
                <h3>OFFICE OF THE MAYOR – Driver's Trip Ticket</h3>
            </div>
            <button type="button" class="ws-modal-close" onclick="closePreviewWsModal()" title="Close" aria-label="Close"><x-icon name="close" size="heading" /></button>
        </div>
        <div class="ws-card__body">
            <div id="pvWsLockNotice" style="display:none;margin-bottom:1rem;padding:0.75rem 1rem;border:1px solid #fca5a5;border-radius:0.65rem;background:#fef2f2;color:#991b1b;font-size:0.85rem;font-weight:700;"></div>
            <div class="ws-section-title">A. To be filled by the administrative Official Authorizing Official Travel · Required</div>
            <div class="ws-form-grid" style="margin-bottom:1rem;">
                <div class="ws-field">
                    <label>Name of Driver of the Vehicle <span class="ws-required" aria-hidden="true">*</span></label>
                    <div class="ws-input ws-preview-value" id="pvWsDriver">—</div>
                </div>
                <div class="ws-field">
                    <label>Date <span class="ws-required" aria-hidden="true">*</span></label>
                    <div class="ws-input ws-preview-value" id="pvWsDate">—</div>
                </div>
            </div>
            <div class="ws-field" style="margin-bottom:1rem;">
                <label>Government Car to be used, Plate No. <span class="ws-required" aria-hidden="true">*</span></label>
                <div class="ws-input ws-preview-value" id="pvWsPlate">—</div>
            </div>
            <hr class="ws-divider">
            <div class="ws-section-title">Travel Details</div>
            <div class="ws-field" style="margin-bottom:1rem;">
                <label>Name of Authorized Passenger <span class="ws-required" aria-hidden="true">*</span></label>
                <div class="ws-input ws-preview-value" id="pvWsPassenger">—</div>
            </div>
            <div class="ws-field" style="margin-bottom:1rem;">
                <label>Place/s to be Visited/Inspected <span class="ws-required" aria-hidden="true">*</span></label>
                <div class="ws-input ws-preview-value ws-preview-value--multiline" id="pvWsDestinations">—</div>
            </div>
            <div class="ws-field" style="margin-bottom:1rem;">
                <label>Purpose <span class="ws-required" aria-hidden="true">*</span></label>
                <div class="ws-input ws-preview-value ws-preview-value--multiline" id="pvWsPurpose">—</div>
            </div>
            <div class="ws-field ws-mayor-request-preview" id="pvOutsideLguField" style="display:none;margin-bottom:1rem;">
                <label>Request outside the LGU · Mayor-signed document</label>
                <a id="pvMayorRequestDocument" class="ws-mayor-request-link" href="#" target="_blank" rel="noopener">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    Preview signed request
                </a>
                <span id="pvMayorRequestMissing" style="display:none;color:#9f1239;font-size:0.82rem;font-weight:600;">No signed document attached</span>
            </div>
            <hr class="ws-divider">
            @if(auth()->user()->hasRole('driver'))
            <form method="POST" id="pvWsDriverForm" action="">
                @csrf @method('PATCH')
            @endif
            <div class="ws-driver-section-heading">
                <div class="ws-section-title">B. To be Filled by the Driver · Optional</div>
                @if(auth()->user()->hasRole('driver'))
                    <button type="button" id="pvWsEditDriverBtn" class="ws-btn-cancel" style="background:#2563eb;color:#fff;border-color:#1d4ed8;display:none;">Update Trip Details</button>
                @endif
            </div>
            <div class="ws-form-grid" style="margin-bottom:1rem;">
                @foreach([
                    'time_departure_office' => '1. Time of departure from Office/Garage',
                    'time_issued_office' => '2. Issue by Office from stock',
                    'time_departure_from' => '3. Time of Departure from (per No. 4)',
                    'time_arrival_office' => '4. Time of Arrival back to Office/Garage',
                    'approx_distance' => '5. Approximate distance Travelled (to and from), km',
                ] as $field => $label)
                    <div class="ws-field">
                        <label for="pv-{{ $field }}">{{ $label }}</label>
                        @if(auth()->user()->hasRole('driver'))
                            <input id="pv-{{ $field }}" name="{{ $field }}" type="{{ str_starts_with($field, 'time_') ? 'time' : 'number' }}" @unless(str_starts_with($field, 'time_')) min="0" step="0.01" @endunless class="ws-input ws-preview-value" data-preview-trip-field="{{ $field }}" placeholder="—" disabled>
                        @else
                            <div class="ws-input ws-preview-value" data-preview-trip-field="{{ $field }}">—</div>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="ws-section-title">6. Gasoline issued, purchased and consumed</div>
            <div class="ws-form-grid" style="margin-bottom:1rem;">
                @foreach([
                    'gas_balance_a' => 'a. Balance in tank, liters',
                    'gas_issued_b' => 'b. Issued by Office from Stock, liters',
                    'gas_purchased_c' => 'c. Add-purchased during Trip, liters',
                    'gas_used_d' => 'd. Deduct: Used during the trip, liters',
                    'gas_ending_e' => 'e. Balance in Tank at the End of Trip, liters',
                ] as $field => $label)
                    <div class="ws-field">
                        <label for="pv-{{ $field }}">{{ $label }}</label>
                        @if(auth()->user()->hasRole('driver') && $field !== 'gas_issued_b')
                            <input id="pv-{{ $field }}" name="{{ $field }}" type="number" min="0" step="0.01" class="ws-input ws-preview-value" data-preview-trip-field="{{ $field }}" placeholder="—" disabled>
                        @else
                            <div class="ws-input ws-preview-value" data-preview-trip-field="{{ $field }}">—</div>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="ws-form-grid" style="margin-bottom:1rem;">
                @foreach([
                    'gear_oil' => '7. Gear Oil Issued, liters',
                    'lube_oil' => '8. Lubricants Oil Issued, liters',
                    'grease' => '9. Grease Issued, liters',
                    'speedo_begin' => '10. Speedometer at beginning, km',
                    'speedo_end' => '10. Speedometer at end, km',
                    'speedo_distance' => '10. Distance travelled, km',
                ] as $field => $label)
                    <div class="ws-field">
                        <label for="pv-{{ $field }}">{{ $label }}</label>
                        @if(auth()->user()->hasRole('driver'))
                            <input id="pv-{{ $field }}" name="{{ $field }}" type="number" min="0" step="0.01" class="ws-input ws-preview-value" data-preview-trip-field="{{ $field }}" placeholder="—" disabled>
                        @else
                            <div class="ws-input ws-preview-value" data-preview-trip-field="{{ $field }}">—</div>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="ws-field">
                <label for="pv-trip_remarks">11. Remarks</label>
                @if(auth()->user()->hasRole('driver'))
                    <textarea id="pv-trip_remarks" name="trip_remarks" class="ws-input ws-preview-value ws-preview-value--multiline" data-preview-trip-field="trip_remarks" maxlength="2000" placeholder="—" disabled></textarea>
                @else
                    <div class="ws-input ws-preview-value ws-preview-value--multiline" data-preview-trip-field="trip_remarks">—</div>
                @endif
            </div>
            @if(auth()->user()->hasRole('driver'))
            </form>
            @endif
        </div>
        <div class="ws-modal-actions" style="justify-content:flex-end;align-items:center;">
            @if(auth()->user()->hasAnyRole(['department_head', 'admin']))
            <button type="button" id="pvWsEditBtn" class="ws-btn-cancel" style="background:#2563eb;color:#fff;border-color:#1d4ed8;">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 002-2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                Edit Ticket
            </button>
            @endif
            <div style="display:flex;gap:0.5rem;align-items:center;">
                @if(auth()->user()->hasRole('driver'))
                    <button type="submit" id="pvWsSaveDriverBtn" form="pvWsDriverForm" class="ws-btn-save" style="display:none;">Save Trip Details</button>
                @endif
                <button type="button" onclick="closePreviewWsModal()" class="ws-btn-cancel">Close</button>
                <button type="button" id="pvWsDeclineBtn" class="ws-btn-cancel" style="background:#dc2626;color:#fff;display:none;">Decline</button>
                <form method="POST" id="pvWsApproveForm" action="" style="display:none;margin:0;">
                    @csrf @method('PATCH')
                    <button type="submit" class="ws-new-btn" style="background:#16a34a;">Approve</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Decline Withdrawal Slip Modal -->
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 hidden" id="declineWsModalBackdrop">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md overflow-hidden">
        <div class="bg-red-700 px-6 py-4 flex items-center justify-between text-white">
            <h3 class="font-bold text-lg">Decline Withdrawal Slip</h3>
            <button type="button" onclick="closeDeclineWsModal()" class="text-white hover:text-gray-200 text-xl font-bold" aria-label="Close"><x-icon name="close" size="heading" /></button>
        </div>
        <form method="POST" id="declineWsForm" action="">
            @csrf @method('PATCH')
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">
                        Feedback / Reason for Decline <span class="text-red-500">*</span>
                    </label>
                    <textarea name="feedback" required rows="4" class="w-full rounded-md border border-gray-300 p-2.5 text-sm focus:border-red-500 focus:ring-red-500" placeholder="Please provide feedback or reason for declining this request..."></textarea>
                </div>
            </div>
            <div class="bg-gray-50 px-6 py-3 border-t flex justify-end gap-2">
                <button type="button" onclick="closeDeclineWsModal()" class="px-4 py-2 bg-gray-500 text-white rounded-md text-sm font-medium hover:bg-gray-600">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md text-sm font-medium hover:bg-red-700">Confirm Decline</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPreviewWsModal(data, editDriver = false) {
    document.getElementById('pvWsDate').textContent = data.date_display || data.date || '—';
    document.getElementById('pvWsDriver').textContent = data.driver_name || '—';
    document.getElementById('pvWsPassenger').textContent = data.passenger_name || '—';
    document.getElementById('pvWsPlate').textContent = data.plateDisplay || data.plate_number || '—';
    document.getElementById('pvWsDestinations').textContent = data.destinations || '—';
    document.getElementById('pvWsPurpose').textContent = data.purpose || '—';
    const outsideLgu = data.outsideLgu === '1';
    document.getElementById('pvOutsideLguField').style.display = outsideLgu ? 'flex' : 'none';
    const mayorRequestLink = document.getElementById('pvMayorRequestDocument');
    mayorRequestLink.style.display = outsideLgu && data.hasMayorRequest === '1' ? 'inline' : 'none';
    document.getElementById('pvMayorRequestMissing').style.display = outsideLgu && data.hasMayorRequest !== '1' ? 'inline' : 'none';
    mayorRequestLink.href = '/fuel/withdrawal-slip/' + data.id + '/mayor-request';
    const lockNotice = document.getElementById('pvWsLockNotice');
    const lockReason = data.lockReason || '';
    lockNotice.textContent = lockReason ? `Locked — ${lockReason}` : '';
    lockNotice.style.display = lockReason ? 'block' : 'none';

    let tripDetails = {};
    try {
        tripDetails = JSON.parse(data.tripDetails || '{}') || {};
    } catch (error) {
        tripDetails = {};
    }
    const driverFields = document.querySelectorAll('#previewWsModalBackdrop [data-preview-trip-field]');
    const editableDriverFields = document.querySelectorAll('#pvWsDriverForm input[data-preview-trip-field], #pvWsDriverForm textarea[data-preview-trip-field]');
    const fillDriverFields = () => {
        driverFields.forEach(field => {
            const value = tripDetails[field.dataset.previewTripField] ?? '';
            if ('value' in field) {
                field.value = field.type === 'time' && value ? String(value).slice(0, 5) : value;
            } else {
                field.textContent = value || '—';
            }
        });
    };
    fillDriverFields();

    const editBtn = document.getElementById('pvWsEditBtn');
    if (editBtn) {
        editBtn.style.display = data.can_edit === '1' ? 'inline-flex' : 'none';
        editBtn.onclick = function() {
            closePreviewWsModal();
            handleEditWsBtn(data);
        };
    }

    const approveForm = document.getElementById('pvWsApproveForm');
    const declineBtn = document.getElementById('pvWsDeclineBtn');
    if (data.can_approve === '1') {
        approveForm.style.display = 'inline';
        approveForm.action = data.approve_url;
        declineBtn.style.display = 'inline';
        declineBtn.onclick = function() {
            closePreviewWsModal();
            openDeclineWsModal(data.id);
        };
    } else {
        approveForm.style.display = 'none';
        declineBtn.style.display = 'none';
    }

    const driverForm = document.getElementById('pvWsDriverForm');
    const editDriverBtn = document.getElementById('pvWsEditDriverBtn');
    const saveDriverBtn = document.getElementById('pvWsSaveDriverBtn');
    if (driverForm && editDriverBtn && saveDriverBtn) {
        driverForm.action = '/fuel/withdrawal-slip/' + encodeURIComponent(data.id) + '/driver-section';
        const canEditDriver = data.canDriverEdit === '1';
        editDriverBtn.style.display = canEditDriver ? 'inline-flex' : 'none';
        const setDriverEditing = (editing) => {
            if (!editing) fillDriverFields();
            editableDriverFields.forEach(field => {
                field.disabled = !editing;
                field.style.background = editing ? '#fff' : '#f8fafc';
            });
            editDriverBtn.textContent = editing ? 'Cancel Update' : 'Update Trip Details';
            saveDriverBtn.style.display = editing ? 'inline-flex' : 'none';
            approveForm.style.display = editing ? 'none' : (data.can_approve === '1' ? 'inline' : 'none');
            declineBtn.style.display = editing ? 'none' : (data.can_approve === '1' ? 'inline' : 'none');
        };
        setDriverEditing(canEditDriver && editDriver);
        editDriverBtn.onclick = () => setDriverEditing(saveDriverBtn.style.display === 'none');
    }

    const backdrop = document.getElementById('previewWsModalBackdrop');
    backdrop.classList.add('is-open');
    document.body.style.overflow = 'hidden';
}

function closePreviewWsModal() {
    const backdrop = document.getElementById('previewWsModalBackdrop');
    backdrop.classList.remove('is-open');
    document.body.style.overflow = '';
}

function handleEditWsBtn(data) {
    openEditWsModal(data);
}

function openDeclineWsModal(slipId) {
    const form = document.getElementById('declineWsForm');
    form.action = '/fuel/withdrawal-slip/' + slipId + '/decline';
    document.getElementById('declineWsModalBackdrop').classList.remove('hidden');
}

function closeDeclineWsModal() {
    document.getElementById('declineWsModalBackdrop').classList.add('hidden');
}
</script>
@if(session('ticket_download_id') && ! auth()->user()->hasRole('driver'))
<script>
window.addEventListener('load', function () {
    const link = document.createElement('a');
    link.href = @json(route('fuel.withdrawal-slip.download', session('ticket_download_id')));
    link.download = '';
    document.body.appendChild(link);
    link.click();
    link.remove();
});
</script>
@endif
@endsection
