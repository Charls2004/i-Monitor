<?php

return [
    /*
    | Number of days ahead to show registration and insurance reminders.
    | Overdue documents are always included.
    */
    'expiry_window_days' => (int) env('REMINDER_EXPIRY_WINDOW_DAYS', 30),
];
