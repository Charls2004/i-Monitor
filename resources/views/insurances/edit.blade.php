@extends('layouts.app')
@section('title', 'Edit Insurance')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Edit Insurance</h2>
        <p class="text-sm text-gray-500 mt-1">Update policy details for {{ $insurance->vehicle->plate_number }}</p>
    </div>
    <a href="{{ route('insurances.index') }}" class="text-sm font-medium text-blue-600 hover:text-blue-900">Back to Insurances</a>
</div>

<div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden max-w-2xl">
    <form method="POST" action="{{ route('insurances.update', $insurance) }}" enctype="multipart/form-data" class="p-6 space-y-6">
        @csrf
        @method('PUT')
        
        <div>
            <label class="block text-sm font-medium text-gray-700">Vehicle</label>
            <input type="text" disabled value="{{ $insurance->vehicle->plate_number }} ({{ $insurance->vehicle->vehicle_type }})" class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 shadow-sm sm:text-sm px-3 py-2 border">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700">Provider</label>
            <input type="text" name="provider" value="{{ $insurance->provider }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700">Policy Number</label>
            <input type="text" name="policy_number" value="{{ $insurance->policy_number }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Issue Date</label>
                <input type="date" name="issue_date" value="{{ $insurance->issue_date }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Next Due Date (Expiry)</label>
                <input type="date" name="expiry_date" value="{{ $insurance->expiry_date }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700">Amount (PHP)</label>
            <input type="number" step="0.01" name="amount" value="{{ $insurance->amount }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
        </div>

        <div class="border-t border-gray-200 pt-4 space-y-3">
            <h4 class="text-sm font-semibold text-gray-800">Upload Insurance Document</h4>
            @php
                $insuranceDoc = $insurance->vehicle->documents->firstWhere('document_type', 'insurance_document');
            @endphp
            @if ($insuranceDoc)
                <a href="{{ $insuranceDoc->file_url }}" target="_blank" rel="noopener" class="text-sm text-blue-600 hover:underline">View current document</a>
            @endif
            <p class="text-xs text-gray-500">Upload a new policy image or PDF to replace the existing file for this vehicle.</p>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">Insurance Document (image or PDF)</label>
                <input type="file" name="insurance_document" accept="image/*,.pdf" class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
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
