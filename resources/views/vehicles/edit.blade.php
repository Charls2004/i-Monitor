@extends('layouts.app')
@section('title', 'Edit Vehicle')

@section('page_css')
<style>
    .vehicle-option-manager__controls {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto auto;
        gap: 0.5rem;
        align-items: center;
    }

    .vehicle-option-manager__search-row {
        margin-bottom: 0.5rem;
    }

    .vehicle-option-manager__controls .maint-btn-inline {
        width: auto;
        min-width: 5rem;
        justify-content: center;
    }

    .vehicle-option-manager__feedback {
        margin-top: 0.5rem;
        font-size: 0.75rem;
        line-height: 1.4;
    }

    .vehicle-option-manager__feedback--success {
        color: #166534;
    }

    .vehicle-option-manager__feedback--error {
        color: #b91c1c;
    }

    .vehicle-option-manager__empty {
        margin-top: 0.5rem;
        font-size: 0.75rem;
        color: #6b7280;
    }

    .vehicle-managed-field-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        align-items: start;
    }

    #editVehicleForm .vehicle-edit-field--missing {
        outline: 2px solid #f59e0b;
        outline-offset: 4px;
        border-radius: 0.375rem;
        background: #fffbeb;
    }

    #editVehicleForm .vehicle-edit-field--missing > label,
    #editVehicleForm .vehicle-edit-field--missing > .maint-field__label {
        color: #92400e;
    }

    #editVehicleForm .vehicle-edit-field--missing > label::after,
    #editVehicleForm .vehicle-edit-field--missing > .maint-field__label::after {
        content: ' Missing';
        color: #b45309;
        font-size: 0.7rem;
        font-weight: 700;
    }

    @media (max-width: 640px) {
        .vehicle-option-manager__controls {
            grid-template-columns: 1fr;
        }

        .vehicle-managed-field-row {
            grid-template-columns: 1fr;
        }

        .vehicle-option-manager__controls .maint-btn-inline,
        .vehicle-option-manager__controls .maint-icon-btn {
            width: 100%;
        }
    }
</style>
@endsection

@section('content')
<div class="mb-6 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Edit Vehicle: {{ $vehicle->vehicle_display_identifier }}</h2>
        <p class="text-sm text-gray-500 mt-1">Update vehicle status, assignment, and documents.</p>
    </div>
    <a href="{{ route('vehicles.index') }}" class="maint-btn-action">← Back to Directory</a>
</div>

