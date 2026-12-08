@extends('layouts.app')
@section('title', 'Fuel Dashboard')

@section('content')
<style>
    .fuel-external-request,
    .fuel-external-request:hover,
    .fuel-external-request > td,
    .fuel-external-request:hover > td { background-color: #eff6ff; }
    .fuel-external-request > td:first-child { border-left: 4px solid #1e3a5f; }
    .fuel-external-request__label { color: #1e3a5f; }
    .navy-card-header {
        background-color: #0F1F3D !important;
        color: #ffffff !important;
    }
    .navy-card-header h3,
    .navy-card-header h2 {
        color: #ffffff !important;
    }
    .navy-card-header .dashboard-view-all-btn {
        margin-left: auto;
        flex-shrink: 0;
        padding: 0.25rem 0.625rem;
        font-size: 11px;
        font-weight: 600;
        color: #ffffff !important;
        white-space: nowrap;
        border-radius: 9999px;
        background: rgba(255,255,255,0.12);
        transition: background-color 0.15s ease;
    }
    .navy-card-header .dashboard-view-all-btn:hover {
        color: #ffffff !important;
        background: rgba(255,255,255,0.2);
    }
    .fuel-dashboard-stats > div {
        border-left-color: #1e3a5f !important;
    }
    .fuel-dashboard-stats .metric-title,
    .fuel-dashboard-stats .metric-badge {
        color: #0f1f3d;
    }
    .fuel-dashboard-stats .metric-badge { background-color: transparent; }
    .fuel-dashboard-stats .metric-icon {
        background-color: #dbeafe;
    }
    .fuel-dashboard-stats .metric-value,
    .fuel-dashboard-stats .metric-icon {
        color: #1e3a5f;
    }
    .fuel-dashboard-count-badge {
        background-color: #dbeafe !important;
        color: #0f1f3d !important;
        border: 1px solid #bfdbfe;
    }
    .fuel-recent-requests-table thead th {
        background-color: #162d4a !important;
        color: #ffffff !important;
        position: sticky;
        top: 0;
        z-index: 1;
    }
    .fuel-recent-requests-table thead th:first-child {
        border-left: 4px solid #ffffff;
    }
    .fuel-recent-requests-table .fuel-request-status--approved { color: #15803d; }
    .fuel-recent-requests-table .fuel-request-status--pending { color: #a16207; }
    .fuel-recent-requests-table .fuel-request-status--declined { color: #b91c1c; }
    .fuel-recent-requests-table .fuel-request-status--other { color: #1d4ed8; }
    .fuel-dashboard-panel { min-width: 0; display: flex; flex-direction: column; }
    .fuel-dashboard-panel-content { max-height: 22rem; overflow: auto; }
    .fuel-dashboard-panel-pagination { margin-top: auto; padding: 0.75rem 1rem; border-top: 1px solid #e2e8f0; }
    .fuel-dashboard-panel-pagination .vehicle-pagination { margin: 0; padding: 0; border: 0; flex-wrap: wrap; gap: 0.5rem; }
</style>

{{-- Top Bar Header: Navy (#0F1F3D / #1E3A5F) background --}}
<div class="mb-6 rounded-xl p-6 shadow-md flex flex-col md:flex-row md:items-center justify-between gap-4 navy-card-header" style="background: linear-gradient(135deg, #0F1F3D 0%, #1E3A5F 100%) !important;">
    <div>
        <h2 class="text-2xl font-bold text-white tracking-tight">Fuel Dashboard Overview</h2>
        <p class="text-xs text-slate-300 mt-1">Overview of managed assets and monthly fuel consumption.</p>
    </div>
    
    <div class="flex flex-wrap items-center gap-3">
        <div class="flex items-center gap-2 text-white text-xs font-semibold bg-white/15 px-3 py-2 rounded-lg backdrop-blur-sm border border-white/20 shadow-sm">
            <svg class="w-4 h-4 text-sky-300 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <span class="text-slate-100">{{ now()->format('l, F j, Y') }}</span>
        </div>

    </div>
</div>

{{-- Key Metrics Row --}}
<div data-dashboard-region="fuel-stats" class="mb-6">
    <div class="fuel-dashboard-stats grid grid-cols-1 sm:grid-cols-2 {{ auth()->user()->hasRole('fuel_staff') ? 'lg:grid-cols-3' : 'lg:grid-cols-4' }} gap-4">
        {{-- Managed Assets Card --}}
        <div class="bg-white border border-slate-200 border-l-4 border-l-blue-500 rounded-xl p-4 shadow-sm hover:shadow transition-all">
            <div class="flex items-center justify-between">
                <span class="metric-title text-xs font-bold uppercase tracking-wider">Managed Assets</span>
                <span class="metric-badge px-2 py-0.5 text-[10px] font-semibold rounded">Serviceable</span>
            </div>
            <div class="mt-3 flex items-center justify-between">
                <div>
                    <span class="metric-value text-2xl font-bold tracking-tight">{{ $serviceableAssignedVehiclesCount }}</span>
                    <span class="text-sm font-semibold text-slate-400">Vehicles</span>
                </div>
                <span class="metric-icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/>
                        <circle cx="7" cy="17" r="2"/>
                        <path d="M9 17h6"/>
                        <circle cx="17" cy="17" r="2"/>
                    </svg>
                </span>
            </div>
        </div>

        {{-- Total Liters Issued Card --}}
        <div class="bg-white border border-slate-200 border-l-4 border-l-cyan-500 rounded-xl p-4 shadow-sm hover:shadow transition-all">
            <div class="flex items-center justify-between">
                <span class="metric-title text-xs font-bold uppercase tracking-wider">Liters Issued</span>
                <span class="metric-badge px-2 py-0.5 text-[10px] font-semibold rounded">{{ auth()->user()->hasRole('fuel_staff') ? 'Total' : 'Monthly' }}</span>
            </div>
            <div class="mt-3 flex items-center justify-between">
                <span class="metric-value text-2xl font-bold tracking-tight">{{ number_format($litersIssued, 2) }} <span class="text-sm font-semibold">L</span></span>
                <span class="metric-icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5C6 11.1 5 13 5 15a7 7 0 0 0 7 7z"/>
                    </svg>
                </span>
            </div>
        </div>

        @unless(auth()->user()->hasRole('fuel_staff'))
        {{-- Pending Defect Requests Card --}}
        <div class="bg-white border border-slate-200 border-l-4 border-l-emerald-500 rounded-xl p-4 shadow-sm hover:shadow transition-all">
            <div class="flex items-center justify-between">
                <span class="metric-title text-xs font-bold uppercase tracking-wider">Pending Defect Requests</span>
                <span class="metric-badge px-2 py-0.5 text-[10px] font-semibold rounded">Action Needed</span>
            </div>
            <div class="mt-3 flex items-center justify-between">
                <span class="metric-value text-2xl font-bold tracking-tight">{{ $pendingDefectCount }}</span>
                <span class="metric-icon inline-flex items-center justify-center w-10 h-10 rounded-xl font-black text-xl select-none leading-none flex-shrink-0">₱</span>
            </div>
        </div>
        @endunless

        {{-- Pending Fuel Requests Card --}}
        <div class="bg-white border border-slate-200 border-l-4 rounded-xl p-4 shadow-sm hover:shadow transition-all">
            <div class="flex items-center justify-between">
                <span class="metric-title text-xs font-bold uppercase tracking-wider">Pending Fuel Requests</span>
                <span class="metric-badge px-2 py-0.5 text-[10px] font-semibold rounded">Slip Requests</span>
            </div>
            <div class="mt-3 flex items-center justify-between">
                <span class="metric-value text-2xl font-bold tracking-tight">{{ $pendingFuelCount }}</span>
                <span class="metric-icon inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="16" y1="13" x2="8" y2="13"/>
                        <line x1="16" y1="17" x2="8" y2="17"/>
                        <polyline points="10 9 9 9 8 9"/>
                    </svg>
                </span>
            </div>
        </div>
    </div>
</div>

{{-- Record Status Row --}}
@if(false)
<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
    <div class="bg-white border border-slate-200 border-l-4 border-l-emerald-500 rounded-xl p-5 shadow-sm flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Complete Records</span>
                <span class="px-2 py-0.5 text-[10px] font-semibold bg-emerald-50 text-emerald-700 rounded">Verified</span>
            </div>
            <p class="text-2xl font-bold text-emerald-600 tracking-tight">{{ $completeCount }}</p>
            <p class="text-xs text-slate-400 mt-1">Has receipt, slip, and trip ticket</p>
        </div>
        <div class="inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0" style="background-color: #d1fae5 !important; color: #059669 !important;">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </div>
    </div>

    <div class="bg-white border border-slate-200 border-l-4 border-l-amber-500 rounded-xl p-5 shadow-sm flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Incomplete Records</span>
                <span class="px-2 py-0.5 text-[10px] font-semibold bg-amber-50 text-amber-700 rounded">Action Needed</span>
            </div>
            <p class="text-2xl font-bold text-amber-600 tracking-tight">{{ $incompleteCount }}</p>
            <p class="text-xs text-slate-400 mt-1">Missing required documents</p>
        </div>
        <div class="inline-flex items-center justify-center w-10 h-10 rounded-xl flex-shrink-0" style="background-color: #fef3c7 !important; color: #d97706 !important;">
            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
        </div>
    </div>
</div>

{{-- Lower Section: Tables & Cards --}}
@endif
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    {{-- Department Vehicles Card --}}
    <div id="department-vehicles" class="fuel-dashboard-panel bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 flex items-center justify-between navy-card-header">
            <div class="flex items-center gap-2.5">
                <h3 class="text-sm font-bold text-white">{{ $isDriver ? 'My Assigned Vehicles' : 'Department Vehicles' }}</h3>
                <span data-dashboard-region="fuel-count-0" class="fuel-dashboard-count-badge px-2.5 py-0.5 text-[11px] font-semibold rounded-full">{{ $managedAssets->count() }} Vehicles</span>
            </div>
            <a href="{{ route('fuel.assets.index') }}" class="dashboard-view-all-btn">Manage &rarr;</a>
        </div>
        <div data-dashboard-region="assigned-vehicles" class="fuel-dashboard-panel-content p-5 divide-y divide-slate-100" tabindex="0" role="region" aria-label="Assigned vehicles">
            @forelse($assignedVehicles as $vehicle)
                <div class="flex justify-between items-center py-3 first:pt-0 last:pb-0">
                    <span class="text-sm font-semibold text-slate-700">{{ $vehicle->vehicle_display_identifier }}</span>
                    <span class="px-2.5 py-1 text-xs font-bold rounded-full border {{ $vehicle->status === 'unserviceable' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-blue-50 text-blue-700 border-blue-100' }}">{{ $vehicle->status }}</span>
                </div>
            @empty
                <div class="py-8 text-center">
                    <svg class="w-8 h-8 text-slate-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/></svg>
                    <p class="text-sm text-slate-500">{{ $isDriver ? 'No vehicles are assigned to you.' : 'No vehicles are assigned to your department.' }}</p>
                </div>
            @endforelse
        </div>
        <div class="fuel-dashboard-panel-pagination">
            @include('partials.numbered-pagination', ['paginator' => $assignedVehicles, 'showAlways' => true, 'paginationLabel' => 'Assigned vehicles pagination', 'itemLabel' => 'vehicles'])
        </div>
    </div>

    {{-- Recent Department Requests --}}
    <div id="department-requests" class="fuel-dashboard-panel bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="px-5 py-4 flex items-center justify-between navy-card-header">
            <div class="flex items-center gap-2.5">
                <h3 class="text-sm font-bold text-white">{{ $isDriver ? 'Recent My Requests' : 'Recent Department Requests' }}</h3>
                <span data-dashboard-region="fuel-count-1" class="fuel-dashboard-count-badge px-2.5 py-0.5 text-[11px] font-semibold rounded-full">{{ $recentRequests->total() }} Requests</span>
            </div>
            <a href="{{ route('fuel.withdrawal-slip.index') }}" class="dashboard-view-all-btn">View All &rarr;</a>
        </div>
        <div class="fuel-dashboard-panel-content table-body-scroll overflow-x-auto" tabindex="0" role="region" aria-label="Recent requests">
            <table data-auto-refresh-table class="fuel-recent-requests-table w-full text-sm">
                <thead class="bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Date</th>
                        <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Request</th>
                        <th class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-500">Vehicle</th>
                        <th class="px-5 py-3 text-right text-xs font-bold uppercase tracking-wider text-slate-500">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentRequests as $requestItem)
                        @php
                            $statusStyle = match (true) {
                                in_array($requestItem['status'], ['approved', 'completed', 'repaired'], true) => 'approved',
                                in_array($requestItem['status'], ['declined', 'rejected'], true) => 'declined',
                                str_starts_with($requestItem['status'], 'pending') || str_starts_with($requestItem['status'], 'awaiting') => 'pending',
                                default => 'other',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50 transition-colors {{ $requestItem['external'] ? 'fuel-external-request' : '' }}">
                            <td class="px-5 py-3.5 text-slate-600 font-medium">{{ $requestItem['date']?->format('M d, Y') }}</td>
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $requestItem['type'] }} @if($requestItem['external'])<span class="fuel-external-request__label block text-xs">Requested by: {{ $requestItem['requested_by'] }}</span>@endif</td>
                            <td class="px-5 py-3.5 font-medium text-slate-700">{{ $requestItem['vehicle'] ?: '—' }}</td>
                            <td class="px-5 py-3.5 text-right font-bold fuel-request-status--{{ $statusStyle }}">{{ ucfirst($requestItem['status']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-10 text-center">
                                <svg class="w-8 h-8 text-slate-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                <p class="text-sm text-slate-500">No requests yet.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="fuel-dashboard-panel-pagination">
            @include('partials.numbered-pagination', ['paginator' => $recentRequests, 'showAlways' => true, 'paginationLabel' => 'Recent requests pagination', 'itemLabel' => 'requests'])
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="{{ asset('js/dashboard-auto-refresh.js') }}?v={{ filemtime(public_path('js/dashboard-auto-refresh.js')) }}"></script>
@endsection
