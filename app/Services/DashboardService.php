<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\User;

class DashboardService
{
    public function __construct(
        private AttendanceService $attendanceService,
        private WorkLogService    $workLogService,
        private NotificationService $notificationService,
        private ShiftService      $shiftService,
    ) {}

    public function getEmployeeDashboard(int $userId): array
    {
        $todayAttendance = $this->attendanceService->getTodayStatus($userId);
        $recentHistory = Attendance::getHistory($userId, 5, 0);
        $monthlyStats = $this->attendanceService->getMonthlyStats($userId);
        $recentWorkLogs = \App\Models\WorkLog::getUserLogs($userId, 5, 0);
        $upcomingHolidays = $this->attendanceService->getUpcomingHolidays(3);
        $notifications = $this->notificationService->getRecent($userId, 5);
        $unreadCount = $this->notificationService->getUnreadCount($userId);
        $currentShift = $this->shiftService->getMyShift($userId);
        $isHoliday = $this->attendanceService->isHoliday(date('Y-m-d'));
        $isWeekOff = $this->attendanceService->isWeekOff(date('Y-m-d'));
        $user = User::findById($userId);
        $notices = $this->getActiveNotices();

        return [
            'today_attendance'   => $todayAttendance,
            'recent_history'     => $recentHistory,
            'monthly_stats'      => $monthlyStats,
            'recent_work_logs'   => $recentWorkLogs,
            'upcoming_holidays'  => $upcomingHolidays,
            'recent_notifications' => $notifications,
            'unread_count'       => $unreadCount,
            'current_shift'      => $currentShift,
            'is_holiday'         => $isHoliday,
            'is_week_off'        => $isWeekOff,
            'work_model'         => $user['work_model'] ?? 'on_site',
            'notices'            => $notices,
        ];
    }

    public function getAdminStats(int $adminId): array
    {
        $db = \App\Helpers\Database::getInstance();
        $today = date('Y-m-d');

        $totalEmployees = (int)$db->query("SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND status = 'active'")->fetchColumn();

        $presentToday = (int)$db->query("SELECT COUNT(*) FROM attendance WHERE attendance_date = '$today' AND status IN ('on_time','late')")->fetchColumn();

        $absentToday = (int)$db->query("SELECT COUNT(*) FROM users u WHERE u.deleted_at IS NULL AND u.status = 'active' AND u.role = 'employee' AND u.id NOT IN (SELECT user_id FROM attendance WHERE attendance_date = '$today')")->fetchColumn();

        $pendingLeaves = (int)$db->query("SELECT COUNT(*) FROM leave_applications WHERE status = 'pending'")->fetchColumn();

        $pendingWorkLogs = (int)$db->query("SELECT COUNT(*) FROM work_logs WHERE admin_status = 'pending'")->fetchColumn();

        $upcomingHolidays = $this->attendanceService->getUpcomingHolidays(3);

        $recentHistory = \App\Models\Attendance::getHistory($adminId, 5, 0);
        $recentWorkLogs = \App\Models\WorkLog::getUserLogs($adminId, 5, 0);
        $notifications = $this->notificationService->getRecent($adminId, 5);
        $unreadCount = $this->notificationService->getUnreadCount($adminId);

        return [
            'total_employees'    => $totalEmployees,
            'present_today'      => $presentToday,
            'absent_today'       => $absentToday,
            'pending_leaves'     => $pendingLeaves,
            'pending_work_logs'  => $pendingWorkLogs,
            'upcoming_holidays'  => $upcomingHolidays,
            'recent_history'     => $recentHistory,
            'recent_work_logs'   => $recentWorkLogs,
            'recent_notifications' => $notifications,
            'unread_count'       => $unreadCount,
        ];
    }

    private function getActiveNotices(): array
    {
        $db = \App\Helpers\Database::getInstance();
        $stmt = $db->query("
            SELECT * FROM notices
            WHERE is_active = 1
            ORDER BY CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'normal' THEN 3 WHEN 'low' THEN 4 ELSE 5 END, created_at DESC
            LIMIT 10
        ");
        return $stmt->fetchAll();
    }
}
