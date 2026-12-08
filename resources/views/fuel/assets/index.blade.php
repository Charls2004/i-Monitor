@extends('layouts.app')
@section('title', 'Managed Assets')

@section('page_css')
<style>
    .fuel-asset-category-filter { text-decoration: none; cursor: pointer; }
    .fuel-asset-category-filter:hover { filter: brightness(0.95); }
    .fuel-asset-category-filter:focus-visible { outline: 2px solid #2563eb; outline-offset: 3px; }
    .fuel-asset-category-filter[aria-current="page"] { background: #1e3a5f; border-color: #1e3a5f; color: #fff; }
</style>
@endsection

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
    <div class="flex flex-nowrap items-center gap-2">
        <button type="button" id="openAssignAssetModal" class="maint-btn-submit" style="background-color: #0369a1; border-color: #0369a1; white-space: nowrap;">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="inline-block mr-1"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg> Add to Managed List
        </button>
        {{-- Temporarily hidden; keep the button and modal available for later. --}}
        <button type="button" id="openAddAssetModal" class="maint-btn-submit" hidden style="display: none !important; white-space: nowrap;">Add Machinery</button>
    </div>
</div>

@php
    $uncategorizedAssets = $managedAssets->filter(fn($a) => empty($a->fuel_service_category))->values();
@endphp

{{-- Filter bar + Manage Uncategorized button in one row --}}
<div class="flex items-center gap-2 mb-4" style="flex-wrap: nowrap;">
    <div style="flex: 1; min-width: 0;">
        @include('partials.list-filter-open', [
            'action' => route('fuel.assets.index'),
            'search' => $search ?? '',
            'searchPlaceholder' => 'Search plate, engine, serial...',
        ])
            <select name="category" onchange="this.form.submit()" class="im-filter-select">
                <option value="">All Categories</option>
                <option value="__uncategorized" @selected(($categoryFilter ?? '') === '__uncategorized')>Uncategorized</option>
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
    </div>
    @php
        $archivedCount = auth()->user()->managedFuelAssets()->where('status', 'unserviceable')->count();
    @endphp
    <a href="{{ route('fuel.assets.archived') }}"
       class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md text-sm font-semibold flex-shrink-0"
       style="background-color: #f1f5f9; color: #475569; border: 1.5px solid #cbd5e1; text-decoration:none; white-space:nowrap; transition: background 0.15s;"
       title="View archived assets">
        <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
        </svg>
        Archived Assets
        @if($archivedCount > 0)
            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full text-xs font-bold" style="background:#475569;color:#fff;">{{ $archivedCount }}</span>
        @endif
    </a>
    @if($uncategorizedAssets->isNotEmpty())
        <button type="button" id="openUncategorizedModal"
            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-md text-sm font-semibold flex-shrink-0"
            style="background-color: #fef9c3; color: #92400e; border: 1.5px solid #fbbf24; cursor:pointer; transition: background 0.15s; white-space:nowrap;"
            title="Manage uncategorized vehicles">
            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Manage Uncategorized
            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full text-xs font-bold" style="background:#fbbf24; color:#78350f;">{{ $uncategorizedAssets->count() }}</span>
        </button>
    @endif
</div>

{{-- Category filters preserve the search, asset type, and sort selection. --}}
<nav class="flex flex-wrap gap-2 mb-4 items-center" aria-label="Managed asset categories">
    <a href="{{ route('fuel.assets.index', request()->except(['category', 'page'])) }}"
       class="maint-badge maint-badge--info fuel-asset-category-filter" @if(blank($categoryFilter)) aria-current="page" @endif>All: {{ $categoryCounts->sum() }}</a>
    @foreach($categoryCounts->sortKeys() as $category => $count)
        @php
            $categoryValue = $category === '' ? '__uncategorized' : $category;
        @endphp
        <a href="{{ route('fuel.assets.index', array_merge(request()->except(['category', 'page']), ['category' => $categoryValue])) }}"
           class="maint-badge maint-badge--info fuel-asset-category-filter" @if(($categoryFilter ?? '') === $categoryValue) aria-current="page" @endif>{{ $category ?: 'Uncategorized' }}: {{ $count }}</a>
    @endforeach
</nav>

<div class="w-full">
    <div class="maint-table-card" style="border: 1px solid #93b4d8;">
        <div class="maint-table-card__header" style="display: flex; flex-direction: column; align-items: flex-start; gap: 6px; background: #1E3A5F !important; color: #fff; border-bottom: 1px solid #93b4d8; border-radius: 0.5rem 0.5rem 0 0;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <h3 style="color: #fff !important;">Your Managed Assets</h3>
                <span class="maint-badge maint-badge--info" style="background-color: #dbeafe; color: #1e3a5f; border: none;">{{ $managedAssets->count() }}</span>
            </div>
            <div class="text-xs text-gray-300 flex items-center gap-1.5 font-normal">
                <span class="inline-block w-3 h-3 rounded-sm" style="background-color: #eaf3ff; border: 1px solid #3b6fa8;"></span>
                <span>Highlighted rows indicate assets that are not yet categorized.</span>
            </div>
        </div>
        <div class="maint-table-card__scroll overflow-x-auto">
            <table data-auto-refresh-table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Vehicle Image</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Plate / Body No.</th>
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
                                'identifier'   => $asset->vehicle_display_identifier,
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
                                    'distance'      => $r->tripTicket?->approx_distance ? substr((string) $r->tripTicket->approx_distance, 0, 5) : '—',
                                    'departure'     => $r->tripTicket?->time_departure_office ?? '—',
                                    'arrival'       => $r->tripTicket?->time_arrival_office ?? '—',
                                    'issued_by'     => $r->withdrawalSlip?->issued_by ?? $r->tripTicket?->issued_by_office ?? '—',
                                    'slip_number'   => $r->withdrawalSlip?->slip_number ?? '—',
                                ])->values()->all(),
                            ]);
                        @endphp
                        @php
                            $isUncategorized = empty($asset->fuel_service_category);
                            $isUnserviceable = $asset->status === 'unserviceable';
                        @endphp
                        <tr @if($isUnserviceable) style="background-color: #e5effb; border-left: 4px solid #1e3a5f; opacity: 0.85;" title="Marked as Unserviceable" @elseif($isUncategorized) style="background-color: #eaf3ff; border-left: 4px solid #3b6fa8;" title="Uncategorized Asset" @endif>
                            <td class="px-4 py-3">
                                @if($asset->image_url)
                                    <img src="{{ $asset->image_url }}" alt="Vehicle Image" width="48" height="48" loading="lazy" class="w-12 h-12 object-cover rounded" />
                                @else
                                    <span class="inline-block w-12 h-12 bg-gray-200 rounded flex items-center justify-center text-xs text-gray-500">No Image</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm font-medium">
                                {{ $asset->vehicle_display_identifier }}
                                @if($asset->status === 'unserviceable')
                                    <span style="display:inline-flex;align-items:center;gap:3px;margin-left:4px;padding:1px 6px;background:#c9dcf3;color:#1e3a5f;font-size:0.65rem;font-weight:700;border-radius:999px;vertical-align:middle;">
                                        <svg width="8" height="8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Unserviceable
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm">{{ $asset->classification_model ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm capitalize">{{ $asset->specific_vehicle_type ?? $asset->vehicle_type ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm">{{ $asset->assigned_to ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="maint-row-actions justify-end">
                                    <button type="button" class="maint-icon-btn maint-icon-btn--view" title="View Details" aria-label="View details"
                                        onclick="openAssetDetail(this)"
                                        data-asset='{{ $assetJson }}'>
                                        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    </button>
                                    <a href="{{ route('fuel.assets.edit', $asset) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit" aria-label="Edit asset">@include('partials.action-icons', ['name' => 'edit'])</a>
                                    @php
                                        $isOwnMachinery = $asset->vehicle_type === 'machinery' && $asset->created_by_user_id === auth()->user()->user_id;
                                    @endphp
                                    @if($isOwnMachinery)
                                        {{-- Archive button for fuel-staff-created machinery --}}
                                        <form method="POST" action="{{ route('fuel.assets.archive', $asset) }}" class="confirm-action inline"
                                            data-confirm-title="Archive this report?"
                                            data-confirm-message="You can find it later under Archived."
                                            data-confirm-text="Archive" data-cancel-text="Cancel" data-confirm-variant="warning">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="maint-icon-btn maint-icon-btn--archive" title="Archive this machinery" aria-label="Archive this machinery">
                                                @include('partials.action-icons', ['name' => 'archive'])
                                            </button>
                                        </form>
                                    @else
                                        {{-- Remove from managed list for admin/staff-assigned vehicles --}}
                                        <form method="POST" action="{{ route('fuel.assets.unassign', $asset) }}" class="confirm-action inline"
                                            data-confirm-title="Remove this asset?"
                                            data-confirm-message="It will leave your managed list, but its fuel history will be preserved."
                                            data-confirm-text="Remove" data-cancel-text="Cancel" data-confirm-variant="danger">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="maint-icon-btn maint-icon-btn--delete" title="Remove from list" aria-label="Remove from list">@include('partials.action-icons', ['name' => 'delete'])</button>
                                        </form>
                                    @endif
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

    // Uncategorized modal
    const uncatModal   = document.getElementById('uncategorizedModal');
    const openUncatBtn = document.getElementById('openUncategorizedModal');
    const closeUncatBtn = document.getElementById('closeUncategorizedModal');
    const cancelUncatBtn = document.getElementById('cancelUncategorizedModal');
    const uncatBackdrop = document.getElementById('uncategorizedBackdrop');

    function openModal() { modal.classList.remove('hidden'); }
    function closeModal() { modal.classList.add('hidden'); }

    function openAssign() { assignModal.classList.remove('hidden'); }
    function closeAssign() { assignModal.classList.add('hidden'); }

    function openUncat() {
        uncatModal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        updateUncatStatus();
    }
    function closeUncat() {
        uncatModal.classList.add('hidden');
        document.body.style.overflow = '';
    }

    if (openBtn) openBtn.addEventListener('click', openModal);
    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    if (backdrop) backdrop.addEventListener('click', closeModal);

    if (openAssignBtn) openAssignBtn.addEventListener('click', openAssign);
    if (closeAssignBtn) closeAssignBtn.addEventListener('click', closeAssign);
    if (cancelAssignBtn) cancelAssignBtn.addEventListener('click', closeAssign);
    if (assignBackdrop) assignBackdrop.addEventListener('click', closeAssign);

    if (openUncatBtn) openUncatBtn.addEventListener('click', openUncat);
    if (closeUncatBtn) closeUncatBtn.addEventListener('click', closeUncat);
    if (cancelUncatBtn) cancelUncatBtn.addEventListener('click', closeUncat);
    if (uncatBackdrop) uncatBackdrop.addEventListener('click', closeUncat);

    // Remove button logic
    document.querySelectorAll('.uncat-remove-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const vid = this.dataset.vid;
            const row = document.getElementById('uncat_row_' + vid);
            if (!row) return;

            const checkbox = row.querySelector('.uncat-remove-check');
            const isMarked = row.classList.contains('uncat-marked-remove');

            if (isMarked) {
                // Unmark
                row.classList.remove('uncat-marked-remove');
                row.style.opacity = '1';
                row.style.background = '';
                if (checkbox) checkbox.checked = false;
                this.style.opacity = '1';
                this.title = 'Remove from managed list';
                row.querySelector('.uncat-cat-select').disabled = false;
            } else {
                // Mark for removal
                row.classList.add('uncat-marked-remove');
                row.style.opacity = '0.45';
                row.style.background = '#fef2f2';
                if (checkbox) checkbox.checked = true;
                this.style.opacity = '0.6';
                this.title = 'Click again to undo removal';
                row.querySelector('.uncat-cat-select').disabled = true;
            }
            updateUncatStatus();
        });
    });

    // Disable categorization inputs for items marked for removal on category change
    document.querySelectorAll('.uncat-cat-select').forEach(function(sel) {
        sel.addEventListener('change', updateUncatStatus);
    });

    function updateUncatStatus() {
        const totalRows = document.querySelectorAll('.uncat-row').length;
        const toRemove  = document.querySelectorAll('.uncat-marked-remove').length;
        const toCat     = document.querySelectorAll('.uncat-cat-select:not(:disabled)').length;
        const filled    = Array.from(document.querySelectorAll('.uncat-cat-select:not(:disabled)')).filter(s => s.value !== '').length;
        const statusEl  = document.getElementById('uncatStatusText');
        const badge     = document.getElementById('uncat_count_badge');

        const remaining = totalRows - toRemove;
        if (badge) badge.textContent = remaining;

        let parts = [];
        if (filled > 0)   parts.push(filled + ' to categorize');
        if (toRemove > 0) parts.push(toRemove + ' to remove');
        if (statusEl) statusEl.textContent = parts.length ? parts.join(', ') : '';
    }

    // Update count badge on open
    if (uncatModal) {
        const count = document.querySelectorAll('.uncat-row').length;
        const badge = document.getElementById('uncat_count_badge');
        if (badge) badge.textContent = count;
    }

    // Before submit, remove hidden inputs for uncategorized (no category chosen) items
    const uncatForm = document.getElementById('uncategorizedForm');
    if (uncatForm) {
        uncatForm.addEventListener('submit', function() {
            document.querySelectorAll('.uncat-cat-select').forEach(function(sel) {
                if (sel.value === '' && !sel.disabled) {
                    // remove the corresponding vehicle_id hidden input so it's not sent
                    const row = sel.closest('tr');
                    if (row) {
                        const hiddenVid = row.querySelector('.uncat-vid-input');
                        if (hiddenVid) hiddenVid.disabled = true;
                        sel.disabled = true;
                    }
                }
            });
        });
    }

    @if($errors->any())
        openModal();
    @endif

    @if(session('open_uncategorized_modal') && $uncategorizedAssets->isNotEmpty())
        openUncat();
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
    tbody.replaceChildren();

    if (!data.history || data.history.length === 0) {
        empty.classList.remove('hidden');
    } else {
        empty.classList.add('hidden');
        data.history.forEach(function(r) {
            const tr = document.createElement('tr');
            tr.className = 'hover:bg-gray-50/60 transition-colors';
            const addCell = (classes, lines) => {
                const cell = document.createElement('td');
                cell.className = classes;
                lines.forEach(({ classes, text, tag = 'div' }) => {
                    const line = document.createElement(tag);
                    line.className = classes;
                    line.textContent = text;
                    cell.appendChild(line);
                });
                tr.appendChild(cell);
            };

            addCell('px-3 py-2.5', [
                { classes: 'text-xs font-semibold text-gray-800', text: r.date },
                { classes: 'text-[10px] text-gray-400', text: `Slip: ${r.slip_number}` },
            ]);
            addCell('px-3 py-2.5', [
                { classes: 'text-xs font-semibold text-blue-700', text: r.driver },
                { classes: 'text-[10px] text-gray-400', text: r.issued_by !== '—' ? `Issued by: ${r.issued_by}` : '' },
            ]);
            addCell('px-3 py-2.5 text-center', [
                { tag: 'span', classes: 'inline-flex items-center gap-0.5 text-xs font-bold text-emerald-700', text: `${r.liters} L` },
                { classes: 'text-[10px] text-gray-500', text: `₱${r.amount}` },
            ]);
            addCell('px-3 py-2.5', [
                { classes: 'text-xs text-gray-700 leading-snug', text: r.places },
                { classes: 'text-[10px] text-gray-500 italic', text: r.purpose },
            ]);
            addCell('px-3 py-2.5', [
                { classes: 'text-xs text-gray-700', text: r.distance },
                { classes: 'text-[10px] text-gray-400', text: r.departure !== '—' ? `${r.departure} – ${r.arrival}` : '—' },
            ]);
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

{{-- ====== Manage Uncategorized Modal ====== --}}
<div id="uncategorizedModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-labelledby="uncat_title">
    <div class="maint-modal__backdrop" id="uncategorizedBackdrop"></div>
    <div class="maint-modal__panel" style="max-width: 62rem; width:100%;">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div class="maint-modal__header-main">
                    <h3 id="uncat_title" class="maint-modal__title flex items-center gap-2">
                        <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="text-yellow-500"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Manage Uncategorized Vehicles</span>
                        <span class="maint-badge maint-badge--info" style="background-color:#fef08a;color:#854d0e;border:none;" id="uncat_count_badge"></span>
                    </h3>
                    <p class="maint-modal__subtitle">Assign a fuel service category to each vehicle, or remove it from your list. Changes are saved together.</p>
                </div>
                <button type="button" id="closeUncategorizedModal" class="maint-modal__close" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <div class="border-b border-gray-200 bg-gray-50 px-5 py-3">
            <div class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-600">Manage Fuel Service Categories</div>
            <form method="POST" action="{{ route('fuel.assets.categories.store') }}" class="flex items-center gap-2">
                @csrf
                <input type="text" name="name" maxlength="255" required placeholder="Add a new category"
                       class="min-w-0 flex-1 rounded-md border border-gray-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <button type="submit" class="maint-btn-confirm whitespace-nowrap">Add Category</button>
            </form>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach($categoryRecords as $categoryRecord)
                    <span class="inline-flex items-center gap-1 rounded-full border border-gray-200 bg-white px-2.5 py-1 text-xs text-gray-700">
                        {{ $categoryRecord->name }}
                        @if($categoryRecord->name !== \App\Support\FuelServiceCategories::MACHINERY)
                            <form method="POST" action="{{ route('fuel.assets.categories.destroy', $categoryRecord) }}"
                                  class="confirm-action inline-flex"
                                  data-confirm="Remove this category? Assets currently using it will become uncategorized.">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="ml-0.5 text-red-500 hover:text-red-700" title="Remove {{ $categoryRecord->name }}" aria-label="Remove {{ $categoryRecord->name }}">&times;</button>
                            </form>
                        @endif
                    </span>
                @endforeach
            </div>
        </div>

        <form method="POST" action="{{ route('fuel.assets.bulk-categorize') }}" id="uncategorizedForm">
            @csrf
            <div class="maint-modal__body" style="max-height: 65vh; overflow-y: auto;">
                <div class="maint-table-card border border-gray-200 shadow-sm" style="border-radius:0.5rem;overflow:hidden;">
                    <div class="maint-table-card__scroll overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200" id="uncatTable">
                            <thead>
                                <tr>
                                    <th class="px-3 py-2.5 text-left text-xs font-medium uppercase text-gray-500">Vehicle Image</th>
                                    <th class="px-3 py-2.5 text-left text-xs font-medium uppercase text-gray-500">Plate / Body No.</th>
                                    <th class="px-3 py-2.5 text-left text-xs font-medium uppercase text-gray-500">Model</th>
                                    <th class="px-3 py-2.5 text-left text-xs font-medium uppercase text-gray-500">Type of Vehicle</th>
                                    <th class="px-3 py-2.5 text-left text-xs font-medium uppercase text-gray-500">Assigned To</th>
                                    <th class="px-3 py-2.5 text-left text-xs font-medium uppercase text-gray-500" style="min-width:180px;">Fuel Service Category</th>
                                    <th class="px-3 py-2.5 text-center text-xs font-medium uppercase text-gray-500">Remove</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100" id="uncatTbody">
                                @forelse($uncategorizedAssets as $idx => $asset)
                                <tr class="uncat-row" data-vehicle-id="{{ $asset->vehicle_id }}" id="uncat_row_{{ $asset->vehicle_id }}">
                                    <td class="px-3 py-3">
                                        @if($asset->image_url)
                                            <img src="{{ $asset->image_url }}" alt="Vehicle" width="48" height="48" loading="lazy" class="w-12 h-12 object-cover rounded" />
                                        @else
                                            <span class="inline-flex w-12 h-12 bg-gray-100 rounded items-center justify-center text-[10px] text-gray-400">No Img</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-sm font-semibold text-gray-800 break-words">{{ $asset->vehicle_display_identifier }}</td>
                                    <td class="px-3 py-3 text-sm text-gray-600">{{ $asset->classification_model ?? '—' }}</td>
                                    <td class="px-3 py-3 text-sm text-gray-600 capitalize">{{ $asset->specific_vehicle_type ?? $asset->vehicle_type ?? '—' }}</td>
                                    <td class="px-3 py-3 text-sm text-gray-600">{{ $asset->assigned_to ?? '—' }}</td>
                                    <td class="px-3 py-3">
                                        <input type="hidden" name="categorizations[{{ $idx }}][vehicle_id]" value="{{ $asset->vehicle_id }}" class="uncat-vid-input">
                                        <select name="categorizations[{{ $idx }}][category]" class="uncat-cat-select w-full rounded-md border border-gray-300 bg-white px-2 py-1.5 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" style="min-width:160px;">
                                            <option value="">— Select Category —</option>
                                            @foreach($categories as $cat)
                                                <option value="{{ $cat }}">{{ $cat }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <button type="button" class="uncat-remove-btn maint-icon-btn maint-icon-btn--delete" title="Remove from managed list" aria-label="Remove from managed list" data-vid="{{ $asset->vehicle_id }}">
                                            <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                        <input type="checkbox" name="remove_ids[]" value="{{ $asset->vehicle_id }}" class="uncat-remove-check hidden">
                                    </td>
                                </tr>
                                @empty
                                <tr id="uncatEmptyRow">
                                    <td colspan="7" class="px-4 py-8 text-sm text-gray-400 text-center">All vehicles are categorized. Nothing to manage.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <p class="text-xs text-gray-400 mt-3">
                    <svg class="inline w-3.5 h-3.5 mr-0.5 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01"/></svg>
                    Vehicles without a selected category will remain uncategorized. Only rows with a chosen category will be saved.
                </p>
            </div>
            <div class="maint-modal__footer" style="display:flex;justify-content:flex-end;gap:0.75rem;align-items:center;">
                <span class="text-xs text-gray-500 mr-auto" id="uncatStatusText"></span>
                <button type="button" id="cancelUncategorizedModal" class="maint-btn-cancel">Cancel</button>
                <button type="submit" class="maint-btn-confirm px-6" id="saveUncategorizedBtn">
                    <svg width="15" height="15" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="inline mr-1"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</div>

<div id="addAssetModal" class="maint-modal hidden" role="dialog" aria-modal="true">
    <div class="maint-modal__backdrop" id="addAssetBackdrop"></div>
    <div class="maint-modal__panel" style="max-width: 40rem;">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div class="maint-modal__header-main">
                    <h3 class="maint-modal__title">Add Machinery</h3>
                    <p class="maint-modal__subtitle">New assets are automatically added to your managed list.</p>
                </div>
                <button type="button" id="closeAddAssetModal" class="maint-modal__close" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <form method="POST" action="{{ route('fuel.assets.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="fuel_service_category" value="Machinery">
            <input type="hidden" name="vehicle_type" value="floater">
            <input type="hidden" name="status" value="serviceable">
            <div class="maint-modal__body" style="max-height: 60vh; overflow-y: auto;">
                <div class="space-y-4">

                    <div class="maint-field">
                        <label class="maint-field__label">Machine Type *</label>
                        <div class="maint-field__box"><input type="text" name="specific_vehicle_type" value="{{ old('specific_vehicle_type') }}" required placeholder="e.g. Generator, Grass Cutter..."></div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Assigned To *</label>
                        <div class="maint-field__box"><input type="text" name="assigned_to" value="{{ old('assigned_to') }}" required placeholder="Office or Department"></div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Model *</label>
                        <div class="maint-field__box"><input type="text" name="classification_model" value="{{ old('classification_model') }}" required></div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Body Number</label>
                        <div class="maint-field__box"><input type="text" name="body_number" value="{{ old('body_number') }}" placeholder="Enter body number if available"></div>
                    </div>
                    @include('vehicles._document_upload_field', [
                        'name' => 'image',
                        'label' => 'Machine Photo',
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
                <p class="text-xs text-gray-500 italic mb-3">
                    <svg class="inline-block w-3.5 h-3.5 mr-1 mb-0.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    If the vehicle is not found in the list, please inform the GSO.
                </p>
                <div class="maint-table-card border border-gray-200 shadow-sm">
                    <div class="maint-table-card__scroll overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Select</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Vehicle Image</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Plate / Body No.</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Model</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Type of Vehicle</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($availableAssets as $asset)
                                    <tr data-search="{{ strtolower($asset->vehicle_display_identifier . ' ' . ($asset->fuel_service_category ?? '') . ' ' . $asset->classification_model . ' ' . ($asset->specific_vehicle_type ?? $asset->vehicle_type) . ' ' . $asset->assigned_to) }}">
                                        <td class="px-4 py-3 text-center align-middle">
                                            <input type="checkbox" name="vehicle_ids[]" value="{{ $asset->vehicle_id }}" class="asset-checkbox w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                        </td>
                                        <td class="px-4 py-3">
                                            @if($asset->image_url)
                                                <img src="{{ $asset->image_url }}" alt="Vehicle Image" width="40" height="40" loading="lazy" class="w-10 h-10 object-cover rounded" />
                                            @else
                                                <span class="inline-block w-10 h-10 bg-gray-200 rounded flex items-center justify-center text-[10px] text-gray-500">No Img</span>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-sm font-medium break-words">{{ $asset->vehicle_display_identifier }}</td>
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
