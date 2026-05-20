@extends('layouts.app')
@section('title', 'Vehicles')

@section('page_css')
<style>
    #addVehicleModal {
        position: fixed;
        inset: 0;
        z-index: 99999;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(8px);
        padding: 1rem;
    }
    #addVehicleModal.hidden {
        display: none;
    }
    .add-vehicle-panel {
        background: #fff;
        border-radius: 1rem;
        width: 100%;
        max-width: 32rem;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        animation: modalPopIn 0.2s cubic-bezier(0.34, 1.2, 0.64, 1);
    }
    .add-vehicle-panel header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 1rem 1.25rem;
        border-bottom: 1px solid #e5e7eb;
        background: #f9fafb;
        border-radius: 1rem 1rem 0 0;
        position: sticky;
        top: 0;
        z-index: 1;
    }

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

            <button type="submit" class="inline-flex items-center justify-center px-3 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">Search</button>
        </form>

        <button type="button" id="openAddVehicleModal" class="inline-flex items-center justify-center gap-2 px-4 py-2 border border-transparent shadow-sm text-sm font-semibold rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 whitespace-nowrap">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Add New Vehicle
        </button>
    </div>
</div>

<div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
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
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $vehicle->status === 'serviceable' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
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
                                <a href="{{ route('vehicles.edit', $vehicle) }}" class="vehicle-actions__link vehicle-actions__link--edit">Edit</a>
                                <a href="{{ route('vehicle.profile', $vehicle) }}" class="vehicle-actions__link vehicle-actions__link--profile">Profile</a>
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

<div id="addVehicleModal" class="hidden" role="dialog" aria-modal="true" aria-labelledby="addVehicleTitle">
    <div class="absolute inset-0" id="addVehicleBackdrop"></div>
    <div class="add-vehicle-panel relative z-10">
        <header>
            <h3 id="addVehicleTitle" class="font-semibold text-gray-900">Add New Vehicle</h3>
            <button type="button" id="closeAddVehicleModal" class="text-gray-400 hover:text-gray-600 p-1 rounded-md" aria-label="Close">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </header>
        <form method="POST" action="{{ route('vehicles.store') }}" enctype="multipart/form-data" class="p-4 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700">Plate Number</label>
                <input type="text" name="plate_number" value="{{ old('plate_number') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Vehicle Type</label>
                <select name="vehicle_type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    <option value="motorcycle" {{ old('vehicle_type') === 'motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                    <option value="four_wheels" {{ old('vehicle_type') === 'four_wheels' ? 'selected' : '' }}>Four Wheels</option>
                    <option value="floater" {{ old('vehicle_type') === 'floater' ? 'selected' : '' }}>Floater</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Classification / Model</label>
                <input type="text" name="classification_model" value="{{ old('classification_model') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Assigned To</label>
                <input type="text" name="assigned_to" value="{{ old('assigned_to') }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Status</label>
                <select name="status" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    <option value="serviceable" {{ old('status', 'serviceable') === 'serviceable' ? 'selected' : '' }}>Serviceable</option>
                    <option value="unserviceable" {{ old('status') === 'unserviceable' ? 'selected' : '' }}>Unserviceable</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Specifications</label>
                <textarea name="specifications" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">{{ old('specifications') }}</textarea>
            </div>

            <div id="registrationInsuranceDates" class="border-t border-gray-200 pt-4 space-y-4">
                <h4 class="text-sm font-semibold text-gray-800">Registration &amp; Insurance Due Dates</h4>
                <p class="text-xs text-gray-500 -mt-2">Optional. Used for renewal reminders. Complete OR/CR and policy details later on the Registrations and Insurances pages.</p>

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

            <div class="border-t border-gray-200 pt-4">
                <h4 class="text-sm font-semibold text-gray-800 mb-3">Upload Documents</h4>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Vehicle Image</label>
                        <input type="file" name="vehicle_image" accept="image/*" class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">OR Document</label>
                        <input type="file" name="or_document" accept="image/*,.pdf" class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">CR Document</label>
                        <input type="file" name="cr_document" accept="image/*,.pdf" class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">LTO Registration</label>
                        <input type="file" name="lto_document" accept="image/*,.pdf" class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">Insurance Document</label>
                        <input type="file" name="insurance_document" accept="image/*,.pdf" class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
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

            <div class="flex gap-3 pt-2 sticky bottom-0 bg-white pb-1">
                <button type="button" id="cancelAddVehicleModal" class="flex-1 py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">Cancel</button>
                <button type="submit" class="flex-1 py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700">Save Vehicle</button>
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
