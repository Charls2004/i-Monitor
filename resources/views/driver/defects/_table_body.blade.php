@forelse($myReports as $report)
<tr class="hover:bg-gray-50/80 transition-colors cursor-pointer {{ $report->isDeclined() ? 'defect-row--declined' : ($report->isRevised() ? 'defect-row--revised' : '') }}"
    onclick="if(!event.target.closest('button, a, input, form, select, textarea')) { openPreviewDefectModal({{ $report->defect_report_id }}); }">
    <td data-label="Ref No." class="px-4 py-4 whitespace-nowrap text-sm font-bold text-gray-900">{{ $report->ref_number }}</td>

    @if(!empty($isDepartmentHead))
    <td data-label="Driver" class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">
        <div class="font-medium text-gray-900">{{ $report->reporter->name ?? '—' }}</div>
        @if($report->is_on_behalf)
            <div class="text-[11px] text-gray-400">Filed on behalf</div>
        @endif
    </td>
    @endif

    <td data-label="Vehicle" class="px-4 py-4 whitespace-nowrap text-sm text-gray-700">
        <div class="font-medium text-gray-900 break-words">{{ $report->vehicle->vehicle_display_identifier ?? '—' }}</div>
        @if($report->items && $report->items->count())
            <div class="text-xs text-gray-500 mt-0.5">
                <span class="inline-flex items-center gap-1 font-medium text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded text-[11px]">
                    <svg width="10" height="10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                    {{ $report->items->count() }} item{{ $report->items->count() > 1 ? 's' : '' }}
                </span>
                <span class="text-gray-400 text-[11px] ml-1 truncate max-w-[200px] inline-block align-bottom" title="{{ $report->items->pluck('particulars')->join(', ') }}">
                    {{ $report->items->pluck('particulars')->take(2)->join(', ') }}{{ $report->items->count() > 2 ? '...' : '' }}
                </span>
            </div>
        @endif
    </td>

    <td data-label="Severity" class="px-4 py-4 whitespace-nowrap">
        @php
            $rawSev = strtolower($report->severity ?? 'low');
        @endphp
        @if($rawSev === 'critical')
            <span class="maint-badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;">🔴 Critical</span>
        @elseif($rawSev === 'high' || $rawSev === 'major')
            <span class="maint-badge" style="background:#fff7ed; color:#c2410c; border:1px solid #ffedd5;">🟠 High</span>
        @elseif(in_array($rawSev, ['moderate', 'medium']))
            <span class="maint-badge" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a;">🟡 Medium</span>
        @else
            <span class="maint-badge" style="background:#f0fdf4; color:#166534; border:1px solid #bbf7d0;">🟢 Low</span>
        @endif
    </td>

    <td data-label="Date Observed" class="px-4 py-4 whitespace-nowrap text-sm text-gray-600">{{ $report->defect_date->format('M d, Y') }}</td>

    <td data-label="Status" class="px-4 py-4 whitespace-nowrap text-center">
        @if($report->isRevised())
            <span class="maint-badge" style="background:#fffbeb; color:#92400e; border:1px solid #f59e0b;">Revised</span>
            <span class="defect-status-detail defect-status-detail--revised">Resubmitted {{ $report->resubmitted_at->format('M d, Y g:i A') }}</span>
            @if($report->feedback)
                <span class="defect-status-detail defect-status-detail--revised">Previous feedback: {!! e($report->feedback) !!}</span>
            @endif
        @elseif($report->status === 'pending_approval')
            <span class="maint-badge" style="background:#f5f3ff; color:#5b21b6; border:1px solid #ddd6fe;">⏳ Pending Approval</span>
        @elseif($report->isDeclined())
            <span class="maint-badge" style="background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;">Declined</span>
            @if($report->feedback)
                <span class="defect-status-detail defect-status-detail--declined">Feedback: {!! e($report->feedback) !!}</span>
            @endif
        @elseif($report->status === 'awaiting_signature')
            <span class="maint-badge" style="background:#fffbeb; color:#92400e; border:1px solid #fde68a;">🖊 Awaiting Signature</span>
        @elseif($report->status === 'retracted')
            <span class="maint-badge" style="background:#f8fafc; color:#475569; border:1px solid #cbd5e1;">Retracted</span>
        @else
            <span class="maint-badge maint-badge--paid">✅ Maintenance Created</span>
        @endif
    </td>

    <td data-label="Actions" class="px-4 py-4 whitespace-nowrap text-right">
        <div class="maint-row-actions">
            @if(!empty($isDepartmentHead))
                {{-- DEPARTMENT HEAD ACTIONS --}}
                @if($report->isPendingApproval())
                    {{-- Approve (green check) --}}
                    <form method="POST" action="{{ route('department-head.defects.approve', $report) }}"
                          class="confirm-action inline"
                          data-confirm-title="Approve this request?"
                          data-confirm-message="It will be sent to staff for maintenance."
                          data-confirm-text="Approve"
                          data-cancel-text="Cancel"
                          data-confirm-variant="success"
                          data-record="{{ $report->ref_number }}">
                        @csrf @method('PATCH')
                        <button type="submit" class="maint-icon-btn maint-icon-btn--approve" aria-label="Approve" title="Approve">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </button>
                    </form>

                    {{-- View (eye) --}}
                    <button type="button" class="maint-icon-btn maint-icon-btn--view" aria-label="View" title="View details"
                            onclick="openPreviewDefectModal({{ $report->defect_report_id }})">
                        @include('partials.action-icons', ['name' => 'view'])
                    </button>

                    {{-- Edit (pencil) --}}
                    <button type="button" class="maint-icon-btn maint-icon-btn--edit" aria-label="Edit" title="Edit"
                            onclick="openEditDefectModal({{ $report->defect_report_id }})">
                        @include('partials.action-icons', ['name' => 'edit'])
                    </button>

                    {{-- Download Job Order Request --}}
                    <a href="{{ route('driver.defects.print-form', $report) }}"
                       class="maint-icon-btn maint-icon-btn--download" aria-label="Download Job Order Request (Excel)" title="Download Job Order Request (Excel)">
                        @include('partials.action-icons', ['name' => 'download'])
                    </a>

                    {{-- Delete (trash) --}}
                    <button type="button" class="maint-icon-btn maint-icon-btn--delete"
                            onclick="openFeedbackReasonModal({
                                actionType: 'decline',
                                actionUrl: '{{ route('department-head.defects.decline', $report) }}',
                                minLength: 5,
                                refNumber: '{{ $report->ref_number }}',
                                vehiclePlate: @js($report->vehicle->vehicle_display_identifier ?? '—')
                            })"
                            aria-label="Delete Request" title="Delete request">
                        @include('partials.action-icons', ['name' => 'delete'])
                    </button>
                @elseif($report->isDeclined())
                    <button type="button" class="maint-icon-btn maint-icon-btn--view" aria-label="View" title="View details"
                            onclick="openPreviewDefectModal({{ $report->defect_report_id }})">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </button>
                    <button type="button" class="maint-icon-btn maint-icon-btn--edit" aria-label="Edit and resubmit" title="Edit and resubmit"
                            onclick="openEditDefectModal({{ $report->defect_report_id }})">
                        @include('partials.action-icons', ['name' => 'edit'])
                    </button>
                @else
                    {{-- Finished records: View (eye) & Download --}}
                    <button type="button" class="maint-icon-btn maint-icon-btn--view" aria-label="View" title="View details"
                            onclick="openPreviewDefectModal({{ $report->defect_report_id }})">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    </button>

                    @if($report->status !== 'rejected')
                        <a href="{{ route('driver.defects.print-form', $report) }}"
                           class="maint-icon-btn maint-icon-btn--download" title="Download Job Order Request (Excel)" aria-label="Download Job Order Request (Excel)">
                            @include('partials.action-icons', ['name' => 'download'])
                        </a>
                    @endif

                    @if($report->canBeArchivedBy(auth()->user()))
                        <form method="POST" action="{{ route('driver.defects.archive', $report) }}" class="confirm-action inline"
                              data-confirm-title="Archive this report?"
                              data-confirm-message="It will move from the active list to Archived."
                              data-confirm-text="Archive"
                              data-cancel-text="Cancel"
                              data-record="{{ $report->ref_number }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="maint-icon-btn maint-icon-btn--archive" title="Archive report" aria-label="Archive report">
                                @include('partials.action-icons', ['name' => 'archive'])
                            </button>
                        </form>
                    @endif
                @endif
            @else
                {{-- DRIVER / STAFF ACTIONS --}}
                <button type="button" class="maint-icon-btn maint-icon-btn--view" aria-label="View" title="View details"
                        onclick="openPreviewDefectModal({{ $report->defect_report_id }})">
                    <svg width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                </button>

                @if(in_array($report->status, ['awaiting_signature', 'maintenance_created'], true))
                    <a href="{{ route('driver.defects.print-form', $report) }}"
                       class="maint-icon-btn maint-icon-btn--download" title="Download Job Order Request (Excel)" aria-label="Download Job Order Request (Excel)">
                        @include('partials.action-icons', ['name' => 'download'])
                    </a>
                @endif

                @if($report->isPendingApproval() || $report->isDeclined())
                    {{-- Edit (only while pending dept head approval) --}}
                    <button type="button" class="maint-icon-btn maint-icon-btn--edit" title="{{ $report->isDeclined() ? 'Edit and resubmit' : 'Edit report' }}" aria-label="{{ $report->isDeclined() ? 'Edit and resubmit' : 'Edit report' }}"
                            onclick="openEditDefectModal({{ $report->defect_report_id }})">
                        @include('partials.action-icons', ['name' => 'edit'])
                    </button>

                    @if($report->isPendingApproval())
                    {{-- Retract while pending; the record remains in history. --}}
                    <button type="button"
                            class="maint-icon-btn maint-icon-btn--delete"
                            title="Retract report"
                            aria-label="Retract report"
                            onclick="openFeedbackReasonModal({
                                actionType: 'delete',
                                actionUrl: '{{ route('driver.defects.reject', $report) }}',
                                refNumber: '{{ $report->ref_number }}',
                                vehiclePlate: @js($report->vehicle->vehicle_display_identifier ?? '—')
                            })">
                        @include('partials.action-icons', ['name' => 'delete'])
                    </button>
                    @endif
                @endif

                @if($report->canBeArchivedBy(auth()->user()))
                    {{-- Archive --}}
                    <form method="POST" action="{{ route('driver.defects.archive', $report) }}" class="confirm-action inline"
                          data-confirm-title="Archive this report?"
                          data-confirm-message="It will move from the active list to Archived."
                          data-confirm-text="Archive"
                          data-cancel-text="Cancel"
                          data-record="{{ $report->ref_number }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="maint-icon-btn maint-icon-btn--archive" title="Archive report" aria-label="Archive report">
                            @include('partials.action-icons', ['name' => 'archive'])
                        </button>
                    </form>
                @endif
            @endif
        </div>
    </td>
</tr>
@empty
<tr>
    <td colspan="{{ !empty($isDepartmentHead) ? 7 : 6 }}" class="px-6 py-10 text-center text-sm text-gray-500">
        No defect reports submitted yet.
    </td>
</tr>
@endforelse
