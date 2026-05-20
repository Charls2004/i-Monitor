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

    .btn-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 7.5rem;
        padding: 0.375rem 0.75rem;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.25;
        border-radius: 0.375rem;
        border: 1px solid transparent;
        cursor: pointer;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }

    .btn-status--unserviceable {
        color: #fff;
        background-color: #dc2626;
        border-color: #b91c1c;
    }

    .btn-status--unserviceable:hover {
        background-color: #b91c1c;
    }

    .btn-status--serviceable {
        color: #fff;
        background-color: #16a34a;
        border-color: #15803d;
    }

    .btn-status--serviceable:hover {
        background-color: #15803d;
    }

    .vehicle-actions__link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 1.875rem;
        padding: 0 0.35rem;
        font-size: 0.875rem;
        font-weight: 500;
        line-height: 1.25;
        white-space: nowrap;
        text-decoration: none;
    }

    .vehicle-actions__link--edit {
        color: #4f46e5;
    }

    .vehicle-actions__link--edit:hover {
        color: #3730a3;
    }

    .vehicle-actions__link--profile {
        color: #2563eb;
    }

    .vehicle-actions__link--profile:hover {
        color: #1d4ed8;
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

<div class="maint-table-card">
    <div class="maint-table-card__header">
        <h3>Fleet Vehicles</h3>
        <span class="maint-badge maint-badge--info">{{ $vehicles->count() }} listed</span>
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
                @foreach($vehicles as $vehicle)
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
                            <span class="maint-badge {{ $vehicle->status === 'serviceable' ? 'maint-badge--success' : 'maint-badge--danger' }}">
                                {{ ucfirst($vehicle->status) }}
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
                            <div class="vehicle-actions">
                                @if ($vehicle->status === 'serviceable')
                                    <form method="POST" action="{{ route('vehicles.mark-unserviceable', $vehicle) }}" onsubmit="return confirm('Mark {{ $vehicle->plate_number }} as unserviceable?');">
                                        @csrf
                                        <button type="submit" class="btn-status btn-status--unserviceable">
                                            Mark Unserviceable
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('vehicles.mark-serviceable', $vehicle) }}" onsubmit="return confirm('Mark {{ $vehicle->plate_number }} as serviceable?');">
                                        @csrf
                                        <button type="submit" class="btn-status btn-status--serviceable">
                                            Mark Serviceable
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route('vehicles.edit', $vehicle) }}" class="maint-btn-action">Edit</a>
                                <a href="{{ route('vehicle.profile', $vehicle) }}" class="maint-btn-excel">Profile</a>
                            </div>
                        </td>
                    </tr>
                @endforeach
                @if($vehicles->isEmpty())
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-gray-500 text-sm">
                            No vehicles found. Click <strong>Add Vehicle</strong> to register one.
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
                <div>
                    <h3 id="addVehicleTitle" class="maint-modal__title">Add New Vehicle</h3>
                    <p class="maint-modal__subtitle">Register a vehicle and optional documents.</p>
                </div>
                <button type="button" id="closeAddVehicleModal" class="maint-modal__close" aria-label="Close">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        <form method="POST" action="{{ route('vehicles.store') }}" enctype="multipart/form-data">
            <div class="maint-modal__body" style="max-height: 60vh; overflow-y: auto;">
            @csrf
            <div class="maint-field">
                <label class="maint-field__label">Plate Number</label>
                <div class="maint-field__box"><input type="text" name="plate_number" value="{{ old('plate_number') }}" required></div>
            </div>

            <div class="maint-field">
                <label class="maint-field__label">Vehicle Type</label>
                <div class="maint-field__box maint-field__box--plain">
                <select name="vehicle_type" required>
                    <option value="motorcycle" {{ old('vehicle_type') === 'motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                    <option value="four_wheels" {{ old('vehicle_type') === 'four_wheels' ? 'selected' : '' }}>Four Wheels</option>
                    <option value="floater" {{ old('vehicle_type') === 'floater' ? 'selected' : '' }}>Floater</option>
                </select>
                </div>
            </div>

            <div class="maint-field">
                <label class="maint-field__label">Classification / Model</label>
                <div class="maint-field__box"><input type="text" name="classification_model" value="{{ old('classification_model') }}" required></div>
            </div>

            <div class="maint-field">
                <label class="maint-field__label">Assigned To</label>
                <div class="maint-field__box"><input type="text" name="assigned_to" value="{{ old('assigned_to') }}" required></div>
            </div>

            <div class="maint-field">
                <label class="maint-field__label">Status</label>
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
                <p class="maint-form-section__title">Registration &amp; Insurance Due Dates</p>
                <p class="maint-form-section__hint">Optional. Used for renewal reminders.</p>

                <div id="registrationDateFields" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Registration Issue Date</label>
                        <input type="date" name="registration_issue_date" value="{{ old('registration_issue_date') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Registration Due Date</label>
                        <input type="date" name="registration_expiry_date" value="{{ old('registration_expiry_date') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Insurance Issue Date</label>
                        <input type="date" name="insurance_issue_date" value="{{ old('insurance_issue_date') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Insurance Due Date</label>
                        <input type="date" name="insurance_expiry_date" value="{{ old('insurance_expiry_date') }}" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    </div>
                </div>
            </div>

            <div class="maint-form-section">
                <p class="maint-form-section__title">Upload Documents</p>
                <div class="space-y-3">
                    <div class="maint-file-zone"><input type="file" name="vehicle_image" accept="image/*"></div>
                    <div class="maint-file-zone"><input type="file" name="or_document" accept="image/*,.pdf"></div>
                    <div class="maint-file-zone"><input type="file" name="cr_document" accept="image/*,.pdf"></div>
                    <div class="maint-file-zone"><input type="file" name="lto_document" accept="image/*,.pdf"></div>
                    <div class="maint-file-zone"><input type="file" name="insurance_document" accept="image/*,.pdf"></div>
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
                <button type="submit" class="maint-btn-confirm">Save Vehicle</button>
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
        }

        function closeModal() {
            modal.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        if (openBtn) openBtn.addEventListener('click', openModal);
        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
        if (backdrop) backdrop.addEventListener('click', closeModal);

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
                closeModal();
            }
        });

        @if($errors->any())
            openModal();
        @endif

        const vehicleTypeSelect = document.querySelector('#addVehicleModal select[name="vehicle_type"]');
        const registrationDateFields = document.getElementById('registrationDateFields');

        function toggleRegistrationDates() {
            if (!vehicleTypeSelect || !registrationDateFields) return;
            const isFloater = vehicleTypeSelect.value === 'floater';
            registrationDateFields.classList.toggle('hidden', isFloater);
            registrationDateFields.querySelectorAll('input').forEach((input) => {
                input.disabled = isFloater;
                if (isFloater) input.value = '';
            });
        }

        if (vehicleTypeSelect) {
            vehicleTypeSelect.addEventListener('change', toggleRegistrationDates);
            toggleRegistrationDates();
        }
    })();
</script>
@endsection
