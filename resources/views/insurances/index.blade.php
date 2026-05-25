@extends('layouts.app')
@section('title', 'Insurances')

@section('content')
@if(session('success'))
    <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
@endif
<div class="mb-6">
    <div class="mb-4">
        <h2 class="text-2xl font-bold text-gray-900">Vehicle Insurances</h2>
        <p class="text-sm text-gray-500 mt-1">Manage and track insurance policies across the fleet.</p>
    </div>
    <form method="GET" action="{{ route('insurances.index') }}" class="flex flex-col gap-3">
        <div class="relative">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search plate or ID..." class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm pl-10 px-3 py-2 border">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
        </div>
        <select name="sort" onchange="this.form.submit()" class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border bg-white">
            <option value="plate_number" {{ ($sort ?? '') == 'plate_number' ? 'selected' : '' }}>Sort by Plate</option>
            <option value="expiry_date" {{ ($sort ?? '') == 'expiry_date' ? 'selected' : '' }}>Sort by Expiry Date</option>
            <option value="provider" {{ ($sort ?? '') == 'provider' ? 'selected' : '' }}>Sort by Provider</option>
            <option value="policy_number" {{ ($sort ?? '') == 'policy_number' ? 'selected' : '' }}>Sort by Policy Number</option>
        </select>
        <div class="flex gap-3">
            @if($search ?? false)
                <a href="{{ route('insurances.index') }}" class="flex-1 inline-flex items-center justify-center px-3 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">Clear</a>
            @endif
            <button type="submit" class="flex-1 maint-search-btn inline-flex items-center justify-center px-3 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white">Search</button>
        </div>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-1">
        <div class="maint-form-card" id="record-insurance-form">
            <div class="maint-form-card__header">
                <div class="maint-form-card__icon" aria-hidden="true">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <div>
                    <h3>Record New Insurance</h3>
                    <p>Add policy details and upload insurance documents.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('insurances.store') }}" enctype="multipart/form-data" class="maint-record-form">
                @csrf

                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
                        Vehicle
                    </label>
                    <div class="maint-field__box maint-field__box--vehicle">
                        <input type="text" id="vehicleSearch" onkeyup="filterVehicles()" placeholder="Search plate...">
                        <select name="vehicle_id" id="vehicleSelect" required size="5">
                            @foreach($vehicles as $vehicle)
                                <option value="{{ $vehicle->vehicle_id }}">{{ $vehicle->plate_number }} ({{ $vehicle->vehicle_type }})</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="maint-field__hint">Type above to filter the list.</p>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">Provider</label>
                    <div class="maint-field__box">
                        <input type="text" name="provider" placeholder="Insurance Company" required>
                    </div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">Policy Number</label>
                    <div class="maint-field__box">
                        <input type="text" name="policy_number" placeholder="123-456-789" required>
                    </div>
                </div>

                <div class="maint-field-row-2">
                    <div class="maint-field">
                        <label class="maint-field__label">Issue Date</label>
                        <div class="maint-field__box">
                            <input type="date" name="issue_date" required>
                        </div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Expiry Date</label>
                        <div class="maint-field__box">
                            <input type="date" name="expiry_date" required>
                        </div>
                    </div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">Amount (PHP)</label>
                    <div class="maint-field__box">
                        <input type="number" step="0.01" name="amount" placeholder="0.00" required>
                    </div>
                </div>

                <div class="maint-form-section">
                    <p class="maint-form-section__title">Upload Insurance Document</p>
                    <p class="maint-form-section__hint">Optional. Max 5MB. Replaces the previous file for this vehicle.</p>
                    <div class="maint-file-zone">
                        <input type="file" name="insurance_document" accept="image/*,.pdf">
                    </div>
                </div>

                <button type="submit" class="maint-btn-submit">Save Insurance</button>
            </form>
        </div>
    </div>

    <div class="lg:col-span-2">
        <div class="maint-table-card">
            <div class="maint-table-card__header">
                <h3>Fleet Insurance</h3>
                <span class="maint-badge maint-badge--info">{{ $vehicles->count() }} vehicles</span>
            </div>
            <div class="overflow-x-auto w-full">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Policy Details</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Validity</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Amount</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($vehicles as $vehicle)
                            @php
                                $row = $vehicle->latestInsurance;
                                $insuranceDoc = $vehicle->documents->firstWhere('document_type', 'insurance_document');
                            @endphp
                            <tr class="hover:bg-gray-50/80 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">{{ $vehicle->plate_number }}</div>
                                    <div class="text-xs text-gray-500">{{ str_replace('_', ' ', $vehicle->vehicle_type) }}</div>
                                    @unless($row)
                                        <span class="maint-badge maint-badge--info mt-1">No insurance</span>
                                    @endunless
                                </td>
                                <td class="px-6 py-4">
                                    @if($row)
                                        <div class="text-sm text-gray-900 font-semibold">{{ $row->provider }}</div>
                                        <div class="text-xs text-gray-500">Policy: {{ $row->policy_number }}</div>
                                    @else
                                        <span class="text-sm text-gray-400">Not recorded</span>
                                    @endif
                                    @if ($insuranceDoc)
                                        <div class="maint-row-actions justify-start mt-2">
                                            <a href="{{ $insuranceDoc->file_url }}" target="_blank" rel="noopener" class="maint-icon-btn maint-icon-btn--doc" title="View insurance document" aria-label="View document">@include('partials.action-icons', ['name' => 'doc'])</a>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($row)
                                        <div class="text-sm text-gray-900">Issued: {{ \Carbon\Carbon::parse($row->issue_date)->format('M d, Y') }}</div>
                                        @php $days = \Carbon\Carbon::parse($row->expiry_date)->diffInDays(now(), false); @endphp
                                        <div class="text-xs mt-1">
                                            @if($days > 0)
                                                <span class="maint-badge maint-badge--danger">Expired {{ \Carbon\Carbon::parse($row->expiry_date)->format('M d, Y') }}</span>
                                            @elseif($days > -30)
                                                <span class="maint-badge maint-badge--repair">Expires {{ \Carbon\Carbon::parse($row->expiry_date)->format('M d, Y') }}</span>
                                            @else
                                                <span class="text-gray-500">Expires: {{ \Carbon\Carbon::parse($row->expiry_date)->format('M d, Y') }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-sm text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    @if($row)
                                        ₱{{ number_format($row->amount, 2) }}
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="maint-row-actions">
                                        @if($row)
                                            <a href="{{ route('insurances.edit', $row) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit insurance" aria-label="Edit {{ $vehicle->plate_number }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                        @else
                                            <button type="button" class="maint-icon-btn maint-icon-btn--add" title="Add insurance" aria-label="Add insurance for {{ $vehicle->plate_number }}" onclick="focusRecordForm({{ $vehicle->vehicle_id }})">@include('partials.action-icons', ['name' => 'add'])</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        @if($vehicles->isEmpty())
                            <tr><td colspan="5" class="px-6 py-10 text-center text-gray-500 text-sm">No vehicles found.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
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

    function focusRecordForm(vehicleId) {
        const form = document.getElementById('record-insurance-form');
        const select = document.getElementById('vehicleSelect');
        if (select) {
            select.value = String(vehicleId);
        }
        form?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        select?.focus();
    }

    // Auto-clear the form after a successful save
    @if(session('success'))
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('.maint-record-form');
        if (form) { form.reset(); }
    });
    @endif
</script>
@endsection
