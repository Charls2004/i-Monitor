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
    @include('partials.list-filter-close', [
        'action' => route('maintenance.index'),
        'search' => $search ?? '',
        'clearUrl' => route('maintenance.index'),
        'showArchiveButton' => true,
        'archiveRoute' => route('maintenance.archive'),
        'archiveLabel' => 'Maintenance Archive',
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
                    <div class="maint-file-zone">
                        <input type="file" name="document" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                </div>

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
                                                class="maint-icon-btn maint-icon-btn--pay"
                                                title="Mark as paid"
                                                aria-label="Mark paid — {{ $row->vehicle->plate_number ?? 'Unknown' }}"
                                                onclick="openPaidModal({{ $row->maintenance_id }}, @js($row->vehicle->plate_number ?? 'Unknown'))">
                                            @include('partials.action-icons', ['name' => 'pay'])
                                        </button>
                                        <button type="button" class="maint-icon-btn" style="opacity: 0.4; cursor: not-allowed;" title="Only paid records can be archived" disabled>
                                            @include('partials.action-icons', ['name' => 'archive'])
                                        </button>
                                    @else
                                        <a href="{{ route('maintenance.export', $row) }}" class="maint-icon-btn maint-icon-btn--download" title="Download all 4 reports (Excel)" aria-label="Download all reports">@include('partials.action-icons', ['name' => 'download'])</a>
                                        <form method="POST" action="{{ route('maintenance.archiveRecord', $row) }}" class="confirm-action inline" data-title="Archive Maintenance Record" data-message="Are you sure you want to archive this paid maintenance record?" data-confirm-text="Archive" data-record="{{ $row->vehicle->plate_number ?? 'Record' }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="maint-icon-btn maint-icon-btn--unserviceable" title="Archive record">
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
                    <div class="maint-receipt-zone">
                        <input type="file" name="receipt" id="paidReceipt" accept=".jpg,.jpeg,.png,.pdf" required>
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


@endsection

@section('scripts')
@php
    $maintenanceDetailsData = $maintenances->mapWithKeys(function ($m) {
        $receiptDoc = $m->documents?->first();

        return [
            $m->maintenance_id => [
                'vehiclePlate' => $m->vehicle->plate_number ?? 'Unknown',
                'totalCost' => (float) ($m->total_cost ?? 0),
                'parts' => $m->parts->map(function ($p) {
                    return [
                        'partName' => $p->part_name,
                        'quantity' => (int) ($p->quantity ?? 0),
                        'cost' => (float) ($p->cost ?? 0),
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

        if (titleSub) titleSub.textContent = `Vehicle: ${data.vehiclePlate}`;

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
        if (e.key === 'Escape') { closePaidModal(); closeDeleteModal(); }
    });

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
@endsection
