@if($report->status === 'awaiting_signature')
    <span class="maint-badge defect-status-badge--staff-approval" style="background:#fffbeb; color:#92400e; border:1px solid #fde68a;">{{ __('statuses.staff_approval') }}</span>
@elseif($report->status === 'maintenance_created' && $report->maintenance)
    @if($report->maintenance->is_paid)
        <span class="maint-badge maint-badge--paid">Paid</span>
    @else
        <span class="maint-badge maint-badge--repair">Unpaid</span>
    @endif
@else
    <span class="maint-badge maint-badge--paid">Maintenance Created</span>
@endif
