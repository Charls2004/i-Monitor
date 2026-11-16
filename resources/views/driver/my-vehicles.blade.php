@extends('layouts.app')
@section('title', 'My Vehicles')

@section('content')
@if(session('success'))
    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
@endif

<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">My Vehicles</h2>
        @unless(auth()->user()->hasRole('driver'))
        <p class="text-sm text-gray-500">Add or remove vehicles from your personal asset list. You can only file defect reports for vehicles in your list.</p>
        @endunless
    </div>
    @unless(auth()->user()->hasRole('driver'))
    <div class="flex items-center gap-3">
        <button type="button" class="inline-flex items-center justify-center rounded-lg border border-transparent bg-blue-600 px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition-all gap-2"
                onclick="document.getElementById('addVehicleModal').style.display='block'; document.getElementById('vehicleSearchAll').value=''; filterAllVehicles();">
            <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
            Add Vehicle
        </button>
    </div>
    @endunless
</div>

<div class="w-full">

    {{-- ── MY ASSETS ─────────────────────────────────── --}}
    <div class="maint-table-card">
        <div class="maint-table-card__header" style="background:#1e3a5f; padding:1rem 1.5rem; display:flex; align-items:center; gap:.75rem;">
            <svg class="h-5 w-5 text-white flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
            </svg>
            <div>
                <h3 class="text-white font-bold text-sm">My Assigned Vehicles</h3>
                <p class="text-white/70 text-xs">{{ $myVehicles->count() }} vehicle(s) in your list</p>
            </div>
        </div>
        <div class="maint-table-card__scroll overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Plate / ID</th>
                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Type</th>
                        <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Status</th>
                        @unless(auth()->user()->hasRole('driver'))
                        <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider">Action</th>
                        @endunless
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($myVehicles as $v)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-4 py-3 text-sm font-semibold text-gray-900 break-words">{{ $v->vehicle_display_identifier }}</td>
                        <td class="px-4 py-3 text-sm text-gray-600">{{ $v->specific_vehicle_type ?? ucfirst($v->vehicle_type) }}</td>
                        <td class="px-4 py-3">
                            @if($v->status === 'serviceable')
                                <span class="maint-badge maint-badge--paid">Serviceable</span>
                            @else
                                <span class="maint-badge maint-badge--repair">Unserviceable</span>
                            @endif
                        </td>
                        @unless(auth()->user()->hasRole('driver'))
                        <td class="px-4 py-3 text-right">
                            <form method="POST" action="{{ route('driver.my-vehicles.remove', $v) }}"
                                  class="confirm-action inline"
                                  data-confirm-title="Remove this vehicle?"
                                  data-confirm-message="It will be removed from your asset list."
                                  data-confirm-text="Remove"
                                  data-cancel-text="Cancel"
                                  data-confirm-variant="danger"
                                  data-record="{{ $v->vehicle_display_identifier }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="maint-icon-btn maint-icon-btn--delete" title="Remove from my assets" aria-label="Remove from my assets">
                                    @include('partials.action-icons', ['name' => 'delete'])
                                </button>
                            </form>
                        </td>
                        @endunless
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ auth()->user()->hasRole('driver') ? 3 : 4 }}" class="px-4 py-8 text-center text-sm text-gray-500">
                            No vehicles in your list yet.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@unless(auth()->user()->hasRole('driver'))
{{-- ── ADD VEHICLE MODAL ─────────────────────────── --}}
<div id="addVehicleModal" style="display:none; position:fixed; inset:0; z-index:9999;" role="dialog" aria-modal="true">

    {{-- Backdrop --}}
    <div style="position:absolute; inset:0; background:rgba(15,23,42,.6); backdrop-filter:blur(3px);"></div>

    {{-- Scroll container (click outside panel closes modal — handled by JS) --}}
    <div id="modalScrollContainer" style="position:absolute; inset:0; overflow-y:auto; display:flex; align-items:center; justify-content:center; padding:1rem;">

        {{-- Modal panel --}}
        <div id="modalPanel" style="position:relative; width:100%; max-width:680px; background:#fff; border-radius:12px; box-shadow:0 25px 60px rgba(0,0,0,.35); border:1px solid #e2e8f0; overflow:hidden; display:flex; flex-direction:column; max-height:90vh;">

            {{-- Header --}}
            <div style="background:#1e3a5f; padding:1.1rem 1.4rem; display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid rgba(255,255,255,0.1); flex-shrink:0;">
                <div style="display:flex; align-items:center; gap:.6rem;">
                    <svg style="width:18px;height:18px;flex-shrink:0;" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <div>
                        <div style="color:#fff; font-weight:700; font-size:.95rem; line-height:1.2;">Add to Managed List</div>
                        <div style="color:rgba(255,255,255,.6); font-size:.75rem; margin-top:2px;">Search and select multiple existing assets.</div>
                    </div>
                </div>
                <button type="button" onclick="closeAddModal()" style="color:rgba(255,255,255,.7); background:none; border:none; cursor:pointer; padding:6px; display:flex; align-items:center; border-radius:6px;">
                    <svg style="width:20px;height:20px;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Search + Bulk controls --}}
            <div style="padding:.85rem 1.25rem; background:#f8fafc; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; gap:.75rem; flex-wrap:wrap; flex-shrink:0;">
                <div style="position:relative; flex:1; min-width:180px;">
                    <svg style="position:absolute;left:10px;top:50%;transform:translateY(-50%);width:16px;height:16px;" fill="none" viewBox="0 0 24 24" stroke="#94a3b8"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    <input type="text" id="vehicleSearchAll" placeholder="Filter visible results..."
                           style="width:100%; border:1px solid #cbd5e1; border-radius:8px; padding:.45rem .75rem .45rem 2rem; font-size:.83rem; outline:none; background:#fff; box-sizing:border-box;"
                           oninput="filterAllVehicles()">
                </div>
                <button type="button" onclick="selectAllVisible()"
                        style="padding:.4rem 1rem; border:1.5px solid #6366f1; border-radius:8px; font-size:.8rem; font-weight:600; color:#6366f1; background:#fff; cursor:pointer; white-space:nowrap;">
                    Select All Visible
                </button>
                <button type="button" onclick="clearSelection()"
                        style="padding:.4rem 1rem; border:1.5px solid #cbd5e1; border-radius:8px; font-size:.8rem; font-weight:600; color:#475569; background:#fff; cursor:pointer; white-space:nowrap;">
                    Clear Selection
                </button>
            </div>

            {{-- Hint --}}
            <div style="padding:.5rem 1.25rem; background:#f8fafc; border-bottom:1px solid #e2e8f0; display:flex; align-items:center; gap:.4rem; flex-shrink:0;">
                <svg style="width:14px;height:14px;flex-shrink:0;" fill="none" viewBox="0 0 24 24" stroke="#94a3b8"><circle cx="12" cy="12" r="10" stroke-width="2"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 16v-4m0-4h.01"/></svg>
                <span style="font-size:.75rem; color:#64748b; font-style:italic;">If the vehicle is not found in the list, please inform the GSO.</span>
            </div>

            {{-- Table (scrollable) --}}
            <div style="overflow-x:auto; overflow-y:auto; flex:1;">
                <table style="width:100%; border-collapse:collapse; min-width:520px;" id="allVehiclesTable">
                    <thead>
                        <tr style="background:#1e3a5f;">
                            <th style="padding:.65rem 1rem; text-align:left; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:rgba(255,255,255,.85); width:52px;">SELECT</th>
                            <th style="padding:.65rem 1rem; text-align:left; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:rgba(255,255,255,.85); width:80px;">VEHICLE IMAGE</th>
                            <th style="padding:.65rem 1rem; text-align:left; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:rgba(255,255,255,.85);">PLATE / BODY NO.</th>
                            <th style="padding:.65rem 1rem; text-align:left; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:rgba(255,255,255,.85);">MODEL</th>
                            <th style="padding:.65rem 1rem; text-align:left; font-size:.72rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:rgba(255,255,255,.85);">TYPE OF VEHICLE</th>
                        </tr>
                    </thead>
                    <tbody id="allVehiclesTbody">
                        @foreach($allVehicles as $v)
                        @php $isAdded = in_array($v->vehicle_id, $myVehicleIds); @endphp
                        @if(!$isAdded)
                        <tr class="vehicle-row"
                            data-search="{{ strtolower($v->vehicle_display_identifier . ' ' . $v->classification_model . ' ' . $v->specific_vehicle_type) }}"
                            style="border-bottom:1px solid #e2e8f0; cursor:pointer;"
                            onclick="toggleRow(this, {{ $v->vehicle_id }})">
                            <td style="padding:.65rem 1rem;">
                                <input type="checkbox" class="vehicle-checkbox"
                                       data-id="{{ $v->vehicle_id }}"
                                       style="width:18px;height:18px;cursor:pointer;accent-color:#4f46e5;"
                                       onclick="event.stopPropagation(); syncCheckbox(this)">
                            </td>
                            <td style="padding:.65rem 1rem;">
                                @if($v->image_url)
                                    <img src="{{ $v->image_url }}" alt="{{ $v->vehicle_display_identifier }}"
                                         style="width:52px;height:42px;object-fit:cover;border-radius:6px;border:1px solid #e2e8f0;display:block;">
                                @else
                                    <div style="width:52px;height:42px;background:#f1f5f9;border-radius:6px;border:1px solid #e2e8f0;display:flex;align-items:center;justify-content:center;">
                                        <svg style="width:22px;height:22px;" fill="none" viewBox="0 0 24 24" stroke="#cbd5e1"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
                                    </div>
                                @endif
                            </td>
                            <td style="padding:.65rem 1rem; font-size:.85rem; font-weight:600; color:#1e293b; overflow-wrap:anywhere;">{{ $v->vehicle_display_identifier }}</td>
                            <td style="padding:.65rem 1rem; font-size:.83rem; color:#475569;">{{ $v->classification_model ?? '—' }}</td>
                            <td style="padding:.65rem 1rem; font-size:.83rem; color:#475569;">{{ $v->specific_vehicle_type ?? ucfirst($v->vehicle_type) }}</td>
                        </tr>
                        @endif
                        @endforeach
                        @if($allVehicles->reject(fn($v) => in_array($v->vehicle_id, $myVehicleIds))->isEmpty())
                        <tr>
                            <td colspan="5" style="padding:2rem 1rem; text-align:center; font-size:.83rem; color:#94a3b8;">
                                All available vehicles are already in your list.
                            </td>
                        </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            {{-- Footer --}}
            <div class="im-modal-footer" style="padding:.9rem 1.25rem; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; align-items:center; justify-content:flex-end; gap:.75rem; flex-shrink:0;">
                <button type="button" onclick="closeAddModal()"
                        style="padding:.5rem 1.3rem; border:1.5px solid #cbd5e1; border-radius:8px; font-size:.84rem; font-weight:600; color:#475569; background:#fff; cursor:pointer;">
                    Cancel
                </button>
                <form id="bulkAddForm" method="POST" action="{{ route('driver.my-vehicles.add-bulk') }}" style="display:inline;">
                    @csrf
                    <div id="bulkAddInputs"></div>
                    <button type="submit" id="addSelectedBtn" disabled
                            style="padding:.5rem 1.4rem; border:none; border-radius:8px; font-size:.84rem; font-weight:700; color:#fff; background:#2563eb; cursor:not-allowed; opacity:.45;">
                        Add Selected
                    </button>
                </form>
            </div>

        </div>{{-- /modal panel --}}
    </div>{{-- /scroll container --}}
