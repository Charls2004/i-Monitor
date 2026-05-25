@extends('layouts.app')
@section('title', 'Edit Registration')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Edit Registration</h2>
        <p class="text-sm text-gray-500 mt-1">Update LTO registration details for {{ $registration->vehicle ? $registration->vehicle->plate_number : 'Unknown Vehicle' }}</p>
    </div>
    <a href="{{ route('registrations.index') }}" class="maint-btn-action">← Back to Registrations</a>
</div>

<div class="maint-panel-card max-w-2xl">
    <div class="maint-panel-card__header">
        <div>
            <h3>Edit Registration</h3>
            <p>{{ $registration->vehicle->plate_number ?? 'Unknown Vehicle' }}</p>
        </div>
    </div>
    <form method="POST" action="{{ route('registrations.update', $registration) }}" enctype="multipart/form-data">
        <div class="maint-panel-card__body space-y-4">
        @csrf
        @method('PUT')
        
        <div class="maint-field">
            <label class="maint-field__label">Vehicle</label>
            <div class="maint-field__box"><input type="text" disabled value="{{ $registration->vehicle->plate_number ?? 'Unknown Vehicle' }}"></div>
        </div>
        <div class="maint-field">
            <label class="maint-field__label">OR Number</label>
            <div class="maint-field__box"><input type="text" name="or_number" value="{{ $registration->or_number }}" required></div>
        </div>
        <div class="maint-field">
            <label class="maint-field__label">CR Number</label>
            <div class="maint-field__box"><input type="text" name="cr_number" value="{{ $registration->cr_number }}" required></div>
        </div>
        <div class="maint-field-row-2">
            <div class="maint-field">
                <label class="maint-field__label">Issue Date</label>
                <div class="maint-field__box"><input type="date" name="issue_date" value="{{ $registration->issue_date }}" required></div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Expiry Date</label>
                <div class="maint-field__box"><input type="date" name="expiry_date" value="{{ $registration->expiry_date }}" required></div>
            </div>
        </div>
        <div class="maint-field">
            <label class="maint-field__label">Amount (PHP)</label>
            <div class="maint-field__box"><input type="number" step="0.01" name="amount" value="{{ $registration->amount }}" required></div>
        </div>
        <div class="maint-form-section">
            <p class="maint-form-section__title">Upload Registration Documents</p>
            @php
    $vehicle = $registration->vehicle;
    $regDocs = $vehicle ? $vehicle->documents->whereIn('document_type', ['or_document', 'cr_document']) : collect();
@endphp
@if ($regDocs->isNotEmpty())
    <div class="maint-row-actions justify-start">
                    @foreach ($regDocs as $doc)
                        <a href="{{ $doc->file_url }}" target="_blank" rel="noopener" class="maint-icon-btn maint-icon-btn--doc" title="View {{ $doc->label }}" aria-label="View {{ $doc->label }}">@include('partials.action-icons', ['name' => 'doc'])</a>
                    @endforeach
                </div>
            @endif
            <p class="text-xs text-gray-500">Upload new files to replace existing OR or CR documents for this vehicle.</p>
            <div class="maint-file-zone"><input type="file" name="or_document" accept="image/*,.pdf"></div>
            <div class="maint-file-zone mt-2"><input type="file" name="cr_document" accept="image/*,.pdf"></div>
        </div>
        </div>
        <div class="maint-modal__footer">
            <button type="submit" class="maint-btn-confirm">Save Changes</button>
        </div>
    </form>
</div>
@endsection
