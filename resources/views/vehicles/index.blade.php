@extends('layouts.app')
@section('title', 'Vehicles')

@section('page_css')
<style>
    .vehicle-directory-filters .maint-search-btn,
    .vehicle-directory-add-btn {
        background: #1e3a5f !important;
        border-color: #1e3a5f !important;
        color: #fff;
        box-shadow: 0 2px 8px rgba(30, 58, 95, 0.22);
    }

    .vehicle-directory-filters .maint-search-btn:hover,
    .vehicle-directory-add-btn:hover {
        background: #294c75 !important;
        border-color: #294c75 !important;
    }

    .im-page-header #openAddVehicleModal.vehicle-directory-header-add {
        background: #eaf1f9 !important;
        border: 1px solid #b7cbe1 !important;
        color: #1e3a5f !important;
        box-shadow: 0 3px 10px rgba(15, 23, 42, 0.2) !important;
        min-height: 2.5rem;
        flex-shrink: 0;
    }

    .im-page-header #openAddVehicleModal.vehicle-directory-header-add:hover {
        background: #dbeafe !important;
        border-color: #93b4d8 !important;
    }

    @media (max-width: 639px) {
        .im-page-header #openAddVehicleModal.vehicle-directory-header-add { width: 100%; }
    }

    .vehicle-directory-table .vehicle-directory-due-badge {
        background-color: #eaf1f9;
        border: 1px solid #b7cbe1;
        color: #1e3a5f;
    }

    .vehicle-directory-table .vehicle-directory-expired-badge {
        background-color: #fee2e2;
        border: 1px solid #fca5a5;
        color: #991b1b;
    }

    .vehicle-directory-count {
        background: #eaf1f9;
        border: 1px solid #b7cbe1;
        color: #1e3a5f;
    }

    #addVehicleForm .vehicle-field--duplicate .maint-field__label { color: #b91c1c; }
    #addVehicleForm .vehicle-field--duplicate .maint-field__box,
    #addVehicleForm .vehicle-field--duplicate .maint-field__box input {
        border-color: #dc2626 !important;
        background: #fff7f7 !important;
        box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.12);
    }
    #addVehicleForm .vehicle-field__error {
        margin-top: 0.35rem;
        color: #b91c1c;
        font-size: 0.75rem;
        font-weight: 600;
    }

    .vehicle-actions-cell {
        vertical-align: middle;
    }

    .vehicle-mobile-actions {
        display: none;
    }

    .vehicle-mobile-list {
        display: none;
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

    @media (max-width: 639px) {
        .vehicle-page-actions {
            display: grid !important;
            grid-template-columns: minmax(0, 1fr);
            width: 100%;
            gap: 0.5rem;
        }

        .vehicle-page-actions > a,
        .vehicle-page-actions > button {
            width: 100% !important;
            max-width: none !important;
            justify-content: center;
        }

        .vehicle-mobile-list {
            display: grid;
            width: 100%;
        }

        .vehicle-mobile-list__header,
        .vehicle-mobile-list__row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            align-items: center;
            gap: 0.75rem;
            width: 100%;
            padding: 0.75rem;
        }

        .vehicle-mobile-list__header {
            background: #162d4a;
            color: #fff;
            font-size: 0.6875rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .vehicle-mobile-list__row {
            min-height: 4.25rem;
            border-bottom: 1px solid #e5e7eb;
            background: #fff;
        }

        .vehicle-mobile-list__plate {
            min-width: 0;
            color: #111827;
            font-size: 0.875rem;
            font-weight: 600;
            overflow-wrap: anywhere;
        }

        .vehicle-mobile-list .vehicle-mobile-actions {
            display: flex !important;
            align-items: center;
            justify-content: flex-end;
            gap: 0.375rem;
        }

        .vehicle-directory-table {
            display: none !important;
        }

        .sticky-table:has(.vehicle-directory-table) {
            max-height: none;
            overflow: visible !important;
            overscroll-behavior: auto;
        }

        .sticky-table--shell:has(.vehicle-directory-table) .sticky-table__content {
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
        }

        .vehicle-directory-table {
            display: block;
            width: 100% !important;
            min-width: 0 !important;
        }

        .vehicle-directory-table :is(thead, tbody) {
            display: block;
            width: 100%;
        }

        .vehicle-directory-table tr {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            width: 100%;
        }

        .vehicle-directory-table :is(th, td) {
            display: none !important;
        }

        .vehicle-directory-table .vehicle-plate-cell {
            display: flex !important;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            width: auto;
            padding-inline: 0.75rem !important;
        }

        .vehicle-directory-table .vehicle-actions-cell {
            display: none !important;
        }

        .vehicle-directory-table thead .vehicle-plate-cell,
        .vehicle-directory-table thead .vehicle-actions-cell {
            position: static;
        }

        .vehicle-directory-table tbody .vehicle-plate-cell > div > :first-child:not(span) {
            display: none;
        }

        .vehicle-directory-table tbody .vehicle-plate-cell > div:first-child {
            min-width: 0;
        }

        .vehicle-directory-table tbody .vehicle-plate-cell span {
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .vehicle-directory-table .vehicle-mobile-actions {
            display: flex !important;
            flex: 0 0 auto;
            align-items: center;
            justify-content: flex-end;
            gap: 0.375rem;
            white-space: nowrap;
        }

        .vehicle-directory-table .maint-row-actions {
            display: flex;
            width: 100%;
            max-width: 100%;
            justify-content: flex-end;
            flex-wrap: nowrap;
            gap: 0.375rem;
        }

        .vehicle-directory-table tbody tr td[colspan]:first-child {
            display: block !important;
            grid-column: 1 / -1;
            width: 100%;
        }
    }



    .vd-type-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    .vehicle-managed-field-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        align-items: start;
    }

    .vehicle-option-manager__controls {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto auto;
        gap: 0.5rem;
        align-items: center;
    }

    .vehicle-option-manager__search-row {
        margin-bottom: 0.5rem;
    }

    .vehicle-option-manager__controls .maint-btn-inline {
        width: auto;
        min-width: 5rem;
        justify-content: center;
    }

    .vehicle-option-manager__feedback {
        margin-top: 0.5rem;
        font-size: 0.75rem;
        line-height: 1.4;
    }

    .vehicle-option-manager__feedback--success {
        color: #166534;
    }

    .vehicle-option-manager__feedback--error {
        color: #b91c1c;
    }

    .vehicle-option-manager__empty {
        margin-top: 0.5rem;
        font-size: 0.75rem;
        color: #6b7280;
    }

    .maint-file-zone--pick {
        flex-direction: column;
        align-items: stretch;
    }

    .maint-file-zone__input {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    .maint-file-pick {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        width: 100%;
    }

    .maint-file-pick__btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.375rem;
        flex: 1 1 8rem;
        min-height: 2.25rem;
        padding: 0.5rem 0.75rem;
        border: 1px solid #bfdbfe;
        border-radius: 0.375rem;
        background: #fff;
        color: #1d4ed8;
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s, border-color 0.15s;
    }

    .maint-file-pick__btn:hover {
        background: #eff6ff;
        border-color: #93c5fd;
    }

    .maint-file-zone__name--selected {
        color: #047857;
        font-weight: 600;
    }

    .maint-file-zone__name.hidden {
        display: none;
    }

    .maint-file-preview {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        width: 100%;
        padding: 0.625rem;
        border: 1px solid #bbf7d0;
        border-radius: 0.5rem;
        background: #f0fdf4;
    }

    .maint-file-preview.hidden {
        display: none;
    }

    .maint-file-preview__media {
        flex: 1 1 auto;
        min-width: 0;
    }

    .maint-file-preview__img {
        display: block;
        max-width: 100%;
        max-height: 8rem;
        border-radius: 0.375rem;
        object-fit: contain;
        background: #fff;
        border: 1px solid #e2e8f0;
    }

    .maint-file-preview__img.hidden,
    .maint-file-preview__file.hidden {
        display: none;
    }

    .maint-file-preview__file {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #334155;
        font-size: 0.75rem;
        font-weight: 600;
        word-break: break-all;
    }

    .maint-file-preview__remove {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        flex-shrink: 0;
        padding: 0.375rem 0.625rem;
        border: 1px solid #fecaca;
        border-radius: 0.375rem;
        background: #fff;
        color: #b91c1c;
        font-size: 0.6875rem;
        font-weight: 600;
        cursor: pointer;
    }

    .maint-file-preview__remove:hover {
        background: #fef2f2;
    }

    .maint-file-zone__replace-hint {
        flex: 1 1 100%;
        margin: 0;
        font-size: 0.6875rem;
        color: #64748b;
    }

    .maint-file-zone__replace-hint.hidden {
        display: none;
    }

    #addVehicleModal.maint-modal {
        z-index: 5555;
    }

    .maint-modal.document-camera-modal {
        z-index: 9999;
    }

    .document-camera-modal__panel {
        max-width: 32rem;
        width: 100%;
    }

    .document-camera-modal__video-wrap {
        position: relative;
        width: 100%;
        aspect-ratio: 4 / 3;
        border-radius: 0.5rem;
        overflow: hidden;
        background: #0f172a;
    }

    .document-camera-modal__video {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .document-camera-modal__error {
        margin: 0;
        font-size: 0.8125rem;
        color: #b91c1c;
        text-align: center;
    }

    .maint-file-zone__ocr-status {
        flex: 1 1 100%;
        margin: 0;
        font-size: 0.6875rem;
        font-weight: 600;
        color: #1d4ed8;
    }

    .maint-file-zone__ocr-status.hidden {
        display: none;
    }

    .maint-file-zone__ocr-status--error {
        color: #b91c1c;
    }

    .maint-file-zone__ocr-status--success {
        color: #047857;
    }

    [data-ocr-field].ocr-field--filled .maint-field__box {
        border-color: #16a34a;
        background: #f0fdf4;
        box-shadow: 0 0 0 2px rgba(22, 163, 74, 0.15);
    }

    [data-ocr-field].ocr-field--missing .maint-field__box {
        border-color: #dc2626;
        background: #fef2f2;
        box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.15);
    }

    [data-ocr-field].ocr-field--missing .maint-field__label::after {
        content: ' (needs input)';
        color: #dc2626;
        font-weight: 600;
    }

    @media (max-width: 480px) {
        .vd-type-row { grid-template-columns: 1fr; }
        .vehicle-managed-field-row { grid-template-columns: 1fr; }
        .vehicle-option-manager__controls {
            grid-template-columns: 1fr;
        }

        .vehicle-option-manager__controls .maint-btn-inline,
        .vehicle-option-manager__controls .maint-icon-btn {
            width: 100%;
        }

        .maint-file-pick {
            flex-direction: row;
        }

        .maint-file-pick__btn {
            width: auto;
            flex: 1;
            padding: 0.375rem 0.5rem;
            min-height: 2rem;
            font-size: 0.7rem;
        }
    }
