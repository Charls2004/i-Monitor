@extends('layouts.app')
@section('title', 'Edit Fuel Asset')

@section('content')
@php
    $isAdmin = auth()->user()->hasRole('admin');
    $plateIsRequired = ! $vehicle->isMachinery();
    $assetIdentifier = $vehicle->fuel_identifier ?: ($vehicle->plate_number ?: 'Asset #' . $vehicle->vehicle_id);
@endphp

<style>
    .fuel-edit-shell { max-width: 80rem; margin: 0 auto; }
    .fuel-edit-header {
        display: flex; align-items: center; justify-content: space-between; gap: 1rem;
        padding: 1.25rem 1.5rem; border-radius: 1rem; color: #fff;
        background: linear-gradient(135deg, #0b1f3a 0%, #173a65 100%);
        box-shadow: 0 12px 28px rgba(15, 42, 75, .14);
    }
    .fuel-edit-header__eyebrow { margin: 0 0 .25rem; color: #9fc5ef; font-size: .7rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
    .fuel-edit-header h1 { margin: 0; font-size: clamp(1.25rem, 2vw, 1.65rem); font-weight: 800; line-height: 1.25; }
    .fuel-edit-header p { margin: .35rem 0 0; color: #cbd9e9; font-size: .84rem; }
    .fuel-edit-chip { flex: 0 0 auto; padding: .45rem .8rem; border: 1px solid rgba(255,255,255,.25); border-radius: 999px; background: rgba(255,255,255,.11); font-size: .78rem; font-weight: 800; }
    .fuel-edit-card { margin-top: 1rem; overflow: visible; border: 1px solid #e2e8f0; border-radius: 1rem; background: #fff; box-shadow: 0 10px 30px rgba(15,23,42,.07); }
    .fuel-edit-layout { display: grid; grid-template-columns: minmax(0, 1.85fr) minmax(17rem, 1fr); gap: 1.5rem; padding: 1.5rem; }
    .fuel-edit-main { min-width: 0; }
    .fuel-edit-section + .fuel-edit-section { margin-top: 1.5rem; padding-top: 1.5rem; border-top: 1px solid #e8edf3; }
    .fuel-edit-section__heading { display: flex; align-items: flex-start; gap: .75rem; margin-bottom: 1rem; }
    .fuel-edit-section__icon { display: grid; width: 2rem; height: 2rem; flex: 0 0 2rem; place-items: center; border-radius: .55rem; background: #eaf3ff; color: #1d5ca8; }
    .fuel-edit-section__icon svg { width: 1rem; height: 1rem; }
    .fuel-edit-section h2 { margin: 0; color: #102a4b; font-size: .98rem; font-weight: 800; }
    .fuel-edit-section__heading p { margin: .15rem 0 0; color: #718096; font-size: .75rem; }
    .fuel-edit-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
    .fuel-edit-grid--three { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .fuel-edit-field--wide { grid-column: 1 / -1; }
    .fuel-edit-field label, .fuel-edit-field__label { display: block; margin-bottom: .4rem; color: #334155; font-size: .75rem; font-weight: 700; }
    .fuel-edit-required { color: #dc2626; }
    .fuel-edit-control { position: relative; }
    .fuel-edit-control input, .fuel-edit-control select, .fuel-edit-control textarea {
        width: 100%; min-height: 2.75rem; padding: .65rem .8rem; border: 1px solid #cbd5e1; border-radius: .65rem;
        background: #fff; color: #172033; font-size: .9rem; transition: border-color .15s, box-shadow .15s, background-color .15s;
    }
    .fuel-edit-control textarea { min-height: 6.75rem; resize: vertical; line-height: 1.45; }
    .fuel-edit-control input:focus, .fuel-edit-control select:focus, .fuel-edit-control textarea:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.12); }
    .fuel-edit-control select { appearance: none; padding-right: 2.4rem; cursor: pointer; }
    .fuel-edit-control__arrow { position: absolute; top: 50%; right: .8rem; width: .95rem; height: .95rem; transform: translateY(-50%); color: #64748b; pointer-events: none; }
    .fuel-edit-control--readonly input { border-color: #e2e8f0; background: #f1f5f9; color: #64748b; cursor: not-allowed; }
    .fuel-edit-help { margin: .35rem 0 0; color: #718096; font-size: .7rem; line-height: 1.4; }
    .fuel-edit-error { margin: .35rem 0 0; color: #c81e1e; font-size: .72rem; font-weight: 600; }
    .fuel-edit-field.is-invalid .fuel-edit-control input, .fuel-edit-field.is-invalid .fuel-edit-control select, .fuel-edit-field.is-invalid .fuel-edit-control textarea,
    .fuel-edit-field.is-invalid .vehicle-option-manager__toggle { border-color: #ef4444; }
    .fuel-edit-photo { min-width: 0; }
    .fuel-edit-photo__sticky { position: sticky; top: 1rem; padding: 1rem; border: 1px solid #dce5ef; border-radius: .85rem; background: #f8fafc; }
    .fuel-edit-photo__title { margin: 0; color: #102a4b; font-size: .92rem; font-weight: 800; }
    .fuel-edit-photo__subtitle { margin: .25rem 0 .9rem; color: #718096; font-size: .72rem; }
    .fuel-edit-photo__current { display: grid; min-height: 12rem; margin-bottom: 1rem; overflow: hidden; place-items: center; border: 1px solid #dce5ef; border-radius: .7rem; background: #fff; }
    .fuel-edit-photo__current img { display: block; width: 100%; max-height: 16rem; object-fit: contain; }
    .fuel-edit-photo__empty { padding: 2rem 1rem; color: #94a3b8; text-align: center; }
    .fuel-edit-photo__empty svg { width: 2.4rem; height: 2.4rem; margin: 0 auto .5rem; }
    .fuel-edit-photo__empty span { display: block; font-size: .75rem; }
    .fuel-edit-photo .maint-field__label { color: #334155; font-size: .75rem; font-weight: 700; }
    .fuel-edit-actions { display: flex; align-items: center; justify-content: flex-end; gap: .65rem; padding: 1rem 1.5rem; border-top: 1px solid #e2e8f0; background: #f8fafc; border-radius: 0 0 1rem 1rem; }
    .fuel-edit-btn { display: inline-flex; min-height: 2.55rem; align-items: center; justify-content: center; gap: .5rem; padding: .6rem 1rem; border: 1px solid transparent; border-radius: .65rem; font-size: .8rem; font-weight: 800; transition: transform .15s, background-color .15s, box-shadow .15s; }
    .fuel-edit-btn:hover { transform: translateY(-1px); }
    .fuel-edit-btn--secondary { border-color: #cbd5e1; background: #fff; color: #475569; }
    .fuel-edit-btn--secondary:hover { background: #f1f5f9; }
    .fuel-edit-btn--primary { min-width: 8.5rem; background: #2563eb; color: #fff; box-shadow: 0 5px 12px rgba(37,99,235,.2); }
    .fuel-edit-btn--primary:hover { background: #1d4ed8; }
    .fuel-edit-btn:disabled { opacity: .7; cursor: wait; transform: none; }
    .fuel-edit-spinner { display: none; width: .9rem; height: .9rem; border: 2px solid rgba(255,255,255,.45); border-top-color: #fff; border-radius: 999px; animation: fuel-edit-spin .7s linear infinite; }
    .is-submitting .fuel-edit-spinner { display: inline-block; }
    @keyframes fuel-edit-spin { to { transform: rotate(360deg); } }
    .fuel-edit-alert { margin: 1rem 0 0; padding: .8rem 1rem; border: 1px solid #fecaca; border-radius: .7rem; background: #fef2f2; color: #991b1b; font-size: .78rem; }
    .fuel-edit-alert strong { display: block; margin-bottom: .2rem; }
    .fuel-edit-alert ul { margin: .25rem 0 0 1rem; list-style: disc; }
    .fuel-edit-main .maint-field { margin: 0; }
    .fuel-edit-main .maint-field__label { color: #334155; font-size: .75rem; font-weight: 700; }
    @media (max-width: 900px) {
        .fuel-edit-layout { grid-template-columns: 1fr; }
        .fuel-edit-photo__sticky { position: static; }
    }
    @media (max-width: 640px) {
        .fuel-edit-header { align-items: flex-start; padding: 1rem; }
        .fuel-edit-chip { max-width: 45%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .fuel-edit-layout { padding: 1rem; }
        .fuel-edit-grid, .fuel-edit-grid--three { grid-template-columns: 1fr; }
        .fuel-edit-field--wide { grid-column: auto; }
        .fuel-edit-actions { position: sticky; bottom: 0; z-index: 20; padding: .8rem 1rem; }
        .fuel-edit-btn { flex: 1 1 0; }
    }
</style>

<div class="fuel-edit-shell">
    <header class="fuel-edit-header">
        <div>
            <p class="fuel-edit-header__eyebrow">Fuel Management</p>
            <h1>Edit Vehicle Asset</h1>
            <p>Update the vehicle's fuel profile, assignment, and identifying information.</p>
        </div>
        <span class="fuel-edit-chip" title="{{ $assetIdentifier }}">{{ $assetIdentifier }}</span>
    </header>

    @if($errors->any())
        <div class="fuel-edit-alert" role="alert">
            <strong>Please review the highlighted fields.</strong>
            <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="fuel-edit-card">
        <form id="fuelAssetEditForm" method="POST" action="{{ route('fuel.assets.update', $vehicle) }}" enctype="multipart/form-data" novalidate>
            @csrf
            @method('PUT')

            <div class="fuel-edit-layout">
                <div class="fuel-edit-main">
                    <section class="fuel-edit-section" aria-labelledby="classificationHeading">
                        <div class="fuel-edit-section__heading">
                            <span class="fuel-edit-section__icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M6 3h12a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/></svg></span>
                            <div><h2 id="classificationHeading">Classification</h2><p>How this asset is grouped in fuel reports.</p></div>
                        </div>
                        <div class="fuel-edit-grid">
                            <div class="fuel-edit-field fuel-edit-field--wide {{ $errors->has('fuel_service_category') ? 'is-invalid' : '' }}">
                                @include('vehicles._managed_option_field', [
                                    'name' => 'fuel_service_category', 'id' => 'fuelCategoryEdit', 'label' => 'Fuel Service Category',
                                    'required' => true, 'category' => 'fuel_service_category', 'options' => collect($categories),
                                    'value' => old('fuel_service_category', $vehicle->fuel_service_category), 'placeholder' => 'Select category',
                                    'inputPlaceholder' => 'Add a new category'
                                ])
                                @error('fuel_service_category')<p class="fuel-edit-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="fuel-edit-field {{ $errors->has('specific_vehicle_type') ? 'is-invalid' : '' }}">
                                <label for="specific_vehicle_type">Specific Vehicle Type</label>
                                <div class="fuel-edit-control"><input id="specific_vehicle_type" type="text" name="specific_vehicle_type" value="{{ old('specific_vehicle_type', $vehicle->specific_vehicle_type) }}" placeholder="e.g. SUV, mini-bus"></div>
                                @error('specific_vehicle_type')<p class="fuel-edit-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="fuel-edit-field {{ $errors->has('classification_model') ? 'is-invalid' : '' }}">
                                <label for="classification_model">Classification / Model <span class="fuel-edit-required">*</span></label>
                                <div class="fuel-edit-control"><input id="classification_model" type="text" name="classification_model" value="{{ old('classification_model', $vehicle->classification_model) }}" required></div>
                                @error('classification_model')<p class="fuel-edit-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    <section class="fuel-edit-section" aria-labelledby="identificationHeading">
                        <div class="fuel-edit-section__heading">
                            <span class="fuel-edit-section__icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M5 7h14l2 4v7a1 1 0 0 1-1 1h-1m-14 0H4a1 1 0 0 1-1-1v-7l2-4Zm2 12a2 2 0 1 0 4 0m4 0a2 2 0 1 0 4 0M6 11h12"/></svg></span>
                            <div><h2 id="identificationHeading">Identification</h2><p>Registration and manufacturer identifiers.</p></div>
                        </div>
                        <div class="fuel-edit-grid fuel-edit-grid--three">
                            <div class="fuel-edit-field {{ $errors->has('plate_number') ? 'is-invalid' : '' }}">
                                <label for="plate_number">Plate Number <span id="plateRequiredMark" class="fuel-edit-required {{ $plateIsRequired ? '' : 'hidden' }}">*</span></label>
                                <div class="fuel-edit-control"><input id="plate_number" type="text" name="plate_number" value="{{ old('plate_number', $vehicle->plate_number) }}" {{ $plateIsRequired ? 'required' : '' }}></div>
                                <p id="plateMachineryHint" class="fuel-edit-help {{ $plateIsRequired ? 'hidden' : '' }}">Optional for machinery.</p>
                                @error('plate_number')<p class="fuel-edit-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="fuel-edit-field {{ $errors->has('engine_number') ? 'is-invalid' : '' }}">
                                <label for="engine_number">Engine Number</label>
                                <div class="fuel-edit-control"><input id="engine_number" type="text" name="engine_number" value="{{ old('engine_number', $vehicle->engine_number) }}"></div>
                                @error('engine_number')<p class="fuel-edit-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="fuel-edit-field {{ $errors->has('serial_number') ? 'is-invalid' : '' }}">
                                <label for="serial_number">Serial Number</label>
                                <div class="fuel-edit-control"><input id="serial_number" type="text" name="serial_number" value="{{ old('serial_number', $vehicle->serial_number) }}"></div>
                                @error('serial_number')<p class="fuel-edit-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="fuel-edit-field {{ $errors->has('body_number') ? 'is-invalid' : '' }}">
                                <label for="body_number">Body Number</label>
                                <div class="fuel-edit-control"><input id="body_number" type="text" name="body_number" value="{{ old('body_number', $vehicle->body_number) }}"></div>
                                @error('body_number')<p class="fuel-edit-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    <section class="fuel-edit-section" aria-labelledby="assignmentHeading">
                        <div class="fuel-edit-section__heading">
                            <span class="fuel-edit-section__icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s7-4.35 7-11a7 7 0 1 0-14 0c0 6.65 7 11 7 11Zm0-8a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/></svg></span>
                            <div><h2 id="assignmentHeading">Assignment &amp; Status</h2><p>Current custodian and operating condition.</p></div>
                        </div>
                        <div class="fuel-edit-grid">
                            <div class="fuel-edit-field {{ $errors->has('assigned_to') ? 'is-invalid' : '' }}">
                                <label for="assigned_to_display">Assigned Office / Department <span class="fuel-edit-required">*</span></label>
                                @if($isAdmin)
                                    <div class="fuel-edit-control"><input id="assigned_to_display" type="text" name="assigned_to" value="{{ old('assigned_to', $vehicle->assigned_to) }}" required></div>
                                @else
                                    <input type="hidden" name="assigned_to" value="{{ $vehicle->assigned_to }}">
                                    <div class="fuel-edit-control fuel-edit-control--readonly"><input id="assigned_to_display" type="text" value="{{ $vehicle->assigned_to }}" readonly></div>
                                    <p class="fuel-edit-help">Only Administrators can change vehicle department assignments.</p>
                                @endif
                                @error('assigned_to')<p class="fuel-edit-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="fuel-edit-field {{ $errors->has('status') ? 'is-invalid' : '' }}">
                                <label for="status">Status <span class="fuel-edit-required">*</span></label>
                                <div class="fuel-edit-control">
                                    <select id="status" name="status" required>
                                        <option value="serviceable" {{ old('status', $vehicle->status) === 'serviceable' ? 'selected' : '' }}>Serviceable</option>
                                        <option value="unserviceable" {{ old('status', $vehicle->status) === 'unserviceable' ? 'selected' : '' }}>Unserviceable</option>
                                    </select>
                                    <svg class="fuel-edit-control__arrow" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.03l3.71-3.8a.75.75 0 1 1 1.08 1.04l-4.24 4.34a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/></svg>
                                </div>
                                @error('status')<p class="fuel-edit-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>

                    <section class="fuel-edit-section" aria-labelledby="notesHeading">
                        <div class="fuel-edit-section__heading">
                            <span class="fuel-edit-section__icon"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6 3h9l3 3v15H6V3Zm8 0v4h4M9 11h6M9 15h6"/></svg></span>
                            <div><h2 id="notesHeading">Notes</h2><p>Additional specifications and operational notes.</p></div>
                        </div>
                        <div class="fuel-edit-grid">
                            <div class="fuel-edit-field {{ $errors->has('specifications') ? 'is-invalid' : '' }}">
                                <label for="specifications">Specifications</label>
                                <div class="fuel-edit-control"><textarea id="specifications" name="specifications" placeholder="Vehicle specifications">{{ old('specifications', $vehicle->specifications) }}</textarea></div>
                                @error('specifications')<p class="fuel-edit-error">{{ $message }}</p>@enderror
                            </div>
                            <div class="fuel-edit-field {{ $errors->has('remarks') ? 'is-invalid' : '' }}">
                                <label for="remarks">Remarks</label>
                                <div class="fuel-edit-control"><textarea id="remarks" name="remarks" placeholder="Add relevant remarks">{{ old('remarks', $vehicle->remarks) }}</textarea></div>
                                @error('remarks')<p class="fuel-edit-error">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </section>
                </div>

                <aside class="fuel-edit-photo" aria-label="Vehicle photo">
                    <div class="fuel-edit-photo__sticky">
                        <h2 class="fuel-edit-photo__title">Vehicle Photo</h2>
                        <p class="fuel-edit-photo__subtitle">Current image and replacement upload.</p>
                        <div class="fuel-edit-photo__current">
                            @if($vehicle->image_url)
                                <img src="{{ $vehicle->image_url }}" alt="Current photo of {{ $assetIdentifier }}">
                            @else
                                <div class="fuel-edit-photo__empty">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="m3 16 5-5 4 4 2-2 7 7M8.5 8.5h.01M5 4h14a2 2 0 0 1 2 2v14H3V6a2 2 0 0 1 2-2Z"/></svg>
                                    <span>No vehicle image uploaded</span>
                                </div>
                            @endif
                        </div>
                        @include('vehicles._document_upload_field', [
                            'name' => 'image', 'id' => 'fuelAssetImage',
                            'label' => $vehicle->image_url ? 'Upload New Image' : 'Vehicle Image',
                            'allowPdf' => false,
                        ])
                        <p class="fuel-edit-help">JPG, PNG, GIF, or WebP. Maximum 5 MB.</p>
                        @error('image')<p class="fuel-edit-error">{{ $message }}</p>@enderror
                    </div>
                </aside>
            </div>

            <div class="fuel-edit-actions">
                <a href="{{ route('fuel.assets.index') }}" class="fuel-edit-btn fuel-edit-btn--secondary" data-discard-link>Cancel</a>
                <button id="fuelAssetSaveButton" type="submit" class="fuel-edit-btn fuel-edit-btn--primary">
                    <span class="fuel-edit-spinner" aria-hidden="true"></span>
                    <span data-save-label>Save Changes</span>
                </button>
            </div>
        </form>
    </div>
</div>

@include('vehicles._document_upload_style')
@include('vehicles._managed_option_script')

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('fuelAssetEditForm');
    const saveButton = document.getElementById('fuelAssetSaveButton');
    const categoryInput = form?.querySelector('input[name="fuel_service_category"]');
    const plateInput = document.getElementById('plate_number');
    const plateRequiredMark = document.getElementById('plateRequiredMark');
    const plateMachineryHint = document.getElementById('plateMachineryHint');
    const indexUrl = @json(route('fuel.assets.index'));
    const originalWasMachinery = @json($vehicle->isMachinery());
    let initialState = '';
    let submitting = false;

    if (!form) return;

    function normalizedState() {
        const data = new FormData(form);
        data.delete('_token');
        data.delete('_method');
        data.delete('image');
        return Array.from(data.entries()).map(([key, value]) => [key, String(value)]);
    }

    function serializeState() {
        return JSON.stringify(normalizedState());
    }

    function isDirty() {
        const imageInput = form.querySelector('input[type="file"][name="image"]');
        return serializeState() !== initialState || Boolean(imageInput?.files?.length);
    }

    function updatePlateRequirement() {
        if (!plateInput || !categoryInput) return;
        const isMachinery = String(categoryInput.value).trim().toLowerCase() === 'machinery';
        const required = !originalWasMachinery && !isMachinery;
        plateInput.required = required;
        plateRequiredMark?.classList.toggle('hidden', !required);
        plateMachineryHint?.classList.toggle('hidden', required);
    }

    async function confirmDiscard(destination) {
        if (!isDirty()) {
            window.location.href = destination;
            return;
        }

        const confirmed = await window.AppDialog.confirm({
            title: 'Discard unsaved changes?',
            message: 'Your updates to this vehicle asset have not been saved.',
            confirmText: 'Discard Changes',
            cancelText: 'Keep Editing',
            variant: 'warning',
            record: @json($assetIdentifier)
        });

        if (confirmed) window.location.href = destination;
    }

    initialState = serializeState();
    updatePlateRequirement();
    categoryInput?.addEventListener('change', updatePlateRequirement);

    document.querySelectorAll('[data-discard-link]').forEach(link => {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            confirmDiscard(this.href);
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape' || event.target.closest('.vehicle-option-manager') || document.querySelector('.vehicle-option-manager.is-open')) return;
        event.preventDefault();
        confirmDiscard(indexUrl);
    });

    window.addEventListener('beforeunload', function (event) {
        if (!submitting && isDirty()) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    form.addEventListener('submit', function (event) {
        if (submitting) {
            event.preventDefault();
            return;
        }

        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
            return;
        }

        submitting = true;
        saveButton.disabled = true;
        saveButton.classList.add('is-submitting');
        saveButton.querySelector('[data-save-label]').textContent = 'Saving...';
    });
});
</script>
@endsection
