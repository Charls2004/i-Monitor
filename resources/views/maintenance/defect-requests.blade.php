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
    <div class="maint-table-card border-l-4 shadow-sm" style="border-left-color: #2563eb;">
        <div class="maint-table-card__header" style="background: #eff6ff; border-bottom: 1px solid #bfdbfe;">
            <div style="display:flex; align-items:center; gap:0.75rem;">
                <svg class="h-6 w-6 text-blue-600 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <div>
                    <h3 class="text-slate-900 font-bold text-lg" style="color: #0f172a;">Active Defect Requests</h3>
                    <p class="text-slate-600 text-sm font-medium" style="color: #334155;">Manage reports submitted by drivers. Print, confirm signatures, and initiate maintenance.</p>
                </div>
            </div>
            <div class="text-blue-900 font-bold text-xl bg-blue-200/60 px-3 py-1 rounded-full" style="color: #1e3a8a;">{{ $requests->count() }}</div>
        </div>
        <div class="maint-table-card__scroll overflow-x-auto w-full">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-blue-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-blue-800 uppercase tracking-wider">Ref No.</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-blue-800 uppercase tracking-wider">Driver / Vehicle</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-blue-800 uppercase tracking-wider">Details</th>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-blue-800 uppercase tracking-wider">Status</th>
                        <th class="px-6 py-3 text-right text-xs font-semibold text-blue-800 uppercase tracking-wider">Actions</th>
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

                                @if($req->status === 'awaiting_signature')
                                    <form method="POST" action="{{ route('defects.confirm-signed', $req) }}"
                                          class="confirm-action inline"
                                          data-title="Confirm: Signed Copy Received"
                                          data-message="You are confirming that you have physically received the signed Maintenance Request Form for:
Vehicle: {{ $req->vehicle->display_identifier ?? '—' }}
Driver: {{ $req->reporter->name ?? '—' }}
Report: {{ $req->ref_number }}

⚠ This action cannot be undone. Once confirmed, the driver will no longer be able to edit or reject this report."
                                          data-confirm-text="Yes, I Have the Signed Copy">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="maint-icon-btn maint-icon-btn--pay" title="Mark Signed Copy Received" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;">
                                            <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        </button>
                                    </form>
                                @elseif($req->status === 'signature_received')
                                    <a href="{{ route('maintenance.index', ['from_defect' => $req->defect_report_id, 'vehicle_id' => $req->vehicle_id, 'description' => $req->description]) }}"
                                       class="maint-icon-btn maint-icon-btn--pay" title="Create Maintenance Record" style="background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;">
                                       <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                    </a>
                                @endif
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

@endsection
