@extends('layouts.app')
@section('title', 'Defect Requests')

@section('content')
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
        <p class="text-sm text-gray-500">Review and approve requests before maintenance begins.</p>
    </div>
    <a href="{{ route('maintenance.index') }}" class="maint-btn-action">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        Maintenance Records
    </a>
</div>

<div class="im-page-action-row mb-4">
    @include('partials.list-filter-open', [
        'action' => route('maintenance.defect-requests'),
        'search' => $search,
        'searchPlaceholder' => 'Search ref. no., driver, or vehicle...',
        'searchLabel' => 'Search defect requests by reference, driver, department, vehicle, or description',
        'liveSearch' => true,
        'liveSearchResults' => '#defectRequestResults',
        'liveSearchDefaults' => ['sort' => 'oldest'],
    ])
        <select name="sort" class="im-filter-select" aria-label="Sort defect requests" onchange="this.form.requestSubmit()">
            @foreach($sortOptions as $value => $label)
                <option value="{{ $value }}" @selected($sort === $value)>{{ $label }}</option>
            @endforeach
        </select>
    @include('partials.list-filter-close', [
        'action' => route('maintenance.defect-requests'),
        'search' => $search,
        'hasActiveFilters' => $sort !== 'oldest',
        'liveSearch' => true,
    ])
</div>

<div id="defectRequestResults">
{{-- STAFF APPROVAL (stored status: awaiting_signature) — full-width --}}
<div class="maint-table-card defect-queue-card">
    <div class="maint-table-card__header">
        <h3>&#128394; {{ __('statuses.staff_approval') }}</h3>
        <span class="maint-badge" style="background:#fffbeb; color:#92400e; border:1px solid #fde68a;">{{ $activeRequests->count() }} ACTIVE</span>
    </div>
    <div class="maint-table-card__scroll defect-queue-scroll w-full">
        <table class="defect-queue-table divide-y divide-gray-200">
            <colgroup>
                <col style="width:9%;">
                <col style="width:19%;">
                <col style="width:12%;">
                <col style="width:9%;">
                <col style="width:11%;">
                <col style="width:13%;">
                <col style="width:11%;">
                <col style="width:16%;">
            </colgroup>
            <thead>
                <tr>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Ref No.</th>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Driver</th>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Severity</th>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Date</th>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Description</th>
                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Status</th>
                    <th class="px-3 py-3 text-right text-xs font-medium uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($activeRequests as $req)
                <tr class="hover:bg-amber-50/40 transition-colors" @if($req->isRevised()) style="background:#FFF8E1; border-left:4px solid #F59E0B;" @endif>
                    <td data-label="Ref No." class="px-3 py-4 text-sm font-bold text-gray-900 whitespace-nowrap overflow-hidden text-ellipsis">{{ $req->ref_number }}</td>
                    <td data-label="Driver" class="px-3 py-4 text-sm text-gray-700">
                        <div class="defect-cell-ellipsis" title="{{ $req->reporter?->name ?? 'Unknown driver' }}">{{ $req->reporter?->name ?? '—' }}</div>
                        <div class="defect-cell-ellipsis defect-driver-department" title="{{ $req->reporter?->department ?: $req->department ?: 'No Department' }}">{{ $req->reporter?->department ?: $req->department ?: 'No Department' }}</div>
                    </td>
                    <td data-label="Vehicle" class="px-3 py-4 text-sm text-gray-700"><div class="defect-cell-ellipsis" title="{{ $req->vehicle?->vehicle_display_identifier ?? 'No vehicle' }}">{{ $req->vehicle?->vehicle_display_identifier ?? '—' }}</div></td>
                    <td data-label="Severity" class="px-3 py-4">
                        @if($req->severity === 'critical')
                            <span class="maint-badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;">Critical</span>
                        @elseif(in_array($req->severity, ['high', 'major'], true))
                            <span class="maint-badge" style="background:#fff7ed; color:#c2410c; border:1px solid #ffedd5;">High</span>
                        @elseif(in_array($req->severity, ['moderate', 'medium']))
                            <span class="maint-badge" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a;">Medium</span>
                        @else
                            <span class="maint-badge" style="background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;">Low</span>
                        @endif
                    </td>
                    <td data-label="Date" class="px-3 py-4 text-sm text-gray-600 whitespace-nowrap">{{ $req->defect_date->format('M d, Y') }}</td>
                    <td data-label="Description" class="defect-queue-description px-3 py-4 text-sm text-gray-700">
                        @if(filled($req->description))
                            <div style="white-space:normal; overflow-wrap:anywhere; max-width:100%;" title="{{ $req->description }}">{{ $req->description }}</div>
                        @endif
                        @if($req->items && $req->items->count())
                            <span class="defect-item-count inline-flex items-center text-[11px] font-semibold text-blue-700 bg-blue-50 px-1.5 py-0.5 rounded border border-blue-200 mt-1">
                                {{ $req->items->count() }} item{{ $req->items->count() > 1 ? 's' : '' }} requested
                            </span>
                        @endif
                    </td>
                    <td data-label="Status" class="defect-queue-status px-3 py-4">
                        @if($req->isRevised())
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-400">Revised</span>
                            <div class="defect-revision-meta mt-1 text-amber-800">
                                <span class="block">Resubmitted</span>
                                <span class="block">{{ $req->resubmitted_at->format('M d, Y g:i A') }}</span>
                            </div>
                            @if($req->feedback)<div class="defect-revision-meta mt-1 text-amber-800">Previous feedback: {!! e($req->feedback) !!}</div>@endif
                        @else
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap">{{ __('statuses.staff_approval') }}</span>
                        @endif
                    </td>
                    <td data-label="Actions" class="px-3 py-4 whitespace-nowrap text-right">
                        <div class="maint-row-actions">

                            {{-- Approval opens the preview; no mutation occurs until its footer confirmation. --}}
                            <button type="button" class="maint-icon-btn maint-icon-btn--approve maint-icon-btn--labeled defect-preview-approve" aria-label="Review and approve" title="Review request"
                                    data-id="{{ $req->defect_report_id }}"
                                    data-status="awaiting_signature"
                                    data-ref_number="{{ $req->ref_number }}"
                                    data-driver_name="{{ $req->reporter?->name ? $req->reporter->name.' - '.($req->reporter->department ?: $req->department ?: 'No Department') : '' }}"
                                    data-vehicle_id="{{ $req->vehicle_id }}"
                                    data-vehicle="{{ $req->vehicle->vehicle_display_identifier ?? '' }}"
                                    data-severity="{{ $req->severity }}"
                                    data-date="{{ $req->defect_date ? $req->defect_date->format('Y-m-d') : '' }}"
                                    data-date_display="{{ $req->defect_date ? $req->defect_date->format('M d, Y') : '' }}"
                                    data-description="{{ $req->description }}"
                                    data-additional_notes="{{ $req->additional_notes ?? '' }}"
                                    data-items="{{ json_encode($req->items ?? []) }}"
                                    onclick="openPreviewAdminDefectModal(this.dataset)">
                                Approve
                            </button>
                            <button type="button"
                                    class="maint-icon-btn maint-icon-btn--cancel maint-icon-btn--labeled defect-staff-action"
                                    data-id="{{ $req->defect_report_id }}"
                                    data-ref_number="{{ $req->ref_number }}"
                                    data-vehicle="{{ $req->vehicle->plate_number ?? $req->vehicle->vehicle_name ?? '' }}"
                                    onclick="openAdminDeclineDefectModal(this.dataset.id, this.dataset.ref_number, this.dataset.vehicle)">
                                Decline
                            </button>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="px-6 py-10 text-center text-sm text-gray-500">{{ $search === '' ? 'No defect requests awaiting staff approval.' : 'No active requests match your search.' }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Declined history is separate from the active staff queue and is view-only. --}}
