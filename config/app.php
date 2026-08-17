<?php

return [
    'name'  => 'Baandook API',
    'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'url'   => $_ENV['APP_URL'] ?? 'http://api.baandook.local',
    'timezone' => 'Asia/Kolkata',

    'attendance' => [
        'office_start'          => '10:30:00',
        'office_end'            => '19:00:00',
        'late_threshold'        => '10:40:00',
        'grace_end'             => '11:00:00',
        'half_day_start'        => '11:01:00',
        'auto_leave_deadline'   => '19:00:00',
        'min_work_hours'        => 8.0,
        'overtime_threshold'    => 9.0,
        'auto_leave_deduction'  => true,
    ],

    'pagination' => [
        'per_page' => 20,
    ],
];
