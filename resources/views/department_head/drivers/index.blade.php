@extends('layouts.app')
@section('title', 'My Department Drivers')

@section('content')
@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
@if($existingDriver ?? null)
    <div class="mb-4 rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
        <p><strong>Existing driver:</strong> {{ $existingDriver->name }} uses {{ $existingDriver->email }}.</p>
        <a href="{{ route('department-head.drivers.edit', $existingDriver) }}" class="font-semibold underline">Edit this account</a>
    </div>
@endif
<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">My Department Drivers</h2>
        <p class="text-sm text-gray-500">Manage drivers assigned to <strong>{{ $department }}</strong>.</p>
    </div>
    @include('partials.list-filter-open', [
        'action' => route('department-head.drivers.index'),
        'search' => $search ?? '',
        'searchPlaceholder' => 'Search name or email...',
        'liveSearch' => true,
        'liveSearchResults' => '#departmentDriversLiveResults',
        'liveSearchDefaults' => ['sort' => 'name_asc'],
    ])
        <select name="sort" onchange="this.form.submit()" class="im-filter-select">
            <option value="name_asc"  {{ ($sort ?? '') == 'name_asc'   ? 'selected' : '' }}>Sort by Name (A-Z)</option>
            <option value="name_desc" {{ ($sort ?? '') == 'name_desc'  ? 'selected' : '' }}>Sort by Name (Z-A)</option>
            <option value="email_asc" {{ ($sort ?? '') == 'email_asc'  ? 'selected' : '' }}>Sort by Email (A-Z)</option>
            <option value="email_desc"{{ ($sort ?? '') == 'email_desc' ? 'selected' : '' }}>Sort by Email (Z-A)</option>
        </select>
    @include('partials.list-filter-close', [
        'action' => route('department-head.drivers.index'),
        'search' => $search ?? '',
        'clearUrl' => route('department-head.drivers.index'),
        'liveSearch' => true,
    ])
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-1">
        <div class="maint-form-card">
            <div class="maint-form-card__header">
                <div class="maint-form-card__icon" aria-hidden="true">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                </div>
                <div>
                    <h3>Add New Driver</h3>
                    <p>Create a driver account for <strong>{{ $department }}</strong>.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('department-head.drivers.store') }}" class="maint-record-form">
                @csrf
                <div class="maint-field">
                    <label class="maint-field__label">Full Name</label>
                    <div class="maint-field__box"><input type="text" name="name" value="{{ old('name') }}" data-uppercase-name required></div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Email Address</label>
                    <div class="maint-field__box"><input type="email" name="email" value="{{ old('email') }}" required></div>
                </div>
                <p class="maint-field__hint mt-1">The driver will be automatically assigned to the <strong>{{ $department }}</strong> department.</p>
                <button type="submit" class="maint-btn-submit mt-3">Create Driver</button>
            </form>
        </div>
    </div>

    <div id="departmentDriversLiveResults" class="lg:col-span-2">
        <div class="maint-table-card">
            <div class="maint-table-card__header">
                <h3>Department Drivers</h3>
                <span class="maint-badge maint-badge--info">{{ $drivers->count() }} drivers</span>
            </div>
            <div class="maint-table-card__scroll overflow-x-auto w-full">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Name</th>
                            <th scope="col" class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Role / Department</th>
                            <th scope="col" class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Assigned Vehicles</th>
                            <th scope="col" class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-3 py-3 text-right text-xs font-medium uppercase tracking-wider">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($drivers as $driver)
                            @php
                                $availableVehicles = $departmentVehicles->whereNotIn('vehicle_id', $driver->assignedVehicles->pluck('vehicle_id'));
                            @endphp
                            <tr class="hover:bg-gray-50/80 transition-colors cursor-pointer" data-driver-row="{{ $driver->user_id }}" aria-expanded="false">
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <div class="flex items-center gap-3">
                                        <button type="button" class="text-gray-400 hover:text-gray-600" data-driver-toggle="{{ $driver->user_id }}" aria-label="Show vehicles for {{ $driver->name }}" aria-controls="driver-vehicles-{{ $driver->user_id }}" aria-expanded="false">
                                            <svg class="h-4 w-4 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                        </button>
                                        <div class="h-8 w-8 rounded-full bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center text-slate-600 font-bold text-sm">{{ substr($driver->name, 0, 1) }}</div>
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">{{ $driver->name }}</div>
                                            <div class="text-xs text-gray-500">{{ $driver->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap"><span class="maint-badge maint-badge--info">{{ strtoupper($department) }} Driver</span></td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 border border-blue-200/60">
                                        {{ $driver->assignedVehicles->count() }} {{ Str::plural('vehicle', $driver->assignedVehicles->count()) }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap">
                                    @if($driver->is_active)
                                        <span class="maint-badge maint-badge--success">Active</span>
                                    @else
                                        <span class="maint-badge maint-badge--danger">Inactive</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3 whitespace-nowrap text-right" data-driver-actions>
                                    <div class="maint-row-actions">
                                        <a href="{{ route('department-head.drivers.edit', $driver) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit driver" aria-label="Edit {{ $driver->name }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                        <form method="POST" action="{{ route('department-head.drivers.toggle-active', $driver) }}" class="inline">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="maint-icon-btn {{ $driver->is_active ? 'maint-icon-btn--deactivate' : 'maint-icon-btn--restore' }}" title="{{ $driver->is_active ? 'Deactivate' : 'Activate' }} driver" aria-label="{{ $driver->is_active ? 'Deactivate' : 'Activate' }} {{ $driver->name }}">
                                                @if($driver->is_active)
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                                @else
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                @endif
                                            </button>
                                        </form>
                                        <form
                                            method="POST"
                                            action="{{ route('department-head.drivers.destroy', $driver) }}"
                                            class="confirm-action inline"
                                            data-confirm-title="Delete this item?"
                                            data-confirm-message="This action cannot be undone."
                                            data-confirm-text="Delete"
                                            data-cancel-text="Cancel"
                                            data-confirm-variant="danger"
                                            data-record="{{ $driver->name }}"
                                        >
                                            @csrf @method('DELETE')
                                            <button type="submit" class="maint-icon-btn maint-icon-btn--delete" title="Delete driver" aria-label="Delete {{ $driver->name }}">
                                                @include('partials.action-icons', ['name' => 'delete'])
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <tr id="driver-vehicles-{{ $driver->user_id }}" class="hidden bg-slate-50/70 border-t border-b border-slate-200/80" data-driver-panel>
                                <td colspan="5" class="p-4 sm:p-6">
                                    <div class="bg-white rounded-xl border border-slate-200/90 shadow-sm p-4 sm:p-5">
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
                                            <h4 class="text-sm font-bold text-slate-900 uppercase">Vehicles assigned to {{ $driver->name }}</h4>
                                            <button type="button" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-bold text-white bg-slate-900 hover:bg-slate-800 disabled:opacity-50 disabled:cursor-not-allowed" data-open-assign="{{ $driver->user_id }}" @disabled($availableVehicles->isEmpty())>+ Assign Vehicle</button>
                                        </div>
                                        @if($driver->assignedVehicles->isNotEmpty())
                                            <div class="overflow-x-auto rounded-lg border border-slate-100">
                                                <table class="min-w-full divide-y divide-slate-100" data-sticky-table="off">
                                                    <thead><tr>
                                                        <th class="px-4 py-3 text-left text-xs uppercase">Vehicle</th>
                                                        <th class="px-4 py-3 text-left text-xs uppercase">Model</th>
                                                        <th class="px-4 py-3 text-left text-xs uppercase">Plate No.</th>
                                                        <th class="px-4 py-3 text-left text-xs uppercase">Status</th>
                                                        <th class="px-4 py-3 text-right text-xs uppercase">Action</th>
                                                    </tr></thead>
                                                    <tbody class="divide-y divide-slate-100">
                                                        @foreach($driver->assignedVehicles as $vehicle)
                                                            <tr>
                                                                <td class="px-4 py-3 text-sm font-semibold text-slate-900">
                                                                    <span class="inline-flex items-center gap-3">
                                                                        <span class="h-8 w-8 rounded-lg bg-blue-50 border border-blue-200/50 flex items-center justify-center text-blue-600">
                                                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 17H3v-5l2-4h12l4 4v5h-2M5 17a2 2 0 104 0m6 0a2 2 0 104 0M9 17h6"/></svg>
                                                                        </span>
                                                                        {{ $vehicle->specific_vehicle_type ?: ucfirst(str_replace('_', ' ', $vehicle->vehicle_type)) }}
                                                                    </span>
                                                                </td>
                                                                <td class="px-4 py-3 text-sm text-slate-600">{{ $vehicle->model ?: $vehicle->classification_model ?: '—' }}</td>
                                                                <td class="px-4 py-3 text-sm font-semibold text-slate-700">{{ $vehicle->vehicle_display_identifier }}</td>
                                                                <td class="px-4 py-3 text-sm text-slate-600"><span class="inline-flex px-2.5 py-0.5 rounded-full text-xs bg-slate-100 text-slate-700 border border-slate-200">{{ ucfirst($vehicle->status ?? 'Unknown') }}</span></td>
                                                                <td class="px-4 py-3 text-right">
                                                                    @if(mb_strtolower(trim((string) $vehicle->department)) === mb_strtolower(trim((string) $department)))
                                                                        <form method="POST" action="{{ route('department-head.drivers.vehicles.unassign', [$driver, $vehicle]) }}" class="inline confirm-action" data-confirm-title="Unassign this vehicle?" data-confirm-message="The driver will no longer be able to select this vehicle for fuel slips or defect reports." data-confirm-text="Unassign" data-cancel-text="Cancel" data-confirm-variant="danger" data-record="{{ $vehicle->vehicle_display_identifier }}">
                                                                            @csrf @method('DELETE')
                                                                            <button type="submit" class="maint-icon-btn maint-icon-btn--delete maint-icon-btn--labeled" aria-label="Unassign {{ $vehicle->vehicle_display_identifier }} from {{ $driver->name }}">Remove</button>
                                                                        </form>
                                                                    @else
                                                                        <span class="text-xs text-slate-400">Other department</span>
                                                                    @endif
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <div class="py-6 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-lg">No vehicles assigned to this driver yet.</div>
                                        @endif
                                        @if($availableVehicles->isEmpty())
                                            <p class="mt-3 text-xs text-slate-400">All available department vehicles are assigned to this driver.</p>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-400">No drivers found for your department.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
@foreach($drivers as $driver)
    @php $availableVehicles = $departmentVehicles->whereNotIn('vehicle_id', $driver->assignedVehicles->pluck('vehicle_id')); @endphp
    <div id="assign-driver-vehicle-{{ $driver->user_id }}" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="assign-title-{{ $driver->user_id }}" data-assign-modal>
        <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-100">
            <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
                <h3 id="assign-title-{{ $driver->user_id }}" class="text-base font-bold text-slate-900">Assign Vehicle to {{ $driver->name }}</h3>
                <button type="button" class="text-slate-400 hover:text-slate-600 p-1" data-close-assign aria-label="Close">✕</button>
            </div>
            <form method="POST" action="{{ route('department-head.drivers.vehicles.assign', $driver) }}">
                @csrf
                <p class="text-xs text-slate-500 mb-4">Only vehicles owned by {{ $department }} are listed.</p>
                <label for="assign-vehicle-{{ $driver->user_id }}" class="block text-xs font-semibold text-slate-700 uppercase mb-1.5">Select Vehicle</label>
                <select id="assign-vehicle-{{ $driver->user_id }}" name="vehicle_id" required class="w-full px-3 py-2 text-sm bg-white text-slate-800 rounded-lg border border-slate-300">
                    <option value="">-- Choose a vehicle --</option>
                    @foreach($availableVehicles as $vehicle)
                        <option value="{{ $vehicle->vehicle_id }}">{{ $vehicle->specific_vehicle_type ?: ucfirst(str_replace('_', ' ', $vehicle->vehicle_type)) }} ({{ $vehicle->vehicle_display_identifier }})</option>
                    @endforeach
                </select>
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" class="px-4 py-2 text-xs font-bold text-slate-600" data-close-assign>Cancel</button>
                    <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-blue-600 hover:bg-blue-700 rounded-lg">Assign Vehicle</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
    </div>
</div>
<script>
document.addEventListener('click', function (event) {
    const open = event.target.closest('[data-open-assign]');
    if (open) {
        const modal = document.getElementById('assign-driver-vehicle-' + open.dataset.openAssign);
        modal?.classList.remove('hidden');
        modal?.classList.add('flex');
        modal?.querySelector('select')?.focus();
        return;
    }
    const close = event.target.closest('[data-close-assign]');
    const backdrop = event.target.matches('[data-assign-modal]') ? event.target : null;
    if (close || backdrop) {
        const modal = (close || backdrop).closest('[data-assign-modal]');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        return;
    }
    if (event.target.closest('[data-driver-actions]')) return;
    const toggle = event.target.closest('[data-driver-row]');
    if (!toggle) return;
    const id = toggle.dataset.driverRow;
    const panel = document.getElementById('driver-vehicles-' + id);
    const expanded = panel.classList.toggle('hidden') === false;
    toggle.setAttribute('aria-expanded', String(expanded));
    const button = toggle.querySelector('[data-driver-toggle]');
    button?.setAttribute('aria-expanded', String(expanded));
    button?.querySelector('svg')?.classList.toggle('rotate-180', expanded);
});
document.addEventListener('keydown', function (event) {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('[data-assign-modal]:not(.hidden)').forEach(function (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    });
});
</script>
@endsection
