<?php

namespace App\Services;

use App\Helpers\Database;
use PDO;

class ShiftService
{
    public function getMyShift(int $userId): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT s.*, sa.effective_from, sa.effective_to
            FROM shift_assignments sa
            INNER JOIN shifts s ON sa.shift_id = s.id
            WHERE sa.user_id = ?
            AND (sa.effective_from IS NULL OR sa.effective_from <= CURDATE())
            AND (sa.effective_to IS NULL OR sa.effective_to >= CURDATE())
            ORDER BY sa.created_at DESC
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }

    public function getSchedule(int $userId, string $yearMonth): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT srs.*, s.name as shift_name, s.start_time, s.end_time
            FROM shift_rotation_schedules srs
            INNER JOIN shifts s ON srs.shift_id = s.id
            WHERE srs.user_id = ? AND DATE_FORMAT(srs.schedule_date, '%Y-%m') = ?
            ORDER BY srs.schedule_date ASC
        ");
        $stmt->execute([$userId, $yearMonth]);
        return $stmt->fetchAll();
    }
}