<div class="maint-panel-card w-full">
    <div class="maint-panel-card__header">
        <div>
            <h3>Edit Vehicle</h3>
            <p>{{ $vehicle->vehicle_display_identifier }}</p>
        </div>
    </div>
    <form method="POST" action="{{ route('vehicles.update', $vehicle) }}" enctype="multipart/form-data" id="editVehicleForm">
        <div class="maint-panel-card__body space-y-4">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

            {{-- Vehicle Category --}}
            <div>
                <label class="block text-sm font-medium text-gray-700">Vehicle Category</label>
                @if($vehicle->vehicle_type === 'machinery')
                    {{-- Machinery is read-only here; managed by Fuel Staff only --}}
                    <input type="hidden" name="vehicle_type" value="machinery">
                    <div class="mt-1 block w-full rounded-md border-gray-300 bg-gray-50 shadow-sm sm:text-sm px-3 py-2 border text-gray-500">
                        Machinery <span class="text-xs text-gray-400">(managed by Fuel Staff)</span>
                    </div>
                @else
                    <select name="vehicle_type" id="editVehicleTypeSelect" required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                        <option value="motorcycle" {{ $vehicle->vehicle_type == 'motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                        <option value="four_wheels" {{ $vehicle->vehicle_type == 'four_wheels' ? 'selected' : '' }}>Four-Wheel</option>
                        <option value="floater" {{ $vehicle->vehicle_type == 'floater' ? 'selected' : '' }}>Floater / Heavy Equipment</option>
                        {{-- Machinery is NOT available here; managed exclusively by Fuel Staff --}}
                    </select>
                @endif
            </div>

            {{-- File No --}}
            <div>
                <label class="block text-sm font-medium text-gray-700">File No. <span class="text-red-500">*</span></label>
                <input type="text" name="file_no" id="editFileNoInput"
                    value="{{ $vehicle->file_no }}" required
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>

            {{-- Specific Vehicle Type --}}
            @include('vehicles._managed_option_field', [
                'name' => 'specific_vehicle_type',
                'id' => 'editSpecificVehicleType',
                'label' => 'Specific Vehicle Type',
                'required' => true,
                'category' => 'specific_vehicle_type',
                'options' => $vehicleFormOptions['specific_vehicle_type'] ?? collect(),
                'value' => $vehicle->specific_vehicle_type,
                'placeholder' => 'Select a specific vehicle type',
                'inputPlaceholder' => 'Add a new specific vehicle type',
                'completenessKey' => 'specific_vehicle_type',
            ])

            {{-- Plate Number (hidden for floaters) --}}
            <div id="editPlateNumberField" {{ $vehicle->vehicle_type === 'floater' ? 'style=display:none' : '' }}>
                <label class="block text-sm font-medium text-gray-700">Plate Number</label>
                <input type="text" name="plate_number" id="editPlateNumberInput"
                    value="{{ $vehicle->plate_number }}"
                    {{ $vehicle->vehicle_type !== 'floater' ? 'required' : '' }}
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>

            <div class="vehicle-managed-field-row">
                @include('vehicles._managed_option_field', [
                    'name' => 'classification_model',
                    'id' => 'editVehicleClassificationModelSelect',
                    'label' => 'Classification / Model',
                    'required' => true,
                    'category' => 'classification_model',
                    'options' => $vehicleFormOptions['classification_model'] ?? collect(),
                    'value' => $vehicle->classification_model,
                    'placeholder' => 'Select a classification / model',
                    'inputPlaceholder' => 'Add a new classification / model',
                ])

                @if(auth()->user()->hasRole('admin'))
                    @include('vehicles._managed_option_field', [
                        'name' => 'assigned_to',
                        'id' => 'editVehicleAssignedToSelect',
                        'label' => 'Assigned To (Driver/Department)',
                        'required' => true,
                        'category' => 'department_name',
                        'options' => $vehicleFormOptions['assigned_to'] ?? collect(),
                        'value' => $vehicle->assigned_to,
                        'placeholder' => 'Select a department / person',
                        'inputPlaceholder' => 'Add a new assigned-to option',
                    ])
                @else
                    <div data-missing-field="assigned_to">
                        <label class="block text-sm font-medium text-gray-700">Assigned To (Department)</label>
                        <input type="text" value="{{ $vehicle->assigned_to }}" readonly class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 text-gray-600 shadow-sm cursor-not-allowed">
                        <p class="text-xs text-gray-500 mt-1">Only Administrators can change vehicle department assignments.</p>
                    </div>
                @endif
            </div>



            <div>
                <label class="block text-sm font-medium text-gray-700">Status</label>
                <select name="status" required
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    <option value="serviceable" {{ $vehicle->status == 'serviceable' ? 'selected' : '' }}>Serviceable</option>
                    <option value="unserviceable" {{ $vehicle->status == 'unserviceable' ? 'selected' : '' }}>Unserviceable</option>
                </select>
            </div>

            {{-- Remarks --}}
            @include('vehicles._managed_option_field', [
                'name' => 'remarks',
                'id' => 'editVehicleRemarksSelect',
                'label' => 'Remarks',
                'required' => false,
                'category' => 'remarks',
                'options' => $vehicleFormOptions['remarks'] ?? collect(),
                'value' => $vehicle->remarks,
                'placeholder' => 'Select a remark',
                'inputPlaceholder' => 'Add a new remark',
            ])

            {{-- Specifications --}}
            <div class="col-span-1 md:col-span-2">
                <p class="text-sm font-medium text-gray-700 mb-2">Specification:</p>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-xs font-medium text-gray-500">Engine No. <span class="text-red-500">*</span></label>
                        <input type="text" name="engine_number" value="{{ $vehicle->engine_number }}"
                            required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border"
                            placeholder="e.g. 2NZ-0123456">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500">{{ $vehicle->vehicle_type === 'floater' ? 'Serial No.' : 'Chassis No.' }} <span class="text-red-500">*</span></label>
                        <input type="text" name="chassis_number" value="{{ $vehicle->chassis_number }}"
                            required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border"
                            placeholder="{{ $vehicle->vehicle_type === 'floater' ? 'e.g. KOMD65C-260005' : 'e.g. MHF0123456789' }}">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500">Color <span class="text-red-500">*</span></label>
                        <input type="text" name="color" value="{{ $vehicle->color }}"
                            required
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border"
                            placeholder="Color">
                    </div>
                </div>
            </div>

        </div>

        <div id="registrationInsuranceDates" class="col-span-1 md:col-span-2 mt-4 pt-4 border-t border-gray-200">
            <h4 id="ltoRegistrationTitle" class="text-sm font-semibold text-gray-800 mb-2">LTO Registration (OR / CR)</h4>
            <div id="registrationLtoFields" class="grid grid-cols-1 gap-4 mb-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700">OR Number</label>
                        <input type="text" name="or_number" id="editOrNumberInput" value="{{ optional($vehicle->latestRegistration)->or_number }}" placeholder="e.g. OR No. 123456789" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">CR Number</label>
                        <input type="text" name="cr_number" id="editCrNumberInput" value="{{ optional($vehicle->latestRegistration)->cr_number }}" placeholder="e.g. CR No. 987654321" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Issue Date</label>
                        <input type="date" name="registration_issue_date" value="{{ optional($vehicle->latestRegistration)->issue_date }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Due Date</label>
                        <input type="date" name="registration_expiry_date" value="{{ optional($vehicle->latestRegistration)->expiry_date }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    </div>
                </div>
            </div>

            <h4 class="text-sm font-semibold text-gray-800 mb-2">Insurance</h4>
            <div id="insuranceFields" class="grid grid-cols-1 gap-4 mb-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Provider</label>
                        <input type="text" name="insurance_provider" value="{{ optional($vehicle->latestInsurance)->provider }}" placeholder="Insurance company" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Policy Number</label>
                        <input type="text" name="insurance_policy_number" value="{{ optional($vehicle->latestInsurance)->policy_number }}" placeholder="Policy no." class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Issue Date</label>
                        <input type="date" name="insurance_issue_date" value="{{ optional($vehicle->latestInsurance)->issue_date }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700">Due Date</label>
                        <input type="date" name="insurance_expiry_date" value="{{ optional($vehicle->latestInsurance)->expiry_date }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    </div>
                </div>
            </div>
        </div>

        <div class="border-t border-gray-200 pt-6">
            <h4 class="text-sm font-semibold text-gray-800 mb-1">Update Documents (Optional)</h4>
            <p class="text-xs text-gray-500 mb-4">Only upload files here if you need to replace the existing ones. Leave blank to keep current documents.</p>

            <div class="border border-gray-200 rounded-xl p-5 bg-gray-50 inline-block w-full">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-4">

                    {{-- Left column --}}
                    <div class="flex flex-col gap-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Vehicle Image</label>
                            <input type="file" name="vehicle_image" accept="image/*"
                                   class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Insurance Document</label>
                            <input type="file" name="insurance_document" accept="image/*,.pdf"
                                   class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        </div>
                    </div>

                    {{-- Right column (OR/CR hidden for floaters) --}}
                    <div class="flex flex-col gap-4" id="editOrCrColumn" {{ $vehicle->vehicle_type === 'floater' ? 'style=display:none' : '' }}>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Official Receipt (OR)</label>
                            <input type="file" name="or_document" accept="image/*,.pdf"
                                   class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-700 mb-1.5">Certificate of Registration (CR)</label>
                            <input type="file" name="cr_document" accept="image/*,.pdf"
                                   class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                        </div>
                    </div>

                </div>
            </div>
        </div>

        </div>
        <div class="maint-modal__footer">
            <button type="submit" class="maint-btn-confirm">Save Changes</button>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script>
(function () {
    const form = document.getElementById('editVehicleForm');
    const typeSelect    = document.getElementById('editVehicleTypeSelect');
    const plateField    = document.getElementById('editPlateNumberField');
    const plateInput    = document.getElementById('editPlateNumberInput');
    const orCrColumn    = document.getElementById('editOrCrColumn');
    const missingFields = @js($missingVehicleFields);
    const floaterExcludedFields = @js(\App\Services\VehicleRegistrationCompleteness::FLOATER_EXCLUDED_KEYS);
    const resolvedFields = new Set();
    const inputNames = {
        issue_date: 'registration_issue_date',
        expiry_date: 'registration_expiry_date',
    };

    function highlightMissingFields(event) {
        missingFields.forEach(function (key) {
            const input = form.elements.namedItem(inputNames[key] || key)
                || form.querySelector(`[data-missing-field="${key}"] input`);
            if (!input) return;

            const wrapper = input.closest('.maint-field') || input.parentElement;
            if (!wrapper) return;

            if (event?.target === input) {
                const value = input.type === 'file' ? input.files.length : String(input.value || '').trim();
                const isPlaceholder = ['PENDING', 'N/A', 'NA', 'TBD'].includes(String(value).toUpperCase());
                if (value && !isPlaceholder) resolvedFields.add(key);
                else resolvedFields.delete(key);
            }

            const isExcluded = typeSelect?.value === 'floater' && floaterExcludedFields.includes(key);
            wrapper.classList.toggle('vehicle-edit-field--missing', !isExcluded && !resolvedFields.has(key));
        });
    }

    function updateFields() {
        const type = typeSelect.value;
        const isFloater = type === 'floater';

        // Plate number
        if (plateField) plateField.style.display = isFloater ? 'none' : '';
        if (plateInput) {
            plateInput.required = !isFloater;
            if (isFloater) plateInput.value = '';
        }

        const registrationLtoFields = document.getElementById('registrationLtoFields');
        const ltoRegistrationTitle = document.getElementById('ltoRegistrationTitle');
        if (registrationLtoFields) {
            registrationLtoFields.style.display = isFloater ? 'none' : '';
            if (ltoRegistrationTitle) ltoRegistrationTitle.style.display = isFloater ? 'none' : '';
            registrationLtoFields.querySelectorAll('input').forEach(input => {
                input.disabled = isFloater;
            });
        }

        // OR / CR column
        if (orCrColumn) orCrColumn.style.display = isFloater ? 'none' : '';
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', updateFields);
    }
    form.addEventListener('input', highlightMissingFields);
    form.addEventListener('change', highlightMissingFields);
    highlightMissingFields();
})();
</script>
@include('vehicles._managed_option_script')
@endsection
