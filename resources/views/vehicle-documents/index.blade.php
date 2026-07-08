@extends('layouts.app')
@section('title', 'Vehicle Documents')

@section('content')
@if(session('success'))
    <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
@endif
<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">Vehicle Documents</h2>
        <p class="text-sm text-gray-500">Manage and track LTO registrations and insurance policies in one place.</p>
    </div>
    @include('partials.list-filter-open', [
        'action' => route('vehicle-documents.index', ['type' => $type]),
        'search' => $search ?? '',
        'searchPlaceholder' => 'Search plate, OR/CR, provider or policy...',
    ])
        <input type="hidden" name="type" value="{{ $type }}">
        <select name="sort" onchange="this.form.submit()" class="im-filter-select">
            <option value="plate_number" {{ ($sort ?? '') == 'plate_number' ? 'selected' : '' }}>Sort by Plate</option>
            <option value="expiry_date" {{ ($sort ?? '') == 'expiry_date' ? 'selected' : '' }}>Sort by Expiry Date</option>
            <option value="amount" {{ ($sort ?? '') == 'amount' ? 'selected' : '' }}>Sort by Amount</option>
        </select>
    @include('partials.list-filter-close', [
        'action' => route('vehicle-documents.index'),
        'search' => $search ?? '',
        'clearUrl' => route('vehicle-documents.index', ['type' => $type]),
    ])
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Form Sidebar Panel --}}
    <div class="lg:col-span-1">
        <div class="maint-form-card" id="record-document-form">
            <div class="maint-form-card__header">
                <div class="maint-form-card__icon" aria-hidden="true">
                    <svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <div>
                    <h3>Record New Document</h3>
                    <p>Register OR/CR details or add insurance policies.</p>
                </div>
            </div>

            {{-- Document Type Selector --}}
            <div class="px-6 pt-4">
                <label class="maint-field__label block mb-2 font-semibold text-gray-700">Document Type</label>
                <div class="grid grid-cols-2 gap-2">
                    <a href="{{ route('vehicle-documents.index', ['type' => 'registration', 'search' => $search, 'sort' => $sort, 'vehicle_id' => $selectedVehicleId]) }}" id="typeBtnRegistration" class="py-2 px-4 rounded-lg font-medium text-sm text-center transition-all duration-200 {{ $type === 'registration' ? 'bg-blue-600 text-white shadow-sm border border-blue-600' : 'bg-gray-100 text-gray-700 border border-gray-200 hover:bg-gray-200' }}">
                        Registration
                    </a>
                    <a href="{{ route('vehicle-documents.index', ['type' => 'insurance', 'search' => $search, 'sort' => $sort, 'vehicle_id' => $selectedVehicleId]) }}" id="typeBtnInsurance" class="py-2 px-4 rounded-lg font-medium text-sm text-center transition-all duration-200 {{ $type === 'insurance' ? 'bg-blue-600 text-white shadow-sm border border-blue-600' : 'bg-gray-100 text-gray-700 border border-gray-200 hover:bg-gray-200' }}">
                        Insurance
                    </a>
                </div>
            </div>

            {{-- Registration Form --}}
            @if($type === 'registration')
            <form id="formRegistration" method="POST" action="{{ route('vehicle-documents.registration.store') }}" enctype="multipart/form-data" class="maint-record-form">
                @csrf
                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
                        Vehicle (Registration)
                    </label>
                    <div class="maint-field__box maint-field__box--vehicle">
                        <input type="text" id="vehicleSearchReg" onkeyup="filterVehiclesReg()" placeholder="Search plate...">
                        <select name="vehicle_id" id="vehicleSelectReg" required size="5">
                            @foreach($vehicles as $vehicle)
                                @if($vehicle->vehicle_type !== 'floater')
                                    <option value="{{ $vehicle->vehicle_id }}" {{ (string)($selectedVehicleId ?? '') === (string)$vehicle->vehicle_id ? 'selected' : '' }}>{{ $vehicle->plate_number }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <p class="maint-field__hint">Floaters are excluded. Type to filter.</p>
                </div>

                {{-- Upload Documents moved to be directly after vehicle selection --}}
                <div class="maint-form-section mt-4 mb-4">
                    <p class="maint-form-section__title">Upload Documents (OCR Auto-Fill)</p>
                    <p class="maint-form-section__hint">Upload OR/CR images to automatically fill the fields below.</p>
                    <div class="maint-field-row-2">
                        <div class="maint-field">
                            <label class="maint-field__label text-xs">Official Receipt (OR)</label>
                            <div class="maint-file-zone">
                                <input type="file" name="or_document" accept="image/*,.pdf" onchange="runDocumentOcr(this, 'or_document')">
                            </div>
                            <div id="ocrStatusOr" class="text-xs mt-1 hidden font-medium"></div>
                        </div>
                        <div class="maint-field">
                            <label class="maint-field__label text-xs">Certificate of Registration (CR)</label>
                            <div class="maint-file-zone">
                                <input type="file" name="cr_document" accept="image/*,.pdf" onchange="runDocumentOcr(this, 'cr_document')">
                            </div>
                            <div id="ocrStatusCr" class="text-xs mt-1 hidden font-medium"></div>
                        </div>
                    </div>
                </div>

                <div class="maint-field-row-2">
                    <div class="maint-field">
                        <label class="maint-field__label">Official Receipt Number (OR)</label>
                        <div class="maint-field__box">
                            <input type="text" name="or_number" placeholder="OR Number" required>
                        </div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Certificate of Registration Number (CR)</label>
                        <div class="maint-field__box">
                            <input type="text" name="cr_number" placeholder="CR Number" required>
                        </div>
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

                <button type="submit" class="maint-btn-submit">Save Registration</button>
            </form>
            @endif

            {{-- Insurance Form --}}
            @if($type === 'insurance')
            <form id="formInsurance" method="POST" action="{{ route('vehicle-documents.insurance.store') }}" enctype="multipart/form-data" class="maint-record-form">
                @csrf
                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
                        Vehicle (Insurance)
                    </label>
                    <div class="maint-field__box maint-field__box--vehicle">
                        <input type="text" id="vehicleSearchIns" onkeyup="filterVehiclesIns()" placeholder="Search plate...">
                        <select name="vehicle_id" id="vehicleSelectIns" required size="5">
                            @foreach($vehicles as $vehicle)
                                @php
                                    $label = $vehicle->display_identifier;
                                    if ($vehicle->vehicle_type === 'floater') {
                                        $label .= ' (' . str_replace('_', ' ', $vehicle->specific_vehicle_type ?: 'floater') . ')';
                                    } else {
                                        $label .= ' (' . str_replace('_', ' ', $vehicle->vehicle_type) . ')';
                                    }
                                @endphp
                                <option value="{{ $vehicle->vehicle_id }}" {{ (string)($selectedVehicleId ?? '') === (string)$vehicle->vehicle_id ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="maint-field__hint">All vehicles are included. Type to filter.</p>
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
                        <input type="text" name="policy_number" placeholder="Policy No. (e.g. 123-456)" required>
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
                    <p class="maint-form-section__hint">Optional. Max 5MB. Replaces previous policy file.</p>
                    <div class="maint-file-zone">
                        <input type="file" name="insurance_document" accept="image/*,.pdf">
                    </div>
                </div>

                <button type="submit" class="maint-btn-submit">Save Insurance</button>
            </form>
            @endif
        </div>
    </div>

    {{-- Documents Table Panel --}}
    <div class="lg:col-span-2">
        <div class="maint-table-card">
            <div class="maint-table-card__header flex items-center justify-between">
                <h3>{{ $type === 'registration' ? 'Fleet Registrations' : 'Fleet Insurances' }}</h3>
                <span class="maint-badge maint-badge--info uppercase">{{ $documents->count() }} {{ $type }} {{ $documents->count() === 1 ? 'record' : 'records' }}</span>
            </div>
            <div class="maint-table-card__scroll overflow-x-auto w-full">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th scope="col" class="px-4 py-2.5 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                            <th scope="col" class="px-4 py-2.5 text-left text-xs font-medium uppercase tracking-wider">Type</th>
                            <th scope="col" class="px-4 py-2.5 text-left text-xs font-medium uppercase tracking-wider">Details</th>
                            <th scope="col" class="px-4 py-2.5 text-left text-xs font-medium uppercase tracking-wider">Validity</th>
                            <th scope="col" class="px-4 py-2.5 text-right text-xs font-medium uppercase tracking-wider">Amount</th>
                            <th scope="col" class="px-4 py-2.5 text-right text-xs font-medium uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($documents as $doc)
                            @php $isSelectedVehicle = (string)($selectedVehicleId ?? '') === (string)$doc->vehicle_id; @endphp
                            <tr data-vehicle-row="{{ $doc->vehicle_id }}" class="hover:bg-gray-50/80 transition-colors {{ $isSelectedVehicle ? 'bg-blue-50/80 ring-1 ring-inset ring-blue-200' : '' }}">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="text-sm font-semibold text-gray-900">{{ $doc->vehicle->display_identifier ?? '—' }}</div>
                                    <div class="text-xs text-gray-500">
                                        {{ str_replace('_', ' ', $doc->vehicle->specific_vehicle_type ?: $doc->vehicle->vehicle_type ?? '') }}
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if($doc->doc_type === 'Registration')
                                        <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">
                                            Registration
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-indigo-100 text-indigo-800">
                                            Insurance
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="text-sm text-gray-900 font-medium">{{ $doc->details }}</div>
                                    
                                    {{-- Attached Files/Documents Section --}}
                                    @php
                                        $files = collect();
                                        if ($doc->doc_type === 'Registration' && $doc->vehicle) {
                                            $files = $doc->vehicle->documents->whereIn('document_type', ['or_document', 'cr_document']);
                                        } elseif ($doc->doc_type === 'Insurance' && $doc->vehicle) {
                                            $files = $doc->vehicle->documents->where('document_type', 'insurance_document');
                                        }
                                    @endphp
                                    @if($files->isNotEmpty())
                                        <div class="maint-row-actions justify-start mt-1">
                                            @foreach ($files as $file)
                                                <a href="{{ $file->file_url }}" target="_blank" rel="noopener" class="maint-icon-btn maint-icon-btn--doc" title="View {{ $file->label }}" aria-label="View {{ $file->label }}">
                                                    @include('partials.action-icons', ['name' => 'doc'])
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <div class="text-xs text-gray-500">Issued: {{ \Carbon\Carbon::parse($doc->issue_date)->format('M d, Y') }}</div>
                                    @php $days = \Carbon\Carbon::parse($doc->expiry_date)->diffInDays(now(), false); @endphp
                                    <div class="text-xs mt-0.5">
                                        @if($days > 0)
                                            <span class="maint-badge maint-badge--danger">Expired {{ \Carbon\Carbon::parse($doc->expiry_date)->format('M d, Y') }}</span>
                                        @elseif($days > -30)
                                            <span class="maint-badge maint-badge--repair">Expires {{ \Carbon\Carbon::parse($doc->expiry_date)->format('M d, Y') }}</span>
                                        @else
                                            <span class="text-gray-500">Expires: {{ \Carbon\Carbon::parse($doc->expiry_date)->format('M d, Y') }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-sm font-semibold text-gray-900 text-right">
                                    ₱{{ number_format($doc->amount, 2) }}
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-right">
                                    <div class="maint-row-actions justify-end">
                                        @if($doc->doc_type === 'Registration')
                                            <a href="{{ route('vehicle-documents.registration.edit', $doc->registration_id) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit Registration">
                                                @include('partials.action-icons', ['name' => 'edit'])
                                            </a>
                                        @else
                                            <a href="{{ route('vehicle-documents.insurance.edit', $doc->insurance_id) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit Insurance">
                                                @include('partials.action-icons', ['name' => 'edit'])
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        @if($documents->isEmpty())
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-gray-500 text-sm">
                                    No vehicle documents found.
                                </td>
                            </tr>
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
    function filterVehiclesReg() {
        const input = document.getElementById('vehicleSearchReg');
        const filter = input.value.toUpperCase();
        const select = document.getElementById('vehicleSelectReg');
        const options = select.getElementsByTagName('option');
        for (let i = 0; i < options.length; i++) {
            const txtValue = options[i].textContent || options[i].innerText;
            options[i].style.display = txtValue.toUpperCase().indexOf(filter) > -1 ? '' : 'none';
        }
    }

    function filterVehiclesIns() {
        const input = document.getElementById('vehicleSearchIns');
        const filter = input.value.toUpperCase();
        const select = document.getElementById('vehicleSelectIns');
        const options = select.getElementsByTagName('option');
        for (let i = 0; i < options.length; i++) {
            const txtValue = options[i].textContent || options[i].innerText;
            options[i].style.display = txtValue.toUpperCase().indexOf(filter) > -1 ? '' : 'none';
        }
    }

    function focusRecordForm(vehicleId, docType) {
        // Since tab swapping is now handled by redirecting to a new URL,
        // we check if the user is already on the correct tab before focusing.
        const currentType = '{{ $type }}';
        if (currentType.toLowerCase() !== docType.toLowerCase()) {
            window.location.href = '{{ route("vehicle-documents.index") }}?type=' + docType.toLowerCase() + '&vehicle_id=' + vehicleId;
            return;
        }
        
        const formId = docType.toLowerCase() === 'registration' ? 'vehicleSelectReg' : 'vehicleSelectIns';
        const select = document.getElementById(formId);
        if (select) {
            select.value = String(vehicleId);
        }
        document.getElementById('record-document-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        select?.focus();
    }

    // Auto-focus selected vehicle from query parameter if present
    document.addEventListener('DOMContentLoaded', function () {
        const urlParams = new URLSearchParams(window.location.search);
        const vehicleId = urlParams.get('vehicle_id');
        if (vehicleId) {
            const docType = '{{ $type }}';
            const formId = docType === 'registration' ? 'vehicleSelectReg' : 'vehicleSelectIns';
            const select = document.getElementById(formId);
            const selectedRow = document.querySelector(`[data-vehicle-row="${String(vehicleId)}"]`);
            if (select) {
                select.value = String(vehicleId);
                const selectedOption = select.querySelector(`option[value="${String(vehicleId)}"]`);
                if (selectedOption) {
                    selectedOption.scrollIntoView({ block: 'nearest' });
                }
                document.getElementById('record-document-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                select.focus();
            }
            if (selectedRow) {
                selectedRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    });

    // Auto-clear forms after successful save
    @if(session('success'))
    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('formRegistration')?.reset();
        document.getElementById('formInsurance')?.reset();
    });
    @endif

    // OCR Logic
    const OCR_ENDPOINT = '{{ route("vehicles.ocr.extract") }}';
    
    async function runDocumentOcr(input, documentType) {
        const file = input.files[0];
        if (!file) return;

        const statusEl = documentType === 'or_document' ? document.getElementById('ocrStatusOr') : document.getElementById('ocrStatusCr');
        statusEl.textContent = 'Reading document with OCR...';
        statusEl.classList.remove('hidden', 'text-green-600', 'text-red-600');
        statusEl.classList.add('text-blue-600');

        const body = new FormData();
        body.append('_token', '{{ csrf_token() }}');
        body.append('document_type', documentType);
        body.append('file', file);

        try {
            const response = await fetch(OCR_ENDPOINT, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body,
            });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'OCR failed');

            // Apply fields
            let filledCount = 0;
            const targetFields = documentType === 'or_document' ? ['or_number'] : ['cr_number', 'registration_issue_date'];
            
            targetFields.forEach(field => {
                let formField = field;
                if (field === 'registration_issue_date') formField = 'issue_date';
                
                if (data.fields && data.fields[field]) {
                    const inputEl = document.querySelector(`#formRegistration input[name="${formField}"]`);
                    if (inputEl) {
                        inputEl.value = data.fields[field];
                        inputEl.classList.add('border-green-500', 'bg-green-50', 'text-green-700');
                        filledCount++;
                        setTimeout(() => inputEl.classList.remove('border-green-500', 'bg-green-50', 'text-green-700'), 2000);
                    }
                }
            });

            statusEl.textContent = `OCR completed: ${filledCount} field(s) auto-filled.`;
            statusEl.classList.remove('text-blue-600');
            statusEl.classList.add('text-green-600');
        } catch (e) {
            statusEl.textContent = e.message || 'OCR extraction failed.';
            statusEl.classList.remove('text-blue-600');
            statusEl.classList.add('text-red-600');
        }
    }
</script>
@endsection
