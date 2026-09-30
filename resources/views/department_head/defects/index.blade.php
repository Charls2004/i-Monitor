@extends('layouts.app')
@section('title', 'Defect Report Requests')

@section('content')
@if(session('success'))
    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">{{ auth()->user()->department }} — Defect Requests</h2>
        <p class="text-sm text-gray-500">Review pending requests from your drivers, or file one directly on their behalf.</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- LEFT: FILE ON BEHALF OF A DRIVER --}}
    <div class="lg:col-span-1">
        <div class="maint-form-card">
            <div class="maint-form-card__header">
                <div class="maint-form-card__icon" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h3>File a Defect Report</h3>
                    <p>Filed by you = auto-approved. Goes straight to staff queue.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('department-head.defects.store') }}" class="maint-record-form">
                @csrf
                <div class="maint-field">
                    <label class="maint-field__label">Vehicle</label>
                    <div class="maint-field__box maint-field__box--vehicle">
                        <input type="text" id="vehicleSearch" onkeyup="filterVehicles()" placeholder="Search plate number…">
                        <select name="vehicle_id" id="vehicleSelect" required size="4">
                            @forelse($departmentVehicles as $vehicle)
                                <option value="{{ $vehicle->vehicle_id }}" {{ old('vehicle_id') == $vehicle->vehicle_id ? 'selected' : '' }}>
                                    {{ $vehicle->display_identifier }}
                                </option>
                            @empty
                                <option disabled>No vehicles assigned to your department.</option>
                            @endforelse
                        </select>
                    </div>
                    <p class="maint-field__hint">Only vehicles assigned to <strong>{{ auth()->user()->department }}</strong>.</p>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">Date Observed</label>
                    <div class="maint-field__box">
                        <input type="date" name="defect_date" value="{{ old('defect_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                    </div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">Severity</label>
                    <div class="maint-field__box maint-field__box--plain">
                        <select name="severity" required>
                            <option value="" disabled {{ old('severity') ? '' : 'selected' }}>— Select severity —</option>
                            <option value="minor"    {{ old('severity') === 'minor'    ? 'selected' : '' }}>Minor — Small issue, still operational</option>
                            <option value="moderate" {{ old('severity') === 'moderate' ? 'selected' : '' }}>Moderate — Needs attention soon</option>
                            <option value="critical" {{ old('severity') === 'critical' ? 'selected' : '' }}>Critical — Unsafe, needs immediate repair</option>
                        </select>
                    </div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">Description</label>
                    <div class="maint-field__box">
                        <textarea name="description" rows="4" required placeholder="Describe the defect in detail…">{{ old('description') }}</textarea>
                    </div>
                </div>

                <button type="submit" class="maint-btn-submit">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    Submit & Auto-Approve
                </button>
            </form>
        </div>
    </div>

    {{-- RIGHT: PENDING + HISTORY PANELS --}}
    <div class="lg:col-span-2 space-y-6">

        {{-- PENDING APPROVAL QUEUE --}}
        <div class="maint-table-card">
            <div class="maint-table-card__header">
                <h3>⏳ Awaiting Your Approval</h3>
                <span class="maint-badge" style="background:#f5f3ff; color:#5b21b6; border:1px solid #ddd6fe;">{{ $pendingReports->count() }} pending</span>
            </div>
            <div class="maint-table-card__scroll overflow-x-auto w-full">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Ref No.</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Driver</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Severity</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Date</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Description</th>
                            <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($pendingReports as $report)
                        <tr class="hover:bg-purple-50/40 transition-colors">
                            <td class="px-4 py-4 whitespace-nowrap text-sm font-bold text-gray-900">{{ $report->ref_number }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $report->reporter->name ?? '—' }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $report->vehicle->display_identifier ?? '—' }}</td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if($report->severity === 'critical')
                                    <span class="maint-badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;">🔴 Critical</span>
                                @elseif($report->severity === 'moderate')
                                    <span class="maint-badge" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a;">🟡 Moderate</span>
                                @else
                                    <span class="maint-badge" style="background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;">🟢 Minor</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-600">{{ $report->defect_date->format('M d, Y') }}</td>
                            <td class="px-4 py-4 text-sm text-gray-700 max-w-xs">
                                <div style="max-height:3.5rem; overflow:hidden; text-overflow:ellipsis;">{{ Str::limit($report->description, 80) }}</div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-right">
                                <div class="maint-row-actions">
                                    {{-- Approve --}}
                                    <form method="POST" action="{{ route('department-head.defects.approve', $report) }}"
                                          class="confirm-action inline"
                                          data-title="Approve Report"
                                          data-message="Approve report {{ $report->ref_number }} for {{ $report->reporter->name ?? 'this driver' }}? It will be forwarded to maintenance staff."
                                          data-confirm-text="Approve"
                                          data-record="{{ $report->ref_number }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="maint-icon-btn" aria-label="Approve" style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;background:#f0fdf4;color:#166534;border:1px solid #bbf7d0;border-radius:0.5rem;flex-shrink:0;">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        </button>
                                    </form>

                                    {{-- View Modal (Icon-only) --}}
                                    <button type="button" class="maint-icon-btn" aria-label="View" style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;background:#f3f4f6;color:#374151;border:1px solid #d1d5db;border-radius:0.5rem;flex-shrink:0;"
                                            data-id="{{ $report->defect_report_id }}"
                                            data-ref_number="{{ $report->ref_number }}"
                                            data-driver_name="{{ $report->reporter->name ?? '—' }}"
                                            data-vehicle_id="{{ $report->vehicle_id }}"
                                            data-vehicle="{{ $report->vehicle->display_identifier ?? '—' }}"
                                            data-severity="{{ $report->severity }}"
                                            data-date="{{ $report->defect_date ? $report->defect_date->format('Y-m-d') : '' }}"
                                            data-date_display="{{ $report->defect_date ? $report->defect_date->format('M d, Y') : '—' }}"
                                            data-description="{{ $report->description }}"
                                            onclick="openPreviewDefectModal(this.dataset)">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>

                                    {{-- Edit Modal (Icon-only) --}}
                                    <button type="button" class="maint-icon-btn" aria-label="Edit" style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;border-radius:0.5rem;flex-shrink:0;"
                                            data-id="{{ $report->defect_report_id }}"
                                            data-ref_number="{{ $report->ref_number }}"
                                            data-driver_name="{{ $report->reporter->name ?? '—' }}"
                                            data-vehicle_id="{{ $report->vehicle_id }}"
                                            data-vehicle="{{ $report->vehicle->display_identifier ?? '—' }}"
                                            data-severity="{{ $report->severity }}"
                                            data-date="{{ $report->defect_date ? $report->defect_date->format('Y-m-d') : '' }}"
                                            data-date_display="{{ $report->defect_date ? $report->defect_date->format('M d, Y') : '—' }}"
                                            data-description="{{ $report->description }}"
                                            onclick="openEditDefectModal(this.dataset)">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>
                                    </button>

                                    {{-- Preview Printable Form --}}
                                    <a href="{{ route('department-head.defects.print-form', $report) }}" target="_blank"
                                       class="maint-icon-btn" aria-label="Printable Form" style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;border-radius:0.5rem;flex-shrink:0;">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    </a>

                                    {{-- Decline --}}
                                    <button type="button" class="maint-icon-btn maint-icon-btn--delete" onclick="openDeclineDefectModal({{ $report->defect_report_id }})" aria-label="Decline Report" style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:0.5rem;flex-shrink:0;">
                                        @include('partials.action-icons', ['name' => 'delete'])
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">No pending reports from your drivers.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- HISTORY --}}
        <div class="maint-table-card">
            <div class="maint-table-card__header">
                <h3>📋 Report History</h3>
                <span class="maint-badge maint-badge--info">{{ $historyReports->count() }} records</span>
            </div>
            <div class="maint-table-card__scroll overflow-x-auto w-full">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Ref No.</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Driver</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Date</th>
                            <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider">Print</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($historyReports as $report)
                        <tr class="hover:bg-gray-50/80 transition-colors">
                            <td class="px-4 py-4 whitespace-nowrap text-sm font-bold text-gray-900">{{ $report->ref_number }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $report->reporter->name ?? '—' }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $report->vehicle->display_identifier ?? '—' }}</td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if($report->status === 'rejected')
                                    <span class="maint-badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;">✕ Declined / Rejected</span>
                                    @if($report->feedback)
                                        <div class="text-xs text-red-600 mt-1 italic">Feedback: {{ $report->feedback }}</div>
                                    @endif
                                @elseif($report->status === 'awaiting_signature')
                                    <span class="maint-badge" style="background:#fffbeb; color:#92400e; border:1px solid #fde68a;">🖊 Approved - Sent to Staff</span>
                                @elseif($report->status === 'signature_received')
                                    <span class="maint-badge" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;">🔵 Received by Staff</span>
                                @else
                                    <span class="maint-badge maint-badge--paid">✅ Maintenance Created</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-600">{{ $report->defect_date->format('M d, Y') }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-right">
                                @if($report->status !== 'rejected')
                                    <a href="{{ route('department-head.defects.print-form', $report) }}" target="_blank"
                                       class="maint-icon-btn" title="Print Form" style="background:#f3f4f6; color:#374151; border:1px solid #d1d5db;">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    </a>
                                @else
                                    <span class="text-gray-400 text-xs">—</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-sm text-gray-500">No report history yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
