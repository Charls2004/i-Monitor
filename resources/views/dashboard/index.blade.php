@extends('layouts.app')
@section('title', 'Dashboard')
@section('main_class', 'bg-[#F5F6F8]')

@section('content')
<style>
    .dashboard-expiring-documents-scroll {
        overflow-x: hidden;
    }

    .dashboard-expiring-documents-table {
        width: 100%;
    }

    .dashboard-expiring-documents-table th,
    .dashboard-expiring-documents-table td {
        padding: 0.5rem 0.75rem;
        font-size: 0.8125rem;
    }

    .dashboard-expiring-documents-table .vehicle-cell {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 150px;
    }

    .dashboard-expiring-documents-table .expiry-cell,
    .dashboard-expiring-documents-table .time-left-cell,
    .dashboard-expiring-documents-table .action-cell {
        white-space: nowrap;
    }

    .dashboard-expiring-documents-table .action-cell {
        width: 5rem;
        padding-right: 0.875rem;
        overflow: visible;
    }

    .dashboard-expiring-action-btn {
        width: 1.75rem;
        height: 1.75rem;
        padding: 0;
        flex: 0 0 auto;
    }

    .dashboard-expiring-action-btn svg {
        width: 0.875rem;
        height: 0.875rem;
    }

    /* Scrollable quick-glance panels */
    .dash-scroll-panel {
        max-height: 320px;
        overflow-y: auto;
        overscroll-behavior-y: auto;
    }
    /* Keep the document lists at a fixed height; extra rows scroll. */
    .dash-six-row-panel {
        height: 294px;
        max-height: 294px;
    }
    .dashboard-expired-notice,
    .dashboard-expired-clear {
        min-height: 40px;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.65rem 0.8rem;
        font-size: 13px;
        line-height: 1.2;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
    }
    .dashboard-expired-notice {
        border-left: 4px solid #dc2626;
        border-bottom: 1px solid #fecaca;
        background: #fef2f2;
        color: #991b1b;
        cursor: pointer;
        text-decoration: none;
    }
    .dashboard-expired-notice:hover { background: #fee2e2; }
    .dashboard-expired-notice:focus-visible { outline: 2px solid #dc2626; outline-offset: -2px; }
    .dashboard-expired-notice svg { width: 17px; height: 17px; flex: 0 0 auto; }
    .dashboard-expired-notice strong { font-weight: 900; }
    .dashboard-expired-notice__short { display: none; }
    .dashboard-expired-clear {
        border-left: 4px solid #16a34a;
        border-bottom: 1px solid #bbf7d0;
        background: #f0fdf4;
        color: #166534;
    }
    @media (max-width: 360px) {
        .dashboard-expired-notice__full { display: none; }
        .dashboard-expired-notice__short { display: inline; }
    }
    @media (prefers-color-scheme: dark) {
        .dashboard-expired-notice { background: #450a0a; border-color: #ef4444; color: #fecaca; }
        .dashboard-expired-notice:hover { background: #7f1d1d; }
        .dashboard-expired-clear { background: #052e16; border-color: #22c55e; color: #bbf7d0; }
    }
    .dash-scroll-panel::-webkit-scrollbar {
        width: 4px;
    }
    .dash-scroll-panel::-webkit-scrollbar-track {
        background: transparent;
    }
    .dash-scroll-panel::-webkit-scrollbar-thumb {
        background: #CBD5E1;
        border-radius: 9999px;
    }

    .dashboard-fleet-blue [data-fleet-remarks] span {
        background: #eaf1f9 !important;
        color: #1e3a5f !important;
    }

    .dashboard-fleet-blue [data-fleet-document] {
        color: #1e3a5f !important;
    }

    .dashboard-scroll-table { display: block; }
    .dashboard-scroll-table colgroup { display: none; }
    .dashboard-scroll-table thead { display: block; background: #162d4a; }
    .dashboard-scroll-table tbody {
        display: block;
        max-height: 360px;
        overflow-y: auto;
        overflow-x: hidden;
        scrollbar-gutter: stable;
        overscroll-behavior-y: auto;
    }
    .dashboard-scroll-table thead tr,
    .dashboard-scroll-table tbody tr {
        display: grid;
        width: 100%;
        align-items: center;
    }
    .dashboard-scroll-table thead tr {
        box-sizing: border-box;
        padding-right: var(--dashboard-scrollbar-width, 0px);
    }
    .dashboard-scroll-table tbody td[colspan] { grid-column: 1 / -1; }
    #tab-panel-fuel-slips .dashboard-scroll-table tr { grid-template-columns: 16% 32% 18% 14% 12% 8%; }
    #tab-panel-fuel-records .dashboard-scroll-table tr { grid-template-columns: 14% 26% 22% 12% 14% 12%; }
    #tab-panel-maintenance .dashboard-scroll-table tr { grid-template-columns: 25% 53% 12% 10%; }
    #tab-panel-fleet-status .dashboard-scroll-table tr { grid-template-columns: 28% 18% 23% 21% 10%; }

    /* Pagination controls for paginated tables */
    .dash-pagination {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.625rem 1.25rem;
        border-top: 1px solid #E2E8F0;
        background: #F8FAFC;
        font-size: 0.75rem;
        color: #64748B;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    .dash-pagination:empty {
        display: none;
    }
    .dash-pagination .dp-info {
        font-size: 0.7rem;
        color: #94A3B8;
    }
    .dash-pagination .dp-controls {
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }
    .dash-page-btn {
        min-width: 1.75rem;
        height: 1.75rem;
        padding: 0 0.375rem;
        border-radius: 0.375rem;
        border: 1px solid #E2E8F0;
        background: #fff;
        color: #475569;
        font-size: 0.7rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s, color 0.15s, border-color 0.15s;
        line-height: 1;
    }
    .dash-page-btn:hover:not(:disabled) {
        background: #0F1F3D;
        color: #fff;
        border-color: #0F1F3D;
    }
    .dash-page-btn.active {
        background: #0F1F3D;
        color: #fff;
        border-color: #0F1F3D;
    }
    .dash-page-btn:disabled {
        opacity: 0.4;
        cursor: not-allowed;
    }

    /* Enterprise Navy Header Styling */
    .navy-card-header {
        background-color: #0F1F3D !important;
        color: #ffffff !important;
    }
    .navy-card-header h3, 
    .navy-card-header h2 {
        color: #ffffff !important;
    }
    .navy-card-header .dashboard-view-all-btn {
        margin-left: auto;
        flex-shrink: 0;
        padding: 0.25rem 0.625rem;
        font-size: 11px;
        font-weight: 600;
        color: #ffffff !important;
        white-space: nowrap;
        border-radius: 9999px;
        background: rgba(255,255,255,0.12);
        transition-property: color, background-color, border-color, text-decoration-color, fill, stroke;
        transition-duration: 0.15s;
        transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
    }
    .navy-card-header .dashboard-view-all-btn:hover {
        color: #ffffff !important;
    }
    .navy-card-header select,
    .navy-card-header select option {
        color: #0f172a !important;
        background-color: #ffffff !important;
    }

    .dashboard-pending-repair-badge {
        background-color: #dbeafe;
        color: #0f1f3d;
        border: 1px solid #bfdbfe;
    }

    .dashboard-pending-maintenance-table thead th {
        background-color: #162d4a !important;
        color: #ffffff !important;
    }

    .dashboard-pending-maintenance-table .maint-icon-btn--view {
        --action-accent: #1e3a5f;
        --action-accent-hover: #0f1f3d;
        --action-tint: #eff6ff;
        --action-tint-hover: #dbeafe;
        --action-border: #bfdbfe;
    }

    .dashboard-stat-card {
        border-left-color: var(--accent) !important;
    }

    .dashboard-stat-card--blue {
        --accent: #3b82f6;
        --accent-dark: #1d4ed8;
        --accent-tint: #dbeafe;
    }

    .dashboard-stat-card--green {
        --accent: #10b981;
        --accent-dark: #047857;
        --accent-tint: #d1fae5;
    }

    .dashboard-stat-card--red {
        --accent: #f43f5e;
        --accent-dark: #be123c;
        --accent-tint: #ffe4e6;
    }

    .dashboard-stat-card--rose {
        --accent: #f43f5e;
        --accent-dark: #be123c;
        --accent-tint: #ffe4e6;
    }

    .dashboard-stat-card--orange {
        --accent: #f59e0b;
        --accent-dark: #b45309;
        --accent-tint: #fef3c7;
    }

    .dashboard-stat-card--teal {
        --accent: #14b8a6;
        --accent-dark: #0f766e;
        --accent-tint: #ccfbf1;
    }

    .dashboard-stat-card--indigo {
        --accent: #4f46e5;
        --accent-dark: #4338ca;
        --accent-tint: #e0e7ff;
    }

    .dashboard-stat-card__title {
        display: block;
        min-width: 0;
        overflow: hidden;
        color: var(--accent-dark);
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .dashboard-stat-card__value {
        color: var(--accent);
    }

    .dashboard-stat-card__icon {
        background-color: var(--accent-tint) !important;
        color: var(--accent) !important;
    }

    .dashboard-admin-stats .dashboard-stat-card,
    .dashboard-staff1-stats .dashboard-stat-card,
    .dashboard-staff2-stats .dashboard-stat-card {
        --accent: #1e3a5f;
        --accent-dark: #0f1f3d;
        --accent-tint: #dbeafe;
    }

    .dashboard-admin-stats .dashboard-stat-card__title {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .dashboard-admin-stats .dashboard-stat-card__value {
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    .dashboard-staff2-stats .dashboard-stat-card__badge {
        background-color: #dbeafe;
        color: #0f1f3d;
    }

    .dashboard-staff2-stats .dashboard-stat-card > div:first-child > span:first-child {
        color: #0f1f3d;
    }

    .dashboard-stat-card--muted {
        --accent: #94a3b8;
        --accent-dark: #64748b;
        --accent-tint: #f1f5f9;
    }

    .dashboard-stat-card--link {
        display: block;
        text-decoration: none;
    }

    .dashboard-stat-card--link:hover {
        transform: translateY(-2px);
    }

    .dashboard-stat-card--link:focus-visible {
        outline: 3px solid var(--accent-tint);
        outline-offset: 2px;
    }

    .maint-table-card {
        background: #ffffff;
        border: 1px solid #000000;
        border-radius: 0.75rem;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0,0,0,0.05);
    }

    .maint-table-card__header {
        background-color: #0F1F3D !important;
        color: #ffffff !important;
        padding: 0.875rem 1.25rem;
    }

    .maint-table-card__header h3 {
        color: #ffffff !important;
        font-size: 0.9375rem;
        font-weight: 700;
        margin: 0;
    }

    /* Tab Button States */
    .dashboard-tab-btn {
        transition: all 0.2s ease-in-out;
        border: 1px solid transparent;
        cursor: pointer;
    }

    .dashboard-tab-btn.active-tab {
        background-color: #0F1F3D !important;
        color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(15, 31, 61, 0.25) !important;
        border-color: #0F1F3D !important;
    }

    .dashboard-tab-btn.active-tab span {
        color: #ffffff !important;
    }

    .dashboard-tab-btn.inactive-tab {
        background-color: #ffffff !important;
        color: #334155 !important;
        border-color: #cbd5e1 !important;
    }

    .dashboard-tab-btn.inactive-tab:hover {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
    }

    /* Tab Count Badges */
    .tab-count-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.125rem 0.5rem;
        font-size: 0.65rem;
        font-weight: 800;
        border-radius: 9999px;
        line-height: 1;
    }
    .tab-count-badge--danger {
        background-color: #ef4444 !important;
        color: #ffffff !important;
    }
    .tab-count-badge--secondary {
        background-color: #64748b !important;
        color: #ffffff !important;
    }
    .tab-count-badge--warning {
        background-color: #d97706 !important;
        color: #ffffff !important;
    }
    .tab-count-badge--success {
        background-color: #10b981 !important;
        color: #ffffff !important;
    }

    @media (max-width: 767px) {
        .dashboard-tab-bar {
            align-items: stretch;
            gap: 0.375rem;
            padding: 0.375rem;
            scroll-snap-type: x proximity;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
        }

        .dashboard-tab-bar::-webkit-scrollbar {
            display: none;
        }

        .dashboard-tab-bar .dashboard-tab-btn {
            flex: 0 0 auto !important;
            width: auto;
            min-width: max-content !important;
            min-height: 44px;
            padding: 0.625rem 0.75rem !important;
            gap: 0.375rem;
            white-space: nowrap;
            scroll-snap-align: start;
        }

        .dashboard-tab-bar .dashboard-tab-btn > span:not(.tab-count-badge) {
            white-space: nowrap;
            overflow-wrap: normal;
            word-break: keep-all;
        }

        .dashboard-tab-panel .maint-table-card__header {
            display: grid !important;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center !important;
            gap: 0.5rem;
            padding: 0.75rem !important;
        }

        .dashboard-tab-panel .maint-table-card__header > div:first-child {
            min-width: 0;
            flex-wrap: wrap;
            gap: 0.35rem !important;
        }

        .dashboard-tab-panel .maint-table-card__header h3 {
            font-size: 0.875rem;
            line-height: 1.3;
        }

        .dashboard-tab-panel .maint-table-card__header span,
        .dashboard-tab-panel .dashboard-view-all-btn {
            white-space: nowrap;
        }

        .dashboard-tab-panel .dashboard-view-all-btn {
            padding: 0.4rem 0.625rem;
            font-size: 0.6875rem;
        }

        .dashboard-expiring-documents-scroll {
            overflow-x: auto;
        }

        .dashboard-expiring-documents-table {
            min-width: 22rem;
        }
    }
</style>

{{-- Top Bar Header: Navy (#0F1F3D / #1E3A5F) background --}}
<div class="mb-6 rounded-xl p-6 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-4 navy-card-header" style="background: linear-gradient(135deg, #0F1F3D 0%, #1E3A5F 100%) !important;">
    <div>
        <h2 class="text-2xl font-bold text-white tracking-tight">Dashboard Overview</h2>
        <p class="text-xs text-slate-300 mt-1">Enterprise Fleet Overview &amp; System Status</p>
    </div>
    
    <div class="flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-2 text-white text-xs font-semibold bg-white/15 px-3 py-2 rounded-lg backdrop-blur-sm border border-white/20 shadow-sm">
            <svg class="w-4 h-4 text-sky-300 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <span class="text-slate-100">{{ now()->format('l, F j, Y') }}</span>
        </div>

    </div>
</div>

{{-- =========================================================
     ADMIN DASHBOARD - Enterprise Fleet Overview
     ========================================================= --}}
@if(auth()->user()->hasRole('admin'))

    {{-- Key Metrics Row --}}
    <div class="mb-8">
        <div class="dashboard-admin-stats grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            {{-- Total Fleet Card (Blue border & Car icon) --}}
            <div class="dashboard-stat-card dashboard-stat-card--blue bg-white border border-slate-200 border-l-4 rounded-lg p-4 shadow-sm hover:shadow transition-all">
                <span class="dashboard-stat-card__title text-xs" title="Total fleet">Total fleet</span>
                <div class="mt-3 flex items-center justify-between">
                <span class="dashboard-stat-card__value text-2xl tracking-tight">{{ $totalVehicles }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
                            <circle cx="7" cy="17" r="2"/>
                            <path d="M9 17h6"/>
                            <circle cx="17" cy="17" r="2"/>
                        </svg>
                    </span>
                </div>
            </div>

            {{-- Serviceable Card (Green border & CircleCheck icon) --}}
            <div class="dashboard-stat-card dashboard-stat-card--green bg-white border border-slate-200 border-l-4 rounded-lg p-4 shadow-sm hover:shadow transition-all">
                <span class="dashboard-stat-card__title text-xs" title="Serviceable">Serviceable</span>
                <div class="mt-3 flex items-center justify-between">
                <span class="dashboard-stat-card__value text-2xl tracking-tight">{{ $serviceableVehicles }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>
                    </span>
                </div>
            </div>

            {{-- Unserviceable vehicles --}}
            <div class="dashboard-stat-card dashboard-stat-card--red bg-white border border-slate-200 border-l-4 rounded-lg p-4 shadow-sm hover:shadow transition-all">
                <span class="dashboard-stat-card__title text-xs" title="Unserviceable vehicles">Unserviceable</span>
                <div class="mt-3 flex items-center justify-between">
                    <span class="dashboard-stat-card__value text-2xl tracking-tight">{{ $unserviceableVehicles }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/>
                            <line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    </span>
                </div>
            </div>

            {{-- Paid Maintenance Cost Card --}}
            <div class="dashboard-stat-card dashboard-stat-card--red bg-white border border-slate-200 border-l-4 rounded-lg p-4 shadow-sm hover:shadow transition-all">
                <span class="dashboard-stat-card__title text-xs" title="Total paid maintenance cost">Maint. cost</span>
                <div class="mt-3 flex items-center justify-between">
                <span class="dashboard-stat-card__value text-xl tracking-tight">₱{{ number_format($paidMaintenanceTotal, 2) }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <x-icon name="maintenance" size="stat" stroke-linecap="round" stroke-linejoin="round" />
                    </span>
                </div>
            </div>

            {{-- Fuel Cost Card (Teal border & Fuel pump icon) --}}
            <div class="dashboard-stat-card dashboard-stat-card--teal bg-white border border-slate-200 border-l-4 rounded-lg p-4 shadow-sm hover:shadow transition-all">
                <span class="dashboard-stat-card__title text-xs" title="Fuel cost">Fuel cost</span>
                <div class="mt-3 flex items-center justify-between">
                <span class="dashboard-stat-card__value text-xl tracking-tight">&#8369;{{ number_format($totalFuelExpenses, 2) }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="3" y1="22" x2="15" y2="22"/>
                            <path d="M4 9h8"/>
                            <path d="M14 22V4a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v18"/>
                            <path d="M14 13h2a2 2 0 0 1 2 2v2a2 2 0 0 0 2 2h0a2 2 0 0 0 2-2V9.83a2 2 0 0 0-.59-1.42L18 5"/>
                        </svg>
                    </span>
                </div>
            </div>

            {{-- Total Expense Card (Indigo border & Wallet icon) --}}
            <div class="dashboard-stat-card dashboard-stat-card--indigo bg-white border border-slate-200 border-l-4 rounded-lg p-4 shadow-sm hover:shadow transition-all">
                <span class="dashboard-stat-card__title text-xs" title="Total expense">Total expense</span>
                <div class="mt-3 flex items-center justify-between">
                <span class="dashboard-stat-card__value text-xl tracking-tight">&#8369;{{ number_format($totalExpenses, 2) }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3v4a1 1 0 0 1-1 1H5a2 2 0 0 1-2-2V7"/>
                            <path d="M16 14h.01"/>
                        </svg>
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Monthly activity and expense comparison --}}
    <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,1.15fr)_minmax(0,0.85fr)] gap-6 mb-8 items-stretch">
        <div class="min-w-0">
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden h-full flex flex-col">
                <div class="px-5 py-4 flex items-center justify-between navy-card-header">
                    <div>
                        <h3 class="text-sm font-bold text-white">Monthly Fleet Expenses & Activity Trends</h3>
                        <p class="text-xs text-slate-300">Consolidated operational metrics across fuel, maintenance, and compliance.</p>
                    </div>
                </div>
                <div class="p-5 flex-1 flex items-center">
                    <div class="w-full" style="height: 260px;">
                        <canvas id="activityChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        {{-- Vehicle and fuel expense bar chart --}}
        <div class="min-w-0">
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden h-full flex flex-col justify-between">
                <div class="px-5 py-4 flex items-center justify-between navy-card-header">
                    <div>
                        <h3 class="text-sm font-bold text-white">Maintenance &amp; Fuel Expense Comparison</h3>
                        <p class="text-xs text-slate-300">Operational spending by category.</p>
                    </div>
                </div>
                <div class="p-4 flex-1 flex items-center">
                    <div class="relative w-full" style="height: 260px;">
                        <canvas id="staffExpenseChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Row 2: Expiring Vehicle Documents (2 cols) + Recent Activity Feed (1 col) --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8 items-stretch">
        {{-- Expiring Vehicle Documents Panel (2 cols) --}}
        <div class="lg:col-span-2">
            <div class="bg-white border border-black rounded-xl shadow-sm overflow-hidden h-full">
                <div class="px-5 py-4 flex items-center justify-between navy-card-header">
                    <h3 class="text-sm font-bold text-white">Expiring Vehicle Documents</h3>
                    <a href="{{ route('vehicle-documents.index') }}" class="dashboard-view-all-btn">View All Documents &rarr;</a>
                </div>

                <div class="p-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    {{-- Expiring Registrations --}}
                    <div class="border border-black rounded-lg overflow-hidden bg-white shadow-2xs">
                        <div class="px-4 py-2.5 flex justify-between items-center navy-card-header">
                            <span class="text-xs font-bold text-white">Expiring Registrations</span>
                            <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-blue-100 text-blue-950 border border-blue-200">{{ $expiringRegistrations->count() }}</span>
                        </div>
                        @if($expiredRegistrationsCount > 0)
                            <a href="{{ route('vehicles.index', ['document_status' => 'expired_registration', 'sort' => 'registration']) }}"
                               class="dashboard-expired-notice"
                               title="View expired registrations">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 3.7 2.4 17.3A2 2 0 0 0 4.1 20h15.8a2 2 0 0 0 1.7-2.7L13.7 3.7a2 2 0 0 0-3.4 0Z"/><path stroke-linecap="round" d="M12 9v4m0 3h.01"/></svg>
                                <span class="dashboard-expired-notice__full">Expired Registration: <strong>{{ $expiredRegistrationsCount }}</strong></span>
                                <span class="dashboard-expired-notice__short">Expired: <strong>{{ $expiredRegistrationsCount }}</strong></span>
                            </a>
                        @else
                            <div class="dashboard-expired-clear">No expired registrations</div>
                        @endif
                        <div class="divide-y divide-slate-100 dash-scroll-panel dash-six-row-panel">
                            @forelse($expiringRegistrations as $reg)
                                @php $daysLeft = \Carbon\Carbon::now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($reg->expiry_date)->startOfDay(), false); @endphp
                                <div class="p-3 flex items-center justify-between hover:bg-slate-50 transition-colors">
                                    <div>
                                        <p class="text-xs font-semibold text-slate-900 truncate max-w-[140px]">{{ $reg->vehicle->vehicle_display_identifier ?? 'N/A' }}</p>
                                        <p class="text-[11px] text-slate-500">Exp: {{ \Carbon\Carbon::parse($reg->expiry_date)->format('M d, Y') }}</p>
                                    </div>
                                    <div class="text-right">
                                        @if($daysLeft > 0)
                                            <span class="px-2 py-0.5 text-[10px] font-semibold bg-blue-50 text-blue-800 rounded border border-blue-200">{{ (int)$daysLeft }}d left</span>
                                        @elseif($daysLeft == 0)
                                            <span class="px-2 py-0.5 text-[10px] font-semibold bg-blue-100 text-blue-900 rounded border border-blue-300">Due today</span>
                                        @else
                                            <span class="px-2 py-0.5 text-[10px] font-semibold bg-blue-200 text-blue-950 rounded border border-blue-300">{{ abs((int)$daysLeft) }}d overdue</span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center">
                                    <svg class="w-10 h-10 text-emerald-500 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <p class="text-xs text-slate-600 font-medium">All vehicle registrations are up to date.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- Expiring Insurances --}}
                    <div class="border border-black rounded-lg overflow-hidden bg-white shadow-2xs">
                        <div class="px-4 py-2.5 flex justify-between items-center navy-card-header">
                            <span class="text-xs font-bold text-white">Expiring Insurances</span>
                            <span class="px-2 py-0.5 text-[10px] font-bold rounded bg-blue-100 text-blue-950 border border-blue-200">{{ $expiringInsurances->count() }}</span>
                        </div>
                        @if($expiredInsurancesCount > 0)
                            <a href="{{ route('vehicles.index', ['document_status' => 'expired_insurance', 'sort' => 'insurance']) }}"
                               class="dashboard-expired-notice"
                               title="View expired insurances">
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 3.7 2.4 17.3A2 2 0 0 0 4.1 20h15.8a2 2 0 0 0 1.7-2.7L13.7 3.7a2 2 0 0 0-3.4 0Z"/><path stroke-linecap="round" d="M12 9v4m0 3h.01"/></svg>
                                <span class="dashboard-expired-notice__full">Expired Insurance: <strong>{{ $expiredInsurancesCount }}</strong></span>
                                <span class="dashboard-expired-notice__short">Expired: <strong>{{ $expiredInsurancesCount }}</strong></span>
                            </a>
                        @else
                            <div class="dashboard-expired-clear">No expired insurances</div>
                        @endif
                        <div class="divide-y divide-slate-100 dash-scroll-panel dash-six-row-panel">
                            @forelse($expiringInsurances as $ins)
                                @php $daysLeft = \Carbon\Carbon::now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($ins->expiry_date)->startOfDay(), false); @endphp
                                <div class="p-3 flex items-center justify-between hover:bg-slate-50 transition-colors">
                                    <div>
                                        <p class="text-xs font-semibold text-slate-900 truncate max-w-[140px]">{{ $ins->vehicle->vehicle_display_identifier ?? 'N/A' }}</p>
                                        <p class="text-[11px] text-slate-500">Exp: {{ \Carbon\Carbon::parse($ins->expiry_date)->format('M d, Y') }}</p>
                                    </div>
                                    <div class="text-right">
                                        @if($daysLeft > 0)
                                            <span class="px-2 py-0.5 text-[10px] font-semibold bg-blue-50 text-blue-800 rounded border border-blue-200">{{ (int)$daysLeft }}d left</span>
                                        @elseif($daysLeft == 0)
                                            <span class="px-2 py-0.5 text-[10px] font-semibold bg-blue-100 text-blue-900 rounded border border-blue-300">Due today</span>
                                        @else
                                            <span class="px-2 py-0.5 text-[10px] font-semibold bg-blue-200 text-blue-950 rounded border border-blue-300">{{ abs((int)$daysLeft) }}d overdue</span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="p-6 text-center">
                                    <svg class="w-10 h-10 text-emerald-500 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    <p class="text-xs text-slate-600 font-medium">All insurance policies are up to date.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Recent Activity Feed (1 col) --}}
        <div class="lg:col-span-1">
            <div class="bg-white border border-black rounded-xl shadow-sm overflow-hidden h-full flex flex-col">
                <div class="px-5 py-4 flex items-center justify-between navy-card-header">
                    <h3 class="text-sm font-bold text-white">Recent Activity Feed</h3>
                    <a href="{{ route('activity-logs.index') }}" class="dashboard-view-all-btn">View All Activity &rarr;</a>
                </div>
                <div class="p-4 space-y-3 max-h-[360px] overflow-y-auto flex-1">
                    @forelse($recentActivityFeed as $activity)
                        <div class="p-3 bg-white border border-blue-100 rounded-lg shadow-2xs flex items-start space-x-3">
                            <div class="inline-flex items-center justify-center w-9 h-9 rounded-xl flex-shrink-0 mt-0.5 {{ ($activity['type'] ?? '') === 'fuel' ? 'bg-emerald-100 text-emerald-600' : 'bg-amber-100 text-amber-600' }}">
                                @if(($activity['type'] ?? '') === 'fuel')
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 22V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v17M15 11a2 2 0 0 1 2-2h1a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-1M3 22h10M7 9h2"/></svg>
                                @else
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                                @endif
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <p class="text-xs font-bold text-slate-900 truncate">{{ $activity['title'] }}</p>
                                    <span class="px-1.5 py-0.5 text-[9px] font-bold rounded uppercase bg-slate-100 text-slate-700">{{ $activity['badge'] }}</span>
                                </div>
                                <p class="text-[11px] text-slate-600 mt-0.5">{{ $activity['subtitle'] }}</p>
                                <p class="text-[10px] text-slate-400 mt-1">{{ \Carbon\Carbon::parse($activity['timestamp'])->diffForHumans() }}</p>
                            </div>
                        </div>
                    @empty
                        <div class="py-12 text-center text-slate-400 bg-white border border-blue-100 rounded-lg p-6">
                            <svg class="w-10 h-10 mx-auto mb-2 text-blue-400 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <p class="text-xs font-medium text-slate-500">No recent activity logged yet.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Dynamic Tabbed Section for Fleet Tables --}}
    <div class="mb-8">
        {{-- Segmented Tab Bar --}}
        <div class="dashboard-tab-bar mb-4 bg-slate-200/80 p-1.5 rounded-xl flex items-center gap-2 overflow-x-auto border border-slate-300/60 shadow-inner">
            <button type="button" 
                    onclick="switchDashboardTab('fuel-slips')" 
                    id="tab-btn-fuel-slips" 
                    class="dashboard-tab-btn active-tab flex-1 min-w-[140px] py-2.5 px-4 rounded-lg text-xs font-bold flex items-center justify-center gap-2">
                <svg class="w-4 h-4 text-cyan-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>Fuel Slips</span>
                <span class="tab-count-badge tab-count-badge--danger shadow-2xs">{{ $pendingFuelSlips->count() }}</span>
            </button>
            <button type="button" 
                    onclick="switchDashboardTab('fuel-records')" 
                    id="tab-btn-fuel-records" 
                    class="dashboard-tab-btn inactive-tab flex-1 min-w-[140px] py-2.5 px-4 rounded-lg text-xs font-semibold flex items-center justify-center gap-2">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M3 22V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v17M15 11a2 2 0 0 1 2-2h1a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-1M3 22h10M7 9h2"/></svg>
                <span>Fuel Records</span>
                <span class="tab-count-badge tab-count-badge--secondary border border-slate-300">{{ $recentFuelRecords->count() }}</span>
            </button>
            <button type="button" 
                    onclick="switchDashboardTab('maintenance')" 
                    id="tab-btn-maintenance" 
                    class="dashboard-tab-btn inactive-tab flex-1 min-w-[140px] py-2.5 px-4 rounded-lg text-xs font-semibold flex items-center justify-center gap-2">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                <span>Maintenance</span>
                <span class="tab-count-badge tab-count-badge--warning">{{ $pendingMaintenances->count() }}</span>
            </button>
            <button type="button" 
                    onclick="switchDashboardTab('fleet-status')" 
                    id="tab-btn-fleet-status" 
                    class="dashboard-tab-btn inactive-tab flex-1 min-w-[140px] py-2.5 px-4 rounded-lg text-xs font-semibold flex items-center justify-center gap-2">
                <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/></svg>
                <span>Fleet Status</span>
                <span class="tab-count-badge tab-count-badge--success">{{ $vehicles->count() }}</span>
            </button>
        </div>

        {{-- Tab 1: Pending Fuel Withdrawal Slips --}}
        <div id="tab-panel-fuel-slips" class="dashboard-tab-panel">
            <div class="maint-table-card maint-table-card--fluid">
                <div class="maint-table-card__header flex justify-between items-center navy-card-header">
                    <div class="flex items-center space-x-2">
                        <h3 class="text-white font-bold">Pending Fuel Withdrawal Slips</h3>
                        <span class="px-2.5 py-0.5 text-[11px] font-semibold text-white rounded-full" style="background-color: #f43f5e !important; color: #ffffff !important;">{{ $pendingFuelSlips->count() }} Pending</span>
                    </div>
                    <a href="{{ route('fuel.withdrawal-slip.index') }}" class="dashboard-view-all-btn">View All Slips &rarr;</a>
                </div>
                <div class="overflow-x-auto w-full maint-table-card__scroll">
                    <table data-auto-refresh-table class="maint-dashboard-table dashboard-scroll-table w-full table-fixed divide-y divide-gray-200" data-sticky-table="off">
                        <colgroup>
                            <col style="width: 16%;">
                            <col style="width: 32%;">
                            <col style="width: 18%;">
                            <col style="width: 14%;">
                            <col style="width: 12%;">
                            <col style="width: 8%;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-800">Slip #</th>
                                <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-800">Driver / Charged To</th>
                                <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-800">Plate Number</th>
                                <th scope="col" class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-800">Quantity</th>
                                <th scope="col" class="px-5 py-3 text-center text-xs font-bold uppercase tracking-wider text-slate-800">Date</th>
                                <th scope="col" class="px-5 py-3 text-center text-xs font-bold uppercase tracking-wider text-slate-800">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-fuel-slips" data-paginated="true" class="bg-white divide-y divide-gray-200">
                            @foreach($pendingFuelSlips as $slip)
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-5 py-3.5 whitespace-nowrap text-xs font-bold text-slate-900">
                                        {{ $slip->slip_number ?? ('SLIP-'.$slip->fuel_withdrawal_slip_id) }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-700">
                                        {{ $slip->driver_name ?: ($slip->charged_to ?: 'N/A') }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-900 font-semibold">
                                        {{ $slip->plate_number ?: 'N/A' }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-xs text-right font-bold text-black">
                                        {{ number_format($slip->quantity, 2) }} {{ $slip->unit ?: 'L' }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-xs text-center text-slate-500">
                                        {{ $slip->date ? \Carbon\Carbon::parse($slip->date)->format('M d, Y') : $slip->created_at->format('M d, Y') }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-center text-xs">
                                        <div class="flex justify-center items-center">
                                            <a href="{{ route('fuel.withdrawal-slip.review', $slip) }}" class="maint-icon-btn maint-icon-btn--view" title="Review & Approve" aria-label="Review slip">
                                                @include('partials.action-icons', ['name' => 'view'])
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            @if($pendingFuelSlips->isEmpty())
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center bg-white">
                                        <svg class="w-10 h-10 text-slate-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                        <p class="text-xs font-semibold text-slate-500">No pending fuel withdrawal slips yet.</p>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                <div class="dash-pagination" data-for="tbody-fuel-slips"></div>
            </div>
        </div>

        {{-- Tab 2: Recent Fuel Records --}}
        <div id="tab-panel-fuel-records" class="dashboard-tab-panel hidden">
            <div class="maint-table-card maint-table-card--fluid">
                <div class="maint-table-card__header flex justify-between items-center navy-card-header">
                    <div class="flex items-center space-x-2">
                        <h3 class="text-white font-bold">Recent Fuel Records</h3>
                        <span class="px-2.5 py-0.5 text-[11px] font-semibold text-white rounded-full" style="background-color: #3b82f6 !important; color: #ffffff !important;">{{ $recentFuelRecords->count() }} Logged</span>
                    </div>
                    <a href="{{ route('fuel.records.index') }}" class="dashboard-view-all-btn">View All Fuel Records &rarr;</a>
                </div>
                <div class="overflow-x-auto w-full maint-table-card__scroll">
                    <table data-auto-refresh-table class="maint-dashboard-table dashboard-scroll-table w-full table-fixed divide-y divide-gray-200" data-sticky-table="off">
                        <colgroup>
                            <col style="width: 14%;">
                            <col style="width: 26%;">
                            <col style="width: 22%;">
                            <col style="width: 12%;">
                            <col style="width: 14%;">
                            <col style="width: 12%;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-800">Date</th>
                                <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-800">Vehicle / Asset</th>
                                <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-800">Recorded By</th>
                                <th scope="col" class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-800">Liters</th>
                                <th scope="col" class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-800">Expense Amount</th>
                                <th scope="col" class="px-5 py-3 text-center text-xs font-bold uppercase tracking-wider text-slate-800">Status</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-fuel-records" data-paginated="true" class="bg-white divide-y divide-gray-200">
                            @foreach($recentFuelRecords as $fuelRec)
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-700 font-medium">
                                        {{ $fuelRec->transaction_date ? \Carbon\Carbon::parse($fuelRec->transaction_date)->format('M d, Y') : $fuelRec->created_at->format('M d, Y') }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-xs font-bold text-slate-900">
                                        {{ $fuelRec->vehicle->vehicle_display_identifier ?? 'N/A' }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                        {{ $fuelRec->user->name ?? 'N/A' }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-xs text-right font-bold text-black">
                                        {{ number_format($fuelRec->liters, 2) }} L
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-xs text-right font-bold text-slate-900">
                                        &#8369;{{ number_format($fuelRec->expense_amount, 2) }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-center text-xs">
                                        @if($fuelRec->approval_status === 'approved')
                                            <span class="px-2.5 py-0.5 text-[10px] font-bold rounded-full bg-emerald-100 text-emerald-800">Approved</span>
                                        @elseif($fuelRec->approval_status === 'pending')
                                            <span class="px-2.5 py-0.5 text-[10px] font-bold rounded-full bg-amber-100 text-amber-800">Pending</span>
                                        @else
                                            <span class="px-2.5 py-0.5 text-[10px] font-bold rounded-full bg-rose-100 text-rose-800">{{ ucfirst($fuelRec->approval_status ?? 'Draft') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            @if($recentFuelRecords->isEmpty())
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center bg-white">
                                        <svg class="w-10 h-10 text-slate-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 22V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v17M15 11a2 2 0 0 1 2-2h1a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-1M3 22h10M7 9h2"/></svg>
                                        <p class="text-xs font-semibold text-slate-500">No fuel records logged yet.</p>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                <div class="dash-pagination" data-for="tbody-fuel-records"></div>
            </div>
        </div>

        {{-- Tab 3: Pending Maintenance --}}
        <div id="tab-panel-maintenance" class="dashboard-tab-panel hidden">
            <div class="maint-table-card maint-table-card--fluid">
                <div class="maint-table-card__header flex justify-between items-center navy-card-header">
                    <div class="flex items-center space-x-2">
                        <h3 class="text-white font-bold">Pending Maintenance</h3>
                        <span class="px-2.5 py-0.5 text-[11px] font-semibold text-white rounded-full" style="background-color: #f59e0b !important; color: #ffffff !important;">{{ $pendingMaintenances->count() }} For Repair</span>
                    </div>
                    <a href="{{ route('maintenance.index') }}" class="dashboard-view-all-btn">View All Maintenance &rarr;</a>
                </div>
                <div class="overflow-x-auto w-full maint-table-card__scroll">
                    <table data-auto-refresh-table class="maint-dashboard-table dashboard-scroll-table w-full table-fixed divide-y divide-gray-200" data-sticky-table="off">
                        <colgroup>
                            <col style="width: 25%;">
                            <col style="width: 53%;">
                            <col style="width: 12%;">
                            <col style="width: 10%;">
                        </colgroup>
                        <thead>
                            <tr>
                                <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-800">Vehicle</th>
                                <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-800">Details</th>
                                <th scope="col" class="px-5 py-3 text-center text-xs font-bold uppercase tracking-wider text-slate-800">Status</th>
                                <th scope="col" class="px-5 py-3 text-center text-xs font-bold uppercase tracking-wider text-slate-800">Action</th>
                            </tr>
                        </thead>
                        <tbody id="tbody-admin-maintenance" data-paginated="true" class="bg-white divide-y divide-gray-200">
                            @foreach($pendingMaintenances as $maintenance)
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <div class="text-xs font-bold text-slate-900">{{ $maintenance->vehicle->vehicle_display_identifier ?? 'N/A' }}</div>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="text-xs text-slate-700 line-clamp-2" title="{{ $maintenance->description }}">{{ $maintenance->description }}</div>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-center">
                                        <span class="px-2.5 py-0.5 text-[10px] font-bold rounded-full bg-amber-100 text-amber-800">For Repair</span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-center text-xs">
                                        <div class="flex justify-center items-center">
                                            <a href="{{ route('maintenance.index') }}" class="maint-icon-btn maint-icon-btn--view" title="View maintenance" aria-label="View maintenance">
                                                @include('partials.action-icons', ['name' => 'view'])
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            @if($pendingMaintenances->isEmpty())
                                <tr>
                                    <td colspan="4" class="px-6 py-12 text-center bg-white">
                                        <svg class="w-10 h-10 text-slate-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                                        <p class="text-xs font-semibold text-slate-500">No pending maintenance requests yet.</p>
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                <div class="dash-pagination" data-for="tbody-admin-maintenance"></div>
            </div>
        </div>

        {{-- Tab 4: Comprehensive Fleet Status --}}
        <div id="tab-panel-fleet-status" class="dashboard-tab-panel dashboard-fleet-blue hidden">
            <div class="maint-table-card maint-table-card--fluid">
                <div class="maint-table-card__header flex justify-between items-center navy-card-header">
                    <div class="flex items-center space-x-2">
                        <h3 class="text-white font-bold">Comprehensive Fleet Status</h3>
                        <span class="px-2.5 py-0.5 text-[11px] font-semibold text-white rounded-full" style="background-color: #10b981 !important; color: #ffffff !important;">{{ $vehicles->count() }} Active</span>
                    </div>
                    <a href="{{ route('vehicles.index') }}" class="dashboard-view-all-btn">View All Vehicles &rarr;</a>
                </div>
                @include('dashboard._fleet_table', ['vehicles' => $vehicles, 'scrollRows' => true])
            </div>
        </div>
    </div>

    {{-- JavaScript tab switcher --}}
    <script>
        function alignDashboardTableHeaders() {
            document.querySelectorAll('.dashboard-scroll-table').forEach(table => {
                const body = table.tBodies[0];
                if (body && body.offsetWidth) {
                    table.style.setProperty('--dashboard-scrollbar-width', `${body.offsetWidth - body.clientWidth}px`);
                }
            });
        }

        alignDashboardTableHeaders();
        window.addEventListener('resize', alignDashboardTableHeaders);

        function switchDashboardTab(tabId) {
            document.querySelectorAll('.dashboard-tab-panel').forEach(panel => {
                panel.classList.add('hidden');
            });
            
            document.querySelectorAll('.dashboard-tab-btn').forEach(btn => {
                btn.classList.remove('active-tab');
                btn.classList.add('inactive-tab');
                const svg = btn.querySelector('svg');
                if (svg) {
                    svg.classList.remove('text-cyan-300');
                    svg.classList.add('text-slate-500');
                }
            });

            const targetPanel = document.getElementById('tab-panel-' + tabId);
            if (targetPanel) {
                targetPanel.classList.remove('hidden');
                alignDashboardTableHeaders();
            }

            const activeBtn = document.getElementById('tab-btn-' + tabId);
            if (activeBtn) {
                activeBtn.classList.remove('inactive-tab');
                activeBtn.classList.add('active-tab');
                const activeSvg = activeBtn.querySelector('svg');
                if (activeSvg) {
                    activeSvg.classList.remove('text-slate-500');
                    activeSvg.classList.add('text-cyan-300');
                }
            }
        }
    </script>

{{-- =========================================================
     MAINTENANCE STAFF (staff2) - maintenance only
     ========================================================= --}}
@elseif(auth()->user()->hasRole('staff2'))

    {{-- Key Metrics: 4 Stat Cards --}}
    <div class="mb-8">
        <div class="dashboard-staff2-stats grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            {{-- Total Vehicles --}}
            <div class="dashboard-stat-card dashboard-stat-card--blue bg-white border border-slate-200 border-l-4 rounded-lg p-4 shadow-sm hover:shadow transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Fleet</span>
                    <span class="dashboard-stat-card__badge px-2 py-0.5 text-[10px] font-semibold rounded">Active</span>
                </div>
                <div class="mt-3 flex items-center justify-between">
                    <span class="dashboard-stat-card__value text-2xl font-bold tracking-tight">{{ $totalVehicles }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
                            <circle cx="7" cy="17" r="2"/>
                            <path d="M9 17h6"/>
                            <circle cx="17" cy="17" r="2"/>
                        </svg>
                    </span>
                </div>
            </div>
            {{-- Serviceable --}}
            <div class="dashboard-stat-card dashboard-stat-card--green bg-white border border-slate-200 border-l-4 rounded-lg p-4 shadow-sm hover:shadow transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Serviceable</span>
                    <span class="dashboard-stat-card__badge px-2 py-0.5 text-[10px] font-semibold rounded">Ready</span>
                </div>
                <div class="mt-3 flex items-center justify-between">
                    <span class="dashboard-stat-card__value text-2xl font-bold tracking-tight">{{ $serviceableVehicles }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>
                        </svg>
                    </span>
                </div>
            </div>
            {{-- Paid Maintenance Cost --}}
            <div class="dashboard-stat-card dashboard-stat-card--red bg-white border border-slate-200 border-l-4 rounded-lg p-4 shadow-sm hover:shadow transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Cost</span>
                    <span class="dashboard-stat-card__badge px-2 py-0.5 text-[10px] font-semibold rounded">Paid Records</span>
                </div>
                <div class="mt-3 flex items-center justify-between">
                    <span class="dashboard-stat-card__value text-xl font-bold tracking-tight">₱{{ number_format($paidMaintenanceTotal, 2) }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <span class="text-xl font-bold" aria-hidden="true">₱</span>
                    </span>
                </div>
            </div>
            {{-- Pending Maintenance --}}
            <div class="dashboard-stat-card dashboard-stat-card--orange bg-white border border-slate-200 border-l-4 rounded-lg p-4 shadow-sm hover:shadow transition-all">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Pending Maint.</span>
                    <span class="dashboard-stat-card__badge px-2 py-0.5 text-[10px] font-semibold rounded">{{ $pendingMaintenances->count() }} Due</span>
                </div>
                <div class="mt-3 flex items-center justify-between">
                    <span class="dashboard-stat-card__value text-2xl font-bold tracking-tight">{{ $pendingMaintenances->count() }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
                        </svg>
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Pending Maintenance Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden mb-8">
        <div class="px-5 py-4 flex items-center justify-between navy-card-header">
            <div class="flex items-center gap-2.5">
                <h3 class="text-sm font-bold text-white">Pending Maintenance</h3>
                <span class="dashboard-pending-repair-badge px-2.5 py-0.5 text-[11px] font-semibold rounded-full">{{ $pendingMaintenances->count() }} For Repair</span>
            </div>
            <a href="{{ route('maintenance.index') }}" class="dashboard-view-all-btn">View All &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table data-auto-refresh-table class="dashboard-pending-maintenance-table w-full text-sm">
                <colgroup>
                    <col style="width:30%">
                    <col style="width:45%">
                    <col style="width:15%">
                    <col style="width:10%">
                </colgroup>
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Vehicle</th>
                        <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Description</th>
                        <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Status</th>
                        <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">Action</th>
                    </tr>
                </thead>
                <tbody id="tbody-staff2-maintenance" data-paginated="true" class="divide-y divide-slate-100">
                    @forelse($pendingMaintenances as $maintenance)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $maintenance->vehicle->vehicle_display_identifier ?? 'N/A' }}</td>
                            <td class="px-5 py-3.5 text-slate-600 max-w-xs truncate" title="{{ $maintenance->description }}">{{ $maintenance->description }}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2.5 py-0.5 text-[11px] font-semibold rounded-full bg-amber-100 text-amber-800 border border-amber-200">For Repair</span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('maintenance.index') }}" class="maint-icon-btn maint-icon-btn--view" title="View" aria-label="View maintenance"><x-icon name="view" /></a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center">
                                <svg class="w-8 h-8 text-slate-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                                <p class="text-sm text-slate-500">No pending maintenance yet</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="dash-pagination" data-for="tbody-staff2-maintenance"></div>
    </div>

{{-- =========================================================
     REGISTRATION STAFF (staff1) - registration and insurance only
     ========================================================= --}}
@elseif(auth()->user()->hasRole('staff1'))

    {{-- Fleet condition and document deadlines --}}
    <div class="mb-8">
        <div class="dashboard-staff1-stats grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            {{-- Fleet condition row --}}
            <div class="dashboard-stat-card dashboard-stat-card--blue bg-white border border-slate-200 border-l-4 rounded-lg px-4 py-3 shadow-sm hover:shadow transition-all">
                <span class="dashboard-stat-card__title text-xs font-bold uppercase tracking-wider" title="Total Fleet">Total Fleet</span>
                <div class="mt-2 flex items-center justify-between">
                    <span class="dashboard-stat-card__value text-2xl font-bold tracking-tight">{{ $totalVehicles }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
                            <circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>
                        </svg>
                    </span>
                </div>
                <p class="text-[10px] text-slate-400 mt-1">All registered vehicles</p>
            </div>

            <div class="dashboard-stat-card dashboard-stat-card--green bg-white border border-slate-200 border-l-4 rounded-lg px-4 py-3 shadow-sm hover:shadow transition-all">
                <span class="dashboard-stat-card__title text-xs font-bold uppercase tracking-wider" title="Serviceable">Serviceable</span>
                <div class="mt-2 flex items-center justify-between">
                    <span class="dashboard-stat-card__value text-2xl font-bold tracking-tight">{{ $serviceableVehicles }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>
                        </svg>
                    </span>
                </div>
                <p class="text-[10px] text-slate-400 mt-1">Ready for use</p>
            </div>

            <a href="{{ route('vehicles.archived') }}"
               class="dashboard-stat-card dashboard-stat-card--red dashboard-stat-card--link {{ $unserviceableVehicles === 0 ? 'dashboard-stat-card--muted' : '' }} bg-white border border-slate-200 border-l-4 rounded-lg px-4 py-3 shadow-sm hover:shadow-md transition-all"
               aria-label="View unserviceable vehicles">
                <span class="dashboard-stat-card__title text-xs font-bold uppercase tracking-wider" title="Unserviceable">Unserviceable</span>
                <div class="mt-2 flex items-center justify-between">
                    <span class="dashboard-stat-card__value text-2xl font-bold tracking-tight">{{ $unserviceableVehicles }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/>
                            <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    </span>
                </div>
                <p class="text-[10px] text-slate-400 mt-1">{{ $unserviceableVehicles === 0 ? 'All vehicles operational' : 'Out of service' }}</p>
            </a>

            {{-- Document deadline row --}}
            <div class="dashboard-stat-card dashboard-stat-card--rose bg-white border border-slate-200 border-l-4 rounded-lg px-4 py-3 shadow-sm hover:shadow transition-all">
                <span class="dashboard-stat-card__title text-[10px] font-bold uppercase tracking-wider" title="Expiring Registration">Expiring Registration</span>
                <div class="mt-2 flex items-center justify-between">
                    <span class="dashboard-stat-card__value text-xl font-bold tracking-tight">{{ $expiringRegistrations->count() }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
                            <line x1="10" y1="14" x2="14" y2="18"/><line x1="14" y1="14" x2="10" y2="18"/>
                        </svg>
                    </span>
                </div>
                <p class="text-[10px] text-slate-400 mt-1">Within next 30 days</p>
            </div>

            <div class="dashboard-stat-card dashboard-stat-card--orange bg-white border border-slate-200 border-l-4 rounded-lg px-4 py-3 shadow-sm hover:shadow transition-all">
                <span class="dashboard-stat-card__title text-[10px] font-bold uppercase tracking-wider" title="Expiring Insurance">Expiring Insurance</span>
                <div class="mt-2 flex items-center justify-between">
                    <span class="dashboard-stat-card__value text-xl font-bold tracking-tight">{{ $expiringInsurances->count() }}</span>
                    <span class="dashboard-stat-card__icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            <line x1="12" y1="8" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                        </svg>
                    </span>
                </div>
                <p class="text-[10px] text-slate-400 mt-1">Within next 30 days</p>
            </div>
        </div>

    </div>

    {{-- Compliance Documents — 2 col grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        {{-- Expiring Registrations Panel --}}
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 flex items-center justify-between navy-card-header">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-white">Expiring Registrations</h3>
                    <span class="px-2.5 py-0.5 text-[11px] font-semibold {{ $expiringRegistrations->count() > 0 ? 'bg-rose-500 text-white' : 'bg-slate-600 text-white' }} rounded-full">{{ $expiringRegistrations->count() }} Expiring</span>
                </div>
                <a href="{{ route('vehicle-documents.index') }}" class="dashboard-view-all-btn">View All &rarr;</a>
            </div>
            <div class="divide-y divide-slate-100 dash-scroll-panel">
                @forelse($expiringRegistrations as $reg)
                    @php $daysLeft = \Carbon\Carbon::now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($reg->expiry_date)->startOfDay(), false); @endphp
                    <div class="px-4 py-3 flex items-center justify-between hover:bg-slate-50 transition-colors">
                        <div>
                            <p class="text-xs font-semibold text-slate-900 truncate max-w-[160px]">{{ $reg->vehicle->vehicle_display_identifier ?? 'N/A' }}</p>
                            <p class="text-[11px] text-slate-500">Exp: {{ \Carbon\Carbon::parse($reg->expiry_date)->format('M d, Y') }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if($daysLeft > 0)
                                <span class="px-2 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-700 rounded border border-amber-200">{{ (int)$daysLeft }}d left</span>
                            @elseif($daysLeft == 0)
                                <span class="px-2 py-0.5 text-[10px] font-semibold bg-rose-50 text-rose-700 rounded border border-rose-200">Due today</span>
                            @else
                                <span class="px-2 py-0.5 text-[10px] font-semibold bg-rose-100 text-rose-800 rounded border border-rose-300">{{ abs((int)$daysLeft) }}d overdue</span>
                            @endif
                            <a href="{{ route('dashboard.update-document', ['type' => 'registration', 'vehicleId' => $reg->vehicle_id]) }}" class="maint-icon-btn maint-icon-btn--edit dashboard-expiring-action-btn" title="Update registration">@include('partials.action-icons', ['name' => 'edit'])</a>
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-8 text-center">
                        <svg class="w-8 h-8 text-emerald-400 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                        <p class="text-xs text-slate-600 font-medium">All registrations are up to date.</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Expiring Insurances Panel --}}
        <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
            <div class="px-5 py-4 flex items-center justify-between navy-card-header">
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-white">Expiring Insurances</h3>
                    <span class="px-2.5 py-0.5 text-[11px] font-semibold {{ $expiringInsurances->count() > 0 ? 'bg-orange-500 text-white' : 'bg-slate-600 text-white' }} rounded-full">{{ $expiringInsurances->count() }} Expiring</span>
                </div>
                <a href="{{ route('vehicle-documents.index') }}" class="dashboard-view-all-btn">View All &rarr;</a>
            </div>
            <div class="divide-y divide-slate-100 dash-scroll-panel">
                @forelse($expiringInsurances as $ins)
                    @php $daysLeft = \Carbon\Carbon::now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($ins->expiry_date)->startOfDay(), false); @endphp
                    <div class="px-4 py-3 flex items-center justify-between hover:bg-slate-50 transition-colors">
                        <div>
                            <p class="text-xs font-semibold text-slate-900 truncate max-w-[160px]">{{ $ins->vehicle->vehicle_display_identifier ?? 'N/A' }}</p>
                            <p class="text-[11px] text-slate-500">Exp: {{ \Carbon\Carbon::parse($ins->expiry_date)->format('M d, Y') }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            @if($daysLeft > 0)
                                <span class="px-2 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-700 rounded border border-amber-200">{{ (int)$daysLeft }}d left</span>
                            @elseif($daysLeft == 0)
                                <span class="px-2 py-0.5 text-[10px] font-semibold bg-rose-50 text-rose-700 rounded border border-rose-200">Due today</span>
                            @else
                                <span class="px-2 py-0.5 text-[10px] font-semibold bg-rose-100 text-rose-800 rounded border border-rose-300">{{ abs((int)$daysLeft) }}d overdue</span>
                            @endif
                            <a href="{{ route('dashboard.update-document', ['type' => 'insurance', 'vehicleId' => $ins->vehicle_id]) }}" class="maint-icon-btn maint-icon-btn--edit dashboard-expiring-action-btn" title="Update insurance">@include('partials.action-icons', ['name' => 'edit'])</a>
                        </div>
                    </div>
                @empty
                    <div class="px-4 py-8 text-center">
                        <svg class="w-8 h-8 text-emerald-400 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                        <p class="text-xs text-slate-600 font-medium">All insurance policies are up to date.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Fleet Registration & Insurance Status Table --}}
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden mb-8">
        <div class="px-5 py-4 flex items-center justify-between navy-card-header">
            <div class="flex items-center gap-2.5">
                <h3 class="text-sm font-bold text-white">Fleet Registration &amp; Insurance Status</h3>
                <span class="px-2.5 py-0.5 text-[11px] font-semibold bg-emerald-600 text-white rounded-full">All Vehicles</span>
            </div>
            <a href="{{ route('vehicle-documents.index') }}" class="dashboard-view-all-btn">View All &rarr;</a>
        </div>
        @include('dashboard._fleet_table', ['vehicles' => $vehicles])
    </div>

@endif


@endsection

@section('scripts')
@if(auth()->user()->hasRole('admin'))
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
    Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
    document.addEventListener('DOMContentLoaded', function() {
        // Destroy existing charts if any
        const existingExpenseChart = Chart.getChart('staffExpenseChart');
        if (existingExpenseChart) existingExpenseChart.destroy();
        const existingActivityChart = Chart.getChart('activityChart');
        if (existingActivityChart) existingActivityChart.destroy();

        // Vehicle and fuel expense comparison
        const expenseCtx = document.getElementById('staffExpenseChart').getContext('2d');
        const staffData = @json($staffExpenseComparison ?? []);
        const categories = staffData.map(d => d.staff);
        const amounts = staffData.map(d => d.amount);

        const colorPalette = ['#F59E0B', '#10B981'];
        const formatCurrency = (val) => '₱' + Number(val).toLocaleString('en-PH', {minimumFractionDigits: 2, maximumFractionDigits: 2});

        new Chart(expenseCtx, {
            type: 'bar',
            data: {
                labels: categories,
                datasets: [{
                    data: amounts,
                    backgroundColor: colorPalette,
                    borderRadius: 5,
                    maxBarThickness: 36
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'y',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => formatCurrency(ctx.parsed.x)
                        }
                    }
                },
                scales: {
                    x: { beginAtZero: true, ticks: { callback: value => formatCurrency(value) } },
                    y: { grid: { display: false } }
                }
            }
        });
        // Monthly Vehicle Activity Summary Chart
        const activityCtx = document.getElementById('activityChart').getContext('2d');
        const activityData = @json($monthlyActivity ?? []);
        const activityLabels = activityData.map(d => d.month);
        const regData = activityData.map(d => d.registration);
        const insData = activityData.map(d => d.insurance);
        const maintData = activityData.map(d => d.maintenance);
        const fuelData = activityData.map(d => d.fuel);
        new Chart(activityCtx, {
            type: 'line',
            data: {
                labels: activityLabels,
                datasets: [
                    {label: 'Registration Renewals', data: regData, borderColor: 'rgb(21,128,61)', backgroundColor: 'rgba(34,197,94,0.3)', fill: false, tension: 0.4, pointRadius: 4, pointHoverRadius: 6},
                    {label: 'Insurance Renewals', data: insData, borderColor: 'rgb(190,24,93)', backgroundColor: 'rgba(236,72,153,0.3)', fill: false, tension: 0.4, pointRadius: 4, pointHoverRadius: 6},
                    {label: 'Maintenance Completed', data: maintData, borderColor: 'rgb(194,65,12)', backgroundColor: 'rgba(249,115,22,0.3)', fill: false, tension: 0.4, pointRadius: 4, pointHoverRadius: 6},
                    {label: 'Fuel Transactions', data: fuelData, borderColor: 'rgb(5,150,105)', backgroundColor: 'rgba(16,185,129,0.3)', fill: false, tension: 0.4, pointRadius: 4, pointHoverRadius: 6}
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {position: 'top'},
                    tooltip: {callbacks: {label: ctx => ctx.dataset.label + ': ' + ctx.raw}}
                },
                scales: {
                    x: {stacked: false},
                    y: {beginAtZero: true, stacked: false}
                }
            }
        });
    });
    </script>
@endif

<script>
(function () {
    var PAGE_SIZE = 10;

    function initDashPagination() {
        document.querySelectorAll('tbody[data-paginated="true"]').forEach(function (tbody) {
            var tbodyId = tbody.id;
            var slot = document.querySelector('.dash-pagination[data-for="' + tbodyId + '"]');
            if (!slot) return;

            // Collect only real data rows (not empty-state rows)
            var allRows = Array.from(tbody.querySelectorAll('tr')).filter(function (tr) {
                return !tr.querySelector('td[colspan]');
            });

            var totalRows = allRows.length;
            if (totalRows <= PAGE_SIZE) {
                slot.innerHTML = '';
                return; // no pagination needed
            }

            var totalPages = Math.ceil(totalRows / PAGE_SIZE);
            var currentPage = 1;

            function render(page) {
                currentPage = page;
                var start = (page - 1) * PAGE_SIZE;
                var end = start + PAGE_SIZE;
                allRows.forEach(function (tr, i) {
                    tr.style.display = (i >= start && i < end) ? '' : 'none';
                });
                renderControls();
            }

            function renderControls() {
                var start = (currentPage - 1) * PAGE_SIZE + 1;
                var end = Math.min(currentPage * PAGE_SIZE, totalRows);

                var html = '<span class="dp-info">Showing ' + start + '&ndash;' + end + ' of ' + totalRows + '</span>';
                html += '<div class="dp-controls">';
                html += '<button class="dash-page-btn" onclick="dashGoPage(\''+tbodyId+'\', '+(currentPage-1)+')" ' + (currentPage === 1 ? 'disabled' : '') + '>&laquo; Prev</button>';

                // Page number buttons — show up to 5 around current
                var startP = Math.max(1, currentPage - 2);
                var endP   = Math.min(totalPages, currentPage + 2);
                if (startP > 1)  html += '<button class="dash-page-btn" onclick="dashGoPage(\''+tbodyId+'\', 1)">1</button>' + (startP > 2 ? '<span style="padding:0 4px;color:#94A3B8">…</span>' : '');
                for (var p = startP; p <= endP; p++) {
                    html += '<button class="dash-page-btn' + (p === currentPage ? ' active' : '') + '" onclick="dashGoPage(\''+tbodyId+'\', '+p+')">'+p+'</button>';
                }
                if (endP < totalPages) html += (endP < totalPages - 1 ? '<span style="padding:0 4px;color:#94A3B8">…</span>' : '') + '<button class="dash-page-btn" onclick="dashGoPage(\''+tbodyId+'\', '+totalPages+')">'+totalPages+'</button>';

                html += '<button class="dash-page-btn" onclick="dashGoPage(\''+tbodyId+'\', '+(currentPage+1)+')" ' + (currentPage === totalPages ? 'disabled' : '') + '>Next &raquo;</button>';
                html += '</div>';
                slot.innerHTML = html;
            }

            // Store state on the tbody element
            tbody._dashRender = render;
            render(1);
        });
    }

    window.initDashPagination = initDashPagination;

    // Global helper called by inline onclick handlers
    window.dashGoPage = function (tbodyId, page) {
        var tbody = document.getElementById(tbodyId);
        if (tbody && tbody._dashRender) {
            var totalRows = Array.from(tbody.querySelectorAll('tr')).filter(function (tr) {
                return !tr.querySelector('td[colspan]');
            }).length;
            var totalPages = Math.ceil(totalRows / PAGE_SIZE);
            if (page < 1 || page > totalPages) return;
            tbody._dashRender(page);
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDashPagination);
    } else {
        initDashPagination();
    }
})();
</script>
<script>
(function () {
    document.addEventListener('table-auto-refresh:updated', function () {
        window.initDashPagination?.();
    });
})();
</script>
@endsection
