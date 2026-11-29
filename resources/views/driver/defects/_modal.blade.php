{{-- ══════════════════════════════════════════════════════════════
     REPORT DEFECT MODAL (Driver & Department Head)
     ══════════════════════════════════════════════════════════════ --}}
<div id="reportDefectModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-labelledby="defectModalTitle">
    <div class="maint-modal__backdrop" id="defectModalBackdrop"></div>
    <div class="maint-modal__panel defect-modal__panel">

        {{-- ── MODAL HEADER ── --}}
        <div class="maint-modal__header">
            <div class="maint-modal__header-top" style="align-items: center; gap: 0.875rem;">
                <img src="{{ asset('images/orglogo.png') }}" alt="Municipality Logo" style="width: 40px; height: 40px; object-fit: contain; border-radius: 6px; background: #fff; padding: 2px; flex-shrink: 0;">
                <div class="maint-modal__header-main">
                    <div style="font-size: 0.68rem; color: rgba(255,255,255,0.78); font-weight: 600; letter-spacing: 0.04em; text-transform: uppercase; margin-bottom: 2px;">MUNICIPALITY OF CARMEN — MAINTENANCE</div>
                    <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
                        <h3 id="defectModalTitle" class="maint-modal__title" style="margin: 0; font-size: 1.1rem; font-weight: 700;">Report Defect</h3>
                        <span id="defectModalPlateChip" class="maint-modal__plate hidden" style="margin: 0;">
                            <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
                                <circle cx="7" cy="17" r="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 17h6"/><circle cx="17" cy="17" r="2"/>
                            </svg>
                            <span id="defectModalPlateChipText"></span>
                        </span>
                    </div>
                    <p class="maint-modal__subtitle" id="defectModalSubtitle" style="margin-top: 2px;">Fill in the details and list the items needed to fix this defect.</p>
                </div>
                <button type="button" id="closeDefectModalBtn" class="maint-modal__close" aria-label="Close modal">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- ── FORM ── --}}
        <form id="reportDefectForm" method="POST" action="{{ route('driver.defects.store') }}" enctype="multipart/form-data" novalidate>
            @csrf
            <input type="hidden" name="_method" id="defectFormMethod" value="POST">
            <input type="hidden" name="opened_updated_at" id="defectOpenedUpdatedAt" value="">
            <input type="hidden" name="confirm_overwrite" id="defectConfirmOverwrite" value="0">
            <input type="hidden" name="resubmit_declined" id="defectResubmitDeclined" value="0">

            <div class="maint-modal__body defect-modal__body">

                {{-- Edit Mode Lock Notice --}}
                <div id="defectEditLockNotice" class="hidden mb-3 text-xs text-amber-800 bg-amber-50 border border-amber-200 rounded-md px-3 py-2 flex items-center gap-1.5">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="flex-shrink-0">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span id="defectEditLockNoticeText">Once your department head approves this report, it will be locked.</span>
                </div>

                {{-- Step Indicator --}}
                <div class="defect-stepper" aria-label="Step progress">
                    <div class="defect-stepper__item is-active" id="stepPill1">
                        <span class="defect-stepper__num">1</span>
                        <span class="defect-stepper__name">Details</span>
                    </div>
                    <div class="defect-stepper__line" id="stepperLine"></div>
                    <div class="defect-stepper__item" id="stepPill2">
                        <span class="defect-stepper__num">2</span>
                        <span class="defect-stepper__name">Items</span>
                    </div>
                </div>

                {{-- ════════════ STEP 1: DEFECT DETAILS ════════════ --}}
                <div id="defectStep1" class="defect-step">
                    <div class="maint-modal__section">
                        <h4 class="maint-modal__section-title">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                            DEFECT DETAILS
                        </h4>

                        <div class="defect-grid">
                            @if(auth()->user()->hasRole('department_head'))
                            {{-- 0. Driver (Required for Department Head) --}}
                            <div class="defect-form-group" id="defectDriverGroup">
                                <label for="defectDriverSelect" class="defect-label">
                                    Driver <span class="defect-required">*</span>
                                </label>
                                <div class="defect-searchable-select" id="defectDriverSearchableSelect">
                                    <div class="defect-searchable-select__box">
                                        <svg class="defect-searchable-select__icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="8.5" cy="8.5" r="5.5"></circle>
                                            <path d="M13 13l4 4"></path>
                                        </svg>
                                        <input type="text" id="defectDriverSearch" class="defect-searchable-select__search" placeholder="Search driver name…" autocomplete="off">
                                    </div>
                                    <select name="driver_id" id="defectDriverSelect" class="defect-searchable-select__native" size="4" required>
                                        <option value="" disabled selected>Select a driver</option>
                                        @if(isset($departmentDrivers))
                                            @foreach($departmentDrivers as $dDriver)
                                                @php
                                                    $dPlates = $dDriver->driverVehicleAssignments->map(fn($a) => $a->vehicle)->filter()->pluck('plate_number')->filter()->join(', ');
                                                @endphp
                                                <option value="{{ $dDriver->user_id }}"
                                                        data-name="{{ $dDriver->name }}"
                                                        data-plates="{{ $dPlates }}">
                                                    {{ $dDriver->name }}
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                                <p class="defect-error-msg hidden" id="errDriver">Please select a driver.</p>
                                <p class="defect-hint" id="defectDriverHint">This request will be filed under the driver's name.</p>
                                <div id="driverNoVehicleAlert" class="hidden mt-2 p-2.5 bg-red-50 border border-red-200 rounded-md text-xs text-red-700 flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-red-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span>This driver has no assigned vehicle.</span>
                                </div>
                            </div>
                            @endif

                            {{-- 1. Plate / Serial No. (required searchable dropdown) --}}
                            <div class="defect-form-group {{ auth()->user()->hasRole('department_head') ? '' : 'defect-form-group--full' }}">
                                <label for="defectVehicleSelect" class="defect-label">
                                    Plate / Serial No. <span class="defect-required">*</span>
                                </label>
                                <div class="defect-searchable-select" id="defectSearchableSelect">
                                    <div class="defect-searchable-select__box">
                                        <svg class="defect-searchable-select__icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="8.5" cy="8.5" r="5.5"></circle>
                                            <path d="M13 13l4 4"></path>
                                        </svg>
                                        <input type="text" id="defectVehicleSearch" class="defect-searchable-select__search" placeholder="Search plate, serial, engine, or vehicle model…" autocomplete="off">
                                    </div>
                                    <select name="vehicle_id" id="defectVehicleSelect" class="defect-searchable-select__native" size="4" required {{ auth()->user()->hasRole('department_head') ? 'disabled' : '' }}>
                                        <option value="" disabled selected>{{ auth()->user()->hasRole('department_head') ? 'Select a driver first' : 'Select a plate / serial number' }}</option>
                                        @if(!auth()->user()->hasRole('department_head') && isset($myVehicles))
                                            @foreach($myVehicles as $vehicle)
                                                @php
                                                    $plate = $vehicle->vehicle_display_identifier;
                                                    $type = $vehicle->specific_vehicle_type ?: ucwords(str_replace('_', ' ', (string) $vehicle->vehicle_type));
                                                @endphp
                                                <option value="{{ $vehicle->vehicle_id }}"
                                                        data-plate="{{ $plate }}"
                                                        data-desc="{{ $type }}"
                                                        data-model="{{ $vehicle->model ?? $vehicle->classification_model ?? $vehicle->specific_vehicle_type }}"
                                                        data-search="{{ strtolower(implode(' ', array_filter([$vehicle->plate_number, $vehicle->serial_number, $vehicle->engine_number, $vehicle->model, $vehicle->classification_model, $vehicle->specific_vehicle_type, $vehicle->vehicle_type]))) }}">
                                                    {{ $plate }} @if($type) — {{ $type }} @endif
                                                </option>
                                            @endforeach
                                        @endif
                                    </select>
                                </div>
                                <p class="defect-error-msg hidden" id="errVehicle">Please select a plate number.</p>
                                <p class="defect-hint" id="defectVehicleHint">{{ auth()->user()->hasRole('department_head') ? 'Select a driver first.' : 'Select the vehicle with the defect.' }}</p>
                            </div>

                            {{-- 2. Date (required) --}}
                            <div class="defect-form-group">
                                <label for="defectDateInput" class="defect-label">
                                    Date <span class="defect-required">*</span>
                                </label>
                                <input type="date" id="defectDateInput" name="defect_date" class="maint-modal__input"
                                       value="" max="{{ now()->toDateString() }}" required>
                                <p class="defect-error-msg hidden" id="errDate">Please select a valid date.</p>
                                <p class="defect-lock-hint" id="defectDateLockNotice">Select the observed date carefully. It will be locked after submission.</p>
                            </div>

                            {{-- 4. Office/Department (auto-filled, read-only) --}}
                            <div class="defect-form-group">
                                <label for="defectOfficeInput" class="defect-label">
                                    Office / Department
                                </label>
                                <input type="text" id="defectOfficeInput" class="maint-modal__input maint-modal__input--computed"
                                       value="{{ auth()->user()->department ?: 'General Department' }}" readonly tabindex="-1">
                                <p class="defect-hint">Auto-filled from your account.</p>
                            </div>

                            {{-- 3. Severity (required, 3 selectable pill buttons) --}}
                            <div class="defect-form-group defect-form-group--full">
                                <label class="defect-label">
                                    Severity <span class="defect-required">*</span>
                                </label>
                                <input type="hidden" name="severity" id="defectSeverityInput" value="" required>

                                <div class="defect-severity-pills" role="radiogroup" aria-label="Defect severity">
                                    <button type="button" class="defect-pill defect-pill--low" data-value="low" role="radio" aria-checked="false"
                                            title="Low — can wait">
                                        <span class="defect-pill__indicator"></span>
                                        <span class="defect-pill__title">Low</span>
                                        <span class="defect-pill__desc">can wait</span>
                                    </button>

                                    <button type="button" class="defect-pill defect-pill--medium" data-value="medium" role="radio" aria-checked="false"
                                            title="Medium — needs attention soon">
                                        <span class="defect-pill__indicator"></span>
                                        <span class="defect-pill__title">Medium</span>
                                        <span class="defect-pill__desc">needs attention soon</span>
                                    </button>

                                    <button type="button" class="defect-pill defect-pill--critical" data-value="critical" role="radio" aria-checked="false"
                                            title="Critical — vehicle unsafe or unusable">
                                        <span class="defect-pill__indicator"></span>
                                        <span class="defect-pill__title">Critical</span>
                                        <span class="defect-pill__desc">unsafe / unusable</span>
                                    </button>
                                </div>
                                <p class="defect-error-msg hidden" id="errSeverity">Please select a severity level.</p>
                            </div>

                            <div class="defect-form-group defect-form-group--full">
                                <label for="defectEvidenceImage" class="defect-label">Photo of vehicle defect <span id="defectEvidenceRequired" class="defect-required hidden">*</span></label>
                                <input type="file" id="defectEvidenceImage" name="evidence_image" accept="image/jpeg,image/png,image/webp" class="maint-modal__input">
                                <p class="defect-hint">Required for Critical; optional for Low and Medium. JPG, PNG, or WebP, up to 5 MB.</p>
                                <a id="defectExistingEvidence" class="hidden text-sm text-blue-700 underline" target="_blank" rel="noopener">View current photo</a>
                                <p class="defect-error-msg hidden" id="errEvidenceImage">Attach a photo for a critical defect.</p>
                            </div>

                            {{-- 5. Description/Kind of defect (optional) --}}
                            <div class="defect-form-group defect-form-group--full">
                                <label for="defectDescriptionInput" class="defect-label">
                                    Description / Kind of Defect <span class="text-gray-400 font-normal text-xs">(optional)</span>
                                </label>
                                <input type="text" id="defectDescriptionInput" name="description" class="maint-modal__input"
                                       placeholder="e.g. Repair of L300 Van">
                                <p class="defect-hint">Short description or summary of the problem.</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ════════════ STEP 2: ITEMS NEEDED ════════════ --}}
                <div id="defectStep2" class="defect-step hidden">

                    {{-- Summary strip --}}
                    <div class="defect-summary-strip">
                        <div class="defect-summary-strip__items">
                            <span class="defect-summary-chip hidden" id="summaryDriverChip">
                                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <strong id="summaryDriverVal">—</strong>
                            </span>
                            <span class="defect-summary-chip">
                                <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
                                    <circle cx="7" cy="17" r="2"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 17h6"/><circle cx="17" cy="17" r="2"/>
                                </svg>
                                <strong id="summaryPlateVal">—</strong>
                            </span>
                            <span class="defect-summary-date" id="summaryDateVal">—</span>
                            <span class="defect-summary-badge" id="summarySeverityVal">—</span>
                        </div>
                        <button type="button" id="editStep1Link" class="defect-summary-edit-btn">
                            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                            </svg>
                            Edit
                        </button>
                    </div>

                    {{-- Card: ITEMS NEEDED --}}
                    <div class="maint-modal__section">
                        <div class="maint-modal__parts-head">
                            <h4 class="maint-modal__section-title">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                </svg>
                                ITEMS NEEDED
                            </h4>
                            <button type="button" id="addDefectItemBtn" class="maint-btn-add-part">
                                + Add item
                            </button>
                        </div>
                        <p class="maint-field__hint mb-3">List parts and materials needed like a Request for Materials sheet.</p>

                        {{-- Item rows container --}}
                        <div id="defectItemsList" class="defect-items-table">
                            {{-- Dynamically populated rows --}}
                        </div>
                        <p class="defect-error-msg hidden" id="errItems">Please fill in Quantity, Unit, Particulars, and Remarks for all rows.</p>
                    </div>

                    {{-- Optional Additional Notes --}}
                    <div class="maint-modal__section">
                        <h4 class="maint-modal__section-title">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            ADDITIONAL NOTES <span class="text-gray-400 font-normal text-xs normal-case">(optional)</span>
                        </h4>
                        <textarea name="additional_notes" id="defectAdditionalNotes" rows="2" class="maint-modal__input"
                                  placeholder="Extra remarks or notes for the maintenance staff…"></textarea>
                    </div>
                </div>

            </div>

            {{-- ── STICKY FOOTER ── --}}
            <div class="maint-modal__footer defect-modal__footer">
                <button type="button" id="defectCancelBtn" class="maint-btn-cancel">Cancel</button>

                {{-- Step 1 button --}}
                <button type="button" id="defectContinueBtn" class="maint-btn-confirm-data" disabled>
                    Continue →
                </button>

                {{-- Step 2 buttons --}}
                <button type="button" id="defectBackBtn" class="maint-btn-cancel hidden">
                    ← Back
                </button>
                <button type="submit" id="defectSubmitBtn" class="maint-btn-confirm-data hidden" disabled>
                    <span id="defectSubmitSpinner" class="hidden inline-block mr-1">
                        <svg class="animate-spin h-4 w-4 text-white inline" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </span>
                    <span id="defectSubmitText">Submit report</span>
                </button>
            </div>
        </form>

    </div>
</div>
