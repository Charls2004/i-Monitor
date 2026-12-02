@extends('layouts.app')
@section('title', 'Driver Vehicles')

@section('content')
<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">Vehicles for {{ $driver->name }}</h2>
        <p class="text-sm text-gray-500">Assign vehicles owned by {{ auth()->user()->department }}.</p>
    </div>
    <a href="{{ route('department-head.drivers.index') }}" class="maint-btn-action">Back to Drivers</a>
</div>

@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        {{ $errors->first() }}
    </div>
@endif

<div class="maint-form-card mb-6">
    <div class="maint-form-card__header"><h3>Assign Vehicle</h3></div>
    <form method="POST" action="{{ route('department-head.drivers.vehicles.assign', $driver) }}" class="maint-record-form">
        @csrf
        <div class="maint-field">
            <label for="vehicle_id" class="maint-field__label">Department vehicle</label>
            <div class="maint-field__box maint-field__box--plain">
                <select id="vehicle_id" name="vehicle_id" required @disabled($availableVehicles->isEmpty())>
                    <option value="">Select a vehicle</option>
                    @foreach($availableVehicles as $vehicle)
                        <option value="{{ $vehicle->vehicle_id }}">{{ $vehicle->vehicle_display_identifier }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        @if($availableVehicles->isEmpty())
            <p class="maint-field__hint">All department vehicles are already assigned to this driver.</p>
        @endif
        <button type="submit" class="maint-btn-submit mt-3" @disabled($availableVehicles->isEmpty())>Assign Vehicle</button>
    </form>
</div>

<div class="maint-table-card">
    <div class="maint-table-card__header"><h3>Assigned Vehicles</h3><span class="maint-badge maint-badge--info">{{ $assignedVehicles->count() }}</span></div>
    <div class="maint-table-card__scroll">
        <table class="min-w-full">
            <thead><tr><th class="px-6 py-3 text-left">Vehicle</th><th class="px-6 py-3 text-right">Action</th></tr></thead>
            <tbody>
                @forelse($assignedVehicles as $vehicle)
                    <tr>
                        <td class="px-6 py-3">{{ $vehicle->vehicle_display_identifier }}</td>
                        <td class="px-6 py-3 text-right">
                            <form method="POST" action="{{ route('department-head.drivers.vehicles.unassign', [$driver, $vehicle]) }}" class="confirm-action inline" data-confirm-title="Unassign vehicle?" data-confirm-message="The driver will no longer be able to select this vehicle for fuel slips or defect reports." data-confirm-text="Unassign" data-cancel-text="Cancel" data-confirm-variant="danger">
                                @csrf @method('DELETE')
                                <button type="submit" class="maint-icon-btn maint-icon-btn--delete" aria-label="Unassign {{ $vehicle->vehicle_display_identifier }}">@include('partials.action-icons', ['name' => 'delete'])</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="2" class="px-6 py-6 text-center text-gray-500">No vehicles assigned yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