</style>
@endsection

@section('content')
<div class="mb-6">
    <div class="im-page-header mb-0">
        <div class="im-page-header__intro">
            <h2 class="text-2xl font-bold text-gray-900">Vehicles Directory</h2>
            <p class="text-sm text-gray-500">Manage fleet vehicles, classifications, and view statuses.</p>
        </div>
        <button type="button" id="openAddVehicleModal" class="maint-btn-inline vehicle-directory-header-add whitespace-nowrap">
            @include('partials.action-icons', ['name' => 'add'])
            Add New Vehicle
        </button>
    </div>

    <div class="im-page-action-row">
        <div class="flex flex-col sm:flex-row flex-wrap items-start sm:items-center justify-start gap-3">
            <div class="vehicle-directory-filters w-full sm:w-auto flex-1 sm:flex-none">
                @include('partials.list-filter-open', [
                    'action' => route('vehicles.index'),
                    'search' => $search ?? '',
                    'searchPlaceholder' => 'Search plate, serial, chassis, type...',
                    'wide' => false,
                    'liveSearch' => true,
                    'liveSearchResults' => '#vehiclesLiveResults',
                    'liveRefreshSync' => '#vehicleCategoryTabs',
                    'liveSearchDefaults' => ['sort' => 'latest', 'category' => $category, 'incomplete_only' => '', 'document_status' => ''],
                ])
                    <input type="hidden" name="category" value="{{ $category }}">
                    @if(!empty($documentStatusFilter))
                        <input type="hidden" name="document_status" value="{{ $documentStatusFilter }}">
                    @endif
                    <select name="sort" id="vehicleSortSelect" onchange="this.form.requestSubmit()" class="im-filter-select">
                        <option value="latest" {{ ($sort ?? '') == 'latest' ? 'selected' : '' }}>Latest Added</option>
                        <option value="file_no" {{ ($sort ?? '') == 'file_no' ? 'selected' : '' }}>Sort by File No.</option>
                        <option value="plate_number" {{ ($sort ?? '') == 'plate_number' ? 'selected' : '' }}>Sort by Plate</option>
                        <option value="vehicle_type" {{ ($sort ?? '') == 'vehicle_type' ? 'selected' : '' }}>Sort by Type</option>
                        <option value="classification_model" {{ ($sort ?? '') == 'classification_model' ? 'selected' : '' }}>Sort by Model</option>
                        <option value="assigned_to" {{ ($sort ?? '') == 'assigned_to' ? 'selected' : '' }}>Sort by Department</option>
                        <option value="registration" {{ ($sort ?? '') == 'registration' ? 'selected' : '' }}>Registration Expiry</option>
                        <option value="insurance" {{ ($sort ?? '') == 'insurance' ? 'selected' : '' }}>Insurance Expiry</option>
                    </select>
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 whitespace-nowrap">
                        <input type="checkbox" name="incomplete_only" value="1" data-live-search-ignore-clear @checked($incompleteOnly) onchange="this.form.requestSubmit()">
                        Incomplete records
                    </label>
                @include('partials.list-filter-close', [
                    'action' => route('vehicles.index'),
                    'search' => $search ?? '',
                    'clearUrl' => route('vehicles.index', ['category' => $category]),
                    'liveSearch' => true,
                    'showArchiveButton' => false,
                    'showSearchButton' => false,
                ])
            </div>
            <div class="vehicle-page-actions flex items-center gap-2 flex-wrap">
                <a href="{{ route('vehicles.archived') }}" class="maint-btn-action whitespace-nowrap flex-shrink-0">
                    @include('partials.action-icons', ['name' => 'archive'])
                    <span>Unserviceable</span>
                </a>
                <a href="{{ route('vehicles.qr.print-all') }}" target="_blank" rel="noopener" class="maint-btn-inline vehicle-directory-add-btn whitespace-nowrap flex-shrink-0" title="Print QR codes for all directory vehicles">
                    @include('partials.action-icons', ['name' => 'print'])
                    Print All QR Codes
                </a>
                <a href="{{ route('reports.export', ['type' => 'vehicle', 'period' => 'all', 'category' => 'all', 'sort' => 'file_no']) }}" class="maint-btn-inline vehicle-directory-add-btn whitespace-nowrap flex-shrink-0" title="Download the complete vehicle list as Excel">
                    @include('partials.action-icons', ['name' => 'download'])
                    Download Vehicle List
                </a>
            </div>
        </div>
    </div>
</div>

@if(($documentStatusFilter ?? '') === 'expired_registration' || ($documentStatusFilter ?? '') === 'expired_insurance')
    <div class="mb-3 flex items-center justify-between gap-3 rounded-lg border border-red-200 border-l-4 border-l-red-600 bg-red-50 px-4 py-2.5 text-sm font-bold text-red-900">
        <span>{{ $documentStatusFilter === 'expired_registration' ? 'Showing vehicles with expired registration' : 'Showing vehicles with expired insurance' }}</span>
        <a href="{{ route('vehicles.index') }}" class="whitespace-nowrap text-xs font-bold text-red-800 underline">Clear filter</a>
    </div>
@endif

<nav id="vehicleCategoryTabs" class="im-status-filter-row" aria-label="Vehicle category filters">
    @foreach(['all' => 'All'] + $vehicleCategories as $categoryValue => $categoryLabel)
        <a href="{{ route('vehicles.index', array_merge(request()->except(['page', 'category', 'vehicle_type_filter']), ['category' => $categoryValue])) }}"
           class="im-status-filter {{ $category === $categoryValue ? 'is-active' : '' }}"
           @if($category === $categoryValue) aria-current="page" @endif>
            <span>{{ $categoryLabel }}</span>
            <span class="im-status-filter__count">{{ $categoryCounts[$categoryValue] ?? 0 }}</span>
        </a>
    @endforeach
</nav>