<div class="maint-table-card defect-queue-card mt-6">
    <div class="maint-table-card__header">
        <h3>Declined History</h3>
        <span class="maint-badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;">{{ $declinedRequests->count() }} DECLINED</span>
    </div>
    <div class="maint-table-card__scroll defect-queue-scroll w-full">
        <table class="defect-queue-table divide-y divide-gray-200">
            <colgroup>
                <col style="width:9%;">
                <col style="width:19%;">
                <col style="width:12%;">
                <col style="width:9%;">
                <col style="width:11%;">
                <col style="width:13%;">
                <col style="width:11%;">
                <col style="width:16%;">
            </colgroup>
            <thead><tr>
                <th class="px-3 py-3 text-left text-xs font-medium uppercase">Ref No.</th>
                <th class="px-3 py-3 text-left text-xs font-medium uppercase">Driver</th>
                <th class="px-3 py-3 text-left text-xs font-medium uppercase">Vehicle</th>
                <th class="px-3 py-3 text-left text-xs font-medium uppercase">Severity</th>
                <th class="px-3 py-3 text-left text-xs font-medium uppercase">Date</th>
                <th class="px-3 py-3 text-left text-xs font-medium uppercase">Description</th>
                <th class="px-3 py-3 text-left text-xs font-medium uppercase">Status</th>
                <th class="px-3 py-3 text-right text-xs font-medium uppercase">Actions</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-200">
            @forelse($declinedRequests as $req)
                <tr style="background:#FFF5F5;">
                    <td data-label="Ref No." class="px-3 py-4 text-sm font-bold">{{ $req->ref_number }}</td>
                    <td data-label="Driver" class="px-3 py-4 text-sm text-gray-700">
                        <div class="defect-cell-ellipsis" title="{{ $req->reporter?->name ?? 'Unknown driver' }}">{{ $req->reporter?->name ?? '—' }}</div>
                        <div class="defect-cell-ellipsis defect-driver-department" title="{{ $req->reporter?->department ?: $req->department ?: 'No Department' }}">{{ $req->reporter?->department ?: $req->department ?: 'No Department' }}</div>
                    </td>
                    <td data-label="Vehicle" class="px-3 py-4 text-sm text-gray-700"><div class="defect-cell-ellipsis" title="{{ $req->vehicle?->vehicle_display_identifier ?? 'No vehicle' }}">{{ $req->vehicle?->vehicle_display_identifier ?? '—' }}</div></td>
                    <td data-label="Severity" class="px-3 py-4 text-sm">{{ $req->severity_label }}</td>
                    <td data-label="Date" class="px-3 py-4 text-sm whitespace-nowrap">{{ $req->defect_date?->format('M d, Y') }}</td>
                    <td data-label="Description" class="px-3 py-4 text-sm text-gray-700"><div class="defect-cell-ellipsis" title="{{ $req->description }}">{{ $req->description ?: '—' }}</div></td>
                    <td data-label="Status" class="px-3 py-4 text-sm">
                        <span class="maint-badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;">Declined</span>
                        @if($req->feedback)<div class="mt-1 text-xs font-semibold text-red-700">Feedback: {!! e($req->feedback) !!}</div>@endif
                    </td>
                    <td data-label="Actions" class="px-3 py-4 text-right">
                        <button type="button" class="maint-icon-btn maint-icon-btn--view" aria-label="View" title="View details"
                                data-id="{{ $req->defect_report_id }}" data-status="rejected" data-ref_number="{{ $req->ref_number }}"
                                data-driver_name="{{ $req->reporter?->name ? $req->reporter->name.' - '.($req->reporter->department ?: $req->department ?: 'No Department') : '' }}" data-vehicle_id="{{ $req->vehicle_id }}"
                                data-vehicle="{{ $req->vehicle->vehicle_display_identifier ?? '' }}" data-severity="{{ $req->severity }}"
                                data-date="{{ $req->defect_date?->format('Y-m-d') }}" data-date_display="{{ $req->defect_date?->format('M d, Y') }}"
                                data-description="{{ $req->description }}" data-additional_notes="{{ $req->additional_notes ?? '' }}"
                                data-items="{{ json_encode($req->items ?? []) }}" onclick="openPreviewAdminDefectModal(this.dataset)">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        </button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="8" class="px-6 py-8 text-center text-sm text-gray-500">{{ $search === '' ? 'No declined defect requests.' : 'No declined requests match your search.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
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
    max-width:660px; max-height:90vh;
    box-shadow:0 20px 60px rgba(15,23,42,0.3);
    overflow:hidden; display:flex; flex-direction:column;
    animation:adModalIn 0.22s ease; margin:auto;
}
#adminPreviewDefectModalContainer.is-editing { max-width:820px; height:min(90vh,720px); }
#adminPreviewDefectEditPanel { min-height:0; overflow:hidden; }
#adminEditDefectForm { flex:1 1 auto !important; min-height:0; overflow:hidden; }
#adminEditDefectForm .ad-modal-body { flex:1 1 auto; min-height:0; overflow-y:auto !important; overscroll-behavior:contain; }
#adminPreviewDefectEditPanel .ad-modal-footer { flex:0 0 auto; position:relative; z-index:3; }
.ad-edit-section { padding:1rem; border:1px solid #e2e8f0; border-radius:0.75rem; background:#fff; margin-bottom:1rem; }
.ad-edit-section:last-child { margin-bottom:0; }
.ad-edit-section__title { display:flex; align-items:center; gap:0.45rem; margin:0 0 0.85rem; color:#1e3a5f; font-size:0.78rem; font-weight:800; letter-spacing:0.045em; text-transform:uppercase; }
.ad-edit-section__title svg { width:1rem; height:1rem; }
.ad-edit-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:1rem; }
.ad-edit-field--full { grid-column:1 / -1; }
.ad-edit-field label { display:block; margin-bottom:0.35rem; color:#334155; font-size:0.75rem; font-weight:700; }
.ad-edit-required { color:#dc2626; }
.ad-edit-field select, .ad-edit-field input, .ad-edit-field textarea { width:100%; min-height:2.65rem; border:1px solid #cbd5e1; border-radius:0.55rem; background:#fff; padding:0.65rem 0.75rem; color:#1f2937; font-size:0.875rem; }
.ad-edit-field textarea { min-height:5.5rem; resize:vertical; }
.ad-edit-field select:focus, .ad-edit-field input:focus, .ad-edit-field textarea:focus { outline:none; border-color:#2563eb; box-shadow:0 0 0 3px rgba(37,99,235,0.12); }
.ad-edit-field .defect-searchable-select__search { padding-left:2.25rem; }
.ad-edit-field .defect-searchable-select__native { height:8.5rem; padding:0.35rem; }
.ad-edit-hint { margin-top:0.3rem; color:#64748b; font-size:0.72rem; }
.ad-edit-readonly { padding:0.75rem; border:1px solid #e2e8f0; border-radius:0.55rem; background:#f8fafc; }
@keyframes adModalIn {
    from { opacity:0; transform:translateY(-14px) scale(0.97); }
    to   { opacity:1; transform:translateY(0) scale(1); }
}
.ad-modal-header { background:#1e3a5f; padding:1.1rem 1.5rem; display:flex; align-items:center; gap:1rem; color:#fff; }
.ad-modal-header img { width:40px; height:40px; object-fit:contain; border-radius:6px; background:#fff; padding:2px; flex-shrink:0; }
.ad-modal-header__info { flex:1; }
.ad-modal-header__caption { font-size:0.68rem; color:rgba(255,255,255,0.78); font-weight:500; letter-spacing:0.04em; text-transform:uppercase; margin-bottom:2px; }
.ad-modal-header__title { font-size:1rem; font-weight:700; color:#fff; letter-spacing:0.02em; line-height:1.25; }
.ad-modal-header__chip { display:inline-flex; align-items:center; width:max-content; padding:0.2rem 0.55rem; border:1px solid rgba(255,255,255,0.4); border-radius:9999px; background:rgba(255,255,255,0.14); color:#fff; font-size:0.72rem; font-weight:700; }
.ad-modal-close-btn { margin-left:auto; background:rgba(255,255,255,0.15); border:1px solid rgba(255,255,255,0.3); border-radius:50%; width:2rem; height:2rem; display:flex; align-items:center; justify-content:center; cursor:pointer; color:#fff; font-size:1rem; line-height:1; transition:background 0.15s; flex-shrink:0; }
.ad-modal-close-btn:hover { background:rgba(255,255,255,0.28); }
.ad-modal-body { padding:1.5rem; overflow-y:auto; font-size:0.875rem; color:#374151; }
.ad-info-card { display:grid; grid-template-columns:1fr 1fr; gap:1rem; background:#f9fafb; padding:1rem; border-radius:0.75rem; border:1px solid #e5e7eb; margin-bottom:1rem; }
.ad-field-label { display:block; font-size:0.7rem; font-weight:600; color:#6b7280; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:2px; }
.ad-field-value { font-weight:600; color:#111827; }
.ad-box-label { display:block; font-size:0.7rem; font-weight:600; color:#6b7280; text-transform:uppercase; letter-spacing:0.04em; margin-bottom:0.25rem; }
.ad-box-content { background:#f3f4f6; padding:0.5rem 0.75rem; border-radius:0.5rem; border:1px solid #e5e7eb; white-space:pre-wrap; min-height:3rem; color:#111827; }

/* Items Needed Section */
.ad-section-header { display:flex; align-items:center; gap:0.5rem; margin-bottom:0.35rem; }
.ad-items-count-badge { display:inline-flex; align-items:center; padding:0.15rem 0.5rem; background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; border-radius:9999px; font-size:0.7rem; font-weight:600; }
.ad-items-table-wrap { background:#ffffff; border:1px solid #e5e7eb; border-radius:0.5rem; overflow-x:auto; max-height:240px; overflow-y:auto; }
.ad-items-table { width:100%; border-collapse:collapse; font-size:0.8125rem; text-align:left; }
.ad-items-table thead { background:#162d4a !important; position:sticky; top:0; z-index:2; }
.ad-items-table th { padding:0.55rem 0.75rem; font-size:0.6875rem; font-weight:700; color:#ffffff !important; text-transform:uppercase; letter-spacing:0.04em; border-bottom:1px solid #294565; white-space:nowrap; }
.ad-items-table td { padding:0.55rem 0.75rem; border-bottom:1px solid #f3f4f6; color:#1f2937; vertical-align:middle; }
.ad-items-table tbody tr:last-child td { border-bottom:none; }
.ad-items-table tfoot { background:#f8fafc; border-top:1.5px solid #e2e8f0; font-weight:600; }
.ad-items-table tfoot td { padding:0.6rem 0.75rem; color:#0f172a; }
.ad-no-items { padding:1.25rem; text-align:center; color:#6b7280; font-size:0.8125rem; background:#f9fafb; border:1px dashed #d1d5db; border-radius:0.5rem; }

.ad-modal-footer { background:#f9fafb; padding:1rem 1.5rem; border-top:1px solid #e5e7eb; display:flex; justify-content:space-between; align-items:center; gap:0.5rem; }
.ad-modal-footer__actions { display:flex; align-items:center; justify-content:flex-end; gap:0.5rem; margin-left:auto; }
.ad-btn-edit { display:inline-flex; align-items:center; gap:0.45rem; padding:0.575rem 1.1rem; background:#2563eb; color:#fff; border:none; border-radius:0.65rem; font-size:0.875rem; font-weight:600; cursor:pointer; box-shadow:0 2px 6px rgba(37,99,235,0.2); transition:background 0.15s; }
.ad-btn-edit:hover { background:#1d4ed8; }
.ad-btn-close { display:inline-flex; align-items:center; padding:0.575rem 1.1rem; background:#fff; color:#374151; border:1.5px solid #d1d5db; border-radius:0.65rem; font-size:0.875rem; font-weight:600; cursor:pointer; transition:all 0.15s; }
.ad-btn-close:hover { background:#f9fafb; border-color:#9ca3af; }
.ad-btn-confirm { display:inline-flex; align-items:center; gap:0.4rem; padding:0.575rem 1.1rem; background:#16a34a; color:#fff; border:none; border-radius:0.65rem; font-size:0.875rem; font-weight:600; cursor:pointer; transition:background 0.15s; }
.ad-btn-confirm:hover { background:#15803d; }
.ad-btn-decline { display:inline-flex; align-items:center; justify-content:center; padding:0.575rem 1.1rem; background:#dc2626; color:#fff; border:1px solid #dc2626; border-radius:0.65rem; font-size:0.875rem; font-weight:600; cursor:pointer; transition:background 0.15s; }
.ad-btn-decline:hover { background:#b91c1c; border-color:#b91c1c; }
.defect-queue-card .defect-queue-table .maint-row-actions > .defect-preview-approve {
    width:auto !important;
    min-width:max-content !important;
    height:auto !important;
    min-height:2.25rem;
    padding:0.45rem 0.8rem !important;
}
.defect-queue-card .defect-queue-table .maint-row-actions > .defect-staff-action {
    width:auto !important;
    min-width:max-content !important;
    height:auto !important;
    min-height:2.25rem;
    padding:0.45rem 0.8rem !important;
}
.defect-queue-card .defect-queue-scroll {
    width:100%;
    max-width:100%;
    overflow-x:auto;
}
.defect-queue-card .defect-queue-table {
    width:100%;
    min-width:1020px;
    table-layout:fixed;
    border-collapse:collapse;
}
.defect-queue-card .defect-queue-table th,
.defect-queue-card .defect-queue-table td {
    min-width:0;
    overflow:hidden;
    padding-left:12px;
    padding-right:12px;
    box-sizing:border-box;
}
.defect-queue-card .defect-queue-table .defect-cell-ellipsis {
    display:block;
    min-width:0;
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
}
.defect-queue-card .defect-driver-department {
    color:#64748b;
    font-size:0.75rem;
    line-height:1.3;
    margin-top:0.2rem;
}
.defect-queue-card .defect-queue-table .maint-row-actions {
    display:flex;
    justify-content:flex-end;
    flex-wrap:nowrap;
    gap:8px;
}
.defect-queue-card .defect-queue-table .defect-queue-status,
.defect-queue-card .defect-queue-table .defect-queue-status > div {
    white-space:normal;
    overflow-wrap:anywhere;
}

/* Responsive Mobile Cards */
@media (max-width: 640px) {
    #adminPreviewDefectModalContainer {
        width: 100%; max-width: 100%; height: 100%; max-height: 100%; border-radius: 0;
    }
    #adminPreviewDefectModalContainer.is-editing { height:100%; max-height:100%; }
    #adminPreviewDefectModalBackdrop { padding:0; }
    .ad-modal-body { flex:1; min-height:0; overflow-y:auto; }
    .ad-modal-footer { flex:none; position:sticky; bottom:0; display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); padding:0.75rem; }
    .ad-modal-footer__actions { display:contents; }
    .ad-modal-footer > button, .ad-modal-footer__actions > button, .ad-modal-footer__actions > form, .ad-modal-footer__actions > form > button { width:100%; min-width:0; min-height:44px; white-space:nowrap; justify-content:center; }
    .ad-info-card { grid-template-columns: 1fr; }
    .ad-edit-grid { grid-template-columns:1fr; }
    .ad-edit-field--full { grid-column:auto; }
    .ad-items-table thead { display: none; }
    .ad-items-table, .ad-items-table tbody, .ad-items-table tr, .ad-items-table td {
        display: block; width: 100%;
    }
    .ad-items-table tbody tr {
        background: #ffffff; border: 1px solid #e5e7eb; border-radius: 0.5rem;
        margin-bottom: 0.625rem; padding: 0.625rem 0.75rem;
    }
    .ad-items-table td {
        display: flex; justify-content: space-between; align-items: baseline;
        padding: 0.3rem 0; border-bottom: 1px dashed #f3f4f6;
    }
    .ad-items-table td:last-child { border-bottom: none; }
    .ad-items-table td::before {
        content: attr(data-label); font-size: 0.6875rem; font-weight: 600;
        color: #6b7280; text-transform: uppercase; margin-right: 0.5rem; flex-shrink: 0;
    }
    .ad-items-table tfoot { display: block; border-top: none; background: transparent; }
    .ad-items-table tfoot tr {
        display: block; background: #f0fdf4; border: 1px solid #bbf7d0;
        border-radius: 0.5rem; padding: 0.625rem 0.75rem; margin-top: 0.5rem;
    }
    .ad-items-table tfoot td {
        display: flex; justify-content: space-between; padding: 0;
        color: #166534; font-weight: 700;
    }
    .ad-items-table tfoot td::before {
        content: attr(data-label); font-size: 0.75rem; font-weight: 700;
        color: #166534; text-transform: uppercase;
    }
}
</style>

<!-- Preview / Edit Modal -->
<div class="hidden" id="adminPreviewDefectModalBackdrop">
    <div id="adminPreviewDefectModalContainer" role="dialog" aria-modal="true" aria-labelledby="adminPreviewDefectTitle">

        <!-- VIEW MODE -->
        <div id="adminPreviewDefectViewPanel" style="display:flex;flex-direction:column;height:100%;">
            <div class="ad-modal-header">
                <img src="{{ asset('images/orglogo.png') }}" alt="Logo">
                <div class="ad-modal-header__info">
                    <div class="ad-modal-header__caption">MUNICIPALITY OF CARMEN &mdash; MAINTENANCE</div>
                    <div class="ad-modal-header__title" id="adminPreviewDefectTitle">Defect Request Details</div>
                    <div class="ad-modal-header__chip" id="adminPreviewDefectRef">MRF-0000</div>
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
                    <div>
                        <span class="ad-field-label">Status</span>
                        <span class="ad-field-value" id="adminPreviewDefectStatus">&mdash;</span>
                    </div>
                </div>
                <div style="margin-bottom:1rem;">
                    <span class="ad-box-label">Description</span>
                    <div class="ad-box-content" id="adminPreviewDefectDescription">&mdash;</div>
                </div>

                {{-- NEW: ITEMS NEEDED SECTION --}}
                <div style="margin-bottom:1rem;">
                    <div class="ad-section-header">
                        <span class="ad-box-label" style="margin-bottom:0;">Items Needed</span>
                        <span class="ad-items-count-badge" id="adminPreviewDefectItemsCountBadge">0 items</span>
                    </div>
                    <div id="adminPreviewDefectItemsWrapper">
                        <div class="ad-no-items">No items listed</div>
                    </div>
                </div>

                {{-- NEW: ADDITIONAL NOTES (Shown only if request has notes) --}}
                <div id="adminPreviewDefectNotesSection" style="margin-bottom:1rem; display:none;">
                    <span class="ad-box-label">Additional Notes</span>
                    <div class="ad-box-content" id="adminPreviewDefectNotes"></div>
                </div>
            </div>
            <div class="ad-modal-footer" id="adminPreviewDefectFooter">
                <div class="ad-modal-footer__actions">
                    <button type="button" id="adminPreviewCloseButton" onclick="closeAdminPreviewDefectModal()" class="ad-btn-close">Close</button>
                    <button type="button" id="adminPreviewEditButton" onclick="switchToAdminEditDefectMode()" class="ad-btn-edit">Edit</button>
                    <form method="POST" id="adminPreviewConfirmForm" action="" class="confirm-action" style="display:inline;margin:0;"
                          data-confirm-title="Approve this request?"
                          data-confirm-message="A maintenance record will be created with an Unpaid status."
                          data-confirm-text="Approve" data-cancel-text="Cancel" data-confirm-variant="success">
                        @csrf @method('PATCH')
                        <button type="submit" class="ad-btn-confirm">
                            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Approve
                        </button>
                    </form>
                    <button type="button" id="adminPreviewDeclineButton" onclick="declineCurrentAdminDefect()" class="ad-btn-decline">Decline</button>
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
                    <div style="margin-top:2px;font-size:0.72rem;color:rgba(255,255,255,0.78);">Update the defect details, then review the requested items.</div>
                </div>
                <button type="button" onclick="switchToAdminViewDefectMode()" class="ad-modal-close-btn" aria-label="Close">&#10005;</button>
            </div>
            <form method="POST" id="adminEditDefectForm" action="" style="display:flex;flex-direction:column;flex:1;margin:0;">
                @csrf @method('PUT')
                <div class="ad-modal-body" style="background:#f8fafc;">
                    <div id="adminEditDefectError" class="hidden mb-3 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800"></div>
                    <div class="defect-stepper" aria-label="Edit progress">
                        <div class="defect-stepper__item is-active" id="adminEditStepPill1"><span class="defect-stepper__num">1</span><span class="defect-stepper__name">Details</span></div>
                        <div class="defect-stepper__line" id="adminEditStepperLine"></div>
                        <div class="defect-stepper__item" id="adminEditStepPill2"><span class="defect-stepper__num">2</span><span class="defect-stepper__name">Items</span></div>
                    </div>
                    <div id="adminEditDefectStep1" class="defect-step ad-edit-section">
                        <h4 class="ad-edit-section__title">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            Defect Details
                        </h4>
                        <div class="ad-edit-grid">
                            <div class="ad-edit-field ad-edit-field--full">
                                <label for="adminEditDefectVehicleField">Plate / Serial No.</label>
                                <input type="text" id="adminEditDefectVehicleField" readonly tabindex="-1" style="background:#f1f5f9;cursor:not-allowed;">
                                <p class="ad-edit-hint">The vehicle is locked to this defect request.</p>
                            </div>
                            <div class="ad-edit-field">
                                <label for="adminEditDefectDateField">Date</label>
                                <input type="date" id="adminEditDefectDateField" readonly tabindex="-1" style="background:#f1f5f9;cursor:not-allowed;">
                                <p class="defect-lock-hint">The observed date is locked to this defect request.</p>
                            </div>
                            <div class="ad-edit-field">
                                <label>Office / Department</label>
                                <input type="text" value="{{ auth()->user()->department ?: 'General Department' }}" readonly tabindex="-1" style="background:#f1f5f9;">
                                <p class="ad-edit-hint">Auto-filled from your account.</p>
                            </div>
                            <div class="ad-edit-field ad-edit-field--full">
                                <label>Severity <span class="ad-edit-required">*</span></label>
                                <select name="severity" id="adminEditDefectSeveritySelect" required class="hidden" aria-hidden="true">
                                    <option value="minor">Minor &mdash; Small issue, operational</option>
                                    <option value="moderate">Moderate &mdash; Needs attention soon</option>
                                    <option value="high">High &mdash; Affects operation</option>
                                    <option value="critical">Critical &mdash; Unsafe, immediate repair needed</option>
                                </select>
                                <div class="defect-severity-pills" id="adminEditSeverityPills" role="radiogroup" aria-label="Defect severity">
                                    <button type="button" class="defect-pill defect-pill--low" data-value="minor" role="radio" aria-checked="false"><span class="defect-pill__indicator"></span><span class="defect-pill__title">Minor</span><span class="defect-pill__desc">operational</span></button>
                                    <button type="button" class="defect-pill defect-pill--medium" data-value="moderate" role="radio" aria-checked="false"><span class="defect-pill__indicator"></span><span class="defect-pill__title">Moderate</span><span class="defect-pill__desc">attention soon</span></button>
                                    <button type="button" class="defect-pill defect-pill--high" data-value="high" role="radio" aria-checked="false"><span class="defect-pill__indicator"></span><span class="defect-pill__title">High</span><span class="defect-pill__desc">affects operation</span></button>
                                    <button type="button" class="defect-pill defect-pill--critical" data-value="critical" role="radio" aria-checked="false"><span class="defect-pill__indicator"></span><span class="defect-pill__title">Critical</span><span class="defect-pill__desc">unsafe / unusable</span></button>
                                </div>
                            </div>
                            <div class="ad-edit-field ad-edit-field--full">
                                <label for="adminEditDefectDescriptionField">Description / Kind of Defect <span class="text-gray-400 font-normal text-xs">(optional)</span></label>
                                <textarea name="description" id="adminEditDefectDescriptionField" rows="4" placeholder="Describe the vehicle defect"></textarea>
                                <p class="ad-edit-hint">Short description or summary of the problem.</p>
                            </div>
                        </div>
                    </div>
                    <div id="adminEditDefectStep2" class="defect-step ad-edit-section hidden">
                        <h4 class="ad-edit-section__title">Requested Items <span style="color:#64748b;font-weight:600;text-transform:none;letter-spacing:0;">(read only)</span></h4>
                        <p class="ad-edit-hint" style="margin:-0.45rem 0 0.8rem;">Items remain unchanged because Staff editing only updates the defect details.</p>
                        <div class="ad-edit-readonly" id="adminEditDefectItemsWrapper"><div class="ad-no-items">No items listed</div></div>
                    </div>
                </div>
                <div class="ad-modal-footer defect-modal__footer" style="justify-content:flex-end;">
                    <button type="button" onclick="switchToAdminViewDefectMode()" class="ad-btn-close">Cancel</button>
                    <button type="button" id="adminEditContinueButton" onclick="adminEditGoToStep(2)" class="ad-btn-edit">Continue &rarr;</button>
                    <button type="button" id="adminEditBackButton" onclick="adminEditGoToStep(1)" class="ad-btn-close hidden">&larr; Back</button>
                    <button type="submit" id="adminEditSaveButton" class="ad-btn-edit hidden">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Shared Feedback / Reason Modal (Decline & Delete for All Roles) --}}
@include('partials._feedback_modal')
@include('maintenance._job-order-download')

@push('scripts')
<script>
var currentAdminDefectDataset = null;

function renderAdminDefectSeverityPill(severity) {
    var s = (severity || 'minor').toLowerCase();
    if (s === 'critical') {
        return '<span class="maint-badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; font-size:0.75rem; padding:0.15rem 0.5rem; display:inline-flex; align-items:center;">🔴 Critical</span>';
    } else if (s === 'high') {
        return '<span class="maint-badge" style="background:#fff7ed; color:#c2410c; border:1px solid #ffedd5; font-size:0.75rem; padding:0.15rem 0.5rem; display:inline-flex; align-items:center;">🟠 High</span>';
    } else if (s === 'moderate' || s === 'medium') {
        return '<span class="maint-badge" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a; font-size:0.75rem; padding:0.15rem 0.5rem; display:inline-flex; align-items:center;">🟡 Medium</span>';
    } else {
        return '<span class="maint-badge" style="background:#f0fdf4; color:#166534; border:1px solid #bbf7d0; font-size:0.75rem; padding:0.15rem 0.5rem; display:inline-flex; align-items:center;">🟢 Low</span>';
    }
}

function escapeAdminDefectHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function renderAdminDefectItemsTable(items, wrapperId, badgeId) {
    var wrapper = document.getElementById(wrapperId);
    var badge = document.getElementById(badgeId);
    if (!wrapper) return;

    var itemsList = items;
    if (typeof itemsList === 'string') {
        try {
            itemsList = JSON.parse(itemsList);
        } catch (e) {
            itemsList = [];
        }
    }
    if (!Array.isArray(itemsList)) itemsList = [];

    var count = itemsList.length;
    if (badge) {
        badge.textContent = count === 1 ? '1 item' : (count + ' items');
    }

    if (count === 0) {
        wrapper.innerHTML = '<div class="ad-no-items">No items listed</div>';
        return;
    }

    var hasAnyCost = false;
    var totalCost = 0;

    var rowsHtml = '';
    itemsList.forEach(function(item) {
        var qty = (item.quantity !== undefined && item.quantity !== null && item.quantity !== '') ? item.quantity : '\u2014';
        var unit = (item.unit && String(item.unit).trim()) ? item.unit : '\u2014';
        var particulars = (item.particulars && String(item.particulars).trim()) ? item.particulars : '\u2014';
        var remarks = (item.remarks && String(item.remarks).trim()) ? item.remarks : '\u2014';

        var costDisplay = '\u2014';
        if (item.estimated_cost !== null && item.estimated_cost !== undefined && item.estimated_cost !== '' && !isNaN(item.estimated_cost)) {
            var numCost = parseFloat(item.estimated_cost);
            if (numCost > 0) {
                hasAnyCost = true;
                totalCost += numCost;
                costDisplay = '\u20B1' + numCost.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
        }

        rowsHtml += '<tr>' +
            '<td data-label="QTY" style="font-weight:600; width:65px;">' + escapeAdminDefectHtml(qty) + '</td>' +
            '<td data-label="UNIT" style="color:#4b5563; width:75px;">' + escapeAdminDefectHtml(unit) + '</td>' +
            '<td data-label="PARTICULARS" style="font-weight:500;">' + escapeAdminDefectHtml(particulars) + '</td>' +
            '<td data-label="EST. COST" style="white-space:nowrap; width:115px;">' + costDisplay + '</td>' +
            '<td data-label="REMARKS" style="color:#6b7280;">' + escapeAdminDefectHtml(remarks) + '</td>' +
        '</tr>';
    });

    var footHtml = '';
    if (hasAnyCost) {
        var formattedTotal = '\u20B1' + totalCost.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        footHtml = '<tfoot><tr>' +
            '<td colspan="3" data-label="Total" style="text-align:right; font-weight:700;">Total estimated cost:</td>' +
            '<td colspan="2" data-label="Total Est. Cost" style="font-weight:700; color:#166534; white-space:nowrap;">' + formattedTotal + '</td>' +
        '</tr></tfoot>';
    }

    wrapper.innerHTML = '<div class="ad-items-table-wrap">' +
        '<table class="ad-items-table" data-sticky-table="off">' +
            '<thead><tr>' +
                '<th style="width:65px;">QTY</th>' +
                '<th style="width:75px;">UNIT</th>' +
                '<th>PARTICULARS</th>' +
                '<th style="width:115px;">EST. COST</th>' +
                '<th>REMARKS</th>' +
            '</tr></thead>' +
            '<tbody>' + rowsHtml + '</tbody>' +
            footHtml +
        '</table>' +
    '</div>';
}

function openPreviewAdminDefectModal(data) {
    currentAdminDefectDataset = data;
    switchToAdminViewDefectMode();
    var rawRef      = data.ref_number   || data.refNumber   || '';
    var refNo       = String(rawRef).replace(/^#/, '');
    var driver      = data.driver_name  || data.driverName  || '';
    var vehicle     = data.vehicle      || '';
    var severity    = data.severity     || 'minor';
    var dateDisp    = data.date_display || data.dateDisplay || data.date || '';
    var description = data.description  || '';
    var notes       = data.additional_notes || data.additionalNotes || '';

    document.getElementById('adminPreviewDefectRef').textContent         = refNo || 'MRF';
    document.getElementById('adminPreviewDefectDriver').textContent      = driver || '\u2014';
    document.getElementById('adminPreviewDefectVehicle').textContent     = vehicle || '\u2014';
    document.getElementById('adminPreviewDefectSeverity').innerHTML       = renderAdminDefectSeverityPill(severity);
    document.getElementById('adminPreviewDefectDate').textContent        = dateDisp || '\u2014';
    document.getElementById('adminPreviewDefectStatus').textContent      = data.status === 'rejected' ? 'Declined' : 'Staff Approval';
    document.getElementById('adminPreviewDefectDescription').textContent = description || 'None';

    // Render Items Needed
    renderAdminDefectItemsTable(data.items, 'adminPreviewDefectItemsWrapper', 'adminPreviewDefectItemsCountBadge');

    // Render Additional Notes
    var notesSec = document.getElementById('adminPreviewDefectNotesSection');
    var notesEl  = document.getElementById('adminPreviewDefectNotes');
    if (notesSec && notesEl) {
        if (notes && String(notes).trim()) {
            notesEl.textContent = String(notes).trim();
            notesSec.style.display = 'block';
        } else {
            notesEl.textContent = '';
            notesSec.style.display = 'none';
        }
    }

    // Fallback fetch if items not present in dataset
    if ((!data.items || (Array.isArray(data.items) && data.items.length === 0)) && data.id) {
        fetch('/maintenance/defect-requests/' + data.id + '/show')
            .then(function(res) { return res.ok ? res.json() : null; })
            .then(function(defect) {
                if (defect && defect.items && defect.items.length) {
                    renderAdminDefectItemsTable(defect.items, 'adminPreviewDefectItemsWrapper', 'adminPreviewDefectItemsCountBadge');
                }
                if (defect && defect.additional_notes && defect.additional_notes.trim()) {
                    if (notesSec && notesEl) {
                        notesEl.textContent = defect.additional_notes.trim();
                        notesSec.style.display = 'block';
                    }
                }
            })
            .catch(function() {});
    }

    document.getElementById('adminPreviewConfirmForm').action = '/maintenance/defect-requests/' + data.id + '/confirm-signed';
    var isDeclined = data.status === 'rejected';
    var editButton = document.getElementById('adminPreviewEditButton');
    var closeButton = document.getElementById('adminPreviewCloseButton');
    var declineButton = document.getElementById('adminPreviewDeclineButton');
    var confirmForm = document.getElementById('adminPreviewConfirmForm');
    var footer = document.getElementById('adminPreviewDefectFooter');
    if (editButton) editButton.style.display = isDeclined ? 'none' : '';
    if (closeButton) closeButton.style.display = '';
    if (declineButton) declineButton.style.display = isDeclined ? 'none' : '';
    if (confirmForm) confirmForm.style.display = isDeclined ? 'none' : 'inline';
    if (footer) footer.style.display = isDeclined ? 'none' : '';
    var backdrop = document.getElementById('adminPreviewDefectModalBackdrop');
    backdrop.classList.remove('hidden');
    backdrop.classList.add('is-open');
    document.body.style.overflow = 'hidden';
}

function declineCurrentAdminDefect() {
    if (!currentAdminDefectDataset || currentAdminDefectDataset.status === 'rejected') return;
    var data = currentAdminDefectDataset;
    closeAdminPreviewDefectModal();
    openAdminDeclineDefectModal(data.id, data.ref_number || data.refNumber || '', data.vehicle || '');
}

function openEditAdminDefectModal(data) {
    openPreviewAdminDefectModal(data);
    switchToAdminEditDefectMode();
}

function adminEditSelectSeverity(value) {
    var select = document.getElementById('adminEditDefectSeveritySelect');
    var validValue = ['minor', 'moderate', 'high', 'critical'].includes(value) ? value : '';
    select.value = validValue;
    document.querySelectorAll('#adminEditSeverityPills .defect-pill').forEach(function(pill) {
        var selected = pill.dataset.value === validValue;
        pill.classList.toggle('is-selected', selected);
        pill.setAttribute('aria-checked', selected ? 'true' : 'false');
    });
}

function adminEditGoToStep(step) {
    var error = document.getElementById('adminEditDefectError');
    if (step === 2) {
        if (!document.getElementById('adminEditDefectSeveritySelect').value) {
            error.textContent = 'Please select a valid severity before continuing.';
            error.classList.remove('hidden');
            return;
        }
    }
    error.classList.add('hidden');
    var onItems = step === 2;
    document.getElementById('adminEditDefectStep1').classList.toggle('hidden', onItems);
    document.getElementById('adminEditDefectStep2').classList.toggle('hidden', !onItems);
    document.getElementById('adminEditStepPill1').classList.toggle('is-active', !onItems);
    document.getElementById('adminEditStepPill2').classList.toggle('is-active', onItems);
    document.getElementById('adminEditStepperLine').classList.toggle('is-complete', onItems);
    document.getElementById('adminEditContinueButton').classList.toggle('hidden', onItems);
    document.getElementById('adminEditBackButton').classList.toggle('hidden', !onItems);
    document.getElementById('adminEditSaveButton').classList.toggle('hidden', !onItems);
}

function switchToAdminEditDefectMode() {
    if (!currentAdminDefectDataset) return;
    if (currentAdminDefectDataset.status === 'rejected') return;
    var data      = currentAdminDefectDataset;
    var refNo     = data.ref_number  || data.refNumber  || '';
    var vehicle   = data.vehicle     || '';
    var dateVal   = data.date        || '';
    var severity  = data.severity    || 'minor';
    var desc      = data.description || '';
    var id        = data.id;
    document.getElementById('adminPreviewDefectViewPanel').classList.add('hidden');
    document.getElementById('adminPreviewDefectViewPanel').style.display = 'none';
    document.getElementById('adminPreviewDefectEditPanel').classList.remove('hidden');
    document.getElementById('adminPreviewDefectEditPanel').style.display = 'flex';
    document.getElementById('adminPreviewDefectModalContainer').classList.add('is-editing');
    document.getElementById('adminEditDefectTitle').textContent      = 'Edit Defect Report \u2014 #' + refNo;
    document.getElementById('adminEditDefectForm').action            = '/maintenance/defect-requests/' + id + '/admin-update';
    document.getElementById('adminEditDefectVehicleField').value     = vehicle;
    document.getElementById('adminEditDefectDateField').value        = dateVal;
    adminEditSelectSeverity(severity);
    document.getElementById('adminEditDefectDescriptionField').value = desc;
    renderAdminDefectItemsTable(data.items, 'adminEditDefectItemsWrapper');
    document.getElementById('adminEditDefectError').classList.add('hidden');
    adminEditGoToStep(1);
}

function switchToAdminViewDefectMode() {
    document.getElementById('adminPreviewDefectModalContainer').classList.remove('is-editing');
    document.getElementById('adminPreviewDefectEditPanel').classList.add('hidden');
    document.getElementById('adminPreviewDefectEditPanel').style.display = 'none';
    document.getElementById('adminPreviewDefectViewPanel').classList.remove('hidden');
    document.getElementById('adminPreviewDefectViewPanel').style.display = 'flex';
}

function closeAdminPreviewDefectModal() {
    var backdrop = document.getElementById('adminPreviewDefectModalBackdrop');
    document.getElementById('adminPreviewDefectModalContainer').classList.remove('is-editing');
    backdrop.classList.add('hidden');
    backdrop.classList.remove('is-open');
    document.body.style.overflow = '';
}


document.addEventListener('DOMContentLoaded', function() {
    var backdrop = document.getElementById('adminPreviewDefectModalBackdrop');
    if (backdrop) {
        backdrop.addEventListener('click', function(e) {
            if (e.target === backdrop) closeAdminPreviewDefectModal();
        });
    }
    document.querySelectorAll('#adminEditSeverityPills .defect-pill').forEach(function(pill) {
        pill.addEventListener('click', function() { adminEditSelectSeverity(this.dataset.value); });
    });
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
