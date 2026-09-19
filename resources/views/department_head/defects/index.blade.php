@extends('layouts.app')
@section('title', 'Defect Report Requests')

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
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">{{ auth()->user()->department }} — Defect Requests</h2>
        <p class="text-sm text-gray-500">Review pending requests from your drivers, or file one directly on their behalf.</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- LEFT: FILE ON BEHALF OF A DRIVER --}}
    <div class="lg:col-span-1">
        <div class="maint-form-card">
            <div class="maint-form-card__header">
                <div class="maint-form-card__icon" aria-hidden="true">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h3>File a Defect Report</h3>
                    <p>Filed by you = auto-approved. Goes straight to staff queue.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('department-head.defects.store') }}" class="maint-record-form">
                @csrf
                <div class="maint-field">
                    <label class="maint-field__label">Vehicle</label>
                    <div class="maint-field__box maint-field__box--vehicle">
                        <input type="text" id="vehicleSearch" onkeyup="filterVehicles()" placeholder="Search plate number…">
                        <select name="vehicle_id" id="vehicleSelect" required size="4">
                            @forelse($departmentVehicles as $vehicle)
                                <option value="{{ $vehicle->vehicle_id }}" {{ old('vehicle_id') == $vehicle->vehicle_id ? 'selected' : '' }}>
                                    {{ $vehicle->display_identifier }}
                                </option>
                            @empty
                                <option disabled>No vehicles assigned to your department.</option>
                            @endforelse
                        </select>
                    </div>
                    <p class="maint-field__hint">Only vehicles assigned to <strong>{{ auth()->user()->department }}</strong>.</p>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">Date Observed</label>
                    <div class="maint-field__box">
                        <input type="date" name="defect_date" value="{{ old('defect_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                    </div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">Severity</label>
                    <div class="maint-field__box maint-field__box--plain">
                        <select name="severity" required>
                            <option value="" disabled {{ old('severity') ? '' : 'selected' }}>— Select severity —</option>
                            <option value="minor"    {{ old('severity') === 'minor'    ? 'selected' : '' }}>Minor — Small issue, still operational</option>
                            <option value="moderate" {{ old('severity') === 'moderate' ? 'selected' : '' }}>Moderate — Needs attention soon</option>
                            <option value="critical" {{ old('severity') === 'critical' ? 'selected' : '' }}>Critical — Unsafe, needs immediate repair</option>
                        </select>
                    </div>
                </div>

                <div class="maint-field">
                    <label class="maint-field__label">Description</label>
                    <div class="maint-field__box">
                        <textarea name="description" rows="4" required placeholder="Describe the defect in detail…">{{ old('description') }}</textarea>
                    </div>
                </div>

                <button type="submit" class="maint-btn-submit">
                    <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    Submit & Auto-Approve
                </button>
            </form>
        </div>
    </div>

    {{-- RIGHT: PENDING + HISTORY PANELS --}}
    <div class="lg:col-span-2 space-y-6">

        {{-- PENDING APPROVAL QUEUE --}}
        <div class="maint-table-card">
            <div class="maint-table-card__header">
                <h3>⏳ Awaiting Your Approval</h3>
                <span class="maint-badge" style="background:#f5f3ff; color:#5b21b6; border:1px solid #ddd6fe;">{{ $pendingReports->count() }} pending</span>
            </div>
            <div class="maint-table-card__scroll overflow-x-auto w-full">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Ref No.</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Driver</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Severity</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Date</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Description</th>
                            <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($pendingReports as $report)
                        <tr class="hover:bg-purple-50/40 transition-colors">
                            <td class="px-4 py-4 whitespace-nowrap text-sm font-bold text-gray-900">{{ $report->ref_number }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $report->reporter->name ?? '—' }}</td>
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
                            <td class="px-4 py-4 text-sm text-gray-700 max-w-xs">
                                <div style="max-height:3.5rem; overflow:hidden; text-overflow:ellipsis;">{{ Str::limit($report->description, 80) }}</div>
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-right">
                                <div class="maint-row-actions">
                                    {{-- Approve --}}
                                    <form method="POST" action="{{ route('department-head.defects.approve', $report) }}"
                                          class="confirm-action inline"
                                          data-title="Approve Report"
                                          data-message="Approve report {{ $report->ref_number }} for {{ $report->reporter->name ?? 'this driver' }}? It will be forwarded to maintenance staff."
                                          data-confirm-text="Approve"
                                          data-record="{{ $report->ref_number }}">
                                        @csrf @method('PATCH')
                                        <button type="submit" class="maint-icon-btn" title="Approve" style="background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        </button>
                                    </form>

                                    {{-- Edit --}}
                                    <a href="{{ route('department-head.defects.edit', $report) }}"
                                       class="maint-icon-btn maint-icon-btn--edit" title="Edit Report">
                                        @include('partials.action-icons', ['name' => 'edit'])
                                    </a>

                                    {{-- Preview Form --}}
                                    <a href="{{ route('department-head.defects.print-form', $report) }}" target="_blank"
                                       class="maint-icon-btn" title="Preview Form" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    </a>

                                    {{-- Decline --}}
                                    <button type="button" class="maint-icon-btn maint-icon-btn--delete" onclick="openDeclineDefectModal({{ $report->defect_report_id }})" title="Decline Report">
                                        @include('partials.action-icons', ['name' => 'delete'])
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">No pending reports from your drivers.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- HISTORY --}}
        <div class="maint-table-card">
            <div class="maint-table-card__header">
                <h3>📋 Report History</h3>
                <span class="maint-badge maint-badge--info">{{ $historyReports->count() }} records</span>
            </div>
            <div class="maint-table-card__scroll overflow-x-auto w-full">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead>
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Ref No.</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Driver</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Status</th>
                            <th class="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Date</th>
                            <th class="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider">Print</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($historyReports as $report)
                        <tr class="hover:bg-gray-50/80 transition-colors">
                            <td class="px-4 py-4 whitespace-nowrap text-sm font-bold text-gray-900">{{ $report->ref_number }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $report->reporter->name ?? '—' }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">{{ $report->vehicle->display_identifier ?? '—' }}</td>
                            <td class="px-4 py-4 whitespace-nowrap">
                                @if($report->status === 'rejected')
                                    <span class="maint-badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;">✕ Declined / Rejected</span>
                                    @if($report->feedback)
                                        <div class="text-xs text-red-600 mt-1 italic">Feedback: {{ $report->feedback }}</div>
                                    @endif
                                @elseif($report->status === 'awaiting_signature')
                                    <span class="maint-badge" style="background:#fffbeb; color:#92400e; border:1px solid #fde68a;">🖊 Approved - Sent to Staff</span>
                                @elseif($report->status === 'signature_received')
                                    <span class="maint-badge" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;">🔵 Received by Staff</span>
                                @else
                                    <span class="maint-badge maint-badge--paid">✅ Maintenance Created</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-600">{{ $report->defect_date->format('M d, Y') }}</td>
                            <td class="px-4 py-4 whitespace-nowrap text-right">
                                @if($report->status !== 'rejected')
                                    <a href="{{ route('department-head.defects.print-form', $report) }}" target="_blank"
                                       class="maint-icon-btn" title="Print Form" style="background:#f3f4f6; color:#374151; border:1px solid #d1d5db;">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    </a>
                                @else
                                    <span class="text-gray-400 text-xs">—</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-sm text-gray-500">No report history yet.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Decline Defect Report Modal -->
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 hidden" id="declineDefectModalBackdrop">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md overflow-hidden">
        <div class="bg-red-700 px-6 py-4 flex items-center justify-between text-white">
            <h3 class="font-bold text-lg">Decline Defect Report</h3>
            <button type="button" onclick="closeDeclineDefectModal()" class="text-white hover:text-gray-200 text-xl font-bold">✕</button>
        </div>
        <form method="POST" id="declineDefectForm" action="">
            @csrf @method('DELETE')
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">
                        Feedback / Reason for Decline <span class="text-red-500">*</span>
                    </label>
                    <textarea name="feedback" required rows="4" class="w-full rounded-md border border-gray-300 p-2.5 text-sm focus:border-red-500 focus:ring-red-500" placeholder="Please provide feedback or reason for declining this report..."></textarea>
                </div>
            </div>
            <div class="bg-gray-50 px-6 py-3 border-t flex justify-end gap-2">
                <button type="button" onclick="closeDeclineDefectModal()" class="px-4 py-2 bg-gray-500 text-white rounded-md text-sm font-medium hover:bg-gray-600">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md text-sm font-medium hover:bg-red-700">Confirm Decline</button>
            </div>
        </form>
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
function openDeclineDefectModal(defectId) {
    const form = document.getElementById('declineDefectForm');
    form.action = '/department-head/defects/' + defectId + '/decline';
    document.getElementById('declineDefectModalBackdrop').classList.remove('hidden');
}
function closeDeclineDefectModal() {
    document.getElementById('declineDefectModalBackdrop').classList.add('hidden');
}
</script>
@endpush
@endsection