<div id="vehiclesLiveResults" class="maint-table-card mb-8">
    <div class="maint-table-card__header">
        <h3>Active Fleet Vehicles</h3>
        <span class="maint-badge vehicle-directory-count">{{ $activeVehicles->total() }} active</span>
    </div>
    <div class="maint-table-card__scroll overflow-x-auto w-full">
        <div class="vehicle-mobile-list">
            <div class="vehicle-mobile-list__header">
                <span>Plate / Serial No.</span>
                <span>Actions</span>
            </div>
            @forelse($activeVehicles as $vehicle)
                @php
                    $mobileCompleteness = \App\Services\VehicleRegistrationCompleteness::assess($vehicle);
                    $mobileNoInsurance = in_array($vehicle->vehicle_type, ['motorcycle', 'four_wheels'], true) && ! $vehicle->latestInsurance;
                @endphp
                <div class="vehicle-mobile-list__row {{ $mobileNoInsurance ? 'vehicle-directory-row--no-insurance' : (! $mobileCompleteness['is_complete'] ? 'vehicle-directory-row--incomplete' : '') }}">
                    <span class="vehicle-mobile-list__plate">{{ $vehicle->vehicle_display_identifier }}</span>
                    <div class="vehicle-mobile-actions" aria-label="Actions for {{ $vehicle->vehicle_display_identifier }}">
                        <a href="{{ route('vehicle.profile', $vehicle) }}" class="maint-icon-btn maint-icon-btn--view" title="View profile" aria-label="Profile {{ $vehicle->vehicle_display_identifier }}">@include('partials.action-icons', ['name' => 'view'])</a>
                        <a href="{{ route('vehicles.edit', $vehicle) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit vehicle" aria-label="Edit {{ $vehicle->vehicle_display_identifier }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                        @include('vehicles._status_action', ['newStatus' => 'unserviceable'])
                    </div>
                </div>
            @empty
                <div class="px-6 py-8 text-center text-gray-500 text-sm">No active vehicles found.</div>
            @endforelse
        </div>
        <table class="vehicle-directory-table min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th scope="col" class="vehicle-file-no-cell px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">File No.</th>
                    <th scope="col" class="vehicle-plate-cell px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plate / Serial No.</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Model</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type of Vehicle</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reg. Due</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Assigned To</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Insurance Due</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Remarks</th>
                    <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">QR Code</th>
                    <th scope="col" class="vehicle-actions-cell px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($activeVehicles as $vehicle)
                    @php
                        $isFloater = $vehicle->vehicle_type === 'floater';
                        $latestReg = $vehicle->latestRegistration;
                        $latestIns = $vehicle->latestInsurance;
                        $hasNoInsurance = in_array($vehicle->vehicle_type, ['motorcycle', 'four_wheels'], true) && ! $latestIns;
                        $completeness = \App\Services\VehicleRegistrationCompleteness::assess($vehicle);
                    @endphp
                    <tr class="{{ $hasNoInsurance ? 'vehicle-directory-row--no-insurance' : (! $completeness['is_complete'] ? 'vehicle-directory-row--incomplete' : 'hover:bg-gray-50') }} transition-colors">
                        <td class="vehicle-file-no-cell px-4 py-3 text-sm font-medium text-gray-600">
                            @if(filled($vehicle->file_no))
                                {{ $vehicle->file_no }}
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </td>
                        <td class="vehicle-plate-cell px-4 py-3 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                @if($vehicle->image_url)
                                    <img src="{{ $vehicle->image_url }}" alt="" width="32" height="32" loading="lazy" class="h-8 w-8 object-cover rounded flex-shrink-0">
                                @else
                                    <div class="h-8 w-8 bg-gray-100 rounded flex items-center justify-center flex-shrink-0">
                                        <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                    </div>
                                @endif
                                <span class="text-sm font-medium text-gray-900">
                                    {{ $vehicle->vehicle_display_identifier }}
                                </span>
                            </div>
                            <div class="vehicle-mobile-actions" aria-label="Actions for {{ $vehicle->vehicle_display_identifier }}">
                                <a href="{{ route('vehicle.profile', $vehicle) }}" class="maint-icon-btn maint-icon-btn--view" title="View profile" aria-label="Profile {{ $vehicle->vehicle_display_identifier }}">@include('partials.action-icons', ['name' => 'view'])</a>
                                <a href="{{ route('vehicles.edit', $vehicle) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit vehicle" aria-label="Edit {{ $vehicle->vehicle_display_identifier }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                @include('vehicles._status_action', ['newStatus' => 'unserviceable'])
                            </div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700">{{ $vehicle->classification_model }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700">
                            {{ $vehicle->specific_vehicle_type ?: ucfirst(str_replace('_', ' ', $vehicle->vehicle_type)) }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm">
                            @if($isFloater)
                                <span class="text-gray-300">N/A</span>
                            @elseif($latestReg)
                                @php $regDays = \Carbon\Carbon::parse($latestReg->expiry_date)->diffInDays(now(), false); @endphp
                                @if($regDays > 0)
                                    <span class="maint-badge vehicle-directory-expired-badge">Expired</span>
                                @elseif($regDays > -30)
                                    <span class="maint-badge vehicle-directory-due-badge">{{ \Carbon\Carbon::parse($latestReg->expiry_date)->format('M d, Y') }}</span>
                                @else
                                    <span class="text-gray-600">{{ \Carbon\Carbon::parse($latestReg->expiry_date)->format('M d, Y') }}</span>
                                @endif
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700">{{ $vehicle->assigned_to }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm">
                            @if($latestIns)
                                @php $insDays = \Carbon\Carbon::parse($latestIns->expiry_date)->diffInDays(now(), false); @endphp
                                @if($insDays > 0)
                                    <span class="maint-badge vehicle-directory-expired-badge">Expired</span>
                                @elseif($insDays > -30)
                                    <span class="maint-badge vehicle-directory-due-badge">{{ \Carbon\Carbon::parse($latestIns->expiry_date)->format('M d, Y') }}</span>
                                @else
                                    <span class="text-gray-600">{{ \Carbon\Carbon::parse($latestIns->expiry_date)->format('M d, Y') }}</span>
                                @endif
                            @elseif($hasNoInsurance)
                                <span class="maint-badge vehicle-directory-expired-badge" title="No insurance record for this vehicle">No Insurance</span>
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm">
                            @if($vehicle->has_open_repair)
                                <span class="maint-badge maint-badge--info">To Repair</span>
                            @elseif($vehicle->status === 'unserviceable')
                                <span class="maint-badge maint-badge--danger">Unserviceable</span>
                            @elseif($vehicle->remarks && $vehicle->remarks !== 'To Repair')
                                <span class="maint-badge maint-badge--info">{{ $vehicle->remarks }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-center">
                            @if($vehicle->qr_code_url)
                                <button type="button" class="vehicle-qr-open" data-vehicle-qr-open data-qr-image="{{ $vehicle->qr_code_url }}" data-qr-name="{{ $vehicle->vehicle_display_identifier }}" data-qr-download-url="{{ route('vehicle.qr.download', $vehicle) }}" aria-label="Open QR code for {{ $vehicle->vehicle_display_identifier }}">
                                    <img src="{{ $vehicle->qr_code_url }}" alt="QR code for {{ $vehicle->vehicle_display_identifier }}" width="40" height="40" class="h-10 w-10 mx-auto inline-block border border-gray-200 p-0.5 rounded bg-white object-contain" loading="lazy">
                                </button>
                            @else
                                <span class="text-xs text-gray-400">No QR</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-right text-sm font-medium vehicle-actions-cell">
                            <div class="maint-row-actions">
                                <a href="{{ route('vehicle.profile', $vehicle) }}" class="maint-icon-btn maint-icon-btn--view" title="View profile" aria-label="Profile {{ $vehicle->vehicle_display_identifier }}">@include('partials.action-icons', ['name' => 'view'])</a>
                                <a href="{{ route('vehicles.edit', $vehicle) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit vehicle" aria-label="Edit {{ $vehicle->vehicle_display_identifier }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                @include('vehicles._status_action', ['newStatus' => 'unserviceable'])
                            </div>
                        </td>
                    </tr>
                @endforeach
                @if($activeVehicles->isEmpty())
                    <tr>
                        <td colspan="10" class="px-6 py-8 text-center text-gray-500 text-sm">
                            No active vehicles found.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
    @include('partials.numbered-pagination', [
        'paginator' => $activeVehicles->onEachSide(1),
    ])
</div>



<div id="addVehicleModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-labelledby="addVehicleTitle">
    <div class="maint-modal__backdrop" id="addVehicleBackdrop"></div>
    <div class="maint-modal__panel" style="max-width: 40rem;">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div class="maint-modal__header-main">
                    <h3 id="addVehicleTitle" class="maint-modal__title">Add New Vehicle</h3>
                    <p class="maint-modal__subtitle">Register vehicle, OR/CR, and insurance details. Renewal payments are recorded under Registrations or Insurance in the sidebar.</p>
                </div>
                <button type="button" id="closeAddVehicleModal" class="maint-modal__close" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="reg-complete__track reg-complete-header__track mt-3" aria-hidden="true" style="margin-bottom: 0;">
                <div class="reg-complete__bar reg-complete__bar--danger" id="addVehicleCompletenessBar" style="width: 0%;"></div>
            </div>
        </div>
        <form method="POST" action="{{ route('vehicles.store') }}" enctype="multipart/form-data" id="addVehicleForm">
            <div class="maint-modal__body" style="max-height: 60vh; overflow-y: auto;">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Vehicle Category --}}
                <div class="maint-field">
                    <label class="maint-field__label">Vehicle Category <span class="text-red-500">*</span></label>
                    <div class="maint-field__box maint-field__box--plain">
                        <select name="vehicle_type" id="addVehicleTypeSelect" required class="mt-1 block w-full h-11">
                            <option value="motorcycle" {{ old('vehicle_type', 'motorcycle') === 'motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                            <option value="four_wheels" {{ old('vehicle_type') === 'four_wheels' ? 'selected' : '' }}>Four-Wheel</option>
                            <option value="floater" {{ old('vehicle_type') === 'floater' ? 'selected' : '' }}>Floater / Heavy Equipment</option>
                            {{-- Machinery is NOT available here; it is managed exclusively by Fuel Staff --}}
                        </select>
                    </div>
                </div>

                {{-- File No (Vehicle ID equivalent) --}}
                <div class="maint-field">
                    <label class="maint-field__label">File No. <span class="text-red-500">*</span></label>
                    <div class="maint-field__box maint-field__box--plain"><input type="text" name="file_no" id="addVehicleFileNoInput" value="{{ old('file_no') }}" required placeholder="e.g. FN-001" class="mt-1 block w-full h-11"></div>
                    <p id="addVehicleFileNoHint" class="mt-1 text-xs text-gray-500" aria-live="polite"></p>
                </div>
            </div>

            {{-- Upload Documents --}}
            <div class="maint-form-section">
                <p class="maint-form-section__title">Upload Documents</p>
                <p class="maint-form-section__hint" id="documentsSectionHint">Vehicle photo, OR, and CR are required for non-floater vehicles. Insurance may be added later; missing insurance keeps the record marked incomplete. Uploads can auto-fill matching fields using OCR.</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @include('vehicles._document_upload_field', [
                        'name' => 'vehicle_image',
                        'id' => 'addVehicleImageInput',
                        'label' => 'Vehicle Image',
                        'required' => true,
                        'completenessKey' => 'vehicle_image',
                    ])
                    @include('vehicles._document_upload_field', [
                        'name' => 'cr_document',
                        'label' => 'Certificate of Registration (CR)',
                        'allowPdf' => true,
                        'completenessKey' => 'cr_document',
                        'wrapperId' => 'crDocumentField',
                        'ocrEnabled' => true,
                    ])
                    @include('vehicles._document_upload_field', [
                        'name' => 'or_document',
                        'label' => 'Official Receipt (OR)',
                        'allowPdf' => true,
                        'completenessKey' => 'or_document',
                        'wrapperId' => 'orDocumentField',
                        'ocrEnabled' => true,
                    ])
                    @include('vehicles._document_upload_field', [
                        'name' => 'insurance_document',
                        'id' => 'addVehicleInsuranceDocInput',
                        'label' => 'Insurance Document',
                        'allowPdf' => true,
                        'ocrEnabled' => true,
                    ])
                </div>
            </div>

            @include('vehicles._managed_option_field', [
                'name' => 'specific_vehicle_type',
                'id' => 'addSpecificVehicleType',
                'label' => 'Specific Vehicle Type',
                'required' => true,
                'category' => 'specific_vehicle_type',
                'options' => $vehicleFormOptions['specific_vehicle_type'] ?? collect(),
                'value' => old('specific_vehicle_type'),
                'placeholder' => 'Select a specific vehicle type',
                'inputPlaceholder' => 'Add a new specific vehicle type',
                'completenessKey' => 'specific_vehicle_type',
            ])

            {{-- Plate Number (hidden for floaters) --}}
            <div class="maint-field" id="addPlateNumberField" data-ocr-field="plate_number">
                <label class="maint-field__label">Plate Number <span class="text-red-500">*</span></label>
                <div class="maint-field__box"><input type="text" name="plate_number" id="addPlateNumberInput" value="{{ old('plate_number') }}"></div>
            </div>

            <div class="vehicle-managed-field-row">
                @include('vehicles._managed_option_field', [
                    'name' => 'classification_model',
                    'id' => 'addVehicleClassificationModelSelect',
                    'label' => 'Classification / Model',
                    'required' => true,
                    'category' => 'classification_model',
                    'options' => $vehicleFormOptions['classification_model'] ?? collect(),
                    'value' => old('classification_model'),
                    'placeholder' => 'Select a classification / model',
                    'inputPlaceholder' => 'Add a new classification / model',
            
                    'completenessKey' => 'classification_model',
                ])

                @include('vehicles._managed_option_field', [
                    'name' => 'assigned_to',
                    'id' => 'addVehicleAssignedToSelect',
                    'label' => 'Assigned To',
                    'required' => true,
                'category' => 'department_name',
                'options' => $vehicleFormOptions['assigned_to'] ?? collect(),
                'value' => old('assigned_to'),
                'placeholder' => 'Select a department / person',
                'inputPlaceholder' => 'Add a new assigned-to option',
        
                'completenessKey' => 'assigned_to',
            ])
            </div>


            {{-- Status + Remarks row --}}
            <div class="vd-type-row">
                <div class="maint-field">
                    <label class="maint-field__label">Status <span class="text-red-500">*</span></label>
                    <div class="maint-field__box maint-field__box--plain">
                        <select name="status" id="addVehicleStatusSelect" required>
                            <option value="serviceable" {{ old('status', 'serviceable') === 'serviceable' ? 'selected' : '' }}>Serviceable</option>
                            <option value="unserviceable" {{ old('status') === 'unserviceable' ? 'selected' : '' }}>Unserviceable</option>
                        </select>
                    </div>
                </div>
                @include('vehicles._managed_option_field', [
                    'name' => 'remarks',
                    'id' => 'addVehicleRemarksInput',
                    'label' => 'Remarks',
                    'required' => false,
                    'category' => 'remarks',
                    'options' => $vehicleFormOptions['remarks'] ?? collect(),
                    'value' => old('remarks'),
                    'placeholder' => 'Select a remark',
                    'inputPlaceholder' => 'Add a new remark',
                    'wrapperClass' => 'mb-0',
                ])
            </div>

            <div class="maint-field">
                <p class="text-sm font-medium text-gray-700 mb-2">Specification:</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="maint-field" data-ocr-field="engine_number" style="margin-bottom: 0;">
                        <label class="maint-field__label">Engine No. <span class="text-red-500">*</span></label>
                        <div class="maint-field__box"><input type="text" name="engine_number" id="addVehicleEngineNumberInput" value="{{ old('engine_number') }}" placeholder="e.g. 2NZ-0123456" required></div>
                    </div>
                    <div class="maint-field" data-ocr-field="chassis_number" style="margin-bottom: 0;">
                        <label class="maint-field__label" id="addVehicleChassisLabel">Chassis No. <span class="text-red-500">*</span></label>
                        <div class="maint-field__box"><input type="text" name="chassis_number" id="addVehicleChassisNumberInput" value="{{ old('chassis_number') }}" placeholder="e.g. MHF0123456789" required></div>
                    </div>
                    <div class="maint-field" style="margin-bottom: 0;">
                        <label class="maint-field__label">Color <span class="text-red-500">*</span></label>
                        <div class="maint-field__box"><input type="text" name="color" value="{{ old('color') }}" placeholder="Color" required></div>
                    </div>
                </div>
            </div>


            <div id="registrationInsuranceDates" class="maint-form-section">
                <p class="maint-form-section__title" id="registrationSectionTitle">LTO Registration (OR / CR)</p>
                <p class="maint-form-section__hint" id="registrationSectionHint">Required for non-floater vehicles. No payment here—record renewal fees under <strong>Registrations</strong> in the sidebar.</p>

                <div id="registrationLtoFields" class="space-y-4">
                    <div id="registrationNumberFields" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="maint-field" data-completeness-key="or_number" data-ocr-field="or_number" style="margin-bottom:0;">
                            <label class="maint-field__label">OR Number <span class="text-red-500">*</span></label>
                            <div class="maint-field__box"><input type="text" name="or_number" id="addVehicleOrNumberInput" value="{{ old('or_number') }}" placeholder="e.g. OR No. 123456789"></div>
                        </div>
                        <div class="maint-field" data-completeness-key="cr_number" data-ocr-field="cr_number" style="margin-bottom:0;">
                            <label class="maint-field__label">CR Number <span class="text-red-500">*</span></label>
                            <div class="maint-field__box"><input type="text" name="cr_number" id="addVehicleCrNumberInput" value="{{ old('cr_number') }}" placeholder="e.g. CR No. 987654321"></div>
                        </div>
                    </div>
                    <div id="registrationDateFields" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="maint-field" data-completeness-key="issue_date" data-ocr-field="registration_issue_date">
                            <label class="maint-field__label">Issue Date <span class="text-red-500">*</span></label>
                            <div class="maint-field__box"><input type="date" name="registration_issue_date" id="addVehicleRegistrationIssueDateInput" value="{{ old('registration_issue_date') }}"></div>
                        </div>
                        <div class="maint-field" data-completeness-key="expiry_date">
                            <label class="maint-field__label">Due Date <span class="text-red-500">*</span></label>
                            <div class="maint-field__box"><input type="date" name="registration_expiry_date" value="{{ old('registration_expiry_date') }}"></div>
                        </div>
                    </div>
                </div>

                <div id="insuranceFields" class="maint-form-section mt-4 pt-4 border-t border-gray-200">
                    <p class="maint-form-section__title">Insurance</p>
                    <p class="maint-form-section__hint" id="insuranceSectionHint">You may add insurance later, but the vehicle stays incomplete until policy details and the document are recorded. Record premiums under <strong>Insurance</strong> in the sidebar.</p>
                    <div class="maint-field-row-2 mb-4">
                        <div class="maint-field" data-ocr-field="insurance_provider">
                            <label class="maint-field__label">Provider</label>
                            <div class="maint-field__box"><input type="text" name="insurance_provider" value="{{ old('insurance_provider') }}" placeholder="Insurance company"></div>
                        </div>
                        <div class="maint-field" data-ocr-field="insurance_policy_number">
                            <label class="maint-field__label">Policy Number</label>
                            <div class="maint-field__box"><input type="text" name="insurance_policy_number" value="{{ old('insurance_policy_number') }}" placeholder="Policy no."></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="maint-field" data-ocr-field="insurance_issue_date">
                            <label class="maint-field__label">Issue Date</label>
                            <div class="maint-field__box"><input type="date" name="insurance_issue_date" value="{{ old('insurance_issue_date') }}"></div>
                        </div>
                        <div class="maint-field" data-ocr-field="insurance_expiry_date">
                            <label class="maint-field__label">Due Date</label>
                            <div class="maint-field__box"><input type="date" name="insurance_expiry_date" value="{{ old('insurance_expiry_date') }}"></div>
                        </div>
                    </div>
                </div>
            </div>

            @if($errors->any())
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-700">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            </div>
            <div class="maint-modal__footer">
                <button type="button" id="cancelAddVehicleModal" class="maint-btn-cancel">Cancel</button>
                <button type="submit" class="maint-btn-confirm" id="saveAddVehicleBtn">Save</button>
            </div>
        </form>
    </div>
</div>

{{-- Document camera capture --}}
<div id="documentCameraModal" class="maint-modal document-camera-modal hidden" role="dialog" aria-modal="true" aria-labelledby="documentCameraTitle">
    <div class="maint-modal__backdrop" id="documentCameraBackdrop"></div>
    <div class="maint-modal__panel document-camera-modal__panel">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div class="maint-modal__header-main">
                    <h3 id="documentCameraTitle" class="maint-modal__title">Take Photo</h3>
                    <p class="maint-modal__subtitle">Allow camera access, then capture the document.</p>
                </div>
                <button type="button" id="documentCameraClose" class="maint-modal__close" aria-label="Close camera">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <div class="maint-modal__body">
            <div class="document-camera-modal__video-wrap">
                <video id="documentCameraVideo" class="document-camera-modal__video" autoplay playsinline muted></video>
            </div>
            <p id="documentCameraError" class="document-camera-modal__error hidden"></p>
        </div>
        <div class="maint-modal__footer">
            <button type="button" id="documentCameraCancel" class="maint-btn-cancel">Cancel</button>
            <button type="button" id="documentCameraCapture" class="maint-btn-confirm">Capture Photo</button>
        </div>
    </div>
</div>

@include('vehicles._status_modal')
@include('vehicles._qr_preview')
@include('vehicles._upload_preview')
@include('vehicles._upload_preview')
@endsection

@section('scripts')
<script>
    (function () {
        const modal = document.getElementById('addVehicleModal');
        const openBtn = document.getElementById('openAddVehicleModal');
        const closeBtn = document.getElementById('closeAddVehicleModal');
        const cancelBtn = document.getElementById('cancelAddVehicleModal');
        const backdrop = document.getElementById('addVehicleBackdrop');
        let confirmationPending = false;

        async function requestCloseModal() {
            if (confirmationPending || document.getElementById('saveAddVehicleBtn')?.disabled) return;

            confirmationPending = true;
            try {
                const confirmed = await window.AppDialog.confirm({
                    title: 'Discard this vehicle?',
                    message: 'The information and documents entered for this vehicle will be discarded.',
                    confirmText: 'Discard',
                    cancelText: 'Keep editing',
                    variant: 'warning',
                });
                if (!confirmed) return;

                resetAddVehicleForm();
                closeModal();
            } finally {
                confirmationPending = false;
            }
        }

        function openModal() {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            if (typeof renderCompletenessPanel === 'function') {
                renderCompletenessPanel();
            }
        }

        function closeModal() {
            closeCameraModal();
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        const form = document.getElementById('addVehicleForm');
        const feedbackContainer = document.createElement('div');
        feedbackContainer.id = 'addVehicleFormFeedback';
        feedbackContainer.className = 'hidden mb-4 rounded-md border px-3 py-2 text-sm';
        const modalBody = form ? form.querySelector('.maint-modal__body') : null;
        if (modalBody && modalBody.firstElementChild) {
            modalBody.insertBefore(feedbackContainer, modalBody.firstElementChild);
        } else if (modalBody) {
            modalBody.appendChild(feedbackContainer);
        } else if (form && form.firstElementChild) {
            form.insertBefore(feedbackContainer, form.firstElementChild);
        } else if (form) {
            form.appendChild(feedbackContainer);
        }

        const vehicleTypeSelect = document.getElementById('addVehicleTypeSelect');
        const fileNoInput = document.getElementById('addVehicleFileNoInput');
        const fileNoHint = document.getElementById('addVehicleFileNoHint');
        const fileNoSuggestionUrl = @json(route('vehicles.file-no-suggestion'));
        let fileNoSuggestionRequest = 0;
        let fileNoTouched = false;

        async function loadFileNoSuggestion() {
            const requestNumber = ++fileNoSuggestionRequest;
            fileNoTouched = false;
            fileNoHint.textContent = 'Checking the latest File No....';

            try {
                const response = await fetch(fileNoSuggestionUrl, {
                    headers: { 'Accept': 'application/json' },
                    credentials: 'same-origin',
                    cache: 'no-store',
                });
                if (!response.ok) throw new Error('Unable to get the next File No.');
                const data = await response.json();
                if (requestNumber !== fileNoSuggestionRequest || modal.classList.contains('hidden')) return;

                if (!data.last_file_no) {
                    fileNoHint.textContent = '';
                } else if (!data.suggested_file_no) {
                    fileNoHint.textContent = `Last entry (${data.last_file_no}) has no ending number. Enter a File No.`;
                } else if (!fileNoTouched && !fileNoInput.value) {
                    fileNoInput.value = data.suggested_file_no;
                    fileNoHint.textContent = `Auto-filled from the last entry (${data.last_file_no}). You can change it.`;
                    renderCompletenessPanel();
                } else {
                    fileNoHint.textContent = `Last entry (${data.last_file_no}); next available is ${data.suggested_file_no}. You can change it.`;
                }
            } catch (error) {
                if (requestNumber === fileNoSuggestionRequest) {
                    fileNoHint.textContent = 'Could not load the next File No. You can enter one manually.';
                }
            }
        }

        fileNoInput?.addEventListener('input', () => { fileNoTouched = true; });
        const plateNumberField  = document.getElementById('addPlateNumberField');
        const plateNumberInput  = document.getElementById('addPlateNumberInput');
        const completenessBarEl = document.getElementById('addVehicleCompletenessBar');
        const hasValidationErrors = @json($errors->any());

        const registrationLtoFields   = document.getElementById('registrationLtoFields');
        const registrationSectionHint = document.getElementById('registrationSectionHint');
        const documentsSectionHint    = document.getElementById('documentsSectionHint');
        const orDocumentField         = document.getElementById('orDocumentField');
        const crDocumentField         = document.getElementById('crDocumentField');

        const completenessChecks = {
            vehicle_type: { label: 'Vehicle category', group: 'Vehicle profile' },
            file_no: { label: 'File number', group: 'Vehicle profile' },
            specific_vehicle_type: { label: 'Specific vehicle type', group: 'Vehicle profile' },
            plate_number: { label: 'Plate number', group: 'Vehicle profile' },
            classification_model: { label: 'Classification / model', group: 'Vehicle profile' },
            assigned_to: { label: 'Assigned to', group: 'Vehicle profile' },
            status: { label: 'Status', group: 'Vehicle profile' },
            engine_number: { label: 'Engine number', group: 'Specifications' },
            chassis_number: { label: 'Chassis / serial number', group: 'Specifications' },
            color: { label: 'Color', group: 'Specifications' },
            vehicle_image: { label: 'Vehicle photo', group: 'Documents' },
            or_number: { label: 'OR number', group: 'LTO registration' },
            cr_number: { label: 'CR number', group: 'LTO registration' },
            issue_date: { label: 'Issue date', group: 'LTO registration' },
            expiry_date: { label: 'Due date', group: 'LTO registration' },
            or_document: { label: 'Official Receipt (OR) upload', group: 'Documents' },
            cr_document: { label: 'Certificate of Registration (CR) upload', group: 'Documents' },
            insurance_provider: { label: 'Insurance provider', group: 'Insurance' },
            insurance_policy_number: { label: 'Policy number', group: 'Insurance' },
            insurance_issue_date: { label: 'Insurance issue date', group: 'Insurance' },
            insurance_expiry_date: { label: 'Insurance expiry date', group: 'Insurance' },
            insurance_document: { label: 'Insurance document upload', group: 'Documents' },
        };
        const floaterExcludedKeys = [
            'plate_number',
            'or_number',
            'cr_number',
            'issue_date',
            'expiry_date',
            'or_document',
            'cr_document',
        ];
        const invalidRegistrationTokens = ['PENDING', 'N/A', 'NA', 'TBD'];
        const trackedFileFields = ['vehicle_image', 'or_document', 'cr_document', 'insurance_document'];
        const fileSelectionState = { vehicle_image: false, or_document: false, cr_document: false, insurance_document: false };
        const previewUrls = {};
        const OCR_ENDPOINT = @json(route('vehicles.ocr.extract'));
        const OCR_FIELD_TARGETS = {
            or_document: ['or_number'],
            cr_document: ['cr_number', 'registration_issue_date', 'engine_number', 'chassis_number', 'plate_number'],
            insurance_document: ['insurance_provider', 'insurance_policy_number', 'insurance_issue_date', 'insurance_expiry_date'],
        };

        const cameraModal = document.getElementById('documentCameraModal');
        const cameraVideo = document.getElementById('documentCameraVideo');
        const cameraTitle = document.getElementById('documentCameraTitle');
        const cameraError = document.getElementById('documentCameraError');
        const cameraCaptureBtn = document.getElementById('documentCameraCapture');
        const cameraCancelBtn = document.getElementById('documentCameraCancel');
        const cameraCloseBtn = document.getElementById('documentCameraClose');
        const cameraBackdrop = document.getElementById('documentCameraBackdrop');
        let cameraStream = null;
        let cameraTargetName = null;

        function getFileInput(name) {
            return form?.querySelector(`input[type="file"][name="${name}"]`);
        }

        function setOcrStatus(name, message, type) {
            const el = form?.querySelector(`[data-ocr-status-for="${name}"]`);
            if (!el) return;

            el.textContent = message || '';
            el.classList.remove('hidden', 'maint-file-zone__ocr-status--error', 'maint-file-zone__ocr-status--success');

            if (!message) {
                el.classList.add('hidden');
                return;
            }

            if (type) {
                el.classList.add(`maint-file-zone__ocr-status--${type}`);
            }
        }

        function clearOcrHighlightsForDocument(documentName) {
            (OCR_FIELD_TARGETS[documentName] || []).forEach(fieldName => {
                form?.querySelector(`[data-ocr-field="${fieldName}"]`)?.classList.remove('ocr-field--filled', 'ocr-field--missing');
            });
            setOcrStatus(documentName, '', null);
        }

        function clearAllOcrHighlights() {
            form?.querySelectorAll('[data-ocr-field]').forEach(el => {
                el.classList.remove('ocr-field--filled', 'ocr-field--missing');
            });
            form?.querySelectorAll('[data-ocr-status-for]').forEach(el => {
                el.textContent = '';
                el.classList.add('hidden');
                el.classList.remove('maint-file-zone__ocr-status--error', 'maint-file-zone__ocr-status--success');
            });
        }

        function applyOcrHighlights(filled, missing, documentType) {
            (OCR_FIELD_TARGETS[documentType] || []).forEach(fieldName => {
                form?.querySelector(`[data-ocr-field="${fieldName}"]`)?.classList.remove('ocr-field--filled', 'ocr-field--missing');
            });

            filled.forEach(fieldName => {
                form?.querySelector(`[data-ocr-field="${fieldName}"]`)?.classList.add('ocr-field--filled');
            });

            missing.forEach(fieldName => {
                form?.querySelector(`[data-ocr-field="${fieldName}"]`)?.classList.add('ocr-field--missing');
            });
        }

        function applyOcrFields(fields) {
            Object.entries(fields || {}).forEach(([fieldName, value]) => {
                if (!value) return;

                if (fieldName === 'mv_file_number' || fieldName === 'conduction_sticker') {
                    const plateInput = form?.querySelector('[name="plate_number"]');
                    const vehicleType = form?.querySelector('[name="vehicle_type"]')?.value;
                    
                    if (plateInput && !plateInput.value) {
                        if (fieldName === 'mv_file_number' && vehicleType === 'motorcycle') {
                            plateInput.value = value;
                        } else if (fieldName === 'conduction_sticker' && vehicleType === 'four_wheels') {
                            plateInput.value = value;
                        }
                        
                        if (plateInput.value === value) {
                            plateInput.dispatchEvent(new Event('input', { bubbles: true }));
                            plateInput.dispatchEvent(new Event('change', { bubbles: true }));
                            const container = plateInput.closest('.maint-field');
                            if (container) container.classList.add('ocr-field--filled');
                        }
                    }
                    return; // Do not try to fill a hidden input for these fields
                }

                const input = form?.querySelector(`[name="${fieldName}"]`);
                if (!input) return;

                input.value = value;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                input.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }

        async function runOcrForDocument(name) {
            if (isFloaterType() && name !== 'insurance_document') return;
            if (!OCR_FIELD_TARGETS[name]) return;

            const input = getFileInput(name);
            const file = input?.files?.[0];
            if (!file) return;

            const token = form?.querySelector('input[name="_token"]')?.value;
            if (!token) return;

            setOcrStatus(name, 'Reading document with Gemini...', null);

            const body = new FormData();
            body.append('_token', token);
            body.append('document_type', name);
            body.append('file', file);

            try {
                const response = await fetch(OCR_ENDPOINT, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body,
                });

                const data = await response.json();
                if (!response.ok || !data.success) {
                    throw new Error(data.message || 'OCR could not read this document.');
                }

                applyOcrFields(data.fields || {});

                // Dynamically evaluate plate_number status based on vehicle category
                if (name === 'cr_document') {
                    const vehicleType = form?.querySelector('[name="vehicle_type"]')?.value;
                    let plateFilled = false;
                    
                    if (vehicleType === 'motorcycle' && data.fields?.mv_file_number) {
                        plateFilled = true;
                    } else if (vehicleType === 'four_wheels' && data.fields?.conduction_sticker) {
                        plateFilled = true;
                    }

                    if (plateFilled) {
                        if (!data.filled) data.filled = [];
                        data.filled.push('plate_number');
                    } else {
                        if (!data.missing) data.missing = [];
                        data.missing.push('plate_number');
                    }
                }

                applyOcrHighlights(data.filled || [], data.missing || [], name);
                renderCompletenessPanel();

                const filledCount = (data.filled || []).length;
                const totalCount = filledCount + (data.missing || []).length;
                setOcrStatus(name, `OCR completed: ${filledCount}/${totalCount} fields auto-filled.`, 'success');
            } catch (error) {
                applyOcrHighlights([], OCR_FIELD_TARGETS[name], name);
                setOcrStatus(name, error.message || 'OCR failed. Please enter details manually.', 'error');
            }
        }

        function revokePreviewUrl(name) {
            if (previewUrls[name]) {
                URL.revokeObjectURL(previewUrls[name]);
                delete previewUrls[name];
            }
        }

        function setFileOnInput(input, file) {
            if (!input || !file) return;
            const transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;
        }

        function updateFileUI(name) {
            const input = getFileInput(name);
            const hint = form?.querySelector(`[data-file-hint-for="${name}"]`);
            const replaceHint = form?.querySelector(`[data-file-replace-hint-for="${name}"]`);
            const preview = form?.querySelector(`[data-file-preview-for="${name}"]`);
            const previewImg = form?.querySelector(`[data-file-preview-img="${name}"]`);
            const previewFile = form?.querySelector(`[data-file-preview-file="${name}"]`);
            const previewFilename = form?.querySelector(`[data-file-preview-filename="${name}"]`);
            const hasFile = Boolean(input?.files?.length);
            const file = hasFile ? input.files[0] : null;

            if (name in fileSelectionState) {
                fileSelectionState[name] = hasFile;
            }

            revokePreviewUrl(name);

            if (hint) {
                hint.textContent = hasFile ? file.name : 'No file chosen';
                hint.classList.toggle('maint-file-zone__name--selected', hasFile);
                hint.classList.toggle('hidden', hasFile);
            }

            if (replaceHint) {
                replaceHint.classList.toggle('hidden', !hasFile);
            }

            if (preview) {
                preview.classList.toggle('hidden', !hasFile);
            }

            if (previewImg) {
                previewImg.classList.add('hidden');
                previewImg.removeAttribute('src');
            }
            if (previewFile) {
                previewFile.classList.add('hidden');
            }

            if (hasFile && file) {
                const isImage = file.type.startsWith('image/');
                if (isImage && previewImg) {
                    previewUrls[name] = URL.createObjectURL(file);
                    previewImg.src = previewUrls[name];
                    previewImg.classList.remove('hidden');
                } else if (previewFile) {
                    if (previewFilename) {
                        previewFilename.textContent = file.name;
                    }
                    previewFile.classList.remove('hidden');
                }
            }

            input?.closest('[data-completeness-key]')?.classList.toggle('maint-field--invalid', !hasFile && input?.required);
        }

        function syncFileSelectionState(name) {
            updateFileUI(name);
            return fileSelectionState[name] === true;
        }

        function resetFileInputs() {
            trackedFileFields.forEach(name => {
                fileSelectionState[name] = false;
                revokePreviewUrl(name);
            });
            form?.querySelectorAll('input[type="file"]').forEach(input => {
                input.value = '';
            });
            trackedFileFields.forEach(name => updateFileUI(name));
        }

        function fileFieldComplete(name) {
            syncFileSelectionState(name);
            return fileSelectionState[name] === true;
        }

        function isFloaterType() {
            return vehicleTypeSelect?.value === 'floater';
        }

        function isValidRegistrationText(value) {
            const trimmed = String(value || '').trim();
            if (!trimmed) return false;
            return !invalidRegistrationTokens.includes(trimmed.toUpperCase());
        }

        function readFormStatus() {
            if (!form) return {};
            const getValue = name => form.querySelector(`[name="${name}"]`)?.value ?? '';
            const isFloater = isFloaterType();
            
            const status = {
                vehicle_type: Boolean(String(getValue('vehicle_type')).trim()),
                file_no: Boolean(String(getValue('file_no')).trim()),
                plate_number: Boolean(String(getValue('plate_number')).trim()) || isFloater,
                status: Boolean(String(getValue('status')).trim()),
                specific_vehicle_type: Boolean(String(getValue('specific_vehicle_type')).trim()),
                classification_model: Boolean(String(getValue('classification_model')).trim()),
                assigned_to: Boolean(String(getValue('assigned_to')).trim()),
                engine_number: Boolean(String(getValue('engine_number')).trim()),
                chassis_number: Boolean(String(getValue('chassis_number')).trim()),
                color: Boolean(String(getValue('color')).trim()),
                vehicle_image: fileFieldComplete('vehicle_image'),
                or_number: isFloater ? true : isValidRegistrationText(getValue('or_number')),
                cr_number: isFloater ? true : isValidRegistrationText(getValue('cr_number')),
                issue_date: isFloater ? true : Boolean(String(getValue('registration_issue_date')).trim()),
                expiry_date: isFloater ? true : Boolean(String(getValue('registration_expiry_date')).trim()),
                registration_issue_date: isFloater ? true : Boolean(String(getValue('registration_issue_date')).trim()),
                registration_expiry_date: isFloater ? true : Boolean(String(getValue('registration_expiry_date')).trim()),
                or_document: isFloater ? true : fileFieldComplete('or_document'),
                cr_document: isFloater ? true : fileFieldComplete('cr_document'),
                insurance_provider: Boolean(String(getValue('insurance_provider')).trim()),
                insurance_policy_number: Boolean(String(getValue('insurance_policy_number')).trim()),
                insurance_issue_date: Boolean(String(getValue('insurance_issue_date')).trim()),
                insurance_expiry_date: Boolean(String(getValue('insurance_expiry_date')).trim()),
                insurance_document: fileFieldComplete('insurance_document'),
            };

            return status;
        }

        function buildCompletenessResult(status, isFloater) {
            const missing = [];
            let applicable = 0, complete = 0;
            Object.keys(completenessChecks).forEach(key => {
                if (isFloater && floaterExcludedKeys.includes(key)) return;
                applicable++;
                if (status[key]) complete++;
                else missing.push({ key, label: completenessChecks[key].label, group: completenessChecks[key].group });
            });
            const percent = applicable > 0 ? Math.round((complete / applicable) * 100) : 100;
            return { percent, is_complete: missing.length === 0, missing };
        }

        function getCompletenessBarClass(percent, isComplete) {
            if (isComplete) return 'reg-complete__bar--success';
            if (percent >= 50) return 'reg-complete__bar--warn';
            return 'reg-complete__bar--danger';
        }

        function renderCompletenessPanel() {
            const isFloater = isFloaterType();
            const status = readFormStatus();
            const data = buildCompletenessResult(status, isFloater);
            const barClass = getCompletenessBarClass(data.percent, data.is_complete);
            if (completenessBarEl) {
                completenessBarEl.style.width = `${data.percent}%`;
                completenessBarEl.className = `reg-complete__bar ${barClass}`;
            }

            // Apply label and asterisk color effect to ALL fields in the form
            const allFields = Array.from(form?.querySelectorAll('.maint-field') || []);
            allFields.forEach(wrapper => {
                const label = wrapper.querySelector('.maint-field__label');
                const star = wrapper.querySelector('.text-red-500, .text-gray-900');
                const hasAsterisk = star !== null && star.textContent.trim() === '*';
                
                const input = wrapper.querySelector('input, select, textarea');
                let isFilled = false;
                
                if (input) {
                    if (input.type === 'file') {
                        isFilled = input.files && input.files.length > 0;
                    } else {
                        isFilled = Boolean(String(input.value).trim());
                    }
                }
                
                if (!isFilled) {
                    // Empty state: red label and asterisk
                    if (label) label.style.color = '#b91c1c';
                    if (hasAsterisk) {
                        star.classList.remove('text-gray-900');
                        star.classList.add('text-red-500');
                    }
                } else {
                    // Filled state: black label and asterisk
                    if (label) label.style.color = '';
                    if (hasAsterisk) {
                        star.classList.remove('text-red-500');
                        star.classList.add('text-gray-900');
                    }
                }
            });
        }

        function clearFileField(name) {
            fileSelectionState[name] = false;
            const input = getFileInput(name);
            if (input) {
                input.value = '';
            }
            if (OCR_FIELD_TARGETS[name]) {
                clearOcrHighlightsForDocument(name);
            }
            updateFileUI(name);
        }

        function triggerFileUpload(name) {
            const input = getFileInput(name);
            if (!input) return;

            const btn = form?.querySelector(`[data-file-action="upload"][data-file-target="${name}"]`);
            const accept = btn?.dataset.fileAccept || input.dataset.defaultAccept || input.accept;

            input.removeAttribute('capture');
            input.accept = accept;
            input.click();
        }

        function triggerCameraFallback(name) {
            const input = getFileInput(name);
            if (!input) return;

            input.setAttribute('capture', 'environment');
            input.accept = 'image/jpeg,image/png,image/gif,image/webp,.jpg,.jpeg,.png,.gif,.webp';
            input.click();
        }

        function stopCameraStream() {
            if (cameraStream) {
                cameraStream.getTracks().forEach(track => track.stop());
                cameraStream = null;
            }
            if (cameraVideo) {
                cameraVideo.srcObject = null;
            }
        }

        function closeCameraModal() {
            stopCameraStream();
            cameraTargetName = null;
            if (cameraError) {
                cameraError.textContent = '';
                cameraError.classList.add('hidden');
            }
            if (cameraModal) {
                cameraModal.classList.add('hidden');
            }
        }

        async function openCameraCapture(name, label) {
            cameraTargetName = name;
            if (cameraTitle) {
                cameraTitle.textContent = label ? `Take Photo — ${label}` : 'Take Photo';
            }
            if (cameraError) {
                cameraError.textContent = '';
                cameraError.classList.add('hidden');
            }
            if (cameraModal) {
                cameraModal.classList.remove('hidden');
            }

            if (!navigator.mediaDevices?.getUserMedia) {
                closeCameraModal();
                triggerCameraFallback(name);
                return;
            }

            stopCameraStream();

            try {
                cameraStream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: { ideal: 'environment' },
                        width: { ideal: 1920 },
                        height: { ideal: 1080 },
                    },
                    audio: false,
                });
                if (cameraVideo) {
                    cameraVideo.srcObject = cameraStream;
                    await cameraVideo.play();
                }
            } catch (err) {
                closeCameraModal();
                triggerCameraFallback(name);
            }
        }

        function captureCameraPhoto() {
            if (!cameraTargetName || !cameraVideo) return;

            const width = cameraVideo.videoWidth;
            const height = cameraVideo.videoHeight;
            if (!width || !height) return;

            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            const context = canvas.getContext('2d');
            if (!context) return;

            context.drawImage(cameraVideo, 0, 0, width, height);
            canvas.toBlob(function (blob) {
                if (!blob) return;

                const input = getFileInput(cameraTargetName);
                const fileName = `${cameraTargetName}-${Date.now()}.jpg`;
                const file = new File([blob], fileName, { type: 'image/jpeg', lastModified: Date.now() });

                if (input) {
                    setFileOnInput(input, file);
                    updateFileUI(cameraTargetName);
                    input.closest('[data-completeness-key]')?.classList.remove('maint-field--invalid');
                    renderCompletenessPanel();
                    if (OCR_FIELD_TARGETS[cameraTargetName]) {
                        runOcrForDocument(cameraTargetName);
                    }
                }

                closeCameraModal();
            }, 'image/jpeg', 0.92);
        }

        function isCameraModalOpen() {
            return cameraModal && !cameraModal.classList.contains('hidden');
        }

        function toggleRegistrationFields() {
            const isFloater = isFloaterType();

            // Plate number visibility
            if (plateNumberField) {
                plateNumberField.classList.toggle('hidden', isFloater);
            }
            if (plateNumberInput) {
                plateNumberInput.required = !isFloater;
                if (isFloater) plateNumberInput.value = '';
            }

            // Registration fields
            if (registrationLtoFields) {
                registrationLtoFields.classList.toggle('hidden', isFloater);
                registrationLtoFields.querySelectorAll('input:not([type="file"])').forEach(input => {
                    input.disabled = isFloater;
                    if (isFloater) input.value = '';
                });
            }

            // OR/CR document fields
            if (orDocumentField) orDocumentField.classList.toggle('hidden', isFloater);
            if (crDocumentField) crDocumentField.classList.toggle('hidden', isFloater);

            if (isFloater) {
                clearFileField('or_document');
                clearFileField('cr_document');
            }

            const registrationSectionTitle = document.getElementById('registrationSectionTitle');
            if (registrationSectionTitle) {
                registrationSectionTitle.classList.toggle('hidden', isFloater);
            }

            if (registrationSectionHint) {
                registrationSectionHint.classList.toggle('hidden', isFloater);
            }
            if (documentsSectionHint) {
                documentsSectionHint.textContent = isFloater
                    ? 'Floaters do not need LTO registration. Insurance may be added later; missing insurance keeps the record marked incomplete.'
                    : 'Vehicle photo, OR, and CR are required for non-floater vehicles. Insurance may be added later; missing insurance keeps the record marked incomplete. Uploads can auto-fill matching fields using OCR.';
            }

            const chassisLabel = document.getElementById('addVehicleChassisLabel');
            const chassisInput = document.getElementById('addVehicleChassisNumberInput');
            if (chassisLabel && chassisInput) {
                const requiredMark = document.createElement('span');
                requiredMark.className = 'text-red-500';
                requiredMark.textContent = '*';
                chassisLabel.replaceChildren(document.createTextNode(`${isFloater ? 'Serial No.' : 'Chassis No.'} `), requiredMark);
                chassisInput.placeholder = isFloater ? 'e.g. SN-123456' : 'e.g. MHF0123456789';
            }

            renderCompletenessPanel();
        }

        function resetAddVehicleForm() {
            clearRequiredFieldErrors();
            if (!form) return;
            closeCameraModal();
            form.reset();
            resetFileInputs();
            clearAllOcrHighlights();
            form.querySelectorAll('.maint-field--invalid').forEach(el => el.classList.remove('maint-field--invalid'));
            clearDuplicateErrors();
            if (vehicleTypeSelect) vehicleTypeSelect.value = 'motorcycle';
            toggleRegistrationFields();
        }

        function setFormFeedback(message, type = 'success', scroll = true) {
            if (!feedbackContainer) return;
            feedbackContainer.className = 'mb-4 whitespace-pre-line rounded-md border px-3 py-2 text-sm';

            if (type === 'success') {
                feedbackContainer.classList.add('border-green-200', 'bg-green-50', 'text-green-700');
            } else if (type === 'error') {
                feedbackContainer.classList.add('border-red-200', 'bg-red-50', 'text-red-700');
            } else {
                feedbackContainer.classList.add('border-blue-200', 'bg-blue-50', 'text-blue-700');
            }

            feedbackContainer.textContent = message;
            feedbackContainer.classList.remove('hidden');
            if (scroll) feedbackContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        const uniqueIdentifierFields = new Set([
            'file_no', 'plate_number', 'engine_number', 'chassis_number',
            'or_number', 'cr_number', 'insurance_policy_number',
        ]);

        function clearDuplicateError(input) {
            if (!input || !uniqueIdentifierFields.has(input.name)) return;
            const field = input.closest('.maint-field');
            field?.classList.remove('vehicle-field--duplicate');
            field?.querySelector('.vehicle-field__error')?.remove();
            input.removeAttribute('aria-invalid');
            input.removeAttribute('aria-describedby');
        }

        function clearDuplicateErrors() {
            uniqueIdentifierFields.forEach(name => clearDuplicateError(Array.from(form.elements).find(input => input.name === name)));
        }

        function showIdentifierErrors(errors) {
            clearDuplicateErrors();
            let firstInvalid = null;
            uniqueIdentifierFields.forEach(name => {
                const message = errors[name]?.[0];
                const input = Array.from(form.elements).find(field => field.name === name);
                const field = input?.closest('.maint-field');
                if (!message || !field) return;

                field.classList.add('vehicle-field--duplicate');
                const error = document.createElement('p');
                error.className = 'vehicle-field__error';
                error.id = `add-vehicle-${name}-error`;
                error.textContent = message;
                field.appendChild(error);
                input.setAttribute('aria-invalid', 'true');
                input.setAttribute('aria-describedby', error.id);
                firstInvalid ??= input;
            });
            if (firstInvalid) {
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstInvalid.focus({ preventScroll: true });
            }
            return Boolean(firstInvalid);
        }

        function clearFormFeedback() {
            if (!feedbackContainer) return;
            feedbackContainer.replaceChildren();
            feedbackContainer.className = 'hidden mb-4 rounded-md border px-3 py-2 text-sm';
        }

        function clearRequiredFieldErrors(field = form) {
            field.querySelectorAll('.vehicle-required-error').forEach(error => {
                error.closest('.maint-field')?.classList.remove('maint-field--invalid');
                const control = field.querySelector(`[aria-describedby="${error.id}"]`);
                control?.setCustomValidity?.('');
                control?.removeAttribute('aria-invalid');
                control?.removeAttribute('aria-describedby');
                error.remove();
            });
            if (field !== form) field.classList.remove('maint-field--invalid');
        }

        function validateRequiredFields() {
            clearRequiredFieldErrors();
            const requiredNames = new Set([
                'specific_vehicle_type', 'classification_model', 'assigned_to', 'vehicle_image',
                ...(!isFloaterType() ? ['or_document', 'cr_document', 'or_number', 'cr_number',
                    'registration_issue_date', 'registration_expiry_date'] : []),
            ]);
            // Form controls follow the visible form order, including the stored
            // values behind custom dropdowns and the hidden upload controls.
            const invalid = Array.from(form.elements).find(control => {
                if (!control.name || control.disabled) return false;
                const required = control.required || requiredNames.has(control.name);
                const missing = required && (control.type === 'file'
                    ? !fileFieldComplete(control.name)
                    : !String(control.value || '').trim());
                return missing || (control.willValidate && !control.validity.valid);
            });
            if (!invalid) return true;

            const field = invalid.closest('.maint-field');
            const target = invalid.type === 'hidden'
                ? field?.querySelector('.vehicle-option-manager__toggle-value')
                : invalid.type === 'file'
                    ? field?.querySelector('label[for]')
                    : invalid;
            const label = field?.querySelector('.maint-field__label')?.textContent.replace(/\*/g, '').trim() || 'this field';
            const error = document.createElement('p');
            error.id = `add-vehicle-required-${invalid.name}`;
            error.className = 'vehicle-field__error vehicle-required-error';
            const canShowBubble = invalid.type !== 'file'
                && typeof target?.setCustomValidity === 'function'
                && typeof target?.reportValidity === 'function'
                && target.willValidate !== false;
            // Keep the description for accessibility and cleanup without
            // displaying the same warning behind the browser's bubble.
            error.hidden = canShowBubble;
            if (!canShowBubble) error.setAttribute('role', 'alert');
            const missingValue = invalid.type === 'file' ? !fileFieldComplete(invalid.name) : !String(invalid.value || '').trim();
            error.textContent = !missingValue && invalid.validationMessage
                ? invalid.validationMessage
                : invalid.type === 'file'
                    ? `Please upload ${label} using Take Photo or Upload File.`
                    : invalid.type === 'hidden'
                        ? `Please select ${label} from the list.`
                        : `Please fill out this field: ${label}.`;
            field?.classList.add('maint-field--invalid');
            field?.appendChild(error);
            target?.setAttribute('aria-invalid', 'true');
            target?.setAttribute('aria-describedby', error.id);
            // Scroll immediately before focusing, so the warning belongs to the
            // earliest missing field rather than the currently visible section.
            (field || invalid).scrollIntoView({ behavior: 'instant', block: 'center' });
            target?.focus({ preventScroll: true });
            if (canShowBubble) {
                target.setCustomValidity(error.textContent);
                target.reportValidity();
            }
            return false;
        }

        document.addEventListener('keydown', function (e) {
            if (e.key !== 'Escape') return;
            if (document.getElementById('vehicleUploadPreview')?.open) return;
            if (isCameraModalOpen()) {
                closeCameraModal();
                return;
            }
            if (modal && !modal.classList.contains('hidden')) requestCloseModal();
        });

        if (vehicleTypeSelect) {
            vehicleTypeSelect.addEventListener('change', toggleRegistrationFields);
            toggleRegistrationFields();
        }

        if (form) {
            // Handle validation ourselves so native validation cannot skip the
            // required values held by custom dropdowns and upload widgets.
            form.noValidate = true;
            ['input', 'change'].forEach(eventName => form.addEventListener(eventName, event => {
                const field = event.target.closest('.maint-field');
                if (field) clearRequiredFieldErrors(field);
            }));
            form.addEventListener('click', function (e) {
                const pickBtn = e.target.closest('[data-file-action]');
                if (!pickBtn || !form.contains(pickBtn)) return;
                e.preventDefault();

                const action = pickBtn.dataset.fileAction;
                const name = pickBtn.dataset.fileTarget;

                if (action === 'remove') {
                    clearFileField(name);
                    renderCompletenessPanel();
                    return;
                }

                if (action === 'camera') {
                    openCameraCapture(name, pickBtn.dataset.fileLabel || '');
                    return;
                }

                if (action === 'upload') {
                    triggerFileUpload(name);
                }
            });

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                if (!validateRequiredFields()) return;

                const submitBtn = document.getElementById('saveAddVehicleBtn');
                if (confirmationPending || submitBtn?.disabled) return;

                confirmationPending = true;
                let confirmed;
                try {
                    confirmed = await window.AppDialog.confirm({
                        title: 'Save this vehicle?',
                        message: 'Please confirm that the vehicle details and uploaded documents are ready to save.',
                        confirmText: 'Save vehicle',
                        cancelText: 'Keep editing',
                        variant: 'info',
                    });
                } finally {
                    confirmationPending = false;
                }
                if (!confirmed) return;

                if (submitBtn) {
                    if (submitBtn.disabled) {
                        return;
                    }
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = 'Saving...';
                    submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
                }
                trackedFileFields.forEach(name => syncFileSelectionState(name));
                clearDuplicateErrors();
                clearFormFeedback();
                setFormFeedback('Saving vehicle...', 'info');

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    const data = await response.json().catch(() => ({}));

                    if (!response.ok || !data.success) {
                        const errors = data.errors || {};
                        const message = Object.values(errors).flat().filter(Boolean).join('\n');
                        const hasIdentifierErrors = showIdentifierErrors(errors);
                        setFormFeedback(message || data.message || 'Unable to save the vehicle. Please try again.', 'error', !hasIdentifierErrors);
                        // Re-enable submit button on error
                        if (submitBtn) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = 'Save';
                            submitBtn.classList.remove('opacity-75', 'cursor-not-allowed');
                        }
                        return;
                    }

                    setFormFeedback((data.message || 'Vehicle added successfully.') + ' Reloading...', 'success');
                    // Reload the page to show the new vehicle with its QR code
                    setTimeout(() => { window.location.reload(); }, 1200);
                } catch (error) {
                    setFormFeedback('Unable to save the vehicle. Please try again.', 'error');
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = 'Save';
                        submitBtn.classList.remove('opacity-75', 'cursor-not-allowed');
                    }
                }
            });
            
            // Comprehensive event listeners for progress bar updates
            form.addEventListener('change', function (e) {
                const target = e.target;
                if (target.type === 'file') {
                    syncFileSelectionState(target.name);
                    target.closest('[data-completeness-key]')?.classList.remove('maint-field--invalid');
                    renderCompletenessPanel();
                    if (OCR_FIELD_TARGETS[target.name]) {
                        runOcrForDocument(target.name);
                    }
                    return;
                }
                if (target.matches('input, textarea, select')) {
                    clearDuplicateError(target);
                    target.closest('[data-completeness-key]')?.classList.remove('maint-field--invalid');
                    renderCompletenessPanel();
                }
            });
            
            form.addEventListener('input', function (e) {
                if (e.target.type === 'file') return;
                if (e.target.matches('input, textarea, select')) {
                    clearDuplicateError(e.target);
                    const ocrWrapper = e.target.closest('[data-ocr-field]');
                    if (ocrWrapper) {
                        if (String(e.target.value || '').trim()) {
                            ocrWrapper.classList.remove('ocr-field--missing');
                            ocrWrapper.classList.add('ocr-field--filled');
                        } else {
                            ocrWrapper.classList.remove('ocr-field--filled');
                        }
                    }
                    e.target.closest('[data-completeness-key]')?.classList.remove('maint-field--invalid');
                    renderCompletenessPanel();
                }
            });
            
            // Specific listeners for date inputs (they may need explicit 'input' event)
            const dateInputs = form.querySelectorAll('input[type="date"]');
            dateInputs.forEach(input => {
                input.addEventListener('change', renderCompletenessPanel);
                input.addEventListener('input', renderCompletenessPanel);
            });
            
            // Specific listeners for select dropdowns
            const selects = form.querySelectorAll('select');
            selects.forEach(select => {
                select.addEventListener('change', renderCompletenessPanel);
            });
            
            // Specific listeners for text/email inputs
            const textInputs = form.querySelectorAll('input[type="text"]');
            textInputs.forEach(input => {
                input.addEventListener('input', renderCompletenessPanel);
                input.addEventListener('change', renderCompletenessPanel);
            });
        }

        if (openBtn) {
            openBtn.addEventListener('click', function () {
                if (!hasValidationErrors) resetAddVehicleForm();
                openModal();
                loadFileNoSuggestion();
            });
        }
        if (closeBtn) closeBtn.addEventListener('click', requestCloseModal);
        if (cancelBtn) cancelBtn.addEventListener('click', requestCloseModal);
        if (backdrop) backdrop.addEventListener('click', requestCloseModal);

        if (cameraCaptureBtn) cameraCaptureBtn.addEventListener('click', captureCameraPhoto);
        if (cameraCancelBtn) cameraCancelBtn.addEventListener('click', closeCameraModal);
        if (cameraCloseBtn) cameraCloseBtn.addEventListener('click', closeCameraModal);
        if (cameraBackdrop) cameraBackdrop.addEventListener('click', closeCameraModal);

        @if($errors->any())
            toggleRegistrationFields();
            openModal();
            loadFileNoSuggestion();
            showIdentifierErrors(@json($errors->messages()));
        @else
            renderCompletenessPanel();
        @endif
    })();

</script>
<script src="{{ asset('js/vehicle-status.js') }}?v={{ filemtime(public_path('js/vehicle-status.js')) }}"></script>
<script src="{{ asset('js/vehicle-upload-preview.js') }}?v={{ filemtime(public_path('js/vehicle-upload-preview.js')) }}"></script>
<script src="{{ asset('js/vehicle-upload-preview.js') }}?v={{ filemtime(public_path('js/vehicle-upload-preview.js')) }}"></script>
@include('vehicles._managed_option_script')
@endsection
