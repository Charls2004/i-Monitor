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
        <div class="maint-stat-card__value">{{ $totalVehicles }}</div>
    </div>
    <div class="maint-stat-card">
        <div class="maint-stat-card__label">Serviceable</div>
        <div class="maint-stat-card__value text-green-600">{{ $serviceableVehicles }}</div>
    </div>
    <div class="maint-stat-card">
        <div class="maint-stat-card__label">Unserviceable</div>
        <div class="maint-stat-card__value text-red-600">{{ $unserviceableVehicles }}</div>
    </div>
    <div class="maint-stat-card">
        <div class="maint-stat-card__label">Total Expenses</div>
        <div class="maint-stat-card__value text-lg">₱{{ number_format($totalExpenses, 2) }}</div>
    </div>
    @if(auth()->user()->hasAnyRole(['admin', 'staff1']))
    <div class="maint-stat-card col-span-2 lg:col-span-1">
        <div class="maint-stat-card__label">Unread Alerts</div>
        <div class="maint-stat-card__value {{ $unreadNotifications > 0 ? 'text-orange-500' : '' }}">{{ $unreadNotifications }}</div>
    </div>
    @endif
</div>

@if(auth()->user()->hasAnyRole(['admin', 'staff2']))
<!-- Pending Maintenance (Staff 2 / Admin) -->
<div class="maint-table-card mb-8">
    <div class="maint-table-card__header">
        <h3>Maintenance For Repair</h3>
        <span class="maint-badge maint-badge--repair">{{ $pendingMaintenances->count() }} For Repair</span>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200" style="min-width:560px;">
            <thead>
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Details</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Status</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($pendingMaintenances as $maintenance)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-medium text-gray-900">{{ $maintenance->vehicle->plate_number }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="text-sm text-gray-900 line-clamp-1" title="{{ $maintenance->description }}">{{ Str::limit($maintenance->description, 40) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="maint-badge maint-badge--repair">For Repair</span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="maint-row-actions">
                                <a href="{{ route('maintenance.index') }}" class="maint-icon-btn maint-icon-btn--pay" title="Record payment" aria-label="Record payment">@include('partials.action-icons', ['name' => 'pay'])</a>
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
@endif

<!-- Fleet Status Table -->
<div class="maint-table-card">
    <div class="maint-table-card__header">
        <h3>Comprehensive Fleet Status</h3>
        <span class="maint-badge maint-badge--info">All Vehicles</span>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200" style="min-width:600px;">
            <thead>
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Status</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Latest Registration (LTO)</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Latest Insurance</th>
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
                        <td class="px-6 py-4 whitespace-nowrap text-sm {{ $regColor }}">
                            {{ $regStatus }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm {{ $insColor }}">
                            {{ $insStatus }}
                        </td>
                    </tr>
                @endforeach
                
                @if($vehicles->isEmpty())
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-gray-500 text-sm">
                            No vehicles found in the system.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>
@endsection
