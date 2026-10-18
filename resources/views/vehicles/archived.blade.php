@extends('layouts.app')
@section('title', 'Archived Vehicles')

@section('page_css')
<style>
    .vehicle-actions-cell {
        vertical-align: middle;
    }

    .vehicle-directory-table th,
    .vehicle-directory-table td {
        padding-left: 0.75rem;
        padding-right: 0.75rem;
    }

    .vehicle-file-no-cell {
        width: 5.625rem;
        min-width: 5.625rem;
        white-space: nowrap;
    }

</style>
@endsection

@section('content')
{{-- Navy page header — matches Dashboard design system --}}
<div class="im-navy-page-header">
    <div>
        <h2 class="im-navy-page-header__title">Archived Vehicles</h2>
        <p class="im-navy-page-header__sub">Manage and restore unserviceable vehicles in the archive.</p>
    </div>
    <div class="im-header-date flex-shrink-0">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8" />
        </svg>
        <span>{{ now()->format('l, F j, Y') }}</span>
    </div>
</div>

<div class="im-page-action-row">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
        <a href="{{ route('vehicles.index') }}" class="w-full sm:w-auto maint-btn-inline flex items-center justify-center gap-1.5" style="background: linear-gradient(180deg, #475569 0%, #334155 100%); box-shadow: 0 2px 8px rgba(71, 85, 105, 0.35);">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Back to Directory
        </a>

        <div class="w-full sm:w-auto flex-1 sm:flex-none">
            @include('partials.list-filter-open', [
                'action' => route('vehicles.archived'),
                'search' => $search ?? '',
                'searchPlaceholder' => 'Search plate, chassis, type...',
                'wide' => true,
            ])
                <select name="sort" id="vehicleSortSelect" onchange="this.form.submit()" class="im-filter-select">
                    <option value="latest" {{ ($sort ?? '') == 'latest' ? 'selected' : '' }}>Latest Added</option>
                    <option value="file_no" {{ ($sort ?? '') == 'file_no' ? 'selected' : '' }}>Sort by File No.</option>
                    <option value="plate_number" {{ ($sort ?? '') == 'plate_number' ? 'selected' : '' }}>Sort by Plate</option>
                    <option value="vehicle_type" {{ ($sort ?? '') == 'vehicle_type' ? 'selected' : '' }}>Sort by Type</option>
                    <option value="classification_model" {{ ($sort ?? '') == 'classification_model' ? 'selected' : '' }}>Sort by Model</option>
                    <option value="assigned_to" {{ ($sort ?? '') == 'assigned_to' ? 'selected' : '' }}>Sort by Department</option>
                    <option value="registration" {{ ($sort ?? '') == 'registration' ? 'selected' : '' }}>Registration Expiry</option>
                    <option value="insurance" {{ ($sort ?? '') == 'insurance' ? 'selected' : '' }}>Insurance Expiry</option>
                </select>
                <select name="vehicle_type_filter" id="vehicleTypeFilterSelect" onchange="this.form.submit()" class="im-filter-select">
                    <option value="" {{ empty($vehicleTypeFilter) ? 'selected' : '' }}>All Types</option>
                    <option value="motorcycle" {{ ($vehicleTypeFilter ?? '') === 'motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                    <option value="four_wheels" {{ ($vehicleTypeFilter ?? '') === 'four_wheels' ? 'selected' : '' }}>Four Wheels</option>
                    <option value="floater" {{ ($vehicleTypeFilter ?? '') === 'floater' ? 'selected' : '' }}>Floater</option>
                </select>
            @include('partials.list-filter-close', [
                'action' => route('vehicles.archived'),
                'search' => $search ?? '',
                'clearUrl' => route('vehicles.archived'),
            ])
        </div>
    </div>
</div>


<div class="maint-table-card">
    <div class="maint-table-card__header">
        <div>
            <h3>Archived (Unserviceable) Vehicles</h3>
            <p>Vehicles removed from active fleet</p>
        </div>
        <span class="maint-badge maint-badge--danger">{{ $archivedVehicles->count() }} archived</span>
    </div>
    <div class="maint-table-card__scroll overflow-x-auto w-full">
        <table class="vehicle-directory-table min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="vehicle-file-no-cell px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">File No.</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plate No.</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Model</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type of Vehicle</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reg. Issue</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reg. Due</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Assigned To</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Insurance Due</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Remarks</th>
                    <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">QR Code</th>
                    <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200 text-gray-500">
                @foreach($archivedVehicles as $vehicle)
                    @php
                        $isFloater = $vehicle->vehicle_type === 'floater';
                        $latestReg = $vehicle->latestRegistration;
                        $latestIns = $vehicle->latestInsurance;
                    @endphp
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="vehicle-file-no-cell px-4 py-3 text-sm font-medium text-gray-500">
                            @if(filled($vehicle->file_no))
                                {{ $vehicle->file_no }}
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                @if($vehicle->image_url)
                                    <img src="{{ $vehicle->image_url }}" alt="" class="h-8 w-8 object-cover rounded flex-shrink-0 grayscale">
                                @else
                                    <div class="h-8 w-8 bg-gray-100 rounded flex items-center justify-center flex-shrink-0">
                                        <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                    </div>
                                @endif
                                <span class="text-sm font-medium text-gray-700">
                                    {{ $isFloater ? 'N/A' : $vehicle->plate_number }}
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">{{ $vehicle->classification_model }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">
                            {{ $vehicle->specific_vehicle_type ?: ucfirst(str_replace('_', ' ', $vehicle->vehicle_type)) }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-400">
                            @if($isFloater)
                                <span class="text-gray-300">N/A</span>
                            @elseif($latestReg)
                                {{ \Carbon\Carbon::parse($latestReg->issue_date)->format('M d, Y') }}
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-400">
                            @if($isFloater)
                                <span class="text-gray-300">N/A</span>
                            @elseif($latestReg)
                                {{ \Carbon\Carbon::parse($latestReg->expiry_date)->format('M d, Y') }}
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">{{ $vehicle->assigned_to }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-400">
                            {{ $latestIns ? \Carbon\Carbon::parse($latestIns->expiry_date)->format('M d, Y') : '—' }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm">
                            @if($vehicle->remarks)
                                <span class="maint-badge maint-badge--info">{{ $vehicle->remarks }}</span>
                            @else
                                <span class="maint-badge maint-badge--danger">Unserviceable</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-center">
                            @if($vehicle->qr_code_url)
                                <img src="{{ $vehicle->qr_code_url }}" alt="QR code for {{ $vehicle->plate_number }}" class="h-10 w-10 mx-auto inline-block border border-gray-200 p-0.5 rounded bg-gray-50 object-contain grayscale" loading="lazy">
                            @else
                                <span class="text-xs text-gray-400">No QR</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-right text-sm font-medium vehicle-actions-cell">
                            <div class="maint-row-actions">
                                <button type="button"
                                    class="maint-icon-btn maint-icon-btn--restore"
                                    title="Restore (Mark serviceable)"
                                    aria-label="Mark {{ $vehicle->plate_number }} serviceable"
                                    onclick="openStatusModal(
                                        '{{ route('vehicles.mark-serviceable', $vehicle) }}',
                                        '{{ $vehicle->plate_number }}',
                                        'serviceable'
                                    )">
                                    @include('partials.action-icons', ['name' => 'serviceable'])
                                </button>
                                <a href="{{ route('vehicles.edit', $vehicle) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit vehicle" aria-label="Edit {{ $vehicle->plate_number }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                <a href="{{ route('vehicle.profile', $vehicle) }}" class="maint-icon-btn maint-icon-btn--view" title="View profile" aria-label="Profile {{ $vehicle->plate_number }}">@include('partials.action-icons', ['name' => 'view'])</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
                @if($archivedVehicles->isEmpty())
                    <tr>
                        <td colspan="11" class="px-6 py-8 text-center text-gray-400 text-sm">
                            No archived vehicles found.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>


{{-- Vehicle Status Confirmation Modal --}}
<div id="statusModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-labelledby="statusModalTitle">
    <div class="maint-modal__backdrop" onclick="closeStatusModal()"></div>
    <div class="maint-modal__panel" style="max-width: 28rem;">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div>
                    <h3 id="statusModalTitle" class="maint-modal__title">Change Vehicle Status</h3>
                    <p class="maint-modal__subtitle">Please confirm this action.</p>
                    <span class="maint-modal__plate">
                        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
                        <span id="statusModalPlate"></span>
                    </span>
                </div>
                <button type="button" class="maint-modal__close" onclick="closeStatusModal()" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <form id="statusForm" method="POST">
            @csrf
            <div class="maint-modal__body">
                <p id="statusModalMessage" class="text-sm text-gray-700"></p>
            </div>
            <div class="maint-modal__footer">
                <button type="button" onclick="closeStatusModal()" class="maint-btn-cancel">Cancel</button>
                <button type="submit" id="statusModalConfirmBtn" class="maint-btn-confirm">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Confirm
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    // Vehicle status confirmation modal
    function openStatusModal(actionUrl, plate, newStatus) {
        const modal = document.getElementById('statusModal');
        const form  = document.getElementById('statusForm');
        const msg   = document.getElementById('statusModalMessage');
        const confirmBtn = document.getElementById('statusModalConfirmBtn');

        form.action = actionUrl;
        document.getElementById('statusModalPlate').textContent = plate;

        if (newStatus === 'unserviceable') {
            document.getElementById('statusModalTitle').textContent = 'Mark as Unserviceable';
            msg.innerHTML = `Are you sure you want to mark <strong>${plate}</strong> as <span style="color:#dc2626;font-weight:600;">Unserviceable</span>? This will flag the vehicle as out of service.`;
            confirmBtn.style.background = '#dc2626';
        } else {
            document.getElementById('statusModalTitle').textContent = 'Mark as Serviceable';
            msg.innerHTML = `Are you sure you want to mark <strong>${plate}</strong> as <span style="color:#059669;font-weight:600;">Serviceable</span>? This will mark the vehicle as ready for use.`;
            confirmBtn.style.background = '';
        }

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeStatusModal() {
        document.getElementById('statusModal').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeStatusModal();
    });
</script>
@endsection
