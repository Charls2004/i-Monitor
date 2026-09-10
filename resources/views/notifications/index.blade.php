@extends('layouts.app')
@section('title', auth()->user()->role === 'fuel_staff' ? 'Notifications' : 'Reminders')

@section('content')
<style>
    .dashboard-expiring-documents-scroll {
        overflow-x: hidden;
    }

    .dashboard-expiring-documents-table {
        width: 100%;
        table-layout: fixed;
    }

    .dashboard-expiring-documents-table th,
    .dashboard-expiring-documents-table td {
        padding: 0.45rem 0.625rem;
        font-size: 0.8125rem;
    }

    .dashboard-expiring-documents-table .vehicle-cell {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        width: 35%;
    }

    .dashboard-expiring-documents-table .expiry-cell {
        white-space: nowrap;
        width: 25%;
    }

    .dashboard-expiring-documents-table .time-left-cell {
        white-space: nowrap;
        width: 25%;
    }

    .dashboard-expiring-documents-table .action-cell {
        white-space: nowrap;
        width: 4rem;
        min-width: 4rem;
        padding-right: 0.875rem;
    }
    
    .dashboard-expiring-documents-table .action-cell * {
        overflow: visible;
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

<div class="mb-6 flex items-start justify-between gap-4 flex-wrap">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">{{ auth()->user()->role === 'fuel_staff' ? 'Notifications' : 'Reminders' }}</h2>
        <p class="text-sm text-gray-500 mt-1">System alerts, vehicle document expirations, and important messages.</p>
    </div>
    @if($unreadCount > 0)
    <form method="POST" action="{{ route('notifications.mark-all-read') }}" class="flex-shrink-0 mt-1">
        @csrf
        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-xs font-medium text-gray-600 hover:bg-red-50 hover:text-red-600 hover:border-red-200 transition-colors">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            Dismiss All ({{ $unreadCount }})
        </button>
    </form>
    @endif
</div>

@php
    /**
     * Helper: given a vehicle model, return the best identifier label.
     * Priority: plate_number → engine_number → chassis_number → "N/A"
     */
    $vehicleLabel = function ($vehicle) {
        if (!$vehicle) return 'N/A';
        if (!empty($vehicle->plate_number))   return $vehicle->plate_number;
        if (!empty($vehicle->engine_number))  return $vehicle->engine_number;
        if (!empty($vehicle->chassis_number)) return $vehicle->chassis_number;
        return 'N/A';
    };

    /**
     * Helper: render days-left badge HTML from a due_date string.
     */
    $daysLeftBadge = function ($due_date) {
        if (!$due_date) return '<span class="text-gray-400">—</span>';
        $days = \Carbon\Carbon::now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($due_date)->startOfDay(), false);
        if ($days > 0)  return '<span class="text-orange-600 font-semibold">' . (int)$days . ' ' . \Illuminate\Support\Str::plural('day', (int)$days) . ' left</span>';
        if ($days == 0) return '<span class="text-red-600 font-bold">Due today</span>';
        return '<span class="text-red-600 font-bold">' . abs((int)$days) . ' ' . \Illuminate\Support\Str::plural('day', abs((int)$days)) . ' overdue</span>';
    };
@endphp

@if(auth()->user()->role !== 'fuel_staff')

{{-- ===== REGISTRATION EXPIRATION BOX ===== --}}
<div class="dashboard-expiring-documents-grid grid grid-cols-1 gap-6 items-start md:grid-cols-2 mb-6">
<div class="maint-table-card maint-table-card--fluid">
    <div class="maint-table-card__header">
        <h3>Registration Expiring</h3>
        <span class="maint-badge maint-badge--danger">{{ $registrationNotifications->count() }} alert{{ $registrationNotifications->count() !== 1 ? 's' : '' }}</span>
    </div>
    <div class="dashboard-expiring-documents-scroll w-full">
        <table class="dashboard-expiring-documents-table divide-y divide-gray-200">
            <thead>
                <tr>
                    <th scope="col" class="vehicle-cell text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                    <th scope="col" class="expiry-cell text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expiry Date</th>
                    <th scope="col" class="time-left-cell text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time Left</th>
                    <th scope="col" class="action-cell text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($registrationNotifications as $notification)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="vehicle-cell">
                            <span class="text-sm font-semibold text-gray-900 truncate block" title="{{ $vehicleLabel($notification->vehicle) }}">{{ $vehicleLabel($notification->vehicle) }}</span>
                        </td>
                        <td class="expiry-cell text-sm text-gray-600">
                            @if($notification->due_date)
                                {{ \Carbon\Carbon::parse($notification->due_date)->format('M d, Y') }}
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="time-left-cell text-sm">
                            {!! $daysLeftBadge($notification->due_date) !!}
                        </td>
                        <td class="action-cell text-right">
                            <div class="maint-row-actions justify-end">
                                @if($notification->vehicle_id)
                                    <a href="{{ route('notifications.update-document', $notification) }}"
                                       class="maint-icon-btn maint-icon-btn--edit"
                                       title="Update registration"
                                       aria-label="Update registration">
                                        @include('partials.action-icons', ['name' => 'edit'])
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-gray-500 text-sm">
                            <svg class="mx-auto h-10 w-10 text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            No registration alerts. All registrations are up to date.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ===== INSURANCE EXPIRATION BOX ===== --}}
