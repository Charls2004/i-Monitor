@extends('layouts.app')
@section('title', 'Edit Defect Report')

@section('content')
@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Edit Defect Report</h2>
        <p class="text-sm text-gray-500 mt-1">Editing {{ $defect->ref_number }} — only available while awaiting signature.</p>
    </div>
    <a href="{{ route('driver.defects.index') }}" class="maint-btn-action">← Back to My Reports</a>
</div>

<div class="maint-panel-card w-full" style="max-width:640px;">
    <div class="maint-panel-card__header">
        <div class="maint-form-card__icon" aria-hidden="true">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
        </div>
        <div>
            <h3>Edit Report</h3>
            <p>Update the details below. Once staff confirms the signed copy, this report will lock.</p>
        </div>
    </div>

    <form method="POST" action="{{ route('driver.defects.update', $defect) }}" class="maint-record-form" style="padding:1.25rem 1.5rem;">
        @csrf
        @method('PUT')

        {{-- Vehicle --}}
        <div class="maint-field">
            <label class="maint-field__label">Vehicle</label>
            <div class="maint-field__box maint-field__box--vehicle">
                <input type="text" id="vehicleSearch" onkeyup="filterVehicles()" placeholder="Search plate number…">
                <select name="vehicle_id" id="vehicleSelect" required size="5">
                    @foreach($myVehicles as $vehicle)
                        <option value="{{ $vehicle->vehicle_id }}" {{ old('vehicle_id', $defect->vehicle_id) == $vehicle->vehicle_id ? 'selected' : '' }}>
                            {{ $vehicle->display_identifier }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Date Observed --}}
        <div class="maint-field">
            <label class="maint-field__label">Date Observed</label>
            <div class="maint-field__box">
                <input type="date" name="defect_date" value="{{ old('defect_date', $defect->defect_date->toDateString()) }}" max="{{ now()->toDateString() }}" required>
            </div>
        </div>

        {{-- Severity --}}
        <div class="maint-field">
            <label class="maint-field__label">Severity</label>
            <div class="maint-field__box maint-field__box--plain">
                <select name="severity" required>
                    <option value="minor"    {{ old('severity', $defect->severity) === 'minor'    ? 'selected' : '' }}>Minor — Small issue, still operational</option>
                    <option value="moderate" {{ old('severity', $defect->severity) === 'moderate' ? 'selected' : '' }}>Moderate — Needs attention soon</option>
                    <option value="critical" {{ old('severity', $defect->severity) === 'critical' ? 'selected' : '' }}>Critical — Unsafe, needs immediate repair</option>
                </select>
            </div>
        </div>

        {{-- Description --}}
        <div class="maint-field">
            <label class="maint-field__label">Description</label>
            <div class="maint-field__box">
                <textarea name="description" rows="4" required>{{ old('description', $defect->description) }}</textarea>
            </div>
        </div>

        {{-- Department Head Name --}}
        <div class="maint-field">
            <label class="maint-field__label">Department Head Name</label>
            <div class="maint-field__box">
                <input type="text"
                       name="department_head_name"
                       value="{{ old('department_head_name', $defect->department_head_name) }}"
                       required
                       style="text-transform:uppercase; font-weight:600; letter-spacing:0.04em;"
                       placeholder="TYPE FULL NAME IN CAPS">
            </div>
        </div>

        <div class="maint-modal__footer" style="padding:0; margin-top:1rem;">
            <a href="{{ route('driver.defects.index') }}" class="maint-btn-cancel">Cancel</a>
            <button type="submit" class="maint-btn-confirm">Save Changes</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
function filterVehicles() {
    const q = document.getElementById('vehicleSearch').value.toLowerCase();
    const opts = document.getElementById('vehicleSelect').options;
    for (let i = 0; i < opts.length; i++) {
        opts[i].style.display = opts[i].text.toLowerCase().includes(q) ? '' : 'none';
    }
}
</script>
@endpush
@endsection
