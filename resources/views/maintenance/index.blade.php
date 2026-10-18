@extends('layouts.app')
@section('title', 'Maintenance')

@section('content')
@if(session('error'))
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">Vehicle Maintenance</h2>
        <p class="text-sm text-gray-500">Record and monitor service requests, inspections, and repairs.</p>
    </div>
    @include('partials.list-filter-open', [
        'action' => route('maintenance.index'),
        'search' => $search ?? '',
        'searchPlaceholder' => 'Search plate or ID...',
    ])
        <select name="sort" onchange="this.form.submit()" class="im-filter-select">
            <option value="latest" {{ ($sort ?? '') == 'latest' ? 'selected' : '' }}>Latest Date</option>
            <option value="oldest" {{ ($sort ?? '') == 'oldest' ? 'selected' : '' }}>Oldest Date</option>
            <option value="plate_number" {{ ($sort ?? '') == 'plate_number' ? 'selected' : '' }}>Sort by Plate</option>
            <option value="cost_desc" {{ ($sort ?? '') == 'cost_desc' ? 'selected' : '' }}>Cost: High to Low</option>
            <option value="cost_asc" {{ ($sort ?? '') == 'cost_asc' ? 'selected' : '' }}>Cost: Low to High</option>
            <option value="paid" {{ ($sort ?? '') == 'paid' ? 'selected' : '' }}>Paid</option>
            <option value="unpaid" {{ ($sort ?? '') == 'unpaid' ? 'selected' : '' }}>Unpaid</option>

        </select>
    @php
        $pendingDefectsCount = \App\Models\DefectReport::whereIn('status', ['awaiting_signature', 'signature_received'])
            ->where('is_archived', false)
            ->count();
            
        $badgeHtml = $pendingDefectsCount > 0 
            ? '<span style="position: absolute; top: -8px; right: -8px; display: flex; align-items: center; justify-content: center; width: 22px; height: 22px; background-color: #facc15; color: #000; border: 2px solid #fff; border-radius: 50%; font-weight: bold; font-size: 12px; z-index: 10; box-shadow: 0 1px 3px rgba(0,0,0,0.2);">' . $pendingDefectsCount . '</span>'
            : '';
    @endphp
    @include('partials.list-filter-close', [
        'action' => route('maintenance.index'),
        'search' => $search ?? '',
        'clearUrl' => route('maintenance.index'),
        'showArchiveButton' => false,
        'extraButtons' => '
            <a href="'.route('maintenance.defect-requests').'" class="im-filter-btn relative inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 gap-1.5 flex-shrink-0 whitespace-nowrap">
                <svg class="h-4 w-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>View All Requests</span>
                ' . $badgeHtml . '
            </a>
            <a href="'.route('maintenance.archive').'" class="im-filter-btn inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 hover:text-gray-900 gap-1.5 flex-shrink-0 whitespace-nowrap">
                <svg class="h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8"/></svg>
                <span>Archive</span>
            </a>
        '
    ])
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-1">
        <div class="maint-form-card">
            <div class="maint-form-card__header">
                <div class="maint-form-card__icon" aria-hidden="true">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                </div>
                <div>
                    <h3>Record Maintenance</h3>
                    <p>Submit a new maintenance or repair request for a vehicle.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('maintenance.store') }}" enctype="multipart/form-data" class="maint-record-form">
                @csrf

                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
                        Vehicle
                    </label>
                    <div class="maint-field__box maint-field__box--vehicle">
                        <input type="text" id="vehicleSearch" onkeyup="filterVehicles()" placeholder="Search plate number…">
                        <select name="vehicle_id" id="vehicleSelect" required size="5">
                            @foreach($vehicles as $vehicle)
                                <option value="{{ $vehicle->vehicle_id }}">{{ $vehicle->plate_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="maint-field__hint">Type above to filter the list.</p>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Service Date
                    </label>
                    <div class="maint-field__box">
                        <input type="date" name="maintenance_date" value="{{ old('maintenance_date', now()->toDateString()) }}" required>
                    </div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Description
                    </label>
                    <div class="maint-field__box">
                        <textarea name="description" rows="3" required placeholder="Describe the repair or service needed…">{{ old('description') }}</textarea>
                    </div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                        Request Form
                    </label>
                    <div class="im-camera-upload">
                        <input type="file" id="requestFormDoc" name="document" accept=".jpg,.jpeg,.png,.pdf" class="im-camera-upload__input">
                        <div class="im-camera-upload__buttons">
                            <button type="button" class="im-camera-upload__camera" onclick="openCamera('requestFormDoc','requestFormDocPreview')">
                                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                Take Photo
                            </button>
                            <button type="button" class="im-camera-upload__choose" onclick="document.getElementById('requestFormDoc').click()">
                                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                Upload File
                            </button>
                        </div>
                        <div id="requestFormDocPreview" class="im-camera-upload__preview hidden">
                            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span class="im-camera-upload__filename"></span>
                        </div>
                    </div>
                </div>

                @if(request()->has('from_defect'))
                    <input type="hidden" name="from_defect_id" value="{{ request('from_defect') }}">
                    <div class="mb-4 rounded-md border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-800 font-medium">
                        This maintenance record will be linked to defect report MRF-{{ str_pad(request('from_defect'), 4, '0', STR_PAD_LEFT) }}.
                    </div>
                @endif


                <button type="submit" class="maint-btn-submit">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    Submit Maintenance Request
                </button>
            </form>
        </div>
    </div>

    <div class="lg:col-span-2">
        <div class="maint-table-card">
            <div class="maint-table-card__scroll overflow-x-auto w-full">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Details</th>
                            <th scope="col" class="px-6 py-3 text-center text-xs font-medium uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($maintenances as $row)
                            <tr class="hover:bg-gray-50/80 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-semibold text-gray-900">{{ $row->vehicle->plate_number ?? '—' }}</div>
                                </td>
                                <td class="px-6 py-4 im-table-wrap-cell">
                                    <div class="text-sm text-gray-900 line-clamp-2 max-w-xs" title="{{ $row->description }}">{{ Str::limit($row->description, 60) }}</div>
                                    @if($row->is_paid)
                                        <div class="text-xs font-medium text-emerald-700 mt-0.5">₱{{ number_format($row->total_cost, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    @if($row->is_paid)
                                        <span class="maint-badge maint-badge--paid">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            Paid
                                        </span>
                                    @else
                                        <span class="maint-badge maint-badge--repair">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                            Unpaid
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="maint-row-actions">
                                        <button type="button"
                                                class="maint-icon-btn maint-icon-btn--view"
                                                title="View details"
                                                aria-label="View details for {{ $row->vehicle->plate_number ?? 'Unknown' }}"
                                                onclick="openMaintenanceDetailsModal({{ $row->maintenance_id }})">
                                            @include('partials.action-icons', ['name' => 'view'])
                                        </button>
                                    @unless($row->is_paid)
                                        <button type="button"
                                                class="maint-icon-btn maint-icon-btn--confirm"
                                                title="Mark as paid"
                                                aria-label="Mark paid — {{ $row->vehicle->plate_number ?? 'Unknown' }}"
                                                onclick="openPaidModal({{ $row->maintenance_id }}, @js($row->vehicle->plate_number ?? 'Unknown'))">
                                            @include('partials.action-icons', ['name' => 'pay'])
                                        </button>
                                        <button type="button" class="maint-icon-btn maint-icon-btn--archive" title="Only paid records can be archived" aria-label="Archive unavailable until paid" disabled>
                                            @include('partials.action-icons', ['name' => 'archive'])
                                        </button>
                                    @else
                                        <a href="{{ route('maintenance.export', $row) }}" class="maint-icon-btn maint-icon-btn--download" title="Download all 4 reports (Excel)" aria-label="Download all reports">@include('partials.action-icons', ['name' => 'download'])</a>
                                        <form method="POST" action="{{ route('maintenance.archiveRecord', $row) }}" class="confirm-action inline" data-title="Archive Maintenance Record" data-message="Are you sure you want to archive this paid maintenance record?" data-confirm-text="Archive" data-record="{{ $row->vehicle->plate_number ?? 'Record' }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="maint-icon-btn maint-icon-btn--archive" title="Archive record" aria-label="Archive record">
                                                @include('partials.action-icons', ['name' => 'archive'])
                                            </button>
                                        </form>
                                    @endunless

                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        @if($maintenances->isEmpty())
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-gray-500 text-sm">
                                    No maintenance records found.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div id="paidModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-labelledby="paidModalTitle">
    <div class="maint-modal__backdrop" onclick="closePaidModal()"></div>
    <div class="maint-modal__panel">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div>
                    <h3 id="paidModalTitle" class="maint-modal__title">Record Payment</h3>
                    <p class="maint-modal__subtitle">Upload receipt, total cost, and parts used for this repair.</p>
                    <span class="maint-modal__plate">
                        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
                        <span id="paidModalPlate"></span>
                    </span>
                </div>
                <button type="button" class="maint-modal__close" onclick="closePaidModal()" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <form id="paidForm" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="maint-modal__body">
                <div class="maint-modal__section maint-modal__section--reports-note">
                    <h4 class="maint-modal__section-title">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Reports
                    </h4>
                    <p class="maint-modal__reports-hint">After you confirm the data and complete payment, four Excel (.xlsx) reports will be generated and downloaded:</p>
                    <ul class="maint-modal__reports-list">
                        <li>Pre-Maintenance</li>
                        <li>Post-Maintenance</li>
                        <li>Waste Material</li>
                        <li>Equipment Ledger</li>
                    </ul>
                </div>

                <div class="maint-modal__section">
                    <div class="maint-modal__parts-head">
                        <h4 class="maint-modal__section-title">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                            Parts Replaced
                        </h4>
                        <button type="button" id="addPartBtn" class="maint-btn-add-part">+ Add part</button>
                    </div>
                    <p class="maint-field__hint mb-2">Line cost = quantity × unit price (computed automatically).</p>
                    <div id="partsList"></div>
                </div>

                <div class="maint-modal__section">
                    <h4 class="maint-modal__section-title">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-2 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        Service Provider
                    </h4>
                    <div class="vehicle-option-manager" data-option-category="maintenance_service_provider" data-field-name="service_provider" data-selected-value="" data-base-options='[]' data-placeholder-text="Select a service provider">
                        <input type="hidden" name="service_provider" class="vehicle-option-manager__value" value="" required>
                        <button type="button" class="vehicle-option-manager__toggle is-placeholder" aria-haspopup="listbox" aria-expanded="false" style="min-height:2.5rem;">
                            <span class="vehicle-option-manager__toggle-value">Select a service provider</span>
                            <svg class="vehicle-option-manager__caret" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.03l3.71-3.8a.75.75 0 1 1 1.08 1.04l-4.24 4.34a.75.75 0 0 1-1.08 0L5.21 8.27a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd" /></svg>
                        </button>
                        <div class="vehicle-option-manager__panel" aria-hidden="true">
                            <div class="vehicle-option-manager__search-wrap">
                                <div class="vehicle-option-manager__search-box">
                                    <svg class="vehicle-option-manager__search-icon" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M8.5 14a5.5 5.5 0 1 1 0-11 5.5 5.5 0 0 1 0 11Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><path d="m13 13 3.75 3.75" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                    <input type="text" class="vehicle-option-manager__search" placeholder="Search providers..." autocomplete="off">
                                </div>
                            </div>
                            <div class="vehicle-option-manager__list" role="listbox"></div>
                            <p class="vehicle-option-manager__empty hidden" aria-live="polite">No options found.</p>
                            <div class="vehicle-option-manager__footer">
                                <div class="vehicle-option-manager__controls">
                                    <div class="maint-field__box">
                                        <input type="text" class="vehicle-option-manager__input" placeholder="Add new provider" autocomplete="off">
                                    </div>
                                    <button type="button" class="maint-btn-inline vehicle-option-manager__add">Add</button>
                                </div>
                            </div>
                            <p class="vehicle-option-manager__feedback hidden" aria-live="polite"></p>
                        </div>
                    </div>
                    <p class="maint-field__hint" style="margin-top:0.35rem;">Select or add a service provider.</p>
                </div>

                <div class="maint-modal__section">
                    <h4 class="maint-modal__section-title">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Total Cost
                    </h4>
                    <input type="number" step="0.01" min="0" name="total_cost" id="paidTotalCost" required readonly placeholder="0.00" class="maint-modal__input maint-modal__input--computed" title="Sum of all part line costs">
                    <p class="maint-field__hint mt-1 mb-0">Auto-calculated from parts above.</p>
                </div>

                <div class="maint-modal__section">
                    <h4 class="maint-modal__section-title">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Receipt
                    </h4>
                    <div class="maint-receipt-zone" style="padding:0.75rem;">
                        <input type="file" name="receipt" id="paidReceipt" accept=".jpg,.jpeg,.png,.pdf" required class="im-camera-upload__input">
                        <div class="im-camera-upload__buttons">
                            <button type="button" class="im-camera-upload__camera" onclick="openCamera('paidReceipt','paidReceiptPreview')">
                                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                Take Photo
                            </button>
                            <button type="button" class="im-camera-upload__choose" onclick="document.getElementById('paidReceipt').click()">
                                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                                Upload File
                            </button>
                        </div>
                        <div id="paidReceiptPreview" class="im-camera-upload__preview hidden">
                            <svg width="13" height="13" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span class="im-camera-upload__filename"></span>
                        </div>
                    </div>
                </div>

                <div id="paidReviewSection" class="maint-modal__section maint-modal__review hidden" aria-live="polite">
                    <h4 class="maint-modal__section-title">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Data confirmed
                    </h4>
                    <dl class="maint-modal__review-dl" id="paidReviewContent"></dl>
                </div>
            </div>

            <div class="maint-modal__footer">
                <button type="button" onclick="closePaidModal()" class="maint-btn-cancel">Cancel</button>
                <button type="button" id="confirmDataBtn" class="maint-btn-confirm-data">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Confirm data is correct
                </button>
                <button type="submit" id="paidFormSubmit" class="maint-btn-confirm" disabled>
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Confirm payment &amp; download Excel
                </button>
            </div>
        </form>
    </div>
</div>

<div id="maintenanceDetailsModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-labelledby="maintenanceDetailsModalTitle">
    <div class="maint-modal__backdrop" onclick="closeMaintenanceDetailsModal()"></div>
    <div class="maint-modal__panel" style="max-width: 44rem;">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div>
                    <h3 id="maintenanceDetailsModalTitle" class="maint-modal__title">Transaction Details</h3>
                    <p class="maint-modal__subtitle" id="maintenanceDetailsModalSubtitle">—</p>
                </div>
                <button type="button" class="maint-modal__close" onclick="closeMaintenanceDetailsModal()" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <div class="maint-modal__body">
            <div class="maint-modal__section">
                <h4 class="maint-modal__section-title">Parts used</h4>
                <div class="maint-table-card" style="box-shadow: none;">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th scope="col" class="px-4 py-2 text-left text-xs font-medium uppercase tracking-wider">Parts</th>
                                    <th scope="col" class="px-4 py-2 text-right text-xs font-medium uppercase tracking-wider">Qty</th>
                                    <th scope="col" class="px-4 py-2 text-right text-xs font-medium uppercase tracking-wider">Price / item</th>
                                    <th scope="col" class="px-4 py-2 text-right text-xs font-medium uppercase tracking-wider">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody id="maintenanceDetailsPartsBody" class="bg-white divide-y divide-gray-100"></tbody>
                        </table>
                    </div>
                </div>
                <p id="maintenanceDetailsNoParts" class="maint-field__hint mt-2 mb-0 hidden">No parts recorded.</p>
            </div>

            <div class="maint-modal__section">
                <h4 class="maint-modal__section-title">Service Provider</h4>
                <div class="text-sm font-medium text-gray-900" id="maintenanceDetailsServiceProvider">—</div>
            </div>

            <div class="maint-modal__section">
                <h4 class="maint-modal__section-title">Total cost</h4>
                <div class="text-2xl font-bold text-gray-900" id="maintenanceDetailsTotalCost">₱0.00</div>
            </div>

            <div class="maint-modal__section">
                <h4 class="maint-modal__section-title">Receipt / proof of payment</h4>
                <div id="maintenanceDetailsReceiptSection" class="maint-field__hint mt-1"></div>
            </div>
        </div>

        <div class="maint-modal__footer">
            <button type="button" onclick="closeMaintenanceDetailsModal()" class="maint-btn-cancel">Close</button>
        </div>
    </div>
</div>

<!-- Camera Modal (shared for photo capture) -->
<div id="imCameraModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-label="Camera" style="z-index:9999;">
    <div class="maint-modal__backdrop" onclick="closeCamera()"></div>
    <div class="maint-modal__panel" style="max-width:36rem;">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div>
                    <h3 class="maint-modal__title">Take a Photo</h3>
                    <p class="maint-modal__subtitle">Point the camera at the document and press Capture.</p>
                </div>
                <button type="button" class="maint-modal__close" onclick="closeCamera()" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <div class="maint-modal__body" style="padding:0;">
            <video id="imCameraVideo" autoplay playsinline style="width:100%;border-radius:0;background:#000;max-height:18rem;object-fit:cover;"></video>
            <canvas id="imCameraCanvas" style="display:none;"></canvas>
            <div id="imCameraCapture" class="hidden" style="text-align:center;padding:0.75rem 1rem;">
                <img id="imCameraPreviewImg" src="" alt="Captured" style="max-width:100%;max-height:14rem;border-radius:0.5rem;object-fit:contain;border:1px solid #e2e8f0;">
            </div>
        </div>
        <div class="maint-modal__footer" style="justify-content:space-between;">
            <button type="button" class="maint-btn-cancel" onclick="closeCamera()">Cancel</button>
            <div style="display:flex;gap:0.75rem;">
                <button type="button" id="imCameraRetakeBtn" class="maint-btn-cancel hidden" onclick="retakePhoto()">Retake</button>
                <button type="button" id="imCameraCaptureBtn" class="maint-btn-confirm-data" onclick="capturePhoto()">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4" fill="currentColor"/></svg>
                    Capture
                </button>
                <button type="button" id="imCameraUseBtn" class="maint-btn-confirm hidden" onclick="usePhoto()">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Use Photo
                </button>
            </div>
        </div>
    </div>
</div>

@endsection


@section('scripts')
@php
    $maintenanceDetailsData = $maintenances->mapWithKeys(function ($m) {
        $receiptDoc = $m->documents?->first();

        return [
            $m->maintenance_id => [
                'vehiclePlate'    => $m->vehicle->plate_number ?? 'Unknown',
                'serviceProvider' => $m->service_provider ?? '',
                'totalCost'       => (float) ($m->total_cost ?? 0),
                'parts' => $m->parts->map(function ($p) {
                    return [
                        'partName' => $p->part_name,
                        'quantity' => (int) ($p->quantity ?? 0),
                        'cost'     => (float) ($p->cost ?? 0),
                    ];
                })->values(),
                'receiptUrl' => $receiptDoc?->file_url,
            ],
        ];
    })->toArray();
@endphp
<script>
    const markPaidUrlTemplate = @json(url('/maintenance/__ID__/mark-paid'));
    let partIndex = 0;
    let paidDataConfirmed = false;
    const maintenanceDetailsData = @json($maintenanceDetailsData);

    function openMaintenanceDetailsModal(maintenanceId) {
        const modal = document.getElementById('maintenanceDetailsModal');
        if (!modal) return;

        const data = maintenanceDetailsData?.[maintenanceId];
        if (!data) return;

        const titleSub = document.getElementById('maintenanceDetailsModalSubtitle');
        const partsBody = document.getElementById('maintenanceDetailsPartsBody');
        const noPartsEl = document.getElementById('maintenanceDetailsNoParts');
        const totalCostEl = document.getElementById('maintenanceDetailsTotalCost');
        const receiptSection = document.getElementById('maintenanceDetailsReceiptSection');
        const serviceProviderEl = document.getElementById('maintenanceDetailsServiceProvider');

        if (titleSub) titleSub.textContent = `Vehicle: ${data.vehiclePlate}`;
        if (serviceProviderEl) serviceProviderEl.textContent = data.serviceProvider || '—';
        if (totalCostEl) totalCostEl.textContent = `₱${Number(data.totalCost).toFixed(2)}`;

        if (partsBody) {
            partsBody.innerHTML = '';
            const parts = Array.isArray(data.parts) ? data.parts : [];

            if (parts.length === 0) {
                partsBody.innerHTML = '';
                if (noPartsEl) noPartsEl.classList.remove('hidden');
            } else {
                if (noPartsEl) noPartsEl.classList.add('hidden');
                parts.forEach((p) => {
                    const qty = Number(p.quantity ?? 0);
                    const cost = Number(p.cost ?? 0);
                    const pricePerItem = qty > 0 ? (cost / qty) : cost;
                    const subtotal = cost;

                    partsBody.insertAdjacentHTML('beforeend',
                        `<tr>
                            <td class="px-4 py-2 text-sm text-gray-900">${p.partName ?? '—'}</td>
                            <td class="px-4 py-2 text-sm text-right text-gray-900">${qty}</td>
                            <td class="px-4 py-2 text-sm text-right text-gray-900">₱${pricePerItem.toFixed(2)}</td>
                            <td class="px-4 py-2 text-sm text-right text-gray-900">₱${subtotal.toFixed(2)}</td>
                        </tr>`
                    );
                });
            }
        }

        if (receiptSection) {
            if (data.receiptUrl) {
                receiptSection.innerHTML = `
                    <div class="flex items-center gap-2">
                        <a href="${data.receiptUrl}" target="_blank" rel="noopener"
                           class="inline-flex items-center justify-center px-3 py-2 rounded-md border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">
                           View receipt
                        </a>
                    </div>
                `;
            } else {
                receiptSection.textContent = 'No receipt uploaded.';
            }
        }

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeMaintenanceDetailsModal() {
        const modal = document.getElementById('maintenanceDetailsModal');
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function filterVehicles() {
        const input = document.getElementById('vehicleSearch');
        const filter = input.value.toUpperCase();
        const select = document.getElementById('vehicleSelect');
        const options = select.getElementsByTagName('option');

        for (let i = 0; i < options.length; i++) {
            const txtValue = options[i].textContent || options[i].innerText;
            options[i].style.display = txtValue.toUpperCase().indexOf(filter) > -1 ? '' : 'none';
        }
    }

    function partRowHtml(index) {
        return `
            <div class="maint-part-row" data-index="${index}">
                <div class="maint-part-row__name">
                    <label>Part</label>
                    <input type="text" name="parts[${index}][part_name]" required placeholder="e.g. Oil filter" class="part-input">
                </div>
                <div>
                    <label>Qty</label>
                    <input type="number" name="parts[${index}][quantity]" min="1" value="1" class="part-qty part-input">
                </div>
                <div>
                    <label>Price</label>
                    <input type="number" step="0.01" min="0" name="parts[${index}][unit_price]" value="0" placeholder="0.00" class="part-price part-input">
                </div>
                <div>
                    <label>Cost</label>
                    <input type="number" step="0.01" min="0" name="parts[${index}][cost]" value="0" readonly tabindex="-1" class="part-cost maint-part-row__cost">
                </div>
                <button type="button" class="remove-part" title="Remove row">×</button>
            </div>
        `;
    }

    function computePartLineCost(row) {
        const qty = Math.max(1, parseInt(row.querySelector('.part-qty')?.value, 10) || 1);
        const price = Math.max(0, parseFloat(row.querySelector('.part-price')?.value) || 0);
        const lineCost = qty * price;
        const costInput = row.querySelector('.part-cost');
        if (costInput) {
            costInput.value = lineCost.toFixed(2);
        }
        return lineCost;
    }

    function updatePaidTotals() {
        let sum = 0;
        document.querySelectorAll('#partsList .maint-part-row').forEach((row) => {
            sum += computePartLineCost(row);
        });
        const totalInput = document.getElementById('paidTotalCost');
        if (totalInput) {
            totalInput.value = sum.toFixed(2);
        }
    }

    function bindPartRowInputs(row) {
        row.querySelectorAll('.part-qty, .part-price').forEach((input) => {
            input.addEventListener('input', function () {
                computePartLineCost(row);
                updatePaidTotals();
                if (paidDataConfirmed) {
                    resetPaidConfirmation();
                }
            });
        });
    }

    function addPartRow() {
        document.getElementById('partsList').insertAdjacentHTML('beforeend', partRowHtml(partIndex));
        const row = document.querySelector(`#partsList .maint-part-row[data-index="${partIndex}"]`);
        partIndex++;
        if (row) {
            bindPartRowInputs(row);
        }
        bindRemovePartButtons();
        updatePaidTotals();
    }

    function bindRemovePartButtons() {
        document.querySelectorAll('.remove-part').forEach(btn => {
            btn.onclick = function () {
                if (document.querySelectorAll('#partsList .maint-part-row').length <= 1) return;
                this.closest('.maint-part-row').remove();
                updatePaidTotals();
                if (paidDataConfirmed) {
                    resetPaidConfirmation();
                }
            };
        });
    }

    function resetPartsList() {
        partIndex = 0;
        document.getElementById('partsList').innerHTML = '';
        addPartRow();
    }

    function resetPaidConfirmation() {
        paidDataConfirmed = false;
        document.getElementById('paidReviewSection').classList.add('hidden');
        document.getElementById('paidReviewContent').innerHTML = '';
        document.getElementById('paidFormSubmit').disabled = true;
        document.getElementById('confirmDataBtn').innerHTML = `
            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Confirm data is correct`;
    }

    function validatePaidForm() {
        const form = document.getElementById('paidForm');
        // Validate service provider manually (hidden inputs are excluded from reportValidity)
        const spValue = (document.querySelector('#paidForm input[name="service_provider"]')?.value || '').trim();
        if (!spValue) {
            alert('Please select or add a service provider.');
            // Open the service provider dropdown for visibility
            const spManager = document.querySelector('#paidForm .vehicle-option-manager');
            if (spManager) {
                const toggle = spManager.querySelector('.vehicle-option-manager__toggle');
                if (toggle) toggle.click();
            }
            return false;
        }
        if (!form.reportValidity()) {
            return false;
        }
        const partRows = document.querySelectorAll('#partsList .maint-part-row');
        if (partRows.length < 1) {
            alert('Add at least one part replaced.');
            return false;
        }
        let partsValid = true;
        partRows.forEach((row) => {
            const nameInput = row.querySelector('input[name*="[part_name]"]');
            if (!nameInput || !nameInput.value.trim()) {
                partsValid = false;
            }
        });
        if (!partsValid) {
            alert('Enter a name for each part.');
            return false;
        }
        return true;
    }

    function buildPaidReview() {
        const totalCost = document.querySelector('#paidForm input[name="total_cost"]').value;
        const receiptInput = document.getElementById('paidReceipt');
        const receiptName = receiptInput.files.length ? receiptInput.files[0].name : '—';
        const serviceProvider = document.querySelector('#paidForm input[name="service_provider"]')?.value || '—';
        const parts = [];
        updatePaidTotals();
        document.querySelectorAll('#partsList .maint-part-row').forEach((row) => {
            const name = row.querySelector('input[name*="[part_name]"]').value.trim();
            const qty = row.querySelector('.part-qty')?.value || '1';
            const price = row.querySelector('.part-price')?.value || '0';
            const cost = row.querySelector('.part-cost')?.value || '0';
            parts.push(`${name} (${qty} × ₱${parseFloat(price).toFixed(2)} = ₱${parseFloat(cost).toFixed(2)})`);
        });
        document.getElementById('paidReviewContent').innerHTML = `
            <div><dt>Service provider</dt><dd>${serviceProvider}</dd></div>
            <div><dt>Total cost</dt><dd>₱${parseFloat(totalCost).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</dd></div>
            <div><dt>Receipt file</dt><dd>${receiptName}</dd></div>
            <div><dt>Parts replaced</dt><dd><ul class="maint-modal__review-parts">${parts.map((p) => `<li>${p}</li>`).join('')}</ul></dd></div>
            <div><dt>Excel reports</dt><dd>Pre-Maintenance, Post-Maintenance, Waste Material, Equipment Ledger (.xlsx)</dd></div>
        `;
    }

    function confirmPaidData() {
        if (!validatePaidForm()) {
            return;
        }
        paidDataConfirmed = true;
        buildPaidReview();
        document.getElementById('paidReviewSection').classList.remove('hidden');
        document.getElementById('paidFormSubmit').disabled = false;
        document.getElementById('confirmDataBtn').innerHTML = `
            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            Edit data`;
        document.getElementById('paidReviewSection').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function editPaidData() {
        resetPaidConfirmation();
    }

    function openPaidModal(id, plate) {
        document.getElementById('paidForm').action = markPaidUrlTemplate.replace('__ID__', id);
        document.getElementById('paidModalPlate').textContent = plate;
        document.getElementById('paidForm').reset();
        // Reset service provider manager
        const spManager = document.querySelector('#paidForm .vehicle-option-manager');
        if (spManager) {
            spManager.dataset.selectedValue = '';
            const hiddenInput = spManager.querySelector('.vehicle-option-manager__value');
            if (hiddenInput) hiddenInput.value = '';
            const toggleValue = spManager.querySelector('.vehicle-option-manager__toggle-value');
            if (toggleValue) toggleValue.textContent = spManager.dataset.placeholderText || 'Select a service provider';
            const toggle = spManager.querySelector('.vehicle-option-manager__toggle');
            if (toggle) toggle.classList.add('is-placeholder');
            const search = spManager.querySelector('.vehicle-option-manager__search');
            if (search) search.value = '';
            if (typeof renderOptions === 'function') renderOptions(spManager);
        }
        // Reset file previews
        document.getElementById('paidReceiptPreview').classList.add('hidden');
        resetPartsList();
        resetPaidConfirmation();
        document.getElementById('paidModal').classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closePaidModal() {
        document.getElementById('paidModal').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        resetPaidConfirmation();
    }

    document.addEventListener('DOMContentLoaded', function() {

    document.getElementById('confirmDataBtn').addEventListener('click', function () {
        if (paidDataConfirmed) {
            editPaidData();
        } else {
            confirmPaidData();
        }
    });

    document.getElementById('paidForm').addEventListener('input', function () {
        if (paidDataConfirmed) {
            resetPaidConfirmation();
        }
    });

    document.getElementById('paidForm').addEventListener('change', function (e) {
        if (paidDataConfirmed && e.target.type === 'file') {
            resetPaidConfirmation();
        }
    });

    document.getElementById('addPartBtn').addEventListener('click', function () {
        addPartRow();
        if (paidDataConfirmed) {
            resetPaidConfirmation();
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { closePaidModal(); closeCamera(); }
    });

    // File preview on change (Choose File)
    document.querySelectorAll('.im-camera-upload__choose').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const input = this.closest('.im-camera-upload').querySelector('.im-camera-upload__input');
            if (input) input.click();
        });
    });

    document.getElementById('paidReceipt').addEventListener('change', function () {
        const preview = document.getElementById('paidReceiptPreview');
        if (this.files.length) {
            preview.classList.remove('hidden');
            preview.querySelector('.im-camera-upload__filename').textContent = this.files[0].name;
        } else {
            preview.classList.add('hidden');
        }
    });

    document.getElementById('requestFormDoc').addEventListener('change', function () {
        const preview = document.getElementById('requestFormDocPreview');
        if (this.files.length) {
            preview.classList.remove('hidden');
            preview.querySelector('.im-camera-upload__filename').textContent = this.files[0].name;
        } else {
            preview.classList.add('hidden');
        }
    });

    }); // end DOMContentLoaded

    // ── Camera logic ──────────────────────────────────────────────────
    let _cameraStream = null;
    let _cameraTargetInputId = null;
    let _cameraTargetPreviewId = null;
    let _cameraCapturedBlob = null;

    function openCamera(inputId, previewId) {
        _cameraTargetInputId = inputId;
        _cameraTargetPreviewId = previewId;
        _cameraCapturedBlob = null;

        const modal = document.getElementById('imCameraModal');
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        // Reset UI
        document.getElementById('imCameraVideo').style.display = 'block';
        document.getElementById('imCameraCapture').classList.add('hidden');
        document.getElementById('imCameraCaptureBtn').classList.remove('hidden');
        document.getElementById('imCameraRetakeBtn').classList.add('hidden');
        document.getElementById('imCameraUseBtn').classList.add('hidden');

        navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } } })
            .then(stream => {
                _cameraStream = stream;
                const video = document.getElementById('imCameraVideo');
                video.srcObject = stream;
            })
            .catch(err => {
                alert('Could not access camera. Please allow camera permission or use "Choose File" instead.\n\n' + err.message);
                closeCamera();
            });
    }

    function closeCamera() {
        if (_cameraStream) {
            _cameraStream.getTracks().forEach(t => t.stop());
            _cameraStream = null;
        }
        const modal = document.getElementById('imCameraModal');
        if (modal) modal.classList.add('hidden');
        // Don't remove overflow-hidden — parent modals may still be open
    }

    function capturePhoto() {
        const video = document.getElementById('imCameraVideo');
        const canvas = document.getElementById('imCameraCanvas');
        canvas.width = video.videoWidth || 1280;
        canvas.height = video.videoHeight || 720;
        canvas.getContext('2d').drawImage(video, 0, 0);

        canvas.toBlob(blob => {
            _cameraCapturedBlob = blob;
            const previewImg = document.getElementById('imCameraPreviewImg');
            previewImg.src = URL.createObjectURL(blob);

            video.style.display = 'none';
            document.getElementById('imCameraCapture').classList.remove('hidden');
            document.getElementById('imCameraCaptureBtn').classList.add('hidden');
            document.getElementById('imCameraRetakeBtn').classList.remove('hidden');
            document.getElementById('imCameraUseBtn').classList.remove('hidden');
        }, 'image/jpeg', 0.92);
    }

    function retakePhoto() {
        _cameraCapturedBlob = null;
        const video = document.getElementById('imCameraVideo');
        video.style.display = 'block';
        document.getElementById('imCameraCapture').classList.add('hidden');
        document.getElementById('imCameraCaptureBtn').classList.remove('hidden');
        document.getElementById('imCameraRetakeBtn').classList.add('hidden');
        document.getElementById('imCameraUseBtn').classList.add('hidden');
    }

    function usePhoto() {
        if (!_cameraCapturedBlob) return;
        const fileName = `photo_${Date.now()}.jpg`;
        const file = new File([_cameraCapturedBlob], fileName, { type: 'image/jpeg' });
        const dt = new DataTransfer();
        dt.items.add(file);

        const input = document.getElementById(_cameraTargetInputId);
        if (input) {
            input.files = dt.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }

        const preview = document.getElementById(_cameraTargetPreviewId);
        if (preview) {
            preview.classList.remove('hidden');
            const span = preview.querySelector('.im-camera-upload__filename');
            if (span) span.textContent = fileName;
        }

        closeCamera();
    }

    @if(session('reports_ready'))
    document.addEventListener('DOMContentLoaded', function () {
        window.setTimeout(function () {
            window.location.href = @json(route('maintenance.export', session('reports_ready')));
        }, 800);
    });
    @endif



    // Auto-clear the new maintenance form after a successful save
    @if(session('success'))
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('.maint-record-form');
        if (form) {
            form.reset();
            // Reset date to today
            const dateInput = form.querySelector('input[name="maintenance_date"]');
            if (dateInput) dateInput.value = new Date().toISOString().slice(0, 10);
        }
    });
    @endif
