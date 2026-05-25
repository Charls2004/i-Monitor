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
</style>
@endsection

@section('content')
<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Vehicles Directory</h2>
        <p class="text-sm text-gray-500 mt-1">Manage fleet vehicles, classifications, and view statuses.</p>
    </div>

    <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto items-stretch sm:items-center">
        <form method="GET" action="{{ route('vehicles.index') }}" class="flex flex-col sm:flex-row gap-3 flex-1">
            <div class="relative">
                <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search plate or ID..." class="w-full sm:w-64 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm pl-10 px-3 py-2 border">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
            </div>

            <select name="sort" onchange="this.form.submit()" class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border bg-white">
                <option value="latest" {{ ($sort ?? '') == 'latest' ? 'selected' : '' }}>Latest Added</option>
                <option value="plate_number" {{ ($sort ?? '') == 'plate_number' ? 'selected' : '' }}>Sort by Plate</option>
                <option value="vehicle_type" {{ ($sort ?? '') == 'vehicle_type' ? 'selected' : '' }}>Sort by Type</option>
                <option value="classification_model" {{ ($sort ?? '') == 'classification_model' ? 'selected' : '' }}>Sort by Model</option>
                <option value="assigned_to" {{ ($sort ?? '') == 'assigned_to' ? 'selected' : '' }}>Sort by Department</option>
                <option value="registration" {{ ($sort ?? '') == 'registration' ? 'selected' : '' }}>Registration Expiry</option>
                <option value="insurance" {{ ($sort ?? '') == 'insurance' ? 'selected' : '' }}>Insurance Expiry</option>
            </select>

            @if($search ?? false)
                <a href="{{ route('vehicles.index') }}" class="inline-flex items-center justify-center px-3 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">Clear</a>
            @endif

            <button type="submit" class="maint-search-btn inline-flex items-center justify-center px-3 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white">Search</button>
        </form>

        <button type="button" id="openAddVehicleModal" class="maint-btn-inline whitespace-nowrap">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Add New Vehicle
        </button>
    </div>
</div>

<div class="maint-table-card mb-8">
    <div class="maint-table-card__header">
        <h3>Active Fleet Vehicles</h3>
        <span class="maint-badge maint-badge--success">{{ $activeVehicles->count() }} active</span>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead>
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">QR Code</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @foreach($activeVehicles as $vehicle)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center"><div class="flex-shrink-0 h-10 w-10 bg-gray-100 rounded flex items-center justify-center overflow-hidden">
                                    @if($vehicle->image_url)
                                        <img src="{{ $vehicle->image_url }}" alt="" class="h-10 w-10 object-cover">
                                    @else
                                        <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                    @endif
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-900">{{ $vehicle->plate_number }}</div><div class="text-sm text-gray-500">{{ $vehicle->classification_model }} &bull; {{ ucfirst(str_replace('_', ' ', $vehicle->vehicle_type)) }}</div></div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="maint-badge maint-badge--success">
                                Serviceable
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            @if($vehicle->qr_code_url)
                                <img src="{{ $vehicle->qr_code_url }}" alt="QR code for {{ $vehicle->plate_number }}" class="h-10 w-10 mx-auto inline-block border border-gray-200 p-0.5 rounded bg-white object-contain" loading="lazy">
                            @else
                                <span class="text-xs text-gray-400">No QR</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium vehicle-actions-cell">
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
                        <td colspan="4" class="px-6 py-8 text-center text-gray-500 text-sm">
                            No active vehicles found.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

