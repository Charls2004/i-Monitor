@extends('layouts.app')
@section('title', 'Create Fuel Record')

@section('content')
@php
    // $wsPrefill may be passed from controller when coming from Withdrawal Slip page
    $wsPrefill = $wsPrefill ?? [];
@endphp
<div class="im-page-header mb-6 flex flex-col md:flex-row md:items-center justify-between">
    <div class="im-page-header__intro mb-4 md:mb-0">
        <h2 class="text-2xl font-bold text-gray-900">Record fuel transaction</h2>
        <p class="text-sm text-gray-500">Fill out the Driver’s Trip Ticket and upload the required supporting documents.</p>
    </div>
</div>

@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form id="main-data-form" method="POST" action="{{ $record->exists ? route('fuel.records.update', $record) : route('fuel.records.store') }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @if($record->exists) @method('PUT') @endif


    <!-- ==================== Driver's Trip Ticket ==================== -->
    <div class="maint-panel-card mb-6">
        <div class="maint-panel-card__header border-b border-gray-100 bg-gray-50/50 px-6 py-4">
            <h3 class="text-lg font-bold text-gray-900">Driver's Trip Ticket</h3>
        </div>
        <div class="p-6">
            <!-- Section A -->
            <div class="space-y-4 mb-8">
                <h4 class="font-semibold text-gray-700 border-b pb-2 mb-4 text-sm uppercase tracking-wider">Section A (Official Travel Authorization)</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Name of Driver <span class="text-red-500">*</span></label>
                        <div class="maint-field__box">
                            <input type="text" name="trip_ticket[driver_name]" value="{{ old('trip_ticket.driver_name', $record->tripTicket?->driver_name ?? ($wsPrefill['driver_name'] ?? '')) }}" required>
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Government Car <span class="text-red-500">*</span></label>
                        <div class="maint-field__box">
                            <input type="text" name="trip_ticket[government_car]" value="{{ old('trip_ticket.government_car', $record->tripTicket?->government_car) }}" required>
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Plate / Body / Engine Number <span class="text-red-500">*</span></label>
                        <div class="maint-field__box">
                            <input type="text" name="trip_ticket[plate_number]" value="{{ old('trip_ticket.plate_number', $record->tripTicket?->plate_number ?? ($wsPrefill['plate_number'] ?? '')) }}" required>
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Authorized Passenger <span class="text-red-500">*</span></label>
                        <div class="maint-field__box">
                            <input type="text" name="trip_ticket[authorized_passenger]" value="{{ old('trip_ticket.authorized_passenger', $record->tripTicket?->authorized_passenger) }}" required>
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Place(s) to be Visited / Inspected <span class="text-red-500">*</span></label>
                        <div class="maint-field__box">
                            <input type="text" name="trip_ticket[places_visited]" value="{{ old('trip_ticket.places_visited', $record->tripTicket?->places_visited) }}" required>
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Purpose <span class="text-red-500">*</span></label>
                        <div class="maint-field__box">
                            <input type="text" name="trip_ticket[purpose]" value="{{ old('trip_ticket.purpose', $record->tripTicket?->purpose) }}" required>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Section B -->
            <div class="space-y-4">
                <h4 class="font-semibold text-gray-700 border-b pb-2 mb-4 text-sm uppercase tracking-wider">Section B (Driver’s Trip Details)</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Time of Departure from Office / Garage <span class="text-red-500">*</span></label>
                        <div class="maint-field__box">
                            <input type="time" name="trip_ticket[time_departure_office]" value="{{ old('trip_ticket.time_departure_office', $record->tripTicket?->time_departure_office) }}" required>
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Issued by Office from Stock <span class="text-red-500">*</span></label>
                        <div class="maint-field__box">
                            <input type="text" name="trip_ticket[issued_by_office]" value="{{ old('trip_ticket.issued_by_office', $record->tripTicket?->issued_by_office) }}" required>
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Time of Departure From <span class="text-red-500">*</span></label>
                        <div class="maint-field__box">
                            <input type="time" name="trip_ticket[time_departure_from]" value="{{ old('trip_ticket.time_departure_from', $record->tripTicket?->time_departure_from) }}" required>
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Time of Arrival Back to Office / Garage <span class="text-red-500">*</span></label>
                        <div class="maint-field__box">
                            <input type="time" name="trip_ticket[time_arrival_office]" value="{{ old('trip_ticket.time_arrival_office', $record->tripTicket?->time_arrival_office) }}" required>
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Approximate Distance Travelled (km) <span class="text-red-500">*</span></label>
                        <div class="maint-field__box">
                            <input type="number" id="tt_approx_dist" name="trip_ticket[approx_distance]" value="{{ old('trip_ticket.approx_distance', $record->tripTicket?->approx_distance) }}" step="0.01" required oninput="calcSpeedo()">
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Gasoline Issued (L)</label>
                        <div class="maint-field__box">
                            <input type="number" id="gas_a" name="trip_ticket[gas_balance_a]" value="{{ old('trip_ticket.gas_balance_a', $record->tripTicket?->gas_balance_a ?? ($wsPrefill['quantity'] ?? '')) }}" step="0.01" oninput="calcGas()">
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Gasoline Purchased (L)</label>
                        <div class="maint-field__box">
                            <input type="number" id="gas_b" name="trip_ticket[gas_issued_b]" value="{{ old('trip_ticket.gas_issued_b', $record->tripTicket?->gas_issued_b) }}" step="0.01" oninput="calcGas()">
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label text-red-600">Gasoline Consumed (L)</label>
                        <div class="maint-field__box">
                            <input type="number" id="gas_d" name="trip_ticket[gas_used_d]" value="{{ old('trip_ticket.gas_used_d', $record->tripTicket?->gas_used_d) }}" step="0.01" oninput="calcGas()" class="!border-red-300 focus:!border-red-500 focus:!ring-red-500">
                        </div>
                        <div id="gas_warning" class="text-xs text-red-500 hidden mt-1 font-medium">Neg balance!</div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Gear Oil Issued (L)</label>
                        <div class="maint-field__box">
                            <input type="number" name="trip_ticket[gear_oil]" value="{{ old('trip_ticket.gear_oil', $record->tripTicket?->gear_oil) }}" step="0.01">
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Lubricating Oil Issued (L)</label>
                        <div class="maint-field__box">
                            <input type="number" name="trip_ticket[lube_oil]" value="{{ old('trip_ticket.lube_oil', $record->tripTicket?->lube_oil) }}" step="0.01">
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Grease Issued (L)</label>
                        <div class="maint-field__box">
                            <input type="number" name="trip_ticket[grease]" value="{{ old('trip_ticket.grease', $record->tripTicket?->grease) }}" step="0.01">
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Speedometer Begin (km)</label>
                        <div class="maint-field__box">
                            <input type="number" id="speed_begin" name="trip_ticket[speedo_begin]" value="{{ old('trip_ticket.speedo_begin', $record->tripTicket?->speedo_begin) }}" step="0.01" oninput="calcSpeedo()">
                        </div>
                    </div>
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">Speedometer End (km)</label>
                        <div class="maint-field__box">
                            <input type="number" id="speed_end" name="trip_ticket[speedo_end]" value="{{ old('trip_ticket.speedo_end', $record->tripTicket?->speedo_end) }}" step="0.01" oninput="calcSpeedo()">
                        </div>
                    </div>
                    <div class="maint-field col-span-2 mb-0">
                        <label class="maint-field__label">Calculated Distance (km)</label>
                        <div class="maint-field__box">
                            <input type="number" id="speed_dist" name="trip_ticket[speedo_distance]" value="{{ old('trip_ticket.speedo_distance', $record->tripTicket?->speedo_distance) }}" step="0.01" class="bg-gray-50/80" readonly>
                        </div>
                        <div id="speed_warning" class="text-xs text-red-500 hidden mt-1 font-medium">Warning: Differs from Approx Distance</div>
                    </div>
                    <div class="maint-field col-span-2 mb-0">
                        <label class="maint-field__label">Remarks</label>
                        <div class="maint-field__box">
                            <input type="text" name="trip_ticket[remarks]" value="{{ old('trip_ticket.remarks', $record->tripTicket?->remarks) }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </    <!-- ==================== Withdrawal Slip ==================== -->
    <div class="maint-panel-card mb-6" id="withdrawalSlipSection">
        <div class="maint-panel-card__header border-b border-gray-100 bg-gray-50/50 px-6 py-4" style="display:flex;align-items:center;justify-content:space-between;">
            <h3 class="text-lg font-bold text-gray-900">Withdrawal Slip</h3>
            @if(!empty($wsPrefill))
            <span style="display:inline-flex;align-items:center;gap:0.4rem;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:999px;padding:0.2rem 0.75rem;font-size:0.75rem;font-weight:600;color:#166534;">
                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Auto-filled from Withdrawal Slip
            </span>
            @endif
        </div>
        <div class="p-6">
            @php
                // Helper: get value with wsPrefill as fallback for new records
                $wsVal = fn($key, $fallback = null) => old('withdrawal_slip.'.$key, $record->withdrawalSlip ? ($record->withdrawalSlip->$key ?? $fallback) : ($wsPrefill[$key] ?? $fallback));
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Slip Number</label>
                    <div class="maint-field__box">
                        <input type="text" name="withdrawal_slip[slip_number]" value="{{ $wsVal('slip_number') }}" placeholder="e.g. 0001">
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Date</label>
                    <div class="maint-field__box">
                        <input type="date" name="withdrawal_slip[date]" value="{{ $wsVal('date', now()->format('Y-m-d')) }}">
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Charged To</label>
                    <div class="maint-field__box">
                        <input type="text" name="withdrawal_slip[charged_to]" value="{{ $wsVal('charged_to') }}" placeholder="e.g. Mayor's Office">
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Driver Name</label>
                    <div class="maint-field__box">
                        <input type="text" name="withdrawal_slip[driver_name]" value="{{ $wsVal('driver_name', $record->tripTicket?->driver_name) }}" placeholder="Driver's full name">
                    </div>
                    <p class="maint-field__hint">Auto-filled from Trip Ticket if blank.</p>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Plate Number</label>
                    <div class="maint-field__box">
                        <input type="text" name="withdrawal_slip[plate_number]" value="{{ $wsVal('plate_number', $record->tripTicket?->plate_number) }}" placeholder="Plate / Serial number">
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Approved By</label>
                    <div class="maint-field__box">
                        <input type="text" name="withdrawal_slip[approved_by]" value="{{ $wsVal('approved_by') }}" placeholder="Approving officer name">
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Quantity (Liters) <span class="text-red-500">*</span></label>
                    <div class="maint-field__box">
                        <input type="number" id="ws_quantity" name="withdrawal_slip[quantity]" value="{{ $wsVal('quantity', $record->liters) }}" step="0.01" min="0" oninput="checkLiters(); updateWords()">
                    </div>
                    <div id="ws_warning" class="text-xs text-amber-600 hidden mt-1 font-medium">⚠ Quantity differs from Fuel Summary liters.</div>
                    <p id="ws_quantity_words" class="maint-field__hint text-blue-700 font-medium"></p>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Unit</label>
                    <div class="maint-field__box">
                        @php $wsUnit = $wsVal('unit', 'Liters'); @endphp
                        <select name="withdrawal_slip[unit]">
                            <option value="Liters" {{ strtolower($wsUnit) === 'liters' ? 'selected' : '' }}>Liters</option>
                            <option value="Gallons" {{ strtolower($wsUnit) === 'gallons' ? 'selected' : '' }}>Gallons</option>
                            <option value="LITERS" {{ strtoupper($wsUnit) === 'LITERS' && $wsUnit !== 'Liters' ? 'selected' : '' }}>LITERS</option>
                        </select>
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Particulars</label>
                    <div class="maint-field__box">
                        <input type="text" name="withdrawal_slip[particulars]" value="{{ $wsVal('particulars', 'XCS') }}">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== Receipt Details ==================== -->
    <div class="maint-panel-card mb-6">
        <div class="maint-panel-card__header border-b border-gray-100 bg-gray-50/50 px-6 py-4">
            <h3 class="text-lg font-bold text-gray-900">Receipt Details</h3>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Receipt Reference / OR No.</label>
                    <div class="maint-field__box">
                        <input type="text" name="receipt[receipt_reference]" value="{{ old('receipt.receipt_reference', $record->receipt?->receipt_reference) }}" placeholder="e.g. OR-12345">
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Receipt Date</label>
                    <div class="maint-field__box">
                        <input type="date" name="receipt[receipt_date]" value="{{ old('receipt.receipt_date', $record->receipt?->receipt_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}">
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Amount (₱)</label>
                    <div class="maint-field__box">
                        <input type="number" name="receipt[amount]" value="{{ old('receipt.amount', $record->receipt?->amount ?? $record->expense_amount) }}" step="0.01" min="0" placeholder="0.00" oninput="let ea = document.querySelector('input[name=\'expense_amount\']'); if(ea) ea.value = this.value;">
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Liters on Receipt</label>
                    <div class="maint-field__box">
                        <input type="number" name="receipt[liters]" value="{{ old('receipt.liters', $record->receipt?->liters ?? ($record->liters ?? ($wsPrefill['quantity'] ?? ''))) }}" step="0.01" min="0" placeholder="0.00">
                    </div>
                </div>
                <div class="maint-field md:col-span-2 mb-0">
                    <label class="maint-field__label">Remarks</label>
                    <div class="maint-field__box">
                        <input type="text" name="receipt[remarks]" value="{{ old('receipt.remarks', $record->receipt?->remarks) }}" placeholder="Optional notes about the receipt">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== Fuel Summary ==================== -->
    <div class="maint-panel-card mb-6" id="fuelSummarySection">
        <div class="maint-panel-card__header border-b border-gray-100 bg-gray-50/50 px-6 py-4" style="display:flex;align-items:center;justify-content:space-between;">
            <h3 class="text-lg font-bold text-gray-900">Fuel Summary</h3>
            <span style="display:inline-flex;align-items:center;gap:0.4rem;background:#f3f4f6;border:1px solid #d1d5db;border-radius:999px;padding:0.2rem 0.75rem;font-size:0.75rem;font-weight:600;color:#374151;">
                <svg width="12" height="12" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                Auto-fills from above
            </span>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Asset <span class="text-red-500">*</span></label>
                    <div class="maint-field__box">
                        <select name="vehicle_id" required>
                            <option value="">Select asset</option>
                            @foreach($managedVehicles as $v)
                                <option value="{{ $v->vehicle_id }}" {{ old('vehicle_id', $record->vehicle_id ?? ($prefillVehicleId ?? '')) == $v->vehicle_id ? 'selected' : '' }}>
                                    {{ $v->fuel_identifier }} ({{ $v->isMachinery() ? 'Machinery' : 'Vehicle' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <p class="maint-field__hint">Matches Plate No. above.</p>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Transaction Date <span class="text-red-500">*</span></label>
                    <div class="maint-field__box">
                        <input type="date" name="transaction_date" value="{{ old('transaction_date', $record->transaction_date?->format('Y-m-d') ?? ($wsPrefill['date'] ?? now()->format('Y-m-d'))) }}" required>
                    </div>
                    <p class="maint-field__hint">Matches Withdrawal Slip Date.</p>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Reporting Year <span class="text-red-500">*</span></label>
                    <div class="maint-field__box">
                        <input type="number" name="record_year" value="{{ old('record_year', $record->record_year ?? now()->year) }}" min="2000" max="2100" required>
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Reporting Month <span class="text-red-500">*</span></label>
                    <div class="maint-field__box">
                        <select name="record_month" required>
                            @for($m = 1; $m <= 12; $m++)
                                <option value="{{ $m }}" {{ old('record_month', $record->record_month ?? now()->month) == $m ? 'selected' : '' }}>{{ date('F', mktime(0,0,0,$m,1)) }}</option>
                            @endfor
                        </select>
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Fuel Quantity (Liters) <span class="text-red-500">*</span></label>
                    <div class="maint-field__box">
                        <input type="number" id="base_liters" name="liters" value="{{ old('liters', $record->liters ?? ($wsPrefill['quantity'] ?? '')) }}" step="0.01" min="0.01" required oninput="checkLiters()">
                    </div>
                    <p class="maint-field__hint">Matches Withdrawal Slip Qty.</p>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Fuel Amount (₱) <span class="text-red-500">*</span></label>
                    <div class="maint-field__box">
                        <input type="number" name="expense_amount" value="{{ old('expense_amount', $record->expense_amount) }}" step="0.01" min="0" required>
                    </div>
                    <p class="maint-field__hint">Matches Receipt Amt.</p>
                </div>
                <div class="maint-field md:col-span-2 mb-0">
                    <label class="maint-field__label">Remarks</label>
                    <div class="maint-field__box">
                        <textarea name="notes" rows="1">{{ old('notes', $record->notes) }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== Supporting Documents ==================== -->
    <div class="maint-panel-card mb-6">
        <div class="maint-panel-card__header border-b border-gray-100 bg-gray-50/50 px-6 py-4">
            <h3 class="text-lg font-bold text-gray-900">Supporting Documents</h3>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div>
                    @include('vehicles._document_upload_field', [
                        'name' => 'trip_ticket_file',
                        'label' => 'Driver\'s Trip Ticket',
                        'required' => !$record->exists,
                        'allowPdf' => true,
                    ])
                    @if($record->exists && $record->documents->where('document_type', 'trip_ticket')->count())
                        <div class="text-xs text-green-600 mt-1">✓ Uploaded. Choose a file to replace it.</div>
                    @endif
                </div>
                <div>
                    @include('vehicles._document_upload_field', [
                        'name' => 'withdrawal_slip_file',
                        'label' => 'Withdrawal Slip' . (empty($wsPrefill) ? ' *' : ''),
                        'required' => !$record->exists && empty($wsPrefill),
                        'allowPdf' => true,
                    ])
                    @if(!empty($wsPrefill))
                        <div class="text-xs text-blue-600 mt-1 font-medium flex items-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            Auto-linked from system record.
                        </div>
                    @elseif($record->exists && $record->documents->where('document_type', 'withdrawal_slip')->count())
                        <div class="text-xs text-green-600 mt-1">✓ Uploaded. Choose a file to replace it.</div>
                    @endif
                </div>
                <div>
                    @include('vehicles._document_upload_field', [
                        'name' => 'receipt_file',
                        'label' => 'Fuel Receipt',
                        'required' => !$record->exists,
                        'allowPdf' => true,
                    ])
                    @if($record->exists && $record->documents->where('document_type', 'receipt')->count())
                        <div class="text-xs text-green-600 mt-1">✓ Uploaded. Choose a file to replace it.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="mt-8 pt-4 border-t border-gray-200 flex justify-end items-center gap-3">
        <a href="{{ route('fuel.records.index') }}" class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all">
            Cancel
        </a>
        <button type="submit" class="px-5 py-2.5 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-lg shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all min-w-[120px]">
            {{ $record->exists ? 'Save Changes' : 'Submit Final Record' }}
        </button>
    </div>
</form>

{{-- Document camera capture --}}
<div id="documentCameraModal" class="maint-modal document-camera-modal hidden" role="dialog" aria-modal="true" aria-labelledby="documentCameraTitle">
    <div class="maint-modal__backdrop" id="documentCameraBackdrop"></div>
    <div class="maint-modal__panel document-camera-modal__panel">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div class="maint-modal__header-main">
                    <h3 id="documentCameraTitle" class="maint-modal__title">Take Photo</h3>
                    <p class="maint-modal__subtitle">Allow camera access, then capture the document.</p>
                </div>
                <button type="button" id="documentCameraClose" class="maint-modal__close" aria-label="Close camera">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <div class="maint-modal__body">
            <div class="document-camera-modal__video-wrap">
                <video id="documentCameraVideo" class="document-camera-modal__video" autoplay playsinline muted></video>
            </div>
            <p id="documentCameraError" class="document-camera-modal__error hidden"></p>
        </div>
        <div class="maint-modal__footer">
            <button type="button" id="documentCameraCancel" class="maint-btn-cancel">Cancel</button>
            <button type="button" id="documentCameraCapture" class="maint-btn-confirm">
                <svg width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Take Photo
            </button>
        </div>
    </div>
</div>

<style>
    .maint-file-zone--pick { flex-direction: column; align-items: stretch; }
    .maint-file-zone__input { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0, 0, 0, 0); white-space: nowrap; border: 0; }
    .maint-file-pick { display: flex; flex-wrap: wrap; gap: 0.5rem; width: 100%; }
    .maint-file-pick__btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.375rem; flex: 1 1 8rem; min-height: 2.25rem; padding: 0.5rem 0.75rem; border: 1px solid #bfdbfe; border-radius: 0.375rem; background: #fff; color: #1d4ed8; font-size: 0.75rem; font-weight: 600; cursor: pointer; transition: background 0.15s, border-color 0.15s; }
    .maint-file-pick__btn:hover { background: #eff6ff; border-color: #93c5fd; }
    .maint-file-zone__name--selected { color: #047857; font-weight: 600; }
    .maint-file-zone__name.hidden { display: none; }
    .maint-file-preview { display: flex; align-items: flex-start; gap: 0.75rem; width: 100%; padding: 0.625rem; border: 1px solid #bbf7d0; border-radius: 0.5rem; background: #f0fdf4; }
    .maint-file-preview.hidden { display: none; }
    .maint-file-preview__media { flex: 1 1 auto; min-width: 0; }
    .maint-file-preview__img { display: block; max-width: 100%; max-height: 8rem; border-radius: 0.375rem; object-fit: contain; background: #fff; border: 1px solid #e2e8f0; }
    .maint-file-preview__img.hidden, .maint-file-preview__file.hidden { display: none; }
    .maint-file-preview__file { display: flex; align-items: center; gap: 0.5rem; color: #334155; font-size: 0.75rem; font-weight: 600; word-break: break-all; }
    .maint-file-preview__remove { display: inline-flex; align-items: center; gap: 0.25rem; flex-shrink: 0; padding: 0.375rem 0.625rem; border: 1px solid #fecaca; border-radius: 0.375rem; background: #fff; color: #b91c1c; font-size: 0.6875rem; font-weight: 600; cursor: pointer; }
    .maint-file-preview__remove:hover { background: #fef2f2; }
    .maint-file-zone__replace-hint { flex: 1 1 100%; margin: 0; font-size: 0.6875rem; color: #64748b; }
    .maint-file-zone__replace-hint.hidden { display: none; }
    .maint-modal.document-camera-modal { z-index: 9999; }
    .document-camera-modal__panel { max-width: 32rem; width: 100%; }
    .document-camera-modal__video-wrap { position: relative; width: 100%; aspect-ratio: 4 / 3; border-radius: 0.5rem; overflow: hidden; background: #0f172a; }
    .document-camera-modal__video { display: block; width: 100%; height: 100%; object-fit: cover; }
    .document-camera-modal__error { margin: 0; font-size: 0.8125rem; color: #b91c1c; text-align: center; }
</style>

<script>
function checkLiters() {
    let base = parseFloat(document.getElementById('base_liters').value) || 0;
    let ws = parseFloat(document.getElementById('ws_quantity').value) || 0;
    let warning = document.getElementById('ws_warning');
    if (ws > 0 && base !== ws) {
        warning.classList.remove('hidden');
    } else {
        warning.classList.add('hidden');
    }
}
function calcGas() {
    let a = parseFloat(document.getElementById('gas_a').value) || 0;
    let b = parseFloat(document.getElementById('gas_b').value) || 0;
    let c = parseFloat(document.getElementById('gas_c')?.value) || 0;
    let d = parseFloat(document.getElementById('gas_d').value) || 0;
    let total = a + b + c;
    document.getElementById('gas_total')?.innerText = total.toFixed(2);
    let end = total - d;
    document.getElementById('gas_e')?.value = end.toFixed(2);
    if (end < 0) {
        document.getElementById('gas_warning').classList.remove('hidden');
    } else {
        document.getElementById('gas_warning').classList.add('hidden');
    }
}
function calcSpeedo() {
    let b = parseFloat(document.getElementById('speed_begin').value) || 0;
    let e = parseFloat(document.getElementById('speed_end').value) || 0;
    let dist = Math.abs(e - b);
    document.getElementById('speed_dist').value = dist.toFixed(2);
    let approx = parseFloat(document.getElementById('tt_approx_dist').value) || 0;
    if (approx > 0 && Math.abs(dist - approx) > 1) {
        document.getElementById('speed_warning').classList.remove('hidden');
    } else {
        document.getElementById('speed_warning').classList.add('hidden');
    }
}
function numberToWords(num) {
    if (num === 0) return 'zero';
    const a = ['', 'one ', 'two ', 'three ', 'four ', 'five ', 'six ', 'seven ', 'eight ', 'nine ', 'ten ', 'eleven ', 'twelve ', 'thirteen ', 'fourteen ', 'fifteen ', 'sixteen ', 'seventeen ', 'eighteen ', 'nineteen '];
    const b = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
    if ((num = num.toString()).length > 9) return 'overflow';
    let n = ('000000000' + num).substr(-9).match(/^(\d{2})(\d{2})(\d{2})(\d{1})(\d{2})$/);
    if (!n) return '';
    let str = '';
    str += (n[1] != 0) ? (a[Number(n[1])] || b[n[1][0]] + ' ' + a[n[1][1]]) + 'crore ' : '';
    str += (n[2] != 0) ? (a[Number(n[2])] || b[n[2][0]] + ' ' + a[n[2][1]]) + 'lakh ' : '';
    str += (n[3] != 0) ? (a[Number(n[3])] || b[n[3][0]] + ' ' + a[n[3][1]]) + 'thousand ' : '';
    str += (n[4] != 0) ? (a[Number(n[4])] || b[n[4][0]] + ' ' + a[n[4][1]]) + 'hundred ' : '';
    str += (n[5] != 0) ? ((str != '') ? 'and ' : '') + (a[Number(n[5])] || b[n[5][0]] + ' ' + a[n[5][1]]) : '';
    return str.trim();
}
function updateWords() {
    let val = parseFloat(document.getElementById('ws_quantity')?.value) || 0;
    let intPart = Math.floor(val);
    let decPart = Math.round((val - intPart) * 100);
    let words = numberToWords(intPart);
    if (words) {
        words = words.charAt(0).toUpperCase() + words.slice(1);
        if (decPart > 0) {
            words += ' and ' + decPart + '/100';
        }
        document.getElementById('ws_quantity_words').innerText = words + ' Liters';
    } else {
        document.getElementById('ws_quantity_words').innerText = '';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    calcGas();
    calcSpeedo();
    checkLiters();
    updateWords();
});

// --- FANCY UPLOADER JS LOGIC ---
document.addEventListener('DOMContentLoaded', function() {

const cameraModal = document.getElementById('documentCameraModal');
const cameraBackdrop = document.getElementById('documentCameraBackdrop');
const cameraCloseBtn = document.getElementById('documentCameraClose');
const cameraCancelBtn = document.getElementById('documentCameraCancel');
const cameraCaptureBtn = document.getElementById('documentCameraCapture');
const cameraVideo = document.getElementById('documentCameraVideo');
const cameraTitle = document.getElementById('documentCameraTitle');
const cameraError = document.getElementById('documentCameraError');

let cameraStream = null;
let cameraTargetName = null;
const previewUrls = {};

function getFileInput(name) {
    return document.querySelector(`input[type="file"][name="${name}"]`);
}

function revokePreviewUrl(name) {
    if (previewUrls[name]) {
        URL.revokeObjectURL(previewUrls[name]);
        delete previewUrls[name];
    }
}

function setFileOnInput(input, file) {
    if (!input || !file) return;
    const transfer = new DataTransfer();
    transfer.items.add(file);
    input.files = transfer.files;
}

function updateFileUI(name) {
    const input = getFileInput(name);
    const container = input?.closest('.maint-file-zone');
    if (!container) return;
    
    const hint = container.querySelector(`[data-file-hint-for="${name}"]`);
    const replaceHint = container.querySelector(`[data-file-replace-hint-for="${name}"]`);
    const preview = container.querySelector(`[data-file-preview-for="${name}"]`);
    const previewImg = container.querySelector(`[data-file-preview-img="${name}"]`);
    const previewFile = container.querySelector(`[data-file-preview-file="${name}"]`);
    const previewFilename = container.querySelector(`[data-file-preview-filename="${name}"]`);
    const hasFile = Boolean(input?.files?.length);
    const file = hasFile ? input.files[0] : null;

    revokePreviewUrl(name);

    if (hint) {
        hint.textContent = hasFile ? file.name : 'No file chosen';
        hint.classList.toggle('maint-file-zone__name--selected', hasFile);
        hint.classList.toggle('hidden', hasFile);
    }

    if (replaceHint) {
        replaceHint.classList.toggle('hidden', !hasFile);
    }

    if (preview) {
        preview.classList.toggle('hidden', !hasFile);
    }

    if (previewImg) {
        previewImg.classList.add('hidden');
        previewImg.removeAttribute('src');
    }
    if (previewFile) {
        previewFile.classList.add('hidden');
    }

    if (hasFile && file) {
        const isImage = file.type.startsWith('image/');
        if (isImage && previewImg) {
            previewUrls[name] = URL.createObjectURL(file);
            previewImg.src = previewUrls[name];
            previewImg.classList.remove('hidden');
        } else if (previewFile) {
            if (previewFilename) previewFilename.textContent = file.name;
            previewFile.classList.remove('hidden');
        }
    }
}

function clearFileField(name) {
    const input = getFileInput(name);
    if (input) input.value = '';
    updateFileUI(name);
}

function triggerFileUpload(name) {
    const input = getFileInput(name);
    if (!input) return;
    input.removeAttribute('capture');
    input.click();
}

function triggerCameraFallback(name) {
    const input = getFileInput(name);
    if (!input) return;
    input.setAttribute('capture', 'environment');
    input.accept = 'image/jpeg,image/png,image/gif,image/webp,.jpg,.jpeg,.png,.gif,.webp';
    input.click();
}

function stopCameraStream() {
    if (cameraStream) {
        cameraStream.getTracks().forEach(track => track.stop());
        cameraStream = null;
    }
    if (cameraVideo) {
        cameraVideo.srcObject = null;
    }
}

function closeCameraModal() {
    stopCameraStream();
    cameraTargetName = null;
    if (cameraError) {
        cameraError.textContent = '';
        cameraError.classList.add('hidden');
    }
    if (cameraModal) {
        cameraModal.classList.add('hidden');
    }
}

async function openCameraCapture(name, label) {
    cameraTargetName = name;
    if (cameraTitle) cameraTitle.textContent = label ? `Take Photo — ${label}` : 'Take Photo';
    if (cameraError) {
        cameraError.textContent = '';
        cameraError.classList.add('hidden');
    }
    if (cameraModal) cameraModal.classList.remove('hidden');

    if (!navigator.mediaDevices?.getUserMedia) {
        closeCameraModal();
        triggerCameraFallback(name);
        return;
    }

    stopCameraStream();
    try {
        cameraStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
            audio: false,
        });
        if (cameraVideo) {
            cameraVideo.srcObject = cameraStream;
            await cameraVideo.play();
        }
    } catch (err) {
        closeCameraModal();
        triggerCameraFallback(name);
    }
}

function captureCameraPhoto() {
    if (!cameraTargetName || !cameraVideo) return;

    const width = cameraVideo.videoWidth;
    const height = cameraVideo.videoHeight;
    if (!width || !height) return;

    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const context = canvas.getContext('2d');
    if (!context) return;

    context.drawImage(cameraVideo, 0, 0, width, height);
    canvas.toBlob(function (blob) {
        if (!blob) return;
        const input = getFileInput(cameraTargetName);
        const fileName = `${cameraTargetName}-${Date.now()}.jpg`;
        const file = new File([blob], fileName, { type: 'image/jpeg', lastModified: Date.now() });

        if (input) {
            setFileOnInput(input, file);
            updateFileUI(cameraTargetName);
        }
        closeCameraModal();
    }, 'image/jpeg', 0.92);
}

// Event delegation for camera & upload buttons
document.addEventListener('click', function(e) {
    const btn = e.target.closest('[data-file-action]');
    if (!btn) return;
    
    const action = btn.dataset.fileAction;
    const target = btn.dataset.fileTarget;
    if (!target) return;

    e.preventDefault();
    
    if (action === 'camera') {
        openCameraCapture(target, btn.dataset.fileLabel);
    } else if (action === 'upload') {
        triggerFileUpload(target);
    } else if (action === 'remove') {
        clearFileField(target);
    }
});

// Handle standard file selection changes to update the UI
document.addEventListener('change', function(e) {
    if (e.target.type === 'file' && ['trip_ticket_file', 'withdrawal_slip_file', 'receipt_file'].includes(e.target.name)) {
        updateFileUI(e.target.name);
    }
});

// Camera Modal event listeners
if (cameraCaptureBtn) cameraCaptureBtn.addEventListener('click', captureCameraPhoto);
if (cameraCancelBtn) cameraCancelBtn.addEventListener('click', closeCameraModal);
if (cameraCloseBtn) cameraCloseBtn.addEventListener('click', closeCameraModal);
if (cameraBackdrop) cameraBackdrop.addEventListener('click', closeCameraModal);

// Trigger initial sync on page load if prefilled from Withdrawal Slip
@if(!empty($wsPrefill))
    const fieldsToSync = [
        'withdrawal_slip[plate_number]',
        'withdrawal_slip[driver_name]',
        'withdrawal_slip[date]',
        'withdrawal_slip[quantity]'
    ];
    fieldsToSync.forEach(name => {
        const el = document.querySelector(`input[name="${name}"]`);
        if (el && el.value) {
            el.dispatchEvent(new Event('input', { bubbles: true }));
        }
    });

    // Auto-scroll & highlight withdrawal slip section
    const wsSection = document.getElementById('withdrawalSlipSection');
    if (wsSection) {
        setTimeout(function() {
            wsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            wsSection.style.transition = 'box-shadow 0.4s';
            wsSection.style.boxShadow = '0 0 0 3px #34d399, 0 4px 24px rgba(52,211,153,0.25)';
            setTimeout(function() { wsSection.style.boxShadow = ''; }, 2500);
        }, 600);
    }
@endif

}); // end DOMContentLoaded

// Auto-sync form fields across sections
document.addEventListener('input', function(e) {
    
    // --- 1. Plate Number Sync ---
    if (e.target.name === 'withdrawal_slip[plate_number]') {
        const ttPlate = document.querySelector('input[name="trip_ticket[plate_number]"]');
        if (ttPlate) ttPlate.value = e.target.value;
    }
    if (e.target.name === 'trip_ticket[plate_number]') {
        const wsPlate = document.querySelector('input[name="withdrawal_slip[plate_number]"]');
        if (wsPlate) wsPlate.value = e.target.value;
    }
    if (e.target.name === 'withdrawal_slip[plate_number]' || e.target.name === 'trip_ticket[plate_number]') {
        const assetSelect = document.querySelector('select[name="vehicle_id"]');
        if (assetSelect && e.target.value) {
            const plate = e.target.value.toLowerCase().replace(/[^a-z0-9]/g, '');
            for (let i = 0; i < assetSelect.options.length; i++) {
                const optText = assetSelect.options[i].text.toLowerCase().replace(/[^a-z0-9]/g, '');
                if (optText.includes(plate) && plate.length > 2) {
                    assetSelect.selectedIndex = i;
                    break;
                }
            }
        }
    }

    // --- 2. Driver Name Sync ---
    if (e.target.name === 'withdrawal_slip[driver_name]') {
        const ttDriver = document.querySelector('input[name="trip_ticket[driver_name]"]');
        if (ttDriver) ttDriver.value = e.target.value;
    }
    if (e.target.name === 'trip_ticket[driver_name]') {
        const wsDriver = document.querySelector('input[name="withdrawal_slip[driver_name]"]');
        if (wsDriver) wsDriver.value = e.target.value;
    }
    
    // --- 3. Date Sync ---
    if (e.target.name === 'withdrawal_slip[date]') {
        const dateInput = document.querySelector('input[name="transaction_date"]');
        if (dateInput) {
            dateInput.value = e.target.value;
            const d = new Date(e.target.value);
            if (!isNaN(d.getTime())) {
                const yearInput = document.querySelector('input[name="record_year"]');
                const monthSelect = document.querySelector('select[name="record_month"]');
                if (yearInput) yearInput.value = d.getFullYear();
                if (monthSelect) monthSelect.value = d.getMonth() + 1;
            }
        }
    }

    // --- 4. Quantity (Gasoline Issued) Sync ---
    if (e.target.name === 'withdrawal_slip[quantity]') {
        // Sync to Trip Ticket (Gasoline Issued)
        const ttGas = document.getElementById('gas_a');
        if (ttGas) {
            ttGas.value = e.target.value;
            if (typeof calcGas === 'function') calcGas();
        }
        
        // Sync to Receipt (Liters)
        const recLiters = document.querySelector('input[name="receipt[liters]"]');
        if (recLiters) recLiters.value = e.target.value;

        // Sync to Fuel Summary (Liters)
        const baseLiters = document.getElementById('base_liters');
        if (baseLiters) {
            baseLiters.value = e.target.value;
            if (typeof checkLiters === 'function') checkLiters();
        }
    }

    // --- 5. Amount Sync ---
    if (e.target.name === 'receipt[amount]') {
        const expAmount = document.querySelector('input[name="expense_amount"]');
        if (expAmount) {
            expAmount.value = e.target.value;
        }
    }
});
</script>
@endsection

