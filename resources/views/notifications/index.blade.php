@extends('layouts.app')
@section('title', auth()->user()->hasAnyRole(['driver', 'staff2', 'admin', 'fuel_staff']) ? 'Notifications' : 'Reminders')

@section('content')
<style>
    .notification-external-request,
    .notification-external-request:hover,
    .notification-external-request > td,
    .notification-external-request:hover > td { background-color: #eff6ff; }
    .notification-external-request > td:first-child { border-left: 4px solid #1e3a5f; }
    .notification-external-request__label { color: #1e3a5f; }
    .reminder-days-urgent {
        display: inline-block;
        padding: 2px 6px;
        border-radius: 4px;
        background-color: #dc2626;
        color: #fff;
        font-weight: 600;
    }

    .dashboard-expiring-documents-scroll {
        overflow-x: hidden;
        overflow-y: auto;
        max-height: none;
        scrollbar-width: thin;
        scrollbar-color: #94a3b8 transparent;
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

    .dashboard-expiring-documents-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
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

    .reminder-controls { position: relative; z-index: 10; }
    .reminder-dropdown {
        position: relative;
        width: 220px;
        max-width: 100%;
        font-family: 'Inter', system-ui, sans-serif;
        font-size: 13px;
    }
    .reminder-dropdown__label {
        display: block;
        margin-bottom: 4px;
        color: #2c4268;
        font-size: 12px;
        font-weight: 500;
    }
    .reminder-dropdown__button {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        width: 100%;
        height: 38px;
        padding: 0 12px;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        background: #fff;
        color: #0f1f3d;
        font-family: inherit;
        font-size: 13px;
        text-align: left;
        cursor: pointer;
    }
    .reminder-dropdown__button:focus,
    .reminder-dropdown.is-open .reminder-dropdown__button {
        border-color: #0f1f3d;
        box-shadow: 0 0 0 3px rgba(15, 31, 61, .12);
        outline: none;
    }
    .reminder-dropdown__chevron { flex: none; transition: transform 160ms ease; }
    .reminder-dropdown.is-open .reminder-dropdown__chevron { transform: rotate(180deg); }
    .reminder-dropdown__list {
        position: absolute;
        top: calc(100% + 6px);
        left: 0;
        z-index: 30;
        width: 100%;
        max-height: min(300px, 50vh);
        overflow-y: auto;
        padding: 4px;
        border: 1px solid #e5eaf0;
        border-radius: 10px;
        background: #fff;
        box-shadow: 0 10px 24px rgba(15, 31, 61, .14);
    }
    .reminder-dropdown__list[hidden] { display: none; }
    .reminder-dropdown.is-flipped .reminder-dropdown__list { top: auto; bottom: calc(100% + 6px); }
    .reminder-dropdown__option {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        width: 100%;
        padding: 9px 10px;
        border: 0;
        border-radius: 7px;
        background: #fff;
        color: #1f2937;
        font-family: inherit;
        font-size: 13px;
        text-align: left;
        cursor: pointer;
    }
    .reminder-dropdown__option:hover,
    .reminder-dropdown__option:focus { background: #f1f5f9; outline: none; }
    .reminder-dropdown__option.is-selected { background: #e9eef6; color: #0f1f3d; font-weight: 600; }
    .reminder-dropdown__option.is-selected:hover,
    .reminder-dropdown__option.is-selected:focus { background: #f1f5f9; }
    .reminder-dropdown__check { flex: none; visibility: hidden; }
    .reminder-dropdown__option.is-selected .reminder-dropdown__check { visibility: visible; }

    .notification-feed-scroll {
        overflow-x: hidden !important;
    }

    .maint-table-card__scroll > table.notification-feed-table {
        width: 100%;
        min-width: 0;
        table-layout: fixed;
    }

    .notification-feed-table td,
    .notification-feed-table td * {
        min-width: 0;
    }

    .notification-feed-table .notification-feed-copy,
    .notification-feed-table .notification-feed-title {
        width: 100%;
        max-width: 100%;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .notification-feed-table .notification-feed-message,
    .notification-feed-table .notification-feed-message * {
        white-space: normal !important;
        overflow-wrap: anywhere;
    }

    @media (max-width: 767px) {
        .notification-page-heading {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 0.75rem;
            margin-bottom: 1rem;
        }

        .notification-page-heading > form,
        .notification-page-heading > form > button {
            width: 100%;
        }

        .notification-page-heading > form > button {
            justify-content: center;
            min-height: 2.75rem;
        }

        .notification-mobile-feed-scroll {
            overflow: visible !important;
        }

        .notification-mobile-feed.im-mobile-cards tbody {
            gap: 0.625rem;
            padding: 0.625rem;
        }

        .notification-mobile-feed.im-mobile-cards tbody tr:not(.is-empty) {
            gap: 0;
            padding: 0.875rem;
        }

        .notification-mobile-feed.im-mobile-cards tbody td:not([colspan]) {
            padding: 0.45rem 0 !important;
        }

        .notification-mobile-feed.im-mobile-cards tbody td[data-label="Vehicle"] {
            align-items: flex-start;
            border-bottom: 1px solid #e5e7eb;
            padding-top: 0 !important;
            padding-bottom: 0.75rem !important;
        }

        .notification-mobile-feed.im-mobile-cards tbody td[data-label="Message"] {
            display: block !important;
            text-align: left !important;
            padding-top: 0.75rem !important;
            padding-bottom: 0.75rem !important;
        }

        .notification-mobile-feed.im-mobile-cards tbody td[data-label="Message"]::before {
            display: block;
            margin: 0 0 0.35rem;
        }

        .notification-mobile-feed.im-mobile-cards tbody td[data-label="Message"] > * {
            width: 100%;
            max-width: 100%;
        }

        .notification-mobile-feed.im-mobile-cards tbody td[data-label="Date"] {
            border-top: 1px solid #eef2f7;
            padding-top: 0.75rem !important;
        }

        .notification-mobile-feed.im-mobile-cards tbody td[data-label="Action"] {
            padding-bottom: 0 !important;
        }

        .notification-mobile-feed.im-mobile-cards .maint-row-actions,
        .notification-mobile-feed.im-mobile-cards .maint-row-actions form {
            display: flex;
            justify-content: flex-end;
        }

        .dashboard-expiring-documents-scroll {
            overflow-x: auto;
            overflow-y: visible;
            max-height: none;
            scrollbar-gutter: auto;
        }
        .dashboard-expiring-documents-table {
            min-width: 22rem;
        }
    }
</style>

<div class="{{ auth()->user()->hasAnyRole(['driver', 'department_head']) ? 'notification-page-heading' : '' }} mb-6 flex items-start justify-between gap-4 flex-wrap">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">
            @if(auth()->user()->hasAnyRole(['driver', 'staff2', 'admin', 'fuel_staff', 'department_head']))
                Notifications
            @else
                Reminders
            @endif
        </h2>
        <p class="text-sm text-gray-500 mt-1">
            @if(auth()->user()->hasRole('driver'))
                Activity involving you as a driver.
            @elseif(auth()->user()->hasAnyRole(['staff2', 'admin']))
                Maintenance requests and system activity requiring your attention.
            @elseif(auth()->user()->hasRole('department_head'))
                System alerts and notifications for your department vehicles.
            @elseif(auth()->user()->hasRole('staff1'))
                Current registration and insurance expirations within {{ config('reminders.expiry_window_days', 30) }} days.
            @else
                System alerts, vehicle document expirations, and important messages.
            @endif
        </p>
    </div>
    @if($unreadCount > 0 && !auth()->user()->hasRole('staff1'))
    <form method="POST" action="{{ route('notifications.mark-all-read') }}" class="flex-shrink-0 mt-1" @if(auth()->user()->hasRole('driver')) data-driver-mark-all @endif>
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
     * Consistent display-only vehicle identifier.
     */
    $vehicleLabel = function ($vehicle) {
        return $vehicle?->vehicle_display_identifier ?? 'N/A';
    };

    /**
     * Helper: render days-left badge HTML from a due_date string.
     */
    $daysLeftBadge = function ($due_date) {
        if (!$due_date) return '<span class="text-gray-400">—</span>';
        $days = (int) \Carbon\Carbon::now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($due_date)->startOfDay(), false);
        if ($days < 0) return '<span class="reminder-days-urgent">' . abs($days) . ' ' . \Illuminate\Support\Str::plural('day', abs($days)) . ' overdue</span>';
        if ($days === 0) return '<span class="reminder-days-urgent">Due today</span>';
        $color = $days <= 7 ? 'text-orange-600' : 'text-black';
        return '<span class="' . $color . ' font-semibold">' . $days . ' ' . \Illuminate\Support\Str::plural('day', $days) . ' left</span>';
    };

    $highlightNotificationMessage = function ($notification) use ($vehicleLabel) {
        $message = strip_tags((string) $notification->message);
        $terms = [
            'signed request',
            'department head',
            'maintenance staff',
            'serviced',
            'approved',
            'declined',
        ];

        $vehicle = $vehicleLabel($notification->vehicle);
        if ($vehicle !== 'N/A') {
            $terms[] = $vehicle;
        }

        $patterns = array_map(fn ($term) => preg_quote($term, '/'), $terms);
        $patterns[] = 'MRF-\d+';
        $patterns[] = 'withdrawal\s+slip\s+#?[A-Z0-9-]+';
        $pattern = '/(' . implode('|', $patterns) . ')/iu';
        $parts = preg_split($pattern, $message, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        return array_map(fn ($part) => [
            'text' => $part,
            'bold' => preg_match('/^' . implode('|', $patterns) . '$/iu', $part) === 1,
        ], $parts ?: [$message]);
    };

    $formatNotificationMessage = function ($message) {
        $escaped = e(strip_tags((string) $message, '<strong><br>'));

        return str_replace(
            ['&lt;strong&gt;', '&lt;/strong&gt;', '&lt;br&gt;', '&lt;br/&gt;', '&lt;br /&gt;'],
            ['<strong>', '</strong>', '<br>', '<br>', '<br>'],
            $escaped
        );
    };
@endphp

@if(auth()->user()->hasAnyRole(['driver', 'staff2', 'admin', 'fuel_staff']))

{{-- ===== DRIVER: ACTIVITY FEED ===== --}}
<div class="maint-table-card">
    <div class="maint-table-card__header">
        <h3>&#128276; Activity Feed</h3>
        <span class="maint-badge maint-badge--info" @if(auth()->user()->hasRole('driver')) data-driver-unread-count @endif>{{ $unreadCount }} unread</span>
    </div>
    <div class="maint-table-card__scroll notification-feed-scroll {{ auth()->user()->hasRole('driver') ? 'notification-mobile-feed-scroll' : '' }} w-full">
        <table data-auto-refresh-table data-sticky-table="off" style="width:100%; border-collapse:collapse; table-layout:fixed;" class="notification-feed-table {{ auth()->user()->hasRole('driver') ? 'notification-mobile-feed' : '' }} im-mobile-cards divide-y divide-gray-200">
            <colgroup>
                <col style="width:18%;">    {{-- Vehicle --}}
                <col style="width:auto;">   {{-- Message --}}
                <col style="width:170px;">  {{-- Date --}}
                <col style="width:90px;">   {{-- Action --}}
            </colgroup>
            <thead>
                <tr>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Message</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Date</th>
                    <th scope="col" class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider" style="width:90px;">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200" @if(auth()->user()->hasRole('driver')) data-driver-notification-list @endif>
                @forelse($driverNotifications as $notification)
                    <tr class="hover:bg-blue-50/50 transition-colors {{ !$notification->is_read ? 'bg-blue-50/40' : 'bg-white' }}" @if(auth()->user()->hasRole('driver')) data-driver-notification-row @endif>
                        @php
                            $notificationVehicle = $notification->withdrawalSlip?->plate_number
                                ?? ($notification->data['details']['vehicle'] ?? null)
                                ?? $vehicleLabel($notification->vehicle);
                            $requiresFuelStaffApproval = auth()->user()->hasAnyRole(['admin', 'fuel_staff'])
                                && $notification->withdrawalSlip?->isPendingStaff();
                        @endphp
                        <td data-label="Vehicle" class="px-4 py-4 align-top">
                            <span class="text-sm font-semibold text-gray-900 break-words">{{ $notificationVehicle }}</span>
                        </td>
                        <td data-label="Message" class="notification-feed-message px-4 py-4 align-top overflow-hidden">
                            <div class="notification-feed-copy min-w-0">
                                    <div class="notification-feed-title text-sm flex items-center {{ !$notification->is_read ? 'font-bold text-gray-900' : 'font-semibold text-gray-700' }}">
                                        @if(!$notification->is_read)
                                            <span class="inline-block h-2 w-2 rounded-full bg-blue-600 mr-1.5 flex-shrink-0" title="Unread"></span>
                                        @endif
                                        <span>{{ $notification->title }}</span>
                                    </div>
                                    @if(($notification->data['template'] ?? null) === 'fuel_workflow')
                                        @include('notifications._fuel-workflow-message', ['notification' => $notification])
                                    @elseif(in_array($notification->expiry_type, ['defect_edited', 'fuel_edited'], true) && is_array($notification->data))
                                        @include('notifications._edited-request-message', ['notification' => $notification])
                                    @elseif(auth()->user()->hasRole('driver'))
                                        <div class="text-sm text-gray-600 mt-0.5 whitespace-normal break-words">@foreach($highlightNotificationMessage($notification) as $part)@if($part['bold'])<strong>{{ $part['text'] }}</strong>@else{{ $part['text'] }}@endif @endforeach</div>
                                    @else
                                        <div class="text-sm text-gray-600 mt-0.5 whitespace-normal break-words">{!! $formatNotificationMessage($notification->message) !!}</div>
                                    @endif
                            </div>
                        </td>
                        <td data-label="Date" class="px-4 py-4 whitespace-nowrap text-sm text-gray-600 align-top">
                            <div>{{ $notification->created_at ? $notification->created_at->format('M d, Y') : '—' }}</div>
                            <div class="text-xs text-gray-400 mt-0.5">{{ $notification->created_at ? $notification->created_at->format('h:i A') : '' }}</div>
                        </td>
                        <td data-label="Action" class="px-4 py-4 whitespace-nowrap text-right text-sm" style="width:90px;">
                            <div class="maint-row-actions justify-end">
                                @if(auth()->user()->hasRole('driver'))
                                    @if(($notification->expiry_type === 'defect_declined' && $notification->defect_report_id) || ($notification->expiry_type === 'fuel_declined' && $notification->fuel_withdrawal_slip_id))
                                        <form method="POST" action="{{ route('notifications.read', $notification) }}" class="inline" data-driver-notification-action data-follow="true">
                                            @csrf
                                            <button type="submit" class="maint-icon-btn maint-icon-btn--view maint-icon-btn--labeled" title="View feedback" aria-label="View feedback">
                                                View
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                            </button>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('notifications.read', $notification) }}" class="inline" data-driver-notification-action>
                                        @csrf
                                        <button type="submit" class="maint-icon-btn maint-icon-btn--read" title="Mark as read" aria-label="Mark as read">
                                            @include('partials.action-icons', ['name' => 'read'])
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('notifications.read', $notification) }}" class="inline">
                                        @csrf
                                        @if($requiresFuelStaffApproval)
                                            <input type="hidden" name="follow" value="1">
                                            <button type="submit" class="maint-icon-btn maint-icon-btn--view maint-icon-btn--labeled" title="View withdrawal slip for approval" aria-label="View withdrawal slip for approval">
                                                View
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                            </button>
                                        @else
                                            <button type="submit" class="maint-icon-btn maint-icon-btn--read maint-icon-btn--labeled" title="Check notification" aria-label="Check notification">
                                                Check
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            </button>
                                        @endif
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr data-driver-empty-state>
                        <td colspan="4" class="px-6 py-12 text-center text-gray-500 text-sm">
                            <svg class="mx-auto h-12 w-12 text-gray-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                            <p class="font-semibold text-gray-700">No new notifications</p>
                            <p class="text-gray-400 mt-1 text-xs">You'll be notified when a transaction is made in your name.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@elseif(auth()->user()->hasRole('staff1'))

<div class="reminder-controls flex flex-wrap items-end gap-3 rounded-xl border-2 border-blue-200 bg-white px-4 py-3 shadow-sm">
    @include('notifications._reminder_dropdown', [
        'controlId' => 'reminder-sort',
        'label' => 'Sort by',
        'selectedValue' => 'expiry_asc',
        'options' => [
            ['value' => 'expiry_asc', 'label' => 'Most urgent first'],
            ['value' => 'expiry_desc', 'label' => 'Least urgent first'],
            ['value' => 'vehicle_asc', 'label' => 'Vehicle: A to Z'],
        ],
    ])
    @include('notifications._reminder_dropdown', [
        'controlId' => 'reminder-filter',
        'label' => 'Show',
        'selectedValue' => 'all',
        'options' => [
            ['value' => 'all', 'label' => 'All'],
            ['value' => 'overdue', 'label' => 'Overdue'],
            ['value' => 'upcoming', 'label' => 'Expiring soon'],
        ],
    ])
</div>

{{-- ===== REGISTRATION EXPIRATION BOX ===== --}}
<div class="dashboard-expiring-documents-grid grid grid-cols-1 gap-6 items-start md:grid-cols-2 mb-6">
<div class="maint-table-card maint-table-card--fluid">
    <div class="maint-table-card__header">
        <h3>Registration Expiring</h3>
        <span class="maint-badge maint-badge--danger" data-reminder-count="registration">{{ $registrationNotifications->count() }} alert{{ $registrationNotifications->count() !== 1 ? 's' : '' }}</span>
    </div>
    <div class="dashboard-expiring-documents-scroll w-full">
        <table data-auto-refresh-table class="dashboard-expiring-documents-table im-mobile-cards divide-y divide-gray-200" data-sticky-table="off">
            <thead>
                <tr>
                    <th scope="col" class="vehicle-cell text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                    <th scope="col" class="expiry-cell text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expiry Date</th>
                    <th scope="col" class="time-left-cell text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Days Left</th>
                    <th scope="col" class="action-cell text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200" data-reminder-table="registration">
                @forelse($registrationNotifications as $notification)
                    @php
                        $registrationDue = \Carbon\Carbon::parse($notification->due_date)->toDateString();
                        $registrationStatus = \Carbon\Carbon::parse($notification->due_date)->startOfDay()->isAfter(now()->startOfDay()) ? 'upcoming' : 'overdue';
                    @endphp
                    <tr class="hover:bg-gray-50 transition-colors" data-reminder-row data-expiry="{{ $registrationDue }}" data-status="{{ $registrationStatus }}" data-vehicle-label="{{ $vehicleLabel($notification->vehicle) }}">
                        <td data-label="Vehicle" class="vehicle-cell">
                            <span class="text-sm font-semibold text-gray-900 truncate block" title="{{ $vehicleLabel($notification->vehicle) }}">{{ $vehicleLabel($notification->vehicle) }}</span>
                        </td>
                        <td data-label="Expiry Date" class="expiry-cell text-sm text-gray-600">
                            @if($notification->due_date)
                                {{ \Carbon\Carbon::parse($notification->due_date)->format('M d, Y') }}
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td data-label="Days Left" class="time-left-cell text-sm">
                            {!! $daysLeftBadge($notification->due_date) !!}
                        </td>
                        <td data-label="Action" class="action-cell text-right">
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
                    <tr data-empty-state>
                        <td colspan="4" class="px-6 py-10 text-center text-gray-500 text-sm">
                            <svg class="mx-auto h-10 w-10 text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            No registration alerts. All registrations are up to date.
                        </td>
                    </tr>
                @endforelse
                <tr class="hidden" data-filter-empty>
                    <td colspan="4" class="px-6 py-10 text-center text-gray-500 text-sm">No registration reminders match this filter.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

{{-- ===== INSURANCE EXPIRATION BOX ===== --}}
<div class="maint-table-card maint-table-card--fluid">
    <div class="maint-table-card__header">
        <h3>Insurance Expiring</h3>
        <span class="maint-badge maint-badge--danger" data-reminder-count="insurance">{{ $insuranceNotifications->count() }} alert{{ $insuranceNotifications->count() !== 1 ? 's' : '' }}</span>
    </div>
    <div class="dashboard-expiring-documents-scroll w-full">
        <table data-auto-refresh-table class="dashboard-expiring-documents-table im-mobile-cards divide-y divide-gray-200" data-sticky-table="off">
            <thead>
                <tr>
                    <th scope="col" class="vehicle-cell text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                    <th scope="col" class="expiry-cell text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Expiry Date</th>
                    <th scope="col" class="time-left-cell text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Days Left</th>
                    <th scope="col" class="action-cell text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200" data-reminder-table="insurance">
                @forelse($insuranceNotifications as $notification)
                    @php
                        $insuranceDue = \Carbon\Carbon::parse($notification->due_date)->toDateString();
                        $insuranceStatus = \Carbon\Carbon::parse($notification->due_date)->startOfDay()->isAfter(now()->startOfDay()) ? 'upcoming' : 'overdue';
                    @endphp
                    <tr class="hover:bg-gray-50 transition-colors" data-reminder-row data-expiry="{{ $insuranceDue }}" data-status="{{ $insuranceStatus }}" data-vehicle-label="{{ $vehicleLabel($notification->vehicle) }}">
                        <td data-label="Vehicle" class="vehicle-cell">
                            <span class="text-sm font-semibold text-gray-900 truncate block" title="{{ $vehicleLabel($notification->vehicle) }}">{{ $vehicleLabel($notification->vehicle) }}</span>
                        </td>
                        <td data-label="Expiry Date" class="expiry-cell text-sm text-gray-600">
                            @if($notification->due_date)
                                {{ \Carbon\Carbon::parse($notification->due_date)->format('M d, Y') }}
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td data-label="Days Left" class="time-left-cell text-sm">
                            {!! $daysLeftBadge($notification->due_date) !!}
                        </td>
                        <td data-label="Action" class="action-cell text-right">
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
                    <tr data-empty-state>
                        <td colspan="4" class="px-6 py-10 text-center text-gray-500 text-sm">
                            <svg class="mx-auto h-10 w-10 text-gray-300 mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            No insurance alerts. All insurances are up to date.
                        </td>
                    </tr>
                @endforelse
                <tr class="hidden" data-filter-empty>
                    <td colspan="4" class="px-6 py-10 text-center text-gray-500 text-sm">No insurance reminders match this filter.</td>
                </tr>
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
        <table data-auto-refresh-table class="im-mobile-cards min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reminder</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Due Date</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Days Left</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($notifications as $notification)
                    <tr class="hover:bg-gray-50 transition-colors bg-blue-50/30">
                        <td data-label="Reminder" class="px-6 py-4 w-1/3">
                            <div class="text-sm font-bold text-gray-900">{{ $notification->title }}</div>
                            @if(($notification->data['template'] ?? null) === 'fuel_workflow')
                                @include('notifications._fuel-workflow-message', ['notification' => $notification])
                            @elseif(in_array($notification->expiry_type, ['defect_edited', 'fuel_edited'], true) && is_array($notification->data))
                                @include('notifications._edited-request-message', ['notification' => $notification])
                            @else
                                <div class="text-sm text-gray-500 mt-1 whitespace-normal break-words">{{ $notification->message }}</div>
                            @endif
                        </td>
                        <td data-label="Due Date" class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                            @if($notification->due_date)
                                {{ \Carbon\Carbon::parse($notification->due_date)->format('M d, Y') }}
                            @else
                                <span class="text-gray-400">—</span>
                            @endif
                        </td>
                        <td data-label="Days Left" class="px-6 py-4 whitespace-nowrap text-sm">
                            {!! $daysLeftBadge($notification->due_date) !!}
                        </td>
                        <td data-label="Action" class="px-6 py-4 whitespace-nowrap text-right">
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
{{-- ===== DEPARTMENT HEAD: ACTIVITY FEED ===== --}}
<div class="maint-table-card">
    <div class="maint-table-card__header">
        <h3>&#128276; Activity Feed</h3>
        <span class="maint-badge maint-badge--info">{{ $unreadCount }} unread</span>
    </div>
    <div class="maint-table-card__scroll notification-mobile-feed-scroll overflow-x-auto w-full">
        <table data-auto-refresh-table class="notification-mobile-feed im-mobile-cards min-w-full divide-y divide-gray-200">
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
                    @php
                        $slip = $notification->withdrawalSlip;
                        $viewer = auth()->user();
                        $isExternalDepartmentRequest = $slip
                            && $slip->created_by_role === 'department_head'
                            && (int) $slip->created_by !== (int) $viewer->user_id
                            && (int) $slip->driver_home_department_id !== (int) $slip->requesting_department_id
                            && $viewer->hasRole('department_head')
                            && (int) $slip->driver_home_department_id === (int) $viewer->department_id;
                        $slipPlateNumber = $slip?->plate_number ?? ($notification->data['details']['vehicle'] ?? null);
                    @endphp
                    <tr class="hover:bg-gray-50 transition-colors {{ $isExternalDepartmentRequest ? 'notification-external-request' : 'bg-red-50/30' }}">
                        <td data-label="Vehicle" class="px-6 py-4 whitespace-nowrap">
                            <span class="text-sm font-semibold text-gray-900">{{ $slipPlateNumber ?: $vehicleLabel($notification->vehicle) }}</span>
                            @if($isExternalDepartmentRequest)<span class="notification-external-request__label mt-1 block text-xs font-semibold">Requested by: {{ $slip->requestingDepartment?->name ?? 'Another department' }}</span>@endif
                        </td>
                        <td data-label="Message" class="px-6 py-4 min-w-0">
                            <div class="text-sm font-bold text-gray-900">{{ $notification->title }}</div>
                            @if(($notification->data['template'] ?? null) === 'fuel_workflow')
                                @include('notifications._fuel-workflow-message', ['notification' => $notification])
                            @elseif(in_array($notification->expiry_type, ['defect_edited', 'fuel_edited'], true) && is_array($notification->data))
                                @include('notifications._edited-request-message', ['notification' => $notification])
                            @else
                                <div class="text-sm text-gray-500 mt-1 whitespace-normal break-words">{!! $formatNotificationMessage($notification->message) !!}</div>
                            @endif
                        </td>
                        <td data-label="Date" class="px-6 py-4 whitespace-nowrap text-sm text-gray-600">
                            {{ $notification->created_at->format('M d, Y h:i A') }}
                        </td>
                        <td data-label="Action" class="px-6 py-4 whitespace-nowrap text-right">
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
                            <p class="font-medium text-gray-600">No new activity.</p>
                            <p class="text-gray-400 mt-1 text-xs">Department notifications will appear here.</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endif

@if(auth()->user()->hasRole('staff1'))
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const sortControl = document.getElementById('reminder-sort');
        const filterControl = document.getElementById('reminder-filter');

        const dropdowns = Array.from(document.querySelectorAll('[data-reminder-dropdown]'));
        const optionsFor = (dropdown) => Array.from(dropdown.querySelectorAll('[role="option"]'));

        const closeDropdown = (dropdown, returnFocus = false) => {
            dropdown.classList.remove('is-open', 'is-flipped');
            const list = dropdown.querySelector('[role="listbox"]');
            list.hidden = true;
            list.style.maxHeight = '';
            const button = dropdown.querySelector('.reminder-dropdown__button');
            button.setAttribute('aria-expanded', 'false');
            if (returnFocus) button.focus();
        };

        const openDropdown = (dropdown, focusIndex) => {
            dropdowns.forEach((other) => { if (other !== dropdown) closeDropdown(other); });
            const options = optionsFor(dropdown);
            const selectedIndex = options.findIndex((option) => option.getAttribute('aria-selected') === 'true');
            dropdown.classList.add('is-open');
            const list = dropdown.querySelector('[role="listbox"]');
            list.hidden = false;
            const bounds = dropdown.getBoundingClientRect();
            const roomBelow = window.innerHeight - bounds.bottom;
            const roomAbove = bounds.top;
            const idealHeight = Math.min(300, window.innerHeight * 0.5, list.scrollHeight);
            const flipped = roomBelow < idealHeight + 6 && roomAbove > roomBelow;
            dropdown.classList.toggle('is-flipped', flipped);
            list.style.maxHeight = `${Math.max(0, Math.min(300, Math.floor((flipped ? roomAbove : roomBelow) - 12)))}px`;
            dropdown.querySelector('.reminder-dropdown__button').setAttribute('aria-expanded', 'true');
            options[focusIndex ?? Math.max(selectedIndex, 0)]?.focus();
        };

        const selectOption = (dropdown, option) => {
            const control = dropdown.querySelector('input[type="hidden"]');
            control.value = option.dataset.value;
            dropdown.querySelector('[data-selected-label]').textContent = option.querySelector('span').textContent;
            optionsFor(dropdown).forEach((item) => {
                const selected = item === option;
                item.classList.toggle('is-selected', selected);
                item.setAttribute('aria-selected', String(selected));
            });
            closeDropdown(dropdown, true);
            control.dispatchEvent(new Event('change', { bubbles: true }));
        };

        dropdowns.forEach((dropdown) => {
            const button = dropdown.querySelector('.reminder-dropdown__button');
            const list = dropdown.querySelector('[role="listbox"]');
            button.addEventListener('click', () => {
                if (dropdown.classList.contains('is-open')) closeDropdown(dropdown, true);
                else openDropdown(dropdown);
            });
            button.addEventListener('keydown', (event) => {
                const options = optionsFor(dropdown);
                const selectedIndex = options.findIndex((option) => option.getAttribute('aria-selected') === 'true');
                let index;
                if (event.key === 'ArrowDown') index = Math.min(selectedIndex + 1, options.length - 1);
                else if (event.key === 'ArrowUp') index = Math.max(selectedIndex - 1, 0);
                else if (event.key === 'Home') index = 0;
                else if (event.key === 'End') index = options.length - 1;
                else return;
                event.preventDefault();
                openDropdown(dropdown, index);
            });
            list.addEventListener('click', (event) => {
                const option = event.target.closest('[role="option"]');
                if (option) selectOption(dropdown, option);
            });
            list.addEventListener('keydown', (event) => {
                const options = optionsFor(dropdown);
                const index = options.indexOf(document.activeElement);
                let nextIndex;
                if (event.key === 'ArrowDown') nextIndex = Math.min(index + 1, options.length - 1);
                else if (event.key === 'ArrowUp') nextIndex = Math.max(index - 1, 0);
                else if (event.key === 'Home') nextIndex = 0;
                else if (event.key === 'End') nextIndex = options.length - 1;
                else if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    if (index >= 0) selectOption(dropdown, options[index]);
                    return;
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    closeDropdown(dropdown, true);
                    return;
                } else if (event.key === 'Tab') {
                    closeDropdown(dropdown);
                    return;
                } else return;
                event.preventDefault();
                options[nextIndex]?.focus();
            });
        });

        document.addEventListener('pointerdown', (event) => {
            dropdowns.forEach((dropdown) => {
                if (dropdown.classList.contains('is-open') && !dropdown.contains(event.target)) {
                    closeDropdown(dropdown, true);
                }
            });
        });

        const applyReminderControls = () => {
            document.querySelectorAll('[data-reminder-table]').forEach((tbody) => {
                const rows = Array.from(tbody.querySelectorAll('[data-reminder-row]'));
                const filter = filterControl.value;
                const sort = sortControl.value;

                rows.sort((left, right) => {
                    const dateComparison = left.dataset.expiry.localeCompare(right.dataset.expiry);
                    if (sort === 'expiry_desc') return -dateComparison;
                    if (sort === 'vehicle_asc') {
                        const vehicleComparison = left.dataset.vehicleLabel.localeCompare(right.dataset.vehicleLabel, undefined, { numeric: true, sensitivity: 'base' });
                        return vehicleComparison || dateComparison;
                    }
                    return dateComparison;
                });

                let visibleCount = 0;
                rows.forEach((row) => {
                    const visible = filter === 'all' || row.dataset.status === filter;
                    row.classList.toggle('hidden', !visible);
                    if (visible) visibleCount++;
                    tbody.appendChild(row);
                });

                const filterEmpty = tbody.querySelector('[data-filter-empty]');
                if (filterEmpty) {
                    filterEmpty.classList.toggle('hidden', rows.length === 0 || visibleCount > 0);
                    tbody.appendChild(filterEmpty);
                }

                const type = tbody.dataset.reminderTable;
                const count = document.querySelector(`[data-reminder-count="${type}"]`);
                if (count) count.textContent = `${visibleCount} alert${visibleCount === 1 ? '' : 's'}`;
            });
        };

        sortControl.addEventListener('change', applyReminderControls);
        filterControl.addEventListener('change', applyReminderControls);
        applyReminderControls();
    });
</script>
@endif

@if(auth()->user()->hasRole('driver'))
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const list = document.querySelector('[data-driver-notification-list]');
        const countLabel = document.querySelector('[data-driver-unread-count]');
        const markAllForm = document.querySelector('[data-driver-mark-all]');

        const emptyRow = () => {
            const row = document.createElement('tr');
            row.dataset.driverEmptyState = '';
            row.innerHTML = `
                <td colspan="3" class="px-6 py-12 text-center text-gray-500 text-sm">
                    <svg class="mx-auto h-12 w-12 text-gray-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    <p class="font-semibold text-gray-700">No new notifications</p>
                    <p class="text-gray-400 mt-1 text-xs">You'll be notified when a transaction is made in your name.</p>
                </td>`;
            return row;
        };

        const syncCount = (count) => {
            if (countLabel) countLabel.textContent = `${count} unread`;
            if (markAllForm) {
                const button = markAllForm.querySelector('button');
                if (button) button.lastChild.textContent = ` Mark all as read (${count})`;
                markAllForm.classList.toggle('hidden', count === 0);
            }
            if (typeof updateNotificationCount === 'function') updateNotificationCount();
        };

        const showEmptyState = () => {
            if (!list || list.querySelector('[data-driver-notification-row]')) return;
            if (!list.querySelector('[data-driver-empty-state]')) list.appendChild(emptyRow());
        };

        document.querySelectorAll('[data-driver-notification-action]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const body = new FormData(form);
                if (form.dataset.follow === 'true') body.set('follow', '1');

                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body,
                });

                if (!response.ok) {
                    window.location.reload();
                    return;
                }

                const result = await response.json();
                form.closest('[data-driver-notification-row]')?.remove();
                syncCount(result.count);
                showEmptyState();

                if (result.redirect_url) window.location.assign(result.redirect_url);
            });
        });

        markAllForm?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const response = await fetch(markAllForm.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(markAllForm),
            });

            if (!response.ok) {
                window.location.reload();
                return;
            }

            list?.querySelectorAll('[data-driver-notification-row]').forEach((row) => row.remove());
            syncCount(0);
            showEmptyState();
        });
    });
</script>
@endif

@endsection
