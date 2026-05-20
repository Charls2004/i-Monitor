@extends('layouts.app')
@section('title', 'Maintenance')

@section('page_css')
<link rel="stylesheet" href="{{ asset('css/maintenance.css') }}">
@endsection

@section('content')
@if(session('error'))
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Vehicle Maintenance</h2>
        <p class="text-sm text-gray-500 mt-1">Record and monitor service requests, inspections, and repairs.</p>
    </div>
    <form method="GET" action="{{ route('maintenance.index') }}" class="flex w-full md:w-auto">
        <div class="relative w-full sm:w-64">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search plate or ID..." class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm pl-10 px-3 py-2 border">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
        </div>
        <button type="submit" class="maint-search-btn ml-2 px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white">Search</button>
        @if($search ?? false)
            <a href="{{ route('maintenance.index') }}" class="ml-2 px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">Clear</a>
        @endif
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-1">
        <div class="maint-form-card">
            <div class="maint-form-card__header">
                <div class="maint-form-card__icon" aria-hidden="true">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                </div>
                <div>
                    <h3>Record Activity</h3>
                    <p>Submit a new maintenance or repair request for a vehicle.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('maintenance.store') }}" enctype="multipart/form-data" class="maint-record-form">
                @csrf

                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
                        Vehicle
                    </label>
                    <div class="maint-field__box maint-field__box--vehicle">
                        <input type="text" id="vehicleSearch" onkeyup="filterVehicles()" placeholder="Search plate number…">
                        <select name="vehicle_id" id="vehicleSelect" required size="5">
                            @foreach($vehicles as $vehicle)
                                <option value="{{ $vehicle->id }}">{{ $vehicle->plate_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="maint-field__hint">Type above to filter the list.</p>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Service Date
                    </label>
                    <div class="maint-field__box">
                        <input type="date" name="maintenance_date" value="{{ old('maintenance_date', now()->toDateString()) }}" required>
                    </div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Description
                    </label>
                    <div class="maint-field__box">
                        <textarea name="description" rows="3" required placeholder="Describe the repair or service needed…">{{ old('description') }}</textarea>
                    </div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                        Request Form
                    </label>
                    <div class="maint-file-zone">
                        <input type="file" name="document" accept=".jpg,.jpeg,.png,.pdf">
                    </div>
                </div>

                <button type="submit" class="maint-btn-submit">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    Submit Maintenance Request
                </button>
            </form>
        </div>
    </div>

    <div class="lg:col-span-2">
        <div class="maint-table-card">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Details</th>
                            <th scope="col" class="px-6 py-3 text-center text-xs font-medium uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($maintenances as $row)
                            <tr class="hover:bg-gray-50/80 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-semibold text-gray-900">{{ $row->vehicle->plate_number }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900 line-clamp-2" title="{{ $row->description }}">{{ Str::limit($row->description, 60) }}</div>
                                    @if($row->is_paid)
                                        <div class="text-xs font-medium text-emerald-700 mt-0.5">₱{{ number_format($row->total_cost, 2) }}</div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-center">
                                    @if($row->is_paid)
                                        <span class="maint-badge maint-badge--paid">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            Paid
                                        </span>
                                    @else
                                        <span class="maint-badge maint-badge--repair">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                            For Repair
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    @unless($row->is_paid)
                                        <button type="button"
                                                class="maint-btn-paid"
                                                onclick="openPaidModal({{ $row->id }}, @js($row->vehicle->plate_number))">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                            Mark Paid
                                        </button>
                                    @else
                                        <a href="{{ route('maintenance.export', $row) }}" class="maint-btn-excel">
                                            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            Excel
                                        </a>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                        @if($maintenances->isEmpty())
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-gray-500 text-sm">
                                    No maintenance records found.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div id="paidModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-labelledby="paidModalTitle">
    <div class="maint-modal__backdrop" onclick="closePaidModal()"></div>
    <div class="maint-modal__panel">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div>
                    <h3 id="paidModalTitle" class="maint-modal__title">Record Payment</h3>
                    <p class="maint-modal__subtitle">Upload receipt, total cost, and parts used for this repair.</p>
                    <span class="maint-modal__plate">
                        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
                        <span id="paidModalPlate"></span>
                    </span>
                </div>
                <button type="button" class="maint-modal__close" onclick="closePaidModal()" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <form id="paidForm" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="maint-modal__body">
                <div class="maint-modal__section">
                    <h4 class="maint-modal__section-title">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Total Cost
                    </h4>
                    <input type="number" step="0.01" min="0" name="total_cost" required placeholder="0.00" class="maint-modal__input">
                </div>

                <div class="maint-modal__section">
                    <div class="maint-modal__parts-head">
                        <h4 class="maint-modal__section-title">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                            Parts Replaced
                        </h4>
                        <button type="button" id="addPartBtn" class="maint-btn-add-part">+ Add part</button>
                    </div>
                    <div id="partsList"></div>
                </div>

                <div class="maint-modal__section">
                    <h4 class="maint-modal__section-title">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Receipt
                    </h4>
                    <div class="maint-receipt-zone">
                        <input type="file" name="receipt" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                </div>
            </div>

            <div class="maint-modal__footer">
                <button type="button" onclick="closePaidModal()" class="maint-btn-cancel">Cancel</button>
                <button type="submit" class="maint-btn-confirm">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Confirm Payment
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const markPaidUrlTemplate = @json(url('/maintenance/__ID__/mark-paid'));
    let partIndex = 0;

    function filterVehicles() {
        const input = document.getElementById('vehicleSearch');
        const filter = input.value.toUpperCase();
        const select = document.getElementById('vehicleSelect');
        const options = select.getElementsByTagName('option');

        for (let i = 0; i < options.length; i++) {
            const txtValue = options[i].textContent || options[i].innerText;
            options[i].style.display = txtValue.toUpperCase().indexOf(filter) > -1 ? '' : 'none';
        }
    }

    function partRowHtml(index) {
        return `
            <div class="maint-part-row" data-index="${index}">
                <div>
                    <label>Part</label>
                    <input type="text" name="parts[${index}][part_name]" required placeholder="e.g. Oil filter">
                </div>
                <div>
                    <label>Qty</label>
                    <input type="number" name="parts[${index}][quantity]" min="1" value="1">
                </div>
                <div>
                    <label>Cost</label>
                    <input type="number" step="0.01" min="0" name="parts[${index}][cost]" placeholder="0">
                </div>
                <button type="button" class="remove-part" title="Remove row">×</button>
            </div>
        `;
    }

    function addPartRow() {
        document.getElementById('partsList').insertAdjacentHTML('beforeend', partRowHtml(partIndex));
        partIndex++;
        bindRemovePartButtons();
    }

    function bindRemovePartButtons() {
        document.querySelectorAll('.remove-part').forEach(btn => {
            btn.onclick = function () {
                if (document.querySelectorAll('#partsList .maint-part-row').length <= 1) return;
                this.closest('.maint-part-row').remove();
            };
        });
    }

    function resetPartsList() {
        partIndex = 0;
        document.getElementById('partsList').innerHTML = '';
        addPartRow();
    }

    function openPaidModal(id, plate) {
        document.getElementById('paidForm').action = markPaidUrlTemplate.replace('__ID__', id);
        document.getElementById('paidModalPlate').textContent = plate;
        resetPartsList();
        document.getElementById('paidModal').classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closePaidModal() {
        document.getElementById('paidModal').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    document.getElementById('addPartBtn').addEventListener('click', addPartRow);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closePaidModal();
    });
</script>
@endsection
