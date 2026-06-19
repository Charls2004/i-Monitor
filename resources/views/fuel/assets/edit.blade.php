@extends('layouts.app')
@section('title', 'Edit Asset')

@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Edit Asset — {{ $vehicle->fuel_identifier }}</h2>
        <p class="text-sm text-gray-500 mt-1">Update fuel-related asset information only.</p>
    </div>
    <a href="{{ route('fuel.assets.index') }}" class="maint-btn-action">← Back to Managed Assets</a>
</div>

@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="maint-panel-card w-full max-w-3xl">
    <form method="POST" action="{{ route('fuel.assets.update', $vehicle) }}" enctype="multipart/form-data">
        @csrf @method('PUT')
        <div class="maint-panel-card__body space-y-4">
            <div class="maint-field">
                <label class="maint-field__label">Fuel Service Category *</label>
                <div class="maint-field__box maint-field__box--plain">
                    <select name="fuel_service_category" required>
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ old('fuel_service_category', $vehicle->fuel_service_category) === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            @if(!$vehicle->isMachinery())
            <div class="maint-field">
                <label class="maint-field__label">Plate Number *</label>
                <div class="maint-field__box"><input type="text" name="plate_number" value="{{ old('plate_number', $vehicle->plate_number) }}" required></div>
            </div>
            @else
            <div class="maint-field">
                <label class="maint-field__label">Plate Number</label>
                <div class="maint-field__box"><input type="text" name="plate_number" value="{{ old('plate_number', $vehicle->plate_number) }}"></div>
            </div>
            @endif
            <div class="maint-field">
                <label class="maint-field__label">Specific Vehicle Type</label>
                <div class="maint-field__box"><input type="text" name="specific_vehicle_type" value="{{ old('specific_vehicle_type', $vehicle->specific_vehicle_type) }}"></div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Classification / Model *</label>
                <div class="maint-field__box"><input type="text" name="classification_model" value="{{ old('classification_model', $vehicle->classification_model) }}" required></div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Assigned Office / Department *</label>
                <div class="maint-field__box"><input type="text" name="assigned_to" value="{{ old('assigned_to', $vehicle->assigned_to) }}" required></div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="maint-field">
                    <label class="maint-field__label">Engine Number</label>
                    <div class="maint-field__box"><input type="text" name="engine_number" value="{{ old('engine_number', $vehicle->engine_number) }}"></div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Serial Number</label>
                    <div class="maint-field__box"><input type="text" name="serial_number" value="{{ old('serial_number', $vehicle->serial_number) }}"></div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Body Number</label>
                    <div class="maint-field__box"><input type="text" name="body_number" value="{{ old('body_number', $vehicle->body_number) }}"></div>
                </div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Specifications</label>
                <div class="maint-field__box"><input type="text" name="specifications" value="{{ old('specifications', $vehicle->specifications) }}"></div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Status *</label>
                <div class="maint-field__box maint-field__box--plain">
                    <select name="status" required>
                        <option value="serviceable" {{ old('status', $vehicle->status) === 'serviceable' ? 'selected' : '' }}>Serviceable</option>
                        <option value="unserviceable" {{ old('status', $vehicle->status) === 'unserviceable' ? 'selected' : '' }}>Unserviceable</option>
                    </select>
                </div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Remarks</label>
                <div class="maint-field__box"><textarea name="remarks" rows="2">{{ old('remarks', $vehicle->remarks) }}</textarea></div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Vehicle Image</label>
                @if($vehicle->image_url)
                    <img src="{{ $vehicle->image_url }}" alt="Current" class="h-20 w-20 object-cover rounded mb-2">
                @endif
                <div class="maint-field__box"><input type="file" name="image" accept="image/*"></div>
            </div>
        </div>
        <div class="maint-modal__footer">
            <a href="{{ route('fuel.assets.index') }}" class="maint-btn-cancel">Cancel</a>
            <button type="submit" class="maint-btn-confirm">Save Changes</button>
        </div>
    </form>
</div>
@endsection
