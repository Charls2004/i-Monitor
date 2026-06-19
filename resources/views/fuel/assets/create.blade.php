@extends('layouts.app')
@section('title', 'Add Asset')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Add Vehicle or Machinery</h2>
        <p class="text-sm text-gray-500 mt-1">New assets are automatically added to your managed list.</p>
    </div>
    <a href="{{ route('fuel.assets.index') }}" class="maint-btn-action">← Back to Managed Assets</a>
</div>

@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="maint-panel-card w-full max-w-3xl">
    <form method="POST" action="{{ route('fuel.assets.store') }}" enctype="multipart/form-data" class="maint-record-form">
        @csrf
        <div class="maint-panel-card__body space-y-4">
            <div class="maint-field">
                <label class="maint-field__label">Fuel Service Category *</label>
                <div class="maint-field__box maint-field__box--plain">
                    <select name="fuel_service_category" id="fuelCategory" required onchange="toggleMachineryFields()">
                        <option value="">Select category</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ old('fuel_service_category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="maint-field" id="plateField">
                <label class="maint-field__label">Plate Number</label>
                <div class="maint-field__box"><input type="text" name="plate_number" value="{{ old('plate_number') }}"></div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Vehicle Type *</label>
                <div class="maint-field__box maint-field__box--plain">
                    <select name="vehicle_type" id="vehicleType">
                        <option value="four_wheels" {{ old('vehicle_type') === 'four_wheels' ? 'selected' : '' }}>Four Wheels</option>
                        <option value="motorcycle" {{ old('vehicle_type') === 'motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                        <option value="floater" {{ old('vehicle_type') === 'floater' ? 'selected' : '' }}>Floater / Heavy Equipment</option>
                    </select>
                </div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Specific Vehicle Type</label>
                <div class="maint-field__box"><input type="text" name="specific_vehicle_type" value="{{ old('specific_vehicle_type') }}"></div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Classification / Model *</label>
                <div class="maint-field__box"><input type="text" name="classification_model" value="{{ old('classification_model') }}" required></div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Assigned Office / Department *</label>
                <div class="maint-field__box"><input type="text" name="assigned_to" value="{{ old('assigned_to') }}" required></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4" id="machineryIds">
                <div class="maint-field">
                    <label class="maint-field__label">Engine Number</label>
                    <div class="maint-field__box"><input type="text" name="engine_number" value="{{ old('engine_number') }}"></div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Serial Number</label>
                    <div class="maint-field__box"><input type="text" name="serial_number" value="{{ old('serial_number') }}"></div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Body Number</label>
                    <div class="maint-field__box"><input type="text" name="body_number" value="{{ old('body_number') }}"></div>
                </div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Specifications</label>
                <div class="maint-field__box"><input type="text" name="specifications" value="{{ old('specifications') }}"></div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Status *</label>
                <div class="maint-field__box maint-field__box--plain">
                    <select name="status" required>
                        <option value="serviceable" {{ old('status', 'serviceable') === 'serviceable' ? 'selected' : '' }}>Serviceable</option>
                        <option value="unserviceable" {{ old('status') === 'unserviceable' ? 'selected' : '' }}>Unserviceable</option>
                    </select>
                </div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Remarks</label>
                <div class="maint-field__box"><textarea name="remarks" rows="2">{{ old('remarks') }}</textarea></div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Vehicle Image</label>
                <div class="maint-field__box"><input type="file" name="image" accept="image/*"></div>
            </div>
        </div>
        <div class="maint-modal__footer">
            <a href="{{ route('fuel.assets.index') }}" class="maint-btn-cancel">Cancel</a>
            <button type="submit" class="maint-btn-confirm">Create Asset</button>
        </div>
    </form>
</div>

<script>
function toggleMachineryFields() {
    const cat = document.getElementById('fuelCategory').value;
    const isMachinery = cat === 'Machinery';
    document.getElementById('plateField').style.display = isMachinery ? 'none' : '';
    if (isMachinery) {
        document.getElementById('vehicleType').value = 'floater';
    }
}
toggleMachineryFields();
</script>
@endsection
