@extends('layouts.app')
@section('title', 'Edit Registration')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Edit Registration</h2>
        <p class="text-sm text-gray-500 mt-1">Update LTO registration details for {{ $registration->vehicle->plate_number }}</p>
    </div>
    <a href="{{ route('registrations.index') }}" class="text-sm font-medium text-blue-600 hover:text-blue-900">Back to Registrations</a>
</div>

<div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden max-w-2xl">
    <form method="POST" action="{{ route('registrations.update', $registration) }}" enctype="multipart/form-data" class="p-6 space-y-6">
        @csrf
        @method('PUT')
        
        <div>
            <label class="block text-sm font-medium text-gray-700">Vehicle</label>
            <input type="text" disabled value="{{ $registration->vehicle->plate_number }}" class="mt-1 block w-full rounded-md border-gray-300 bg-gray-100 shadow-sm sm:text-sm px-3 py-2 border">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700">OR Number</label>
            <input type="text" name="or_number" value="{{ $registration->or_number }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700">CR Number</label>
            <input type="text" name="cr_number" value="{{ $registration->cr_number }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
        </div>

        <div class="grid grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Issue Date</label>
                <input type="date" name="issue_date" value="{{ $registration->issue_date }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700">Next Due Date (Expiry)</label>
                <input type="date" name="expiry_date" value="{{ $registration->expiry_date }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
            </div>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700">Amount (PHP)</label>
            <input type="number" step="0.01" name="amount" value="{{ $registration->amount }}" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
        </div>

        <div class="border-t border-gray-200 pt-4 space-y-3">
            <h4 class="text-sm font-semibold text-gray-800">Upload Registration Documents</h4>
            @php
                $regDocs = $registration->vehicle->documents->whereIn('document_type', ['or_document', 'cr_document']);
            @endphp
            @if ($regDocs->isNotEmpty())
                <div class="flex flex-wrap gap-2 text-xs">
                    @foreach ($regDocs as $doc)
                        <a href="{{ $doc->file_url }}" target="_blank" rel="noopener" class="text-blue-600 hover:underline">{{ $doc->label }}</a>
                    @endforeach
                </div>
            @endif
            <p class="text-xs text-gray-500">Upload new files to replace existing OR or CR documents for this vehicle.</p>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">OR Document (image or PDF)</label>
                <input type="file" name="or_document" accept="image/*,.pdf" class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-700 mb-1">CR Document (image or PDF)</label>
                <input type="file" name="cr_document" accept="image/*,.pdf" class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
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
