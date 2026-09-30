@extends('layouts.app')
@section('title', 'Defect Requests')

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
        <h2 class="text-2xl font-bold text-gray-900">Defect Requests</h2>
        <p class="text-sm text-gray-500">Manage reports awaiting a physical signature before maintenance begins.</p>
    </div>
    <a href="{{ route('maintenance.index') }}" class="maint-btn-action">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        Maintenance Records
    </a>
</div>

{{-- AWAITING SIGNATURE — full-width --}}
<div class="maint-table-card">
    <div class="maint-table-card__header">
        <h3>&#128394; Awaiting Signature</h3>
        <span class="maint-badge" style="background:#fffbeb; color:#92400e; border:1px solid #fde68a;">{{ $activeRequests->count() }} ACTIVE</span>
    </div>
    <div class="maint-table-card__scroll w-full" style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; table-layout:fixed;" class="divide-y divide-gray-200">
            <colgroup>
                <col style="width:90px;">   {{-- Ref No. --}}
                <col style="width:150px;">  {{-- Driver --}}
                <col style="width:170px;">  {{-- Vehicle --}}
                <col style="width:110px;">  {{-- Severity --}}
                <col style="width:110px;">  {{-- Date --}}
                <col style="width:auto;">   {{-- Description --}}
                <col style="width:150px;">  {{-- Status --}}
                <col style="width:190px;">  {{-- Actions --}}
            </colgroup>
            <thead>
                <tr>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider" style="width:90px;">Ref No.</th>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider" style="width:150px;">Driver</th>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider" style="width:170px;">Vehicle</th>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider" style="width:110px;">Severity</th>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider" style="width:110px;">Date</th>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Description</th>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider" style="width:150px;">Status</th>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider" style="width:190px;">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($activeRequests as $req)
                <tr class="hover:bg-amber-50/40 transition-colors">
                    <td class="px-3 py-4 text-sm font-bold text-gray-900 whitespace-nowrap overflow-hidden text-ellipsis">{{ $req->ref_number }}</td>
                    <td class="px-3 py-4 text-sm text-gray-700 whitespace-nowrap overflow-hidden text-ellipsis">{{ $req->reporter->name ?? '&mdash;' }}</td>
                    <td class="px-3 py-4 text-sm text-gray-700 whitespace-nowrap overflow-hidden text-ellipsis">{{ $req->vehicle->display_identifier ?? '&mdash;' }}</td>
                    <td class="px-3 py-4 whitespace-nowrap">
                        @if($req->severity === 'critical')
                            <span class="maint-badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;">Critical</span>
                        @elseif($req->severity === 'moderate')
                            <span class="maint-badge" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a;">Moderate</span>
                        @else
                            <span class="maint-badge" style="background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;">Minor</span>
                        @endif
                    </td>
                    <td class="px-3 py-4 text-sm text-gray-600 whitespace-nowrap">{{ $req->defect_date->format('M d, Y') }}</td>
                    <td class="px-3 py-4 text-sm text-gray-700 overflow-hidden">
                        <div style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:100%;" title="{{ $req->description }}">{{ $req->description }}</div>
                    </td>
                    <td class="px-3 py-4 whitespace-nowrap">
                        <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">Awaiting Signature</span>
                    </td>
                    <td class="px-3 py-4 whitespace-nowrap text-left">
                        <div class="maint-row-actions" style="display:flex; gap:6px; flex-wrap:nowrap; align-items:center; justify-content:flex-start;">

                            {{-- 1. Confirm Signature --}}
                            <form method="POST" action="{{ route('defects.confirm-signed', $req) }}"
                                  class="confirm-action inline"
                                  data-title="Confirm: Signed Copy Received"
                                  data-message="You are confirming that you have physically received the signed Maintenance Request Form for:&#10;Vehicle: {{ $req->vehicle->display_identifier ?? '&mdash;' }}&#10;Driver: {{ $req->reporter->name ?? '&mdash;' }}&#10;Report: {{ $req->ref_number }}&#10;&#10;This action cannot be undone."
                                  data-confirm-text="Yes, I Have the Signed Copy"
                                  style="margin:0;">
                                @csrf @method('PATCH')
                                <button type="submit" class="maint-icon-btn" aria-label="Confirm Signature"
                                        style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;background:#f0fdf4;color:#166534;border:1px solid #bbf7d0;border-radius:0.5rem;flex-shrink:0;">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </button>
                            </form>

                            {{-- 2. View --}}
                            <button type="button" class="maint-icon-btn" aria-label="View"
                                    style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;background:#f3f4f6;color:#374151;border:1px solid #d1d5db;border-radius:0.5rem;flex-shrink:0;"
                                    data-id="{{ $req->defect_report_id }}"
                                    data-ref_number="{{ $req->ref_number }}"
                                    data-driver_name="{{ $req->reporter->name ?? '' }}"
                                    data-vehicle_id="{{ $req->vehicle_id }}"
                                    data-vehicle="{{ $req->vehicle->display_identifier ?? '' }}"
                                    data-severity="{{ $req->severity }}"
                                    data-date="{{ $req->defect_date ? $req->defect_date->format('Y-m-d') : '' }}"
                                    data-date_display="{{ $req->defect_date ? $req->defect_date->format('M d, Y') : '' }}"
                                    data-description="{{ $req->description }}"
                                    onclick="openPreviewAdminDefectModal(this.dataset)">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            </button>

                            {{-- 3. Edit --}}
                            <button type="button" class="maint-icon-btn" aria-label="Edit"
                                    style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;border-radius:0.5rem;flex-shrink:0;"
                                    data-id="{{ $req->defect_report_id }}"
                                    data-ref_number="{{ $req->ref_number }}"
                                    data-driver_name="{{ $req->reporter->name ?? '' }}"
                                    data-vehicle_id="{{ $req->vehicle_id }}"
                                    data-vehicle="{{ $req->vehicle->display_identifier ?? '' }}"
                                    data-severity="{{ $req->severity }}"
                                    data-date="{{ $req->defect_date ? $req->defect_date->format('Y-m-d') : '' }}"
                                    data-date_display="{{ $req->defect_date ? $req->defect_date->format('M d, Y') : '' }}"
                                    data-description="{{ $req->description }}"
                                    onclick="openEditAdminDefectModal(this.dataset)">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>
                            </button>

                            {{-- 4. Print --}}
                            <a href="{{ route('defects.print-form', $req) }}" target="_blank"
                               class="maint-icon-btn" aria-label="Print"
                               style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;border-radius:0.5rem;flex-shrink:0;">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            </a>

                            {{-- 5. Delete (Decline) --}}
                            <button type="button" class="maint-icon-btn maint-icon-btn--delete" aria-label="Delete"
                                    onclick="openAdminDeclineDefectModal({{ $req->defect_report_id }})"
                                    style="width:32px;height:32px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:0.5rem;flex-shrink:0;">
                                @include('partials.action-icons', ['name' => 'delete'])
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-6 py-10 text-center text-sm text-gray-500">No defect requests awaiting signature.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<style>
#adminPreviewDefectModalBackdrop {
    position:fixed; inset:0; background:rgba(15,23,42,0.65);
    backdrop-filter:blur(3px); z-index:1000; display:none;
    align-items:center; justify-content:center;
    padding:1.5rem 1rem; overflow-y:auto;
}
#adminPreviewDefectModalBackdrop.is-open { display:flex !important; }
#adminPreviewDefectModalContainer {
    background:#fff; border-radius:1rem; width:95%;
    max-width:540px; max-height:90vh;
    box-shadow:0 20px 60px rgba(15,23,42,0.3);
    overflow:hidden; display:flex; flex-direction:column;
    animation:adModalIn 0.22s ease; margin:auto;
}
@keyframes adModalIn {
    from { opacity:0; transform:translateY(-14px) scale(0.97); }
    to   { opacity:1; transform:translateY(0) scale(1); }
}
.ad-modal-header { background:#1e3a5f; padding:1.1rem 1.5rem; display:flex; align-items:center; gap:1rem; color:#fff; }
.ad-modal-header img { width:40px; height:40px; object-fit:contain; border-radius:6px; background:#fff; padding:2px; flex-shrink:0; }
.ad-modal-header__info { flex:1; }
.ad-modal-header__caption { font-size:0.68rem; color:rgba(255,255,255,0.78); font-weight:500; letter-spacing:0.04em; text-transform:uppercase; margin-bottom:2px; }
.ad-modal-header__title { font-size:1rem; font-weight:700; color:#fff; letter-spacing:0.02em; line-height:1.25; }
.ad-modal-close-btn { margin-left:auto; background:rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.3); border-radius:50%; width:2rem; height:2rem; display:flex; align-items:center; justify-content:center; cursor:pointer; color:#fff; font-size:1rem; line-height:1; transition:background 0.15s; flex-shrink:0; }
.ad-modal-close-btn:hover { background:rgba(255,255,255,0.28); }
.ad-modal-body { padding:1.5rem; overflow-y:auto; font-size:0.875rem; color:#374151; }
.ad-info-card { display:grid; grid-template-columns:1fr 1fr; gap:1rem; background:#f9fafb; padding:1rem; border-radius:0.75rem; border:1px solid #e5e7eb; margin-bottom:1rem; }
.ad-field-label { display:block; font-size:0.7rem; font-weight:600; color:#6b7280; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:2px; }
.ad-field-value { font-weight:600; color:#111827; }
.ad-box-label { display:block; font-size:0.7rem; font-weight:600; color:#6b7280; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem; }
.ad-box-content { background:#f3f4f6; padding:0.5rem 0.75rem; border-radius:0.5rem; border:1px solid #e5e7eb; white-space:pre-wrap; min-height:3rem; color:#111827; }
.ad-modal-footer { background:#f9fafb; padding:1rem 1.5rem; border-top:1px solid #e5e7eb; display:flex; justify-content:space-between; align-items:center; gap:0.5rem; }
.ad-btn-edit { display:inline-flex; align-items:center; gap:0.45rem; padding:0.575rem 1.1rem; background:#2563eb; color:#fff; border:none; border-radius:0.65rem; font-size:0.875rem; font-weight:600; cursor:pointer; box-shadow:0 2px 6px rgba(37,99,235,0.2); transition:background 0.15s; }
.ad-btn-edit:hover { background:#1d4ed8; }
.ad-btn-close { display:inline-flex; align-items:center; padding:0.575rem 1.1rem; background:#fff; color:#374151; border:1.5px solid #d1d5db; border-radius:0.65rem; font-size:0.875rem; font-weight:600; cursor:pointer; transition:all 0.15s; }
.ad-btn-close:hover { background:#f9fafb; border-color:#9ca3af; }
.ad-btn-confirm { display:inline-flex; align-items:center; gap:0.4rem; padding:0.575rem 1.1rem; background:#16a34a; color:#fff; border:none; border-radius:0.65rem; font-size:0.875rem; font-weight:600; cursor:pointer; transition:background 0.15s; }
.ad-btn-confirm:hover { background:#15803d; }
</style>

<!-- Preview / Edit Modal -->
<div class="hidden" id="adminPreviewDefectModalBackdrop">
    <div id="adminPreviewDefectModalContainer">

        <!-- VIEW MODE -->
        <div id="adminPreviewDefectViewPanel" style="display:flex;flex-direction:column;height:100%;">
            <div class="ad-modal-header">
                <img src="{{ asset('images/orglogo.png') }}" alt="Logo">
                <div class="ad-modal-header__info">
                    <div class="ad-modal-header__caption">MUNICIPALITY OF CARMEN &mdash; MAINTENANCE</div>
                    <div class="ad-modal-header__title" id="adminPreviewDefectRef">Defect Request Details</div>
                </div>
                <button type="button" onclick="closeAdminPreviewDefectModal()" class="ad-modal-close-btn" aria-label="Close">&#10005;</button>
            </div>
            <div class="ad-modal-body">
                <div class="ad-info-card">
                    <div>
                        <span class="ad-field-label">Driver</span>
                        <span class="ad-field-value" id="adminPreviewDefectDriver">&mdash;</span>
                    </div>
                    <div>
                        <span class="ad-field-label">Vehicle</span>
                        <span class="ad-field-value" id="adminPreviewDefectVehicle">&mdash;</span>
                    </div>
                    <div>
                        <span class="ad-field-label">Severity</span>
                        <span class="ad-field-value" id="adminPreviewDefectSeverity">&mdash;</span>
                    </div>
                    <div>
                        <span class="ad-field-label">Date Observed</span>
                        <span class="ad-field-value" id="adminPreviewDefectDate">&mdash;</span>
                    </div>
                </div>
                <div style="margin-bottom:1rem;">
                    <span class="ad-box-label">Description</span>
                    <div class="ad-box-content" id="adminPreviewDefectDescription">&mdash;</div>
                </div>
            </div>
            <div class="ad-modal-footer">
                <button type="button" onclick="switchToAdminEditDefectMode()" class="ad-btn-edit">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 3a2.828 2.828 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5L17 3z"/></svg>
                    Edit
                </button>
                <div style="display:flex;gap:0.5rem;align-items:center;">
                    <button type="button" onclick="closeAdminPreviewDefectModal()" class="ad-btn-close">Close</button>
                    <form method="POST" id="adminPreviewConfirmForm" action="" style="display:inline;margin:0;">
                        @csrf @method('PATCH')
                        <button type="submit" class="ad-btn-confirm">
                            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Confirm Signature
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- EDIT MODE -->
        <div id="adminPreviewDefectEditPanel" class="hidden" style="display:flex;flex-direction:column;height:100%;">
            <div class="ad-modal-header">
                <img src="{{ asset('images/orglogo.png') }}" alt="Logo">
                <div class="ad-modal-header__info">
                    <div class="ad-modal-header__caption">MUNICIPALITY OF CARMEN &mdash; MAINTENANCE</div>
                    <div class="ad-modal-header__title" id="adminEditDefectTitle">Edit Defect Report</div>
                </div>
                <button type="button" onclick="switchToAdminViewDefectMode()" class="ad-modal-close-btn" aria-label="Close">&#10005;</button>
            </div>
            <form method="POST" id="adminEditDefectForm" action="" style="display:flex;flex-direction:column;flex:1;margin:0;">
                @csrf @method('PUT')
                <div class="ad-modal-body">
                    <div id="adminEditDefectError" class="hidden mb-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800"></div>
                    <div style="margin-bottom:1rem;">
                        <label class="ad-field-label">Vehicle</label>
                        <select name="vehicle_id" id="adminEditDefectVehicleSelect" required class="w-full rounded-md border border-gray-300 p-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                            @foreach($allVehicles as $vehicle)
                                <option value="{{ $vehicle->vehicle_id }}">{{ $vehicle->display_identifier }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div style="margin-bottom:1rem;">
                        <label class="ad-field-label">Date Observed</label>
                        <input type="date" name="defect_date" id="adminEditDefectDateField" max="{{ now()->toDateString() }}" required class="w-full rounded-md border border-gray-300 p-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div style="margin-bottom:1rem;">
                        <label class="ad-field-label">Severity</label>
                        <select name="severity" id="adminEditDefectSeveritySelect" required class="w-full rounded-md border border-gray-300 p-2 text-sm focus:ring-blue-500 focus:border-blue-500">
                            <option value="minor">Minor &mdash; Small issue, operational</option>
                            <option value="moderate">Moderate &mdash; Needs attention soon</option>
                            <option value="critical">Critical &mdash; Unsafe, immediate repair needed</option>
                        </select>
                    </div>
                    <div style="margin-bottom:1rem;">
                        <label class="ad-field-label">Description</label>
                        <textarea name="description" id="adminEditDefectDescriptionField" rows="4" required class="w-full rounded-md border border-gray-300 p-2 text-sm focus:ring-blue-500 focus:border-blue-500"></textarea>
                    </div>
                </div>
                <div class="ad-modal-footer" style="justify-content:flex-end;">
                    <button type="button" onclick="switchToAdminViewDefectMode()" class="ad-btn-close">Cancel</button>
                    <button type="submit" class="ad-btn-edit">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Decline Modal -->
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 hidden" id="adminDeclineDefectModalBackdrop">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md overflow-hidden">
        <div class="bg-red-700 px-6 py-4 flex items-center justify-between text-white">
            <h3 class="font-bold text-lg">Decline Defect Request</h3>
            <button type="button" onclick="closeAdminDeclineDefectModal()" class="text-white hover:text-gray-200 text-xl font-bold">&#10005;</button>
        </div>
        <form method="POST" id="adminDeclineDefectForm" action="">
            @csrf @method('PATCH')
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">
                        Feedback / Reason for Decline <span class="text-red-500">*</span>
                    </label>
                    <textarea name="feedback" required rows="4" class="w-full rounded-md border border-gray-300 p-2.5 text-sm focus:border-red-500 focus:ring-red-500" placeholder="Please provide a reason for declining this request..."></textarea>
                </div>
            </div>
            <div class="bg-gray-50 px-6 py-3 border-t flex justify-end gap-2">
                <button type="button" onclick="closeAdminDeclineDefectModal()" class="px-4 py-2 bg-gray-500 text-white rounded-md text-sm font-medium hover:bg-gray-600">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md text-sm font-medium hover:bg-red-700">Confirm Decline</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
var currentAdminDefectDataset = null;

function openPreviewAdminDefectModal(data) {
    currentAdminDefectDataset = data;
    switchToAdminViewDefectMode();
    var refNo       = data.ref_number   || data.refNumber   || '';
    var driver      = data.driver_name  || data.driverName  || '';
    var vehicle     = data.vehicle      || '';
    var severity    = data.severity     || 'minor';
    var dateDisp    = data.date_display || data.dateDisplay || data.date || '';
    var description = data.description  || '';
    document.getElementById('adminPreviewDefectRef').textContent         = 'Defect Request Details \u2014 #' + refNo;
    document.getElementById('adminPreviewDefectDriver').textContent      = driver || '\u2014';
    document.getElementById('adminPreviewDefectVehicle').textContent     = vehicle || '\u2014';
    document.getElementById('adminPreviewDefectSeverity').textContent    = severity ? (severity.charAt(0).toUpperCase() + severity.slice(1)) : '\u2014';
    document.getElementById('adminPreviewDefectDate').textContent        = dateDisp || '\u2014';
    document.getElementById('adminPreviewDefectDescription').textContent = description || 'None';
    document.getElementById('adminPreviewConfirmForm').action = '/maintenance/defect-requests/' + data.id + '/confirm-signed';
    var backdrop = document.getElementById('adminPreviewDefectModalBackdrop');
    backdrop.classList.remove('hidden');
    backdrop.classList.add('is-open');
    document.body.style.overflow = 'hidden';
}

function openEditAdminDefectModal(data) {
    openPreviewAdminDefectModal(data);
    switchToAdminEditDefectMode();
}

function switchToAdminEditDefectMode() {
    if (!currentAdminDefectDataset) return;
    var data      = currentAdminDefectDataset;
    var refNo     = data.ref_number  || data.refNumber  || '';
    var vehicleId = data.vehicle_id  || data.vehicleId  || '';
    var dateVal   = data.date        || '';
    var severity  = data.severity    || 'minor';
    var desc      = data.description || '';
    var id        = data.id;
    document.getElementById('adminPreviewDefectViewPanel').classList.add('hidden');
    document.getElementById('adminPreviewDefectViewPanel').style.display = 'none';
    document.getElementById('adminPreviewDefectEditPanel').classList.remove('hidden');
    document.getElementById('adminPreviewDefectEditPanel').style.display = 'flex';
    document.getElementById('adminEditDefectTitle').textContent      = 'Edit Defect Report \u2014 #' + refNo;
    document.getElementById('adminEditDefectForm').action            = '/maintenance/defect-requests/' + id + '/admin-update';
    document.getElementById('adminEditDefectVehicleSelect').value    = vehicleId;
    document.getElementById('adminEditDefectDateField').value        = dateVal;
    document.getElementById('adminEditDefectSeveritySelect').value   = severity;
    document.getElementById('adminEditDefectDescriptionField').value = desc;
    document.getElementById('adminEditDefectError').classList.add('hidden');
}

function switchToAdminViewDefectMode() {
    document.getElementById('adminPreviewDefectEditPanel').classList.add('hidden');
    document.getElementById('adminPreviewDefectEditPanel').style.display = 'none';
    document.getElementById('adminPreviewDefectViewPanel').classList.remove('hidden');
    document.getElementById('adminPreviewDefectViewPanel').style.display = 'flex';
}

function closeAdminPreviewDefectModal() {
    var backdrop = document.getElementById('adminPreviewDefectModalBackdrop');
    backdrop.classList.add('hidden');
    backdrop.classList.remove('is-open');
    document.body.style.overflow = '';
}

function openAdminDeclineDefectModal(defectId) {
    document.getElementById('adminDeclineDefectForm').action = '/maintenance/defect-requests/' + defectId + '/decline';
    document.getElementById('adminDeclineDefectModalBackdrop').classList.remove('hidden');
}
function closeAdminDeclineDefectModal() {
    document.getElementById('adminDeclineDefectModalBackdrop').classList.add('hidden');
}

document.addEventListener('DOMContentLoaded', function() {
    var backdrop = document.getElementById('adminPreviewDefectModalBackdrop');
    if (backdrop) {
        backdrop.addEventListener('click', function(e) {
            if (e.target === backdrop) closeAdminPreviewDefectModal();
        });
    }
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        var b = document.getElementById('adminPreviewDefectModalBackdrop');
        if (b && (b.classList.contains('is-open') || !b.classList.contains('hidden'))) {
            closeAdminPreviewDefectModal();
        }
    }
});
</script>
@endpush
@endsection
