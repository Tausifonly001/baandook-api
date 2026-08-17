<?php

namespace App\Services;

use App\Helpers\Database;
use App\Models\Attendance;
use App\Models\User;
use PDO;

class AttendanceService
{
    public function getPolicy(int $userId, ?string $workModel = null): array
    {
        $db = Database::getInstance();
        $defaults = require __DIR__ . '/../../config/app.php';
        $policy = $defaults['attendance'];
        if ($workModel) {
            $stmt = $db->prepare("
                SELECT office_start, office_end, late_threshold, grace_end, half_day_start
                FROM work_model_schedules
                WHERE work_model = ? LIMIT 1
            ");
            $stmt->execute([$workModel]);
            $modelPolicy = $stmt->fetch();
            if ($modelPolicy) {
                $policy = array_merge($policy, $modelPolicy);
            }
        }
        $stmt = $db->query("SELECT * FROM attendance_policy LIMIT 1");
        $basePolicy = $stmt->fetch();
        if ($basePolicy) {
            $policy = array_merge($policy, $basePolicy);
        }
        return $policy;
    }

    public function calculateStatus(string $checkInTime, int $userId, ?string $workModel = null): string
    {
        $policy = $this->getPolicy($userId, $workModel);
        $checkIn = strtotime($checkInTime);
        $lateThreshold = strtotime(date('Y-m-d') . ' ' . ($policy['late_threshold'] ?? '10:40:00'));
        $halfDayStart = strtotime(date('Y-m-d') . ' ' . ($policy['half_day_start'] ?? '11:01:00'));

        if ($checkIn <= $lateThreshold) {
            return 'on_time';
        }
        if ($checkIn <= $halfDayStart) {
            return 'late';
        }
        return 'half_day';
    }

    public function checkIn(int $userId): array
    {
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $existing = Attendance::findToday($userId);
        if ($existing) {
            throw new \RuntimeException('Already checked in today');
        }
        if ($this->isHoliday($today)) {
            throw new \RuntimeException('Cannot check in on a holiday');
        }
        if ($this->isWeekOff($today)) {
            throw new \RuntimeException('Cannot check in on a week off');
        }
        $user = User::findById($userId);
        $workModel = $user['work_model'] ?? 'on_site';
        $status = $this->calculateStatus($now, $userId, $workModel);
        $id = Attendance::create([
            'user_id'         => $userId,
            'attendance_date' => $today,
            'check_in'        => $now,
            'status'          => $status,
            'work_model'      => $workModel,
            'remarks'         => 'Checked in via mobile app',
        ]);
        return [
            'id'              => $id,
            'check_in'        => $now,
            'status'          => $status,
            'attendance_date' => $today,
        ];
    }

    public function checkOut(int $userId): array
    {
        $record = Attendance::findOpen($userId);
        if (!$record) {
            throw new \RuntimeException('No open check-in record found');
        }
        $now = date('Y-m-d H:i:s');
        $checkIn = strtotime($record['check_in']);
        $checkOut = strtotime($now);
        $workHours = round(($checkOut - $checkIn) / 3600, 2);
        $policy = $this->getPolicy($userId, $record['work_model']);
        $minHours = $policy['min_work_hours'] ?? 8.0;
        if ($workHours < $minHours) {
            $status = 'half_day';
        } else {
            $status = $record['status'] === 'on_time' ? 'on_time' : 'late';
        }
        $overtimeHours = max(0, $workHours - ($policy['overtime_threshold'] ?? 9.0));
        Attendance::updateCheckOut($record['id'], $now, $status, $workHours);
        return [
            'id'              => $record['id'],
            'check_in'        => $record['check_in'],
            'check_out'       => $now,
            'work_hours'      => $workHours,
            'status'          => $status,
            'overtime_hours'  => round($overtimeHours, 2),
        ];
    }

    public function getTodayStatus(int $userId): ?array
    {
        $record = Attendance::findToday($userId);
        if (!$record) {
            return null;
        }
        return [
            'id'              => (int)$record['id'],
            'attendance_date' => $record['attendance_date'],
            'check_in'        => $record['check_in'],
            'check_out'       => $record['check_out'],
            'status'          => $record['status'],
            'work_hours'      => $record['work_hours'] ? (float)$record['work_hours'] : null,
            'work_model'      => $record['work_model'],
            'source'          => $record['source'],
            'overtime_hours'  => $record['overtime_hours'] ? (float)$record['overtime_hours'] : 0,
            'break_duration'  => (int)$record['break_duration'],
        ];
    }

    public function getHistory(int $userId, int $page = 1, int $perPage = 20): array
    {
        $offset = ($page - 1) * $perPage;
        $items = Attendance::getHistory($userId, $perPage, $offset);
        $total = Attendance::getHistoryCount($userId);
        $items = array_map(function ($item) {
            $item['id'] = (int)$item['id'];
            $item['work_hours'] = $item['work_hours'] ? (float)$item['work_hours'] : null;
            $item['overtime_hours'] = $item['overtime_hours'] ? (float)$item['overtime_hours'] : 0;
            return $item;
        }, $items);
        return ['items' => $items, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
    }

    public function getMonthlyStats(int $userId, ?string $yearMonth = null): array
    {
        $yearMonth = $yearMonth ?: date('Y-m');
        return Attendance::getMonthlyStats($userId, $yearMonth);
    }

    public function isHoliday(string $date): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT COUNT(*) FROM holidays WHERE holiday_date = ?");
        $stmt->execute([$date]);
        return $stmt->fetchColumn() > 0;
    }

    public function isWeekOff(string $date): bool
    {
        $db = Database::getInstance();
        $dayOfWeek = date('w', strtotime($date));
        $stmt = $db->query("SELECT `pattern` FROM week_offs_config LIMIT 1");
        $config = $stmt->fetch();
        $pattern = $config['pattern'] ?? 'sunday_off';
        return match ($pattern) {
            'sunday_off'   => $dayOfWeek == 0,
            'sat_sun_off'  => $dayOfWeek == 0 || $dayOfWeek == 6,
            'alt_saturdays' => $dayOfWeek == 0 || ($dayOfWeek == 6 && $this->isAlternateSaturday($date)),
            default        => $dayOfWeek == 0,
        };
    }

    private function isAlternateSaturday(string $date): bool
    {
        $dayOfMonth = (int)date('j', strtotime($date));
        $month = (int)date('n', strtotime($date));
        $year = (int)date('Y', strtotime($date));
        $firstDay = (int)date('w', strtotime("{$year}-{$month}-01"));
        $firstSaturday = $firstDay <= 6 ? (6 - $firstDay + 1) : 1;
        $weekNumber = (int)ceil(($dayOfMonth - $firstSaturday + 1) / 7);
        return $weekNumber % 2 === 0;
    }

    public function getUpcomingHolidays(int $limit = 3): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT * FROM holidays
            WHERE holiday_date >= CURDATE()
            ORDER BY holiday_date ASC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    public function getAllForDate(string $date): array
    {
        $policy = $this->getPolicy(0);
        $items = Attendance::getAllForDate($date);
        return array_map(function ($item) use ($policy) {
            $item['id'] = (int)$item['id'];
            $item['work_hours'] = $item['work_hours'] ? (float)$item['work_hours'] : null;
            return $item;
        }, $items);
    }

    public function adminOverride(int $id, string $newStatus, int $adminId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM attendance WHERE id = ?");
        $stmt->execute([$id]);
        $record = $stmt->fetch();
        if (!$record) {
            throw new \RuntimeException('Attendance record not found');
        }
        $validStatuses = ['on_time', 'late', 'half_day', 'present', 'absent', 'on_leave'];
        if (!in_array($newStatus, $validStatuses)) {
            throw new \RuntimeException('Invalid status');
        }
        Attendance::updateStatus($id, $newStatus);
        if (($record['is_auto_deducted'] ?? 0) && $newStatus !== 'on_leave') {
            $this->refundAutoLeave($record['user_id'], $record['leave_deducted_id']);
            $stmt = $db->prepare("UPDATE attendance SET is_auto_deducted = 0, leave_deducted_id = NULL WHERE id = ?");
            $stmt->execute([$id]);
        }
        return ['id' => $id, 'new_status' => $newStatus];
    }

    private function refundAutoLeave(int $userId, ?int $leaveDeductedId): void
    {
        if (!$leaveDeductedId) return;
        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE leave_balances SET used_days = used_days - 1 WHERE id = ? AND user_id = ?");
        $stmt->execute([$leaveDeductedId, $userId]);
    }
}
