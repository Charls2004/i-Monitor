@extends('layouts.app')
@section('title', 'Maintenance Archive')

@section('content')
@if(session('error'))
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
@endif
@if(session('success'))
    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
@endif

{{-- Navy page header — matches Dashboard design system --}}
<div class="im-navy-page-header">
    <div>
        <h2 class="im-navy-page-header__title">Maintenance Archive</h2>
        <p class="im-navy-page-header__sub">Manage and restore archived maintenance records.</p>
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
        <a href="{{ route('maintenance.index') }}" class="w-full sm:w-auto maint-btn-inline flex items-center justify-center gap-1.5" style="background: linear-gradient(180deg, #475569 0%, #334155 100%); box-shadow: 0 2px 8px rgba(71, 85, 105, 0.35);">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Back to Directory
        </a>

        <div class="w-full sm:w-auto flex-1 sm:flex-none">
            @include('partials.list-filter-open', [
                'action' => route('maintenance.archive'),
                'search' => $search ?? '',
                'searchPlaceholder' => 'Search plate or ID...',
                'wide' => true,
                'liveSearch' => true,
                'liveSearchResults' => '#maintenanceArchiveLiveResults',
                'liveSearchDefaults' => ['sort' => 'latest', 'date_from' => '', 'date_to' => '', 'service_provider' => ''],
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
                <label class="flex flex-col gap-1 text-xs font-semibold text-gray-600">
                    <span>Date From</span>
                    <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}" class="im-filter-select" aria-label="Maintenance date from">
                </label>
                <label class="flex flex-col gap-1 text-xs font-semibold text-gray-600">
                    <span>Date To</span>
                    <input type="date" name="date_to" value="{{ $dateTo ?? '' }}" class="im-filter-select" aria-label="Maintenance date to">
                </label>
                <select name="service_provider" class="im-filter-select" aria-label="Service provider">
                    <option value="">All Service Providers</option>
                    @foreach($serviceProviders as $provider)
                        <option value="{{ $provider }}" @selected(($serviceProvider ?? '') === $provider)>{{ $provider }}</option>
                    @endforeach
                </select>
            @include('partials.list-filter-close', [
                'action' => route('maintenance.archive'),
                'search' => $search ?? '',
                'clearUrl' => route('maintenance.archive'),
                'hasActiveFilters' => filled($dateFrom ?? '') || filled($dateTo ?? '') || filled($serviceProvider ?? '') || (($sort ?? 'latest') !== 'latest'),
                'liveSearch' => true,
            ])
        </div>
    </div>
</div>


<div id="maintenanceArchiveLiveResults" class="maint-table-card">
    <div class="maint-table-card__header">
        <div>
            <h3>Archived Maintenance Records</h3>
            <p>Restored records can be resumed for active tracking</p>
        </div>
        <span class="maint-badge maint-badge--info">{{ $maintenances->total() }} archived</span>
    </div>
    <div class="maint-table-card__scroll overflow-x-auto w-full">
        <table class="im-mobile-cards min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Details</th>
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200 text-gray-500">
                @foreach($maintenances as $row)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td data-label="Vehicle" class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-semibold text-gray-900 break-words">{{ $row->vehicle->vehicle_display_identifier ?? '—' }}</div>
                        </td>
                        <td data-label="Details" class="px-6 py-4 im-table-wrap-cell">
                            <div class="text-sm text-gray-900 line-clamp-2 max-w-xs" title="{{ $row->description }}">{{ Str::limit($row->description, 60) }}</div>
                            @if($row->is_paid)
                                <div class="text-xs font-medium text-emerald-700 mt-0.5">₱{{ number_format($row->total_cost, 2) }}</div>
                            @endif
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
                            @endif
                        </td>
                        <td data-label="Actions" class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="maint-row-actions">
                                <button type="button"
                                        class="maint-icon-btn maint-icon-btn--view"
                                        title="View details"
                                        aria-label="View details for {{ $row->vehicle->vehicle_display_identifier ?? 'Unknown' }}"
                                        onclick="openMaintenanceDetailsModal({{ $row->maintenance_id }})">
                                    @include('partials.action-icons', ['name' => 'view'])
                                </button>
                                @if($row->is_paid)
                                    <a href="{{ route('maintenance.export', $row) }}" class="maint-icon-btn maint-icon-btn--download" title="Download all 4 reports (Excel)" aria-label="Download all reports">@include('partials.action-icons', ['name' => 'download'])</a>
                                @endif
                                <form method="POST" action="{{ route('maintenance.restore', $row) }}" class="confirm-action inline" data-confirm-title="Restore this report?" data-confirm-message="It will return to the active maintenance list." data-confirm-text="Restore" data-cancel-text="Cancel" data-confirm-variant="success" data-record="{{ $row->vehicle->vehicle_display_identifier ?? 'Record' }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="maint-icon-btn maint-icon-btn--restore" title="Restore record" aria-label="Restore record">
                                        @include('partials.action-icons', ['name' => 'serviceable'])
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                @if($maintenances->isEmpty())
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-gray-400 text-sm">
                            No archived maintenance records found.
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
                'vehiclePlate' => $m->vehicle->vehicle_display_identifier ?? 'Unknown',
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
<script type="application/json" id="maintenanceArchiveDetailsDataSource">{!! json_encode($maintenanceDetailsData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
<script>
    let maintenanceDetailsData = JSON.parse(
        document.getElementById('maintenanceArchiveDetailsDataSource')?.textContent || '{}'
    );

    document.addEventListener('live-search:updated', function (event) {
        const refreshedDataSource = event.detail?.responseDocument?.getElementById('maintenanceArchiveDetailsDataSource');
        if (!refreshedDataSource) return;

        maintenanceDetailsData = JSON.parse(refreshedDataSource.textContent || '{}');
    });

    function appendArchivedMaintenancePartRow(target, part) {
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

    function renderArchivedMaintenanceReceipt(target, receiptUrl) {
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

        if (titleSub) titleSub.textContent = `Vehicle: ${data.vehiclePlate}`;

        if (totalCostEl) totalCostEl.textContent = `₱${Number(data.totalCost).toFixed(2)}`;

        if (partsBody) {
            partsBody.replaceChildren();
            const parts = Array.isArray(data.parts) ? data.parts : [];

            if (parts.length === 0) {
                partsBody.replaceChildren();
                if (noPartsEl) noPartsEl.classList.remove('hidden');
            } else {
                if (noPartsEl) noPartsEl.classList.add('hidden');
                parts.forEach((part) => appendArchivedMaintenancePartRow(partsBody, part));
            }
        }

        if (receiptSection) renderArchivedMaintenanceReceipt(receiptSection, data.receiptUrl);

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeMaintenanceDetailsModal() {
        const modal = document.getElementById('maintenanceDetailsModal');
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { closeMaintenanceDetailsModal(); }
    });
</script>
@endsection
