@extends('layouts.app')
@section('title', 'Create Fuel Record')

@section('content')
<div class="im-page-header mb-6 flex flex-col md:flex-row md:items-center justify-between">
    <div class="im-page-header__intro mb-4 md:mb-0">
        <h2 class="text-2xl font-bold text-gray-900">Record New Fuel Transaction</h2>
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

    <!-- ==================== Fuel Summary ==================== -->
    <div class="maint-panel-card p-6 mb-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Fuel Summary</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="maint-field mb-0">
                <label class="maint-field__label text-blue-900">Asset *</label>
                <select name="vehicle_id" class="im-filter-select w-full border-blue-200" required>
                    <option value="">Select asset</option>
                    @foreach($managedVehicles as $v)
                        <option value="{{ $v->vehicle_id }}" {{ old('vehicle_id', $record->vehicle_id) == $v->vehicle_id ? 'selected' : '' }}>
                            {{ $v->fuel_identifier }} ({{ $v->isMachinery() ? 'Machinery' : 'Vehicle' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="maint-field mb-0">
                <label class="maint-field__label text-blue-900">Transaction Date *</label>
                <input type="date" name="transaction_date" value="{{ old('transaction_date', $record->transaction_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" class="im-filter-select w-full border-blue-200" required>
            </div>
            <div class="maint-field mb-0">
                <label class="maint-field__label text-blue-900">Reporting Year *</label>
                <input type="number" name="record_year" value="{{ old('record_year', $record->record_year ?? now()->year) }}" class="im-filter-select w-full border-blue-200" min="2000" max="2100" required>
            </div>
            <div class="maint-field mb-0">
                <label class="maint-field__label text-blue-900">Reporting Month *</label>
                <select name="record_month" class="im-filter-select w-full border-blue-200" required>
                    @for($m = 1; $m <= 12; $m++)
                        <option value="{{ $m }}" {{ old('record_month', $record->record_month ?? now()->month) == $m ? 'selected' : '' }}>{{ date('F', mktime(0,0,0,$m,1)) }}</option>
                    @endfor
                </select>
            </div>
            <div class="maint-field mb-0">
                <label class="maint-field__label text-blue-900">Fuel Quantity (Liters) *</label>
                <input type="number" id="base_liters" name="liters" value="{{ old('liters', $record->liters) }}" step="0.01" min="0.01" class="im-filter-select w-full border-blue-200" required oninput="checkLiters()">
            </div>
            <div class="maint-field mb-0">
                <label class="maint-field__label text-blue-900">Fuel Amount (₱) *</label>
                <input type="number" name="expense_amount" value="{{ old('expense_amount', $record->expense_amount) }}" step="0.01" min="0" class="im-filter-select w-full border-blue-200" required>
            </div>
            <div class="maint-field md:col-span-2">
                <label class="maint-field__label">Remarks</label>
                <textarea name="notes" rows="2" class="im-filter-select w-full">{{ old('notes', $record->notes) }}</textarea>
            </div>
        </div>
    </div>

    <!-- ==================== Driver's Trip Ticket ==================== -->
    <div class="maint-panel-card p-6 mb-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Driver's Trip Ticket</h3>
        <!-- Section A -->
        <div class="space-y-4 mb-6">
            <h4 class="font-semibold text-gray-700 border-b pb-1">Section A (Official Travel Authorization)</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="maint-field">
                    <label class="maint-field__label">Name of Driver *</label>
                    <input type="text" name="trip_ticket[driver_name]" value="{{ old('trip_ticket.driver_name', $record->tripTicket?->driver_name) }}" class="im-filter-select w-full" required>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Government Car *</label>
                    <input type="text" name="trip_ticket[government_car]" value="{{ old('trip_ticket.government_car', $record->tripTicket?->government_car) }}" class="im-filter-select w-full" required>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Plate / Body / Engine Number *</label>
                    <input type="text" name="trip_ticket[plate_number]" value="{{ old('trip_ticket.plate_number', $record->tripTicket?->plate_number) }}" class="im-filter-select w-full" required>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Authorized Passenger *</label>
                    <input type="text" name="trip_ticket[authorized_passenger]" value="{{ old('trip_ticket.authorized_passenger', $record->tripTicket?->authorized_passenger) }}" class="im-filter-select w-full" required>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Place(s) to be Visited / Inspected *</label>
                    <input type="text" name="trip_ticket[places_visited]" value="{{ old('trip_ticket.places_visited', $record->tripTicket?->places_visited) }}" class="im-filter-select w-full" required>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Purpose *</label>
                    <input type="text" name="trip_ticket[purpose]" value="{{ old('trip_ticket.purpose', $record->tripTicket?->purpose) }}" class="im-filter-select w-full" required>
                </div>
            </div>
        </div>
        <!-- Section B -->
        <div class="space-y-4">
            <h4 class="font-semibold text-gray-700 border-b pb-1">Section B (Driver’s Trip Details)</h4>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="maint-field">
                    <label class="maint-field__label">Time of Departure from Office / Garage *</label>
                    <input type="time" name="trip_ticket[time_departure_office]" value="{{ old('trip_ticket.time_departure_office', $record->tripTicket?->time_departure_office) }}" class="im-filter-select w-full" required>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Issued by Office from Stock *</label>
                    <input type="text" name="trip_ticket[issued_by_office]" value="{{ old('trip_ticket.issued_by_office', $record->tripTicket?->issued_by_office) }}" class="im-filter-select w-full" required>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Time of Departure From *</label>
                    <input type="time" name="trip_ticket[time_departure_from]" value="{{ old('trip_ticket.time_departure_from', $record->tripTicket?->time_departure_from) }}" class="im-filter-select w-full" required>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Time of Arrival Back to Office / Garage *</label>
                    <input type="time" name="trip_ticket[time_arrival_office]" value="{{ old('trip_ticket.time_arrival_office', $record->tripTicket?->time_arrival_office) }}" class="im-filter-select w-full" required>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Approximate Distance Travelled (km) *</label>
                    <input type="number" id="tt_approx_dist" name="trip_ticket[approx_distance]" value="{{ old('trip_ticket.approx_distance', $record->tripTicket?->approx_distance) }}" step="0.01" class="im-filter-select w-full" required oninput="calcSpeedo()">
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Gasoline Issued (L)</label>
                    <input type="number" id="gas_a" name="trip_ticket[gas_balance_a]" value="{{ old('trip_ticket.gas_balance_a', $record->tripTicket?->gas_balance_a) }}" step="0.01" class="im-filter-select w-full" oninput="calcGas()">
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Gasoline Purchased (L)</label>
                    <input type="number" id="gas_b" name="trip_ticket[gas_issued_b]" value="{{ old('trip_ticket.gas_issued_b', $record->tripTicket?->gas_issued_b) }}" step="0.01" class="im-filter-select w-full" oninput="calcGas()">
                </div>
                <div class="maint-field">
                    <label class="maint-field__label text-red-600">Gasoline Consumed (L)</label>
                    <input type="number" id="gas_d" name="trip_ticket[gas_used_d]" value="{{ old('trip_ticket.gas_used_d', $record->tripTicket?->gas_used_d) }}" step="0.01" class="im-filter-select w-full border-red-300" oninput="calcGas()">
                    <div id="gas_warning" class="text-xs text-red-500 hidden mt-1">Neg balance!</div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Gear Oil Issued (L)</label>
                    <input type="number" name="trip_ticket[gear_oil]" value="{{ old('trip_ticket.gear_oil', $record->tripTicket?->gear_oil) }}" step="0.01" class="im-filter-select w-full">
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Lubricating Oil Issued (L)</label>
                    <input type="number" name="trip_ticket[lube_oil]" value="{{ old('trip_ticket.lube_oil', $record->tripTicket?->lube_oil) }}" step="0.01" class="im-filter-select w-full">
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Grease Issued (L)</label>
                    <input type="number" name="trip_ticket[grease]" value="{{ old('trip_ticket.grease', $record->tripTicket?->grease) }}" step="0.01" class="im-filter-select w-full">
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Speedometer Begin (km)</label>
                    <input type="number" id="speed_begin" name="trip_ticket[speedo_begin]" value="{{ old('trip_ticket.speedo_begin', $record->tripTicket?->speedo_begin) }}" step="0.01" class="im-filter-select w-full" oninput="calcSpeedo()">
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Speedometer End (km)</label>
                    <input type="number" id="speed_end" name="trip_ticket[speedo_end]" value="{{ old('trip_ticket.speedo_end', $record->tripTicket?->speedo_end) }}" step="0.01" class="im-filter-select w-full" oninput="calcSpeedo()">
                </div>
                <div class="maint-field col-span-2">
                    <label class="maint-field__label">Calculated Distance (km)</label>
                    <input type="number" id="speed_dist" name="trip_ticket[speedo_distance]" value="{{ old('trip_ticket.speedo_distance', $record->tripTicket?->speedo_distance) }}" step="0.01" class="im-filter-select w-full bg-gray-50" readonly>
                    <div id="speed_warning" class="text-xs text-red-500 hidden mt-1">Warning: Differs from Approx Distance</div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Remarks</label>
                    <input type="text" name="trip_ticket[remarks]" value="{{ old('trip_ticket.remarks', $record->tripTicket?->remarks) }}" class="im-filter-select w-full">
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== Supporting Documents ==================== -->
    <div class="maint-panel-card p-6 mb-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Supporting Documents</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="maint-field">
                <label class="maint-field__label">Driver’s Trip Ticket Upload *</label>
                <input type="file" name="trip_ticket_file" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" accept=".jpg,.jpeg,.png,.pdf,.webp" {{ $record->exists ? '' : 'required' }}>
                @if($record->exists && $record->documents->where('document_type', 'trip_ticket')->count())
                    <div class="text-xs text-green-600 mt-1">✓ Trip Ticket already uploaded. Choose a file to replace it.</div>
                @endif
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Withdrawal Slip Upload *</label>
                <input type="file" name="withdrawal_slip_file" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" accept=".jpg,.jpeg,.png,.pdf,.webp" {{ $record->exists ? '' : 'required' }}>
                @if($record->exists && $record->documents->where('document_type', 'withdrawal_slip')->count())
                    <div class="text-xs text-green-600 mt-1">✓ Withdrawal Slip already uploaded. Choose a file to replace it.</div>
                @endif
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Receipt Upload *</label>
                <input type="file" name="receipt_file" class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-medium file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100" accept=".jpg,.jpeg,.png,.pdf,.webp" {{ $record->exists ? '' : 'required' }}>
                @if($record->exists && $record->documents->where('document_type', 'receipt')->count())
                    <div class="text-xs text-green-600 mt-1">✓ Receipt already uploaded. Choose a file to replace it.</div>
                @endif
            </div>
        </div>
    </div>

    <div class="mt-8 pt-4 border-t border-gray-200 flex justify-end space-x-3">
    <a href="{{ route('fuel.records.index') }}" class="maint-btn-cancel inline-flex items-center justify-center whitespace-nowrap bg-red-600 hover:bg-red-700 text-white w-auto">Cancel</a>
    <button type="submit" class="maint-btn-submit inline-flex items-center justify-center whitespace-nowrap w-auto">{{ $record->exists ? 'Save Changes' : 'Submit Final Record' }}</button>
</div>
</form>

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
</script>
@endsection
