@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900">Dashboard Overview</h2>
    <p class="text-sm text-gray-500 mt-1">Welcome back, {{ $user->name }}. Here is the latest update on your fleet.</p>
</div>

<!-- Stats Overview -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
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
    @if(auth()->user()->hasAnyRole(['admin', 'staff1']))
    <div class="maint-stat-card col-span-2 lg:col-span-1">
        <div class="maint-stat-card__label">Unread Alerts</div>
        <div class="maint-stat-card__value-row">
            <span class="maint-stat-card__icon maint-stat-card__icon--alert" aria-hidden="true">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            </span>
            <span class="maint-stat-card__value {{ $unreadNotifications > 0 ? 'text-orange-500' : '' }}">{{ $unreadNotifications }}</span>
        </div>
    </div>
    @endif
</div>

@if(auth()->user()->hasAnyRole(['admin', 'staff2']))
<!-- Pending Maintenance (view: admin; actions: staff2 only) -->
@php $maintActionCol = auth()->user()->hasRole('staff2'); @endphp
<div class="maint-table-card maint-table-card--fluid mb-8">
    <div class="maint-table-card__header">
        <h3>Maintenance For Repair</h3>
        <span class="maint-badge maint-badge--repair">{{ $pendingMaintenances->count() }} For Repair</span>
    </div>

    <div class="overflow-x-auto maint-table-card__scroll">
        <table class="maint-dashboard-table divide-y divide-gray-200">
            <thead>
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider w-[18%]">Vehicle</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Details</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider w-[14%]">Status</th>
                    @if($maintActionCol)
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider w-[10%]">Action</th>
                    @endif
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($pendingMaintenances as $maintenance)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $maintenance->vehicle->plate_number }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm text-gray-900 line-clamp-2" title="{{ $maintenance->description }}">{{ $maintenance->description }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="maint-badge maint-badge--repair">For Repair</span>
                        </td>
                        @if($maintActionCol)
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="maint-row-actions">
                                    <a href="{{ route('maintenance.index') }}" class="maint-icon-btn maint-icon-btn--pay" title="Record payment" aria-label="Record payment for {{ $maintenance->vehicle->plate_number }}">@include('partials.action-icons', ['name' => 'pay'])</a>
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
                @if($pendingMaintenances->isEmpty())
                    <tr><td colspan="{{ $maintActionCol ? 4 : 3 }}" class="px-6 py-8 text-center text-gray-500 text-sm">No pending maintenance requests.</td></tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
@endif

<!-- Fleet Status Table -->
<div class="maint-table-card maint-table-card--fluid">
    <div class="maint-table-card__header">
        <h3>Comprehensive Fleet Status</h3>
        <span class="maint-badge maint-badge--info">All Vehicles</span>
    </div>

    <div class="overflow-x-auto maint-table-card__scroll">
        <table class="maint-dashboard-table divide-y divide-gray-200">
            <thead>
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider w-[22%]">Vehicle</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider w-[12%]">Status</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Latest Registration (LTO)</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Latest Insurance</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider w-[8%]">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($vehicles as $vehicle)
                    @php
                        $latestReg = $vehicle->registrations->sortByDesc('expiry_date')->first();
                        $latestIns = $vehicle->insurances->sortByDesc('expiry_date')->first();
                        
                        $regStatus = 'None';
                        $regColor = 'text-gray-400';
                        if ($latestReg) {
                            $daysReg = \Carbon\Carbon::parse($latestReg->expiry_date)->diffInDays(now(), false);
                            if ($daysReg > 0) {
                                $regStatus = "Expired on " . $latestReg->expiry_date;
                                $regColor = "text-red-600 font-medium";
                            } elseif ($daysReg > -30) {
                                $regStatus = "Expiring soon (" . $latestReg->expiry_date . ")";
                                $regColor = "text-orange-500 font-medium";
                            } else {
                                $regStatus = "Valid until " . $latestReg->expiry_date;
                                $regColor = "text-green-600";
                            }
                        }

                        $insStatus = 'None';
                        $insColor = 'text-gray-400';
                        if ($latestIns) {
                            $daysIns = \Carbon\Carbon::parse($latestIns->expiry_date)->diffInDays(now(), false);
                            if ($daysIns > 0) {
                                $insStatus = "Expired on " . $latestIns->expiry_date;
                                $insColor = "text-red-600 font-medium";
                            } elseif ($daysIns > -30) {
                                $insStatus = "Expiring soon (" . $latestIns->expiry_date . ")";
                                $insColor = "text-orange-500 font-medium";
                            } else {
                                $insStatus = "Valid until " . $latestIns->expiry_date;
                                $insColor = "text-green-600";
                            }
                        }
                    @endphp
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="flex-shrink-0 h-10 w-10 bg-gray-100 rounded flex items-center justify-center overflow-hidden">
                                    @if($vehicle->image_url)
                                        <img src="{{ $vehicle->image_url }}" class="h-10 w-10 object-cover">
                                    @else
                                        <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                    @endif
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-900">{{ $vehicle->plate_number }}</div>
                                    <div class="text-xs text-gray-500">{{ $vehicle->classification_model }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="maint-badge {{ $vehicle->status === 'serviceable' ? 'maint-badge--success' : 'maint-badge--danger' }}">
                                {{ ucfirst($vehicle->status) }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm {{ $regColor }}">
                            {{ $regStatus }}
                        </td>
                        <td class="px-6 py-4 text-sm {{ $insColor }}">
                            {{ $insStatus }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="maint-row-actions">
                                <a href="{{ route('vehicle.profile', $vehicle) }}" class="maint-icon-btn maint-icon-btn--view" title="View vehicle profile" aria-label="View {{ $vehicle->plate_number }}">@include('partials.action-icons', ['name' => 'view'])</a>
                            </div>
                        </td>
                    </tr>
                @endforeach

                @if($vehicles->isEmpty())
                    <tr>
                        <td colspan="5" class="px-6 py-8 text-center text-gray-500 text-sm">
                            No vehicles found in the system.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
@endsection
