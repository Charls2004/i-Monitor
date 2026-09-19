@extends('layouts.app')
@section('title', 'Defect Requests')

@section('content')
@if(session('success'))
    <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
@endif

<div class="im-page-header mb-6">
    <div class="im-page-header__intro">
        <h2 class="text-2xl font-bold text-gray-900">Defect Requests</h2>
        <p class="text-sm text-gray-500">Manage vehicle defect reports submitted by drivers. Confirm physical signatures before starting maintenance.</p>
    </div>
    <a href="{{ route('maintenance.index') }}" class="maint-btn-action">
        <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        Maintenance Records
    </a>
</div>

<div class="space-y-8">

    {{-- ── DEFECT REQUESTS QUEUE ─────────────────────────── --}}
    <div class="maint-table-card shadow-sm">
        <div class="maint-table-card__header">
            <div style="display:flex; align-items:center; gap:0.75rem;">
                <svg class="h-6 w-6 text-white flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div>
                    <h3 class="text-white font-bold text-lg">Active Defect Requests</h3>
                    <p class="text-white/80 text-sm font-medium">Manage reports submitted by drivers. Print, confirm signatures, and initiate maintenance.</p>
                </div>
            </div>
            <span class="maint-badge maint-badge--warning">{{ $requests->count() }} active</span>
        </div>
        <div class="maint-table-card__scroll overflow-x-auto w-full">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider">Ref No.</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider">Driver / Vehicle</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider">Details</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($requests as $req)
                    <tr class="hover:bg-blue-50/30 transition-colors">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-gray-900">{{ $req->ref_number }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="text-sm font-semibold text-gray-900">{{ $req->reporter->name ?? '—' }}</div>
                            <div class="text-sm text-gray-500">{{ $req->vehicle->display_identifier ?? '—' }}</div>
                        </td>
                        <td class="px-6 py-4 im-table-wrap-cell max-w-sm">
                            <div class="text-xs font-bold mb-1" style="color:{{ $req->severity === 'critical' ? '#b91c1c' : ($req->severity === 'moderate' ? '#b45309' : '#166534') }}">
                                {{ $req->severity_label }} Severity
                            </div>
                            <div class="text-sm text-gray-700 line-clamp-2" title="{{ $req->description }}">{{ $req->description }}</div>
                            <div class="text-xs text-gray-500 mt-1">Head: <strong>{{ strtoupper($req->department_head_name) }}</strong></div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($req->status === 'awaiting_signature')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    Awaiting Signature
                                </span>
                            @elseif($req->status === 'signature_received')
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                    Signed (Ready)
                                </span>
                            @endif
                            <div class="text-xs text-gray-400 mt-1">{{ $req->created_at->format('M d, Y') }}</div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-right">
                            <div class="maint-row-actions justify-end flex gap-2">
                                <a href="{{ route('defects.print-form', $req) }}" target="_blank"
                                   class="maint-icon-btn maint-icon-btn--view" title="Print Request Form">
                                    @include('partials.action-icons', ['name' => 'view'])
                                </a>

                                <a href="{{ route('defects.staff-edit', $req) }}"
                                   class="maint-icon-btn maint-icon-btn--edit" title="Edit Request">
                                    @include('partials.action-icons', ['name' => 'edit'])
                                </a>

                                @if($req->status === 'awaiting_signature')
                                    <form method="POST" action="{{ route('defects.confirm-signed', $req) }}"
                                          class="confirm-action inline"
                                          data-title="Confirm: Signed Copy Received"
                                          data-message="You are confirming that you have physically received the signed Maintenance Request Form for:
Vehicle: {{ $req->vehicle->display_identifier ?? '—' }}
Driver: {{ $req->reporter->name ?? '—' }}
Report: {{ $req->ref_number }}

⚠ This action cannot be undone."
                                          data-confirm-text="Yes, I Have the Signed Copy">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="maint-icon-btn maint-icon-btn--pay" title="Mark Signed Copy Received" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;">
                                            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        </button>
                                    </form>
                                @endif

                                <button type="button" class="maint-icon-btn maint-icon-btn--delete" onclick="openStaffDeclineDefectModal({{ $req->defect_report_id }})" title="Decline Request">
                                    @include('partials.action-icons', ['name' => 'delete'])
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-sm text-gray-500 font-medium">
                            No active defect requests.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Staff Decline Defect Request Modal -->
<div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 hidden" id="staffDeclineDefectModalBackdrop">
    <div class="bg-white rounded-lg shadow-xl w-full max-w-md overflow-hidden">
        <div class="bg-red-700 px-6 py-4 flex items-center justify-between text-white">
            <h3 class="font-bold text-lg">Decline Defect Request</h3>
            <button type="button" onclick="closeStaffDeclineDefectModal()" class="text-white hover:text-gray-200 text-xl font-bold">✕</button>
        </div>
        <form method="POST" id="staffDeclineDefectForm" action="">
            @csrf @method('PATCH')
            <div class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">
                        Feedback / Reason for Decline <span class="text-red-500">*</span>
                    </label>
                    <textarea name="feedback" required rows="4" class="w-full rounded-md border border-gray-300 p-2.5 text-sm focus:border-red-500 focus:ring-red-500" placeholder="Please provide feedback or reason for declining this request..."></textarea>
                </div>
            </div>
            <div class="bg-gray-50 px-6 py-3 border-t flex justify-end gap-2">
                <button type="button" onclick="closeStaffDeclineDefectModal()" class="px-4 py-2 bg-gray-500 text-white rounded-md text-sm font-medium hover:bg-gray-600">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded-md text-sm font-medium hover:bg-red-700">Confirm Decline</button>
            </div>
        </form>
    </div>
</div>

<script>
function openStaffDeclineDefectModal(defectId) {
    const form = document.getElementById('staffDeclineDefectForm');
    form.action = '/maintenance/defect-requests/' + defectId + '/decline';
    document.getElementById('staffDeclineDefectModalBackdrop').classList.remove('hidden');
}
function closeStaffDeclineDefectModal() {
    document.getElementById('staffDeclineDefectModalBackdrop').classList.add('hidden');
}
</script>
@endsection
