<?php

return [
    // Auth
    ['method' => 'POST', 'path' => '/api/v2/auth/login',    'controller' => \App\Controllers\AuthController::class, 'action' => 'login'],
    ['method' => 'POST', 'path' => '/api/v2/auth/refresh',   'controller' => \App\Controllers\AuthController::class, 'action' => 'refresh'],
    ['method' => 'POST', 'path' => '/api/v2/auth/logout',    'controller' => \App\Controllers\AuthController::class, 'action' => 'logout'],

    // Dashboard
    ['method' => 'GET',  'path' => '/api/v2/dashboard',              'controller' => \App\Controllers\DashboardController::class, 'action' => 'employee'],
    ['method' => 'GET',  'path' => '/api/v2/dashboard/admin',        'controller' => \App\Controllers\DashboardController::class, 'action' => 'admin'],

    // Attendance
    ['method' => 'POST', 'path' => '/api/v2/attendance/checkin',     'controller' => \App\Controllers\AttendanceController::class, 'action' => 'checkIn'],
    ['method' => 'POST', 'path' => '/api/v2/attendance/checkout',    'controller' => \App\Controllers\AttendanceController::class, 'action' => 'checkOut'],
    ['method' => 'GET',  'path' => '/api/v2/attendance/today',       'controller' => \App\Controllers\AttendanceController::class, 'action' => 'today'],
    ['method' => 'GET',  'path' => '/api/v2/attendance/history',     'controller' => \App\Controllers\AttendanceController::class, 'action' => 'history'],
    ['method' => 'GET',  'path' => '/api/v2/attendance/stats',       'controller' => \App\Controllers\AttendanceController::class, 'action' => 'stats'],

    // Work Logs
    ['method' => 'GET',  'path' => '/api/v2/worklogs',               'controller' => \App\Controllers\WorkLogController::class, 'action' => 'index'],
    ['method' => 'POST', 'path' => '/api/v2/worklogs',               'controller' => \App\Controllers\WorkLogController::class, 'action' => 'store'],
    ['method' => 'GET',  'path' => '/api/v2/worklogs/{id}',          'controller' => \App\Controllers\WorkLogController::class, 'action' => 'show'],
    ['method' => 'PUT',  'path' => '/api/v2/worklogs/{id}',          'controller' => \App\Controllers\WorkLogController::class, 'action' => 'update'],

    // Leave
    ['method' => 'GET',  'path' => '/api/v2/leaves',                 'controller' => \App\Controllers\LeaveController::class, 'action' => 'index'],
    ['method' => 'POST', 'path' => '/api/v2/leaves',                 'controller' => \App\Controllers\LeaveController::class, 'action' => 'store'],
    ['method' => 'GET',  'path' => '/api/v2/leaves/balance',         'controller' => \App\Controllers\LeaveController::class, 'action' => 'balance'],

    // Shifts
    ['method' => 'GET',  'path' => '/api/v2/shifts/my',              'controller' => \App\Controllers\ShiftController::class, 'action' => 'myShift'],
    ['method' => 'GET',  'path' => '/api/v2/shifts/schedule',        'controller' => \App\Controllers\ShiftController::class, 'action' => 'schedule'],

    // Notifications
    ['method' => 'GET',  'path' => '/api/v2/notifications',          'controller' => \App\Controllers\NotificationController::class, 'action' => 'index'],
    ['method' => 'GET',  'path' => '/api/v2/notifications/unread',   'controller' => \App\Controllers\NotificationController::class, 'action' => 'unreadCount'],
    ['method' => 'GET',  'path' => '/api/v2/notifications/recent',   'controller' => \App\Controllers\NotificationController::class, 'action' => 'recent'],
    ['method' => 'POST', 'path' => '/api/v2/notifications/read',     'controller' => \App\Controllers\NotificationController::class, 'action' => 'markRead'],
    ['method' => 'POST', 'path' => '/api/v2/notifications/read-all', 'controller' => \App\Controllers\NotificationController::class, 'action' => 'markAllRead'],
    ['method' => 'DELETE','path' => '/api/v2/notifications/{id}',    'controller' => \App\Controllers\NotificationController::class, 'action' => 'destroy'],

    // Profile
    ['method' => 'GET',  'path' => '/api/v2/profile',                'controller' => \App\Controllers\ProfileController::class, 'action' => 'show'],
    ['method' => 'PUT',  'path' => '/api/v2/profile',                'controller' => \App\Controllers\ProfileController::class, 'action' => 'update'],
    ['method' => 'POST', 'path' => '/api/v2/profile/photo',          'controller' => \App\Controllers\ProfileController::class, 'action' => 'uploadPhoto'],
    ['method' => 'POST', 'path' => '/api/v2/profile/password',       'controller' => \App\Controllers\ProfileController::class, 'action' => 'updatePassword'],

    // Admin
    ['method' => 'GET',  'path' => '/api/v2/admin/employees',                'controller' => \App\Controllers\AdminController::class, 'action' => 'employees'],
    ['method' => 'GET',  'path' => '/api/v2/admin/employees/{id}',           'controller' => \App\Controllers\AdminController::class, 'action' => 'employeeDetail'],
    ['method' => 'GET',  'path' => '/api/v2/admin/attendance',               'controller' => \App\Controllers\AdminController::class, 'action' => 'attendanceList'],
    ['method' => 'POST', 'path' => '/api/v2/admin/attendance/override',      'controller' => \App\Controllers\AdminController::class, 'action' => 'attendanceOverride'],
    ['method' => 'GET',  'path' => '/api/v2/admin/worklogs',                  'controller' => \App\Controllers\AdminController::class, 'action' => 'workLogs'],
    ['method' => 'POST', 'path' => '/api/v2/admin/worklogs/{id}/review',     'controller' => \App\Controllers\AdminController::class, 'action' => 'reviewWorkLog'],

    // Device
    ['method' => 'POST', 'path' => '/api/v2/device/register',        'controller' => \App\Controllers\DeviceController::class, 'action' => 'registerToken'],
    ['method' => 'POST', 'path' => '/api/v2/device/unregister',      'controller' => \App\Controllers\DeviceController::class, 'action' => 'unregisterToken'],

    // Setup
    ['method' => 'GET',  'path' => '/api/v2/setup/health',           'controller' => \App\Controllers\SetupController::class, 'action' => 'health'],
    ['method' => 'POST', 'path' => '/api/v2/setup/migrate',          'controller' => \App\Controllers\SetupController::class, 'action' => 'migrate'],
];
