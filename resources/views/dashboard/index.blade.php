@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900">Dashboard Overview</h2>
    <p class="text-sm text-gray-500 mt-1">Welcome back, {{ $user->name }}. Here is the latest update on your fleet.</p>
</div>

<!-- Stats Overview -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-lg border border-gray-200 p-5 shadow-sm">
        <div class="text-sm font-medium text-gray-500 truncate">Total Vehicles</div>
        <div class="mt-1 text-3xl font-semibold text-gray-900">{{ $totalVehicles }}</div>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 p-5 shadow-sm">
        <div class="text-sm font-medium text-gray-500 truncate">Serviceable</div>
        <div class="mt-1 text-3xl font-semibold text-green-600">{{ $serviceableVehicles }}</div>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 p-5 shadow-sm">
        <div class="text-sm font-medium text-gray-500 truncate">Unserviceable</div>
        <div class="mt-1 text-3xl font-semibold text-red-600">{{ $unserviceableVehicles }}</div>
    </div>

    <div class="bg-white rounded-lg border border-gray-200 p-5 shadow-sm">
        <div class="text-sm font-medium text-gray-500 truncate">Total Expenses</div>
        <div class="mt-1 text-xl font-semibold text-gray-900 mt-2">₱{{ number_format($totalExpenses, 2) }}</div>
    </div>

    @if(auth()->user()->hasAnyRole(['admin', 'staff1']))
    <div class="bg-white rounded-lg border border-gray-200 p-5 shadow-sm col-span-2 lg:col-span-1">
        <div class="text-sm font-medium text-gray-500 truncate">Unread Alerts</div>
        <div class="mt-1 text-3xl font-semibold {{ $unreadNotifications > 0 ? 'text-orange-500' : 'text-gray-900' }}">{{ $unreadNotifications }}</div>
    </div>
    @endif
</div>

@if(auth()->user()->hasAnyRole(['admin', 'staff2']))
<!-- Pending Maintenance (Staff 2 / Admin) -->
<div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden mb-8">
    <div class="p-5 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
        <h3 class="font-medium text-gray-900 text-lg">Pending Maintenance Requests</h3>
        <span class="text-xs font-medium bg-yellow-100 text-yellow-800 py-1 px-2 rounded-full">{{ $pendingMaintenances->count() }} Pending</span>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200" style="min-width:560px;">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date & Details</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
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
                            <div class="text-xs text-gray-500">{{ $maintenance->maintenance_date }} &bull; ₱{{ number_format($maintenance->total_cost, 2) }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($maintenance->is_done)
                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-md bg-blue-100 text-blue-800">Done (Unpaid)</span>
                            @else
                                <span class="px-2 py-1 inline-flex text-xs leading-5 font-semibold rounded-md bg-gray-100 text-gray-800">Pending</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                            <form method="POST" action="{{ route('maintenance.mark-paid', $maintenance) }}" class="inline" onsubmit="return confirm('Mark this maintenance as paid?');">
                                @csrf
                                <button type="submit" class="bg-green-100 text-green-700 hover:bg-green-200 px-3 py-1 rounded-md text-xs font-bold transition-colors">Mark Paid</button>
                            </form>
                            <a href="{{ route('maintenance.edit', $maintenance) }}" class="ml-3 text-blue-600 hover:text-blue-900 text-xs font-semibold">Edit</a>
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
<div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
    <div class="p-5 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
        <h3 class="font-medium text-gray-900 text-lg">Comprehensive Fleet Status</h3>
        <span class="text-xs font-medium bg-blue-100 text-blue-800 py-1 px-2 rounded-full">All Vehicles</span>
    </div>
    
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200" style="min-width:600px;">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Latest Registration (LTO)</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Latest Insurance</th>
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
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $vehicle->status === 'serviceable' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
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
