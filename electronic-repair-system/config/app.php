<?php
/**
 * General application settings.
 */
return [
    'name'             => env('APP_NAME', 'RepairDesk'),
    'debug'            => filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
    'session_lifetime' => (int) env('SESSION_LIFETIME', '30'), // minutes of inactivity
    'per_page'         => 15,                                  // rows per page in lists
    'login_max_attempts' => 5,                                 // failed logins allowed ...
    'login_lockout_minutes' => 15,                             // ... within this many minutes
];
