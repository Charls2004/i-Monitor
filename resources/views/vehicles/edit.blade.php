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
                <select name="remarks" id="editVehicleRemarksSelect"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    <option value="">— None —</option>
                    {{-- Options filled by JS; we also render a pre-selected static list so old value persists without JS --}}
                    @php
                        $remarksMap = [
                            'motorcycle'  => ['Serviceable', 'Unserviceable', 'Due', 'Subject for Repair'],
                            'four_wheels' => ['Serviceable', 'Unserviceable', 'Due', 'Subject for Repair', 'PTV1', 'PTV2', 'PTV3'],
                            'floater'     => ['Serviceable', 'Unserviceable'],
                        ];
                        $currentRemarks = $remarksMap[$vehicle->vehicle_type] ?? ['Serviceable', 'Unserviceable'];
                    @endphp
                    @foreach($currentRemarks as $rem)
                        <option value="{{ $rem }}" {{ $vehicle->remarks === $rem ? 'selected' : '' }}>{{ $rem }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Specifications (Engine &amp; Chassis No.)</label>
                <input type="text" name="specifications" value="{{ $vehicle->specifications }}"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border"
                    placeholder="Engine/Chassis Number">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Color</label>
                <input type="text" name="color" value="{{ $vehicle->color }}"
                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border"
                    placeholder="Color">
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
    const remarksSelect = document.getElementById('editVehicleRemarksSelect');
    const plateField    = document.getElementById('editPlateNumberField');
    const plateInput    = document.getElementById('editPlateNumberInput');
    const orCrColumn    = document.getElementById('editOrCrColumn');

    const remarksOptions = {
        motorcycle:  ['Serviceable', 'Unserviceable', 'Due', 'Subject for Repair'],
        four_wheels: ['Serviceable', 'Unserviceable', 'Due', 'Subject for Repair', 'PTV1', 'PTV2', 'PTV3'],
        floater:     ['Serviceable', 'Unserviceable'],
    };

    function updateFields() {
        const type = typeSelect.value;
        const isFloater = type === 'floater';

        // Plate number
        if (plateField) plateField.style.display = isFloater ? 'none' : '';
        if (plateInput) {
            plateInput.required = !isFloater;
            if (isFloater) plateInput.value = '';
        }

        // OR / CR column
        if (orCrColumn) orCrColumn.style.display = isFloater ? 'none' : '';

        // Remarks
        if (remarksSelect) {
            const oldVal = remarksSelect.value;
            while (remarksSelect.options.length > 1) remarksSelect.remove(1);
            (remarksOptions[type] || []).forEach(opt => {
                const el = document.createElement('option');
                el.value = opt;
                el.textContent = opt;
                if (opt === oldVal) el.selected = true;
                remarksSelect.appendChild(el);
            });
        }
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', updateFields);
    }
})();
</script>
@endsection
