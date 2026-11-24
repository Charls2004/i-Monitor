@extends('layouts.app')
@section('title', 'Maintenance')

@section('page_css')
<style>
    .im-page-action-row .maint-search-btn {
        background: #1e3a5f !important;
        border-color: #1e3a5f !important;
        color: #fff !important;
        box-shadow: 0 2px 8px rgba(30, 58, 95, 0.22) !important;
    }

    .im-page-action-row .maint-search-btn:hover {
        background: #294c75 !important;
        border-color: #294c75 !important;
    }
</style>
@endsection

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
<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">Vehicle Maintenance</h2>
        <p class="text-sm text-gray-500">Record and monitor service requests, inspections, and repairs.</p>
    </div>
    <div class="im-page-header__actions">
        <button type="button" id="openStaffDefectModalBtn" class="maint-btn-inline">
            @include('partials.action-icons', ['name' => 'add'])
            <span>Report Defect</span>
        </button>
        <a href="{{ route('maintenance.archive') }}" class="maint-btn-action">
            @include('partials.action-icons', ['name' => 'archive'])
            <span>Archived</span>
        </a>
    </div>
</div>
<div class="im-page-action-row">
    @include('partials.list-filter-open', [
        'action' => route('maintenance.index'),
        'search' => $search ?? '',
        'searchPlaceholder' => 'Search plate or ID...',
        'liveSearch' => true,
        'liveSearchResults' => '#maintenanceLiveResults',
        'liveSearchDefaults' => ['sort' => 'latest', 'service_provider' => ''],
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
        <select name="service_provider" class="im-filter-select" aria-label="Service provider">
            <option value="">All Service Providers</option>
            @foreach($serviceProviders as $provider)
                <option value="{{ $provider }}" @selected(($serviceProvider ?? '') === $provider)>{{ $provider }}</option>
            @endforeach
        </select>
    @include('partials.list-filter-close', [
        'action' => route('maintenance.index'),
        'search' => $search ?? '',
        'clearUrl' => route('maintenance.index'),
        'liveSearch' => true,
        'hasActiveFilters' => filled($serviceProvider ?? '') || (($sort ?? 'latest') !== 'latest'),
        'showArchiveButton' => false,
    ])
</div>

<div id="maintenanceLiveResults" class="maint-table-card">
            <div class="maint-table-card__scroll overflow-x-auto w-full">
                <table class="im-mobile-cards min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Reference</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Date</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Driver</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Total Cost</th>
                            <th scope="col" class="px-6 py-3 text-center text-xs font-medium uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($maintenances as $row)
                            <tr class="hover:bg-gray-50/80 transition-colors">
                                <td data-label="Reference" class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">
                                    {{ $row->defectReport?->ref_number ?? 'Manual' }}
                                </td>
                                <td data-label="Vehicle" class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-semibold text-gray-900">@include('partials.vehicle-identifier', ['vehicle' => $row->vehicle])</div>
                                </td>
                                <td data-label="Date" class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                    {{ ($row->defectReport?->defect_date ?? $row->maintenance_date)?->format('M d, Y') ?? '—' }}
                                </td>
                                <td data-label="Driver" class="px-6 py-4 text-sm text-gray-700">
                                    @php
                                        $maintenanceDriver = $row->defectReport?->reporter
                                            ?? ($row->requestedBy?->hasRole('driver') ? $row->requestedBy : null);
                                    @endphp
                                    {{ $maintenanceDriver ? $maintenanceDriver->name.' - '.($maintenanceDriver->department ?: 'No Department') : '—' }}
                                </td>
                                <td data-label="Total Cost" class="px-6 py-4 whitespace-nowrap">
                                    <span class="text-sm font-semibold text-gray-900">₱{{ number_format((float) $row->total_cost, 2) }}</span>
                                </td>
                                <td data-label="Status" class="px-6 py-4 whitespace-nowrap text-center">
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
                                        @if($row->repaired_at)
                                            <span class="maint-badge" style="background:#dbeafe;color:#1e3a5f;border:1px solid #bfdbfe;" title="Repaired {{ $row->repaired_at->format('M d, Y g:i A') }}">Repaired</span>
                                        @endif
                                    @endif
                                </td>
                                <td data-label="Actions" class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="maint-row-actions">
                                        <button type="button"
                                                class="maint-icon-btn maint-icon-btn--view"
                                                title="View details"
                                                aria-label="View details for @include('partials.vehicle-identifier', ['vehicle' => $row->vehicle])"
                                                onclick="openMaintenanceDetailsModal({{ $row->maintenance_id }})">
                                            @include('partials.action-icons', ['name' => 'view'])
                                        </button>
                                    @unless($row->is_paid)
                                        @unless($row->repaired_at)
                                            <form method="POST" action="{{ route('maintenance.mark-repaired', $row) }}" class="confirm-action inline" data-confirm-title="Mark vehicle as repaired?" data-confirm-message="This record will remain unpaid until payment is recorded." data-confirm-text="Mark as Repaired">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="maint-icon-btn maint-icon-btn--labeled maint-icon-btn--approve" title="Mark as Repaired" aria-label="Mark as Repaired">Mark as Repaired</button>
                                            </form>
                                        @endunless
                                        <button type="button"
                                                class="maint-icon-btn maint-icon-btn--pay"
                                                title="Mark as paid"
                                                aria-label="Mark paid"
                                                onclick="openPaidModal({{ $row->maintenance_id }}, @js($row->vehicle->vehicle_display_identifier))">
                                            @include('partials.action-icons', ['name' => 'pay'])
                                        </button>
                                        @if($row->defectReport)
                                            <a href="{{ route('defects.print-form', $row->defectReport) }}"
                                               class="maint-icon-btn maint-icon-btn--download"
                                               title="Download Job Order Request (Excel)"
                                               aria-label="Download Job Order Request">
                                                @include('partials.action-icons', ['name' => 'download'])
                                            </a>
                                        @else
                                            <button type="button"
                                                    class="maint-icon-btn maint-icon-btn--download"
                                                    title="No job order is available for this manual record"
                                                    aria-label="Job order unavailable"
                                                    disabled>
                                                @include('partials.action-icons', ['name' => 'download'])
                                            </button>
                                        @endif
                                    @else
                                        <a href="{{ route('maintenance.export', $row) }}" class="maint-icon-btn maint-icon-btn--download" title="Download all 4 reports (Excel)" aria-label="Download all reports">@include('partials.action-icons', ['name' => 'download'])</a>
                                        <form method="POST" action="{{ route('maintenance.archiveRecord', $row) }}" class="confirm-action inline" data-confirm-title="Archive this report?" data-confirm-message="You can find it later under Archived." data-confirm-text="Archive" data-cancel-text="Cancel" data-confirm-variant="warning" data-record="{{ $row->vehicle->vehicle_display_identifier }}">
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
                                <td colspan="7" class="px-6 py-10 text-center text-gray-500 text-sm">
                                    No maintenance records found.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
            @if($maintenances->hasPages())
                <div class="mt-5">{{ $maintenances->links() }}</div>
            @endif
</div>

@include('maintenance._report-defect-modal')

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

            </div>

            <div class="maint-modal__footer">
                <button type="button" onclick="closePaidModal()" class="maint-btn-cancel">Cancel</button>
                <button type="button" id="confirmDataBtn" class="maint-btn-confirm-data">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Confirm data is correct
                </button>
            </div>
        </form>
    </div>
</div>

<div id="paidReviewModal" class="maint-modal hidden" role="alertdialog" aria-modal="true" aria-labelledby="paidReviewModalTitle">
    <div class="maint-modal__backdrop" onclick="editPaidData()"></div>
    <div class="maint-modal__panel">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div>
                    <h3 id="paidReviewModalTitle" class="maint-modal__title">Confirm Payment Details</h3>
                    <p class="maint-modal__subtitle">Review the information before recording the payment.</p>
                </div>
                <button type="button" class="maint-modal__close" onclick="editPaidData()" aria-label="Close confirmation">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <div class="maint-modal__body">
            <div class="maint-modal__section maint-modal__review" aria-live="polite">
                <h4 class="maint-modal__section-title">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Data confirmed
                </h4>
                <dl class="maint-modal__review-dl" id="paidReviewContent"></dl>
            </div>
        </div>
        <div class="maint-modal__footer">
            <button type="button" onclick="editPaidData()" class="maint-btn-cancel">Edit data</button>
            <button type="submit" form="paidForm" id="paidFormSubmit" class="maint-btn-confirm" disabled>
                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Confirm payment &amp; download Excel
            </button>
        </div>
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
                'vehiclePlate'    => $m->vehicle->vehicle_display_identifier,
                'serviceProvider' => $m->service_provider ?? '',
                'totalCost'       => (float) ($m->total_cost ?? 0),
                'parts' => $m->parts->map(function ($p) {
                    return [
                        'partName' => $p->part_name,
                        'quantity' => (int) ($p->quantity ?? 0),
                        'cost'     => (float) ($p->cost ?? 0),
                    ];
                })->values(),
                'requestedParts' => $m->defectReport?->items->map(function ($item) {
                    $quantity = max(1, (int) ($item->quantity ?? 1));
                    $estimatedCost = $item->estimated_cost;

                    return [
                        'partName' => $item->particulars,
                        'quantity' => $quantity,
                        'unitPrice' => $estimatedCost !== null
                            ? round((float) $estimatedCost / $quantity, 2)
                            : 0,
                    ];
                })->values() ?? [],
                'receiptUrl' => $receiptDoc?->file_url,
            ],
        ];
    })->toArray();
