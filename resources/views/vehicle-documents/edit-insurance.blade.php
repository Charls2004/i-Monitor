@extends('layouts.app')
@section('title', 'Edit Insurance')

@section('content')
<div class="mb-6 flex justify-between items-center">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">Edit Insurance</h2>
        <p class="text-sm text-gray-500 mt-1">Update policy details for {{ $insurance->vehicle->vehicle_display_identifier ?? 'Unknown Vehicle' }}</p>
    </div>
    <a href="{{ route('vehicle-documents.index') }}" class="maint-btn-action">← Back to Vehicle Documents</a>
</div>

<div class="maint-panel-card w-full">
    <div class="maint-panel-card__header">
        <div>
            <h3>Edit Insurance Policy</h3>
            <p>{{ $insurance->vehicle->vehicle_display_identifier ?? 'Unknown' }} ({{ $insurance->vehicle->specific_vehicle_type ?: $insurance->vehicle->vehicle_type ?? 'Unknown Type' }})</p>
        </div>
    </div>
    <form method="POST" action="{{ route('vehicle-documents.insurance.update', $insurance) }}" enctype="multipart/form-data">
        <div class="maint-panel-card__body space-y-4">
        @csrf
        @method('PUT')
        <div class="maint-field">
            <label class="maint-field__label">Vehicle</label>
            <div class="maint-field__box"><input type="text" disabled value="{{ $insurance->vehicle->vehicle_display_identifier ?? 'Unknown' }} ({{ $insurance->vehicle->specific_vehicle_type ?: $insurance->vehicle->vehicle_type ?? 'Unknown Type' }})"></div>
        </div>
        <div class="maint-field">
            <label class="maint-field__label">Provider</label>
            <div class="maint-field__box"><input type="text" name="provider" value="{{ $insurance->provider }}" required></div>
        </div>
        <div class="maint-field">
            <label class="maint-field__label">Policy Number</label>
            <div class="maint-field__box"><input type="text" name="policy_number" value="{{ $insurance->policy_number }}" required></div>
        </div>
        <div class="maint-field-row-2">
            <div class="maint-field">
                <label class="maint-field__label">Issue Date</label>
                <div class="maint-field__box"><input type="date" name="issue_date" value="{{ $insurance->issue_date }}" required></div>
            </div>
            <div class="maint-field">
                <label class="maint-field__label">Expiry Date</label>
                <div class="maint-field__box"><input type="date" name="expiry_date" value="{{ $insurance->expiry_date }}" required></div>
            </div>
        </div>
        <div class="maint-field-row-2">
            <div class="maint-field">
                <label class="maint-field__label">Amount (PHP)</label>
                <div class="maint-field__box"><input type="number" step="0.01" name="amount" value="{{ $insurance->amount }}" required></div>
            </div>

            <div class="maint-field">
                <label class="maint-field__label">Insurance Document</label>
                <div class="maint-field__box">
                    @php $vehicle = $insurance->vehicle; $insuranceDoc = $vehicle ? $vehicle->documents->firstWhere('document_type', 'insurance_document') : null; @endphp
                    @if ($insuranceDoc)
                        <div class="maint-row-actions justify-start mb-2">
                            <a href="{{ $insuranceDoc->file_url }}" target="_blank" rel="noopener" class="maint-icon-btn maint-icon-btn--doc" title="View current document" aria-label="View document">@include('partials.action-icons', ['name' => 'doc'])</a>
                        </div>
                    @endif
                    <div class="maint-file-zone"><input type="file" name="insurance_document" accept="image/*,.pdf"></div>
                    <p class="text-xs text-gray-500 mt-2">Upload a new file to replace the existing insurance document.</p>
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
