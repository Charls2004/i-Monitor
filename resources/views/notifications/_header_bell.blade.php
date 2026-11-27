@if(auth()->user()->hasAnyRole(['admin', 'staff1', 'staff2', 'fuel_staff', 'department_head', 'driver']))
<div class="im-notification-bell" data-notification-bell
     data-feed-url="{{ route('notifications.dropdown') }}"
     data-mark-all-url="{{ route('notifications.mark-all-read') }}"
     data-csrf-token="{{ csrf_token() }}">
    <button type="button" class="im-notification-bell__toggle" data-notification-toggle
            aria-label="Notifications" aria-haspopup="true" aria-expanded="false" aria-controls="notificationBellPanel">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/>
        </svg>
        <span class="im-notification-bell__badge" data-notification-count hidden></span>
    </button>
    <div id="notificationBellPanel" class="im-notification-panel" data-notification-panel hidden>
        <div class="im-notification-panel__header">
            <h2>Notifications</h2>
            <button type="button" data-notification-mark-all>Mark all as read</button>
        </div>
        <div class="im-notification-panel__list" data-notification-list aria-live="polite">
            <p class="im-notification-panel__empty">Loading notifications...</p>
        </div>
        <a class="im-notification-panel__footer" href="{{ route('notifications.index') }}">View all notifications</a>
    </div>
</div>
@endif
