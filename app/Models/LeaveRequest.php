<?php

namespace App\Models;

use App\Helpers\Database;
use PDO;

class LeaveRequest
{
    public static function create(array $data): int
    {
        $db = Database::getInstance();
        $totalDays = 1;
        if (isset($data['start_date'], $data['end_date']) && $data['end_date'] !== $data['start_date']) {
            $start = new \DateTime($data['start_date']);
            $end = new \DateTime($data['end_date']);
            $totalDays = $start->diff($end)->days + 1;
        }
        $stmt = $db->prepare("
            INSERT INTO leave_applications
                (user_id, leave_type_id, start_date, end_date, total_days, reason, status)
            VALUES (?, ?, ?, ?, ?, ?, 'pending')
        ");
        $stmt->execute([
            $data['user_id'],
            $data['leave_type'],
            $data['start_date'],
            $data['end_date'],
            $totalDays,
            $data['reason'],
        ]);
        return (int)$db->lastInsertId();
    }

    public static function getUserLeaves(int $userId, int $limit = 20, int $offset = 0): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT la.*, lt.name as leave_type_name
            FROM leave_applications la
            LEFT JOIN leave_types lt ON la.leave_type_id = lt.id
            WHERE la.user_id = ?
            ORDER BY la.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$userId, $limit, $offset]);
        return $stmt->fetchAll();
    }

    public static function getUserLeavesCount(int $userId): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT COUNT(*) FROM leave_applications WHERE user_id = ?");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    public static function getBalance(int $userId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT lt.name as leave_type, lt.id as leave_type_id,
                   COALESCE(lb.total_allowed, 0) as allotted,
                   COALESCE(lb.used, 0) as used
            FROM leave_types lt
            LEFT JOIN leave_balances lb ON lt.id = lb.leave_type_id AND lb.user_id = ?
            WHERE lt.is_active = 1
        ");
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll();
        $balances = [];
        foreach ($rows as $row) {
            $balances[$row['leave_type']] = [
                'allotted' => (float)$row['allotted'],
                'used'     => (float)$row['used'],
                'balance'  => (float)$row['allotted'] - (float)$row['used'],
            ];
        }
        return $balances;
    }

    public static function findById(int $id): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT la.*, u.full_name as user_name, lt.name as leave_type_name
            FROM leave_applications la
            INNER JOIN users u ON la.user_id = u.id
            LEFT JOIN leave_types lt ON la.leave_type_id = lt.id
            WHERE la.id = ?
            LIMIT 1
        ");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }
}
