@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900">Dashboard Overview</h2>
    <p class="text-sm text-gray-500 mt-1">Welcome back, {{ $user->name }}. Here is the latest update on your fleet.</p>
</div>

{{-- =========================================================
     ADMIN DASHBOARD — sees everything
     ========================================================= --}}
@if(auth()->user()->hasRole('admin'))

    {{-- Stat Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8 dashboard-stat-grid">
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Total Vehicles</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--vehicles" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
                </span>
                <span class="maint-stat-card__value">{{ $totalVehicles }}</span>
            </div>
        </div>
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Serviceable</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--success" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <span class="maint-stat-card__value text-green-600">{{ $serviceableVehicles }}</span>
            </div>
        </div>
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Unserviceable</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--danger" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <span class="maint-stat-card__value text-red-600">{{ $unserviceableVehicles }}</span>
            </div>
        </div>
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Total Expenses</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--expense" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <span class="maint-stat-card__value maint-stat-card__value--currency">₱{{ number_format($totalExpenses, 2) }}</span>
            </div>
        </div>
        <div class="maint-stat-card col-span-2 lg:col-span-1">
            <div class="maint-stat-card__label">Pending Maintenance</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--repair" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                </span>
                <span class="maint-stat-card__value {{ $pendingMaintenances->count() > 0 ? 'text-orange-500' : '' }}">{{ $pendingMaintenances->count() }}</span>
            </div>
        </div>
        <div class="maint-stat-card col-span-2 lg:col-span-1">
            <div class="maint-stat-card__label">Expiring Registrations</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--alert" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </span>
                <span class="maint-stat-card__value {{ $expiringRegistrations->count() > 0 ? 'text-red-500' : '' }}">{{ $expiringRegistrations->count() }}</span>
            </div>
        </div>
    </div>

    {{-- Admin: Expense Chart --}}
    <div class="maint-table-card maint-table-card--fluid mb-8 p-6">
        <div class="maint-table-card__header">
            <h3>Staff Expense Comparison</h3>
            <span class="text-sm text-gray-500">Registrations & Insurances (Staff 1) vs Maintenance (Staff 2)</span>
        </div>
        <div class="dashboard-chart-scroll">
            <div class="dashboard-chart-inner" style="height: 300px;">
                <canvas id="expenseChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Admin: Pending Maintenance Table --}}
    <div class="maint-table-card maint-table-card--fluid mb-8">
        <div class="maint-table-card__header">
            <h3>Pending Maintenance</h3>
            <span class="maint-badge maint-badge--repair">{{ $pendingMaintenances->count() }} For Repair</span>
        </div>
        <div class="overflow-x-auto w-full maint-table-card__scroll">
            <table class="maint-dashboard-table divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider w-[18%]">Vehicle</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Details</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider w-[14%]">Status</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider w-[10%]">Action</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($pendingMaintenances as $maintenance)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ $maintenance->vehicle->plate_number ?? '—' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900 line-clamp-2" title="{{ $maintenance->description }}">{{ $maintenance->description }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="maint-badge maint-badge--repair">For Repair</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="maint-row-actions">
                                    <a href="{{ route('maintenance.index') }}" class="maint-icon-btn maint-icon-btn--view" title="View maintenance" aria-label="View maintenance for {{ $maintenance->vehicle->plate_number ?? 'Unknown' }}">@include('partials.action-icons', ['name' => 'view'])</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    @if($pendingMaintenances->isEmpty())
                        <tr><td colspan="4" class="px-6 py-8 text-center text-gray-500 text-sm">No pending maintenance requests.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    {{-- Admin: Expiring Registrations & Insurances --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <div class="maint-table-card maint-table-card--fluid">
            <div class="maint-table-card__header">
                <h3>Expiring Registrations (30 days)</h3>
                <span class="maint-badge maint-badge--danger">{{ $expiringRegistrations->count() }} Expiring</span>
            </div>
            <div class="overflow-x-auto w-full maint-table-card__scroll">
                <table class="maint-dashboard-table divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Expiry Date</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($expiringRegistrations as $reg)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $reg->vehicle->plate_number ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-red-600 font-medium">{{ $reg->expiry_date }}</td>
                            </tr>
                        @endforeach
                        @if($expiringRegistrations->isEmpty())
                            <tr><td colspan="2" class="px-6 py-8 text-center text-gray-500 text-sm">No registrations expiring within 30 days.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <div class="maint-table-card maint-table-card--fluid">
            <div class="maint-table-card__header">
                <h3>Expiring Insurances (30 days)</h3>
                <span class="maint-badge maint-badge--danger">{{ $expiringInsurances->count() }} Expiring</span>
            </div>
            <div class="overflow-x-auto w-full maint-table-card__scroll">
                <table class="maint-dashboard-table divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Expiry Date</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($expiringInsurances as $ins)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $ins->vehicle->plate_number ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-red-600 font-medium">{{ $ins->expiry_date }}</td>
                            </tr>
                        @endforeach
                        @if($expiringInsurances->isEmpty())
                            <tr><td colspan="2" class="px-6 py-8 text-center text-gray-500 text-sm">No insurances expiring within 30 days.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Admin: Full Fleet Status --}}
    <div class="maint-table-card maint-table-card--fluid">
        <div class="maint-table-card__header">
            <h3>Comprehensive Fleet Status</h3>
            <span class="maint-badge maint-badge--success">Active Vehicles Only</span>
        </div>
        @include('dashboard._fleet_table', ['vehicles' => $vehicles])
    </div>


{{-- =========================================================
     MAINTENANCE STAFF (staff2) — maintenance only
     ========================================================= --}}
@elseif(auth()->user()->hasRole('staff2'))

    {{-- Stat Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8 dashboard-stat-grid">
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Total Vehicles</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--vehicles" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
                </span>
                <span class="maint-stat-card__value">{{ $totalVehicles }}</span>
            </div>
        </div>
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Serviceable</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--success" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <span class="maint-stat-card__value text-green-600">{{ $serviceableVehicles }}</span>
            </div>
        </div>
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Unserviceable</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--danger" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <span class="maint-stat-card__value text-red-600">{{ $unserviceableVehicles }}</span>
            </div>
        </div>
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Total Expenses</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--expense" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <span class="maint-stat-card__value maint-stat-card__value--currency">₱{{ number_format($totalExpenses, 2) }}</span>
            </div>
        </div>
    </div>

    {{-- Maintenance Staff: Pending Maintenance Table --}}
    <div class="maint-table-card maint-table-card--fluid mb-8">
        <div class="maint-table-card__header">
            <h3>Maintenance For Repair</h3>
            <span class="maint-badge maint-badge--repair">{{ $pendingMaintenances->count() }} For Repair</span>
        </div>
        <div class="overflow-x-auto w-full maint-table-card__scroll">
            <table class="maint-dashboard-table divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider w-[18%]">Vehicle</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Details</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider w-[14%]">Status</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider w-[10%]">Action</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($pendingMaintenances as $maintenance)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">{{ $maintenance->vehicle->plate_number ?? '—' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900 line-clamp-2" title="{{ $maintenance->description }}">{{ $maintenance->description }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="maint-badge maint-badge--repair">For Repair</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="maint-row-actions">
                                    <a href="{{ route('maintenance.index') }}" class="maint-icon-btn maint-icon-btn--pay" title="Record payment" aria-label="Record payment for {{ $maintenance->vehicle->plate_number ?? 'Unknown' }}">@include('partials.action-icons', ['name' => 'pay'])</a>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    @if($pendingMaintenances->isEmpty())
                        <tr><td colspan="4" class="px-6 py-8 text-center text-gray-500 text-sm">No pending maintenance requests.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>


{{-- =========================================================
     REGISTRATION STAFF (staff1) — registration & insurance only
     ========================================================= --}}
@elseif(auth()->user()->hasRole('staff1'))

    {{-- Stat Cards --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8 dashboard-stat-grid">
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Total Vehicles</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--vehicles" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
                </span>
                <span class="maint-stat-card__value">{{ $totalVehicles }}</span>
            </div>
        </div>
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Expiring Registrations</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--alert" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </span>
                <span class="maint-stat-card__value {{ $expiringRegistrations->count() > 0 ? 'text-red-500' : '' }}">{{ $expiringRegistrations->count() }}</span>
            </div>
        </div>
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Expiring Insurances</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--danger" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </span>
                <span class="maint-stat-card__value {{ $expiringInsurances->count() > 0 ? 'text-red-500' : '' }}">{{ $expiringInsurances->count() }}</span>
            </div>
        </div>
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Vehicles Serviceable</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--success" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <span class="maint-stat-card__value text-green-600">{{ $serviceableVehicles }}</span>
            </div>
        </div>
    </div>

    {{-- Registration Staff: Expiring Registrations & Insurances --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <div class="maint-table-card maint-table-card--fluid">
            <div class="maint-table-card__header">
                <h3>Expiring Registrations (30 days)</h3>
                <span class="maint-badge maint-badge--danger">{{ $expiringRegistrations->count() }} Expiring</span>
            </div>
            <div class="overflow-x-auto w-full maint-table-card__scroll">
                <table class="maint-dashboard-table divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">OR Number</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Expiry Date</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider w-[8%]">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($expiringRegistrations as $reg)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $reg->vehicle->plate_number ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-gray-600">{{ $reg->or_number ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-red-600 font-medium">{{ $reg->expiry_date }}</td>
                                <td class="px-6 py-4 text-right">
                                    <div class="maint-row-actions">
                                        <a href="{{ route('vehicle-documents.index') }}" class="maint-icon-btn maint-icon-btn--view" title="View registration">@include('partials.action-icons', ['name' => 'view'])</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        @if($expiringRegistrations->isEmpty())
                            <tr><td colspan="4" class="px-6 py-8 text-center text-gray-500 text-sm">No registrations expiring within 30 days.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>

        <div class="maint-table-card maint-table-card--fluid">
            <div class="maint-table-card__header">
                <h3>Expiring Insurances (30 days)</h3>
                <span class="maint-badge maint-badge--danger">{{ $expiringInsurances->count() }} Expiring</span>
            </div>
            <div class="overflow-x-auto w-full maint-table-card__scroll">
                <table class="maint-dashboard-table divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Expiry Date</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider w-[8%]">Action</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($expiringInsurances as $ins)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4 text-sm font-medium text-gray-900">{{ $ins->vehicle->plate_number ?? '—' }}</td>
                                <td class="px-6 py-4 text-sm text-red-600 font-medium">{{ $ins->expiry_date }}</td>
                                <td class="px-6 py-4 text-right">
                                    <div class="maint-row-actions">
                                        <a href="{{ route('vehicle-documents.index') }}" class="maint-icon-btn maint-icon-btn--view" title="View insurance">@include('partials.action-icons', ['name' => 'view'])</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        @if($expiringInsurances->isEmpty())
                            <tr><td colspan="3" class="px-6 py-8 text-center text-gray-500 text-sm">No insurances expiring within 30 days.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Registration Staff: Fleet Status (registrations & insurance columns only) --}}
    <div class="maint-table-card maint-table-card--fluid">
        <div class="maint-table-card__header">
            <h3>Fleet Registration & Insurance Status</h3>
            <span class="maint-badge maint-badge--info">All Vehicles</span>
        </div>
        @include('dashboard._fleet_table', ['vehicles' => $vehicles])
    </div>

@endif

@endsection

@section('scripts')
@if(auth()->user()->hasRole('admin'))
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels@2"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('expenseChart').getContext('2d');
    
    // Formatting numbers to peso
    const formatCurrency = (value) => {
        return '₱' + value.toLocaleString('en-PH', { minimumFractionDigits: 2 });
    };

    const monthlyData = @json($monthlyExpenses ?? []);
    const labels = monthlyData.map(d => d.month);
    const staff1Data = monthlyData.map(d => d.staff1);
    const staff2Data = monthlyData.map(d => d.staff2);

    Chart.register(ChartDataLabels);

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Staff 1 (Regs & Insurances)',
                    data: staff1Data,
                    backgroundColor: 'rgba(59, 130, 246, 0.7)', // blue-500
                    borderColor: 'rgb(37, 99, 235)', // blue-600
                    borderWidth: 1,
                    borderRadius: 4
                },
                {
                    label: 'Staff 2 (Maintenance)',
                    data: staff2Data,
                    backgroundColor: 'rgba(239, 68, 68, 0.7)', // red-500
                    borderColor: 'rgb(220, 38, 38)', // red-600
                    borderWidth: 1,
                    borderRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: true,
                    position: 'top'
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return formatCurrency(context.raw);
                        }
                    }
                },
                datalabels: {
                    anchor: 'end',
                    align: 'end',
                    offset: 2,
                    formatter: function(value) {
                        if (!value || value === 0) return '';
                        return '₱' + value.toLocaleString('en-PH', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
                    },
                    font: {
                        size: 10,
                        weight: '600'
                    },
                    color: function(context) {
                        return context.datasetIndex === 0 ? 'rgb(29, 78, 216)' : 'rgb(185, 28, 28)';
                    },
                    clip: false
                }
            },
            layout: {
                padding: {
                    top: 24
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₱' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });
});
</script>
@endif
@endsection
