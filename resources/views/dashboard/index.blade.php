@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<style>
    .dashboard-expiring-documents-scroll {
        overflow-x: hidden;
    }

    .dashboard-expiring-documents-table {
        width: 100%;
    }

    .dashboard-expiring-documents-table th,
    .dashboard-expiring-documents-table td {
        padding: 0.5rem 0.75rem;
        font-size: 0.8125rem;
    }

    .dashboard-expiring-documents-table .vehicle-cell {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        max-width: 150px; /* Provide a max-width so truncation works */
    }

    .dashboard-expiring-documents-table .expiry-cell,
    .dashboard-expiring-documents-table .time-left-cell,
    .dashboard-expiring-documents-table .action-cell {
        white-space: nowrap;
    }

    .dashboard-expiring-documents-table .action-cell {
        width: 5rem;
    }

    .dashboard-expiring-documents-table .action-cell,
    .dashboard-expiring-documents-table .action-cell * {
        overflow: visible;
    }

    .dashboard-expiring-documents-table .action-cell {
        padding-right: 0.875rem;
    }


    .dashboard-expiring-action-btn {
        width: 1.75rem;
        height: 1.75rem;
        padding: 0;
        flex: 0 0 auto;
    }

    .dashboard-expiring-action-btn svg {
        width: 0.875rem;
        height: 0.875rem;
    }

    @media (max-width: 767px) {
        .dashboard-expiring-documents-scroll {
            overflow-x: auto;
        }

        .dashboard-expiring-documents-table {
            min-width: 22rem;
        }
    }


</style>
<div class="mb-6">
    <h2 class="text-2xl font-bold text-gray-900">Dashboard Overview</h2>
    <p class="text-sm text-gray-500 mt-1">Welcome back, {{ $user->name }}. Here is the latest update on your fleet.</p>
</div>

{{-- =========================================================
     ADMIN DASHBOARD - sees everything
     ========================================================= --}}
