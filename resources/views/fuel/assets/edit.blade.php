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
        <div class="maint-panel-card__body grid grid-cols-1 md:grid-cols-2 gap-4">
            @include('vehicles._managed_option_field', [
                'name' => 'fuel_service_category',
                'id' => 'fuelCategoryEdit',
                'label' => 'Fuel Service Category',
                'required' => true,
                'category' => 'fuel_service_category',
                'options' => collect($categories),
                'value' => old('fuel_service_category', $vehicle->fuel_service_category),
                'placeholder' => 'Select category',
                'inputPlaceholder' => 'Add a new category',
                'wrapperClass' => 'md:col-span-2'
            ])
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
                @if(auth()->user()->hasRole('admin'))
                    <div class="maint-field__box"><input type="text" name="assigned_to" value="{{ old('assigned_to', $vehicle->assigned_to) }}" required></div>
                @else
                    <div class="maint-field__box bg-gray-100 text-gray-600"><input type="text" value="{{ $vehicle->assigned_to }}" readonly class="cursor-not-allowed bg-gray-100 text-gray-600"></div>
                    <p class="text-xs text-gray-500 mt-1">Only Administrators can change vehicle department assignments.</p>
                @endif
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
            <div class="space-y-4">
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
                <div class="maint-field">
                    <label class="maint-field__label">Remarks</label>
                    <div class="maint-field__box"><textarea name="remarks" rows="3">{{ old('remarks', $vehicle->remarks) }}</textarea></div>
                </div>
            </div>

            <div class="space-y-4">
                <div class="maint-field">
                    <label class="maint-field__label">Specifications</label>
                    <div class="maint-field__box"><input type="text" name="specifications" value="{{ old('specifications', $vehicle->specifications) }}"></div>
                </div>
                @if($vehicle->image_url)
                <div class="maint-field">
                    <label class="maint-field__label">Current Vehicle Image</label>
                    <img src="{{ $vehicle->image_url }}" alt="Current" class="w-full max-h-48 object-contain rounded bg-gray-50 border border-gray-200">
                </div>
                @endif
                @include('vehicles._document_upload_field', [
                    'name' => 'image',
                    'label' => $vehicle->image_url ? 'Upload New Image' : 'Vehicle Image',
                    'allowPdf' => false,
                ])
            </div>
        </div>
        <div class="maint-modal__footer">
            <a href="{{ route('fuel.assets.index') }}" class="maint-btn-cancel">Cancel</a>
            <button type="submit" class="maint-btn-confirm">Save Changes</button>
        </div>
    </form>
</div>

@include('vehicles._document_upload_style')
@include('vehicles._managed_option_script')
<script>
document.addEventListener('click', function(e) {
    const btn = e.target.closest('[data-file-action]');
    if (!btn) return;
    const action = btn.dataset.fileAction;
    const targetName = btn.dataset.fileTarget;
    const input = document.querySelector(`input[type="file"][name="${targetName}"]`);
    if (!input) return;

    if (action === 'upload') {
        input.removeAttribute('capture');
        input.click();
    } else if (action === 'camera') {
        input.setAttribute('capture', 'environment');
        input.click();
    } else if (action === 'remove') {
        input.value = '';
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }
});

document.addEventListener('change', function(e) {
    if (e.target.type === 'file' && e.target.closest('.maint-file-zone')) {
        const zone = e.target.closest('.maint-file-zone');
        const preview = zone.querySelector('.maint-file-preview');
        const pick = zone.querySelector('.maint-file-pick');
        const img = zone.querySelector('.maint-file-preview__img');
        const filename = zone.querySelector('.maint-file-preview__filename');
        const replaceHint = zone.querySelector('.maint-file-zone__replace-hint');
        const nameHint = zone.querySelector('.maint-file-zone__name');

        if (e.target.files && e.target.files[0]) {
            const file = e.target.files[0];
            if (pick) pick.classList.add('hidden');
            if (preview) preview.classList.remove('hidden');
            if (replaceHint) replaceHint.classList.remove('hidden');
            if (nameHint) nameHint.classList.add('hidden');
            if (filename) filename.textContent = file.name;

            if (file.type.startsWith('image/') && img) {
                const reader = new FileReader();
                reader.onload = function(evt) {
                    img.src = evt.target.result;
                    img.classList.remove('hidden');
                    const fileIcon = zone.querySelector('.maint-file-preview__file');
                    if (fileIcon) fileIcon.classList.add('hidden');
                }
                reader.readAsDataURL(file);
            } else {
                if (img) img.classList.add('hidden');
                const fileIcon = zone.querySelector('.maint-file-preview__file');
                if (fileIcon) fileIcon.classList.remove('hidden');
            }
        } else {
            if (pick) pick.classList.remove('hidden');
            if (preview) preview.classList.add('hidden');
            if (replaceHint) replaceHint.classList.add('hidden');
            if (nameHint) {
                nameHint.classList.remove('hidden');
                nameHint.textContent = 'No file chosen';
            }
            if (img) img.src = '';
        }
    }
});
</script>
@endsection
