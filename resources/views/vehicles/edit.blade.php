@extends('layouts.app')
@section('title', 'Edit Vehicle')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Edit Vehicle: {{ $vehicle->plate_number }}</h2>
        <p class="text-sm text-gray-500 mt-1">Update vehicle status, assignment, and documents.</p>
    </div>
    <a href="{{ route('vehicles.index') }}" class="text-sm font-medium text-blue-600 hover:text-blue-900">Back to Directory</a>
</div>

<div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden max-w-3xl">
    <form method="POST" action="{{ route('vehicles.update', $vehicle) }}" enctype="multipart/form-data" class="p-6 space-y-6">
        @csrf
        @method('PUT')
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-medium text-gray-700">Plate Number</label>
                <input type="text" name="plate_number" value="{{ $vehicle->plate_number }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700">Vehicle Type</label>
                <select name="vehicle_type" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    <option value="motorcycle" {{ $vehicle->vehicle_type == 'motorcycle' ? 'selected' : '' }}>Motorcycle</option>
                    <option value="four_wheels" {{ $vehicle->vehicle_type == 'four_wheels' ? 'selected' : '' }}>Four Wheels</option>
                    <option value="floater" {{ $vehicle->vehicle_type == 'floater' ? 'selected' : '' }}>Floater</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700">Classification / Model</label>
                <input type="text" name="classification_model" value="{{ $vehicle->classification_model }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700">Assigned To (Driver/Department)</label>
                <input type="text" name="assigned_to" value="{{ $vehicle->assigned_to }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700">Status</label>
                <select name="status" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    <option value="serviceable" {{ $vehicle->status == 'serviceable' ? 'selected' : '' }}>Serviceable</option>
                    <option value="unserviceable" {{ $vehicle->status == 'unserviceable' ? 'selected' : '' }}>Unserviceable</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700">Specifications</label>
            <textarea name="specifications" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">{{ $vehicle->specifications }}</textarea>
        </div>
        
        <div class="border-t border-gray-200 pt-6">
            <h4 class="text-sm font-semibold text-gray-800 mb-4">Update Documents (Optional)</h4>
            <p class="text-xs text-gray-500 mb-4">Only upload files here if you need to replace the existing ones. Leave blank to keep current documents.</p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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

        <div class="pt-4 flex justify-end">
            <button type="submit" class="inline-flex justify-center py-2 px-6 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                Save Changes
            </button>
        </div>
    </form>
</div>
@endsection
