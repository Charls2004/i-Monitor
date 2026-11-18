@extends('layouts.app')
@section('title', 'My Vehicles')

@section('content')
<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">My Vehicles</h2>
        <p class="text-sm text-gray-500">View vehicles assigned to your department, including their documents and history records.</p>
    </div>
</div>

<div class="maint-table-card">
    <div class="maint-table-card__header" style="background:#1e3a5f; padding:1rem 1.5rem; display:flex; align-items:center; gap:.75rem;">
        <svg class="h-5 w-5 text-white flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        <div>
            <h3 class="text-white font-bold text-sm">Department Vehicles</h3>
            <p class="text-white/70 text-xs">{{ $myVehicles->count() }} vehicle(s) assigned to {{ auth()->user()->department ?: 'your department' }}</p>
        </div>
    </div>
    <div class="maint-table-card__scroll overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead><tr>
                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Plate / ID</th>
                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Type</th>
                <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Status</th>
                <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider">Action</th>
            </tr></thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($myVehicles as $vehicle)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                @if($vehicle->image_url)
                                    <img src="{{ $vehicle->image_url }}" alt="{{ $vehicle->vehicle_display_identifier }}" class="h-10 w-12 rounded-md border border-gray-200 object-cover flex-shrink-0">
                                @else
                                    <div class="h-10 w-12 rounded-md border border-gray-200 bg-gray-100 flex items-center justify-center flex-shrink-0" aria-hidden="true">
                                        <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 17h14M6.5 17l-1-5h13l-1 5M8 17a2 2 0 11-4 0 2 2 0 014 0zm12 0a2 2 0 11-4 0 2 2 0 014 0zM7 12l2-5h6l2 5"/></svg>
                                    </div>
                                @endif
                                <span class="text-sm font-semibold text-gray-900 break-words">{{ $vehicle->vehicle_display_identifier }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ $vehicle->specific_vehicle_type ?: ucfirst(str_replace('_', ' ', $vehicle->vehicle_type)) }}</td>
                        <td class="px-4 py-3"><span class="maint-badge {{ $vehicle->status === 'serviceable' ? 'maint-badge--paid' : 'maint-badge--repair' }}">{{ ucfirst($vehicle->status ?: 'Unknown') }}</span></td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('driver.my-vehicles.show', $vehicle) }}" class="maint-icon-btn maint-icon-btn--view" title="View vehicle information" aria-label="View {{ $vehicle->vehicle_display_identifier }} information">
                                @include('partials.action-icons', ['name' => 'view'])
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-8 text-center text-sm text-gray-500">No vehicles are assigned to your department.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