<div class="maint-table-card opacity-90">
    <div class="maint-table-card__header bg-gray-50 border-b border-gray-200">
        <h3 class="text-gray-700">Archived (Unserviceable) Vehicles</h3>
        <span class="maint-badge maint-badge--danger">{{ $archivedVehicles->count() }} archived</span>
    </div>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle</th>
                    <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th scope="col" class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">QR Code</th>
                    <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200 text-gray-500">
                @foreach($archivedVehicles as $vehicle)
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center"><div class="flex-shrink-0 h-10 w-10 bg-gray-100 rounded flex items-center justify-center overflow-hidden grayscale">
                                    @if($vehicle->image_url)
                                        <img src="{{ $vehicle->image_url }}" alt="" class="h-10 w-10 object-cover">
                                    @else
                                        <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                    @endif
                                </div>
                                <div class="ml-4">
                                    <div class="text-sm font-medium text-gray-700">{{ $vehicle->plate_number }}</div><div class="text-sm text-gray-400">{{ $vehicle->classification_model }} &bull; {{ ucfirst(str_replace('_', ' ', $vehicle->vehicle_type)) }}</div></div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="maint-badge maint-badge--danger">
                                Unserviceable
                            </span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-center">
                            @if($vehicle->qr_code_url)
                                <img src="{{ $vehicle->qr_code_url }}" alt="QR code for {{ $vehicle->plate_number }}" class="h-10 w-10 mx-auto inline-block border border-gray-200 p-0.5 rounded bg-gray-50 object-contain grayscale" loading="lazy">
                            @else
                                <span class="text-xs text-gray-400">No QR</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium vehicle-actions-cell">
                            <div class="vehicle-actions maint-row-actions">
                                <button type="button"
                                    class="maint-icon-btn maint-icon-btn--serviceable"
                                    title="Restore (Mark serviceable)"
                                    aria-label="Mark {{ $vehicle->plate_number }} serviceable"
                                    onclick="openStatusModal(
                                        '{{ route('vehicles.mark-serviceable', $vehicle) }}',
                                        '{{ $vehicle->plate_number }}',
                                        'serviceable'
                                    )">
                                    @include('partials.action-icons', ['name' => 'serviceable'])
                                </button>
                                <a href="{{ route('vehicles.edit', $vehicle) }}" class="maint-icon-btn maint-icon-btn--edit" title="Edit vehicle" aria-label="Edit {{ $vehicle->plate_number }}">@include('partials.action-icons', ['name' => 'edit'])</a>
                                <a href="{{ route('vehicle.profile', $vehicle) }}" class="maint-icon-btn maint-icon-btn--view" title="View profile" aria-label="Profile {{ $vehicle->plate_number }}">@include('partials.action-icons', ['name' => 'view'])</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
                @if($archivedVehicles->isEmpty())
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-gray-400 text-sm">
                            No archived vehicles.
                        </td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

