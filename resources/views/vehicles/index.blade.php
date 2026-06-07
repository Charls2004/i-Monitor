@extends('layouts.app')
@section('title', 'Vehicles')

@section('page_css')
<style>
    .vehicle-actions-cell {
        vertical-align: middle;
    }

    .vehicle-actions {
        display: flex;
        flex-direction: row;
        flex-wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        gap: 0.5rem;
    }

    .vehicle-actions form {
        display: inline-flex;
        margin: 0;
        align-items: center;
    }

    .vd-type-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    .vehicle-managed-field-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        align-items: start;
    }

    .vehicle-option-manager__controls {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto auto;
        gap: 0.5rem;
        align-items: center;
    }

    .vehicle-option-manager__search-row {
        margin-bottom: 0.5rem;
    }

    .vehicle-option-manager__controls .maint-btn-inline {
        width: auto;
        min-width: 5rem;
        justify-content: center;
    }

    .vehicle-option-manager__feedback {
        margin-top: 0.5rem;
        font-size: 0.75rem;
        line-height: 1.4;
    }

    .vehicle-option-manager__feedback--success {
        color: #166534;
    }

    .vehicle-option-manager__feedback--error {
        color: #b91c1c;
    }

    .vehicle-option-manager__empty {
        margin-top: 0.5rem;
        font-size: 0.75rem;
        color: #6b7280;
    }

    @media (max-width: 480px) {
        .vd-type-row { grid-template-columns: 1fr; }
        .vehicle-managed-field-row { grid-template-columns: 1fr; }
        .vehicle-option-manager__controls {
            grid-template-columns: 1fr;
        }

        .vehicle-option-manager__controls .maint-btn-inline,
        .vehicle-option-manager__controls .maint-icon-btn {
            width: 100%;
        }
    }
</style>
@endsection

