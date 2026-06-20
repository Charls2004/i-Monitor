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
    <a href="{{ route('fuel.assets.create') }}" class="maint-btn-submit">+ Add Vehicle / Machinery</a>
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

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="maint-table-card">
        <div class="maint-table-card__header">
            <h3>Your Managed Assets</h3>
            <span class="maint-badge maint-badge--info">{{ $managedAssets->count() }}</span>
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
                        <tr>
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

    <div class="maint-form-card">
        <div class="maint-form-card__header">
            <div class="maint-form-card__icon" aria-hidden="true">
                <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
            </div>
            <div>
                <h3>Add to Managed List</h3>
                <p>Search and select multiple existing assets.</p>
            </div>
        </div>
        <form method="POST" action="{{ route('fuel.assets.assign') }}" id="assignAssetsForm">
            @csrf
            <div class="im-filter-bar__search relative" style="margin-top:12px; max-width:460px; width:100%; margin-left:16px;">
    <input type="text" id="availableSearch" placeholder="Filter visible results..." class="im-filter-input w-full h-10 rounded-md border border-gray-300 bg-white pl-10 pr-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500" onkeyup="filterAvailableAssets()">
    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
        <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
    </div>
</div>
            <div class="flex gap-2 mb-3" style="margin-left:16px;margin-top:8px;">
                <button type="button" onclick="selectAllVisible()" class="maint-btn-action text-xs">Select All Visible</button>
                <button type="button" onclick="clearSelection()" class="maint-btn-cancel text-xs">Clear Selection</button>
            </div>
            <div class="maint-table-card mt-4" style="margin-left:16px;">
    <div class="maint-table-card__header">
        <h3>Available Assets</h3>
    </div>
    <div class="maint-table-card__scroll overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Select</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Vehicle Image</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Plate No.</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Model</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Type of Vehicle</th>
                    <th class="px-4 py-2 text-left text-xs font-medium uppercase">Assigned To</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($availableAssets as $asset)
                    <tr data-search="{{ strtolower($asset->fuel_identifier . ' ' . ($asset->fuel_service_category ?? '') . ' ' . $asset->classification_model . ' ' . ($asset->specific_vehicle_type ?? $asset->vehicle_type) . ' ' . $asset->assigned_to) }}">
                        <td class="px-4 py-3 text-center align-middle">
                            <input type="checkbox" name="vehicle_ids[]" value="{{ $asset->vehicle_id }}" class="asset-checkbox">
                        </td>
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
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-2 text-sm text-gray-500 text-center">No additional assets available to assign.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>


            </div>
            @if($availableAssets->isNotEmpty())
                <button type="submit" class="maint-btn-submit mt-4 w-full">Add Selected to Managed List</button>
            @endif
        </form>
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
</script>
@endsection
