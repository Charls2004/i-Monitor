<div id="staffDefectModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-labelledby="staffDefectModalTitle">
    <div class="maint-modal__backdrop" id="staffDefectModalBackdrop"></div>
    <div class="maint-modal__panel defect-modal__panel" style="max-width:58rem;width:100%;">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top" style="align-items:center;gap:.875rem;">
                <img src="{{ asset('images/orglogo.png') }}" alt="Municipality Logo" style="width:40px;height:40px;object-fit:contain;border-radius:6px;background:#fff;padding:2px;flex-shrink:0;">
                <div class="maint-modal__header-main">
                    <div style="font-size:.68rem;color:rgba(255,255,255,.78);font-weight:600;letter-spacing:.04em;text-transform:uppercase;margin-bottom:2px;">MUNICIPALITY OF CARMEN — MAINTENANCE</div>
                    <div style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;">
                        <h3 id="staffDefectModalTitle" class="maint-modal__title" style="margin:0;font-size:1.1rem;font-weight:700;">Report Defect</h3>
                        <span id="staffDefectPlateChip" class="maint-modal__plate hidden"><span id="staffDefectPlateChipText"></span></span>
                    </div>
                    <p class="maint-modal__subtitle" style="margin-top:2px;">Fill in the details and list the items needed to fix this defect.</p>
                </div>
                <button type="button" id="closeStaffDefectModalBtn" class="maint-modal__close" aria-label="Close modal">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <form method="POST" action="{{ route('defects.admin-store') }}" id="staffDefectForm" enctype="multipart/form-data" novalidate>
            @csrf
            <div class="maint-modal__body defect-modal__body">
                <div class="defect-stepper" aria-label="Step progress">
                    <button type="button" class="defect-stepper__item is-active" id="staffStepPill1">
                        <span class="defect-stepper__num">1</span><span class="defect-stepper__name">Details</span>
                    </button>
                    <div class="defect-stepper__line" id="staffStepperLine"></div>
                    <button type="button" class="defect-stepper__item" id="staffStepPill2">
                        <span class="defect-stepper__num">2</span><span class="defect-stepper__name">Items</span>
                    </button>
                </div>

                <div id="staffDefectStep1" class="defect-step">
                    <div class="maint-modal__section">
                        <h4 class="maint-modal__section-title">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            DEFECT DETAILS
                        </h4>
                        <div class="defect-grid">
                            <div class="defect-form-group">
                                <label for="staffHeadSelect" class="defect-label">Department Head <span class="defect-required">*</span></label>
                                <div class="defect-searchable-select">
                                    <div class="defect-searchable-select__box">
                                        <svg class="defect-searchable-select__icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="8.5" cy="8.5" r="5.5"/><path d="M13 13l4 4"/></svg>
                                        <input type="text" id="staffHeadSearch" class="defect-searchable-select__search" placeholder="Search department head name or office..." autocomplete="off">
                                    </div>
                                    <select name="department_head_id" id="staffHeadSelect" class="defect-searchable-select__native" size="4" required>
                                        <option value="" disabled selected>Select a department head</option>
                                        @foreach($departmentHeads as $head)
                                            <option value="{{ $head->user_id }}" data-name="{{ $head->name }}" data-department="{{ $head->department }}" @selected(old('department_head_id') == $head->user_id)>
                                                {{ $head->name }}{{ $head->department ? ' — '.$head->department : '' }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <p class="defect-error-msg hidden" id="staffErrHead">Please select a department head.</p>
                                <p class="defect-hint">Submitting this report approves it and creates an Unpaid maintenance record.</p>
                            </div>

                            <div class="defect-form-group">
                                <label for="staffDriverSelect" class="defect-label">Driver <span class="defect-required">*</span></label>
                                <div class="defect-searchable-select">
                                    <div class="defect-searchable-select__box">
                                        <svg class="defect-searchable-select__icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="8.5" cy="8.5" r="5.5"/><path d="M13 13l4 4"/></svg>
                                        <input type="text" id="staffDriverSearch" class="defect-searchable-select__search" placeholder="Search driver name..." autocomplete="off" disabled>
                                    </div>
                                    <select name="driver_id" id="staffDriverSelect" class="defect-searchable-select__native" size="4" data-old="{{ old('driver_id') }}" disabled required>
                                        <option value="" disabled selected>Select a department head first</option>
                                    </select>
                                </div>
                                <p class="defect-error-msg hidden" id="staffErrDriver">Please select a driver.</p>
                                <p class="defect-hint">This request will be filed under the driver's name.</p>
                            </div>

                            <div class="defect-form-group defect-form-group--full">
                                <label for="staffVehicleSelect" class="defect-label">Plate / Serial No. <span class="defect-required">*</span></label>
                                <div class="defect-searchable-select">
                                    <div class="defect-searchable-select__box">
                                        <svg class="defect-searchable-select__icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="8.5" cy="8.5" r="5.5"/><path d="M13 13l4 4"/></svg>
                                        <input type="text" id="staffVehicleSearch" class="defect-searchable-select__search" placeholder="Search plate, serial, engine, or vehicle model..." autocomplete="off" disabled>
                                    </div>
                                    <select name="vehicle_id" id="staffVehicleSelect" class="defect-searchable-select__native" size="4" data-old="{{ old('vehicle_id') }}" disabled required>
                                        <option value="" disabled selected>Select a driver first</option>
                                    </select>
                                </div>
                                <p class="defect-error-msg hidden" id="staffErrVehicle">Please select a vehicle.</p>
                                <p class="defect-hint" id="staffVehicleHint">Select a department head, then a driver.</p>
                            </div>

                            <div class="defect-form-group">
                                <label for="staffDefectDate" class="defect-label">Date <span class="defect-required">*</span></label>
                                <input type="date" name="defect_date" id="staffDefectDate" class="maint-modal__input" value="{{ old('defect_date') }}" max="{{ now()->toDateString() }}" required>
                                <p class="defect-error-msg hidden" id="staffErrDate">Please select a valid date.</p>
                                <p class="defect-lock-hint">Select the observed date carefully. It will be locked after submission.</p>
                            </div>
                            <div class="defect-form-group">
                                <label for="staffOfficeInput" class="defect-label">Office / Department</label>
                                <input type="text" id="staffOfficeInput" class="maint-modal__input maint-modal__input--computed" value="Select a department head" readonly tabindex="-1">
                                <p class="defect-hint">Auto-filled from the selected department head.</p>
                            </div>

                            <div class="defect-form-group defect-form-group--full">
                                <label class="defect-label">Severity <span class="defect-required">*</span></label>
                                <input type="hidden" name="severity" id="staffSeverityInput" value="{{ old('severity') }}" required>
                                <div class="defect-severity-pills" role="radiogroup" aria-label="Defect severity">
                                    @foreach(['low' => ['Low','can wait'], 'medium' => ['Medium','needs attention soon'], 'critical' => ['Critical','unsafe / unusable']] as $value => $severity)
                                        <button type="button" class="defect-pill defect-pill--{{ $value }} {{ old('severity') === $value ? 'is-selected' : '' }}" data-value="{{ $value }}" role="radio" aria-checked="{{ old('severity') === $value ? 'true' : 'false' }}">
                                            <span class="defect-pill__indicator"></span><span class="defect-pill__title">{{ $severity[0] }}</span><span class="defect-pill__desc">{{ $severity[1] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                                <p class="defect-error-msg hidden" id="staffErrSeverity">Please select a severity level.</p>
                            </div>
                            <div class="defect-form-group defect-form-group--full">
                                <label for="staffEvidenceImage" class="defect-label">Photo of vehicle defect <span id="staffEvidenceRequired" class="defect-required hidden">*</span></label>
                                <input type="file" id="staffEvidenceImage" name="evidence_image" accept="image/jpeg,image/png,image/webp" class="maint-modal__input">
                                <p class="defect-hint">Required for Critical; optional for Low and Medium. JPG, PNG, or WebP, up to 5 MB.</p>
                                <p class="defect-error-msg hidden" id="staffErrEvidence">Attach a photo for a critical defect.</p>
                            </div>

                            <div class="defect-form-group defect-form-group--full">
                                <label for="staffDefectDescription" class="defect-label">Description / Kind of Defect <span class="text-gray-400 font-normal text-xs">(optional)</span></label>
                                <input type="text" name="description" id="staffDefectDescription" class="maint-modal__input" value="{{ old('description') }}" placeholder="e.g. Repair of L300 Van">
                            </div>
                        </div>
                    </div>
                </div>

                <div id="staffDefectStep2" class="defect-step hidden">
                    <div class="defect-summary-strip">
                        <div class="defect-summary-strip__items">
                            <span class="defect-summary-chip"><strong id="staffSummaryHead">—</strong></span>
                            <span class="defect-summary-chip"><strong id="staffSummaryDriver">—</strong></span>
                            <span class="defect-summary-chip"><strong id="staffSummaryVehicle">—</strong></span>
                            <span class="defect-summary-date" id="staffSummaryDate">—</span>
                            <span class="defect-summary-badge" id="staffSummarySeverity">—</span>
                        </div>
                        <button type="button" id="staffEditDetailsBtn" class="defect-summary-edit-btn">Edit</button>
                    </div>

                    <div class="maint-modal__section">
                        <div class="maint-modal__parts-head">
                            <h4 class="maint-modal__section-title">ITEMS NEEDED</h4>
                            <button type="button" id="addStaffDefectItemBtn" class="maint-btn-add-part">+ Add item</button>
                        </div>
                        <p class="maint-field__hint mb-3">List parts and materials needed like a Request for Materials sheet.</p>
                        <div id="staffDefectItems" class="defect-items-table"></div>
                        <p class="defect-error-msg hidden" id="staffErrItems">Please complete Quantity, Unit, Particulars, and Remarks for every item.</p>
                    </div>

                    <div class="maint-modal__section">
                        <h4 class="maint-modal__section-title">ADDITIONAL NOTES <span class="text-gray-400 font-normal text-xs normal-case">(optional)</span></h4>
                        <textarea name="additional_notes" id="staffDefectNotes" rows="2" class="maint-modal__input" placeholder="Extra remarks or notes for the maintenance staff...">{{ old('additional_notes') }}</textarea>
                    </div>
                </div>
            </div>

            <div class="maint-modal__footer defect-modal__footer">
                <button type="button" id="cancelStaffDefectModalBtn" class="maint-btn-cancel">Cancel</button>
                <button type="button" id="staffDefectBackBtn" class="maint-btn-cancel hidden">← Back</button>
                <button type="button" id="staffDefectContinueBtn" class="maint-btn-confirm-data" disabled>Continue →</button>
                <button type="submit" id="staffDefectSubmitBtn" class="maint-btn-confirm-data hidden" disabled>Submit Report</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('staffDefectModal');
    const form = document.getElementById('staffDefectForm');
    const headSelect = document.getElementById('staffHeadSelect');
    const driverSelect = document.getElementById('staffDriverSelect');
    const vehicleSelect = document.getElementById('staffVehicleSelect');
    const headSearch = document.getElementById('staffHeadSearch');
    const driverSearch = document.getElementById('staffDriverSearch');
    const vehicleSearch = document.getElementById('staffVehicleSearch');
    const dateInput = document.getElementById('staffDefectDate');
    const severityInput = document.getElementById('staffSeverityInput');
    const evidenceInput = document.getElementById('staffEvidenceImage');
    const severityPills = modal.querySelectorAll('.defect-pill');
    const step1 = document.getElementById('staffDefectStep1');
    const step2 = document.getElementById('staffDefectStep2');
    const pill1 = document.getElementById('staffStepPill1');
    const pill2 = document.getElementById('staffStepPill2');
    const line = document.getElementById('staffStepperLine');
    const continueBtn = document.getElementById('staffDefectContinueBtn');
    const backBtn = document.getElementById('staffDefectBackBtn');
    const submitBtn = document.getElementById('staffDefectSubmitBtn');
    const items = document.getElementById('staffDefectItems');
    const departmentDrivers = @json($departmentDriverMap);
    const driverVehicles = @json($driverVehicleMap);
    const oldItems = @json(old('items', []));
    let itemIndex = 0;

    function selectedText(select) {
        const option = select.options[select.selectedIndex];
        return option && option.value ? option.textContent.trim() : '—';
    }

    function filterSelect(input, select) {
        const query = input.value.toLowerCase().trim();
        Array.from(select.options).forEach(option => {
            if (option.value) option.style.display = option.textContent.toLowerCase().includes(query) ? '' : 'none';
        });
    }

    function openSearchableSelect(input) {
        if (!input.disabled) input.closest('.defect-searchable-select')?.classList.add('is-open');
    }

    function closeSearchableSelect(input) {
        input.closest('.defect-searchable-select')?.classList.remove('is-open');
    }

    function showSelectedValue(input, select) {
        const option = select.options[select.selectedIndex];
        if (option && option.value) input.value = option.textContent.trim();
        closeSearchableSelect(input);
    }

    function fillSelect(select, rows, placeholder, valueKey, labelKey, oldValue) {
        select.innerHTML = `<option value="" disabled selected>${placeholder}</option>`;
        rows.forEach(row => {
            const option = document.createElement('option');
            option.value = row[valueKey];
            option.textContent = row[labelKey];
            option.selected = String(row[valueKey]) === String(oldValue || '');
            select.appendChild(option);
        });
        select.disabled = rows.length === 0;
    }

    function vehicleIdentifier(vehicle) {
        return vehicle.identifier || vehicle.display || 'No identifier available';
    }

    function vehicleLabel(vehicle) {
        const identifier = vehicleIdentifier(vehicle);
        return vehicle.model ? `${identifier} — ${vehicle.model}` : identifier;
    }

    function loadDrivers() {
        const headOption = headSelect.options[headSelect.selectedIndex];
        showSelectedValue(headSearch, headSelect);
        document.getElementById('staffOfficeInput').value = headOption?.dataset.department || 'Select a department head';
        fillSelect(driverSelect, departmentDrivers[headSelect.value] || [], 'Select a driver', 'user_id', 'name', driverSelect.dataset.old);
        driverSelect.dataset.old = '';
        driverSearch.disabled = driverSelect.disabled;
        driverSearch.value = '';
        loadVehicles();
        validateDetails();
    }

    function loadVehicles() {
        const vehicles = driverVehicles[driverSelect.value] || [];
        showSelectedValue(driverSearch, driverSelect);
        vehicleSelect.innerHTML = '<option value="" disabled selected>Select a plate / serial number</option>';
        vehicles.forEach(vehicle => {
            const option = document.createElement('option');
            option.value = vehicle.vehicle_id;
            option.textContent = vehicleLabel(vehicle);
            option.dataset.identifier = vehicleIdentifier(vehicle);
            option.dataset.search = [vehicle.plate_number, vehicle.serial_number, vehicle.engine_number, vehicle.model].filter(Boolean).join(' ').toLowerCase();
            option.selected = String(vehicle.vehicle_id) === String(vehicleSelect.dataset.old || '');
            vehicleSelect.appendChild(option);
        });
        vehicleSelect.disabled = vehicles.length === 0;
        vehicleSelect.dataset.old = '';
        vehicleSearch.disabled = vehicleSelect.disabled;
        vehicleSearch.value = '';
        if (vehicleSelect.value) showSelectedValue(vehicleSearch, vehicleSelect);
        document.getElementById('staffVehicleHint').textContent = vehicleSelect.disabled ? 'This driver has no assigned vehicle.' : 'Select the vehicle with the defect.';
        updatePlateChip();
        validateDetails();
    }

    function updatePlateChip() {
        const chip = document.getElementById('staffDefectPlateChip');
        if (vehicleSelect.value) {
            document.getElementById('staffDefectPlateChipText').textContent = vehicleSelect.options[vehicleSelect.selectedIndex]?.dataset.identifier || selectedText(vehicleSelect);
            chip.classList.remove('hidden');
        } else {
            chip.classList.add('hidden');
        }
    }

    function validateDetails(showErrors = false) {
        const fields = [
            [headSelect.value, 'staffErrHead'], [driverSelect.value, 'staffErrDriver'],
            [vehicleSelect.value, 'staffErrVehicle'], [dateInput.value, 'staffErrDate'],
            [severityInput.value, 'staffErrSeverity']
        ];
        const evidenceValid = severityInput.value !== 'critical' || evidenceInput.files.length > 0;
        document.getElementById('staffErrEvidence').classList.toggle('hidden', !showErrors || evidenceValid);
        const valid = fields.every(([value]) => Boolean(value)) && evidenceValid;
        fields.forEach(([value, id]) => document.getElementById(id).classList.toggle('hidden', !showErrors || Boolean(value)));
        continueBtn.disabled = !valid;
        return valid;
    }

    function validateItems(showErrors = false) {
        const rows = Array.from(items.querySelectorAll('.defect-item-row'));
        const valid = rows.length > 0 && rows.every(row => {
            const qty = Number(row.querySelector('.item-qty').value);
            const unit = row.querySelector('.item-unit-final').value.trim();
            const particulars = row.querySelector('.item-particulars').value.trim();
            const remarks = row.querySelector('.item-remarks').value.trim();
            return qty > 0 && unit && particulars && remarks;
        });
        document.getElementById('staffErrItems').classList.toggle('hidden', !showErrors || valid);
        submitBtn.disabled = !valid;
        return valid;
    }

    function showStep(number) {
        if (number === 2 && !validateDetails(true)) return;
        const onItems = number === 2;
        step1.classList.toggle('hidden', onItems);
        step2.classList.toggle('hidden', !onItems);
        pill1.classList.toggle('is-active', !onItems);
        pill1.classList.toggle('is-done', onItems);
        pill2.classList.toggle('is-active', onItems);
        line.classList.toggle('is-done', onItems);
        continueBtn.classList.toggle('hidden', onItems);
        backBtn.classList.toggle('hidden', !onItems);
        submitBtn.classList.toggle('hidden', !onItems);
        if (onItems) {
            document.getElementById('staffSummaryHead').textContent = selectedText(headSelect);
            document.getElementById('staffSummaryDriver').textContent = selectedText(driverSelect);
            document.getElementById('staffSummaryVehicle').textContent = selectedText(vehicleSelect);
            document.getElementById('staffSummaryDate').textContent = dateInput.value;
            document.getElementById('staffSummarySeverity').textContent = severityInput.value.toUpperCase();
            validateItems();
        }
    }

    function addItem(data = {}) {
        const index = itemIndex++;
        const row = document.createElement('div');
        row.className = 'defect-item-row';
        row.dataset.index = index;
        row.innerHTML = `
            <div class="defect-item-cell"><label class="defect-item-label">Qty <span class="defect-required">*</span></label><input type="number" min="1" name="items[${index}][quantity]" class="defect-item-input item-qty" value="${data.quantity || 1}" required></div>
            <div class="defect-item-cell"><label class="defect-item-label">Unit <span class="defect-required">*</span></label><select class="defect-item-input item-unit-select"><option value="pc">pc</option><option value="pcs">pcs</option><option value="set">set</option><option value="pair">pair</option><option value="liter">liter</option><option value="kg">kg</option><option value="other">other</option></select><input type="text" class="defect-item-input item-custom-unit hidden" placeholder="Custom unit"><input type="hidden" name="items[${index}][unit]" class="item-unit-final" value="pc"></div>
            <div class="defect-item-cell defect-item-cell--full"><label class="defect-item-label">Particulars <span class="defect-required">*</span></label><input type="text" name="items[${index}][particulars]" class="defect-item-input item-particulars" placeholder="e.g. Tires, 195R15, GT" required></div>
            <div class="defect-item-cell"><label class="defect-item-label">Est. Cost</label><input type="number" min="0" step=".01" name="items[${index}][estimated_cost]" class="defect-item-input item-cost" value="${data.estimated_cost || ''}" placeholder="Optional"></div>
            <div class="defect-item-cell defect-item-cell--full"><label class="defect-item-label">Remarks <span class="defect-required">*</span></label><input type="text" name="items[${index}][remarks]" class="defect-item-input item-remarks" placeholder="e.g. Replacement" required></div>
            <button type="button" class="defect-item-remove-btn" title="Remove row" aria-label="Remove row">×</button>`;

        const unitSelect = row.querySelector('.item-unit-select');
        const customUnit = row.querySelector('.item-custom-unit');
        const finalUnit = row.querySelector('.item-unit-final');
        const unit = (data.unit || 'pc').toLowerCase();
        if (Array.from(unitSelect.options).some(option => option.value === unit) && unit !== 'other') {
            unitSelect.value = unit;
            finalUnit.value = unit;
        } else {
            unitSelect.value = 'other'; customUnit.classList.remove('hidden'); customUnit.value = data.unit || ''; finalUnit.value = data.unit || '';
        }
        row.querySelector('.item-particulars').value = data.particulars || '';
        row.querySelector('.item-remarks').value = data.remarks || '';
        unitSelect.addEventListener('change', function () {
            customUnit.classList.toggle('hidden', this.value !== 'other');
            finalUnit.value = this.value === 'other' ? customUnit.value.trim() : this.value;
            if (this.value === 'other') customUnit.focus();
            validateItems();
        });
        customUnit.addEventListener('input', function () { finalUnit.value = this.value.trim(); validateItems(); });
        row.querySelectorAll('input').forEach(input => input.addEventListener('input', validateItems));
        row.querySelector('.defect-item-remove-btn').addEventListener('click', function () {
            if (items.children.length > 1) row.remove();
            updateRemoveButtons(); validateItems();
        });
        items.appendChild(row);
        updateRemoveButtons(); validateItems();
    }

    function updateRemoveButtons() {
        items.querySelectorAll('.defect-item-remove-btn').forEach(button => button.disabled = items.children.length <= 1);
    }

    function openModal() { modal.classList.remove('hidden'); document.body.classList.add('overflow-hidden'); validateDetails(); }
    function closeModal() { modal.classList.add('hidden'); document.body.classList.remove('overflow-hidden'); showStep(1); }

    [headSearch, driverSearch, vehicleSearch].forEach(input => {
        input.addEventListener('focus', () => openSearchableSelect(input));
    });
    headSearch.addEventListener('input', () => { openSearchableSelect(headSearch); filterSelect(headSearch, headSelect); });
    driverSearch.addEventListener('input', () => { openSearchableSelect(driverSearch); filterSelect(driverSearch, driverSelect); });
    vehicleSearch.addEventListener('input', () => {
        openSearchableSelect(vehicleSearch);
        const query = vehicleSearch.value.toLowerCase().trim();
        Array.from(vehicleSelect.options).forEach(option => {
            if (option.value) option.style.display = !query || `${option.textContent} ${option.dataset.search || ''}`.toLowerCase().includes(query) ? '' : 'none';
        });
    });
    headSelect.addEventListener('change', loadDrivers);
    driverSelect.addEventListener('change', loadVehicles);
    vehicleSelect.addEventListener('change', function () { showSelectedValue(vehicleSearch, vehicleSelect); updatePlateChip(); validateDetails(); });
    dateInput.addEventListener('change', validateDetails);
    severityPills.forEach(pill => pill.addEventListener('click', function () {
        severityPills.forEach(item => { item.classList.remove('is-selected'); item.setAttribute('aria-checked', 'false'); });
        this.classList.add('is-selected'); this.setAttribute('aria-checked', 'true'); severityInput.value = this.dataset.value;
        document.getElementById('staffEvidenceRequired').classList.toggle('hidden', severityInput.value !== 'critical');
        validateDetails();
    }));
    continueBtn.addEventListener('click', () => showStep(2));
    backBtn.addEventListener('click', () => showStep(1));
    pill1.addEventListener('click', () => showStep(1));
    document.getElementById('staffEditDetailsBtn').addEventListener('click', () => showStep(1));
    document.getElementById('addStaffDefectItemBtn').addEventListener('click', () => addItem());
    document.getElementById('openStaffDefectModalBtn')?.addEventListener('click', openModal);
    document.getElementById('closeStaffDefectModalBtn').addEventListener('click', closeModal);
    document.getElementById('cancelStaffDefectModalBtn').addEventListener('click', closeModal);
    document.getElementById('staffDefectModalBackdrop').addEventListener('click', closeModal);
    evidenceInput.addEventListener('change', () => validateDetails());
    form.addEventListener('submit', event => { if (!validateDetails(true) || !validateItems(true)) event.preventDefault(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal(); });
    document.addEventListener('click', event => {
        modal.querySelectorAll('.defect-searchable-select.is-open').forEach(dropdown => {
            if (!dropdown.contains(event.target)) dropdown.classList.remove('is-open');
        });
    });

    (oldItems.length ? oldItems : [{}]).forEach(addItem);
    if (headSelect.value) loadDrivers();
    @if($errors->hasAny(['department_head_id', 'driver_id', 'vehicle_id', 'defect_date', 'severity', 'items']))
        openModal();
    @endif
});
</script>
@endpush
