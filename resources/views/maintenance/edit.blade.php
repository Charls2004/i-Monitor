@extends('layouts.app')
@section('title', 'Edit Maintenance')

@section('content')
<div class="mb-6">
    <div class="flex items-center space-x-2 text-sm text-gray-500">
        <a href="{{ route('maintenance.index') }}" class="hover:text-gray-900">Maintenance</a>
        <span>&rsaquo;</span>
        <span class="text-gray-900 font-medium">Edit Record</span>
    </div>
    <h2 class="text-2xl font-bold text-gray-900 mt-2">Update Maintenance: {{ $maintenance->vehicle->vehicle_display_identifier ?? 'Unknown' }}</h2>
</div>

<div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden w-full">
    <form method="POST" action="{{ route('maintenance.update', $maintenance) }}" enctype="multipart/form-data" class="p-6 space-y-6">
        @csrf
        @method('PUT')
        
        <div class="grid grid-cols-2 gap-4 border-b border-gray-200 pb-6">
            <div>
                <label class="block text-sm font-medium text-gray-700">Date</label>
                <input type="date" name="maintenance_date" value="{{ $maintenance->maintenance_date }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700">Total Cost</label>
                <input type="number" step="0.01" name="total_cost" value="{{ $maintenance->total_cost }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>

            <div class="col-span-2">
                <label class="block text-sm font-medium text-gray-700">Inspection Type</label>
                <select name="inspection_type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    <option value="pre_inspection" {{ $maintenance->inspection_type == 'pre_inspection' ? 'selected' : '' }}>Pre-inspection</option>
                    <option value="post_inspection" {{ $maintenance->inspection_type == 'post_inspection' ? 'selected' : '' }}>Post-inspection</option>
                    <option value="waste_material" {{ $maintenance->inspection_type == 'waste_material' ? 'selected' : '' }}>Waste material report</option>
                    <option value="equipment_ledger" {{ $maintenance->inspection_type == 'equipment_ledger' ? 'selected' : '' }}>Equipment ledger</option>
                </select>
            </div>
            
            <div class="col-span-2">
                <label class="block text-sm font-medium text-gray-700">Description</label>
                <textarea name="description" rows="3" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">{{ $maintenance->description }}</textarea>
            </div>
        </div>

        <div class="space-y-4">
            <h4 class="text-sm font-semibold text-gray-800">Completion & Payment</h4>
            
            <div class="flex items-center">
                <input id="is_done" name="is_done" type="checkbox" value="1" {{ $maintenance->is_done ? 'checked' : '' }} class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                <label for="is_done" class="ml-2 block text-sm text-gray-900">
                    Mark as Done
                </label>
            </div>
            
            <div class="flex items-center">
                <input id="is_paid" name="is_paid" type="checkbox" value="1" {{ $maintenance->is_paid ? 'checked' : '' }} class="h-4 w-4 text-blue-600 focus:ring-blue-500 border-gray-300 rounded">
                <label for="is_paid" class="ml-2 block text-sm text-gray-900">
                    Mark as Paid
                </label>
            </div>
            
            <div class="pt-2">
                @php($hasApprovedReceipt = $maintenance->documents()->where('document_type', 'approved_receipt')->exists())
                <label for="maintenanceReceipt" class="block text-sm font-medium text-gray-700 mb-2">Approved Receipt / Document (required for payment)</label>
                <input type="file" name="receipt" id="maintenanceReceipt" data-has-receipt="{{ $hasApprovedReceipt ? '1' : '0' }}" @required($maintenance->is_paid && !$hasApprovedReceipt) accept=".jpg,.jpeg,.png,.pdf" class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                <p class="text-xs text-gray-500 mt-2">{{ $hasApprovedReceipt ? 'A receipt is already recorded. Upload a new file only to add another receipt.' : 'Upload a receipt before marking this maintenance record as paid.' }}</p>
                @error('receipt')<p class="text-sm text-red-600 mt-2">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="pt-4 flex justify-end">
            <a href="{{ route('maintenance.index') }}" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 mr-3">
                Cancel
            </a>
            <button type="submit" class="inline-flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                Update Record
            </button>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script>
    const maintenancePaidCheckbox = document.getElementById('is_paid');
    const maintenanceReceiptInput = document.getElementById('maintenanceReceipt');
    function syncMaintenanceReceiptRequirement() {
        maintenanceReceiptInput.required = maintenancePaidCheckbox.checked && maintenanceReceiptInput.dataset.hasReceipt !== '1';
    }
    maintenancePaidCheckbox.addEventListener('change', syncMaintenanceReceiptRequirement);
    syncMaintenanceReceiptRequirement();
</script>
@endsection
