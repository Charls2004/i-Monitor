@extends('layouts.app')
@section('title', auth()->user()->role === 'driver' || auth()->user()->role === 'fuel_staff' ? 'Notifications' : 'Reminders')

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
        <h2 class="text-2xl font-bold text-gray-900">
            @if(in_array(auth()->user()->role, ['driver', 'fuel_staff', 'department_head'], true))
                Notifications
            @else
                Reminders
            @endif
        </h2>
        <p class="text-sm text-gray-500 mt-1">
            @if(auth()->user()->role === 'driver')
                Activity involving you as a driver.
            @elseif(auth()->user()->role === 'department_head')
                System alerts and notifications for your department vehicles.
            @else
                System alerts, vehicle document expirations, and important messages.
            @endif
        </p>
    </div>
    @if($unreadCount > 0)
    <form method="POST" action="{{ route('notifications.mark-all-read') }}" class="flex-shrink-0 mt-1">
        @csrf
        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-gray-200 bg-white text-xs font-medium text-gray-600 hover:bg-blue-50 hover:text-blue-600 hover:border-blue-200 transition-colors">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            Mark all as read ({{ $unreadCount }})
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

@if(auth()->user()->role === 'driver')

{{-- ===== DRIVER: ACTIVITY FEED ===== --}}
<div class="maint-table-card">
    <div class="maint-table-card__header">
        <h3>&#128276; Activity Feed</h3>
        <span class="maint-badge maint-badge--info">{{ $unreadCount }} unread</span>
    </div>
    <div class="maint-table-card__scroll w-full" style="overflow-x:auto;">
        <table style="width:100%; border-collapse:collapse; table-layout:fixed;" class="divide-y divide-gray-200">
            <colgroup>
                <col style="width:auto;">   {{-- Activity --}}
                <col style="width:150px;">  {{-- Date & Time --}}
                <col style="width:90px;">   {{-- Action --}}
            </colgroup>
            <thead>
                <tr>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Activity</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider" style="width:150px;">Date &amp; Time</th>
                    <th scope="col" class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider" style="width:90px;">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($driverNotifications as $notification)
                    <tr class="hover:bg-blue-50/50 transition-colors {{ !$notification->is_read ? 'bg-blue-50/40' : 'bg-white' }}">
                        <td class="px-4 py-4 overflow-hidden">
                            <div class="flex items-start gap-3">
                                <div class="flex-shrink-0 mt-0.5 p-2 rounded-lg {{ $notification->expiry_type === 'withdrawal_slip_created' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                    @if($notification->expiry_type === 'withdrawal_slip_created')
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    @else
                                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm flex items-center {{ !$notification->is_read ? 'font-bold text-gray-900' : 'font-semibold text-gray-700' }}">
                                        @if(!$notification->is_read)
                                            <span class="inline-block h-2 w-2 rounded-full bg-blue-600 mr-1.5 flex-shrink-0" title="Unread"></span>
                                        @endif
                                        <span>{{ $notification->title }}</span>
                                    </div>
                                    <div class="text-sm text-gray-600 mt-0.5 whitespace-normal break-words">{!! $notification->message !!}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-600" style="width:150px;">
                            <div>{{ $notification->created_at ? $notification->created_at->format('M d, Y') : '—' }}</div>
                            <div class="text-xs text-gray-400 mt-0.5">{{ $notification->created_at ? $notification->created_at->format('h:i A') : '' }}</div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-right text-sm" style="width:90px;">
                            <div class="maint-row-actions">
                                <form method="POST" action="{{ route('notifications.read', $notification) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="maint-icon-btn maint-icon-btn--view maint-icon-btn--labeled" title="View notification" aria-label="View notification">
                                        View
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-6 py-12 text-center text-gray-500 text-sm">
                            <svg class="mx-auto h-12 w-12 text-gray-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            <p class="font-semibold text-gray-700">No notifications yet.</p>
                            <p class="text-gray-400 mt-1 text-xs">You'll be notified when a transaction is made in your name.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@elseif(!in_array(auth()->user()->role, ['fuel_staff', 'department_head'], true))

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