@if(auth()->user()->hasRole('admin'))

    <div class="mb-8">
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                <div class="maint-stat-card">
                    <div class="maint-stat-card__label">Total Vehicles</div>
                    <div class="maint-stat-card__value-row">
                        <span class="maint-stat-card__icon maint-stat-card__icon--vehicles" aria-hidden="true">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/></svg>
                        </span>
                        <span class="maint-stat-card__value">{{ $totalVehicles }}</span>
                    </div>
                </div>
                <div class="maint-stat-card">
                    <div class="maint-stat-card__label">Serviceable</div>
                    <div class="maint-stat-card__value-row">
                        <span class="maint-stat-card__icon maint-stat-card__icon--success" aria-hidden="true">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
                        </span>
                        <span class="maint-stat-card__value text-green-600">{{ $serviceableVehicles }}</span>
                    </div>
                </div>
                <div class="maint-stat-card">
                    <div class="maint-stat-card__label">Unserviceable</div>
                    <div class="maint-stat-card__value-row">
                        <span class="maint-stat-card__icon maint-stat-card__icon--danger" aria-hidden="true">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                        </span>
                        <span class="maint-stat-card__value text-red-600">{{ $unserviceableVehicles }}</span>
                    </div>
                </div>
                <div class="maint-stat-card">
                    <div class="maint-stat-card__label">Pending Maintenance</div>
                    <div class="maint-stat-card__value-row">
                        <span class="maint-stat-card__icon maint-stat-card__icon--repair" aria-hidden="true">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                        </span>
                        <span class="maint-stat-card__value {{ $pendingMaintenances->count() > 0 ? 'text-orange-500' : '' }}">{{ $pendingMaintenances->count() }}</span>
                    </div>
                </div>
                <div class="maint-stat-card">
                    <div class="maint-stat-card__label">Fuel Expenses</div>
                    <div class="maint-stat-card__value-row">
                        <span class="maint-stat-card__icon maint-stat-card__icon--success" aria-hidden="true" style="background:#ecfdf5; color:#059669;">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 22V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v17M15 11a2 2 0 0 1 2-2h1a2 2 0 0 1 2 2v4a2 2 0 0 1-2 2h-1M3 22h10M7 9h2"/></svg>
                        </span>
                        <span class="maint-stat-card__value maint-stat-card__value--currency text-emerald-600">&#8369;{{ number_format($totalFuelExpenses, 2) }}</span>
                    </div>
                </div>
                <div class="maint-stat-card">
                    <div class="maint-stat-card__label">Total Expenses</div>
                    <div class="maint-stat-card__value-row">
                        <span class="maint-stat-card__icon maint-stat-card__icon--expense" aria-hidden="true">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                        </span>
                        <span class="maint-stat-card__value maint-stat-card__value--currency">&#8369;{{ number_format($totalExpenses, 2) }}</span>
                    </div>
                </div>
        </div>
    </div>

    <div class="mb-8">
        <div class="dashboard-expiring-documents-grid grid grid-cols-1 gap-6 items-start md:grid-cols-2">
                <div class="maint-table-card maint-table-card--fluid">
                    <div class="maint-table-card__header">
                        <h3>Expiring Registrations</h3>
                        <span class="maint-badge maint-badge--danger">{{ $expiringRegistrations->count() }} Expiring</span>
                    </div>
                    <div class="dashboard-expiring-documents-scroll w-full">
                        <table class="maint-dashboard-table dashboard-expiring-documents-table divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th scope="col" class="vehicle-cell text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                                    <th scope="col" class="expiry-cell text-left text-xs font-medium uppercase tracking-wider">Expiry Date</th>
                                    <th scope="col" class="time-left-cell text-left text-xs font-medium uppercase tracking-wider">Time Left</th>
                                    <th scope="col" class="action-cell text-right text-xs font-medium uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($expiringRegistrations as $reg)
                                    @php $daysLeft = \Carbon\Carbon::now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($reg->expiry_date)->startOfDay(), false); @endphp
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="vehicle-cell text-sm font-medium text-gray-900">
                                            <div class="truncate" title="{{ $reg->vehicle->display_identifier ?? 'N/A' }}">{{ $reg->vehicle->display_identifier ?? 'N/A' }}</div>
                                        </td>
                                        <td class="expiry-cell text-sm text-red-600 font-medium">{{ \Carbon\Carbon::parse($reg->expiry_date)->format('M d, Y') }}</td>
                                        <td class="time-left-cell text-sm">
                                            @if($daysLeft > 0)
                                                <span class="text-orange-600 font-semibold">{{ (int)$daysLeft }}d left</span>
                                            @elseif($daysLeft == 0)
                                                <span class="text-red-600 font-bold">Due today</span>
                                            @else
                                                <span class="text-red-600 font-bold">{{ abs((int)$daysLeft) }}d overdue</span>
                                            @endif
                                        </td>
                                        <td class="action-cell text-right">
                                            <div class="maint-row-actions justify-end">
                                                <a href="{{ route('dashboard.update-document', ['type' => 'registration', 'vehicleId' => $reg->vehicle_id]) }}" class="maint-icon-btn maint-icon-btn--edit dashboard-expiring-action-btn" title="Update registration" aria-label="Update registration for {{ $reg->vehicle->display_identifier ?? 'Unknown' }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                @if($expiringRegistrations->isEmpty())
                                    <tr><td colspan="4" class="px-3 py-8 text-center text-gray-500 text-sm">No registrations expiring.</td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="maint-table-card maint-table-card--fluid">
                    <div class="maint-table-card__header">
                        <h3>Expiring Insurances</h3>
                        <span class="maint-badge maint-badge--danger">{{ $expiringInsurances->count() }} Expiring</span>
                    </div>
                    <div class="dashboard-expiring-documents-scroll w-full">
                        <table class="maint-dashboard-table dashboard-expiring-documents-table divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th scope="col" class="vehicle-cell text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                                    <th scope="col" class="expiry-cell text-left text-xs font-medium uppercase tracking-wider">Expiry Date</th>
                                    <th scope="col" class="time-left-cell text-left text-xs font-medium uppercase tracking-wider">Time Left</th>
                                    <th scope="col" class="action-cell text-right text-xs font-medium uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($expiringInsurances as $ins)
                                    @php $daysLeft = \Carbon\Carbon::now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($ins->expiry_date)->startOfDay(), false); @endphp
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="vehicle-cell text-sm font-medium text-gray-900">
                                            <div class="truncate" title="{{ $ins->vehicle->display_identifier ?? 'N/A' }}">{{ $ins->vehicle->display_identifier ?? 'N/A' }}</div>
                                        </td>
                                        <td class="expiry-cell text-sm text-red-600 font-medium">{{ \Carbon\Carbon::parse($ins->expiry_date)->format('M d, Y') }}</td>
                                        <td class="time-left-cell text-sm">
                                            @if($daysLeft > 0)
                                                <span class="text-orange-600 font-semibold">{{ (int)$daysLeft }}d left</span>
                                            @elseif($daysLeft == 0)
                                                <span class="text-red-600 font-bold">Due today</span>
                                            @else
                                                <span class="text-red-600 font-bold">{{ abs((int)$daysLeft) }}d overdue</span>
                                            @endif
                                        </td>
                                        <td class="action-cell text-right">
                                            <div class="maint-row-actions justify-end">
                                                <a href="{{ route('dashboard.update-document', ['type' => 'insurance', 'vehicleId' => $ins->vehicle_id]) }}" class="maint-icon-btn maint-icon-btn--edit dashboard-expiring-action-btn" title="Update insurance" aria-label="Update insurance for {{ $ins->vehicle->display_identifier ?? 'Unknown' }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                @if($expiringInsurances->isEmpty())
                                    <tr><td colspan="4" class="px-3 py-8 text-center text-gray-500 text-sm">No insurances expiring.</td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
        </div>
    </div>

    <div class="maint-table-card maint-table-card--fluid mb-8 p-6">
        <div class="maint-table-card__header">
            <h3>Vehicle & Fuel Expense Comparison</h3>
        </div>
        <div class="dashboard-chart-scroll" style="height: 300px;">
            <canvas id="staffExpenseChart"></canvas>
        </div>
    </div>

    <div class="maint-table-card maint-table-card--fluid mb-8 p-6">
        <div class="maint-table-card__header">
            <h3>Monthly Vehicle & Fuel Activity Summary</h3>
        </div>
        <div class="dashboard-chart-scroll" style="height: 300px;">
            <canvas id="activityChart"></canvas>
        </div>
    </div>

    {{-- Pending Fuel Withdrawal Slips --}}
    <div class="maint-table-card maint-table-card--fluid mb-8">
        <div class="maint-table-card__header flex justify-between items-center">
            <div class="flex items-center space-x-2">
                <h3>Pending Fuel Withdrawal Slips</h3>
                <span class="maint-badge {{ $pendingFuelSlips->count() > 0 ? 'maint-badge--danger' : 'maint-badge--info' }}">{{ $pendingFuelSlips->count() }} Pending</span>
            </div>
            <a href="{{ route('fuel.withdrawal-slip.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">View All Slips &rarr;</a>
        </div>
        <div class="overflow-x-auto w-full maint-table-card__scroll">
            <table class="maint-dashboard-table divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Slip #</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Driver / Charged To</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Plate Number</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">Quantity</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Date</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">Action</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($pendingFuelSlips as $slip)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">
                                {{ $slip->slip_number ?? ('SLIP-'.$slip->fuel_withdrawal_slip_id) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                {{ $slip->driver_name ?: ($slip->charged_to ?: 'N/A') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                {{ $slip->plate_number ?: 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-semibold text-blue-600">
                                {{ number_format($slip->quantity, 2) }} {{ $slip->unit ?: 'L' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                {{ $slip->date ? \Carbon\Carbon::parse($slip->date)->format('M d, Y') : $slip->created_at->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
                                <a href="{{ route('fuel.withdrawal-slip.review', $slip) }}" class="inline-flex items-center px-3 py-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium rounded-md shadow-sm transition-colors">
                                    Review & Approve
                                </a>
                            </td>
                        </tr>
                    @endforeach
                    @if($pendingFuelSlips->isEmpty())
                        <tr><td colspan="6" class="px-6 py-8 text-center text-gray-500 text-sm">No pending fuel withdrawal slips.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

    {{-- Recent Fuel Records --}}
    <div class="maint-table-card maint-table-card--fluid mb-8">
        <div class="maint-table-card__header flex justify-between items-center">
            <h3>Recent Fuel Records</h3>
            <a href="{{ route('fuel.records.index') }}" class="text-xs font-semibold text-blue-600 hover:text-blue-800">View All Fuel Records &rarr;</a>
        </div>
        <div class="overflow-x-auto w-full maint-table-card__scroll">
            <table class="maint-dashboard-table divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Date</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle / Asset</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Recorded By</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">Liters</th>
                        <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">Expense Amount</th>
                        <th scope="col" class="px-6 py-3 text-center text-xs font-medium uppercase tracking-wider">Status</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($recentFuelRecords as $fuelRec)
                        <tr class="hover:bg-gray-50 transition-colors">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                {{ $fuelRec->transaction_date ? \Carbon\Carbon::parse($fuelRec->transaction_date)->format('M d, Y') : $fuelRec->created_at->format('M d, Y') }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-semibold text-gray-900">
                                {{ $fuelRec->vehicle->display_identifier ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                                {{ $fuelRec->user->name ?? 'N/A' }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold text-blue-600">
                                {{ number_format($fuelRec->liters, 2) }} L
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-bold text-gray-900">
                                &#8369;{{ number_format($fuelRec->expense_amount, 2) }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                @if($fuelRec->approval_status === 'approved')
                                    <span class="maint-badge maint-badge--success">Approved</span>
                                @elseif($fuelRec->approval_status === 'pending')
                                    <span class="maint-badge maint-badge--warning">Pending</span>
                                @else
                                    <span class="maint-badge maint-badge--danger">{{ ucfirst($fuelRec->approval_status ?? 'Draft') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                    @if($recentFuelRecords->isEmpty())
                        <tr><td colspan="6" class="px-6 py-8 text-center text-gray-500 text-sm">No fuel records logged yet.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>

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
                                <div class="text-sm font-medium text-gray-900">{{ $maintenance->vehicle->display_identifier ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900 line-clamp-2" title="{{ $maintenance->description }}">{{ $maintenance->description }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="maint-badge maint-badge--repair">For Repair</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="maint-row-actions">
                                    <a href="{{ route('maintenance.index') }}" class="maint-icon-btn maint-icon-btn--view" title="View maintenance" aria-label="View maintenance for {{ $maintenance->vehicle->display_identifier ?? 'Unknown' }}">@include('partials.action-icons', ['name' => 'view'])</a>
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

    <div class="maint-table-card maint-table-card--fluid">
        <div class="maint-table-card__header">
            <h3>Comprehensive Fleet Status</h3>
            <span class="maint-badge maint-badge--success">Active Vehicles Only</span>
        </div>
        @include('dashboard._fleet_table', ['vehicles' => $vehicles])
    </div>

{{-- =========================================================
     MAINTENANCE STAFF (staff2) - maintenance only
     ========================================================= --}}
@elseif(auth()->user()->hasRole('staff2'))

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Total Vehicles</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--vehicles" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/></svg>
                </span>
                <span class="maint-stat-card__value">{{ $totalVehicles }}</span>
            </div>
        </div>
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Serviceable</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--success" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
                </span>
                <span class="maint-stat-card__value text-green-600">{{ $serviceableVehicles }}</span>
            </div>
        </div>
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Unserviceable</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--danger" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                </span>
                <span class="maint-stat-card__value text-red-600">{{ $unserviceableVehicles }}</span>
            </div>
        </div>
        <div class="maint-stat-card">
            <div class="maint-stat-card__label">Total Expenses</div>
            <div class="maint-stat-card__value-row">
                <span class="maint-stat-card__icon maint-stat-card__icon--expense" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12V7H5a2 2 0 0 1 0-4h14v4"/><path d="M3 5v14a2 2 0 0 0 2 2h16v-5"/><path d="M18 12a2 2 0 0 0 0 4h4v-4Z"/></svg>
                </span>
                <span class="maint-stat-card__value maint-stat-card__value--currency">&#8369;{{ number_format($totalExpenses, 2) }}</span>
            </div>
        </div>
    </div>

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
                                <div class="text-sm font-medium text-gray-900">{{ $maintenance->vehicle->display_identifier ?? 'N/A' }}</div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-900 line-clamp-2" title="{{ $maintenance->description }}">{{ $maintenance->description }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="maint-badge maint-badge--repair">For Repair</span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                <div class="maint-row-actions">
                                    <a href="{{ route('maintenance.index') }}" class="maint-icon-btn maint-icon-btn--pay" title="Record payment" aria-label="Record payment for {{ $maintenance->vehicle->display_identifier ?? 'Unknown' }}">@include('partials.action-icons', ['name' => 'pay'])</a>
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
     REGISTRATION STAFF (staff1) - registration and insurance only
     ========================================================= --}}
@elseif(auth()->user()->hasRole('staff1'))

    <div class="mb-8">
        <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="maint-stat-card">
                    <div class="maint-stat-card__label">Total Vehicles</div>
                    <div class="maint-stat-card__value-row">
                        <span class="maint-stat-card__icon maint-stat-card__icon--vehicles" aria-hidden="true">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/></svg>
                        </span>
                        <span class="maint-stat-card__value">{{ $totalVehicles }}</span>
                    </div>
                </div>
                <div class="maint-stat-card">
                    <div class="maint-stat-card__label">Expiring Registrations</div>
                    <div class="maint-stat-card__value-row">
                        <span class="maint-stat-card__icon maint-stat-card__icon--alert" aria-hidden="true">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                        </span>
                        <span class="maint-stat-card__value {{ $expiringRegistrations->count() > 0 ? 'text-red-500' : '' }}">{{ $expiringRegistrations->count() }}</span>
                    </div>
                </div>
                <div class="maint-stat-card">
                    <div class="maint-stat-card__label">Expiring Insurances</div>
                    <div class="maint-stat-card__value-row">
                        <span class="maint-stat-card__icon maint-stat-card__icon--danger" aria-hidden="true">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2-1 4-3 5.98-5.352A1 1 0 0 1 12 0a1 1 0 0 1 .9.65C15 3.05 17 5 19 6a1 1 0 0 1 1 1Z"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg>
                        </span>
                        <span class="maint-stat-card__value {{ $expiringInsurances->count() > 0 ? 'text-red-500' : '' }}">{{ $expiringInsurances->count() }}</span>
                    </div>
                </div>
                <div class="maint-stat-card">
                    <div class="maint-stat-card__label">Vehicles Serviceable</div>
                    <div class="maint-stat-card__value-row">
                        <span class="maint-stat-card__icon maint-stat-card__icon--success" aria-hidden="true">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
                        </span>
                        <span class="maint-stat-card__value text-green-600">{{ $serviceableVehicles }}</span>
                    </div>
                </div>
        </div>
    </div>

    <div class="mb-8">
        <div class="dashboard-expiring-documents-grid grid grid-cols-1 gap-6 items-start md:grid-cols-2">
                <div class="maint-table-card maint-table-card--fluid">
                    <div class="maint-table-card__header">
                        <h3>Expiring Registrations (30 days)</h3>
                        <span class="maint-badge maint-badge--danger">{{ $expiringRegistrations->count() }} Expiring</span>
                    </div>
                    <div class="dashboard-expiring-documents-scroll w-full">
                        <table class="maint-dashboard-table dashboard-expiring-documents-table divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th scope="col" class="vehicle-cell text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                                    <th scope="col" class="expiry-cell text-left text-xs font-medium uppercase tracking-wider">Expiry Date</th>
                                    <th scope="col" class="time-left-cell text-left text-xs font-medium uppercase tracking-wider">Time Left</th>
                                    <th scope="col" class="action-cell text-right text-xs font-medium uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($expiringRegistrations as $reg)
                                    @php $daysLeft = \Carbon\Carbon::now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($reg->expiry_date)->startOfDay(), false); @endphp
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="vehicle-cell text-sm font-medium text-gray-900">
                                            <div class="truncate" title="{{ $reg->vehicle->display_identifier ?? 'N/A' }}">{{ $reg->vehicle->display_identifier ?? 'N/A' }}</div>
                                        </td>
                                        <td class="expiry-cell text-sm text-red-600 font-medium">{{ \Carbon\Carbon::parse($reg->expiry_date)->format('M d, Y') }}</td>
                                        <td class="time-left-cell text-sm">
                                            @if($daysLeft > 0)
                                                <span class="text-orange-600 font-semibold">{{ (int)$daysLeft }}d left</span>
                                            @elseif($daysLeft == 0)
                                                <span class="text-red-600 font-bold">Due today</span>
                                            @else
                                                <span class="text-red-600 font-bold">{{ abs((int)$daysLeft) }}d overdue</span>
                                            @endif
                                        </td>
                                        <td class="action-cell text-right">
                                            <div class="maint-row-actions justify-end">
                                                <a href="{{ route('dashboard.update-document', ['type' => 'registration', 'vehicleId' => $reg->vehicle_id]) }}" class="maint-icon-btn maint-icon-btn--edit dashboard-expiring-action-btn" title="Update registration" aria-label="Update registration for {{ $reg->vehicle->display_identifier ?? 'Unknown' }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                @if($expiringRegistrations->isEmpty())
                                    <tr><td colspan="4" class="px-3 py-8 text-center text-gray-500 text-sm">No registrations expiring within 30 days.</td></tr>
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
                    <div class="dashboard-expiring-documents-scroll w-full">
                        <table class="maint-dashboard-table dashboard-expiring-documents-table divide-y divide-gray-200">
                            <thead>
                                <tr>
                                    <th scope="col" class="vehicle-cell text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                                    <th scope="col" class="expiry-cell text-left text-xs font-medium uppercase tracking-wider">Expiry Date</th>
                                    <th scope="col" class="time-left-cell text-left text-xs font-medium uppercase tracking-wider">Time Left</th>
                                    <th scope="col" class="action-cell text-right text-xs font-medium uppercase tracking-wider">Action</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($expiringInsurances as $ins)
                                    @php $daysLeft = \Carbon\Carbon::now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($ins->expiry_date)->startOfDay(), false); @endphp
                                    <tr class="hover:bg-gray-50 transition-colors">
                                        <td class="vehicle-cell text-sm font-medium text-gray-900">
                                            <div class="truncate" title="{{ $ins->vehicle->display_identifier ?? 'N/A' }}">{{ $ins->vehicle->display_identifier ?? 'N/A' }}</div>
                                        </td>
                                        <td class="expiry-cell text-sm text-red-600 font-medium">{{ \Carbon\Carbon::parse($ins->expiry_date)->format('M d, Y') }}</td>
                                        <td class="time-left-cell text-sm">
                                            @if($daysLeft > 0)
                                                <span class="text-orange-600 font-semibold">{{ (int)$daysLeft }}d left</span>
                                            @elseif($daysLeft == 0)
                                                <span class="text-red-600 font-bold">Due today</span>
                                            @else
                                                <span class="text-red-600 font-bold">{{ abs((int)$daysLeft) }}d overdue</span>
                                            @endif
                                        </td>
                                        <td class="action-cell text-right">
                                            <div class="maint-row-actions justify-end">
                                                <a href="{{ route('dashboard.update-document', ['type' => 'insurance', 'vehicleId' => $ins->vehicle_id]) }}" class="maint-icon-btn maint-icon-btn--edit dashboard-expiring-action-btn" title="Update insurance" aria-label="Update insurance for {{ $ins->vehicle->display_identifier ?? 'Unknown' }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                @if($expiringInsurances->isEmpty())
                                    <tr><td colspan="4" class="px-3 py-8 text-center text-gray-500 text-sm">No insurances expiring within 30 days.</td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
        </div>
    </div>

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
        // Destroy existing charts if any
        const existingExpenseChart = Chart.getChart('staffExpenseChart');
        if (existingExpenseChart) existingExpenseChart.destroy();
        const existingActivityChart = Chart.getChart('activityChart');
        if (existingActivityChart) existingActivityChart.destroy();

        // Vehicle Expense Comparison Chart
        const expenseCtx = document.getElementById('staffExpenseChart').getContext('2d');
        const staffData = @json($staffExpenseComparison ?? []);
        const expenseLabels = staffData.map(d => d.staff);
        const expenseValues = staffData.map(d => d.amount);
        const formatCurrency = (value) => 'PHP ' + Number(value).toLocaleString('en-PH', {minimumFractionDigits: 2});
        new Chart(expenseCtx, {
            type: 'bar',
            data: {
                labels: expenseLabels,
                datasets: [{
                    label: 'Total Expenses',
                    data: expenseValues,
                    backgroundColor: ['rgba(59,130,246,0.7)','rgba(239,68,68,0.7)','rgba(16,185,129,0.7)'],
                    borderColor: ['rgb(37,99,235)','rgb(220,38,38)','rgb(5,150,105)'],
                    borderWidth: 1,
                    borderRadius: 4,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {display: false},
                    tooltip: {callbacks: {label: ctx => formatCurrency(ctx.raw)}},
                    datalabels: {
                        anchor: 'end',
                        align: 'end',
                        offset: 2,
                        formatter: (value) => value ? formatCurrency(value) : '',
                        font: {size: 10, weight: '600'},
                        color: 'rgb(29,78,216)'
                    }
                },
                scales: {
                    y: {beginAtZero: true, ticks: {callback: v => formatCurrency(v)}}
                }
            }
        });

        // Monthly Vehicle Activity Summary Chart
        const activityCtx = document.getElementById('activityChart').getContext('2d');
        const activityData = @json($monthlyActivity ?? []);
        const activityLabels = activityData.map(d => d.month);
        const regData = activityData.map(d => d.registration);
        const insData = activityData.map(d => d.insurance);
        const maintData = activityData.map(d => d.maintenance);
        const fuelData = activityData.map(d => d.fuel);
        new Chart(activityCtx, {
            type: 'line',
            data: {
                labels: activityLabels,
                datasets: [
                    {label: 'Registration Renewals', data: regData, borderColor: 'rgb(21,128,61)', backgroundColor: 'rgba(34,197,94,0.3)', fill: false, tension: 0.4, pointRadius: 4, pointHoverRadius: 6},
                    {label: 'Insurance Renewals', data: insData, borderColor: 'rgb(190,24,93)', backgroundColor: 'rgba(236,72,153,0.3)', fill: false, tension: 0.4, pointRadius: 4, pointHoverRadius: 6},
                    {label: 'Maintenance Completed', data: maintData, borderColor: 'rgb(194,65,12)', backgroundColor: 'rgba(249,115,22,0.3)', fill: false, tension: 0.4, pointRadius: 4, pointHoverRadius: 6},
                    {label: 'Fuel Transactions', data: fuelData, borderColor: 'rgb(5,150,105)', backgroundColor: 'rgba(16,185,129,0.3)', fill: false, tension: 0.4, pointRadius: 4, pointHoverRadius: 6}
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {position: 'top'},
                    tooltip: {callbacks: {label: ctx => ctx.dataset.label + ': ' + ctx.raw}}
                },
                scales: {
                    x: {stacked: false},
                    y: {beginAtZero: true, stacked: false}
                }
            }
        });
    });
    </script>
@endif
@endsection
