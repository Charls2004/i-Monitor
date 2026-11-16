@extends('layouts.app')
@section('title', 'Edit Registration')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Edit Registration</h2>
        <p class="text-sm text-gray-500 mt-1">Update LTO registration details for {{ $registration->vehicle ? $registration->vehicle->vehicle_display_identifier : 'Unknown Vehicle' }}</p>
    </div>
    <a href="{{ route('vehicle-documents.index') }}" class="maint-btn-action">← Back to Vehicle Documents</a>
</div>

<div class="maint-panel-card w-full">
    <div class="maint-panel-card__header">
        <div>
            <h3>Edit Registration</h3>
            <p>{{ $registration->vehicle->vehicle_display_identifier ?? 'Unknown Vehicle' }}</p>
        </div>
    </div>
    <form method="POST" action="{{ route('vehicle-documents.registration.update', $registration) }}" enctype="multipart/form-data">
        <div class="maint-panel-card__body space-y-4">
        @csrf
        @method('PUT')
        
        <div class="maint-field">
            <label class="maint-field__label">Vehicle</label>
            <div class="maint-field__box"><input type="text" disabled value="{{ $registration->vehicle->vehicle_display_identifier ?? 'Unknown Vehicle' }}"></div>
        </div>
        <div class="maint-field-row-2">
            <div class="maint-field">
                <label class="maint-field__label">Official Receipt Number (OR)</label>
                <div class="maint-field__box"><input type="text" name="or_number" value="{{ $registration->or_number }}" required></div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Certificate of Registration Number (CR)</label>
                <div class="maint-field__box"><input type="text" name="cr_number" value="{{ $registration->cr_number }}" required></div>
            </div>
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
        <div class="maint-field-row-2">
            <div class="maint-field">
                <label class="maint-field__label">Amount (PHP)</label>
                <div class="maint-field__box"><input type="number" step="0.01" name="amount" value="{{ $registration->amount }}" required></div>
            </div>

            <div class="maint-field">
                <label class="maint-field__label">Official Receipt (OR)</label>
                <div class="maint-field__box">
                    @php
                        $vehicle = $registration->vehicle;
                        $orDoc = $vehicle ? $vehicle->documents->firstWhere('document_type', 'or_document') : null;
                    @endphp
                    @if ($orDoc)
                        <div class="maint-row-actions justify-start mb-2">
                            <a href="{{ $orDoc->file_url }}" target="_blank" rel="noopener" class="maint-icon-btn maint-icon-btn--doc" title="View Official Receipt" aria-label="View Official Receipt">@include('partials.action-icons', ['name' => 'doc'])</a>
                        </div>
                    @endif
                    <div class="maint-file-zone"><input type="file" name="or_document" accept="image/*,.pdf"></div>
                    <p class="text-xs text-gray-500 mt-2">Upload a new file to replace the existing Official Receipt document.</p>
                </div>
            </div>
        </div>
        <div class="maint-field-row-2">
            <div class="maint-field">
                &nbsp;
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Certificate of Registration (CR)</label>
                <div class="maint-field__box">
                    @php
                        $crDoc = $vehicle ? $vehicle->documents->firstWhere('document_type', 'cr_document') : null;
                    @endphp
                    @if ($crDoc)
                        <div class="maint-row-actions justify-start mb-2">
                            <a href="{{ $crDoc->file_url }}" target="_blank" rel="noopener" class="maint-icon-btn maint-icon-btn--doc" title="View Certificate of Registration" aria-label="View Certificate of Registration">@include('partials.action-icons', ['name' => 'doc'])</a>
                        </div>
                    @endif
                    <div class="maint-file-zone"><input type="file" name="cr_document" accept="image/*,.pdf"></div>
                    <p class="text-xs text-gray-500 mt-2">Upload a new file to replace the existing Certificate of Registration document.</p>
                </div>
            </div>
        </div>
        </div>
        <div class="maint-modal__footer">
            <button type="submit" class="maint-btn-confirm">Save Changes</button>
        </div>
    </form>
</div>
@endsection
