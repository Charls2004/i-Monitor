@extends('layouts.app')
@section('title', 'Unserviceable Vehicles')

@section('page_css')
<style>
    .vehicle-archive-back,
    .vehicle-archive-filters .maint-search-btn {
        background: #1e3a5f !important;
        border-color: #1e3a5f !important;
        box-shadow: 0 2px 8px rgba(30, 58, 95, 0.22);
    }

    .vehicle-archive-back:hover,
    .vehicle-archive-filters .maint-search-btn:hover {
        background: #294c75 !important;
        border-color: #294c75 !important;
    }

    .vehicle-directory-table .vehicle-directory-due-badge,
    .vehicle-archive-count {
        background-color: #eaf1f9;
        border: 1px solid #b7cbe1;
        color: #1e3a5f;
    }

    .vehicle-directory-table .vehicle-directory-expired-badge {
        background-color: #fee2e2;
        border: 1px solid #fca5a5;
        color: #991b1b;
    }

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
        <h2 class="im-navy-page-header__title">Unserviceable Vehicles</h2>
        <p class="im-navy-page-header__sub">Manage and restore unserviceable vehicles.</p>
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
        <a href="{{ route('vehicles.index') }}" class="vehicle-archive-back w-full sm:w-auto maint-btn-inline flex items-center justify-center gap-1.5">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Back to Directory
        </a>

        <div class="vehicle-archive-filters w-full sm:w-auto flex-1 sm:flex-none">
            @include('partials.list-filter-open', [
                'action' => route('vehicles.archived'),
                'search' => $search ?? '',
                'searchPlaceholder' => 'Search plate, serial, chassis, type...',
                'wide' => true,
                'liveSearch' => true,
                'liveSearchResults' => '#archivedVehiclesLiveResults',
                'liveSearchDefaults' => ['sort' => 'latest', 'vehicle_type_filter' => '', 'incomplete_only' => ''],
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
                <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 whitespace-nowrap">
                    <input type="checkbox" name="incomplete_only" value="1" @checked($incompleteOnly) onchange="this.form.submit()">
                    Incomplete records
                </label>
            @include('partials.list-filter-close', [
                'action' => route('vehicles.archived'),
                'search' => $search ?? '',
                'clearUrl' => route('vehicles.archived'),
                'liveSearch' => true,
            ])
        </div>
    </div>
</div>


<div id="archivedVehiclesLiveResults" class="maint-table-card">
    <div class="maint-table-card__header">
        <div>
            <h3>Unserviceable Vehicles</h3>
            <p>Vehicles removed from active fleet</p>
        </div>
        <span class="maint-badge vehicle-archive-count">{{ $archivedVehicles->total() }} unserviceable</span>
    </div>
    <div class="maint-table-card__scroll overflow-x-auto w-full">
        <table class="vehicle-directory-table min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="vehicle-file-no-cell px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">File No.</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plate / Serial No.</th>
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
                        $hasNoInsurance = in_array($vehicle->vehicle_type, ['motorcycle', 'four_wheels'], true) && ! $latestIns;
                        $completeness = \App\Services\VehicleRegistrationCompleteness::assess($vehicle);
                    @endphp
                    <tr class="{{ $hasNoInsurance ? 'vehicle-directory-row--no-insurance' : (! $completeness['is_complete'] ? 'vehicle-directory-row--incomplete' : 'hover:bg-gray-50') }} transition-colors">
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
                                    {{ $vehicle->vehicle_display_identifier }}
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
                                @php $regDays = \Carbon\Carbon::parse($latestReg->expiry_date)->diffInDays(now(), false); @endphp
                                @if($regDays > 0)
                                    <span class="maint-badge vehicle-directory-expired-badge">Expired</span>
                                @elseif($regDays > -30)
                                    <span class="maint-badge vehicle-directory-due-badge">{{ \Carbon\Carbon::parse($latestReg->expiry_date)->format('M d, Y') }}</span>
                                @else
                                    {{ \Carbon\Carbon::parse($latestReg->expiry_date)->format('M d, Y') }}
                                @endif
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">{{ $vehicle->assigned_to }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-400">
                            @if($latestIns)
                                @php $insDays = \Carbon\Carbon::parse($latestIns->expiry_date)->diffInDays(now(), false); @endphp
                                @if($insDays > 0)
                                    <span class="maint-badge vehicle-directory-expired-badge">Expired</span>
                                @elseif($insDays > -30)
                                    <span class="maint-badge vehicle-directory-due-badge">{{ \Carbon\Carbon::parse($latestIns->expiry_date)->format('M d, Y') }}</span>
                                @else
                                    {{ \Carbon\Carbon::parse($latestIns->expiry_date)->format('M d, Y') }}
                                @endif
                            @elseif($hasNoInsurance)
                                <span class="maint-badge vehicle-directory-expired-badge" title="No insurance record for this vehicle">No Insurance</span>
                            @else
                                —
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm">
                            @unless($completeness['is_complete'])
                                <a href="{{ route('vehicle.profile', $vehicle) }}" class="maint-badge maint-badge--repair" title="{{ collect($completeness['missing'])->pluck('label')->join(', ') }}">{{ count($completeness['missing']) }} missing</a>
                            @endunless
                            @if($vehicle->has_open_repair)
                                <span class="maint-badge maint-badge--info">To Repair</span>
                            @elseif($vehicle->remarks && $vehicle->remarks !== 'To Repair')
                                <span class="maint-badge maint-badge--info">{{ $vehicle->remarks }}</span>
                            @else
                                <span class="maint-badge maint-badge--danger">Unserviceable</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-center">
                            @if($vehicle->qr_code_url)
                                <button type="button" class="vehicle-qr-open" data-vehicle-qr-open data-qr-image="{{ $vehicle->qr_code_url }}" data-qr-name="{{ $vehicle->vehicle_display_identifier }}" data-qr-download-url="{{ route('vehicle.qr.download', $vehicle) }}" aria-label="Open QR code for {{ $vehicle->vehicle_display_identifier }}">
                                    <img src="{{ $vehicle->qr_code_url }}" alt="QR code for {{ $vehicle->vehicle_display_identifier }}" class="h-10 w-10 mx-auto inline-block border border-gray-200 p-0.5 rounded bg-gray-50 object-contain grayscale" loading="lazy">
                                </button>
                            @else
                                <span class="text-xs text-gray-400">No QR</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-right text-sm font-medium vehicle-actions-cell">
                            <div class="maint-row-actions">
                                <a href="{{ route('vehicle.profile', $vehicle) }}" class="maint-icon-btn maint-icon-btn--view" title="View profile" aria-label="Profile {{ $vehicle->vehicle_display_identifier }}">@include('partials.action-icons', ['name' => 'view'])</a>
                                <a href="{{ route('vehicles.edit', $vehicle) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit vehicle" aria-label="Edit {{ $vehicle->vehicle_display_identifier }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                <button type="button"
                                    class="maint-icon-btn maint-icon-btn--restore"
                                    title="Restore (Mark serviceable)"
                                    aria-label="Mark {{ $vehicle->vehicle_display_identifier }} serviceable"
                                    onclick="openStatusModal(
                                        '{{ route('vehicles.mark-serviceable', $vehicle) }}',
                                        @js($vehicle->vehicle_display_identifier),
                                        'serviceable'
                                    )">
                                    @include('partials.action-icons', ['name' => 'serviceable'])
                                </button>
                            </div>
                        </td>
                    </tr>
                @endforeach
                @if($archivedVehicles->isEmpty())
                    <tr>
                        <td colspan="11" class="px-6 py-8 text-center text-gray-400 text-sm">
                            No unserviceable vehicles found.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
    @if($archivedVehicles->hasPages())
        <div class="mt-5">{{ $archivedVehicles->links() }}</div>
    @endif
</div>


{{-- Vehicle Status Confirmation Modal --}}
<form id="statusForm" method="POST" class="hidden">@csrf</form>
@include('vehicles._qr_preview')
@endsection

@section('scripts')
<script>
    // Vehicle status confirmation modal
    async function openStatusModal(actionUrl, plate, newStatus) {
        const isUnserviceable = newStatus === 'unserviceable';
        const confirmed = await AppDialog.confirm({
            title: isUnserviceable ? 'Mark as Unserviceable?' : 'Mark as Serviceable?',
            message: isUnserviceable
                ? 'This will flag the vehicle as out of service.'
                : 'This will mark the vehicle as ready for use.',
            record: plate,
            confirmText: 'Confirm',
            cancelText: 'Cancel',
            variant: isUnserviceable ? 'danger' : 'info',
        });

        if (!confirmed) return;

        const form = document.getElementById('statusForm');
        form.action = actionUrl;
        form.submit();
    }
</script>
@endsection