@endphp
<script type="application/json" id="maintenanceDetailsDataSource">{!! json_encode($maintenanceDetailsData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script>
    const markPaidUrlTemplate = @json(url('/maintenance/__ID__/mark-paid'));
    let partIndex = 0;
    let paidDataConfirmed = false;
    let maintenanceDetailsData = JSON.parse(
        document.getElementById('maintenanceDetailsDataSource')?.textContent || '{}'
    );

    document.addEventListener('live-search:updated', function (event) {
        const refreshedDataSource = event.detail?.responseDocument?.getElementById('maintenanceDetailsDataSource');
        if (!refreshedDataSource) return;

        maintenanceDetailsData = JSON.parse(refreshedDataSource.textContent || '{}');
    });

    function appendMaintenancePartRow(target, part) {
        const qty = Number(part.quantity ?? 0);
        const cost = Number(part.cost ?? 0);
        const pricePerItem = qty > 0 ? (cost / qty) : cost;
        const values = [
            part.partName ?? '—',
            qty,
            `₱${pricePerItem.toFixed(2)}`,
            `₱${cost.toFixed(2)}`,
        ];
        const alignment = ['', ' text-right', ' text-right', ' text-right'];
        const row = document.createElement('tr');

        values.forEach((value, index) => {
            const cell = document.createElement('td');
            cell.className = `px-4 py-2 text-sm text-gray-900${alignment[index]}`;
            cell.textContent = value;
            row.appendChild(cell);
        });

        target.appendChild(row);
    }

    function renderMaintenanceReceipt(target, receiptUrl) {
        target.replaceChildren();
        if (!receiptUrl) {
            target.textContent = 'No receipt uploaded.';
            return;
        }

        let safeUrl;
        try {
            safeUrl = new URL(receiptUrl, window.location.origin);
            if (!['http:', 'https:'].includes(safeUrl.protocol)) throw new Error('Unsupported receipt URL protocol');
        } catch (error) {
            target.textContent = 'Receipt unavailable.';
            return;
        }

        const link = document.createElement('a');
        link.href = safeUrl.href;
        link.target = '_blank';
        link.rel = 'noopener';
        link.className = 'inline-flex items-center justify-center px-3 py-2 rounded-md border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50';
        link.textContent = 'View receipt';
        const wrapper = document.createElement('div');
        wrapper.className = 'flex items-center gap-2';
        wrapper.appendChild(link);
        target.appendChild(wrapper);
    }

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
            partsBody.replaceChildren();
            const parts = Array.isArray(data.parts) ? data.parts : [];

            if (parts.length === 0) {
                partsBody.replaceChildren();
                if (noPartsEl) noPartsEl.classList.remove('hidden');
            } else {
                if (noPartsEl) noPartsEl.classList.add('hidden');
                parts.forEach((part) => appendMaintenancePartRow(partsBody, part));
            }
        }

        if (receiptSection) renderMaintenanceReceipt(receiptSection, data.receiptUrl);

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeMaintenanceDetailsModal() {
        const modal = document.getElementById('maintenanceDetailsModal');
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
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

    function addPartRow(part = null) {
        document.getElementById('partsList').insertAdjacentHTML('beforeend', partRowHtml(partIndex));
        const row = document.querySelector(`#partsList .maint-part-row[data-index="${partIndex}"]`);
        partIndex++;
        if (row) {
            if (part) {
                row.querySelector('input[name*="[part_name]"]').value = part.partName || '';
                row.querySelector('.part-qty').value = Math.max(1, parseInt(part.quantity, 10) || 1);
                row.querySelector('.part-price').value = Math.max(0, Number(part.unitPrice) || 0).toFixed(2);
            }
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

    function resetPartsList(parts = []) {
        partIndex = 0;
        document.getElementById('partsList').innerHTML = '';

        if (Array.isArray(parts) && parts.length > 0) {
            parts.forEach((part) => addPartRow(part));
        } else {
            addPartRow();
        }
    }

    function resetPaidConfirmation() {
        paidDataConfirmed = false;
        document.getElementById('paidReviewModal').classList.add('hidden');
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
            showToast('Please select or add a service provider.', 'error');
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
            showToast('Add at least one part replaced.', 'error');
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
            showToast('Enter a name for each part.', 'error');
            return false;
        }
        return true;
    }

    function appendPaidReviewItem(target, label, value) {
        const wrapper = document.createElement('div');
        const term = document.createElement('dt');
        const description = document.createElement('dd');
        term.textContent = label;
        description.textContent = value;
        wrapper.append(term, description);
        target.appendChild(wrapper);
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
        const review = document.getElementById('paidReviewContent');
        review.replaceChildren();
        appendPaidReviewItem(review, 'Service provider', serviceProvider);
        appendPaidReviewItem(review, 'Total cost', `₱${parseFloat(totalCost).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`);
        appendPaidReviewItem(review, 'Receipt file', receiptName);

        const partsWrapper = document.createElement('div');
        const partsTerm = document.createElement('dt');
        const partsDescription = document.createElement('dd');
        const partsList = document.createElement('ul');
        partsTerm.textContent = 'Parts replaced';
        partsList.className = 'maint-modal__review-parts';
        parts.forEach((part) => {
            const item = document.createElement('li');
            item.textContent = part;
            partsList.appendChild(item);
        });
        partsDescription.appendChild(partsList);
        partsWrapper.append(partsTerm, partsDescription);
        review.appendChild(partsWrapper);
        appendPaidReviewItem(review, 'Excel reports', 'Pre-Maintenance, Post-Maintenance, Waste Material, Equipment Ledger (.xlsx)');
    }

    function confirmPaidData() {
        if (!validatePaidForm()) {
            return;
        }
        paidDataConfirmed = true;
        buildPaidReview();
        document.getElementById('paidReviewModal').classList.remove('hidden');
        document.getElementById('paidFormSubmit').disabled = false;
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
        const requestedParts = maintenanceDetailsData?.[id]?.requestedParts || [];
        resetPartsList(requestedParts);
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

    document.getElementById('confirmDataBtn').addEventListener('click', confirmPaidData);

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
        if (e.key !== 'Escape') return;

        const cameraModal = document.getElementById('imCameraModal');
        const reviewModal = document.getElementById('paidReviewModal');

        if (!cameraModal.classList.contains('hidden')) {
            closeCamera();
        } else if (!reviewModal.classList.contains('hidden')) {
            editPaidData();
        } else {
            closePaidModal();
        }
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
                showToast('Could not access camera. Please allow camera permission or use "Choose File" instead. ' + err.message, 'error');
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
@include('maintenance._job-order-download')

@endsection
