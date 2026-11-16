@extends('layouts.app')
@section('title', 'Archived Assets')

@section('content')
<div class="im-page-header mb-6 flex flex-col md:flex-row md:items-center justify-between">
    <div class="im-page-header__intro mb-4 md:mb-0">
        <h2 class="text-2xl font-bold text-gray-900">Archived Assets</h2>
        <p class="text-sm text-gray-500">Machinery you archived and vehicles marked as unserviceable from your managed list.</p>
    </div>
    <div class="flex flex-nowrap items-center gap-2">
        <a href="{{ route('fuel.assets.index') }}" class="maint-btn-submit" style="background-color:#475569; border-color:#475569; white-space:nowrap; text-decoration:none;">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="inline-block mr-1"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            Back to Active Assets
        </a>
    </div>
</div>

{{-- Search bar --}}
<form method="GET" action="{{ route('fuel.assets.archived') }}" class="flex items-center gap-2 mb-4" data-live-search data-live-search-results="#archivedFuelAssetsLiveResults" data-live-search-defaults="{}">
    <div style="position:relative; flex:1; min-width:0;">
        <svg style="position:absolute;left:0.6rem;top:50%;transform:translateY(-50%);width:14px;height:14px;color:#9ca3af;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        <input type="text" name="search" value="{{ $search }}" placeholder="Search plate, engine, serial..." data-manual-live-search="true"
               style="width:100%;padding:0.45rem 0.75rem 0.45rem 2rem;border:1px solid #d1d5db;border-radius:0.5rem;font-size:0.82rem;outline:none;">
    </div>
    <button type="submit" style="padding:0.45rem 1rem;background:#2563eb;color:#fff;border:none;border-radius:0.5rem;font-size:0.82rem;font-weight:600;cursor:pointer;">Search</button>
    <a href="{{ route('fuel.assets.archived') }}" data-live-search-clear class="{{ filled($search) ? '' : 'hidden' }}" style="padding:0.45rem 0.75rem;border:1px solid #d1d5db;border-radius:0.5rem;font-size:0.82rem;color:#374151;text-decoration:none;background:#fff;">Clear</a>
</form>

@if(session('success'))
<div class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
    {{ session('success') }}
</div>
@endif

@if(session('error'))
<div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
    {{ session('error') }}
</div>
@endif

<div class="w-full">
    <div id="archivedFuelAssetsLiveResults" class="maint-table-card" style="border: 1px solid #e2e8f0;">
        <div class="maint-table-card__header" style="display:flex;align-items:center;gap:8px;background:#475569 !important;color:#fff;border-radius:0.5rem 0.5rem 0 0;">
            <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/>
            </svg>
            <h3 style="color:#fff !important;">Archived / Unserviceable Assets</h3>
            <span class="maint-badge maint-badge--info" style="margin-left:auto;background:#64748b;color:#fff;border:none;">{{ $archivedAssets->count() }}</span>
        </div>
        <div class="maint-table-card__scroll overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Vehicle Image</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Plate / Body No.</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Model</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Type</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Assigned To</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Reason</th>
                        <th class="px-4 py-2 text-right text-xs font-medium uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($archivedAssets as $asset)
                        @php
                            $isOwnMachinery = $asset->vehicle_type === 'machinery' && $asset->created_by_user_id === auth()->user()->user_id;
                        @endphp
                        <tr @if(!$isOwnMachinery) style="background-color: #fff7ed; border-left: 4px solid #f97316;" title="Unserviceable Vehicle" @else style="background-color: #f8fafc;" @endif>
                            <td class="px-4 py-3">
                                @if($asset->image_url)
                                    <img src="{{ $asset->image_url }}" alt="Vehicle Image" class="w-12 h-12 object-cover rounded" style="opacity:0.7;" />
                                @else
                                    <span class="inline-block w-12 h-12 bg-gray-200 rounded flex items-center justify-center text-xs text-gray-500">No Image</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-sm font-medium text-gray-500 break-words">{{ $asset->vehicle_display_identifier }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $asset->classification_model ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm capitalize text-gray-500">{{ $asset->specific_vehicle_type ?? $asset->vehicle_type ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $asset->assigned_to ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm">
                                @if($isOwnMachinery)
                                    <span style="display:inline-flex;align-items:center;gap:0.3rem;padding:0.2rem 0.6rem;background:#fef3c7;color:#92400e;font-size:0.72rem;font-weight:600;border-radius:999px;">
                                        <svg width="10" height="10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                        Archived by you
                                    </span>
                                @else
                                    <span style="display:inline-flex;align-items:center;gap:0.3rem;padding:0.2rem 0.6rem;background:#fee2e2;color:#991b1b;font-size:0.72rem;font-weight:600;border-radius:999px;">
                                        <svg width="10" height="10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Marked Unserviceable
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="maint-row-actions justify-end">
                                    @if($isOwnMachinery)
                                        {{-- Restore button for own machinery --}}
                                        <form method="POST" action="{{ route('fuel.assets.restore', $asset) }}" class="confirm-action inline"
                                            data-confirm-title="Restore this asset?"
                                            data-confirm-message="It will return to your active managed list."
                                            data-confirm-text="Restore" data-cancel-text="Cancel" data-confirm-variant="success">
                                            @csrf @method('PATCH')
                                            <button type="submit" class="maint-icon-btn maint-icon-btn--restore" title="Restore to active list" aria-label="Restore to active list">
                                                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                </svg>
                                            </button>
                                        </form>
                                    @else
                                        {{-- No restore for admin/staff-marked unserviceable — only admin/staff1 can do that --}}
                                        <span class="text-xs text-gray-400 italic">Only authorized personnel can restore</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-sm text-gray-400 text-center">
                                <svg class="mx-auto mb-2 w-10 h-10 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                No archived assets found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
