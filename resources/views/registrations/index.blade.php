@extends('layouts.app')
@section('title', 'Registrations')

@section('content')
@if(session('success'))
    <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
@endif
<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">LTO Registrations</h2>
        <p class="text-sm text-gray-500 mt-1">Manage and track official vehicle registrations (non-floaters only).</p>
    </div>
    <form method="GET" action="{{ route('registrations.index') }}" class="flex w-full md:w-auto gap-2">
        <div class="relative w-full sm:w-64">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search plate or ID..." class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm pl-10 px-3 py-2 border">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
        </div>
        <select name="sort" onchange="this.form.submit()" class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border bg-white">
            <option value="plate_number" {{ ($sort ?? '') == 'plate_number' ? 'selected' : '' }}>Sort by Plate</option>
            <option value="expiry_date" {{ ($sort ?? '') == 'expiry_date' ? 'selected' : '' }}>Sort by Expiry Date</option>
            <option value="or_number" {{ ($sort ?? '') == 'or_number' ? 'selected' : '' }}>Sort by OR Number</option>
            <option value="cr_number" {{ ($sort ?? '') == 'cr_number' ? 'selected' : '' }}>Sort by CR Number</option>
        </select>
        <button type="submit" class="maint-search-btn px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white">Search</button>
        @if($search ?? false)
            <a href="{{ route('registrations.index') }}" class="px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">Clear</a>
        @endif
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-1">
        <div class="maint-form-card" id="record-registration-form">
            <div class="maint-form-card__header">
                <div class="maint-form-card__icon" aria-hidden="true">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div>
                    <h3>Record New Registration</h3>
                    <p>Register OR/CR details and upload LTO documents.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('registrations.store') }}" enctype="multipart/form-data" class="maint-record-form">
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
                                <option value="{{ $vehicle->vehicle_id }}">{{ $vehicle->plate_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="maint-field__hint">Type above to filter the list.</p>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                        OR Number
                    </label>
                    <div class="maint-field__box">
                        <input type="text" name="or_number" placeholder="Official Receipt No." required>
                    </div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        CR Number
                    </label>
                    <div class="maint-field__box">
                        <input type="text" name="cr_number" placeholder="Certificate of Registration No." required>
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
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Amount (PHP)
                    </label>
                    <div class="maint-field__box">
                        <input type="number" step="0.01" name="amount" placeholder="0.00" required>
                    </div>
                </div>

                <div class="maint-form-section">
                    <p class="maint-form-section__title">Upload Registration Documents</p>
                    <p class="maint-form-section__hint">Optional. Max 5MB each. Replaces the previous file of the same type.</p>
                    <div class="maint-field mb-3">
                        <label class="maint-field__label text-xs">OR Document</label>
                        <div class="maint-file-zone">
                            <input type="file" name="or_document" accept="image/*,.pdf">
                        </div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label text-xs">CR Document</label>
                        <div class="maint-file-zone">
                            <input type="file" name="cr_document" accept="image/*,.pdf">
                        </div>
                    </div>
                </div>

                <button type="submit" class="maint-btn-submit">Save Registration</button>
            </form>
        </div>
    </div>

    <div class="lg:col-span-2">
        <div class="maint-table-card">
            <div class="maint-table-card__header">
                <h3>Fleet Registrations</h3>
                <span class="maint-badge maint-badge--info">{{ $vehicles->count() }} vehicles</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle Plate</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Documents (OR/CR)</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Validity</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Amount</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($vehicles as $vehicle)
                            @php
                                $row = $vehicle->latestRegistration;
                                $regDocs = $vehicle->documents->whereIn('document_type', ['or_document', 'cr_document']);
                            @endphp
                            <tr class="hover:bg-gray-50/80 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-bold text-gray-900">{{ $vehicle->plate_number }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    @if($row)
                                        <div class="text-sm text-gray-900"><span class="font-semibold text-gray-500">OR:</span> {{ $row->or_number }}</div>
                                        <div class="text-xs text-gray-900 mt-1"><span class="font-semibold text-gray-500">CR:</span> {{ $row->cr_number }}</div>
                                    @else
                                        <span class="text-sm text-gray-400">Not recorded</span>
                                    @endif
                                    @if ($regDocs->isNotEmpty())
                                        <div class="maint-row-actions justify-start mt-2">
                                            @foreach ($regDocs as $doc)
                                                <a href="{{ $doc->file_url }}" target="_blank" rel="noopener" class="maint-icon-btn maint-icon-btn--doc" title="View {{ $doc->label }}" aria-label="View {{ $doc->label }}">@include('partials.action-icons', ['name' => 'doc'])</a>
                                            @endforeach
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
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                    @if($row)
                                        ₱{{ number_format($row->amount, 2) }}
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="maint-row-actions">
                                        @if($row)
                                            <a href="{{ route('registrations.edit', $row) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit registration" aria-label="Edit {{ $vehicle->plate_number }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                        @else
                                            <button type="button" class="maint-icon-btn maint-icon-btn--add" title="Add registration" aria-label="Add registration for {{ $vehicle->plate_number }}" onclick="focusRecordForm({{ $vehicle->vehicle_id }})">@include('partials.action-icons', ['name' => 'add'])</button>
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
        const form = document.getElementById('record-registration-form');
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
