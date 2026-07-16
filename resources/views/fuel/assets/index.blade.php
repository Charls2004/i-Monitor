@extends('layouts.app')
@section('title', 'Managed Assets')

@section('content')
@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="im-page-header mb-6 flex flex-col md:flex-row md:items-center justify-between">
    <div class="im-page-header__intro mb-4 md:mb-0">
        <h2 class="text-2xl font-bold text-gray-900">Managed Assets</h2>
        <p class="text-sm text-gray-500">Select vehicles and machinery to manage fuel consumption.</p>
    </div>
    <div class="flex flex-wrap items-center gap-3">
        <button type="button" id="openAssignAssetModal" class="maint-btn-submit" style="background-color: #0369a1; border-color: #0369a1;">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="inline-block mr-1"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg> Add to Managed List
        </button>
        <button type="button" id="openAddAssetModal" class="maint-btn-submit">Add Vehicle / Machinery</button>
    </div>
</div>

@include('partials.list-filter-open', [
    'action' => route('fuel.assets.index'),
    'search' => $search ?? '',
    'searchPlaceholder' => 'Search plate, engine, serial...',
])
    <select name="category" onchange="this.form.submit()" class="im-filter-select">
        <option value="">All Categories</option>
        @foreach($categories as $cat)
            <option value="{{ $cat }}" {{ ($categoryFilter ?? '') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
        @endforeach
    </select>
    <select name="asset_type" onchange="this.form.submit()" class="im-filter-select">
        <option value="">All Types</option>
        <option value="vehicle" {{ ($assetTypeFilter ?? '') === 'vehicle' ? 'selected' : '' }}>Vehicles</option>
        <option value="machinery" {{ ($assetTypeFilter ?? '') === 'machinery' ? 'selected' : '' }}>Machinery</option>
    </select>
    <select name="sort" onchange="this.form.submit()" class="im-filter-select">
        <option value="identifier_asc" {{ ($sort ?? '') === 'identifier_asc' ? 'selected' : '' }}>Identifier A-Z</option>
        <option value="identifier_desc" {{ ($sort ?? '') === 'identifier_desc' ? 'selected' : '' }}>Identifier Z-A</option>
        <option value="category" {{ ($sort ?? '') === 'category' ? 'selected' : '' }}>Category</option>
    </select>
@include('partials.list-filter-close', [
    'action' => route('fuel.assets.index'),
    'search' => $search ?? '',
    'clearUrl' => route('fuel.assets.index'),
])

@if($categoryCounts->isNotEmpty())
<div class="flex flex-wrap gap-2 mb-6">
    @foreach($categoryCounts->sortKeys() as $category => $count)
        <span class="maint-badge maint-badge--info">{{ $category ?: 'Uncategorized' }}: {{ $count }}</span>
    @endforeach
</div>
@endif

<div class="w-full">
    <div class="maint-table-card" style="border: 1px solid #facc15;">
        <div class="maint-table-card__header" style="display: flex; flex-direction: column; align-items: flex-start; gap: 6px; background-color: #fefce8; border-bottom: 1px solid #facc15; border-radius: 0.5rem 0.5rem 0 0;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <h3 style="color: #ca8a04;">Your Managed Assets</h3>
                <span class="maint-badge maint-badge--info" style="background-color: #fef08a; color: #854d0e; border: none;">{{ $managedAssets->count() }}</span>
            </div>
            <div class="text-xs text-gray-500 flex items-center gap-1.5 font-normal">
                <span class="inline-block w-3 h-3 rounded-sm" style="background-color: #fefce8; border: 1px solid #facc15;"></span>
                <span>Highlighted rows indicate assets that are not yet categorized.</span>
            </div>
        </div>
        <div class="maint-table-card__scroll overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Vehicle Image</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Plate No.</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Model</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Type of Vehicle</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Assigned To</th>
                        <th class="px-4 py-2 text-right text-xs font-medium uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($managedAssets as $asset)
                        @php
                            $recentRecords = $asset->fuelRecords()
                                ->with(['tripTicket', 'withdrawalSlip'])
                                ->where('user_id', auth()->id())
                                ->orderByDesc('transaction_date')
                                ->orderByDesc('created_at')
                                ->take(5)
                                ->get();
                            $assetJson = json_encode([
                                'identifier'   => $asset->fuel_identifier,
                                'model'        => $asset->classification_model ?? '—',
                                'type'         => ucwords(str_replace('_', ' ', $asset->specific_vehicle_type ?? $asset->vehicle_type ?? '—')),
                                'category'     => $asset->fuel_service_category ?? '—',
                                'assigned_to'  => $asset->assigned_to ?? '—',
                                'plate'        => $asset->plate_number ?? '—',
                                'engine'       => $asset->engine_number ?? '—',
                                'serial'       => $asset->serial_number ?? '—',
                                'image'        => $asset->image_url,
                                'history'      => $recentRecords->map(fn($r) => [
                                    'date'          => $r->transaction_date?->format('M d, Y') ?? '—',
                                    'driver'        => $r->tripTicket?->driver_name ?? '—',
                                    'liters'        => number_format($r->liters, 2),
                                    'amount'        => number_format($r->expense_amount, 2),
                                    'places'        => $r->tripTicket?->places_visited ?? '—',
                                    'purpose'       => $r->tripTicket?->purpose ?? '—',
                                    'distance'      => $r->tripTicket?->approx_distance ? number_format($r->tripTicket->approx_distance, 2).' km' : '—',
                                    'departure'     => $r->tripTicket?->time_departure_office ?? '—',
                                    'arrival'       => $r->tripTicket?->time_arrival_office ?? '—',
                                    'issued_by'     => $r->withdrawalSlip?->issued_by ?? $r->tripTicket?->issued_by_office ?? '—',
                                    'slip_number'   => $r->withdrawalSlip?->slip_number ?? '—',
                                ])->values()->all(),
                            ]);
                        @endphp
                        @php
                            $isUncategorized = empty($asset->fuel_service_category);
                        @endphp
                        <tr @if($isUncategorized) style="background-color: #fefce8; border-left: 4px solid #facc15;" title="Uncategorized Asset" @endif>
                            <td class="px-4 py-3">
                                @if($asset->image_url)
                                    <img src="{{ $asset->image_url }}" alt="Vehicle Image" class="w-12 h-12 object-cover rounded" />
                                @else
                                    <span class="inline-block w-12 h-12 bg-gray-200 rounded flex items-center justify-center text-xs text-gray-500">No Image</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm font-medium">{{ $asset->fuel_identifier }}</td>
                            <td class="px-4 py-3 text-sm">{{ $asset->classification_model ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm capitalize">{{ $asset->specific_vehicle_type ?? $asset->vehicle_type ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm">{{ $asset->assigned_to ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="maint-row-actions justify-end">
                                    <button type="button" class="maint-icon-btn maint-icon-btn--doc" title="View Details"
                                        onclick="openAssetDetail(this)"
                                        data-asset='{{ $assetJson }}'>
                                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                    <a href="{{ route('fuel.assets.edit', $asset) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit">@include('partials.action-icons', ['name' => 'edit'])</a>
                                    <form method="POST" action="{{ route('fuel.assets.unassign', $asset) }}" class="confirm-action inline"
                                        data-title="Remove from Managed List"
                                        data-message="Remove this asset from your managed list? Fuel history will be preserved."
                                        data-confirm-text="Remove">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="maint-icon-btn maint-icon-btn--delete" title="Remove from list">@include('partials.action-icons', ['name' => 'delete'])</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-sm text-gray-500 text-center">No managed assets. Select from available assets below.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    </div>
</div>
</div>

<script>
function filterAvailableAssets() {
    const q = document.getElementById('availableSearch').value.toLowerCase();
    document.querySelectorAll('tr[data-search]').forEach(row => {
        row.style.display = row.dataset.search.includes(q) ? '' : 'none';
    });
}
function selectAllVisible() {
    document.querySelectorAll('tr[data-search]').forEach(row => {
        if (row.style.display !== 'none') {
            const cb = row.querySelector('.asset-checkbox');
            if (cb) cb.checked = true;
        }
    });
}
function clearSelection() {
    document.querySelectorAll('.asset-checkbox').forEach(cb => cb.checked = false);
}

document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('addAssetModal');
    const openBtn = document.getElementById('openAddAssetModal');
    const closeBtn = document.getElementById('closeAddAssetModal');
    const cancelBtn = document.getElementById('cancelAddAssetModal');
    const backdrop = document.getElementById('addAssetBackdrop');

    const assignModal = document.getElementById('assignAssetModal');
    const openAssignBtn = document.getElementById('openAssignAssetModal');
    const closeAssignBtn = document.getElementById('closeAssignAssetModal');
    const cancelAssignBtn = document.getElementById('cancelAssignAssetModal');
    const assignBackdrop = document.getElementById('assignAssetBackdrop');

    function openModal() { modal.classList.remove('hidden'); }
    function closeModal() { modal.classList.add('hidden'); }

    function openAssign() { assignModal.classList.remove('hidden'); }
    function closeAssign() { assignModal.classList.add('hidden'); }

    if (openBtn) openBtn.addEventListener('click', openModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (backdrop) backdrop.addEventListener('click', closeModal);

    if (openAssignBtn) openAssignBtn.addEventListener('click', openAssign);
    if (closeAssignBtn) closeAssignBtn.addEventListener('click', closeAssign);
    if (cancelAssignBtn) cancelAssignBtn.addEventListener('click', closeAssign);
    if (assignBackdrop) assignBackdrop.addEventListener('click', closeAssign);
    
    @if($errors->any())
        openModal();
    @endif
});

function toggleMachineryFields() {
    const catInput = document.querySelector('input[name="fuel_service_category"]');
    const cat = catInput ? catInput.value : '';
    const isMachinery = cat === 'Machinery';
    const plateField = document.getElementById('plateField');
    if(plateField) plateField.style.display = isMachinery ? 'none' : '';
    const vehicleType = document.getElementById('vehicleType');
    if (isMachinery && vehicleType) {
        vehicleType.value = 'floater';
    }
}
toggleMachineryFields();

document.addEventListener('change', function(e) {
    if (e.target && e.target.name === 'fuel_service_category') {
        toggleMachineryFields();
    }
});

// ---- Asset Detail Modal ----
function openAssetDetail(btn) {
    const data = JSON.parse(btn.getAttribute('data-asset'));
    const modal = document.getElementById('assetDetailModal');

    // Header
    document.getElementById('adm_identifier').textContent = data.identifier;
    document.getElementById('adm_category').textContent = data.category;

    // Image
    const imgEl = document.getElementById('adm_image');
    const imgWrap = document.getElementById('adm_image_wrap');
    if (data.image) {
        imgEl.src = data.image;
        imgWrap.classList.remove('hidden');
    } else {
        imgWrap.classList.add('hidden');
    }

    // Info grid
    document.getElementById('adm_model').textContent = data.model;
    document.getElementById('adm_type').textContent = data.type;
    document.getElementById('adm_plate').textContent = data.plate;
    document.getElementById('adm_engine').textContent = data.engine;
    document.getElementById('adm_serial').textContent = data.serial;
    document.getElementById('adm_assigned').textContent = data.assigned_to;

    // History
    const tbody = document.getElementById('adm_history_body');
    const empty = document.getElementById('adm_history_empty');
    tbody.innerHTML = '';

    if (!data.history || data.history.length === 0) {
        empty.classList.remove('hidden');
    } else {
        empty.classList.add('hidden');
        data.history.forEach(function(r) {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-gray-50/60 transition-colors';
            tr.innerHTML = `
                <td class="px-3 py-2.5">
                    <div class="text-xs font-semibold text-gray-800">${r.date}</div>
                    <div class="text-[10px] text-gray-400">Slip: ${r.slip_number}</div>
                </td>
                <td class="px-3 py-2.5">
                    <div class="text-xs font-semibold text-blue-700">${r.driver}</div>
                    <div class="text-[10px] text-gray-400">${r.issued_by !== '—' ? 'Issued by: ' + r.issued_by : ''}</div>
                </td>
                <td class="px-3 py-2.5 text-center">
                    <span class="inline-flex items-center gap-0.5 text-xs font-bold text-emerald-700">${r.liters} L</span>
                    <div class="text-[10px] text-gray-500">₱${r.amount}</div>
                </td>
                <td class="px-3 py-2.5">
                    <div class="text-xs text-gray-700 leading-snug">${r.places}</div>
                    <div class="text-[10px] text-gray-500 italic">${r.purpose}</div>
                </td>
                <td class="px-3 py-2.5">
                    <div class="text-xs text-gray-700">${r.distance}</div>
                    <div class="text-[10px] text-gray-400">${r.departure !== '—' ? r.departure + ' – ' + r.arrival : '—'}</div>
                </td>
            `;
            tbody.appendChild(tr);
        });
    }

    modal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}

function closeAssetDetail() {
    document.getElementById('assetDetailModal').classList.add('hidden');
    document.body.style.overflow = '';
}
</script>

<div id="addAssetModal" class="maint-modal hidden" role="dialog" aria-modal="true">
    <div class="maint-modal__backdrop" id="addAssetBackdrop"></div>
    <div class="maint-modal__panel" style="max-width: 40rem;">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div class="maint-modal__header-main">
                    <h3 class="maint-modal__title">Add Vehicle or Machinery</h3>
                    <p class="maint-modal__subtitle">New assets are automatically added to your managed list.</p>
                </div>
                <button type="button" id="closeAddAssetModal" class="maint-modal__close" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <form method="POST" action="{{ route('fuel.assets.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="maint-modal__body" style="max-height: 60vh; overflow-y: auto;">
                <div class="space-y-4">
                    @include('vehicles._managed_option_field', [
                        'name' => 'fuel_service_category',
                        'id' => 'fuelCategory',
                        'label' => 'Fuel Service Category',
                        'required' => true,
                        'category' => 'fuel_service_category',
                        'options' => $categories,
                        'value' => old('fuel_service_category'),
                        'placeholder' => 'Select category',
                        'inputPlaceholder' => 'Add a new category',
                    ])
                    <div class="maint-field" id="plateField">
                        <label class="maint-field__label">Plate Number</label>
                        <div class="maint-field__box"><input type="text" name="plate_number" value="{{ old('plate_number') }}"></div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Vehicle Type *</label>
                        <div class="maint-field__box maint-field__box--plain">
                            <select name="vehicle_type" id="vehicleType" class="w-full">
                                <option value="four_wheels" {{ old('vehicle_type') === 'four_wheels' ? 'selected' : '' }}>Four Wheels</option>
                                <option value="motorcycle" {{ old('vehicle_type') === 'motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                                <option value="floater" {{ old('vehicle_type') === 'floater' ? 'selected' : '' }}>Floater / Heavy Equipment</option>
                            </select>
                        </div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Specific Vehicle Type</label>
                        <div class="maint-field__box"><input type="text" name="specific_vehicle_type" value="{{ old('specific_vehicle_type') }}"></div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Classification / Model *</label>
                        <div class="maint-field__box"><input type="text" name="classification_model" value="{{ old('classification_model') }}" required></div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Assigned Office / Department *</label>
                        <div class="maint-field__box"><input type="text" name="assigned_to" value="{{ old('assigned_to') }}" required></div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4" id="machineryIds">
                        <div class="maint-field">
                            <label class="maint-field__label">Engine Number</label>
                            <div class="maint-field__box"><input type="text" name="engine_number" value="{{ old('engine_number') }}"></div>
                        </div>
                        <div class="maint-field">
                            <label class="maint-field__label">Serial Number</label>
                            <div class="maint-field__box"><input type="text" name="serial_number" value="{{ old('serial_number') }}"></div>
                        </div>
                        <div class="maint-field">
                            <label class="maint-field__label">Body Number</label>
                            <div class="maint-field__box"><input type="text" name="body_number" value="{{ old('body_number') }}"></div>
                        </div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Specifications</label>
                        <div class="maint-field__box"><input type="text" name="specifications" value="{{ old('specifications') }}"></div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Status *</label>
                        <div class="maint-field__box maint-field__box--plain">
                            <select name="status" required class="w-full">
                                <option value="serviceable" {{ old('status', 'serviceable') === 'serviceable' ? 'selected' : '' }}>Serviceable</option>
                                <option value="unserviceable" {{ old('status') === 'unserviceable' ? 'selected' : '' }}>Unserviceable</option>
                            </select>
                        </div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Remarks</label>
                        <div class="maint-field__box"><textarea name="remarks" rows="2">{{ old('remarks') }}</textarea></div>
                    </div>
                    @include('vehicles._document_upload_field', [
                        'name' => 'image',
                        'label' => 'Vehicle / Machinery Photo',
                        'allowPdf' => false,
                    ])
                </div>
            </div>
            <div class="maint-modal__footer">
                <button type="button" id="cancelAddAssetModal" class="maint-btn-cancel">Cancel</button>
                <button type="submit" class="maint-btn-confirm">Create Asset</button>
            </div>
        </form>
    </div>
</div>

{{-- ====== Assign Asset Modal ====== --}}
<div id="assignAssetModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-labelledby="assign_title">
    <div class="maint-modal__backdrop" id="assignAssetBackdrop"></div>
    <div class="maint-modal__panel" style="max-width: 48rem; width:100%;">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div class="maint-modal__header-main">
                    <h3 id="assign_title" class="maint-modal__title flex items-center gap-2">
                        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="text-blue-500"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                        <span>Add to Managed List</span>
                    </h3>
                    <p class="maint-modal__subtitle">Search and select multiple existing assets.</p>
                </div>
                <button type="button" id="closeAssignAssetModal" class="maint-modal__close" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <form method="POST" action="{{ route('fuel.assets.assign') }}" id="assignAssetsForm">
            @csrf
            <div class="maint-modal__body" style="max-height: 70vh; overflow-y: auto;">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
                    <div class="relative w-full sm:max-w-md">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                            <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                        <input type="text" id="availableSearch" placeholder="Filter visible results..." class="w-full h-9 rounded-md border border-gray-300 bg-white pl-9 pr-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" onkeyup="filterAvailableAssets()">
                    </div>
                    <div class="flex gap-2 shrink-0">
                        <button type="button" onclick="selectAllVisible()" class="maint-btn-action text-sm py-1.5 px-3">Select All Visible</button>
                        <button type="button" onclick="clearSelection()" class="maint-btn-cancel text-sm py-1.5 px-3">Clear Selection</button>
                    </div>
                </div>
                <div class="maint-table-card border border-gray-200 shadow-sm">
                    <div class="maint-table-card__scroll overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Select</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Vehicle Image</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Plate No.</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Model</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Type of Vehicle</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($availableAssets as $asset)
                                    <tr data-search="{{ strtolower($asset->fuel_identifier . ' ' . ($asset->fuel_service_category ?? '') . ' ' . $asset->classification_model . ' ' . ($asset->specific_vehicle_type ?? $asset->vehicle_type) . ' ' . $asset->assigned_to) }}">
                                        <td class="px-4 py-3 text-center align-middle">
                                            <input type="checkbox" name="vehicle_ids[]" value="{{ $asset->vehicle_id }}" class="asset-checkbox w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                        </td>
                                        <td class="px-4 py-3">
                                            @if($asset->image_url)
                                                <img src="{{ $asset->image_url }}" alt="Vehicle Image" class="w-10 h-10 object-cover rounded" />
                                            @else
                                                <span class="inline-block w-10 h-10 bg-gray-200 rounded flex items-center justify-center text-[10px] text-gray-500">No Img</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-sm font-medium">{{ $asset->fuel_identifier }}</td>
                                        <td class="px-4 py-3 text-sm">{{ $asset->classification_model ?? '—' }}</td>
                                        <td class="px-4 py-3 text-sm capitalize">{{ $asset->specific_vehicle_type ?? $asset->vehicle_type ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-4 text-sm text-gray-500 text-center">No additional assets available to assign.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="maint-modal__footer" style="display: flex; justify-content: flex-end; gap: 0.75rem; align-items: center;">
                <button type="button" id="cancelAssignAssetModal" class="maint-btn-cancel">Cancel</button>
                @if($availableAssets->isNotEmpty())
                    <button type="submit" class="maint-btn-confirm px-6">Add Selected</button>
                @endif
            </div>
        </form>
    </div>
</div>
{{-- ====== Asset Detail Modal ====== --}}
<div id="assetDetailModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-labelledby="adm_title">
    <div class="maint-modal__backdrop" onclick="closeAssetDetail()"></div>
    <div class="maint-modal__panel" style="max-width: 58rem; width:100%;">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div class="maint-modal__header-main">
                    <h3 id="adm_title" class="maint-modal__title flex items-center gap-2">
                        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="text-blue-500"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <span id="adm_identifier">Asset Details</span>
                    </h3>
                    <p class="maint-modal__subtitle" id="adm_category"></p>
                </div>
                <button type="button" onclick="closeAssetDetail()" class="maint-modal__close" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <div class="maint-modal__body" style="max-height: 75vh; overflow-y: auto;">
            {{-- Asset Info --}}
            <div class="flex gap-4 mb-5 pb-4 border-b border-gray-100">
                <div id="adm_image_wrap" class="hidden flex-shrink-0">
                    <img id="adm_image" src="" alt="Asset" class="w-14 h-14 object-cover rounded-lg border border-gray-200 shadow-sm">
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-6 gap-y-2 flex-1">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">Model</p>
                        <p id="adm_model" class="text-sm font-semibold text-gray-800"></p>
                    </div>
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">Type</p>
                        <p id="adm_type" class="text-sm font-semibold text-gray-800"></p>
                    </div>
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">Plate / ID</p>
                        <p id="adm_plate" class="text-sm font-semibold text-gray-800"></p>
                    </div>
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">Engine No.</p>
                        <p id="adm_engine" class="text-sm font-semibold text-gray-800"></p>
                    </div>
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">Serial No.</p>
                        <p id="adm_serial" class="text-sm font-semibold text-gray-800"></p>
                    </div>
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wider text-gray-400">Assigned To</p>
                        <p id="adm_assigned" class="text-sm font-semibold text-gray-800"></p>
                    </div>
                </div>
            </div>

            {{-- History Table --}}
            <div>
                <h4 class="text-sm font-bold text-gray-700 mb-3 flex items-center gap-1.5">
                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    Recent Fuel Transactions (last 5)
                </h4>
                <div class="overflow-x-auto rounded-lg border border-gray-100">
                    <table class="min-w-full divide-y divide-gray-100 text-xs">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold uppercase tracking-wider text-gray-500">Date</th>
                                <th class="px-3 py-2 text-left font-semibold uppercase tracking-wider text-gray-500">Driver</th>
                                <th class="px-3 py-2 text-center font-semibold uppercase tracking-wider text-gray-500">Issued</th>
                                <th class="px-3 py-2 text-left font-semibold uppercase tracking-wider text-gray-500">Destination / Purpose</th>
                                <th class="px-3 py-2 text-left font-semibold uppercase tracking-wider text-gray-500">Travel</th>
                            </tr>
                        </thead>
                        <tbody id="adm_history_body" class="bg-white divide-y divide-gray-50"></tbody>
                    </table>
                    <p id="adm_history_empty" class="hidden text-center text-xs text-gray-400 py-6">No fuel transactions recorded for this asset yet.</p>
                </div>
            </div>
        </div>

        <div class="maint-modal__footer">
            <button type="button" onclick="closeAssetDetail()" class="maint-btn-cancel">Close</button>
        </div>
    </div>
</div>

@include('vehicles._document_upload_style')
@include('vehicles._managed_option_script')
<script>
document.addEventListener('click', function(e) {
    const btn = e.target.closest('[data-file-action]');
    if (!btn) return;
    const action = btn.dataset.fileAction;
    const targetName = btn.dataset.fileTarget;
    // In index, we might have multiple forms (e.g. Add modal), so we find the input within the closest form
    const form = btn.closest('form');
    if (!form) return;
    const input = form.querySelector(`input[type="file"][name="${targetName}"]`);
    if (!input) return;

    if (action === 'upload') {
        input.removeAttribute('capture');
        input.click();
    } else if (action === 'camera') {
        input.setAttribute('capture', 'environment');
        input.click();
    } else if (action === 'remove') {
        input.value = '';
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }
});

document.addEventListener('change', function(e) {
    if (e.target.type === 'file' && e.target.closest('.maint-file-zone')) {
        const zone = e.target.closest('.maint-file-zone');
        const preview = zone.querySelector('.maint-file-preview');
        const pick = zone.querySelector('.maint-file-pick');
        const img = zone.querySelector('.maint-file-preview__img');
        const filename = zone.querySelector('.maint-file-preview__filename');
        const replaceHint = zone.querySelector('.maint-file-zone__replace-hint');
        const nameHint = zone.querySelector('.maint-file-zone__name');

        if (e.target.files && e.target.files[0]) {
            const file = e.target.files[0];
            if (pick) pick.classList.add('hidden');
            if (preview) preview.classList.remove('hidden');
            if (replaceHint) replaceHint.classList.remove('hidden');
            if (nameHint) nameHint.classList.add('hidden');
            if (filename) filename.textContent = file.name;

            if (file.type.startsWith('image/') && img) {
                const reader = new FileReader();
                reader.onload = function(evt) {
                    img.src = evt.target.result;
                    img.classList.remove('hidden');
                    const fileIcon = zone.querySelector('.maint-file-preview__file');
                    if (fileIcon) fileIcon.classList.add('hidden');
                }
                reader.readAsDataURL(file);
            } else {
                if (img) img.classList.add('hidden');
                const fileIcon = zone.querySelector('.maint-file-preview__file');
                if (fileIcon) fileIcon.classList.remove('hidden');
            }
        } else {
            if (pick) pick.classList.remove('hidden');
            if (preview) preview.classList.add('hidden');
            if (replaceHint) replaceHint.classList.add('hidden');
            if (nameHint) {
                nameHint.classList.remove('hidden');
                nameHint.textContent = 'No file chosen';
            }
            if (img) img.src = '';
        }
    }
});
</script>
@endsection
