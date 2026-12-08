@extends('layouts.app')
@section('title', 'Defects')

@section('content')
<style>
.defect-row--declined > td { background:#FFF5F5; }
.defect-row--revised > td { background:#FFF8E1; }
.defect-row--revised > td:first-child { border-left:4px solid #F59E0B; }
.defect-status-detail { display:block; margin-top:.3rem; font-size:.72rem; font-weight:600; white-space:normal; }
.defect-status-detail--declined { color:#B91C1C; }
.defect-status-detail--revised { color:#92400E; }
.maint-table-card__scroll > table.defect-list-table {
    width:100%;
    min-width:760px;
    table-layout:fixed;
}
.defect-list-table th,
.defect-list-table td { min-width:0; }
.defect-list-table td:nth-last-child(2) {
    white-space:normal;
    overflow-wrap:anywhere;
}
.defect-list-table .maint-row-actions { gap:.5rem; flex-wrap:nowrap; }
.defect-list-table .maint-icon-btn { width:1.85rem; height:1.85rem; padding:.32rem; }
.defect-list-table .dept-head-review-action {
    width:auto !important;
    min-width:max-content !important;
    min-height:2.25rem;
    padding:.45rem .8rem !important;
}
@media (min-width:1180px) {
    .maint-table-card__scroll > table.defect-list-table { min-width:0; }
}
@media (max-width:640px) {
    .defect-list-table.im-mobile-cards td.defect-status-cell--detailed {
        display:block !important;
        text-align:left !important;
    }
    .defect-list-table.im-mobile-cards td.defect-status-cell--detailed::before {
        display:block;
        margin-bottom:.45rem;
    }
    .defect-list-table.im-mobile-cards td.defect-status-cell--detailed > * {
        width:max-content;
        max-width:100%;
    }
    .defect-list-table.im-mobile-cards td.defect-status-cell--detailed .defect-status-detail {
        width:100%;
        max-width:100%;
        margin-top:.45rem;
        line-height:1.45;
        text-align:left;
        overflow-wrap:anywhere;
    }
    .defect-list-table.im-mobile-cards .maint-row-actions > .dept-head-review-action {
        width:auto !important;
        min-width:max-content !important;
        padding:.55rem .8rem !important;
    }
}
</style>
@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Page Header (Same navy card as Driver Defects) --}}
<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">Defects</h2>
        <p class="text-sm text-gray-500">Report vehicle defects, specify required repair materials, and track resolution status.</p>
    </div>
    <div class="im-page-header__actions flex items-center gap-3">
        @if(auth()->user()->hasAnyRole(['driver', 'department_head']))
            <button type="button" id="openReportDefectBtn" class="im-filter-btn im-filter-btn--primary maint-search-btn inline-flex items-center justify-center rounded-md border border-transparent px-3 py-2 text-sm font-medium text-white shadow-sm gap-1.5 flex-shrink-0 whitespace-nowrap">
                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                Report Defect
            </button>
        @endif
        <a href="{{ route('driver.defects.archived') }}" class="maint-btn-action">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
            Archived
        </a>
        <a href="{{ route('driver.my-vehicles') }}" class="maint-btn-action">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/></svg>
            My Vehicles
        </a>
    </div>
</div>

@include('partials.list-filter-open', [
    'action' => route('driver.defects.index'),
    'search' => $search ?? '',
    'searchPlaceholder' => 'Search ref no. or plate no...',
    'liveSearch' => true,
    'liveSearchResults' => '#defectsLiveResults',
    'liveRefresh' => 30000,
    'liveRefreshSync' => '.im-status-filter-row',
    'liveSearchDefaults' => ['filter' => 'all', 'severity' => ''],
])
    <select name="filter" onchange="this.form.requestSubmit()" class="im-filter-select" aria-label="Defect status">
        <option value="all" @selected(($currentFilter ?? 'all') === 'all')>All Statuses</option>
        <option value="pending" @selected(($currentFilter ?? '') === 'pending')>Pending Approval</option>
        <option value="in_progress" @selected(($currentFilter ?? '') === 'in_progress')>{{ __('statuses.staff_approval') }}</option>
        <option value="declined" @selected(($currentFilter ?? '') === 'declined')>Declined</option>
        <option value="completed" @selected(($currentFilter ?? '') === 'completed')>Completed</option>
        <option value="retracted" @selected(($currentFilter ?? '') === 'retracted')>Retracted</option>
    </select>
    <select name="severity" onchange="this.form.requestSubmit()" class="im-filter-select" aria-label="Defect severity">
        <option value="">All Severities</option>
        <option value="low" @selected(($severityFilter ?? '') === 'low')>Low</option>
        <option value="medium" @selected(($severityFilter ?? '') === 'medium')>Medium</option>
        <option value="critical" @selected(($severityFilter ?? '') === 'critical')>Critical</option>
    </select>
@include('partials.list-filter-close', [
    'action' => route('driver.defects.index'),
    'search' => $search ?? '',
    'clearUrl' => route('driver.defects.index'),
    'liveSearch' => true,
    'hasActiveFilters' => (($currentFilter ?? 'all') !== 'all') || filled($severityFilter ?? ''),
    'showArchiveButton' => false,
])

{{-- Small Filter Chips Above Table --}}
<div class="im-status-filter-row flex items-center gap-2 mb-4 flex-wrap">
    <a href="{{ route('driver.defects.index', array_merge(request()->except('filter'), ['filter' => 'all'])) }}"
       class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold transition-colors {{ ($currentFilter ?? 'all') === 'all' ? 'bg-slate-800 text-white shadow-sm' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200' }}">
        All
        <span class="ml-1.5 px-1.5 py-0.2 rounded-full text-[10px] {{ ($currentFilter ?? 'all') === 'all' ? 'bg-slate-700 text-white' : 'bg-slate-200 text-slate-800' }}">{{ $allCount ?? 0 }}</span>
    </a>
    <a href="{{ route('driver.defects.index', array_merge(request()->except('filter'), ['filter' => 'pending'])) }}"
       class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold transition-colors {{ ($currentFilter ?? '') === 'pending' ? 'bg-slate-800 text-white shadow-sm' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200' }}">
        Pending Approval
        <span class="ml-1.5 px-1.5 py-0.2 rounded-full text-[10px] {{ ($currentFilter ?? '') === 'pending' ? 'bg-slate-700 text-white' : 'bg-slate-200 text-slate-800' }}">{{ $pendingCount ?? 0 }}</span>
    </a>
    <a href="{{ route('driver.defects.index', array_merge(request()->except('filter'), ['filter' => 'in_progress'])) }}"
       class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold transition-colors {{ ($currentFilter ?? '') === 'in_progress' ? 'bg-slate-800 text-white shadow-sm' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200' }}">
        {{ __('statuses.staff_approval') }}
        <span class="ml-1.5 px-1.5 py-0.2 rounded-full text-[10px] {{ ($currentFilter ?? '') === 'in_progress' ? 'bg-slate-700 text-white' : 'bg-slate-200 text-slate-800' }}">{{ $inProgressCount ?? 0 }}</span>
    </a>
    <a href="{{ route('driver.defects.index', array_merge(request()->except('filter'), ['filter' => 'completed'])) }}"
       class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold transition-colors {{ ($currentFilter ?? '') === 'completed' ? 'bg-slate-800 text-white shadow-sm' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200' }}">
        Completed
        <span class="ml-1.5 px-1.5 py-0.2 rounded-full text-[10px] {{ ($currentFilter ?? '') === 'completed' ? 'bg-slate-700 text-white' : 'bg-slate-200 text-slate-800' }}">{{ $completedCount ?? 0 }}</span>
    </a>
    <a href="{{ route('driver.defects.index', array_merge(request()->except('filter'), ['filter' => 'declined'])) }}"
       class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold transition-colors {{ ($currentFilter ?? '') === 'declined' ? 'bg-slate-800 text-white shadow-sm' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200' }}">
        Declined
        <span class="ml-1.5 px-1.5 py-0.2 rounded-full text-[10px] {{ ($currentFilter ?? '') === 'declined' ? 'bg-slate-700 text-white' : 'bg-slate-200 text-slate-800' }}">{{ $declinedCount ?? 0 }}</span>
    </a>
    <a href="{{ route('driver.defects.index', array_merge(request()->except('filter'), ['filter' => 'retracted'])) }}"
       class="inline-flex items-center px-3 py-1.5 rounded-full text-xs font-semibold transition-colors {{ ($currentFilter ?? '') === 'retracted' ? 'bg-slate-800 text-white shadow-sm' : 'bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200' }}">
        Retracted
        <span class="ml-1.5 px-1.5 py-0.2 rounded-full text-[10px] {{ ($currentFilter ?? '') === 'retracted' ? 'bg-slate-700 text-white' : 'bg-slate-200 text-slate-800' }}">{{ $retractedCount ?? 0 }}</span>
    </a>
</div>

{{-- Full-width Defect Reports Table --}}
<div id="defectsLiveResults" class="w-full">
    <div class="maint-table-card">
        <div class="maint-table-card__scroll overflow-x-auto w-full">
            <table class="defect-list-table im-mobile-cards min-w-full divide-y divide-gray-200">
                @if(!empty($isDepartmentHead))
                    <colgroup>
                        <col style="width:9%"><col style="width:12%"><col style="width:15%"><col style="width:9%">
                        <col style="width:12%"><col style="width:16%"><col style="width:27%">
                    </colgroup>
                @else
                    <colgroup>
                        <col style="width:12%"><col style="width:21%"><col style="width:12%">
                        <col style="width:15%"><col style="width:23%"><col style="width:17%">
                    </colgroup>
                @endif
                <thead>
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Ref No.</th>
                        @if(!empty($isDepartmentHead))
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Driver</th>
                        @endif
                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Severity</th>
                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Date Observed</th>
                        <th class="px-4 py-3 text-center text-xs font-medium uppercase tracking-wider">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody id="defectsTableBody" class="bg-white divide-y divide-gray-200">
                    @include('driver.defects._table_body')
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Report Defect Modal (Create & Edit) --}}
@include('driver.defects._modal')

{{-- Defect Request Details View Modal --}}
@include('driver.defects._view_modal')

{{-- Shared Feedback / Reason Modal (Decline & Delete for All Roles) --}}
@include('partials._feedback_modal')

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('live-search:updated', function (event) {
        const badge = document.getElementById('pending-defect-badge');
        const updatedBadge = event.detail?.responseDocument?.getElementById('pending-defect-badge');
        if (!badge || !updatedBadge) return;

        badge.textContent = updatedBadge.textContent;
        badge.setAttribute('aria-label', updatedBadge.getAttribute('aria-label'));
        badge.classList.toggle('hidden', updatedBadge.classList.contains('hidden'));
    });
    const isDeptHead = {{ !empty($isDepartmentHead) ? 'true' : 'false' }};
    const driverVehicleMap = @json($driverVehicleMap ?? []);

    // ── DOM ELEMENTS ──
    const modal = document.getElementById('reportDefectModal');
    const openBtn = document.getElementById('openReportDefectBtn');
    const closeBtn = document.getElementById('closeDefectModalBtn');
    const cancelBtn = document.getElementById('defectCancelBtn');
    const backdrop = document.getElementById('defectModalBackdrop');
    const form = document.getElementById('reportDefectForm');

    // Steps
    const step1 = document.getElementById('defectStep1');
    const step2 = document.getElementById('defectStep2');
    const stepPill1 = document.getElementById('stepPill1');
    const stepPill2 = document.getElementById('stepPill2');
    const stepperLine = document.getElementById('stepperLine');
    const continueBtn = document.getElementById('defectContinueBtn');
    const backBtn = document.getElementById('defectBackBtn');
    const submitBtn = document.getElementById('defectSubmitBtn');
    const submitSpinner = document.getElementById('defectSubmitSpinner');
    const submitText = document.getElementById('defectSubmitText');
    const editStep1Link = document.getElementById('editStep1Link');

    // Header & Summary elements
    const headerPlateChip = document.getElementById('defectModalPlateChip');
    const headerPlateText = document.getElementById('defectModalPlateChipText');
    const summaryDriverChip = document.getElementById('summaryDriverChip');
    const summaryDriverVal = document.getElementById('summaryDriverVal');
    const summaryPlateVal = document.getElementById('summaryPlateVal');
    const summaryDateVal = document.getElementById('summaryDateVal');
    const summarySeverityVal = document.getElementById('summarySeverityVal');

    // Step 1 inputs: Driver
    const driverSearch = document.getElementById('defectDriverSearch');
    const driverSelect = document.getElementById('defectDriverSelect');
    const errDriver = document.getElementById('errDriver');
    const driverNoVehicleAlert = document.getElementById('driverNoVehicleAlert');

    // Step 1 inputs: Vehicle & Details
    const vehicleSearch = document.getElementById('defectVehicleSearch');
    const vehicleSelect = document.getElementById('defectVehicleSelect');
    const defectVehicleHint = document.getElementById('defectVehicleHint');
    const dateInput = document.getElementById('defectDateInput');
    const severityInput = document.getElementById('defectSeverityInput');
    const evidenceInput = document.getElementById('defectEvidenceImage');
    const evidenceRequired = document.getElementById('defectEvidenceRequired');
    const existingEvidence = document.getElementById('defectExistingEvidence');
    const errEvidence = document.getElementById('errEvidenceImage');
    const severityPills = document.querySelectorAll('.defect-pill');
    const descInput = document.getElementById('defectDescriptionInput');
    const notesInput = document.getElementById('defectAdditionalNotes');

    // Step 2 items container
    const itemsList = document.getElementById('defectItemsList');
    const addItemBtn = document.getElementById('addDefectItemBtn');

    // Error messages
    const errVehicle = document.getElementById('errVehicle');
    const errDate = document.getElementById('errDate');
    const errSeverity = document.getElementById('errSeverity');
    const errItems = document.getElementById('errItems');

    let currentStep = 1;
    let isDirty = false;
    let itemIndex = 0;
    let isEditMode = false;
    let currentEditDefect = null;

    // ── DIRTY STATE TRACKER ──
    function markDirty() {
        isDirty = true;
    }

    async function checkDiscard() {
        if (!isDirty) return true;
        return AppDialog.confirm(isEditMode ? {
            title: 'Discard changes?',
            message: "Your edits to this report won't be saved.",
            confirmText: 'Discard',
            cancelText: 'Cancel',
            variant: 'danger'
        } : {
            title: 'Discard this report?',
            message: 'Everything you entered will be lost.',
            confirmText: 'Discard',
            cancelText: 'Cancel',
            variant: 'danger'
        });
    }

    // ── MODAL OPEN / CLOSE ──
    window.openReportDefectModal = function () {
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        resetForm();

        validateStep1();
    };

    window.closeReportDefectModal = async function () {
        if (!await checkDiscard()) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        resetForm();
    };

    if (openBtn) openBtn.addEventListener('click', openReportDefectModal);
    if (closeBtn) closeBtn.addEventListener('click', closeReportDefectModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeReportDefectModal);
    if (backdrop) backdrop.addEventListener('click', closeReportDefectModal);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeReportDefectModal();
        }
    });

    // ── DRIVER SELECTION (DEPARTMENT HEAD ONLY) ──
    if (driverSearch && driverSelect) {
        const driverDropdown = driverSearch.closest('.defect-searchable-select');
        driverSearch.addEventListener('focus', function () {
            if (!this.disabled) driverDropdown?.classList.add('is-open');
        });
        driverSearch.addEventListener('input', function () {
            driverDropdown?.classList.add('is-open');
            const query = this.value.toLowerCase().trim();
            for (let i = 0; i < driverSelect.options.length; i++) {
                const opt = driverSelect.options[i];
                if (!opt.value) continue;
                const match = opt.textContent.toLowerCase().includes(query);
                opt.style.display = match ? '' : 'none';
            }
        });
    }

    function onDriverSelected() {
        if (!driverSelect) return;
        const driverId = driverSelect.value;
        if (!driverId) {
            if (errDriver) errDriver.classList.remove('hidden');
            return;
        }
        if (errDriver) errDriver.classList.add('hidden');
        const selectedDriver = driverSelect.options[driverSelect.selectedIndex];
        if (driverSearch && selectedDriver) driverSearch.value = selectedDriver.textContent.trim();
        driverSearch?.closest('.defect-searchable-select')?.classList.remove('is-open');

        // Reset plate selection & clear previous vehicle
        if (vehicleSearch) vehicleSearch.value = '';
        vehicleSelect.innerHTML = '<option value="" disabled selected>Select a plate / serial number</option>';
        headerPlateChip.classList.add('hidden');

        const vehicles = driverVehicleMap[driverId] || [];

        function renderVehicles(list) {
            if (!list || list.length === 0) {
                if (driverNoVehicleAlert) driverNoVehicleAlert.classList.remove('hidden');
                vehicleSelect.disabled = true;
                if (defectVehicleHint) defectVehicleHint.textContent = 'This driver has no assigned vehicle.';
                validateStep1();
                return;
            }

            if (driverNoVehicleAlert) driverNoVehicleAlert.classList.add('hidden');
            vehicleSelect.disabled = false;
            if (defectVehicleHint) defectVehicleHint.textContent = 'Select the vehicle with the defect.';

            list.forEach(v => {
                const opt = document.createElement('option');
                opt.value = v.vehicle_id;
                const identifier = v.identifier || v.display || 'No identifier available';
                opt.dataset.plate = identifier;
                const type = v.type || '';
                opt.dataset.search = [v.plate_number, v.serial_number, v.engine_number, v.model, v.brand, type].filter(Boolean).join(' ').toLowerCase();
                opt.textContent = `${identifier}${type ? ' — ' + type : ''} - Assigned vehicle`;
                vehicleSelect.appendChild(opt);
            });

            // Auto-select if there is only one assigned vehicle
            if (list.length === 1) {
                vehicleSelect.selectedIndex = 1;
                onVehicleSelected();
            } else {
                validateStep1();
            }
        }

        if (vehicles && vehicles.length > 0) {
            renderVehicles(vehicles);
        } else {
            fetch('/driver/defects/driver-vehicles/' + driverId, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => renderVehicles(data))
            .catch(() => renderVehicles([]));
        }

        markDirty();
    }

    if (driverSelect) {
        driverSelect.addEventListener('change', onDriverSelected);
    }

    // ── SEARCHABLE VEHICLE DROPDOWN ──
    if (vehicleSearch && vehicleSelect) {
        const vehicleDropdown = vehicleSearch.closest('.defect-searchable-select');
        vehicleSearch.addEventListener('focus', function () {
            if (!this.disabled) vehicleDropdown?.classList.add('is-open');
        });
        vehicleSearch.addEventListener('input', function () {
            vehicleDropdown?.classList.add('is-open');
            const query = this.value.toLowerCase().trim();
            for (let i = 0; i < vehicleSelect.options.length; i++) {
                const opt = vehicleSelect.options[i];
                if (!opt.value) continue;
                const match = `${opt.textContent} ${opt.dataset.search || ''}`.toLowerCase().includes(query);
                opt.style.display = match ? '' : 'none';
            }
        });
    }

    function onVehicleSelected() {
        const selected = vehicleSelect.options[vehicleSelect.selectedIndex];
        if (selected && selected.value) {
            const plate = selected.dataset.plate || selected.textContent.trim().split('—')[0].trim();
            if (vehicleSearch) vehicleSearch.value = selected.textContent.trim();
            vehicleSearch?.closest('.defect-searchable-select')?.classList.remove('is-open');
            headerPlateText.textContent = plate;
            headerPlateChip.classList.remove('hidden');
            errVehicle.classList.add('hidden');
        } else {
            headerPlateChip.classList.add('hidden');
        }
        markDirty();
        validateStep1();
    }

    if (vehicleSelect) {
        vehicleSelect.addEventListener('change', onVehicleSelected);
    }

    document.addEventListener('click', function (event) {
        modal.querySelectorAll('.defect-searchable-select.is-open').forEach(function (dropdown) {
            if (!dropdown.contains(event.target)) dropdown.classList.remove('is-open');
        });
    });

    // ── SEVERITY PILLS ──
    severityPills.forEach(pill => {
        pill.addEventListener('click', function () {
            const val = this.dataset.value;
            severityInput.value = val;
            evidenceRequired.classList.toggle('hidden', val !== 'critical');

            severityPills.forEach(p => {
                p.classList.remove('is-selected');
                p.setAttribute('aria-checked', 'false');
            });
            this.classList.add('is-selected');
            this.setAttribute('aria-checked', 'true');

            errSeverity.classList.add('hidden');
            markDirty();
            validateStep1();
        });
    });

    if (dateInput) {
        dateInput.addEventListener('input', function () {
            if (this.value) errDate.classList.add('hidden');
            markDirty();
            validateStep1();
        });
    }

    if (descInput) descInput.addEventListener('input', markDirty);
    evidenceInput.addEventListener('change', () => { markDirty(); validateStep1(); });
    if (notesInput) notesInput.addEventListener('input', markDirty);

    // ── STEP 1 VALIDATION ──
    function validateStep1(showErrors = false) {
        let valid = true;

        if (isDeptHead) {
            const driverVal = driverSelect ? driverSelect.value : '';
            if (!driverVal) {
                valid = false;
                if (showErrors && errDriver) errDriver.classList.remove('hidden');
            } else {
                if (errDriver) errDriver.classList.add('hidden');
            }
        }

        const vehicleVal = vehicleSelect ? vehicleSelect.value : '';
        if (!vehicleVal) {
            valid = false;
            if (showErrors) errVehicle.classList.remove('hidden');
        } else {
            errVehicle.classList.add('hidden');
        }

        const dateVal = dateInput ? dateInput.value : '';
        if (!dateVal) {
            valid = false;
            if (showErrors) errDate.classList.remove('hidden');
        } else {
            errDate.classList.add('hidden');
        }

        const sevVal = severityInput ? severityInput.value : '';
        if (!sevVal) {
            valid = false;
            if (showErrors) errSeverity.classList.remove('hidden');
        } else {
            errSeverity.classList.add('hidden');
        }
        const hasEvidence = evidenceInput.files.length > 0 || (isEditMode && !!currentEditDefect?.evidence_image_url);
        if (sevVal === 'critical' && !hasEvidence) {
            valid = false;
            if (showErrors) errEvidence.classList.remove('hidden');
        } else {
            errEvidence.classList.add('hidden');
        }

        continueBtn.disabled = !valid;
        return valid;
    }

    // ── SUMMARY STRIP HELPER ──
    function updateSummaryStrip() {
        if (isDeptHead && summaryDriverChip && summaryDriverVal && driverSelect) {
            const driverOpt = driverSelect.options[driverSelect.selectedIndex];
            const driverName = driverOpt ? (driverOpt.dataset.name || driverOpt.textContent.split('—')[0].trim()) : '';
            if (driverName) {
                summaryDriverVal.textContent = driverName;
                summaryDriverChip.classList.remove('hidden');
            } else {
                summaryDriverChip.classList.add('hidden');
            }
        }

        const selectedOpt = vehicleSelect.options[vehicleSelect.selectedIndex];
        const plate = selectedOpt ? (selectedOpt.dataset.plate || selectedOpt.textContent.trim().split('—')[0].trim()) : '—';
        summaryPlateVal.textContent = plate;

        if (dateInput.value) {
            const parts = dateInput.value.split('-');
            if (parts.length === 3) {
                const d = new Date(parts[0], parts[1] - 1, parts[2]);
                summaryDateVal.textContent = d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
            } else {
                summaryDateVal.textContent = dateInput.value;
            }
        } else {
            summaryDateVal.textContent = 'Today';
        }

        const sev = severityInput.value || 'low';
        const sevConfig = {
            'low':      { label: 'Low', bg: '#f0fdf4', color: '#166534', border: '#bbf7d0' },
            'medium':   { label: 'Medium', bg: '#ffedd5', color: '#9a3412', border: '#fb923c' },
            'critical': { label: 'Critical', bg: '#fee2e2', color: '#991b1b', border: '#ef4444' }
        }[sev] || { label: sev.toUpperCase(), bg: '#f3f4f6', color: '#374151', border: '#d1d5db' };

        summarySeverityVal.textContent = sevConfig.label;
        summarySeverityVal.style.background = sevConfig.bg;
        summarySeverityVal.style.color = sevConfig.color;
        summarySeverityVal.style.border = `1px solid ${sevConfig.border}`;
    }

    // ── STEP SWITCHING ──
    function goToStep(step) {
        if (step === 2) {
            if (!validateStep1(true)) return;

            updateSummaryStrip();

            if (itemsList.children.length === 0) addItemRow();

            step1.classList.add('hidden');
            step2.classList.remove('hidden');

            stepPill1.classList.remove('is-active');
            stepPill1.classList.add('is-done');
            stepperLine.classList.add('is-done');
            stepPill2.classList.add('is-active');

            continueBtn.classList.add('hidden');
            continueBtn.style.display = 'none';
            backBtn.classList.remove('hidden');
            backBtn.style.display = '';
            submitBtn.classList.remove('hidden');
            submitBtn.style.display = '';

            currentStep = 2;
            validateStep2();
        } else {
            step2.classList.add('hidden');
            step1.classList.remove('hidden');

            stepPill2.classList.remove('is-active');
            stepPill1.classList.remove('is-done');
            stepPill1.classList.add('is-active');
            stepperLine.classList.remove('is-done');

            backBtn.classList.add('hidden');
            backBtn.style.display = 'none';
            submitBtn.classList.add('hidden');
            submitBtn.style.display = 'none';
            continueBtn.classList.remove('hidden');
            continueBtn.style.display = '';

            currentStep = 1;
            validateStep1();
        }
    }

    continueBtn.addEventListener('click', () => goToStep(2));
    backBtn.addEventListener('click', () => goToStep(1));
    stepPill1.addEventListener('click', () => goToStep(1));
    stepPill2.addEventListener('click', () => { if (isEditMode) goToStep(2); });
    if (editStep1Link) editStep1Link.addEventListener('click', () => goToStep(1));

    // ── DYNAMIC ITEM ROWS (STEP 2) ──
    const UNIT_OPTIONS = [
        'pc', 'pcs', 'set', 'pair', 'box', 'roll', 'liter',
        'gallon', 'kg', 'meter', 'bottle', 'can', 'pack', 'unit', 'other'
    ];

    function createItemRowHtml(idx) {
        const unitOptionsHtml = UNIT_OPTIONS.map(u => `<option value="${u}" ${u === 'pc' ? 'selected' : ''}>${u}</option>`).join('');

        return `
            <div class="defect-item-row" data-index="${idx}">
                <div class="defect-item-cell">
                    <label class="defect-item-label">Qty <span class="defect-required">*</span></label>
                    <input type="number" min="1" value="1" name="items[${idx}][quantity]" class="defect-item-input item-qty" required>
                </div>
                <div class="defect-item-cell">
                    <label class="defect-item-label">Unit <span class="defect-required">*</span></label>
                    <select class="defect-item-input item-unit-select" required>
                        ${unitOptionsHtml}
                    </select>
                    <input type="text" class="defect-item-input defect-custom-unit-input item-custom-unit hidden" placeholder="Custom unit…">
                    <input type="hidden" name="items[${idx}][unit]" class="item-unit-final" value="pc">
                </div>
                <div class="defect-item-cell defect-item-cell--full">
                    <label class="defect-item-label">Particulars <span class="defect-required">*</span></label>
                    <input type="text" name="items[${idx}][particulars]" class="defect-item-input item-particulars" placeholder="e.g. Tires, 195R15, GT" required>
                </div>
                <div class="defect-item-cell">
                    <label class="defect-item-label">Est. Cost</label>
                    <input type="number" step="0.01" min="0" name="items[${idx}][estimated_cost]" class="defect-item-input item-cost" placeholder="Optional">
                </div>
                <div class="defect-item-cell defect-item-cell--full">
                    <label class="defect-item-label">Remarks <span class="defect-required">*</span></label>
                    <input type="text" name="items[${idx}][remarks]" class="defect-item-input item-remarks" placeholder="e.g. Replacement" required>
                </div>
                <button type="button" class="defect-item-remove-btn" title="Remove row" aria-label="Remove row">×</button>
            </div>
        `;
    }

    function bindItemRowEvents(row) {
        const unitSelect = row.querySelector('.item-unit-select');
        const customUnitInput = row.querySelector('.item-custom-unit');
        const finalUnitInput = row.querySelector('.item-unit-final');
        const removeBtn = row.querySelector('.defect-item-remove-btn');

        unitSelect.addEventListener('change', function () {
            markDirty();
            if (this.value === 'other') {
                customUnitInput.classList.remove('hidden');
                customUnitInput.focus();
                finalUnitInput.value = customUnitInput.value.trim();
            } else {
                customUnitInput.classList.add('hidden');
                finalUnitInput.value = this.value;
            }
            validateStep2();
        });

        customUnitInput.addEventListener('input', function () {
            markDirty();
            finalUnitInput.value = this.value.trim();
            validateStep2();
        });

        row.querySelectorAll('.item-qty, .item-particulars, .item-cost, .item-remarks').forEach(input => {
            input.addEventListener('input', function () {
                markDirty();
                validateStep2();
            });
        });

        removeBtn.addEventListener('click', function () {
            if (itemsList.querySelectorAll('.defect-item-row').length <= 1) return;
            markDirty();
            row.remove();
            updateRemoveButtonsState();
            validateStep2();
        });
    }

    function updateRemoveButtonsState() {
        const rows = itemsList.querySelectorAll('.defect-item-row');
        const disableRemove = rows.length <= 1;
        rows.forEach(r => {
            const btn = r.querySelector('.defect-item-remove-btn');
            if (btn) btn.disabled = disableRemove;
        });
    }

    function addItemRow(data = null) {
        const idx = itemIndex++;
        itemsList.insertAdjacentHTML('beforeend', createItemRowHtml(idx));
        const newRow = itemsList.querySelector(`.defect-item-row[data-index="${idx}"]`);
        if (!newRow) return;

        if (data) {
            const qtyInput = newRow.querySelector('.item-qty');
            const unitSelect = newRow.querySelector('.item-unit-select');
            const customUnitInput = newRow.querySelector('.item-custom-unit');
            const finalUnitInput = newRow.querySelector('.item-unit-final');
            const particularsInput = newRow.querySelector('.item-particulars');
            const costInput = newRow.querySelector('.item-cost');
            const remarksInput = newRow.querySelector('.item-remarks');

            if (qtyInput) qtyInput.value = data.quantity || 1;

            const rawUnit = (data.unit || 'pc').toLowerCase().trim();
            if (UNIT_OPTIONS.includes(rawUnit) && rawUnit !== 'other') {
                unitSelect.value = rawUnit;
                customUnitInput.classList.add('hidden');
                finalUnitInput.value = rawUnit;
            } else {
                unitSelect.value = 'other';
                customUnitInput.classList.remove('hidden');
                customUnitInput.value = data.unit || '';
                finalUnitInput.value = data.unit || '';
            }

            if (particularsInput) particularsInput.value = data.particulars || '';
            if (costInput) {
                costInput.value = (data.estimated_cost !== null && data.estimated_cost !== undefined && data.estimated_cost !== '' && !isNaN(data.estimated_cost) && Number(data.estimated_cost) > 0)
                    ? parseFloat(data.estimated_cost)
                    : '';
            }
            if (remarksInput) remarksInput.value = data.remarks || '';
        }

        bindItemRowEvents(newRow);
        updateRemoveButtonsState();
        validateStep2();
    }

    if (addItemBtn) {
        addItemBtn.addEventListener('click', function () {
            markDirty();
            addItemRow();
        });
    }

    // ── STEP 2 VALIDATION ──
    function validateStep2(showErrors = false) {
        const rows = itemsList.querySelectorAll('.defect-item-row');
        if (rows.length === 0) {
            submitBtn.disabled = true;
            return false;
        }

        let allValid = true;
        rows.forEach(row => {
            const qtyInput = row.querySelector('.item-qty');
            const particularsInput = row.querySelector('.item-particulars');
            const unitFinal = row.querySelector('.item-unit-final');
            const remarksInput = row.querySelector('.item-remarks');
            const costInput = row.querySelector('.item-cost');

            const qty = parseInt(qtyInput.value, 10);
            const particulars = particularsInput.value.trim();
            const unit = unitFinal.value.trim();
            const remarks = remarksInput.value.trim();
            const cost = costInput.value !== '' ? parseFloat(costInput.value) : 0;

            if (isNaN(qty) || qty <= 0 || !particulars || !unit || !remarks || cost < 0) {
                allValid = false;
            }
        });

        if (showErrors && !allValid) {
            errItems.classList.remove('hidden');
        } else if (allValid) {
            errItems.classList.add('hidden');
        }

        submitBtn.disabled = !allValid;
        return allValid;
    }

    // ── RESET FORM ──
    function resetForm() {
        form.reset();
        evidenceInput.dispatchEvent(new Event('defect-evidence-reset'));
        isDirty = false;
        isEditMode = false;
        currentEditDefect = null;
        currentStep = 1;
        itemIndex = 0;

        // Reset form method and action
        form.action = '{{ route('driver.defects.store') }}';
        const methodInp = document.getElementById('defectFormMethod');
        if (methodInp) methodInp.value = 'POST';
        const updatedInp = document.getElementById('defectOpenedUpdatedAt');
        if (updatedInp) updatedInp.value = '';
        const overwriteInp = document.getElementById('defectConfirmOverwrite');
        if (overwriteInp) overwriteInp.value = '0';
        const resubmitInp = document.getElementById('defectResubmitDeclined');
        if (resubmitInp) resubmitInp.value = '0';

        // Remove edit-mode hidden inputs if present
        const hiddenDriver = document.getElementById('defectHiddenDriverId');
        if (hiddenDriver) hiddenDriver.remove();
        const hiddenVeh = document.getElementById('defectHiddenVehicleId');
        if (hiddenVeh) hiddenVeh.remove();

        // Reset driver field (for Dept Head)
        if (driverSelect) {
            driverSelect.disabled = false;
            driverSelect.selectedIndex = 0;
            if (errDriver) errDriver.classList.add('hidden');
        }
        if (driverSearch) {
            driverSearch.disabled = false;
            driverSearch.value = '';
            for (let i = 0; i < driverSelect.options.length; i++) {
                driverSelect.options[i].style.display = '';
            }
        }
        if (driverNoVehicleAlert) driverNoVehicleAlert.classList.add('hidden');
        if (summaryDriverChip) summaryDriverChip.classList.add('hidden');

        // Reset vehicle select
        if (vehicleSelect) {
            vehicleSelect.disabled = isDeptHead;
            if (isDeptHead) {
                vehicleSelect.innerHTML = '<option value="" disabled selected>Select a driver first</option>';
            } else {
                vehicleSelect.selectedIndex = 0;
                for (let i = 0; i < vehicleSelect.options.length; i++) {
                    vehicleSelect.options[i].style.display = '';
                }
            }
        }
        if (vehicleSearch) {
            vehicleSearch.disabled = false;
            vehicleSearch.value = '';
        }
        if (defectVehicleHint) {
            defectVehicleHint.textContent = isDeptHead ? 'Select a driver first.' : 'Select the vehicle with the defect.';
        }
        headerPlateChip.classList.add('hidden');

        // Reset lock notice
        const lockNotice = document.getElementById('defectEditLockNotice');
        if (lockNotice) lockNotice.classList.add('hidden');

        // Reset title & subtitle
        document.getElementById('defectModalTitle').textContent = 'Report Defect';
        document.getElementById('defectModalSubtitle').textContent = 'Fill in the details and list the items needed to fix this defect.';

        // Reset step views & stepper
        step2.classList.add('hidden');
        step1.classList.remove('hidden');
        stepPill1.classList.add('is-active');
        stepPill1.classList.remove('is-done');
        stepPill2.classList.remove('is-active');
        stepperLine.classList.remove('is-done');

        continueBtn.classList.remove('hidden');
        continueBtn.disabled = true;
        backBtn.classList.add('hidden');
        submitBtn.classList.add('hidden');
        submitBtn.disabled = true;
        submitSpinner.classList.add('hidden');
        submitText.textContent = 'Submit report';

        // Reset pills
        severityInput.value = '';
        evidenceRequired.classList.add('hidden');
        existingEvidence.classList.add('hidden');
        existingEvidence.removeAttribute('href');
        errEvidence.classList.add('hidden');
        severityPills.forEach(p => {
            p.classList.remove('is-selected');
            p.setAttribute('aria-checked', 'false');
        });

        // Reset items
        itemsList.innerHTML = '';
        addItemRow();

        // Clear errors
        errVehicle.classList.add('hidden');
        errDate.classList.add('hidden');
        errSeverity.classList.add('hidden');
        errItems.classList.add('hidden');

        // New reports require the user to enter the observed date manually.
        if (dateInput) {
            dateInput.value = '';
            dateInput.readOnly = false;
            dateInput.style.background = '';
            dateInput.style.cursor = '';
        }
        const dateLockNotice = document.getElementById('defectDateLockNotice');
        if (dateLockNotice) dateLockNotice.textContent = 'Select the observed date carefully. It will be locked after submission.';
    }

    // ── EDIT DEFECT MODAL (EDIT MODE) ──
    window.openEditDefectModal = function (id) {
        if (!id) return;

        isDirty = false;
        isEditMode = true;

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        const lockNotice = document.getElementById('defectEditLockNotice');
        if (lockNotice) lockNotice.classList.remove('hidden');

        fetch('/driver/defects/' + id, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function(res) {
            if (!res.ok) throw new Error('Failed to load defect request');
            return res.json();
        })
        .then(function(defect) {
            currentEditDefect = defect;
            populateEditForm(defect);
        })
        .catch(function(err) {
            showToast('Error loading defect: ' + err.message, 'error');
            closeReportDefectModal();
        });
    };

    function populateEditForm(defect) {
        const rawRef = defect.ref_number || ('MRF-' + String(defect.defect_report_id).padStart(4, '0'));
        const refNo = String(rawRef).replace(/^#/, '');

        form.action = '/driver/defects/' + defect.defect_report_id;
        const methodInp = document.getElementById('defectFormMethod');
        if (methodInp) methodInp.value = 'PUT';
        const updatedInp = document.getElementById('defectOpenedUpdatedAt');
        if (updatedInp) updatedInp.value = defect.updated_at || '';
        const overwriteInp = document.getElementById('defectConfirmOverwrite');
        if (overwriteInp) overwriteInp.value = '0';
        const isDeclined = defect.status === 'rejected';
        const resubmitInp = document.getElementById('defectResubmitDeclined');
        if (resubmitInp) resubmitInp.value = isDeclined ? '1' : '0';

        document.getElementById('defectModalTitle').textContent = 'Edit Defect Report - #' + refNo;
        document.getElementById('defectModalSubtitle').textContent = isDeclined
            ? 'Correct the declined request and resubmit it using the same MRF number.'
            : 'Fill in the details and list the items needed to fix this defect.';
        const lockNoticeText = document.getElementById('defectEditLockNoticeText');
        if (lockNoticeText) {
            lockNoticeText.textContent = isDeclined
                ? (isDeptHead ? 'Your correction will count as approval and go directly to maintenance staff.' : 'Your correction will return to department-head approval.')
                : 'This request can be corrected until maintenance staff confirms it.';
        }

        // Department Head: Driver is shown read-only in edit mode
        if (isDeptHead && driverSelect) {
            driverSelect.value = defect.reported_by;
            const selectedDriver = driverSelect.options[driverSelect.selectedIndex];
            if (driverSearch && selectedDriver) driverSearch.value = selectedDriver.textContent.trim();
            driverSelect.disabled = true;
            if (driverSearch) driverSearch.disabled = true;

            let hiddenDriver = document.getElementById('defectHiddenDriverId');
            if (!hiddenDriver) {
                hiddenDriver = document.createElement('input');
                hiddenDriver.type = 'hidden';
                hiddenDriver.id = 'defectHiddenDriverId';
                hiddenDriver.name = 'driver_id';
                form.appendChild(hiddenDriver);
            }
            hiddenDriver.value = defect.reported_by;
        }

        // Vehicle is shown read-only in edit mode
        if (vehicleSelect && defect.vehicle_id) {
            const vPlate = defect.vehicle_display || (defect.vehicle ? defect.vehicle.plate_number : null) || 'Assigned Vehicle';
            const option = document.createElement('option');
            option.value = defect.vehicle_id;
            option.dataset.plate = vPlate;
            option.textContent = vPlate;
            option.selected = true;
            vehicleSelect.replaceChildren(option);
            vehicleSelect.disabled = true;
            if (vehicleSearch) vehicleSearch.disabled = true;

            let hiddenVeh = document.getElementById('defectHiddenVehicleId');
            if (!hiddenVeh) {
                hiddenVeh = document.createElement('input');
                hiddenVeh.type = 'hidden';
                hiddenVeh.id = 'defectHiddenVehicleId';
                hiddenVeh.name = 'vehicle_id';
                form.appendChild(hiddenVeh);
            }
            hiddenVeh.value = defect.vehicle_id;
            onVehicleSelected();
        }

        // Date (guaranteed from stored defect_date)
        if (dateInput) {
            dateInput.value = defect.defect_date ? String(defect.defect_date).split('T')[0] : '';
            dateInput.readOnly = true;
            dateInput.style.background = '#f1f5f9';
            dateInput.style.cursor = 'not-allowed';
        }
        const dateLockNotice = document.getElementById('defectDateLockNotice');
        if (dateLockNotice) dateLockNotice.textContent = 'The observed date is locked to this defect request.';

        // Severity normalization
        const rawSev = (defect.severity || '').toLowerCase();
        let sevVal = 'low';
        if (rawSev === 'critical' || rawSev === 'high') sevVal = 'critical';
        else if (['medium', 'moderate', 'major'].includes(rawSev)) sevVal = 'medium';
        else if (rawSev === 'low' || rawSev === 'minor') sevVal = 'low';

        severityInput.value = sevVal;
        evidenceRequired.classList.toggle('hidden', sevVal !== 'critical');
        existingEvidence.classList.toggle('hidden', !defect.evidence_image_url);
        if (defect.evidence_image_url) existingEvidence.href = defect.evidence_image_url;
        severityPills.forEach(p => {
            const isMatch = p.dataset.value === sevVal;
            p.classList.toggle('is-selected', isMatch);
            p.setAttribute('aria-checked', isMatch ? 'true' : 'false');
        });

        // Office/Department
        const officeInput = document.getElementById('defectOfficeInput');
        if (officeInput) {
            officeInput.value = defect.department || (defect.reporter && defect.reporter.department) || '{{ auth()->user()->department }}';
        }

        // Description
        if (descInput) descInput.value = defect.description || '';

        // Items
        itemsList.innerHTML = '';
        itemIndex = 0;
        let items = defect.items;
        if (typeof items === 'string') {
            try { items = JSON.parse(items); } catch(e) { items = []; }
        }
        if (!Array.isArray(items)) items = [];

        if (items.length === 0) {
            addItemRow();
        } else {
            items.forEach(item => addItemRow(item));
        }

        if (notesInput) notesInput.value = defect.additional_notes || '';

        submitText.textContent = isDeclined ? 'Save and resubmit' : 'Save changes';
        updateSummaryStrip();
        goToStep(1);
        isDirty = false;
    }

    // ── FORM SUBMISSION VIA AJAX ──
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        if (!validateStep1(true)) {
            goToStep(1);
            return;
        }

        if (!validateStep2(true)) {
            goToStep(2);
            return;
        }

        submitBtn.disabled = true;
        submitSpinner.classList.remove('hidden');
        submitText.textContent = isEditMode ? 'Saving…' : 'Submitting…';

        const formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(async response => {
            const data = await response.json();
            if (response.status === 409 && data.concurrency_conflict) {
                if (await AppDialog.confirm({
                    title: 'Overwrite newer changes?',
                    message: data.message,
                    confirmText: 'Overwrite',
                    cancelText: 'Cancel',
                    variant: 'warning'
                })) {
                    document.getElementById('defectConfirmOverwrite').value = '1';
                    form.dispatchEvent(new Event('submit'));
                }
                throw new Error('concurrency_aborted');
            }
            if (!response.ok) {
                throw new Error(data.message || data.error || 'Validation or server error occurred.');
            }
            return data;
        })
        .then(data => {
            isDirty = false;
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
            const wasEdit = isEditMode;
            resetForm();

            if (data.table_html) {
                const tbody = document.getElementById('defectsTableBody');
                if (tbody) tbody.innerHTML = data.table_html;
            } else {
                // If full reload is needed to refresh counters, reload
                window.location.reload();
                return;
            }

            showToast(data.message || (wasEdit ? 'Defect report updated' : 'Defect report submitted'), 'success');
        })
        .catch(err => {
            if (err.message !== 'concurrency_aborted') {
                showToast('Error: ' + err.message, 'error');
            }
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitSpinner.classList.add('hidden');
            submitText.textContent = isEditMode ? 'Save changes' : 'Submit report';
        });
    });

    // ── DEFECT REQUEST DETAILS VIEW MODAL ──
    window.renderDefectSeverityPill = function (severity) {
        const s = (severity || 'low').toLowerCase();
        if (s === 'critical' || s === 'high') {
            return '<span class="maint-badge defect-severity-badge--critical" style="font-size:0.75rem; padding:0.15rem 0.5rem; display:inline-flex; align-items:center;">Critical</span>';
        } else if (['moderate', 'medium', 'major'].includes(s)) {
            return '<span class="maint-badge defect-severity-badge--medium" style="font-size:0.75rem; padding:0.15rem 0.5rem; display:inline-flex; align-items:center;">Medium</span>';
        } else {
            return '<span class="maint-badge" style="background:#f0fdf4; color:#166534; border:1px solid #bbf7d0; font-size:0.75rem; padding:0.15rem 0.5rem; display:inline-flex; align-items:center;">Low</span>';
        }
    };

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function renderDefectItemsTable(items, wrapperId, badgeId) {
        const wrapper = document.getElementById(wrapperId);
        const badge = document.getElementById(badgeId);
        if (!wrapper) return;

        let itemsList = items;
        if (typeof itemsList === 'string') {
            try { itemsList = JSON.parse(itemsList); } catch (e) { itemsList = []; }
        }
        if (!Array.isArray(itemsList)) itemsList = [];

        const count = itemsList.length;
        if (badge) badge.textContent = count === 1 ? '1 item' : `${count} items`;

        if (count === 0) {
            wrapper.innerHTML = '<div class="df-no-items">No items listed</div>';
            return;
        }

        let hasAnyCost = false;
        let totalCost = 0;
        let rowsHtml = '';

        itemsList.forEach(item => {
            const qty = (item.quantity !== undefined && item.quantity !== null && item.quantity !== '') ? item.quantity : '—';
            const unit = (item.unit && String(item.unit).trim()) ? item.unit : '—';
            const particulars = (item.particulars && String(item.particulars).trim()) ? item.particulars : '—';
            const remarks = (item.remarks && String(item.remarks).trim()) ? item.remarks : '—';

            let costDisplay = '—';
            if (item.estimated_cost !== null && item.estimated_cost !== undefined && item.estimated_cost !== '' && !isNaN(item.estimated_cost)) {
                const numCost = parseFloat(item.estimated_cost);
                if (numCost > 0) {
                    hasAnyCost = true;
                    totalCost += numCost;
                    costDisplay = '₱' + numCost.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                }
            }

            rowsHtml += `
                <tr>
                    <td data-label="QTY" style="font-weight:600; width:65px;">${escapeHtml(qty)}</td>
                    <td data-label="UNIT" style="color:#4b5563; width:75px;">${escapeHtml(unit)}</td>
                    <td data-label="PARTICULARS" style="font-weight:500;">${escapeHtml(particulars)}</td>
                    <td data-label="EST. COST" style="white-space:nowrap; width:115px;">${costDisplay}</td>
                    <td data-label="REMARKS" style="color:#6b7280;">${escapeHtml(remarks)}</td>
                </tr>
            `;
        });

        let footHtml = '';
        if (hasAnyCost) {
            const formattedTotal = '₱' + totalCost.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            footHtml = `
                <tfoot>
                    <tr>
                        <td colspan="3" data-label="Total" style="text-align:right; font-weight:700;">Total estimated cost:</td>
                        <td colspan="2" data-label="Total Est. Cost" style="font-weight:700; color:#166534; white-space:nowrap;">${formattedTotal}</td>
                    </tr>
                </tfoot>
            `;
        }

        wrapper.innerHTML = `
            <div class="df-items-table-wrap">
                <table class="df-items-table" data-sticky-table="off">
                    <thead>
                        <tr>
                            <th style="width:65px;">QTY</th>
                            <th style="width:75px;">UNIT</th>
                            <th>PARTICULARS</th>
                            <th style="width:115px;">EST. COST</th>
                            <th>REMARKS</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${rowsHtml}
                    </tbody>
                    ${footHtml}
                </table>
            </div>
        `;
    }

    window.openPreviewDefectModal = function (id) {
        if (!id) return;
        const viewBackdrop = document.getElementById('previewDefectModalBackdrop');
        if (!viewBackdrop) return;

        fetch('/driver/defects/' + id, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(res => {
            if (!res.ok) throw new Error('Failed to load defect details');
            return res.json();
        })
        .then(defect => {
            const rawRef = defect.ref_number || ('MRF-' + String(defect.defect_report_id).padStart(4, '0'));
            const refNo = String(rawRef).replace(/^#/, '');

            document.getElementById('previewDefectRef').textContent = 'Defect Request Details — #' + refNo;
            document.getElementById('previewDefectDriver').textContent = defect.driver_name || (defect.reporter ? defect.reporter.name : '—');

            // Task 3: small gray line only for requests created on behalf
            const filedByEl = document.getElementById('previewDefectFiledByLine');
            if (filedByEl) {
                if (defect.is_on_behalf && (defect.creator_name || (defect.creator && defect.creator.name))) {
                    const creatorName = defect.creator_name || defect.creator.name;
                    filedByEl.textContent = `Filed by ${creatorName} (Department Head)`;
                    filedByEl.style.display = 'block';
                } else {
                    filedByEl.textContent = '';
                    filedByEl.style.display = 'none';
                }
            }

            document.getElementById('previewDefectVehicle').textContent = defect.vehicle_display || '—';
            document.getElementById('previewDefectSeverity').innerHTML = renderDefectSeverityPill(defect.severity);
            document.getElementById('previewDefectDate').textContent = defect.date_display || (defect.defect_date ? String(defect.defect_date).split('T')[0] : '—');
            const statusEl = document.getElementById('previewDefectStatus');
            if (statusEl) {
                if (defect.display_status === 'Paid') {
                    statusEl.innerHTML = '<span class="maint-badge maint-badge--paid">Paid</span>';
                } else if (defect.display_status === 'Unpaid') {
                    statusEl.innerHTML = '<span class="maint-badge maint-badge--repair">Unpaid</span>';
                } else if (defect.status === 'pending_approval') {
                    statusEl.innerHTML = '<span class="maint-badge defect-status-badge--pending-approval">Pending Approval</span>';
                } else if (defect.display_status === @js(__('statuses.staff_approval'))) {
                    statusEl.innerHTML = '<span class="maint-badge defect-status-badge--staff-approval" style="background:#fffbeb;color:#92400e;border:1px solid #fde68a;">' + @js(__('statuses.staff_approval')) + '</span>';
                } else {
                    statusEl.textContent = defect.display_status || defect.status || '—';
                }
            }
            document.getElementById('previewDefectDescription').textContent = defect.description || 'None';
            const evidenceSection = document.getElementById('previewDefectEvidenceSection');
            const evidenceLink = document.getElementById('previewDefectEvidenceLink');
            evidenceSection.style.display = defect.evidence_image_url ? 'block' : 'none';
            if (defect.evidence_image_url) evidenceLink.href = defect.evidence_image_url;
            else evidenceLink.removeAttribute('href');

            renderDefectItemsTable(defect.items, 'previewDefectItemsWrapper', 'previewDefectItemsCountBadge');

            const notesSec = document.getElementById('previewDefectNotesSection');
            const notesEl = document.getElementById('previewDefectNotes');
            if (notesSec && notesEl) {
                if (defect.additional_notes && String(defect.additional_notes).trim()) {
                    notesEl.textContent = String(defect.additional_notes).trim();
                    notesSec.style.display = 'block';
                } else {
                    notesEl.textContent = '';
                    notesSec.style.display = 'none';
                }
            }

            const isPending = defect.status === 'pending_approval';
            const isDeclined = defect.status === 'rejected';
            const isAwaitingStaff = defect.status === 'awaiting_signature';
            const editBtn = document.getElementById('previewEditBtn');
            const declineBtn = document.getElementById('previewDeclineBtn');
            const approveForm = document.getElementById('previewApproveForm');

            if (editBtn) {
                if ((!isDeptHead && (isPending || isDeclined))
                    || (isDeptHead && (isPending || isDeclined || isAwaitingStaff))) {
                    editBtn.classList.remove('hidden');
                    editBtn.onclick = function () {
                        closePreviewDefectModal();
                        openEditDefectModal(defect.defect_report_id);
                    };
                } else {
                    editBtn.classList.add('hidden');
                }
            }

            if (declineBtn) {
                if (isDeptHead && isPending) {
                    declineBtn.classList.remove('hidden');
                    declineBtn.onclick = function () {
                        closePreviewDefectModal();
                        openFeedbackReasonModal({
                            actionType: 'decline',
                            actionUrl: '/department-head/defects/' + defect.defect_report_id + '/decline',
                            minLength: 5,
                            refNumber: defect.ref_number || ('MRF-' + String(defect.defect_report_id).padStart(4, '0')),
                            vehiclePlate: defect.vehicle_display || '—'
                        });
                    };
                } else {
                    declineBtn.classList.add('hidden');
                }
            }

            if (approveForm) {
                if (isDeptHead && isPending) {
                    approveForm.classList.remove('hidden');
                    approveForm.action = '/department-head/defects/' + defect.defect_report_id + '/approve';
                } else {
                    approveForm.classList.add('hidden');
                }
            }

            viewBackdrop.classList.add('is-open');
            viewBackdrop.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        })
        .catch(err => {
            showToast('Error loading defect: ' + err.message, 'error');
        });
    };

    window.closePreviewDefectModal = function () {
        const viewBackdrop = document.getElementById('previewDefectModalBackdrop');
        if (viewBackdrop) {
            viewBackdrop.classList.remove('is-open');
            viewBackdrop.classList.add('hidden');
        }
        document.body.classList.remove('overflow-hidden');
    };

    // ── URL PARAMETERS CHECK (?edit=ID or ?view=ID) ──
    const urlParams = new URLSearchParams(window.location.search);
    const editId = urlParams.get('edit');
    if (editId) {
        openEditDefectModal(editId);
    }
    const viewId = urlParams.get('view');
    if (viewId) {
        openPreviewDefectModal(viewId);
    }

    // ── TOAST HELPER ──
});
</script>
@endpush
@endsection
