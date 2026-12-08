@extends('layouts.app')
@section('title', 'Vehicle Profile')
@section('hide_app_header', true)
@section('body_class', 'im-profile-page')
@section('main_class', 'bg-transparent')
@section('main_padding', 'p-4 md:p-6')

@section('page_css')
<link rel="stylesheet" href="{{ asset('css/vehicle-profile.css') }}?v={{ filemtime(public_path('css/vehicle-profile.css')) }}">
<style>
    .vehicle-profile .maint-table-card__scroll.vehicle-profile__history-scroll {
        width: 100% !important;
        max-width: 100% !important;
        overflow-x: hidden !important;
    }
    .vehicle-profile .maint-table-card__scroll > table.vehicle-profile__history-table {
        display: table !important;
        width: 100% !important;
        max-width: 100% !important;
        min-width: 0 !important;
        table-layout: fixed !important;
    }
    .vehicle-profile .vehicle-profile__history-table th,
    .vehicle-profile .vehicle-profile__history-table td {
        min-width: 0 !important;
        white-space: normal !important;
        overflow-wrap: anywhere !important;
        word-break: normal !important;
    }
    .vehicle-profile .vehicle-profile__history-table th:last-child,
    .vehicle-profile .vehicle-profile__history-table td:last-child {
        white-space: normal !important;
    }
    .vehicle-profile .vehicle-profile__history-table thead,
    .vehicle-profile .vehicle-profile__history-table thead tr,
    .vehicle-profile .vehicle-profile__history-table thead th {
        position: static !important;
        top: auto !important;
        transform: none !important;
    }
    .vehicle-profile .vehicle-profile__history-table--withdrawal th:nth-child(4),
    .vehicle-profile .vehicle-profile__history-table--withdrawal td:nth-child(4) {
        text-align: center !important;
    }
    .vehicle-profile .vehicle-profile__history-table--withdrawal th:nth-child(4),
    .vehicle-profile .vehicle-profile__history-table--withdrawal .maint-badge {
        white-space: nowrap !important;
    }
    .vehicle-profile .maint-table-card__scroll.vehicle-profile__history-scroll--status {
        overflow-x: auto !important;
    }
    .vehicle-profile .maint-table-card__scroll > table.vehicle-profile__history-table--status {
        table-layout: auto !important;
    }
    .vehicle-profile .vehicle-profile__history-table--status th:nth-child(2),
    .vehicle-profile .vehicle-profile__history-table--status td:nth-child(2) {
        white-space: nowrap !important;
        overflow-wrap: normal !important;
    }
    @media (min-width: 1200px) {
        .vehicle-profile__details--with-documents {
            grid-template-columns: minmax(0, 1.2fr) minmax(0, 0.9fr) minmax(0, 1fr);
            gap: 1rem;
        }
    }
    .vehicle-profile__date-details {
        min-width: 0;
        overflow-wrap: anywhere;
    }
    .vehicle-profile__identity-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(14rem, 18rem);
        align-items: start;
        gap: 1rem;
    }
    .vehicle-profile__unserviceable-notice {
        padding: 0.8rem 0.9rem;
        border: 1px solid #fca5a5;
        border-left: 4px solid #dc2626;
        border-radius: 0.6rem;
        background: #fef2f2;
        color: #7f1d1d;
    }
    .vehicle-profile__unserviceable-title {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        margin: 0;
        color: #b91c1c;
        font-size: 0.82rem;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .vehicle-profile__unserviceable-title svg {
        width: 1rem;
        height: 1rem;
        flex: none;
    }
    .vehicle-profile__unserviceable-reason {
        margin: 0.45rem 0 0;
        font-size: 0.8rem;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }
    @media (max-width: 960px) {
        .vehicle-profile__identity-row { grid-template-columns: 1fr; }
    }
</style>
@endsection

@section('content')
<div class="vehicle-profile">
    <div class="vehicle-profile__toolbar">
        @php
            $isDepartmentViewer = auth()->user()->hasAnyRole(['driver', 'department_head']);
            $canViewDocumentNumbers = auth()->user()->hasAnyRole(['admin', 'staff1']);
            $canViewInsuranceHistory = $canViewDocumentNumbers || $isDepartmentViewer;
            $profileBackUrl = $isDepartmentViewer ? route('driver.my-vehicles') : (auth()->user()->hasRole('staff2') ? route('maintenance.index') : (auth()->user()->hasRole('fuel_staff') ? route('fuel.assets.index') : route('vehicles.index')));
            $profileBackLabel = $isDepartmentViewer ? 'Back to My Vehicles' : (auth()->user()->hasRole('staff2') ? 'Back to Maintenance' : (auth()->user()->hasRole('fuel_staff') ? 'Back to Fuel Assets' : 'Back to Vehicles'));
        @endphp
        <a href="{{ $profileBackUrl }}" class="maint-btn-action">← {{ $profileBackLabel }}</a>
        @if(auth()->user()->hasAnyRole(['admin', 'staff1']))
            <div class="maint-row-actions">
                <a href="{{ route('vehicles.edit', $vehicle) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit vehicle" aria-label="Edit vehicle">@include('partials.action-icons', ['name' => 'edit'])</a>
            </div>
        @endif
    </div>

    <div class="maint-panel-card vehicle-profile__panel">
        <div class="maint-panel-card__header vehicle-profile__panel-header">
            <div class="maint-form-card__icon" aria-hidden="true">
                <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/></svg>
            </div>
            <div class="vehicle-profile__header-copy">
                <h3>Vehicle Profile</h3>
                <p>Complete record for this fleet unit</p>
            </div>
        </div>
        <div class="maint-panel-card__body">
            @if($canViewDocumentNumbers && isset($completeness))
                @include('partials.registration-completeness', ['completeness' => $completeness])
            @endif
            <div class="vehicle-profile__hero">
                @if($vehicle->image_url)
                    <img src="{{ $vehicle->image_url }}" alt="{{ $vehicle->vehicle_display_identifier }}" class="vehicle-profile__photo">
                @else
                    <div class="vehicle-profile__photo vehicle-profile__photo--placeholder">
                        <svg width="40" height="40" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    </div>
                @endif

                <div>
                    <div class="vehicle-profile__identity-row">
                        <div>
                            <h1 class="vehicle-profile__plate">{{ $vehicle->vehicle_display_identifier }}</h1>
                            <p class="vehicle-profile__meta">
                                Type: {{ $vehicle->specific_vehicle_type ?: ucfirst(str_replace('_', ' ', $vehicle->vehicle_type)) }} &middot; Model: {{ $vehicle->classification_model }}<br>
                                Assigned to <strong>{{ $vehicle->assigned_to }}</strong>
                            </p>
                        </div>
                        @if($vehicle->status === 'unserviceable')
                            <div class="vehicle-profile__unserviceable-notice" role="status">
                                <p class="vehicle-profile__unserviceable-title">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 4.5h.008v.008H12V16.5z"/></svg>
                                    Unserviceable
                                </p>
                                <p class="vehicle-profile__unserviceable-reason">
                                    <strong>Reason:</strong>
                                    {{ $vehicle->latestStatusHistory?->new_status === 'unserviceable' ? $vehicle->latestStatusHistory->reason : 'Not recorded' }}
                                    @if($vehicle->latestStatusHistory?->new_status === 'unserviceable' && filled($vehicle->latestStatusHistory->details))
                                        <br><strong>Details:</strong> {{ $vehicle->latestStatusHistory->details }}
                                    @endif
                                </p>
                            </div>
                        @endif
                    </div>
                    <div class="vehicle-profile__badges">
                        <span class="maint-badge {{ $vehicle->status === 'serviceable' ? 'maint-badge--success' : 'maint-badge--danger' }}">
                            {{ ucfirst($vehicle->status) }}
                        </span>
                        @if($vehicle->remarks)
                            <span class="maint-badge maint-badge--info">{{ $vehicle->remarks }}</span>
                        @endif
                        <span class="maint-badge maint-badge--info">{{ $vehicle->registrations->count() }} registrations</span>
                        @if($canViewDocumentNumbers)
                            <span class="maint-badge maint-badge--info">{{ $vehicle->insurances->count() }} policies</span>
                        @endif
                        <span class="maint-badge maint-badge--info">{{ $vehicle->maintenances->count() }} maintenance</span>
                        <span class="maint-badge maint-badge--info">{{ $vehicle->fuelRecords->count() }} fuel records</span>
                    </div>
                    @if($canViewDocumentNumbers)
                        <div class="vehicle-profile__hero-actions">
                            <button type="button" id="openVehicleDocumentsModal" class="vehicle-profile__docs-btn">
                                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                View all documents
                                <span class="vehicle-profile__docs-count">{{ $profileDocuments->count() + ($vehicle->image_url ? 1 : 0) }}</span>
                            </button>
                        </div>
                    @endif
                    <div class="vehicle-profile__details vehicle-profile__details--with-documents">
                        <div>
                            @if($vehicle->file_no)
                                <p class="vehicle-profile__spec"><strong>File No:</strong> {{ $vehicle->file_no }}</p>
                            @endif
                            @if($vehicle->department)
                                <p class="vehicle-profile__spec mt-1"><strong>Department:</strong> {{ $vehicle->department }}</p>
                            @endif
                            @if($vehicle->specifications)
                                <p class="vehicle-profile__spec"><strong>Specifications:</strong> {{ $vehicle->specifications }}</p>
                            @endif
                            @if($vehicle->color)
                                <p class="vehicle-profile__spec mt-1"><strong>Color:</strong> {{ $vehicle->color }}</p>
                            @endif
                            @if($vehicle->engine_number)
                                <p class="vehicle-profile__spec mt-1"><strong>Engine No:</strong> {{ $vehicle->engine_number }}</p>
                            @endif
                            @if($vehicle->chassis_number)
                                <p class="vehicle-profile__spec mt-1"><strong>{{ $vehicle->vehicle_type === 'floater' ? 'Serial No:' : 'Chassis No:' }}</strong> {{ $vehicle->chassis_number }}</p>
                            @endif
                            @if($vehicle->body_number)
                                <p class="vehicle-profile__spec mt-1"><strong>Body No:</strong> {{ $vehicle->body_number }}</p>
                            @endif
                        </div>
                        <div class="vehicle-profile__document-numbers">
                            <p class="vehicle-profile__spec"><strong>OR No:</strong> {{ $vehicle->latestRegistration?->or_number ?: '—' }}</p>
                            <p class="vehicle-profile__spec mt-1"><strong>CR No:</strong> {{ $vehicle->latestRegistration?->cr_number ?: '—' }}</p>
                            @if($canViewDocumentNumbers)
                                <p class="vehicle-profile__spec mt-1"><strong>Insurance Policy No:</strong> {{ $vehicle->latestInsurance?->policy_number ?: '—' }}</p>
                            @endif
                        </div>
                        <div class="vehicle-profile__date-details">
                            <p class="vehicle-profile__spec"><strong>Registration Date:</strong> {{ $vehicle->latestRegistration?->issue_date ? \Carbon\Carbon::parse($vehicle->latestRegistration->issue_date)->format('M d, Y') : '—' }}</p>
                            <p class="vehicle-profile__spec mt-1"><strong>Registration Due:</strong> {{ $vehicle->latestRegistration?->expiry_date ? \Carbon\Carbon::parse($vehicle->latestRegistration->expiry_date)->format('M d, Y') : '—' }}</p>
                            @if($canViewDocumentNumbers)
                                <p class="vehicle-profile__spec mt-1"><strong>Insurance Date:</strong> {{ $vehicle->latestInsurance?->issue_date ? \Carbon\Carbon::parse($vehicle->latestInsurance->issue_date)->format('M d, Y') : '—' }}</p>
                                <p class="vehicle-profile__spec mt-1"><strong>Insurance Due:</strong> {{ $vehicle->latestInsurance?->expiry_date ? \Carbon\Carbon::parse($vehicle->latestInsurance->expiry_date)->format('M d, Y') : '—' }}</p>
                            @endif
                        </div>
                    </div>
                </div>

                @if($vehicle->qr_code_url && $canViewDocumentNumbers)
                    <div class="vehicle-profile__qr">
                        <button type="button" class="vehicle-qr-open" data-vehicle-qr-open data-qr-image="{{ $vehicle->qr_code_url }}" data-qr-name="{{ $vehicle->vehicle_display_identifier }}" data-qr-download-url="{{ route('vehicle.qr.download', $vehicle) }}" aria-label="Open QR code for {{ $vehicle->vehicle_display_identifier }}">
                            <img src="{{ $vehicle->qr_code_url }}" alt="QR code for {{ $vehicle->vehicle_display_identifier }}">
                        </button>
                        <p class="vehicle-profile__qr-label">Scan profile</p>
                        <div class="vehicle-profile__qr-actions">
                            <details class="vehicle-profile__qr-download-dropdown">
                                <summary class="vehicle-profile__qr-download">Download options</summary>
                                <div class="vehicle-profile__qr-download-menu">
                                    <a href="{{ route('vehicle.qr.download', $vehicle) }}">JPEG</a>
                                    <a href="{{ route('vehicle.qr.download', [$vehicle, 'format' => 'pdf']) }}">PDF</a>
                                </div>
                            </details>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="vehicle-profile__grid">
        <div class="maint-table-card vehicle-profile__history-card">
            <div class="maint-table-card__header">
                <h3>Registration History</h3>
            </div>
            <div class="maint-table-card__scroll vehicle-profile__history-scroll w-full">
                @if($vehicle->registrations->isEmpty())
                    <p class="vehicle-profile__empty">No registration records yet.</p>
                @else
                    <table data-auto-refresh-table class="vehicle-profile__history-table divide-y divide-gray-200" data-sticky-table="off">
                        <colgroup>
                            <col class="vehicle-profile__history-primary">
                            <col class="vehicle-profile__history-validity">
                            <col class="vehicle-profile__history-amount">
                        </colgroup>
                        <thead>
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">OR / CR</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Validity</th>
                                <th class="px-4 py-2 text-right text-xs font-medium uppercase">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($vehicle->registrations->sortByDesc('expiry_date') as $item)
                                @php $days = \Carbon\Carbon::parse($item->expiry_date)->diffInDays(now(), false); @endphp
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-4 py-3 text-sm">
                                        @if($item->or_number === $item->cr_number)
                                            <div class="font-medium text-gray-900">Reg No. {{ $item->or_number }}</div>
                                        @else
                                            <div class="font-medium text-gray-900">CR {{ $item->cr_number }}</div>
                                            <div class="text-xs text-gray-500">OR {{ $item->or_number }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="text-gray-700">{{ \Carbon\Carbon::parse($item->issue_date)->format('M d, Y') }}</div>
                                        <div class="text-xs mt-0.5">
                                            @if($days > 0)
                                                <span class="maint-badge maint-badge--danger">Expired</span>
                                            @elseif($days > -30)
                                                <span class="maint-badge maint-badge--repair">Due soon</span>
                                            @else
                                                <span class="text-gray-500">Until {{ \Carbon\Carbon::parse($item->expiry_date)->format('M d, Y') }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right font-medium">₱{{ number_format($item->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        @if($canViewInsuranceHistory)
        <div class="maint-table-card vehicle-profile__history-card">
            <div class="maint-table-card__header">
                <h3>Insurance History</h3>
            </div>
            <div class="maint-table-card__scroll vehicle-profile__history-scroll w-full">
                @if($vehicle->insurances->isEmpty())
                    <p class="vehicle-profile__empty">No insurance records yet.</p>
                @else
                    <table data-auto-refresh-table class="vehicle-profile__history-table divide-y divide-gray-200" data-sticky-table="off">
                        <colgroup>
                            <col class="vehicle-profile__history-primary">
                            <col class="vehicle-profile__history-validity">
                            <col class="vehicle-profile__history-amount">
                        </colgroup>
                        <thead>
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Policy</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Validity</th>
                                <th class="px-4 py-2 text-right text-xs font-medium uppercase">Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($vehicle->insurances->sortByDesc('expiry_date') as $item)
                                @php $days = \Carbon\Carbon::parse($item->expiry_date)->diffInDays(now(), false); @endphp
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-4 py-3 text-sm">
                                        <div class="font-medium text-gray-900">{{ $item->provider }}</div>
                                        @if($canViewDocumentNumbers)
                                            <div class="text-xs text-gray-500">{{ $item->policy_number }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm">
                                        <div class="text-gray-700">{{ \Carbon\Carbon::parse($item->issue_date)->format('M d, Y') }}</div>
                                        <div class="text-xs mt-0.5">
                                            @if($days > 0)
                                                <span class="maint-badge maint-badge--danger">Expired</span>
                                            @elseif($days > -30)
                                                <span class="maint-badge maint-badge--repair">Due soon</span>
                                            @else
                                                <span class="text-gray-500">Until {{ \Carbon\Carbon::parse($item->expiry_date)->format('M d, Y') }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right font-medium">₱{{ number_format($item->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
        @endif

        <div class="maint-table-card vehicle-profile__history-card">
            <div class="maint-table-card__header">
                <h3>Maintenance History</h3>
            </div>
            <div class="maint-table-card__scroll vehicle-profile__history-scroll w-full">
                @if($vehicle->maintenances->isEmpty())
                    <p class="vehicle-profile__empty">No maintenance records yet.</p>
                @else
                    <table data-auto-refresh-table class="vehicle-profile__history-table vehicle-profile__history-table--maintenance divide-y divide-gray-200" data-sticky-table="off">
                        <colgroup><col><col><col><col></colgroup>
                        <thead>
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Date</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Description</th>
                                <th class="px-4 py-2 text-center text-xs font-medium uppercase">Status</th>
                                <th class="px-4 py-2 text-right text-xs font-medium uppercase">Cost</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($vehicle->maintenances->sortByDesc('maintenance_date') as $item)
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-4 py-3 text-sm">{{ $item->maintenance_date?->format('M d, Y') }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-900 break-words">
                                        {{ Str::limit($item->description, 50) }}
                                        @if($item->parts->isNotEmpty())
                                            <div class="text-xs text-gray-500">Parts: {{ $item->parts->pluck('part_name')->join(', ') }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if($item->is_paid)
                                            <span class="maint-badge maint-badge--paid">Paid</span>
                                        @else
                                            <span class="maint-badge maint-badge--repair">For Repair</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-sm text-right font-medium">
                                        {{ $item->is_paid ? '₱'.number_format($item->total_cost, 2) : '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        <div class="maint-table-card vehicle-profile__history-card">
            <div class="maint-table-card__header">
                <h3>Fuel Transaction History</h3>
            </div>
            <div class="maint-table-card__scroll vehicle-profile__history-scroll w-full">
                @if($vehicle->fuelRecords->isEmpty())
                    <p class="vehicle-profile__empty">No fuel transactions yet.</p>
                @else
                    <table data-auto-refresh-table class="vehicle-profile__history-table divide-y divide-gray-200" data-sticky-table="off">
                        <colgroup><col><col><col><col></colgroup>
                        <thead><tr>
                            <th class="px-4 py-2 text-left text-xs font-medium uppercase">Date</th>
                            <th class="px-4 py-2 text-right text-xs font-medium uppercase">Liters</th>
                            <th class="px-4 py-2 text-right text-xs font-medium uppercase">Expense</th>
                            <th class="px-4 py-2 text-center text-xs font-medium uppercase">Status</th>
                        </tr></thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($vehicle->fuelRecords->sortByDesc('transaction_date') as $record)
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-4 py-3 text-sm">{{ $record->transaction_date?->format('M d, Y') }}</td>
                                    <td class="px-4 py-3 text-sm text-right">{{ number_format((float) $record->liters, 2) }}</td>
                                    <td class="px-4 py-3 text-sm text-right">₱{{ number_format((float) $record->expense_amount, 2) }}</td>
                                    <td class="px-4 py-3 text-sm text-center">{{ ucfirst($record->approval_status ?? 'pending') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        <div class="maint-table-card vehicle-profile__history-card">
            <div class="maint-table-card__header">
                <h3>Withdrawal Slip History</h3>
            </div>
            <div class="maint-table-card__scroll vehicle-profile__history-scroll w-full">
                @if($withdrawalSlips->isEmpty())
                    <p class="vehicle-profile__empty">No withdrawal slip records yet.</p>
                @else
                    <table data-auto-refresh-table class="vehicle-profile__history-table vehicle-profile__history-table--withdrawal divide-y divide-gray-200" data-sticky-table="off">
                        <colgroup><col><col><col><col><col></colgroup>
                        <thead>
                            <tr>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Date / Slip</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Driver</th>
                                <th class="px-4 py-2 text-left text-xs font-medium uppercase">Department</th>
                                <th class="px-4 py-2 text-right text-xs font-medium uppercase">Quantity</th>
                                <th class="px-4 py-2 text-center text-xs font-medium uppercase">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($withdrawalSlips as $slip)
                                @php
                                    $driverDepartment = $slip->homeDepartment?->name
                                        ?: $slip->creator?->department
                                        ?: $slip->requestingDepartment?->name
                                        ?: '—';
                                @endphp
                                <tr class="hover:bg-gray-50/80">
                                    <td class="px-4 py-3 text-sm">
                                        <div class="font-medium text-gray-900">{{ $slip->date?->format('M d, Y') ?: '—' }}</div>
                                        <div class="text-xs text-gray-500">#{{ $slip->slip_number ?: $slip->fuel_withdrawal_slip_id }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-900 break-words">{{ $slip->driver_name ?: $slip->creator?->name ?: '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-700 break-words">{{ $driverDepartment }}</td>
                                    <td class="px-4 py-3 text-sm text-right font-medium">{{ rtrim(rtrim(number_format((float) $slip->quantity, 2), '0'), '.') }} {{ $slip->unit }}</td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="maint-badge {{ $slip->status === 'approved' ? 'maint-badge--paid' : ($slip->isDeclined() ? 'maint-badge--danger' : 'maint-badge--repair') }}">
                                            {{ ucfirst(str_replace('_', ' ', $slip->status)) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
        <div class="maint-table-card vehicle-profile__history-card">
            <div class="maint-table-card__header"><h3>Serviceability History</h3></div>
            <div class="maint-table-card__scroll vehicle-profile__history-scroll vehicle-profile__history-scroll--status w-full">
                <table data-auto-refresh-table class="vehicle-profile__history-table vehicle-profile__history-table--status divide-y divide-gray-200" data-sticky-table="off">
                    <thead><tr>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Date and time</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Change</th>
                        <th class="px-4 py-2 text-left text-xs font-medium uppercase">Reason</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($vehicle->statusHistories->sortByDesc('id') as $change)
                            <tr>
                                <td class="px-4 py-3 text-sm">{{ $change->created_at?->format('M d, Y g:i A') }}</td>
                                <td class="px-4 py-3 text-sm">{{ ucfirst($change->old_status) }} → {{ ucfirst($change->new_status) }}</td>
                                <td class="px-4 py-3 text-sm break-words">{{ $change->reason }}@if($change->details): {{ $change->details }}@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-6 text-sm text-gray-500">No status changes recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if($canViewDocumentNumbers)
<div id="vehicleDocumentsModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-labelledby="vehicleDocumentsModalTitle">
    <div class="maint-modal__backdrop" id="vehicleDocumentsModalBackdrop"></div>
    <div class="maint-modal__panel vehicle-profile__docs-panel">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div>
                    <h3 id="vehicleDocumentsModalTitle" class="maint-modal__title">Uploaded Documents</h3>
                    <p class="maint-modal__subtitle">{{ $vehicle->vehicle_display_identifier }} — OR/CR, insurance, and maintenance files</p>
                </div>
                <button type="button" id="closeVehicleDocumentsModal" class="maint-modal__close" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <div class="maint-modal__body vehicle-profile__docs-body">
            @if($vehicle->image_url)
                <div class="vehicle-profile__docs-item">
                    <div class="vehicle-profile__docs-item-info">
                        <span class="vehicle-profile__docs-item-label">Vehicle Photo</span>
                        <span class="vehicle-profile__docs-item-meta">Profile image</span>
                    </div>
                    <a href="{{ $vehicle->image_url }}" target="_blank" rel="noopener" class="vehicle-profile__docs-item-link">View</a>
                </div>
            @endif
            @forelse($profileDocuments as $doc)
                <div class="vehicle-profile__docs-item">
                    <div class="vehicle-profile__docs-item-info">
                        <span class="vehicle-profile__docs-item-label">{{ $doc->label }}</span>
                        <span class="vehicle-profile__docs-item-meta">
                            {{ $doc->created_at?->format('M d, Y') }}
                            @if($doc->maintenance_id)
                                · Maintenance record
                            @endif
                        </span>
                    </div>
                    @if($doc->file_url)
                        <a href="{{ $doc->file_url }}" target="_blank" rel="noopener" class="vehicle-profile__docs-item-link">View</a>
                    @else
                        <span class="vehicle-profile__docs-item-missing">Unavailable</span>
                    @endif
                </div>
            @empty
                @unless($vehicle->image_url)
                    <p class="vehicle-profile__docs-empty">No documents uploaded for this vehicle yet.</p>
                @endunless
            @endforelse
        </div>
        <div class="maint-modal__footer">
            <button type="button" id="closeVehicleDocumentsModalFooter" class="maint-btn-cancel">Close</button>
        </div>
    </div>
</div>
@endif
@include('vehicles._qr_preview')
@endsection

@section('scripts')
<script>
    (function () {
        const modal = document.getElementById('vehicleDocumentsModal');
        const openBtn = document.getElementById('openVehicleDocumentsModal');
        const closeBtn = document.getElementById('closeVehicleDocumentsModal');
        const closeFooterBtn = document.getElementById('closeVehicleDocumentsModalFooter');
        const backdrop = document.getElementById('vehicleDocumentsModalBackdrop');

        function openModal() {
            modal?.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {
            modal?.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        openBtn?.addEventListener('click', openModal);
        closeBtn?.addEventListener('click', closeModal);
        closeFooterBtn?.addEventListener('click', closeModal);
        backdrop?.addEventListener('click', closeModal);

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });
    })();
</script>
@endsection