<div id="addVehicleModal" class="maint-modal hidden" role="dialog" aria-modal="true" aria-labelledby="addVehicleTitle">
    <div class="maint-modal__backdrop" id="addVehicleBackdrop"></div>
    <div class="maint-modal__panel" style="max-width: 36rem;">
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

            <div class="maint-field">
                <label class="maint-field__label">Plate Number <span class="text-red-500">*</span></label>
                <div class="maint-field__box"><input type="text" name="plate_number" value="{{ old('plate_number') }}" required></div>
            </div>

            <div class="maint-field">
                <label class="maint-field__label">Vehicle Type <span class="text-red-500">*</span></label>
                <div class="maint-field__box maint-field__box--plain">
                <select name="vehicle_type" required>
                    <option value="motorcycle" {{ old('vehicle_type') === 'motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                    <option value="four_wheels" {{ old('vehicle_type') === 'four_wheels' ? 'selected' : '' }}>Four Wheels</option>
                    <option value="floater" {{ old('vehicle_type') === 'floater' ? 'selected' : '' }}>Floater</option>
                </select>
                </div>
            </div>

            <div class="maint-field" data-completeness-key="classification_model">
                <label class="maint-field__label">Classification / Model <span class="text-red-500">*</span></label>
                <div class="maint-field__box"><input type="text" name="classification_model" value="{{ old('classification_model') }}" required></div>
            </div>

            <div class="maint-field" data-completeness-key="assigned_to">
                <label class="maint-field__label">Assigned To <span class="text-red-500">*</span></label>
                <div class="maint-field__box"><input type="text" name="assigned_to" value="{{ old('assigned_to') }}" required></div>
            </div>

            <div class="maint-field">
                <label class="maint-field__label">Status <span class="text-red-500">*</span></label>
                <div class="maint-field__box maint-field__box--plain">
                <select name="status" required>
                    <option value="serviceable" {{ old('status', 'serviceable') === 'serviceable' ? 'selected' : '' }}>Serviceable</option>
                    <option value="unserviceable" {{ old('status') === 'unserviceable' ? 'selected' : '' }}>Unserviceable</option>
                </select>
                </div>
            </div>

            <div class="maint-field">
                <label class="maint-field__label">Specifications</label>
                <div class="maint-field__box"><textarea name="specifications" rows="2">{{ old('specifications') }}</textarea></div>
            </div>

            <div id="registrationInsuranceDates" class="maint-form-section">
                <p class="maint-form-section__title">LTO Registration (OR / CR)</p>
                <p class="maint-form-section__hint" id="registrationSectionHint">Required for non-floater vehicles. No payment here—record renewal fees under <strong>Registrations</strong> in the sidebar.</p>

                <div id="registrationLtoFields" class="space-y-4">
                    <div class="maint-field-row-2">
                        <div class="maint-field" data-completeness-key="or_number">
                            <label class="maint-field__label">OR Number <span class="text-red-500">*</span></label>
                            <div class="maint-field__box"><input type="text" name="or_number" value="{{ old('or_number') }}" placeholder="Official Receipt No." required></div>
                        </div>
                        <div class="maint-field" data-completeness-key="cr_number">
                            <label class="maint-field__label">CR Number <span class="text-red-500">*</span></label>
                            <div class="maint-field__box"><input type="text" name="cr_number" value="{{ old('cr_number') }}" placeholder="Certificate of Registration No." required></div>
                        </div>
                    </div>
                    <div id="registrationDateFields" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="maint-field" data-completeness-key="issue_date">
                            <label class="maint-field__label">Registration Issue Date <span class="text-red-500">*</span></label>
                            <div class="maint-field__box"><input type="date" name="registration_issue_date" value="{{ old('registration_issue_date') }}" required></div>
                        </div>
                        <div class="maint-field" data-completeness-key="expiry_date">
                            <label class="maint-field__label">Registration Due Date <span class="text-red-500">*</span></label>
                            <div class="maint-field__box"><input type="date" name="registration_expiry_date" value="{{ old('registration_expiry_date') }}" required></div>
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
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="maint-field">
                            <label class="maint-field__label">Insurance Issue Date</label>
                            <div class="maint-field__box"><input type="date" name="insurance_issue_date" value="{{ old('insurance_issue_date') }}"></div>
                        </div>
                        <div class="maint-field">
                            <label class="maint-field__label">Insurance Due Date</label>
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
                    <div class="maint-field" data-completeness-key="or_document">
                        <label class="maint-field__label text-xs">OR Document</label>
                        <div class="maint-file-zone">
                            <input type="file" id="addVehicleOrDocInput" name="or_document" accept="image/jpeg,image/png,image/gif,image/webp,.pdf,.jpg,.jpeg,.png,.gif,.webp,application/pdf">
                            <span class="maint-file-zone__name" data-file-hint-for="or_document">No file chosen</span>
                        </div>
                    </div>
                    <div class="maint-field" data-completeness-key="cr_document">
                        <label class="maint-field__label text-xs">CR Document</label>
                        <div class="maint-file-zone">
                            <input type="file" id="addVehicleCrDocInput" name="cr_document" accept="image/jpeg,image/png,image/gif,image/webp,.pdf,.jpg,.jpeg,.png,.gif,.webp,application/pdf">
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
        <form id="statusForm" method="POST">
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
        const completenessPanel = document.getElementById('addVehicleCompletenessPanel');
        const vehicleTypeSelect = document.querySelector('#addVehicleModal select[name="vehicle_type"]');
        const saveBtn = document.getElementById('saveAddVehicleBtn');
        const completenessPercentEl = document.getElementById('addVehicleCompletenessPercent');
        const completenessBarEl = document.getElementById('addVehicleCompletenessBar');
        const hasValidationErrors = @json($errors->any());

        function resetAddVehicleForm() {
            if (!form) return;
            form.reset();
            resetFileInputs();
            form.querySelectorAll('.maint-field--invalid').forEach((el) => el.classList.remove('maint-field--invalid'));
            if (vehicleTypeSelect) {
                vehicleTypeSelect.value = 'motorcycle';
            }
            toggleRegistrationFields();
        }



        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });

        const registrationLtoFields = document.getElementById('registrationLtoFields');
        const registrationSectionHint = document.getElementById('registrationSectionHint');
        const documentsSectionHint = document.getElementById('documentsSectionHint');

        const completenessChecks = @json($vehicleCompletenessChecks ?? []);
        const floaterExcludedKeys = @json($vehicleCompletenessFloaterExcluded ?? []);
        const invalidRegistrationTokens = ['PENDING', 'N/A', 'NA', 'TBD'];
        const trackedFileFields = ['vehicle_image', 'or_document', 'cr_document'];
        const fileSelectionState = {
            vehicle_image: false,
            or_document: false,
            cr_document: false,
        };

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
            if (name in fileSelectionState) {
                fileSelectionState[name] = selected;
            }
            updateFileHint(input);
            return selected;
        }

        function resetFileInputs() {
            trackedFileFields.forEach((name) => {
                fileSelectionState[name] = false;
            });
            form?.querySelectorAll('input[type="file"]').forEach((input) => {
                const clone = input.cloneNode(true);
                input.replaceWith(clone);
            });
            form?.querySelectorAll('[data-file-hint-for]').forEach((hint) => {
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
            const formEl = form;
            if (!formEl) return {};

            const getValue = (name) => formEl.querySelector(`[name="${name}"]`)?.value ?? '';
            return {
                classification_model: Boolean(String(getValue('classification_model')).trim()),
                assigned_to: Boolean(String(getValue('assigned_to')).trim()),
                vehicle_image: fileFieldComplete('vehicle_image'),
                or_number: isValidRegistrationText(getValue('or_number')),
                cr_number: isValidRegistrationText(getValue('cr_number')),
                issue_date: Boolean(String(getValue('registration_issue_date')).trim()),
                expiry_date: Boolean(String(getValue('registration_expiry_date')).trim()),
                or_document: fileFieldComplete('or_document'),
                cr_document: fileFieldComplete('cr_document'),
            };
        }

        function buildCompletenessResult(status, isFloater) {
            const missing = [];
            let applicable = 0;
            let complete = 0;

            Object.keys(completenessChecks).forEach((key) => {
                if (isFloater && floaterExcludedKeys.includes(key)) return;
                applicable++;
                if (status[key]) {
                    complete++;
                } else {
                    missing.push({
                        key,
                        label: completenessChecks[key].label,
                        group: completenessChecks[key].group,
                    });
                }
            });

            const percent = applicable > 0 ? Math.round((complete / applicable) * 100) : 100;

            return {
                percent,
                is_complete: missing.length === 0,
                missing,
            };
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

            if (completenessPercentEl) {
                completenessPercentEl.textContent = `${data.percent}%`;
                completenessPercentEl.classList.toggle('text-emerald-700', data.is_complete);
                completenessPercentEl.classList.toggle('text-amber-700', !data.is_complete);
            }
            if (completenessBarEl) {
                completenessBarEl.style.width = `${data.percent}%`;
                completenessBarEl.className = `reg-complete__bar ${barClass}`;
            }
        }

        function clearFileField(name) {
            fileSelectionState[name] = false;
            const input = getFileInput(name);
            if (input) {
                const clone = input.cloneNode(true);
                input.replaceWith(clone);
            }
            const hint = form?.querySelector(`[data-file-hint-for="${name}"]`);
            if (hint) {
                hint.textContent = 'No file chosen';
                hint.classList.remove('maint-file-zone__name--selected');
            }
        }

        function toggleRegistrationFields() {
            const isFloater = isFloaterType();
            if (registrationLtoFields) {
                registrationLtoFields.classList.toggle('hidden', isFloater);
                registrationLtoFields.querySelectorAll('input:not([type="file"])').forEach((input) => {
                    input.disabled = isFloater;
                    if (isFloater) input.value = '';
                });
            }
            if (isFloater) {
                clearFileField('or_document');
                clearFileField('cr_document');
            }
            if (registrationSectionHint) {
                registrationSectionHint.innerHTML = isFloater
                    ? 'Floaters do not require LTO registration.'
                    : 'Required for non-floater vehicles. No payment here—record renewal fees under <strong>Registrations</strong> in the sidebar.';
            }
            if (documentsSectionHint) {
                documentsSectionHint.textContent = isFloater
                    ? 'Only a vehicle photo is required for floaters. Insurance document is optional.'
                    : 'Vehicle photo, OR, and CR are required for non-floater vehicles. Insurance document is optional.';
            }
            renderCompletenessPanel();
        }

        function highlightMissingFields(missingKeys) {
            if (!form) return;
            form.querySelectorAll('.maint-field--invalid').forEach((el) => el.classList.remove('maint-field--invalid'));
            missingKeys.forEach((key) => {
                const field = form.querySelector(`[data-completeness-key="${key}"]`);
                if (field) field.classList.add('maint-field--invalid');
            });
            form.querySelector('.maint-field--invalid')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        if (vehicleTypeSelect) {
            vehicleTypeSelect.addEventListener('change', toggleRegistrationFields);
            toggleRegistrationFields();
        }

        if (form) {
            form.addEventListener('submit', function (e) {
                trackedFileFields.forEach((name) => syncFileSelectionState(name));
                const data = buildCompletenessResult(readFormStatus(), isFloaterType());

                if (!form.checkValidity()) {
                    return; // Let native HTML5 validation show the errors
                }
            });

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
        }

        if (openBtn) {
            openBtn.addEventListener('click', function () {
                if (!hasValidationErrors) {
                    resetAddVehicleForm();
                }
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
@endsection