</div>{{-- /modal root --}}
@endunless


<style>
.vehicle-row:hover { background:#eef2ff; }
.vehicle-row.selected-row { background:#e0e7ff; }
</style>

<script>
// ── Backdrop close: click outside panel ───────────────────────────────────────
document.getElementById('modalScrollContainer').addEventListener('click', function(e) {
    if (!document.getElementById('modalPanel').contains(e.target)) {
        closeAddModal();
    }
});

// ── Modal open / close ────────────────────────────────────────────────────────
function closeAddModal() {
    document.getElementById('addVehicleModal').style.display = 'none';
    clearSelection();
    document.getElementById('vehicleSearchAll').value = '';
    filterAllVehicles();
}

// ── Search / filter ───────────────────────────────────────────────────────────
function filterAllVehicles() {
    var q = document.getElementById('vehicleSearchAll').value.toLowerCase().trim();
    document.querySelectorAll('#allVehiclesTbody .vehicle-row').forEach(function(row) {
        row.style.display = (!q || (row.dataset.search && row.dataset.search.includes(q))) ? '' : 'none';
    });
    syncAddBtn();
}

// ── Row toggle (click anywhere on row to check/uncheck) ───────────────────────
function toggleRow(row, id) {
    var cb = row.querySelector('.vehicle-checkbox');
    if (!cb) return;
    cb.checked = !cb.checked;
    row.classList.toggle('selected-row', cb.checked);
    syncAddBtn();
}
function syncCheckbox(cb) {
    if (cb.closest('tr')) cb.closest('tr').classList.toggle('selected-row', cb.checked);
    syncAddBtn();
}

// ── Bulk select / clear ───────────────────────────────────────────────────────
function selectAllVisible() {
    document.querySelectorAll('#allVehiclesTbody .vehicle-row').forEach(function(row) {
        if (row.style.display === 'none') return;
        var cb = row.querySelector('.vehicle-checkbox');
        if (cb) { cb.checked = true; row.classList.add('selected-row'); }
    });
    syncAddBtn();
}
function clearSelection() {
    document.querySelectorAll('#allVehiclesTbody .vehicle-checkbox').forEach(function(cb) {
        cb.checked = false;
        if (cb.closest('tr')) cb.closest('tr').classList.remove('selected-row');
    });
    syncAddBtn();
}

// ── Enable/disable Add Selected button ────────────────────────────────────────
function syncAddBtn() {
    var checked = document.querySelectorAll('#allVehiclesTbody .vehicle-checkbox:checked');
    var btn = document.getElementById('addSelectedBtn');
    var container = document.getElementById('bulkAddInputs');
    if (!btn || !container) return;
    if (checked.length > 0) {
        btn.disabled = false;
        btn.style.opacity = '1';
        btn.style.cursor = 'pointer';
        btn.textContent = 'Add Selected (' + checked.length + ')';
    } else {
        btn.disabled = true;
        btn.style.opacity = '.45';
        btn.style.cursor = 'not-allowed';
        btn.textContent = 'Add Selected';
    }
    container.innerHTML = '';
    checked.forEach(function(cb) {
        var inp = document.createElement('input');
        inp.type = 'hidden';
        inp.name = 'vehicle_ids[]';
        inp.value = cb.dataset.id;
        container.appendChild(inp);
    });
}
</script>

@endsection
