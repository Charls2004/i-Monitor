@extends('layouts.app')
@section('title', 'Report a Vehicle Defect')

@section('content')
@if(session('success'))
    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <ul class="list-disc list-inside space-y-1">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">Defect Reports</h2>
        <p class="text-sm text-gray-500">Submit a defect report for one of your assigned vehicles, then print and get it signed.</p>
    </div>
    <div class="flex items-center gap-3">
        <a href="{{ route('driver.defects.archived') }}" class="maint-btn-action" style="background: #f3f4f6; color: #374151; border: 1px solid #d1d5db;">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
            Archived
        </a>
        <a href="{{ route('driver.my-vehicles') }}" class="maint-btn-action">
            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
            My Vehicles
        </a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- ── LEFT: DEFECT FORM ──────────────────────────── --}}
    <div class="lg:col-span-1">
        <div class="maint-form-card">
            <div class="maint-form-card__header">
                <div class="maint-form-card__icon" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h3>Report a Vehicle Defect</h3>
                    <p>Submit a maintenance request for a problem you observed.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('driver.defects.store') }}" class="maint-record-form">
                @csrf

                {{-- Vehicle --}}
                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M5 11h14l-1.5-5H6.5L5 11z"/></svg>
                        Vehicle
                    </label>
                    <div class="maint-field__box maint-field__box--vehicle">
                        <input type="text" id="vehicleSearch" onkeyup="filterVehicles()" placeholder="Search plate number…">
                        <select name="vehicle_id" id="vehicleSelect" required size="5">
                            @forelse($myVehicles as $vehicle)
                                <option value="{{ $vehicle->vehicle_id }}" {{ old('vehicle_id') == $vehicle->vehicle_id ? 'selected' : '' }}>
                                    {{ $vehicle->display_identifier }}
                                </option>
                            @empty
                                <option disabled>No vehicles in your list. Add vehicles first.</option>
                            @endforelse
                        </select>
                    </div>
                    <p class="maint-field__hint">
                        Only your assigned vehicles are shown.
                        <a href="{{ route('driver.my-vehicles') }}" class="text-blue-600 hover:underline">Manage vehicles →</a>
                    </p>
                </div>

                {{-- Date Observed --}}
                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        Date Observed
                    </label>
                    <div class="maint-field__box">
                        <input type="date" name="defect_date" value="{{ old('defect_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                    </div>
                </div>

                {{-- Severity --}}
                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                        Severity
                    </label>
                    <div class="maint-field__box maint-field__box--plain">
                        <select name="severity" required>
                            <option value="" disabled {{ old('severity') ? '' : 'selected' }}>— Select severity —</option>
                            <option value="minor"    {{ old('severity') === 'minor'    ? 'selected' : '' }}>Minor — Small issue, still operational</option>
                            <option value="moderate" {{ old('severity') === 'moderate' ? 'selected' : '' }}>Moderate — Needs attention soon</option>
                            <option value="critical" {{ old('severity') === 'critical' ? 'selected' : '' }}>Critical — Unsafe, needs immediate repair</option>
                        </select>
                    </div>
                </div>

                {{-- Description --}}
                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        Description
                    </label>
                    <div class="maint-field__box">
                        <textarea name="description" rows="4" required placeholder="Describe the problem or defect you observed in detail…">{{ old('description') }}</textarea>
                    </div>
                </div>

                {{-- Department Head Name --}}
                <div class="maint-field">
                    <label class="maint-field__label">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        Department Head Name
                    </label>
                    <div class="maint-field__box">
                        <input type="text"
                               name="department_head_name"
                               value="{{ old('department_head_name') }}"
                               required
                               style="text-transform:uppercase; font-weight:600; letter-spacing:0.04em;"
                               placeholder="TYPE FULL NAME IN CAPS — e.g. JUAN DELA CRUZ"
                               autocomplete="off">
                    </div>
                    <p class="maint-field__hint">This name will be pre-filled in the Approved By box on the printed form.</p>
                </div>

                <button type="submit" class="maint-btn-submit">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    Submit Defect Report
                </button>
            </form>
        </div>
    </div>

    {{-- ── RIGHT: MY REPORTS ──────────────────────────── --}}
    <div class="lg:col-span-2">
        <div class="maint-table-card">
            <div class="maint-table-card__scroll overflow-x-auto w-full">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Ref No.</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Severity</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Date Observed</th>
                            <th class="px-4 py-3 text-center text-xs font-medium uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($myReports as $report)
                        <tr class="hover:bg-gray-50/80 transition-colors">
                            <td class="px-4 py-4 whitespace-nowrap text-sm font-bold text-gray-900">{{ $report->ref_number }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $report->vehicle->display_identifier ?? '—' }}</td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if($report->severity === 'critical')
                                    <span class="maint-badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;">🔴 Critical</span>
                                @elseif($report->severity === 'moderate')
                                    <span class="maint-badge" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a;">🟡 Moderate</span>
                                @else
                                    <span class="maint-badge" style="background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;">🟢 Minor</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-600">{{ $report->defect_date->format('M d, Y') }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-center">
                                @if($report->status === 'awaiting_signature')
                                    <span class="maint-badge" style="background:#fffbeb; color:#92400e; border:1px solid #fde68a;">🟡 Awaiting Signature</span>
                                @elseif($report->status === 'signature_received')
                                    <span class="maint-badge" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;">🔵 Signature Received</span>
                                @else
                                    <span class="maint-badge maint-badge--paid">✅ Maintenance Received</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-right">
                                <div class="maint-row-actions">
                                    {{-- Print/Download form (only when maintenance is received) --}}
                                    @if($report->isMaintenanceCreated())
                                        <a href="{{ route('driver.defects.print-form', $report) }}" target="_blank"
                                           class="maint-icon-btn maint-icon-btn--pay" title="Download Request Form" style="background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;">
                                            @include('partials.action-icons', ['name' => 'download'])
                                        </a>
                                    @endif

                                    @if($report->isAwaitingSignature())
                                        {{-- Edit --}}
                                        <a href="{{ route('driver.defects.edit', $report) }}"
                                           class="maint-icon-btn maint-icon-btn--pay" title="Edit report">
                                            @include('partials.action-icons', ['name' => 'edit'])
                                        </a>

                                        {{-- Reject (delete) --}}
                                        <form method="POST" action="{{ route('driver.defects.reject', $report) }}"
                                              class="confirm-action inline"
                                              data-title="Reject Defect Report"
                                              data-message="Are you sure you want to reject report {{ $report->ref_number }}? This will permanently remove it from the system for both you and maintenance staff."
                                              data-confirm-text="Reject Report"
                                              data-record="{{ $report->ref_number }}"
                                              data-type="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="maint-icon-btn maint-icon-btn--unserviceable" title="Reject & remove report">
                                                @include('partials.action-icons', ['name' => 'delete'])
                                            </button>
                                        </form>
                                    @endif

                                    @if($report->isMaintenanceCreated() && !$report->is_archived)
                                        {{-- Archive --}}
                                        <form method="POST" action="{{ route('driver.defects.archive', $report) }}" class="inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="maint-icon-btn" title="Archive report" style="background:#f3f4f6; color:#374151; border:1px solid #d1d5db;">
                                                <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-10 text-center text-sm text-gray-500">
                                No defect reports submitted yet.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function filterVehicles() {
    const q = document.getElementById('vehicleSearch').value.toLowerCase();
    const opts = document.getElementById('vehicleSelect').options;
    for (let i = 0; i < opts.length; i++) {
        opts[i].style.display = opts[i].text.toLowerCase().includes(q) ? '' : 'none';
    }
}
</script>
@endpush
@endsection