/* ========== DEFECT REQUEST PREVIEW MODAL (Scoped) ========== */
#previewDefectModalBackdrop {
    position: fixed;
    inset: 0;
    background: rgba(15,23,42,0.65);
    backdrop-filter: blur(3px);
    z-index: 1000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 1.5rem 1rem;
    overflow-y: auto;
}
#previewDefectModalBackdrop.is-open {
    display: flex !important;
}
#previewDefectModalContainer {
    background: #fff;
    border-radius: 1rem;
    width: 95%;
    max-width: 540px;
    max-height: 90vh;
    box-shadow: 0 20px 60px rgba(15,23,42,0.3);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    animation: dfModalIn 0.22s ease;
    margin: auto;
}
@keyframes dfModalIn {
    from { opacity: 0; transform: translateY(-14px) scale(0.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}
.df-modal-header {
    background: #1e3a5f;
    padding: 1.1rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    color: #fff;
}
.df-modal-header img {
    width: 40px;
    height: 40px;
    object-fit: contain;
    border-radius: 6px;
    background: #fff;
    padding: 2px;
    flex-shrink: 0;
}
.df-modal-header__info {
    flex: 1;
}
.df-modal-header__caption {
    font-size: 0.68rem;
    color: rgba(255,255,255,0.78);
    font-weight: 500;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    margin-bottom: 2px;
}
.df-modal-header__title {
    font-size: 1rem;
    font-weight: 700;
    color: #fff;
    letter-spacing: 0.02em;
    line-height: 1.25;
}
.df-modal-close-btn {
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
.df-modal-close-btn:hover {
    background: rgba(255,255,255,0.28);
}
.df-modal-body {
    padding: 1.5rem;
    overflow-y: auto;
    font-size: 0.875rem;
    color: #374151;
}
.df-info-card {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    background: #f9fafb;
    padding: 1rem;
    border-radius: 0.75rem;
    border: 1px solid #e5e7eb;
    margin-bottom: 1rem;
}
.df-field-label {
    display: block;
    font-size: 0.7rem;
    font-weight: 600;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 2px;
}
.df-field-value {
    font-weight: 600;
    color: #111827;
}
.df-box-label {
    display: block;
    font-size: 0.7rem;
    font-weight: 600;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    margin-bottom: 0.25rem;
}
.df-box-content {
    background: #f3f4f6;
    padding: 0.5rem 0.75rem;
    border-radius: 0.5rem;
    border: 1px solid #e5e7eb;
    white-space: pre-wrap;
    min-height: 3rem;
    color: #111827;
}
.df-modal-footer {
    background: #f9fafb;
    padding: 1rem 1.5rem;
    border-top: 1px solid #e5e7eb;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 0.5rem;
}
.df-btn-edit {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    padding: 0.575rem 1.1rem;
    background: #2563eb;
    color: #fff;
    border: none;
    border-radius: 0.65rem;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    box-shadow: 0 2px 6px rgba(37,99,235,0.2);
    transition: background 0.15s;
}
.df-btn-edit:hover { background: #1d4ed8; }
.df-btn-close {
    display: inline-flex;
    align-items: center;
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
.df-btn-close:hover { background: #f9fafb; border-color: #9ca3af; }
.df-btn-decline {
    display: inline-flex;
    align-items: center;
    padding: 0.575rem 1.1rem;
    background: #dc2626;
    color: #ffffff !important;
    border: none;
    border-radius: 0.65rem;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s;
}
.df-btn-decline:hover { background: #b91c1c; }
.df-btn-approve {
    display: inline-flex;
    align-items: center;
    padding: 0.575rem 1.1rem;
    background: #16a34a;
    color: #ffffff !important;
    border: none;
    border-radius: 0.65rem;
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s;
}
.df-btn-approve:hover { background: #15803d; }
</style>

<!-- Read-Only & Edit Preview Defect Report Modal -->
<div class="hidden" id="previewDefectModalBackdrop">
    <div id="previewDefectModalContainer">
        
        {{-- VIEW MODE PANEL --}}
        <div id="previewDefectViewPanel" style="display:flex;flex-direction:column;height:100%;">
            <div class="df-modal-header">
                <img src="{{ asset('images/orglogo.png') }}" alt="Org Logo">
                <div class="df-modal-header__info">
                    <div class="df-modal-header__caption">MUNICIPALITY OF CARMEN — MAINTENANCE</div>
                    <div class="df-modal-header__title" id="previewDefectRef">Defect Request Details — #—</div>
                </div>
                <button type="button" onclick="closePreviewDefectModal()" class="df-modal-close-btn" title="Close">✕</button>
            </div>
            <div class="df-modal-body">
                <div class="df-info-card">
                    <div>
                        <span class="df-field-label">Driver</span>
                        <span class="df-field-value" id="previewDefectDriver">—</span>
                    </div>
                    <div>
                        <span class="df-field-label">Vehicle</span>
                        <span class="df-field-value" id="previewDefectVehicle">—</span>
                    </div>
                    <div>
                        <span class="df-field-label">Severity</span>
                        <span class="df-field-value" id="previewDefectSeverity">—</span>
                    </div>
                    <div>
                        <span class="df-field-label">Date Observed</span>
                        <span class="df-field-value" id="previewDefectDate">—</span>
                    </div>
                </div>
                <div style="margin-bottom:1rem;">
                    <span class="df-box-label">Description</span>
                    <div class="df-box-content" id="previewDefectDescription">None</div>
                </div>

            </div>
            <div class="df-modal-footer">
                <button type="button" onclick="switchToEditDefectMode()" class="df-btn-edit">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 002-2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    Edit
                </button>
                <div style="display:flex;gap:0.5rem;align-items:center;">
                    <button type="button" onclick="closePreviewDefectModal()" class="df-btn-close">Close</button>
                    <button type="button" id="previewDeclineBtn" class="df-btn-decline">Decline</button>
                    <form method="POST" id="previewApproveForm" action="" style="display:inline;margin:0;">
                        @csrf @method('PATCH')
                        <button type="submit" class="df-btn-approve">Approve</button>
                    </form>
                </div>
            </div>
        </div>

        {{-- EDIT MODE PANEL --}}
        <div id="previewDefectEditPanel" class="hidden" style="display:flex;flex-direction:column;height:100%;">
            <div class="df-modal-header">
                <img src="{{ asset('images/orglogo.png') }}" alt="Org Logo">
                <div class="df-modal-header__info">
                    <div class="df-modal-header__caption">MUNICIPALITY OF CARMEN — MAINTENANCE</div>
                    <div class="df-modal-header__title" id="editDefectTitle">Edit Defect Report</div>
                </div>
                <button type="button" onclick="switchToViewDefectMode()" class="df-modal-close-btn" title="Close">✕</button>
            </div>
            <form method="POST" id="editDefectForm" action="" style="display:flex;flex-direction:column;flex:1;margin:0;">
                @csrf @method('PUT')
                <div class="df-modal-body">
                    <div style="margin-bottom:1rem;">
                        <label class="df-field-label">Vehicle</label>
                        <select name="vehicle_id" id="editDefectVehicleSelect" required class="w-full rounded-md border border-gray-300 p-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                            @foreach($departmentVehicles as $vehicle)
                                <option value="{{ $vehicle->vehicle_id }}">
                                    {{ $vehicle->display_identifier }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div style="margin-bottom:1rem;">
                        <label class="df-field-label">Date Observed</label>
                        <input type="date" name="defect_date" id="editDefectDateField" max="{{ now()->toDateString() }}" required class="w-full rounded-md border border-gray-300 p-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div style="margin-bottom:1rem;">
                        <label class="df-field-label">Severity</label>
                        <select name="severity" id="editDefectSeveritySelect" required class="w-full rounded-md border border-gray-300 p-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="minor">Minor — Small issue, operational</option>
                            <option value="moderate">Moderate — Needs attention soon</option>
                            <option value="critical">Critical — Unsafe, immediate repair needed</option>
                        </select>
                    </div>
                    <div style="margin-bottom:1rem;">
                        <label class="df-field-label">Description</label>
                        <textarea name="description" id="editDefectDescriptionField" rows="4" required class="w-full rounded-md border border-gray-300 p-2 text-sm focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                </div>
                <div class="df-modal-footer" style="justify-content:flex-end;">
                    <button type="button" onclick="switchToViewDefectMode()" class="df-btn-close">Cancel</button>
                    <button type="submit" class="df-btn-edit">Save Changes</button>
                </div>
            </form>
        </div>

    </div>
</div>

<!-- Decline Defect Report Modal -->
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 hidden" id="declineDefectModalBackdrop">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md overflow-hidden">
        <div class="bg-red-700 px-6 py-4 flex items-center justify-between text-white">
            <h3 class="font-bold text-lg">Decline Defect Report</h3>
            <button type="button" onclick="closeDeclineDefectModal()" class="text-white hover:text-gray-200 text-xl font-bold">✕</button>
        </div>
        <form method="POST" id="declineDefectForm" action="">
            @csrf @method('DELETE')
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">
                        Feedback / Reason for Decline <span class="text-red-500">*</span>
                    </label>
                    <textarea name="feedback" required rows="4" class="w-full rounded-md border border-gray-300 p-2.5 text-sm focus:border-red-500 focus:ring-red-500" placeholder="Please provide feedback or reason for declining this report..."></textarea>
                </div>
            </div>
            <div class="bg-gray-50 px-6 py-3 border-t flex justify-end gap-2">
                <button type="button" onclick="closeDeclineDefectModal()" class="px-4 py-2 bg-gray-500 text-white rounded-md text-sm font-medium hover:bg-gray-600">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md text-sm font-medium hover:bg-red-700">Confirm Decline</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
let currentDefectDataset = null;

function filterVehicles() {
    const q = document.getElementById('vehicleSearch').value.toLowerCase();
    const opts = document.getElementById('vehicleSelect').options;
    for (let i = 0; i < opts.length; i++) {
        opts[i].style.display = opts[i].text.toLowerCase().includes(q) ? '' : 'none';
    }
}

function openPreviewDefectModal(data) {
    currentDefectDataset = data;
    switchToViewDefectMode();

    const refNo = data.ref_number || data.refNumber || '—';
    const driver = data.driver_name || data.driverName || '—';
    const vehicle = data.vehicle || '—';
    const severity = data.severity || 'minor';
    const dateDisp = data.date_display || data.dateDisplay || data.date || '—';
    const description = data.description || '';

    document.getElementById('previewDefectRef').textContent = 'Defect Request Details — #' + refNo;
    document.getElementById('previewDefectDriver').textContent = driver;
    document.getElementById('previewDefectVehicle').textContent = vehicle;
    document.getElementById('previewDefectSeverity').textContent = severity ? (severity.charAt(0).toUpperCase() + severity.slice(1)) : '—';
    document.getElementById('previewDefectDate').textContent = dateDisp;
    document.getElementById('previewDefectDescription').textContent = description || 'None';


    document.getElementById('previewApproveForm').action = '/department-head/defects/' + data.id + '/approve';
    document.getElementById('previewDeclineBtn').onclick = function() {
        closePreviewDefectModal();
        openDeclineDefectModal(data.id);
    };

    const backdrop = document.getElementById('previewDefectModalBackdrop');
    backdrop.classList.remove('hidden');
    backdrop.classList.add('is-open');
    document.body.style.overflow = 'hidden';
}

function openEditDefectModal(data) {
    openPreviewDefectModal(data);
    switchToEditDefectMode();
}

function switchToEditDefectMode() {
    if (!currentDefectDataset) return;
    const refNo = currentDefectDataset.ref_number || currentDefectDataset.refNumber || '—';
    const vehicleId = currentDefectDataset.vehicle_id || currentDefectDataset.vehicleId || '';
    const dateVal = currentDefectDataset.date || '';
    const severity = currentDefectDataset.severity || 'minor';
    const description = currentDefectDataset.description || '';
    const id = currentDefectDataset.id;

    const viewPanel = document.getElementById('previewDefectViewPanel');
    const editPanel = document.getElementById('previewDefectEditPanel');
    viewPanel.classList.add('hidden');
    viewPanel.style.display = 'none';
    editPanel.classList.remove('hidden');
    editPanel.style.display = 'flex';

    document.getElementById('editDefectTitle').textContent = 'Edit Defect Report — #' + refNo;
    document.getElementById('editDefectForm').action = '/department-head/defects/' + id;
    document.getElementById('editDefectVehicleSelect').value = vehicleId;
    document.getElementById('editDefectDateField').value = dateVal;
    document.getElementById('editDefectSeveritySelect').value = severity;
    document.getElementById('editDefectDescriptionField').value = description;
}

function switchToViewDefectMode() {
    const viewPanel = document.getElementById('previewDefectViewPanel');
    const editPanel = document.getElementById('previewDefectEditPanel');
    editPanel.classList.add('hidden');
    editPanel.style.display = 'none';
    viewPanel.classList.remove('hidden');
    viewPanel.style.display = 'flex';
}

function closePreviewDefectModal() {
    const backdrop = document.getElementById('previewDefectModalBackdrop');
    backdrop.classList.add('hidden');
    backdrop.classList.remove('is-open');
    document.body.style.overflow = '';
}

function openDeclineDefectModal(defectId) {
    const form = document.getElementById('declineDefectForm');
    form.action = '/department-head/defects/' + defectId + '/decline';
    document.getElementById('declineDefectModalBackdrop').classList.remove('hidden');
}

function closeDeclineDefectModal() {
    document.getElementById('declineDefectModalBackdrop').classList.add('hidden');
}

// Esc key & overlay click handlers
document.addEventListener('DOMContentLoaded', function() {
    const backdrop = document.getElementById('previewDefectModalBackdrop');
    if (backdrop) {
        backdrop.addEventListener('click', function(e) {
            if (e.target === backdrop) closePreviewDefectModal();
        });
    }
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const backdrop = document.getElementById('previewDefectModalBackdrop');
        if (backdrop && (backdrop.classList.contains('is-open') || !backdrop.classList.contains('hidden'))) {
            closePreviewDefectModal();
        }
    }
});
</script>
@endpush
@endsection