</script>

<style>
/* ── Camera upload button pair ─────────────────────────────── */
.im-camera-upload {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}
.im-camera-upload__input {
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
.im-camera-upload__buttons {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}
.im-camera-upload__choose,
.im-camera-upload__camera {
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
    box-shadow: none;
}
.im-camera-upload__choose:hover,
.im-camera-upload__camera:hover {
    background: #eff6ff;
    border-color: #93c5fd;
    transform: none;
}
.im-camera-upload__choose svg,
.im-camera-upload__camera svg {
    pointer-events: none;
}
.im-camera-upload__preview {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.8rem;
    color: #16a34a;
    font-weight: 500;
    padding: 0.35rem 0.6rem;
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 0.4rem;
}
.im-camera-upload__preview svg {
    flex-shrink: 0;
    color: #16a34a;
}
.im-camera-upload__filename {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
/* Controls row inside vehicle-option-manager in modal */
.vehicle-option-manager__controls {
    display: flex;
    gap: 0.5rem;
    align-items: center;
}
.vehicle-option-manager__controls .maint-field__box {
    flex: 1;
    margin: 0;
}

.vehicle-option-manager {
    position: relative;
    width: 100%;
}

.vehicle-option-manager.is-open {
    z-index: 60;
}

.vehicle-option-manager__toggle {
    width: 100%;
    min-height: 2.75rem;
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: center;
    gap: 0.75rem;
    padding: 0.625rem 0.875rem;
    border: 1px solid #d1d5db;
    border-radius: 0.75rem;
    background: #fff;
    color: #111827;
    text-align: left;
    transition: border-color 0.18s ease, box-shadow 0.18s ease, transform 0.18s ease, background-color 0.18s ease;
}

.vehicle-option-manager__toggle:hover {
    border-color: #9ca3af;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
}

.vehicle-option-manager.is-open .vehicle-option-manager__toggle {
    border-color: #3b82f6;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
}

.vehicle-option-manager__toggle-value {
    display: block;
    min-width: 0;
    width: 100%;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-size: 0.95rem;
    line-height: 1.2;
}

.vehicle-option-manager__toggle.is-placeholder .vehicle-option-manager__toggle-value {
    color: #9ca3af;
}

.vehicle-option-manager__caret {
    flex: 0 0 auto;
    width: 1rem;
    height: 1rem;
    color: #6b7280;
    transition: transform 0.18s ease;
}

.vehicle-option-manager.is-open .vehicle-option-manager__caret {
    transform: rotate(180deg);
}

.vehicle-option-manager__panel {
    position: absolute;
    left: 0;
    right: 0;
    top: calc(100% + 0.5rem);
    z-index: 40;
    margin-top: 0.5rem;
    border: 1px solid #e5e7eb;
    border-radius: 0.875rem;
    background: #fff;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.12);
    overflow: hidden;
    max-height: 0;
    opacity: 0;
    transform: translateY(-6px) scale(0.985);
    pointer-events: none;
    transition: max-height 0.22s ease, opacity 0.18s ease, transform 0.18s ease;
}

.vehicle-option-manager.is-open-up .vehicle-option-manager__panel {
    top: auto;
    bottom: calc(100% + 0.5rem);
    transform-origin: bottom center;
}

.vehicle-option-manager.is-open .vehicle-option-manager__panel {
    max-height: 18rem;
    opacity: 1;
    transform: translateY(0) scale(1);
    pointer-events: auto;
}

.vehicle-option-manager__search-wrap {
    padding: 0.75rem 0.75rem 0.5rem;
    border-bottom: 1px solid #eef2f7;
}

.vehicle-option-manager__search-box {
    position: relative;
}

.vehicle-option-manager__search-icon {
    position: absolute;
    left: 0.75rem;
    top: 50%;
    width: 1rem;
    height: 1rem;
    transform: translateY(-50%);
    color: #9ca3af;
    pointer-events: none;
}

.vehicle-option-manager__search {
    width: 100%;
    min-height: 2.5rem;
    padding: 0.625rem 0.875rem 0.625rem 2.5rem;
    border: 1px solid #d1d5db;
    border-radius: 0.75rem;
    background: #f9fafb;
    font-size: 0.92rem;
    transition: border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
}

.vehicle-option-manager__search:focus {
    outline: none;
    border-color: #3b82f6;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
}

.vehicle-option-manager__list {
    max-height: 10rem;
    overflow-y: auto;
    padding: 0.35rem;
}

.vehicle-option-manager__option {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    padding: 0.65rem 0.75rem;
    border-radius: 0.75rem;
    color: #111827;
    text-align: left;
    font-size: 0.92rem;
    transition: background-color 0.15s ease, color 0.15s ease, transform 0.15s ease;
}

.vehicle-option-manager__option:hover {
    background: #f3f4f6;
}

.vehicle-option-manager__option.is-selected {
    background: #eff6ff;
    color: #1d4ed8;
}

.vehicle-option-manager__option-value {
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.vehicle-option-manager__option-check {
    flex: 0 0 auto;
    font-size: 0.7rem;
    font-weight: 700;
    opacity: 0;
    transition: opacity 0.15s ease;
}

.vehicle-option-manager__option.is-selected .vehicle-option-manager__option-check {
    opacity: 1;
}

.vehicle-option-manager__empty {
    padding: 0.75rem 0.875rem 0.5rem;
    font-size: 0.75rem;
    color: #6b7280;
}

.vehicle-option-manager__footer {
    padding: 0.75rem;
    border-top: 1px solid #eef2f7;
}

.vehicle-option-manager__value {
    display: none;
}

@media (max-width: 640px) {
    .vehicle-option-manager__panel {
        max-height: 24rem;
    }

    .vehicle-option-manager__list {
        max-height: 9.5rem;
    }
}
</style>

@include('vehicles._managed_option_script')

<script>
document.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(window.location.search);
    if (params.has('from_defect')) {
        // Pre-fill vehicle
        if (params.has('vehicle_id')) {
            const vehicleSelect = document.getElementById('vehicleSelect');
            if (vehicleSelect) {
                vehicleSelect.value = params.get('vehicle_id');
            }
        }
        // Pre-fill description
        if (params.has('description')) {
            const descArea = document.querySelector('textarea[name="description"]');
            if (descArea) {
                descArea.value = params.get('description');
            }
        }
        // Scroll to form
        const formCard = document.querySelector('.maint-form-card');
        if (formCard) {
            formCard.scrollIntoView({ behavior: 'smooth' });
            formCard.style.boxShadow = '0 0 0 4px rgba(59, 130, 246, 0.3)';
            setTimeout(() => { formCard.style.boxShadow = ''; }, 2000);
        }
    }
});
</script>

@endsection
