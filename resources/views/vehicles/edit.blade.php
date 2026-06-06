@extends('layouts.app')
@section('title', 'Edit Vehicle')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Edit Vehicle: {{ $vehicle->plate_number ?: 'Floater' }}</h2>
        <p class="text-sm text-gray-500 mt-1">Update vehicle status, assignment, and documents.</p>
    </div>
    <a href="{{ route('vehicles.index') }}" class="maint-btn-action">← Back to Directory</a>
</div>

<div class="maint-panel-card w-full">
    <div class="maint-panel-card__header">
        <div>
            <h3>Edit Vehicle</h3>
            <p>{{ $vehicle->plate_number ?: ($vehicle->specific_vehicle_type ?: ucfirst(str_replace('_', ' ', $vehicle->vehicle_type))) }}</p>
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
                <select name="vehicle_type" id="editVehicleTypeSelect" required
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    <option value="motorcycle" {{ $vehicle->vehicle_type == 'motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                    <option value="four_wheels" {{ $vehicle->vehicle_type == 'four_wheels' ? 'selected' : '' }}>Four-Wheel</option>
                    <option value="floater" {{ $vehicle->vehicle_type == 'floater' ? 'selected' : '' }}>Floater / Heavy Equipment</option>
                </select>
            </div>

            {{-- Specific Vehicle Type --}}
            <div>
                <label class="block text-sm font-medium text-gray-700">Specific Vehicle Type</label>
                <input type="text" name="specific_vehicle_type"
                    value="{{ $vehicle->specific_vehicle_type }}"
                    placeholder="e.g. XRM 125, Pickup, Backhoe"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>

            {{-- Plate Number (hidden for floaters) --}}
            <div id="editPlateNumberField" {{ $vehicle->vehicle_type === 'floater' ? 'style=display:none' : '' }}>
                <label class="block text-sm font-medium text-gray-700">Plate Number</label>
                <input type="text" name="plate_number" id="editPlateNumberInput"
                    value="{{ $vehicle->plate_number }}"
                    {{ $vehicle->vehicle_type !== 'floater' ? 'required' : '' }}
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Classification / Model</label>
                <input type="text" name="classification_model" value="{{ $vehicle->classification_model }}" required
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Assigned To (Driver/Department)</label>
                <input type="text" name="assigned_to" value="{{ $vehicle->assigned_to }}" required
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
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
            <div>
                <label class="block text-sm font-medium text-gray-700">Remarks</label>
                <input type="text" name="remarks" value="{{ $vehicle->remarks }}"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border"
                    placeholder="e.g. Due, Subject for Repair">
            </div>

            {{-- Specifications --}}
            <div class="col-span-1 md:col-span-2">
                <p class="text-sm font-medium text-gray-700 mb-2">Specification:</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-medium text-gray-500">Engine &amp; Chassis No.</label>
                        <input type="text" name="specifications" value="{{ $vehicle->specifications }}"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border"
                            placeholder="Engine/Chassis Number">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-500">Color</label>
                        <input type="text" name="color" value="{{ $vehicle->color }}"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border"
                            placeholder="Color">
                    </div>
                </div>
            </div>
        </div>

        <div id="registrationInsuranceDates" class="col-span-1 md:col-span-2 mt-4 pt-4 border-t border-gray-200">
            <h4 class="text-sm font-semibold text-gray-800 mb-2">LTO Registration (OR / CR)</h4>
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
    const typeSelect    = document.getElementById('editVehicleTypeSelect');
    const plateField    = document.getElementById('editPlateNumberField');
    const plateInput    = document.getElementById('editPlateNumberInput');
    const orCrColumn    = document.getElementById('editOrCrColumn');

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
        if (registrationLtoFields) {
            registrationLtoFields.style.display = isFloater ? 'none' : '';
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
})();
</script>
@endsection
