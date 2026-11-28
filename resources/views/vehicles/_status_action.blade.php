@php($markUnserviceable = $newStatus === 'unserviceable')
<button type="button"
    class="vehicle-status-action {{ $markUnserviceable ? 'vehicle-status-action--unserviceable' : 'vehicle-status-action--serviceable' }}"
    title="Mark as {{ $newStatus }}"
    aria-label="Mark {{ $vehicle->vehicle_display_identifier }} as {{ $newStatus }}"
    data-vehicle-status-action
    data-action-url="{{ route($markUnserviceable ? 'vehicles.mark-unserviceable' : 'vehicles.mark-serviceable', $vehicle) }}"
    data-plate="{{ $vehicle->vehicle_display_identifier }}"
    data-new-status="{{ $newStatus }}">
    @include('partials.action-icons', ['name' => $markUnserviceable ? 'archive' : 'serviceable'])
    <span>{{ ucfirst($newStatus) }}</span>
</button>