@section('content')
<div class="mb-6">
    <div class="im-page-header mb-0">
        <div class="im-page-header__intro">
            <h2 class="text-2xl font-bold text-gray-900">Vehicles Directory</h2>
            <p class="text-sm text-gray-500">Manage fleet vehicles, classifications, and view statuses.</p>
        </div>
    </div>

    <div class="im-page-action-row">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
            <button type="button" id="openAddVehicleModal" class="w-full sm:w-auto maint-btn-inline">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                Add New Vehicle
            </button>

            <div class="w-full sm:w-auto flex-1 sm:flex-none">
                @include('partials.list-filter-open', [
                    'action' => route('vehicles.index'),
                    'search' => $search ?? '',
                    'searchPlaceholder' => 'Search plate or ID...',
                    'wide' => true,
                ])
                    <select name="sort" id="vehicleSortSelect" onchange="this.form.submit()" class="im-filter-select">
                        <option value="latest" {{ ($sort ?? '') == 'latest' ? 'selected' : '' }}>Latest Added</option>
                        <option value="plate_number" {{ ($sort ?? '') == 'plate_number' ? 'selected' : '' }}>Sort by Plate</option>
                        <option value="vehicle_type" {{ ($sort ?? '') == 'vehicle_type' ? 'selected' : '' }}>Sort by Type</option>
                        <option value="classification_model" {{ ($sort ?? '') == 'classification_model' ? 'selected' : '' }}>Sort by Model</option>
                        <option value="assigned_to" {{ ($sort ?? '') == 'assigned_to' ? 'selected' : '' }}>Sort by Department</option>
                        <option value="registration" {{ ($sort ?? '') == 'registration' ? 'selected' : '' }}>Registration Expiry</option>
                        <option value="insurance" {{ ($sort ?? '') == 'insurance' ? 'selected' : '' }}>Insurance Expiry</option>
                    </select>
                    <select name="vehicle_type_filter" id="vehicleTypeFilterSelect" onchange="this.form.submit()" class="im-filter-select">
                        <option value="" {{ empty($vehicleTypeFilter) ? 'selected' : '' }}>All Types</option>
                        <option value="motorcycle" {{ ($vehicleTypeFilter ?? '') === 'motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                        <option value="four_wheels" {{ ($vehicleTypeFilter ?? '') === 'four_wheels' ? 'selected' : '' }}>Four-Wheel</option>
                        <option value="floater" {{ ($vehicleTypeFilter ?? '') === 'floater' ? 'selected' : '' }}>Floater / Heavy Equipment</option>
                    </select>
                @include('partials.list-filter-close', [
                    'action' => route('vehicles.index'),
                    'search' => $search ?? '',
                    'clearUrl' => route('vehicles.index'),
                    'showArchiveButton' => true,
                ])
            </div>
        </div>
    </div>
</div>

<div class="maint-table-card mb-8">
    <div class="maint-table-card__header">
        <h3>Active Fleet Vehicles</h3>
        <span class="maint-badge maint-badge--success">{{ $activeVehicles->count() }} active</span>
    </div>
    <div class="maint-table-card__scroll overflow-x-auto w-full">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Plate No.</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Model</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Type of Vehicle</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reg. Issue</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Reg. Due</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Assigned To</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Insurance Due</th>
                    <th scope="col" class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Remarks</th>
                    <th scope="col" class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">QR Code</th>
                    <th scope="col" class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($activeVehicles as $vehicle)
                    @php
                        $isFloater = $vehicle->vehicle_type === 'floater';
                        $latestReg = $vehicle->latestRegistration;
                        $latestIns = $vehicle->latestInsurance;
                    @endphp
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-4 py-3 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                @if($vehicle->image_url)
                                    <img src="{{ $vehicle->image_url }}" alt="" class="h-8 w-8 object-cover rounded flex-shrink-0">
                                @else
                                    <div class="h-8 w-8 bg-gray-100 rounded flex items-center justify-center flex-shrink-0">
                                        <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                    </div>
                                @endif
                                <span class="text-sm font-medium text-gray-900">
                                    {{ $isFloater ? 'N/A' : $vehicle->plate_number }}
                                </span>
                            </div>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700">{{ $vehicle->classification_model }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700">
                            {{ $vehicle->specific_vehicle_type ?: ucfirst(str_replace('_', ' ', $vehicle->vehicle_type)) }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">
                            @if($isFloater)
                                <span class="text-gray-300">N/A</span>
                            @elseif($latestReg)
                                {{ \Carbon\Carbon::parse($latestReg->issue_date)->format('M d, Y') }}
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm">
                            @if($isFloater)
                                <span class="text-gray-300">N/A</span>
                            @elseif($latestReg)
                                @php $regDays = \Carbon\Carbon::parse($latestReg->expiry_date)->diffInDays(now(), false); @endphp
                                @if($regDays > 0)
                                    <span class="maint-badge maint-badge--danger">Expired</span>
                                @elseif($regDays > -30)
                                    <span class="maint-badge maint-badge--repair">{{ \Carbon\Carbon::parse($latestReg->expiry_date)->format('M d, Y') }}</span>
                                @else
                                    <span class="text-gray-600">{{ \Carbon\Carbon::parse($latestReg->expiry_date)->format('M d, Y') }}</span>
                                @endif
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700">{{ $vehicle->assigned_to }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm">
                            @if($latestIns)
                                @php $insDays = \Carbon\Carbon::parse($latestIns->expiry_date)->diffInDays(now(), false); @endphp
                                @if($insDays > 0)
                                    <span class="maint-badge maint-badge--danger">Expired</span>
                                @elseif($insDays > -30)
                                    <span class="maint-badge maint-badge--repair">{{ \Carbon\Carbon::parse($latestIns->expiry_date)->format('M d, Y') }}</span>
                                @else
                                    <span class="text-gray-600">{{ \Carbon\Carbon::parse($latestIns->expiry_date)->format('M d, Y') }}</span>
                                @endif
                            @else
                                <span class="text-gray-300">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm">
                            @if($vehicle->status === 'unserviceable')
                                <span class="maint-badge maint-badge--danger">Unserviceable</span>
                            @elseif($vehicle->remarks)
                                <span class="maint-badge maint-badge--info">{{ $vehicle->remarks }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-center">
                            @if($vehicle->qr_code_url)
                                <img src="{{ $vehicle->qr_code_url }}" alt="QR code for {{ $vehicle->plate_number }}" class="h-10 w-10 mx-auto inline-block border border-gray-200 p-0.5 rounded bg-white object-contain" loading="lazy">
                            @else
                                <span class="text-xs text-gray-400">No QR</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-right text-sm font-medium vehicle-actions-cell">
                            <div class="vehicle-actions maint-row-actions">
                                <button type="button"
                                    class="maint-icon-btn maint-icon-btn--unserviceable"
                                    title="Mark unserviceable"
                                    aria-label="Mark {{ $vehicle->plate_number }} unserviceable"
                                    onclick="openStatusModal(
                                        '{{ route('vehicles.mark-unserviceable', $vehicle) }}',
                                        '{{ $vehicle->plate_number }}',
                                        'unserviceable'
                                    )">
                                    @include('partials.action-icons', ['name' => 'unserviceable'])
                                </button>
                                <a href="{{ route('vehicles.edit', $vehicle) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit vehicle" aria-label="Edit {{ $vehicle->plate_number }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                <a href="{{ route('vehicle.profile', $vehicle) }}" class="maint-icon-btn maint-icon-btn--view" title="View profile" aria-label="Profile {{ $vehicle->plate_number }}">@include('partials.action-icons', ['name' => 'view'])</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
                @if($activeVehicles->isEmpty())
                    <tr>
                        <td colspan="10" class="px-6 py-8 text-center text-gray-500 text-sm">
                            No active vehicles found.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>



<div id="addVehicleModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-labelledby="addVehicleTitle">
    <div class="maint-modal__backdrop" id="addVehicleBackdrop"></div>
    <div class="maint-modal__panel" style="max-width: 40rem;">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div class="maint-modal__header-main">
                    <h3 id="addVehicleTitle" class="maint-modal__title">Add New Vehicle</h3>
                    <p class="maint-modal__subtitle">Register vehicle, OR/CR, and insurance details. Renewal payments are recorded under Registrations or Insurance in the sidebar.</p>
                </div>
                <button type="button" id="closeAddVehicleModal" class="maint-modal__close" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="reg-complete__track reg-complete-header__track mt-3" aria-hidden="true" style="margin-bottom: 0;">
                <div class="reg-complete__bar reg-complete__bar--danger" id="addVehicleCompletenessBar" style="width: 0%;"></div>
            </div>
        </div>
        <form method="POST" action="{{ route('vehicles.store') }}" enctype="multipart/form-data" id="addVehicleForm">
            <div class="maint-modal__body" style="max-height: 60vh; overflow-y: auto;">
            @csrf

            {{-- Vehicle Category + Specific Type row --}}
            <div class="vd-type-row">
                <div class="maint-field">
                    <label class="maint-field__label">Vehicle Category <span class="text-red-500">*</span></label>
                    <div class="maint-field__box maint-field__box--plain">
                        <select name="vehicle_type" id="addVehicleTypeSelect" required>
                            <option value="motorcycle" {{ old('vehicle_type', 'motorcycle') === 'motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                            <option value="four_wheels" {{ old('vehicle_type') === 'four_wheels' ? 'selected' : '' }}>Four-Wheel</option>
                            <option value="floater" {{ old('vehicle_type') === 'floater' ? 'selected' : '' }}>Floater / Heavy Equipment</option>
                        </select>
                    </div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Specific Vehicle Type</label>
                    <div class="maint-field__box">
                        <input type="text" name="specific_vehicle_type" id="addSpecificVehicleType"
                            value="{{ old('specific_vehicle_type') }}"
                            placeholder="e.g. Recompact,Tamaraw FX, Traviz Lite, Dump Truck, Backhoe Loader">
                    </div>
                </div>
            </div>

            {{-- Plate Number (hidden for floaters) --}}
            <div class="maint-field" id="addPlateNumberField">
                <label class="maint-field__label">Plate Number <span class="text-red-500">*</span></label>
                <div class="maint-field__box"><input type="text" name="plate_number" id="addPlateNumberInput" value="{{ old('plate_number') }}"></div>
            </div>

            <div class="vehicle-managed-field-row">
                @include('vehicles._managed_option_field', [
                    'name' => 'classification_model',
                    'id' => 'addVehicleClassificationModelSelect',
                    'label' => 'Classification / Model',
                    'required' => true,
                    'category' => 'classification_model',
                    'options' => $vehicleFormOptions['classification_model'] ?? collect(),
                    'value' => old('classification_model'),
                    'placeholder' => 'Select a classification / model',
                    'inputPlaceholder' => 'Add a new classification / model',
                    'hint' => 'Select an existing classification or add a new one for future vehicle entries.',
                    'completenessKey' => 'classification_model',
                ])

                @include('vehicles._managed_option_field', [
                    'name' => 'assigned_to',
                    'id' => 'addVehicleAssignedToSelect',
                    'label' => 'Assigned To',
                    'required' => true,
                'category' => 'assigned_to',
                'options' => $vehicleFormOptions['assigned_to'] ?? collect(),
                'value' => old('assigned_to'),
                'placeholder' => 'Select a department / person',
                'inputPlaceholder' => 'Add a new assigned-to option',
                'hint' => 'Keep assignment choices organized without mixing them with remarks or models.',
                'completenessKey' => 'assigned_to',
            ])
            </div>

            {{-- Status + Remarks row --}}
            <div class="vd-type-row">
                <div class="maint-field">
                    <label class="maint-field__label">Status <span class="text-red-500">*</span></label>
                    <div class="maint-field__box maint-field__box--plain">
                        <select name="status" id="addVehicleStatusSelect" required>
                            <option value="serviceable" {{ old('status', 'serviceable') === 'serviceable' ? 'selected' : '' }}>Serviceable</option>
                            <option value="unserviceable" {{ old('status') === 'unserviceable' ? 'selected' : '' }}>Unserviceable</option>
                        </select>
                    </div>
                </div>
                @include('vehicles._managed_option_field', [
                    'name' => 'remarks',
                    'id' => 'addVehicleRemarksInput',
                    'label' => 'Remarks',
                    'required' => false,
                    'category' => 'remarks',
                    'options' => $vehicleFormOptions['remarks'] ?? collect(),
                    'value' => old('remarks'),
                    'placeholder' => 'Select a remark',
                    'inputPlaceholder' => 'Add a new remark',
                    'hint' => 'Optional notes stay in their own list and can be reused later.',
                    'wrapperClass' => 'mb-0',
                ])
            </div>

            <div class="maint-field">
                <p class="text-sm font-medium text-gray-700 mb-2">Specification:</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="maint-field" style="margin-bottom: 0;">
                        <label class="maint-field__label">Engine &amp; Chassis No.</label>
                        <div class="maint-field__box"><input type="text" name="specifications" value="{{ old('specifications') }}" placeholder="Engine/Chassis Number"></div>
                    </div>
                    <div class="maint-field" style="margin-bottom: 0;">
                        <label class="maint-field__label">Color</label>
                        <div class="maint-field__box"><input type="text" name="color" value="{{ old('color') }}" placeholder="Color"></div>
                    </div>
                </div>
            </div>

            <div id="registrationInsuranceDates" class="maint-form-section">
                <p class="maint-form-section__title">LTO Registration (OR / CR)</p>
                <p class="maint-form-section__hint" id="registrationSectionHint">Required for non-floater vehicles. No payment here—record renewal fees under <strong>Registrations</strong> in the sidebar.</p>

                <div id="registrationLtoFields" class="space-y-4">
                    <div id="registrationNumberFields" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="maint-field" data-completeness-key="or_number" style="margin-bottom:0;">
                            <label class="maint-field__label">OR Number <span class="text-red-500">*</span></label>
                            <div class="maint-field__box"><input type="text" name="or_number" id="addVehicleOrNumberInput" value="{{ old('or_number') }}" placeholder="e.g. OR No. 123456789"></div>
                        </div>
                        <div class="maint-field" data-completeness-key="cr_number" style="margin-bottom:0;">
                            <label class="maint-field__label">CR Number <span class="text-red-500">*</span></label>
                            <div class="maint-field__box"><input type="text" name="cr_number" id="addVehicleCrNumberInput" value="{{ old('cr_number') }}" placeholder="e.g. CR No. 987654321"></div>
                        </div>
                    </div>
                    <div id="registrationDateFields" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="maint-field" data-completeness-key="issue_date">
                            <label class="maint-field__label">Issue Date <span class="text-red-500">*</span></label>
                            <div class="maint-field__box"><input type="date" name="registration_issue_date" value="{{ old('registration_issue_date') }}"></div>
                        </div>
                        <div class="maint-field" data-completeness-key="expiry_date">
                            <label class="maint-field__label">Due Date <span class="text-red-500">*</span></label>
                            <div class="maint-field__box"><input type="date" name="registration_expiry_date" value="{{ old('registration_expiry_date') }}"></div>
                        </div>
                    </div>
                </div>

                <div id="insuranceFields" class="maint-form-section mt-4 pt-4 border-t border-gray-200">
                    <p class="maint-form-section__title">Insurance</p>
                    <p class="maint-form-section__hint" id="insuranceSectionHint">Optional. Record policy details and due dates. No payment here—record premiums when you renew under <strong>Insurance</strong> in the sidebar.</p>
                    <div class="maint-field-row-2 mb-4">
                        <div class="maint-field">
                            <label class="maint-field__label">Provider</label>
                            <div class="maint-field__box"><input type="text" name="insurance_provider" value="{{ old('insurance_provider') }}" placeholder="Insurance company"></div>
                        </div>
                        <div class="maint-field">
                            <label class="maint-field__label">Policy Number</label>
                            <div class="maint-field__box"><input type="text" name="insurance_policy_number" value="{{ old('insurance_policy_number') }}" placeholder="Policy no."></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="maint-field">
                            <label class="maint-field__label">Issue Date</label>
                            <div class="maint-field__box"><input type="date" name="insurance_issue_date" value="{{ old('insurance_issue_date') }}"></div>
                        </div>
                        <div class="maint-field">
                            <label class="maint-field__label">Due Date</label>
                            <div class="maint-field__box"><input type="date" name="insurance_expiry_date" value="{{ old('insurance_expiry_date') }}"></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="maint-form-section">
                <p class="maint-form-section__title">Upload Documents</p>
                <p class="maint-form-section__hint" id="documentsSectionHint">Vehicle photo, OR, and CR are required for non-floater vehicles. Insurance document is optional.</p>
                <div class="space-y-3">
                    <div class="maint-field" data-completeness-key="vehicle_image">
                        <label class="maint-field__label text-xs">Vehicle Image <span class="text-red-500">*</span></label>
                        <div class="maint-file-zone">
                            <input type="file" id="addVehicleImageInput" name="vehicle_image" accept="image/jpeg,image/png,image/gif,image/webp,.jpg,.jpeg,.png,.gif,.webp" required>
                            <span class="maint-file-zone__name" data-file-hint-for="vehicle_image">No file chosen</span>
                        </div>
                    </div>
                    <div class="maint-field" data-completeness-key="or_document" id="orDocumentField">
                        <label class="maint-field__label text-xs">Official Receipt (OR)</label>
                        <div class="maint-file-zone">
                            <input type="file" name="or_document" accept="image/*,.pdf">
                            <span class="maint-file-zone__name" data-file-hint-for="or_document">No file chosen</span>
                        </div>
                    </div>
                    <div class="maint-field" data-completeness-key="cr_document" id="crDocumentField">
                        <label class="maint-field__label text-xs">Certificate of Registration (CR)</label>
                        <div class="maint-file-zone">
                            <input type="file" name="cr_document" accept="image/*,.pdf">
                            <span class="maint-file-zone__name" data-file-hint-for="cr_document">No file chosen</span>
                        </div>
                    </div>
                    <div class="maint-field">
                        <label class="maint-field__label text-xs">Insurance Document</label>
                        <div class="maint-file-zone">
                            <input type="file" id="addVehicleInsuranceDocInput" name="insurance_document" accept="image/jpeg,image/png,image/gif,image/webp,.pdf,.jpg,.jpeg,.png,.gif,.webp,application/pdf">
                            <span class="maint-file-zone__name" data-file-hint-for="insurance_document">No file chosen</span>
                        </div>
                    </div>
                </div>
            </div>

            @if($errors->any())
                <div class="rounded-md bg-red-50 p-3 text-sm text-red-700">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            </div>
            <div class="maint-modal__footer">
                <button type="button" id="cancelAddVehicleModal" class="maint-btn-cancel">Cancel</button>
                <button type="submit" class="maint-btn-confirm" id="saveAddVehicleBtn">Save</button>
            </div>
        </form>
    </div>
</div>

{{-- Vehicle Status Confirmation Modal --}}
<div id="statusModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-labelledby="statusModalTitle">
    <div class="maint-modal__backdrop" onclick="closeStatusModal()"></div>
    <div class="maint-modal__panel" style="max-width: 28rem;">
        <div class="maint-modal__header">
            <div class="maint-modal__header-top">
                <div>
                    <h3 id="statusModalTitle" class="maint-modal__title">Change Vehicle Status</h3>
                    <p class="maint-modal__subtitle">Please confirm this action.</p>
                    <span class="maint-modal__plate">
                        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
                        <span id="statusModalPlate"></span>
                    </span>
                </div>
                <button type="button" class="maint-modal__close" onclick="closeStatusModal()" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <form id="statusForm" method="POST" onsubmit="
            const btn = document.getElementById('statusModalConfirmBtn');
            if (btn) {
                if (btn.disabled) return false;
                btn.disabled = true;
                btn.classList.add('opacity-75', 'cursor-not-allowed');
                btn.innerHTML = 'Processing...';
            }
        ">
            @csrf
            <div class="maint-modal__body">
                <p id="statusModalMessage" class="text-sm text-gray-700"></p>
            </div>
            <div class="maint-modal__footer">
                <button type="button" onclick="closeStatusModal()" class="maint-btn-cancel">Cancel</button>
                <button type="submit" id="statusModalConfirmBtn" class="maint-btn-confirm">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Confirm
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        const modal = document.getElementById('addVehicleModal');
        const openBtn = document.getElementById('openAddVehicleModal');
        const closeBtn = document.getElementById('closeAddVehicleModal');
        const cancelBtn = document.getElementById('cancelAddVehicleModal');
        const backdrop = document.getElementById('addVehicleBackdrop');

        function openModal() {
            modal.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
            if (typeof renderCompletenessPanel === 'function') {
                renderCompletenessPanel();
            }
        }

        function closeModal() {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        const form = document.getElementById('addVehicleForm');
        const vehicleTypeSelect = document.getElementById('addVehicleTypeSelect');
        const plateNumberField  = document.getElementById('addPlateNumberField');
        const plateNumberInput  = document.getElementById('addPlateNumberInput');
        const completenessBarEl = document.getElementById('addVehicleCompletenessBar');
        const hasValidationErrors = @json($errors->any());

        const registrationLtoFields   = document.getElementById('registrationLtoFields');
        const registrationSectionHint = document.getElementById('registrationSectionHint');
        const documentsSectionHint    = document.getElementById('documentsSectionHint');
        const orDocumentField         = document.getElementById('orDocumentField');
        const crDocumentField         = document.getElementById('crDocumentField');

        const completenessChecks      = @json($vehicleCompletenessChecks ?? []);
        const floaterExcludedKeys     = @json($vehicleCompletenessFloaterExcluded ?? []);
        const invalidRegistrationTokens = ['PENDING', 'N/A', 'NA', 'TBD'];
        const trackedFileFields = ['vehicle_image', 'or_document', 'cr_document', 'insurance_document'];
        const fileSelectionState = { vehicle_image: false, or_document: false, cr_document: false, insurance_document: false };

        function getFileInput(name) {
            return form?.querySelector(`input[type="file"][name="${name}"]`);
        }

        function updateFileHint(input) {
            if (!input) return;
            const hint = form?.querySelector(`[data-file-hint-for="${input.name}"]`);
            if (!hint) return;
            const hasFile = input.files && input.files.length > 0;
            hint.textContent = hasFile ? input.files[0].name : 'No file chosen';
            hint.classList.toggle('maint-file-zone__name--selected', hasFile);
        }

        function syncFileSelectionState(name) {
            const input = getFileInput(name);
            const selected = Boolean(input?.files?.length);
            if (name in fileSelectionState) fileSelectionState[name] = selected;
            updateFileHint(input);
            return selected;
        }

        function resetFileInputs() {
            trackedFileFields.forEach(name => { fileSelectionState[name] = false; });
            form?.querySelectorAll('input[type="file"]').forEach(input => {
                const clone = input.cloneNode(true);
                input.replaceWith(clone);
            });
            form?.querySelectorAll('[data-file-hint-for]').forEach(hint => {
                hint.textContent = 'No file chosen';
                hint.classList.remove('maint-file-zone__name--selected');
            });
        }

        function fileFieldComplete(name) {
            syncFileSelectionState(name);
            return fileSelectionState[name] === true;
        }

        function isFloaterType() {
            return vehicleTypeSelect?.value === 'floater';
        }

        function isValidRegistrationText(value) {
            const trimmed = String(value || '').trim();
            if (!trimmed) return false;
            return !invalidRegistrationTokens.includes(trimmed.toUpperCase());
        }

        function readFormStatus() {
            if (!form) return {};
            const getValue = name => form.querySelector(`[name="${name}"]`)?.value ?? '';
            const isFloater = isFloaterType();
            
            const status = {
                plate_number: Boolean(String(getValue('plate_number')).trim()) || isFloater,
                specific_vehicle_type: Boolean(String(getValue('specific_vehicle_type')).trim()),
                classification_model: Boolean(String(getValue('classification_model')).trim()),
                assigned_to: Boolean(String(getValue('assigned_to')).trim()),
                vehicle_image: fileFieldComplete('vehicle_image'),
                registration_number: isFloater
                    ? true
                    : (isValidRegistrationText(getValue('or_number')) || isValidRegistrationText(getValue('cr_number'))),
                issue_date: isFloater ? true : Boolean(String(getValue('registration_issue_date')).trim()),
                expiry_date: isFloater ? true : Boolean(String(getValue('registration_expiry_date')).trim()),
                or_document: isFloater ? true : fileFieldComplete('or_document'),
                cr_document: isFloater ? true : fileFieldComplete('cr_document'),
                insurance_provider: Boolean(String(getValue('insurance_provider')).trim()),
                insurance_policy_number: Boolean(String(getValue('insurance_policy_number')).trim()),
                insurance_issue_date: Boolean(String(getValue('insurance_issue_date')).trim()),
                insurance_expiry_date: Boolean(String(getValue('insurance_expiry_date')).trim()),
                insurance_document: fileFieldComplete('insurance_document'),
            };

            return status;
        }

        function buildCompletenessResult(status, isFloater) {
            const missing = [];
            let applicable = 0, complete = 0;
            Object.keys(completenessChecks).forEach(key => {
                if (isFloater && floaterExcludedKeys.includes(key)) return;
                applicable++;
                if (status[key]) complete++;
                else missing.push({ key, label: completenessChecks[key].label, group: completenessChecks[key].group });
            });
            const percent = applicable > 0 ? Math.round((complete / applicable) * 100) : 100;
            return { percent, is_complete: missing.length === 0, missing };
        }

        function getCompletenessBarClass(percent, isComplete) {
            if (isComplete) return 'reg-complete__bar--success';
            if (percent >= 50) return 'reg-complete__bar--warn';
            return 'reg-complete__bar--danger';
        }

        function renderCompletenessPanel() {
            const isFloater = isFloaterType();
            const data = buildCompletenessResult(readFormStatus(), isFloater);
            const barClass = getCompletenessBarClass(data.percent, data.is_complete);
            if (completenessBarEl) {
                completenessBarEl.style.width = `${data.percent}%`;
                completenessBarEl.className = `reg-complete__bar ${barClass}`;
            }
        }

        function clearFileField(name) {
            fileSelectionState[name] = false;
            const input = getFileInput(name);
            if (input) { const clone = input.cloneNode(true); input.replaceWith(clone); }
            const hint = form?.querySelector(`[data-file-hint-for="${name}"]`);
            if (hint) { hint.textContent = 'No file chosen'; hint.classList.remove('maint-file-zone__name--selected'); }
        }

        function toggleRegistrationFields() {
            const isFloater = isFloaterType();

            // Plate number visibility
            if (plateNumberField) {
                plateNumberField.classList.toggle('hidden', isFloater);
            }
            if (plateNumberInput) {
                plateNumberInput.required = !isFloater;
                if (isFloater) plateNumberInput.value = '';
            }

            // Registration fields
            if (registrationLtoFields) {
                registrationLtoFields.classList.toggle('hidden', isFloater);
                registrationLtoFields.querySelectorAll('input:not([type="file"])').forEach(input => {
                    input.disabled = isFloater;
                    if (isFloater) input.value = '';
                });
            }

            // OR/CR document fields
            if (orDocumentField) orDocumentField.classList.toggle('hidden', isFloater);
            if (crDocumentField) crDocumentField.classList.toggle('hidden', isFloater);

            if (isFloater) {
                clearFileField('or_document');
                clearFileField('cr_document');
            }

            if (registrationSectionHint) {
                registrationSectionHint.innerHTML = isFloater
                    ? 'Floaters / Heavy Equipment do not require LTO registration.'
                    : 'Required for non-floater vehicles. No payment here—record renewal fees under <strong>Registrations</strong> in the sidebar.';
            }
            if (documentsSectionHint) {
                documentsSectionHint.textContent = isFloater
                    ? 'Only a vehicle photo is required for floaters. Insurance document is optional.'
                    : 'Vehicle photo and registration document are required for non-floater vehicles. Insurance document is optional.';
            }

            renderCompletenessPanel();
        }

        function resetAddVehicleForm() {
            if (!form) return;
            form.reset();
            resetFileInputs();
            form.querySelectorAll('.maint-field--invalid').forEach(el => el.classList.remove('maint-field--invalid'));
            if (vehicleTypeSelect) vehicleTypeSelect.value = 'motorcycle';
            toggleRegistrationFields();
        }

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) closeModal();
        });

        if (vehicleTypeSelect) {
            vehicleTypeSelect.addEventListener('change', toggleRegistrationFields);
            toggleRegistrationFields();
        }

        if (form) {
            form.addEventListener('submit', function (e) {
                const submitBtn = document.getElementById('saveAddVehicleBtn');
                if (submitBtn) {
                    if (submitBtn.disabled) {
                        e.preventDefault();
                        return;
                    }
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = 'Saving...';
                    submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
                }
                trackedFileFields.forEach(name => syncFileSelectionState(name));
            });
            
            // Comprehensive event listeners for progress bar updates
            form.addEventListener('change', function (e) {
                const target = e.target;
                if (target.type === 'file') {
                    syncFileSelectionState(target.name);
                    target.closest('[data-completeness-key]')?.classList.remove('maint-field--invalid');
                    renderCompletenessPanel();
                    return;
                }
                if (target.matches('input, textarea, select')) {
                    target.closest('[data-completeness-key]')?.classList.remove('maint-field--invalid');
                    renderCompletenessPanel();
                }
            });
            
            form.addEventListener('input', function (e) {
                if (e.target.type === 'file') return;
                if (e.target.matches('input, textarea, select')) {
                    e.target.closest('[data-completeness-key]')?.classList.remove('maint-field--invalid');
                    renderCompletenessPanel();
                }
            });
            
            // Specific listeners for date inputs (they may need explicit 'input' event)
            const dateInputs = form.querySelectorAll('input[type="date"]');
            dateInputs.forEach(input => {
                input.addEventListener('change', renderCompletenessPanel);
                input.addEventListener('input', renderCompletenessPanel);
            });
            
            // Specific listeners for select dropdowns
            const selects = form.querySelectorAll('select');
            selects.forEach(select => {
                select.addEventListener('change', renderCompletenessPanel);
            });
            
            // Specific listeners for text/email inputs
            const textInputs = form.querySelectorAll('input[type="text"]');
            textInputs.forEach(input => {
                input.addEventListener('input', renderCompletenessPanel);
                input.addEventListener('change', renderCompletenessPanel);
            });
        }

        if (openBtn) {
            openBtn.addEventListener('click', function () {
                if (!hasValidationErrors) resetAddVehicleForm();
                openModal();
            });
        }
        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function () {
                resetAddVehicleForm();
                closeModal();
            });
        }
        if (backdrop) backdrop.addEventListener('click', closeModal);

        @if($errors->any())
            toggleRegistrationFields();
            openModal();
        @else
            renderCompletenessPanel();
        @endif
    })();

    // Vehicle status confirmation modal
    function openStatusModal(actionUrl, plate, newStatus) {
        const modal = document.getElementById('statusModal');
        const form  = document.getElementById('statusForm');
        const msg   = document.getElementById('statusModalMessage');
        const confirmBtn = document.getElementById('statusModalConfirmBtn');

        form.action = actionUrl;
        document.getElementById('statusModalPlate').textContent = plate;

        if (newStatus === 'unserviceable') {
            document.getElementById('statusModalTitle').textContent = 'Mark as Unserviceable';
            msg.innerHTML = `Are you sure you want to mark <strong>${plate}</strong> as <span style="color:#dc2626;font-weight:600;">Unserviceable</span>? This will flag the vehicle as out of service.`;
            confirmBtn.style.background = '#dc2626';
        } else {
            document.getElementById('statusModalTitle').textContent = 'Mark as Serviceable';
            msg.innerHTML = `Are you sure you want to mark <strong>${plate}</strong> as <span style="color:#059669;font-weight:600;">Serviceable</span>? This will mark the vehicle as ready for use.`;
            confirmBtn.style.background = '';
        }

        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeStatusModal() {
        document.getElementById('statusModal').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeStatusModal();
    });
</script>
@include('vehicles._managed_option_script')
@endsection
