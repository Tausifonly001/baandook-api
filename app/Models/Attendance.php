<?php

namespace App\Models;

use App\Helpers\Database;
use PDO;

class Attendance
{
    public static function findToday(int $userId): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT * FROM attendance
            WHERE user_id = ? AND attendance_date = CURDATE()
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }

    public static function findOpen(int $userId): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT * FROM attendance
            WHERE user_id = ? AND check_in IS NOT NULL AND check_out IS NULL
            ORDER BY attendance_date DESC
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            INSERT INTO attendance
                (user_id, attendance_date, check_in, status, work_model, source, remarks)
            VALUES (?, ?, ?, ?, ?, 'mobile', ?)
        ");
        $stmt->execute([
            $data['user_id'],
            $data['attendance_date'],
            $data['check_in'],
            $data['status'],
            $data['work_model'],
            $data['remarks'] ?? null,
        ]);
        return (int)$db->lastInsertId();
    }

    public static function updateCheckOut(int $id, string $checkOut, string $status, float $workHours): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            UPDATE attendance
            SET check_out = ?, status = ?, work_hours = ?, updated_at = NOW()
            WHERE id = ?
        ");
        return $stmt->execute([$checkOut, $status, $workHours, $id]);
    }

    public static function updateStatus(int $id, string $status): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE attendance SET status = ?, updated_at = NOW() WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }

    public static function getHistory(int $userId, int $limit = 20, int $offset = 0): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT * FROM attendance
            WHERE user_id = ?
            ORDER BY attendance_date DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$userId, $limit, $offset]);
        return $stmt->fetchAll();
    }

    public static function getHistoryCount(int $userId): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT COUNT(*) FROM attendance WHERE user_id = ?");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    public static function getMonthlyStats(int $userId, string $yearMonth): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT
                COUNT(*) as total_days,
                SUM(CASE WHEN status = 'on_time' THEN 1 ELSE 0 END) as on_time,
                SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late,
                SUM(CASE WHEN status = 'half_day' THEN 1 ELSE 0 END) as half_day,
                SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent,
                SUM(CASE WHEN status = 'on_leave' THEN 1 ELSE 0 END) as on_leave,
                COALESCE(SUM(work_hours), 0) as total_hours,
                COALESCE(SUM(overtime_hours), 0) as overtime_hours
            FROM attendance
            WHERE user_id = ? AND DATE_FORMAT(attendance_date, '%Y-%m') = ?
        ");
        $stmt->execute([$userId, $yearMonth]);
        $stats = $stmt->fetch();
        return $stats ?: [
            'total_days' => 0, 'on_time' => 0, 'late' => 0,
            'half_day' => 0, 'absent' => 0, 'on_leave' => 0,
            'total_hours' => 0, 'overtime_hours' => 0,
        ];
    }

    public static function getAllForDate(string $date): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT a.*, u.full_name, u.username, u.role
            FROM attendance a
            INNER JOIN users u ON a.user_id = u.id
            WHERE a.attendance_date = ?
            ORDER BY u.full_name ASC
        ");
        $stmt->execute([$date]);
        return $stmt->fetchAll();
    }

    public static function getPendingCheckouts(): array
    {
        $db = Database::getInstance();
        $stmt = $db->query("
            SELECT a.*, u.full_name
            FROM attendance a
            INNER JOIN users u ON a.user_id = u.id
            WHERE a.check_in IS NOT NULL AND a.check_out IS NULL
            AND a.attendance_date < CURDATE()
        ");
        return $stmt->fetchAll();
    }

    public static function getEmployeesWithoutCheckIn(string $date): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.id, u.full_name, u.username
            FROM users u
            WHERE u.deleted_at IS NULL AND u.status = 'active'
            AND u.id NOT IN (
                SELECT user_id FROM attendance WHERE attendance_date = ?
            )
            AND u.id NOT IN (
                SELECT user_id FROM leave_applications
                WHERE ? BETWEEN start_date AND end_date
                AND status IN ('approved', 'pending')
            )
        ");
        $stmt->execute([$date, $date]);
        return $stmt->fetchAll();
    }
}
