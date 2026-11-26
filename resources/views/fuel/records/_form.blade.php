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
        <p class="text-sm text-gray-500">Fill out the fuel record details.</p>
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

@if($record->exists && $record->isDeclined())
    <div class="mb-6 rounded-md border border-red-200 bg-red-50 p-4">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-red-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 10-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="ml-3">
                <h3 class="text-sm font-medium text-red-800">This record was declined by Fuel Staff</h3>
                <div class="mt-2 text-sm text-red-700">
                    <p><strong>Feedback:</strong> {{ $record->approval_feedback }}</p>
                </div>
            </div>
        </div>
    </div>
@endif

<form id="main-data-form" method="POST" action="{{ $record->exists ? route('fuel.records.update', $record) : route('fuel.records.store') }}" class="space-y-6">
    @csrf
    @if($record->exists) @method('PUT') @endif

    @if(old('source_withdrawal_slip_id', $wsPrefill['id'] ?? null))
        <input type="hidden" name="source_withdrawal_slip_id" value="{{ old('source_withdrawal_slip_id', $wsPrefill['id'] ?? '') }}">
    @endif

    <!-- ==================== Withdrawal Slip ==================== -->
    @php
        $isWsLocked = !empty($wsPrefill) || old('source_withdrawal_slip_id') || ($record->exists && $record->withdrawalSlip && $record->withdrawalSlip->issued_by);
    @endphp
    <div class="maint-panel-card mb-6" id="withdrawalSlipSection">
        <div class="maint-panel-card__header border-b border-gray-100 bg-gray-50/50 px-6 py-4" style="display:flex;align-items:center;justify-content:space-between;">
            <h3 class="text-lg font-bold text-gray-900">Withdrawal Slip</h3>
            @if($isWsLocked)
            <span style="display:inline-flex;align-items:center;gap:0.4rem;background:#fef2f2;border:1px solid #fca5a5;border-radius:999px;padding:0.25rem 0.85rem;font-size:0.75rem;font-weight:700;color:#991b1b;">
                <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                Official ticket details are locked; verification fields remain editable
            </span>
            @endif
        </div>
        <div class="p-6">
            @php
                // Helper: get value with wsPrefill as fallback for new records
                $wsVal = fn($key, $fallback = null) => old('withdrawal_slip.'.$key, $record->withdrawalSlip ? ($record->withdrawalSlip->$key ?? $fallback) : ($wsPrefill[$key] ?? $fallback));
                $lockAttr = $isWsLocked ? 'readonly' : '';
                $lockClass = $isWsLocked ? 'bg-slate-100 text-slate-600 cursor-not-allowed pointer-events-none' : '';
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Slip Number</label>
                    <div class="maint-field__box {{ $lockClass }}">
                        <input type="text" name="withdrawal_slip[slip_number]" value="{{ $wsVal('slip_number') }}" placeholder="e.g. 0001" {{ $lockAttr }}>
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Date</label>
                    <div class="maint-field__box {{ $lockClass }}">
                        <input type="date" name="withdrawal_slip[date]" value="{{ $wsVal('date', now()->format('Y-m-d')) }}" {{ $lockAttr }}>
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Charged To</label>
                    <div class="maint-field__box {{ $lockClass }}">
                        <input type="text" name="withdrawal_slip[charged_to]" value="{{ $wsVal('charged_to') }}" placeholder="e.g. Mayor's Office" {{ $lockAttr }}>
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Driver Name</label>
                    <div class="maint-field__box {{ $lockClass }}">
                        <input type="text" name="withdrawal_slip[driver_name]" value="{{ $wsVal('driver_name', $record->tripTicket?->driver_name) }}" placeholder="Driver's full name" {{ $lockAttr }}>
                    </div>
                    <p class="maint-field__hint">Auto-filled from Trip Ticket if blank.</p>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Plate Number</label>
                    <div class="maint-field__box {{ $lockClass }}">
                        <input type="text" name="withdrawal_slip[plate_number]" value="{{ $wsVal('plate_number', $record->tripTicket?->plate_number) }}" placeholder="Plate / Serial number" {{ $lockAttr }}>
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Approved By</label>
                    <div class="maint-field__box {{ $lockClass }}">
                        <input type="text" name="withdrawal_slip[approved_by]" value="{{ $wsVal('approved_by') }}" placeholder="Approving officer name" {{ $lockAttr }}>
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
                    <label class="maint-field__label">Fuel Type <span class="text-red-500">*</span></label>
                    <div class="maint-field__box">
                        @php $wsParticulars = old('withdrawal_slip.particulars', $wsVal('particulars')); @endphp
                        <select name="withdrawal_slip[particulars]" required>
                            <option value="">Select fuel type</option>
                            <option value="XCS" {{ $wsParticulars === 'XCS' ? 'selected' : '' }}>XCS</option>
                            <option value="DIESEL" {{ $wsParticulars === 'DIESEL' ? 'selected' : '' }}>DIESEL</option>
                        </select>
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Unit</label>
                    <div class="maint-field__box {{ $lockClass }}">
                        @php $wsUnit = $wsVal('unit', 'Liters'); @endphp
                        @if($isWsLocked)
                            <input type="hidden" name="withdrawal_slip[unit]" value="{{ $wsUnit }}">
                            <input type="text" value="{{ $wsUnit }}" readonly class="bg-slate-100 text-slate-600 cursor-not-allowed">
                        @else
                            <select name="withdrawal_slip[unit]">
                                <option value="Liters" {{ strtolower($wsUnit) === 'liters' ? 'selected' : '' }}>Liters</option>
                                <option value="Gallons" {{ strtolower($wsUnit) === 'gallons' ? 'selected' : '' }}>Gallons</option>
                                <option value="LITERS" {{ strtoupper($wsUnit) === 'LITERS' && $wsUnit !== 'Liters' ? 'selected' : '' }}>LITERS</option>
                            </select>
                        @endif
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Asset / Vehicle <span class="text-red-500">*</span></label>
                    <div class="maint-field__box {{ $lockClass }}">
                        @if($isWsLocked)
                            <input type="hidden" name="vehicle_id" value="{{ old('vehicle_id', $record->vehicle_id ?? ($prefillVehicleId ?? '')) }}">
                        @endif
                        <select name="vehicle_id" id="fuel_summary_vehicle_id" required {{ $isWsLocked ? 'disabled' : '' }}>
                            <option value="">Select asset</option>
                            @foreach($managedVehicles as $v)
                                @php
                                    $vehicleMatchKeys = collect([
                                        $v->fuel_identifier,
                                        $v->plate_number,
                                        $v->engine_number,
                                        $v->serial_number,
                                        $v->body_number,
                                    ])->filter()->map(fn ($value) => strtolower(preg_replace('/[^a-z0-9]/i', '', (string) $value)))->filter(fn ($value) => strlen($value) > 2)->unique()->values();
                                @endphp
                                <option value="{{ $v->vehicle_id }}"
                                    data-match="{{ $vehicleMatchKeys->implode('|') }}"
                                    {{ old('vehicle_id', $record->vehicle_id ?? ($prefillVehicleId ?? '')) == $v->vehicle_id ? 'selected' : '' }}>
                                    {{ $v->vehicle_display_identifier }} ({{ $v->isMachinery() ? 'Machinery' : 'Vehicle' }}) {{ $v->status === 'unserviceable' ? ' [Archived]' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <p class="maint-field__hint">Matches Plate No. above.</p>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== Driver's Trip Ticket ==================== -->
    @php
        $ticketPrefill = $wsPrefill;
        if ($record->exists && $record->sourceSlip) {
            $sourceTicket = $record->sourceSlip;
            $ticketPrefill = array_merge($ticketPrefill, [
                'date' => $sourceTicket->date?->format('Y-m-d'),
                'driver_name' => $sourceTicket->driver_name,
                'plate_number' => $sourceTicket->plate_number,
                'passenger_name' => $sourceTicket->passenger_name,
                'destinations' => $sourceTicket->destinations,
                'purpose' => $sourceTicket->purpose,
            ], $sourceTicket->only(\App\Models\FuelWithdrawalSlip::DRIVER_SECTION_FIELDS));
        }
        $ticketValue = fn ($field, $sourceField = null) => old('trip_ticket.'.$field,
            $record->tripTicket?->$field ?? ($ticketPrefill[$sourceField ?? $field] ?? ''));
    @endphp
    <div class="maint-panel-card mb-6">
        <div class="maint-panel-card__header border-b border-gray-100 bg-gray-50/50 px-6 py-4">
            <h3 class="text-lg font-bold text-gray-900">Driver's Trip Ticket</h3>
        </div>
        <div class="p-6">
            <h4 class="text-sm font-bold text-slate-700 border-b pb-2 mb-4">A. To be filled by the administrative Official Authorizing Official Travel</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Date</label>
                    <div class="maint-field__box {{ $lockClass }}"><input type="date" value="{{ $ticketPrefill['date'] ?? $record->transaction_date?->format('Y-m-d') ?? now()->format('Y-m-d') }}" readonly></div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">1. Name of Driver of the Vehicle</label>
                    <div class="maint-field__box {{ $lockClass }}">
                        <input type="text" name="trip_ticket[driver_name]" value="{{ $ticketValue('driver_name') }}" {{ $lockAttr }}>
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">2. Government Car to be used, Plate No.</label>
                    <div class="maint-field__box {{ $lockClass }}">
                        <input type="text" name="trip_ticket[plate_number]" value="{{ $ticketValue('plate_number') }}" {{ $lockAttr }}>
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">3. Name of Authorized Passenger</label>
                    <div class="maint-field__box {{ $lockClass }}"><input type="text" name="trip_ticket[authorized_passenger]" value="{{ $ticketValue('authorized_passenger', 'passenger_name') }}" {{ $lockAttr }}></div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">4. Place/s to be Visited/Inspected</label>
                    <div class="maint-field__box {{ $lockClass }}"><textarea name="trip_ticket[places_visited]" rows="2" {{ $lockAttr }}>{{ $ticketValue('places_visited', 'destinations') }}</textarea></div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">5. Purpose</label>
                    <div class="maint-field__box {{ $lockClass }}"><textarea name="trip_ticket[purpose]" rows="2" {{ $lockAttr }}>{{ $ticketValue('purpose') }}</textarea></div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-2 mb-4">
                <h4 class="text-sm font-bold text-slate-700">B. To be Filled by the Driver <span class="font-normal text-slate-500">(optional)</span></h4>
                @if(auth()->user()->hasRole('fuel_staff'))
                    <label for="perform_driver_task" class="inline-flex items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-xs font-bold text-blue-900 cursor-pointer">
                        <input id="perform_driver_task" name="perform_driver_task" type="checkbox" value="1" class="h-4 w-4 accent-blue-700" onchange="syncFuelStaffPartB()" @checked(old('perform_driver_task'))>
                        Perform the Driver's task on their behalf?
                    </label>
                @endif
            </div>
            <fieldset id="fuelStaffPartBFields" class="m-0 min-w-0 border-0 p-0" @disabled(auth()->user()->hasRole('fuel_staff') && !old('perform_driver_task'))>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                @foreach([
                    ['time_departure_office', 'time_departure_office', '1. Time of departure from Office/Garage'],
                    ['issued_by_office', 'time_issued_office', '2. Issue by Office from stock'],
                    ['time_departure_from', 'time_departure_from', '3. Time of Departure from (per No. 4)'],
                    ['time_arrival_office', 'time_arrival_office', '4. Time of Arrival back to Office/Garage'],
                ] as [$field, $sourceField, $label])
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">{{ $label }}</label>
                        <div class="maint-field__box"><input type="time" name="trip_ticket[{{ $field }}]" value="{{ substr((string) $ticketValue($field, $sourceField), 0, 5) }}"></div>
                    </div>
                @endforeach
                <div class="maint-field mb-0">
                    <label class="maint-field__label">5. Approximate distance Travelled (to and from), km</label>
                    <div class="maint-field__box"><input type="number" name="trip_ticket[approx_distance_km]" value="{{ $ticketValue('approx_distance_km', 'approx_distance') }}" step="0.01" min="0"></div>
                </div>
            </div>

            <!-- Gasoline sub-section -->
            <div class="mt-4 mb-3">
                <h5 class="font-semibold text-gray-700 border-b border-dashed border-gray-300 pb-2 text-sm uppercase tracking-wider flex items-center gap-2">
                    <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="text-amber-500"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13l-1.4 7h12.8M7 13h10M9 21a1 1 0 100-2 1 1 0 000 2zm10 0a1 1 0 100-2 1 1 0 000 2z"/></svg>
                    6. Gasoline issued, purchased and consumed
                </h5>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Estimated balance in tank (L)</label>
                    <div class="maint-field__box">
                        <input type="number" id="gas_a" name="trip_ticket[gas_balance_a]" value="{{ $ticketValue('gas_balance_a') }}" step="0.01" min="0" oninput="calcGas()" placeholder="0.00">
                    </div>
                </div>

                <div class="maint-field mb-0">
                    <label class="maint-field__label">Issued by office from stock (L)</label>
                    <div class="maint-field__box">
                        <input type="number" id="gas_b" name="trip_ticket[gas_issued_b]" value="{{ old('trip_ticket.gas_issued_b', $record->tripTicket?->gas_issued_b ?? ($ticketPrefill['gas_issued_b'] ?? ($ticketPrefill['quantity'] ?? ''))) }}" step="0.01" min="0" oninput="calcGas()" placeholder="0.00">
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Add-Purchased during trip (L) <span class="text-gray-400 font-normal text-xs">(optional)</span></label>
                    <div class="maint-field__box">
                        <input type="number" id="gas_c" name="trip_ticket[gas_purchased_c]" value="{{ $ticketValue('gas_purchased_c') }}" step="0.01" min="0" oninput="calcGas()" placeholder="0.00">
                    </div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Total (L)</label>
                    <div class="maint-field__box">
                        <input type="number" id="gas_total_field" value="{{ old('trip_ticket.gas_purchased_c') !== null || $record->tripTicket ? number_format(($record->tripTicket?->gas_balance_a ?? 0) + ($record->tripTicket?->gas_issued_b ?? 0) + ($record->tripTicket?->gas_purchased_c ?? 0), 2, '.', '') : '' }}" step="0.01" class="bg-gray-50/80 font-semibold" readonly placeholder="Auto-calculated">
                    </div>
                    <p class="maint-field__hint">Balance + Issued + Add-Purchased</p>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Deduct: Used during the trip (to and from) (L)</label>
                    <div class="maint-field__box">
                        <input type="number" id="gas_d" name="trip_ticket[gas_used_d]" value="{{ $ticketValue('gas_used_d') }}" step="0.01" min="0" oninput="calcGas()" placeholder="0.00">
                    </div>
                    <div id="gas_warning" class="text-xs text-red-500 hidden mt-1 font-medium">⚠ Used exceeds total!</div>
                </div>
                <div class="maint-field mb-0">
                    <label class="maint-field__label">Balance in tank at the end of trip (L)</label>
                    <div class="maint-field__box">
                        <input type="number" id="gas_e" name="trip_ticket[gas_ending_e]" value="{{ $ticketValue('gas_ending_e') }}" step="0.01" min="0" placeholder="Auto-calculated; editable after verification">
                    </div>
                    <p class="maint-field__hint">Total − Used</p>
                </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                @foreach([
                    ['gear_oil', '7. Gear Oil Issued, liters'],
                    ['lube_oil', '8. Lubricants Oil Issued, liters'],
                    ['grease', '9. Grease Issued, liters'],
                    ['speedo_begin', '10. Speedometer at beginning, km'],
                    ['speedo_end', '10. Speedometer at end, km'],
                    ['speedo_distance', '10. Distance travelled (per 5 above), km'],
                ] as [$field, $label])
                    <div class="maint-field mb-0">
                        <label class="maint-field__label">{{ $label }}</label>
                        <div class="maint-field__box"><input type="number" name="trip_ticket[{{ $field }}]" value="{{ $ticketValue($field) }}" step="0.01" min="0"></div>
                    </div>
                @endforeach
                <div class="maint-field md:col-span-2 mb-0">
                    <label class="maint-field__label">11. Remarks</label>
                    <div class="maint-field__box"><textarea name="trip_ticket[remarks]" rows="2">{{ $ticketValue('remarks', 'trip_remarks') }}</textarea></div>
                </div>
            </div>
            </fieldset>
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

    <!-- Hidden fields for fuel record totals -->
    <input type="hidden" name="transaction_date" id="hidden_transaction_date" value="{{ old('transaction_date', $record->transaction_date?->format('Y-m-d') ?? ($wsPrefill['date'] ?? now()->format('Y-m-d'))) }}">
    <input type="hidden" name="record_year" id="hidden_record_year" value="{{ old('record_year', $record->record_year ?? now()->year) }}">
    <input type="hidden" name="record_month" id="hidden_record_month" value="{{ old('record_month', $record->record_month ?? now()->month) }}">
    <input type="hidden" name="liters" id="base_liters" value="{{ old('liters', $record->liters ?? ($wsPrefill['quantity'] ?? '')) }}">
    <input type="hidden" name="expense_amount" id="hidden_expense_amount" value="{{ old('expense_amount', $record->expense_amount ?? 0) }}">
    <input type="hidden" name="notes" id="hidden_notes" value="{{ old('notes', $record->notes) }}">

    <div class="mt-8 pt-4 border-t border-gray-200 flex justify-end items-center gap-3">
        <a href="{{ route('fuel.records.index') }}" class="px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all">
            Cancel
        </a>
        <button type="submit" class="px-5 py-2.5 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-lg shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-all min-w-[120px]">
            {{ $record->exists ? 'Save Changes' : 'Submit Final Record' }}
        </button>
    </div>
</form>

@if($record->exists && auth()->user()->hasAnyRole(['admin', 'fuel_staff']) && $record->isPending())
<div class="mt-4 pt-4 border-t border-gray-200 flex justify-end items-center gap-3">
    <p class="text-sm text-gray-500 mr-auto">Review the details above. You can save changes if needed, then approve or decline.</p>
    
    <button type="button" onclick="document.getElementById('declineModal').classList.remove('hidden')" class="px-5 py-2.5 text-sm font-medium text-red-700 bg-red-50 border border-red-200 rounded-lg shadow-sm hover:bg-red-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition-all">
        Decline Record
    </button>
    
    <form action="{{ route('fuel.records.approve', $record) }}" method="POST" class="inline">
        @csrf
        @method('PATCH')
        <button type="submit" class="px-5 py-2.5 text-sm font-medium text-white border border-transparent rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 transition-all flex items-center gap-2" style="background-color: #16a34a; border: none; color: white;" onmouseover="this.style.backgroundColor='#15803d'" onmouseout="this.style.backgroundColor='#16a34a'">
            <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            Approve Record
        </button>
    </form>
</div>

<!-- Decline Modal -->
<div id="declineModal" class="maint-modal hidden" style="z-index:9999;" role="dialog" aria-modal="true">
    <div class="maint-modal__backdrop" onclick="document.getElementById('declineModal').classList.add('hidden')"></div>
    <div class="maint-modal__panel" style="max-width:32rem;">
        <form action="{{ route('fuel.records.decline', $record) }}" method="POST">
            @csrf
            @method('PATCH')
            <div class="maint-modal__header">
                <h3 class="maint-modal__title text-red-600">Decline Fuel Record</h3>
            </div>
            <div class="maint-modal__body space-y-4">
                <p class="text-sm text-gray-600">Please provide feedback on why this record is being declined. The user will be able to see this and correct their submission.</p>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Feedback / Reason</label>
                    <textarea name="feedback" rows="3" required class="w-full rounded-md border-gray-300 shadow-sm focus:border-red-500 focus:ring-red-500" placeholder="e.g. Please verify the amount."></textarea>
                </div>
            </div>
            <div class="maint-modal__footer">
                <button type="button" onclick="document.getElementById('declineModal').classList.add('hidden')" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Cancel</button>
                <button type="submit" class="px-4 py-2 text-sm font-medium text-white border border-transparent rounded-lg" style="background-color: #dc2626; border: none; color: white;" onmouseover="this.style.backgroundColor='#b91c1c'" onmouseout="this.style.backgroundColor='#dc2626'">Confirm Decline</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
function syncFuelStaffPartB() {
    const fields = document.getElementById('fuelStaffPartBFields');
    if (!fields) return;

    const performDriverTask = document.getElementById('perform_driver_task');
    fields.disabled = performDriverTask ? !performDriverTask.checked : false;
}

function calcGas(preserveSavedEnd = false) {
    let a = parseFloat(document.getElementById('gas_a')?.value) || 0;
    let b = parseFloat(document.getElementById('gas_b')?.value) || 0;
    let cEl = document.getElementById('gas_c');
    let c = (cEl && cEl.value !== '') ? (parseFloat(cEl.value) || 0) : 0;
    let d = parseFloat(document.getElementById('gas_d')?.value) || 0;
    let total = a + b + c;
    let totalField = document.getElementById('gas_total_field');
    if (totalField) totalField.value = total.toFixed(2);
    let end = total - d;
    let eField = document.getElementById('gas_e');
    if (eField && (!preserveSavedEnd || eField.value === '')) eField.value = end.toFixed(2);
    let warning = document.getElementById('gas_warning');
    if (warning) {
        if (d > 0 && end < 0) {
            warning.classList.remove('hidden');
        } else {
            warning.classList.add('hidden');
        }
    }
}

function checkLiters() {
    let base = parseFloat(document.getElementById('base_liters').value) || 0;
    let ws = parseFloat(document.getElementById('ws_quantity').value) || 0;
    let warning = document.getElementById('ws_warning');
    if (warning) {
        if (ws > 0 && base !== ws) {
            warning.classList.remove('hidden');
        } else {
            warning.classList.add('hidden');
        }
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
    let target = document.getElementById('ws_quantity_words');
    if (!target) return;
    if (words) {
        words = words.charAt(0).toUpperCase() + words.slice(1);
        if (decPart > 0) {
            words += ' and ' + decPart + '/100';
        }
        target.innerText = words + ' Liters';
    } else {
        target.innerText = '';
    }
}

function normalizePlate(value) {
    return (value || '').toLowerCase().replace(/[^a-z0-9]/g, '');
}

function syncAssetFromPlate() {
    const wsPlate = document.querySelector('input[name="withdrawal_slip[plate_number]"]');
    const ttPlate = document.querySelector('input[name="trip_ticket[plate_number]"]');
    const assetSelect = document.querySelector('select[name="vehicle_id"]');
    if (!assetSelect) return;

    const plate = normalizePlate(wsPlate?.value || ttPlate?.value);
    if (plate.length <= 2) return;

    for (const option of assetSelect.options) {
        if (!option.value) continue;

        const matchKeys = (option.dataset.match || '').split('|').filter(Boolean);
        const matched = matchKeys.some(function (key) {
            return key === plate || key.includes(plate) || plate.includes(key);
        });

        if (matched) {
            assetSelect.value = option.value;
            return;
        }
    }
}

document.addEventListener('DOMContentLoaded', function () {
    syncFuelStaffPartB();
    calcGas(true);
    checkLiters();
    updateWords();
    syncAssetFromPlate();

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
});

// Auto-sync form fields across sections
document.addEventListener('input', function(e) {
    if (e.target.name === 'withdrawal_slip[plate_number]') {
        const ttPlate = document.querySelector('input[name="trip_ticket[plate_number]"]');
        if (ttPlate) ttPlate.value = e.target.value;
    }
    if (e.target.name === 'trip_ticket[plate_number]') {
        const wsPlate = document.querySelector('input[name="withdrawal_slip[plate_number]"]');
        if (wsPlate) wsPlate.value = e.target.value;
    }
    if (e.target.name === 'withdrawal_slip[plate_number]' || e.target.name === 'trip_ticket[plate_number]') {
        syncAssetFromPlate();
    }

    if (e.target.name === 'withdrawal_slip[driver_name]') {
        const ttDriver = document.querySelector('input[name="trip_ticket[driver_name]"]');
        if (ttDriver) ttDriver.value = e.target.value;
    }
    if (e.target.name === 'trip_ticket[driver_name]') {
        const wsDriver = document.querySelector('input[name="withdrawal_slip[driver_name]"]');
        if (wsDriver) wsDriver.value = e.target.value;
    }
    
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

    if (e.target.name === 'withdrawal_slip[quantity]') {
        const gasB = document.getElementById('gas_b');
        if (gasB) {
            gasB.value = e.target.value;
            calcGas();
        }

        const recLiters = document.querySelector('input[name="receipt[liters]"]');
        if (recLiters) recLiters.value = e.target.value;

        const baseLiters = document.getElementById('base_liters');
        if (baseLiters) {
            baseLiters.value = e.target.value;
            if (typeof checkLiters === 'function') checkLiters();
        }
    }

    if (e.target.name === 'receipt[amount]') {
        const expAmount = document.querySelector('input[name="expense_amount"]');
        if (expAmount) {
            expAmount.value = e.target.value;
        }
    }
});
</script>
@endsection