<div class="maint-table-card maint-table-card--fluid">
    <div class="maint-table-card__header">
        <h3>Insurance Expiring</h3>
        <span class="maint-badge maint-badge--danger">{{ $insuranceNotifications->count() }} alert{{ $insuranceNotifications->count() !== 1 ? 's' : '' }}</span>
    </div>
    <div class="dashboard-expiring-documents-scroll w-full">
        <table class="dashboard-expiring-documents-table divide-y divide-gray-200">
            <thead>
                <tr>
                    <th scope="col" class="vehicle-cell text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                    <th scope="col" class="expiry-cell text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expiry Date</th>
                    <th scope="col" class="time-left-cell text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time Left</th>
                    <th scope="col" class="action-cell text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($insuranceNotifications as $notification)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="vehicle-cell">
                            <span class="text-sm font-semibold text-gray-900 truncate block" title="{{ $vehicleLabel($notification->vehicle) }}">{{ $vehicleLabel($notification->vehicle) }}</span>
                        </td>
                        <td class="expiry-cell text-sm text-gray-600">
                            @if($notification->due_date)
                                {{ \Carbon\Carbon::parse($notification->due_date)->format('M d, Y') }}
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="time-left-cell text-sm">
                            {!! $daysLeftBadge($notification->due_date) !!}
                        </td>
                        <td class="action-cell text-right">
                            <div class="maint-row-actions justify-end">
                                @if($notification->vehicle_id)
                                    <a href="{{ route('notifications.update-document', $notification) }}"
                                       class="maint-icon-btn maint-icon-btn--edit"
                                       title="Update insurance"
                                       aria-label="Update insurance">
                                        @include('partials.action-icons', ['name' => 'edit'])
                                    </a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-gray-500 text-sm">
                            <svg class="mx-auto h-10 w-10 text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            No insurance alerts. All insurances are up to date.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</div>

{{-- ===== OTHER ALERTS (non-expiry types) ===== --}}
@if($notifications->isNotEmpty())
<div class="maint-table-card mb-6">
    <div class="maint-table-card__header">
        <h3>Other Alerts</h3>
        <span class="maint-badge maint-badge--info">{{ $unreadCount }} unread</span>
    </div>
    <div class="maint-table-card__scroll overflow-x-auto w-full">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reminder</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time Left</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($notifications as $notification)
                    <tr class="hover:bg-gray-50 transition-colors bg-blue-50/30">
                        <td class="px-6 py-4 w-1/3">
                            <div class="text-sm font-bold text-gray-900">{{ $notification->title }}</div>
                            <div class="text-sm text-gray-500 mt-1 whitespace-normal break-words">{!! $notification->message !!}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                            @if($notification->due_date)
                                {{ \Carbon\Carbon::parse($notification->due_date)->format('M d, Y') }}
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm">
                            {!! $daysLeftBadge($notification->due_date) !!}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="maint-row-actions justify-end">
                                <form method="POST" action="{{ route('notifications.read', $notification) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="maint-icon-btn maint-icon-btn--read" title="Mark as read" aria-label="Mark as read">
                                        @include('partials.action-icons', ['name' => 'read'])
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@else
{{-- ===== FUEL STAFF: unserviceable alerts ===== --}}
<div class="maint-table-card">
    <div class="maint-table-card__header">
        <h3>Unserviceable Vehicle Alerts</h3>
        <span class="maint-badge maint-badge--danger">{{ $unreadCount }} unread</span>
    </div>
    <div class="maint-table-card__scroll overflow-x-auto w-full">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Message</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($notifications as $notification)
                    <tr class="hover:bg-gray-50 transition-colors bg-red-50/30">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="text-sm font-semibold text-gray-900">{{ $vehicleLabel($notification->vehicle) }}</span>
                        </td>
                        <td class="px-6 py-4 w-1/2">
                            <div class="text-sm font-bold text-gray-900">{{ $notification->title }}</div>
                            <div class="text-sm text-gray-500 mt-1 whitespace-normal break-words">{!! $notification->message !!}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                            {{ $notification->created_at->format('M d, Y h:i A') }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="maint-row-actions justify-end">
                                <form method="POST" action="{{ route('notifications.read', $notification) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="maint-icon-btn maint-icon-btn--read" title="Mark as read" aria-label="Mark as read">
                                        @include('partials.action-icons', ['name' => 'read'])
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center text-gray-500 text-sm">
                            <svg class="mx-auto h-12 w-12 text-gray-400 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <p class="font-medium text-gray-600">No unserviceable vehicles.</p>
                            <p class="text-gray-400 mt-1 text-xs">All good here.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

@endsection
