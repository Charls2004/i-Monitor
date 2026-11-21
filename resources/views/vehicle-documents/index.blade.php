@extends('layouts.app')
@section('title', 'Vehicle Documents')

@section('content')
<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">Vehicle Documents</h2>
        <p class="text-sm text-gray-500">Manage and track LTO registrations and insurance policies in one place.</p>
    </div>
    @include('partials.list-filter-open', [
        'action' => route('vehicle-documents.index', ['type' => $type]),
        'search' => $search ?? '',
        'searchPlaceholder' => 'Search plate, OR/CR, provider or policy...',
        'liveSearch' => true,
        'liveSearchResults' => '#registryLiveResults',
        'liveSearchDefaults' => ['type' => $type, 'sort' => 'plate_number'],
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
        'liveSearch' => true,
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
                        <input type="text" id="vehicleSearchReg" onkeyup="filterVehiclesReg()" placeholder="Search plate or category...">
                        <select name="vehicle_id" id="vehicleSelectReg" required size="5" onchange="updateRegVehicleFields()">
                            @foreach($vehicles as $vehicle)
                                @if(!in_array($vehicle->vehicle_type, ['floater', 'machinery'], true))
                                    @php
                                        $label = $vehicle->plate_number . ' (' . str_replace('_', ' ', $vehicle->vehicle_type) . ')';
                                    @endphp
                                    <option value="{{ $vehicle->vehicle_id }}" data-plate="{{ $vehicle->plate_number }}" data-or="{{ $vehicle->latestRegistration->or_number ?? '' }}" data-cr="{{ $vehicle->latestRegistration->cr_number ?? '' }}" {{ (string)old('vehicle_id', $selectedVehicleId ?? '') === (string)$vehicle->vehicle_id ? 'selected' : '' }}>{{ $label }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    @error('vehicle_id')
                        <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                    <p class="maint-field__hint">Floater and heavy equipment vehicles are excluded. Type to filter.</p>
                </div>

                <div class="maint-field-row-2">
                    <div class="maint-field">
                        <label class="maint-field__label">Official Receipt Number (OR)</label>
                        <div class="maint-field__box">
                            <input type="text" name="or_number" value="{{ old('or_number') }}" placeholder="OR Number" required>
                        </div>
                        @error('or_number')
                            <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Certificate of Registration Number (CR)</label>
                        <div class="maint-field__box">
                            <input type="text" name="cr_number" value="{{ old('cr_number') }}" placeholder="CR Number" required>
                        </div>
                        @error('cr_number')
                            <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="maint-field-row-2">
                    <div class="maint-field">
                        <label class="maint-field__label">Issue Date</label>
                        <div class="maint-field__box">
                            <input type="date" name="issue_date" value="{{ old('issue_date') }}" required>
                        </div>
                        @error('issue_date')
                            <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Expiry Date</label>
                        <div class="maint-field__box">
                            <input type="date" name="expiry_date" value="{{ old('expiry_date') }}" required>
                        </div>
                        @error('expiry_date')
                            <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Amount (PHP)
                    </label>
                    <div class="maint-field__box">
                        <input type="number" step="0.01" name="amount" value="{{ old('amount') }}" placeholder="0.00" required>
                    </div>
                    @error('amount')
                        <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="maint-form-section">
                    <p class="maint-form-section__title">Registration Documents</p>
                    <p class="maint-form-section__hint">Upload images only (JPG, JPEG, PNG, max 5MB). OR is required; CR is optional.</p>
                    <div class="grid grid-cols-1 gap-3">
                        <div>
                            @include('vehicles._document_upload_field', [
                                'name' => 'or_document',
                                'label' => 'OR (Official Receipt) Image',
                                'required' => true,
                                'accept' => 'image/jpeg,image/png',
                                'uploadBtnLabel' => 'Upload File',
                            ])
                            @error('or_document')
                                <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            @include('vehicles._document_upload_field', [
                                'name' => 'cr_document',
                                'label' => 'CR (Certificate of Registration) Image',
                                'required' => false,
                                'accept' => 'image/jpeg,image/png',
                                'uploadBtnLabel' => 'Upload File',
                            ])
                            @error('cr_document')
                                <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                            @enderror
                        </div>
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
                        <input type="text" id="vehicleSearchIns" onkeyup="filterVehiclesIns()" placeholder="Search plate or category...">
                        <select name="vehicle_id" id="vehicleSelectIns" required size="5" onchange="updateInsVehicleFields()">
                            @foreach($vehicles as $vehicle)
                                @php
                                    $label = $vehicle->vehicle_display_identifier;
                                    if ($vehicle->vehicle_type === 'floater') {
                                        $label .= ' (' . str_replace('_', ' ', $vehicle->specific_vehicle_type ?: 'floater') . ')';
                                    } else {
                                        $label .= ' (' . str_replace('_', ' ', $vehicle->vehicle_type) . ')';
                                    }
                                @endphp
                                <option value="{{ $vehicle->vehicle_id }}" data-plate="{{ $vehicle->vehicle_display_identifier }}" data-provider="{{ $vehicle->latestInsurance->provider ?? '' }}" data-policy="{{ $vehicle->latestInsurance->policy_number ?? '' }}" {{ (string)old('vehicle_id', $selectedVehicleId ?? '') === (string)$vehicle->vehicle_id ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    @error('vehicle_id')
                        <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                    <p class="maint-field__hint">All vehicles are included. Type to filter.</p>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">Provider</label>
                    <div class="maint-field__box">
                        <input type="text" name="provider" value="{{ old('provider') }}" placeholder="Insurance Company" required>
                    </div>
                    @error('provider')
                        <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">Policy Number</label>
                    <div class="maint-field__box">
                        <input type="text" name="policy_number" value="{{ old('policy_number') }}" placeholder="Policy No. (e.g. 123-456)" required>
                    </div>
                    @error('policy_number')
                        <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="maint-field-row-2">
                    <div class="maint-field">
                        <label class="maint-field__label">Issue Date</label>
                        <div class="maint-field__box">
                            <input type="date" name="issue_date" value="{{ old('issue_date') }}" required>
                        </div>
                        @error('issue_date')
                            <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label">Expiry Date</label>
                        <div class="maint-field__box">
                            <input type="date" name="expiry_date" value="{{ old('expiry_date') }}" required>
                        </div>
                        @error('expiry_date')
                            <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">Amount (PHP)</label>
                    <div class="maint-field__box">
                        <input type="number" step="0.01" name="amount" value="{{ old('amount') }}" placeholder="0.00" required>
                    </div>
                    @error('amount')
                        <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="maint-form-section">
                    <p class="maint-form-section__title">Upload Insurance Document</p>
                    <p class="maint-form-section__hint">Required. Max 5MB. Images only (JPG, JPEG, PNG). Replaces previous policy file.</p>
                    <div class="grid grid-cols-1">
                        @include('vehicles._document_upload_field', [
                            'name' => 'insurance_document',
                            'label' => 'Insurance Document',
                            'required' => true,
                            'accept' => 'image/jpeg,image/png',
                            'uploadBtnLabel' => 'Upload File',
                            'allowPdf' => false,
                        ])
                        @error('insurance_document')
                            <p class="text-xs text-red-600 mt-1 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <button type="submit" class="maint-btn-submit">Save Insurance</button>
            </form>
            @endif
        </div>
    </div>

    {{-- Documents Table Panel --}}
    <div id="registryLiveResults" class="lg:col-span-2">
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
                                    <div class="text-sm font-semibold text-gray-900 break-words">{{ $doc->vehicle->vehicle_display_identifier ?? '—' }}</div>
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
                                        @elseif($days >= -30)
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
                                            <a href="{{ route('vehicle-documents.registration.edit', $doc->registration_id) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit Registration" aria-label="Edit registration">
                                                @include('partials.action-icons', ['name' => 'edit'])
                                            </a>
                                        @else
                                            <a href="{{ route('vehicle-documents.insurance.edit', $doc->insurance_id) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit Insurance" aria-label="Edit insurance">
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
    .maint-file-zone--pick {
        flex-direction: column;
        align-items: stretch;
    }

    .maint-file-zone__input {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    .maint-file-pick {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        width: 100%;
    }

    .maint-file-pick__btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.375rem;
        flex: 1 1 8rem;
        min-height: 2.25rem;
        padding: 0.5rem 0.75rem;
        border: 1px solid #bfdbfe;
        border-radius: 0.375rem;
        background: #fff;
        color: #1d4ed8;
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s, border-color 0.15s;
    }

    .maint-file-pick__btn:hover {
        background: #eff6ff;
        border-color: #93c5fd;
    }

    .maint-file-zone__name--selected {
        color: #047857;
        font-weight: 600;
    }

    .maint-file-zone__name.hidden {
        display: none;
    }

    .maint-file-preview {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        width: 100%;
        padding: 0.625rem;
        border: 1px solid #bbf7d0;
        border-radius: 0.5rem;
        background: #f0fdf4;
    }

    .maint-file-preview.hidden {
        display: none;
    }

    .maint-file-preview__media {
        flex: 1 1 auto;
        min-width: 0;
    }

    .maint-file-preview__img {
        display: block;
        max-width: 100%;
        max-height: 8rem;
        border-radius: 0.375rem;
        object-fit: contain;
        background: #fff;
        border: 1px solid #e2e8f0;
    }

    .maint-file-preview__img.hidden,
    .maint-file-preview__file.hidden {
        display: none;
    }

    .maint-file-preview__file {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #334155;
        font-size: 0.75rem;
        font-weight: 600;
        word-break: break-all;
    }

    .maint-file-preview__remove {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        flex-shrink: 0;
        padding: 0.375rem 0.625rem;
        border: 1px solid #fecaca;
        border-radius: 0.375rem;
        background: #fff;
        color: #b91c1c;
        font-size: 0.6875rem;
        font-weight: 600;
        cursor: pointer;
    }

    .maint-file-preview__remove:hover {
        background: #fef2f2;
    }

    .maint-file-zone__replace-hint {
        flex: 1 1 100%;
        margin: 0;
        font-size: 0.6875rem;
        color: #64748b;
    }

    .maint-file-zone__replace-hint.hidden {
        display: none;
    }

    .maint-modal.document-camera-modal {
        z-index: 9999;
    }

    .document-camera-modal__panel {
        max-width: 32rem;
        width: 100%;
    }

    .document-camera-modal__video-wrap {
        position: relative;
        width: 100%;
        aspect-ratio: 4 / 3;
        border-radius: 0.5rem;
        overflow: hidden;
        background: #0f172a;
    }

    .document-camera-modal__video {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .document-camera-modal__error {
        margin: 0;
        font-size: 0.8125rem;
        color: #b91c1c;
        text-align: center;
    }

    .maint-file-zone__ocr-status {
        flex: 1 1 100%;
        margin: 0;
        font-size: 0.6875rem;
        font-weight: 600;
        color: #1d4ed8;
    }

    .maint-file-zone__ocr-status.hidden {
        display: none;
    }
</style>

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

    function updateRegVehicleFields() {
        const select = document.getElementById('vehicleSelectReg');
        const searchInput = document.getElementById('vehicleSearchReg');
        const orInput = document.querySelector('#formRegistration input[name="or_number"]');
        const crInput = document.querySelector('#formRegistration input[name="cr_number"]');
        if (!select) return;
        const selectedOption = select.options[select.selectedIndex];
        if (selectedOption && select.value) {
            if (searchInput) searchInput.value = selectedOption.getAttribute('data-plate') || '';
            if (orInput) orInput.value = selectedOption.getAttribute('data-or') || '';
            if (crInput) crInput.value = selectedOption.getAttribute('data-cr') || '';
        } else {
            if (searchInput) searchInput.value = '';
            if (orInput) orInput.value = '';
            if (crInput) crInput.value = '';
        }
    }

    function updateInsVehicleFields() {
        const select = document.getElementById('vehicleSelectIns');
        const searchInput = document.getElementById('vehicleSearchIns');
        const providerInput = document.querySelector('#formInsurance input[name="provider"]');
        const policyInput = document.querySelector('#formInsurance input[name="policy_number"]');
        if (!select) return;
        const selectedOption = select.options[select.selectedIndex];
        if (selectedOption && select.value) {
            if (searchInput) searchInput.value = selectedOption.getAttribute('data-plate') || '';
            if (providerInput) providerInput.value = selectedOption.getAttribute('data-provider') || '';
            if (policyInput) policyInput.value = selectedOption.getAttribute('data-policy') || '';
        } else {
            if (searchInput) searchInput.value = '';
            if (providerInput) providerInput.value = '';
            if (policyInput) policyInput.value = '';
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
            if (docType.toLowerCase() === 'registration') {
                updateRegVehicleFields();
            } else {
                updateInsVehicleFields();
            }
        }
        document.getElementById('record-document-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        select?.focus();
    }

    // Auto-focus selected vehicle from query parameter if present
    document.addEventListener('DOMContentLoaded', function () {
        const urlParams = new URLSearchParams(window.location.search);
        const vehicleId = urlParams.get('vehicle_id');
        const docType = '{{ $type }}';
        const formId = docType === 'registration' ? 'vehicleSelectReg' : 'vehicleSelectIns';
        const select = document.getElementById(formId);

        if (vehicleId && select) {
            select.value = String(vehicleId);
            const selectedOption = select.querySelector(`option[value="${String(vehicleId)}"]`);
            if (selectedOption) {
                selectedOption.scrollIntoView({ block: 'nearest' });
            }
            const selectedRow = document.querySelector(`[data-vehicle-row="${String(vehicleId)}"]`);
            if (selectedRow) {
                selectedRow.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            document.getElementById('record-document-form')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            select.focus();
        }

        if (select && select.value) {
            const searchInput = document.getElementById(docType === 'registration' ? 'vehicleSearchReg' : 'vehicleSearchIns');
            const selectedOption = select.options[select.selectedIndex];
            if (searchInput && selectedOption) {
                searchInput.value = selectedOption.getAttribute('data-plate') || '';
            }
        }

        // Autofill on load if vehicle is selected and not restoring old() values
        @if(!old('or_number') && !old('cr_number'))
        if (docType === 'registration' && select && select.value) {
            updateRegVehicleFields();
        }
        @endif

        @if(!old('provider') && !old('policy_number'))
        if (docType === 'insurance' && select && select.value) {
            updateInsVehicleFields();
        }
        @endif
    });

    // Auto-clear forms after successful save
    @if(session('success'))
    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('formRegistration')?.reset();
        document.getElementById('formInsurance')?.reset();
    });
    @endif

    // --- FANCY UPLOADER JS LOGIC ---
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
        
        // Also clear OCR status if it exists
        const statusEl = document.querySelector(`[data-ocr-status-for="${name}"]`);
        if (statusEl) {
            statusEl.textContent = '';
            statusEl.classList.add('hidden');
        }
        
        // Clear highlights
        document.querySelectorAll('.ocr-field--filled, .ocr-field--missing').forEach(el => {
            el.classList.remove('ocr-field--filled', 'ocr-field--missing');
        });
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
        input.accept = 'image/jpeg,image/png';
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
                if (cameraTargetName === 'or_document' || cameraTargetName === 'cr_document') {
                    runDocumentOcr(input, cameraTargetName);
                }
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
        if (e.target.type === 'file' && ['or_document', 'cr_document', 'insurance_document'].includes(e.target.name)) {
            updateFileUI(e.target.name);
            if (e.target.name === 'or_document' || e.target.name === 'cr_document') {
                runDocumentOcr(e.target, e.target.name);
            }
        }
    });

    // Camera Modal event listeners
    if (cameraCaptureBtn) cameraCaptureBtn.addEventListener('click', captureCameraPhoto);
    if (cameraCancelBtn) cameraCancelBtn.addEventListener('click', closeCameraModal);
    if (cameraCloseBtn) cameraCloseBtn.addEventListener('click', closeCameraModal);
    if (cameraBackdrop) cameraBackdrop.addEventListener('click', closeCameraModal);


    // --- OCR LOGIC ---
    const OCR_ENDPOINT = '{{ route("vehicles.ocr.extract") }}';
    
    async function runDocumentOcr(input, documentType) {
        const file = input.files[0];
        if (!file) return;

        const statusEl = document.querySelector(`[data-ocr-status-for="${documentType}"]`);
        if (!statusEl) return;
        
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
                
                const inputEl = document.querySelector(`#formRegistration input[name="${formField}"]`);
                const containerEl = inputEl ? inputEl.closest('.maint-field') : null;
                
                if (containerEl) {
                    // Clear previous highlights
                    containerEl.classList.remove('ocr-field--filled', 'ocr-field--missing');
                    
                    if (data.fields && data.fields[field]) {
                        inputEl.value = data.fields[field];
                        containerEl.classList.add('ocr-field--filled');
                        filledCount++;
                    } else {
                        containerEl.classList.add('ocr-field--missing');
                    }
                }
            });

            statusEl.textContent = `OCR completed: ${filledCount}/${targetFields.length} field(s) auto-filled.`;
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
