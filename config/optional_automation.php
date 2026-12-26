<?php

return [
    // Remain disabled until T-06/T-08 and the official Friday cutoff are approved.
    'backup_approved' => (bool) env('BACKUP_AUTOMATION_APPROVED', false),
    'backup_time_wib' => env('BACKUP_AUTOMATION_TIME_WIB'),
    'reminder_approved' => (bool) env('FRIDAY_REMINDER_APPROVED', false),
    'reminder_time_wib' => env('FRIDAY_REMINDER_TIME_WIB'),
];
