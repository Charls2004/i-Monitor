@extends('layouts.app')
@section('title', 'Fuel Documents')

@section('content')
@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="im-page-header mb-6 flex flex-col md:flex-row md:items-center justify-between">
    <div class="im-page-header__intro mb-4 md:mb-0">
        <h2 class="text-2xl font-bold text-gray-900">Fuel Documents</h2>
        <p class="text-sm text-gray-500">Upload and manage supporting fuel receipts and statements.</p>
    </div>
    <form method="GET" action="{{ route('fuel.documents.index') }}" class="flex gap-2">
        <select name="vehicle_id" class="im-filter-select" onchange="this.form.submit()">
            <option value="">All Assets</option>
            @foreach($managedVehicles as $v)
                <option value="{{ $v->vehicle_id }}" {{ (int)$vehicleId === $v->vehicle_id ? 'selected' : '' }}>{{ $v->fuel_identifier }}</option>
            @endforeach
        </select>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-1">
        <div class="maint-form-card">
            <div class="maint-form-card__header">
                <div class="maint-form-card__icon"><svg width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg></div>
                <div><h3>Upload Document</h3><p>Receipts, invoices, or statements.</p></div>
            </div>
            <form method="POST" action="{{ route('fuel.documents.store') }}" enctype="multipart/form-data" class="maint-record-form">
                @csrf
                <div class="maint-field">
                    <label class="maint-field__label">Asset *</label>
                    <div class="maint-field__box maint-field__box--plain">
                        <select name="vehicle_id" required>
                            <option value="">Select asset</option>
                            @foreach($managedVehicles as $v)
                                <option value="{{ $v->vehicle_id }}">{{ $v->fuel_identifier }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Linked Fuel Record</label>
                    <div class="maint-field__box maint-field__box--plain">
                        <select name="fuel_record_id">
                            <option value="">None</option>
                            @foreach($fuelRecords as $r)
                                <option value="{{ $r->fuel_record_id }}">{{ $r->vehicle?->fuel_identifier }} — {{ $r->period_label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">Document Type *</label>
                    <div class="maint-field__box maint-field__box--plain">
                        <select name="document_type" required>
                            <option value="receipt">Receipt</option>
                            <option value="invoice">Invoice</option>
                            <option value="statement">Statement</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                </div>
                <div class="maint-field">
                    <label class="maint-field__label">File *</label>
                    <div class="maint-field__box"><input type="file" name="document" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf" required></div>
                    <p class="maint-field__hint">JPG, PNG, PDF — max 5 MB</p>
                </div>
                <button type="submit" class="maint-btn-submit">Upload</button>
            </form>
        </div>
    </div>

    <div class="lg:col-span-2">
        <div class="maint-table-card">
            <div class="maint-table-card__header">
                <h3>Uploaded Documents</h3>
                <span class="maint-badge maint-badge--info">{{ $documents->count() }}</span>
            </div>
            <div class="maint-table-card__scroll overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium uppercase">Asset</th>
                            <th class="px-4 py-2 text-left text-xs font-medium uppercase">Type</th>
                            <th class="px-4 py-2 text-left text-xs font-medium uppercase">File</th>
                            <th class="px-4 py-2 text-left text-xs font-medium uppercase">Period</th>
                            <th class="px-4 py-2 text-right text-xs font-medium uppercase">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($documents as $doc)
                            <tr>
                                <td class="px-4 py-3 text-sm">{{ $doc->vehicle?->fuel_identifier }}</td>
                                <td class="px-4 py-3 text-sm capitalize">{{ $doc->document_type }}</td>
                                <td class="px-4 py-3 text-sm">
                                    <a href="{{ $doc->file_url }}" target="_blank" rel="noopener" class="text-blue-600 hover:underline">{{ $doc->original_filename ?? 'View' }}</a>
                                </td>
                                <td class="px-4 py-3 text-sm">{{ $doc->fuelRecord?->period_label ?? '—' }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('fuel.documents.destroy', $doc) }}" class="confirm-action inline"
                                        data-title="Delete Document"
                                        data-message="Remove this fuel document?"
                                        data-confirm-text="Delete"
                                        data-type="danger">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="maint-icon-btn maint-icon-btn--delete">@include('partials.action-icons', ['name' => 'delete'])</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-sm text-gray-500 text-center">No documents uploaded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
