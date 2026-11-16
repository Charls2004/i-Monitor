@extends('layouts.app')
@section('title', 'Edit Maintenance Request')

@section('content')
<div class="mb-6 flex items-center justify-between">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Edit Defect Request — {{ $defect->ref_number }}</h2>
        <p class="text-sm text-gray-500">Update request details before confirming maintenance creation.</p>
    </div>
    <a href="{{ route('maintenance.defect-requests') }}" class="maint-btn-action">← Back to Maintenance Requests</a>
</div>

@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="maint-panel-card max-w-2xl">
    <form method="POST" action="{{ route('defects.staff-update', $defect) }}" class="p-6 space-y-4">
        @csrf @method('PUT')

        <div class="maint-field">
            <label class="maint-field__label">Vehicle</label>
            <div class="maint-field__box">
                <select name="vehicle_id" required class="w-full">
                    @foreach($vehicles as $vehicle)
                        <option value="{{ $vehicle->vehicle_id }}" {{ old('vehicle_id', $defect->vehicle_id) == $vehicle->vehicle_id ? 'selected' : '' }}>
                            {{ $vehicle->vehicle_display_identifier }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="maint-field">
            <label class="maint-field__label">Date Observed</label>
            <div class="maint-field__box">
                <input type="date" name="defect_date" value="{{ old('defect_date', $defect->defect_date?->toDateString()) }}" max="{{ now()->toDateString() }}" required>
            </div>
        </div>

        <div class="maint-field">
            <label class="maint-field__label">Severity</label>
            <div class="maint-field__box">
                <select name="severity" required class="w-full">
                    <option value="minor" {{ old('severity', $defect->severity) === 'minor' ? 'selected' : '' }}>Minor — Small issue, operational</option>
                    <option value="moderate" {{ old('severity', $defect->severity) === 'moderate' ? 'selected' : '' }}>Moderate — Needs attention soon</option>
                    <option value="critical" {{ old('severity', $defect->severity) === 'critical' ? 'selected' : '' }}>Critical — Unsafe, immediate repair needed</option>
                </select>
            </div>
        </div>

        <div class="maint-field">
            <label class="maint-field__label">Description</label>
            <div class="maint-field__box">
                <textarea name="description" rows="4" required class="w-full">{{ old('description', $defect->description) }}</textarea>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t">
            <a href="{{ route('maintenance.defect-requests') }}" class="px-4 py-2 bg-gray-500 text-white rounded-md text-sm font-medium">Cancel</a>
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md text-sm font-medium hover:bg-blue-700">Save Changes</button>
        </div>
    </form>
</div>
@endsection
