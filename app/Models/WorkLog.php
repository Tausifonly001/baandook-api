<?php

namespace App\Models;

use App\Helpers\Database;
use PDO;

class WorkLog
{
    public static function create(array $data): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            INSERT INTO work_logs
                (user_id, work_date, task_title, project, summary, description, status, blockers, remarks)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $data['user_id'],
            $data['work_date'],
            $data['task_title'],
            $data['project'],
            $data['summary'],
            $data['description'],
            $data['status'] ?? 'in_progress',
            $data['blockers'] ?? null,
            $data['remarks'] ?? null,
        ]);
        return (int)$db->lastInsertId();
    }

    public static function update(int $id, array $data): bool
    {
        $db = Database::getInstance();
        $fields = [];
        $values = [];
        foreach (['work_date', 'task_title', 'project', 'summary', 'description', 'status', 'blockers', 'remarks'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = ?";
                $values[] = $data[$field];
            }
        }
        if (empty($fields)) {
            return false;
        }
        $values[] = $id;
        $stmt = $db->prepare("UPDATE work_logs SET " . implode(', ', $fields) . ", updated_at = NOW() WHERE id = ?");
        return $stmt->execute($values);
    }

    public static function findById(int $id): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT w.*, u.full_name as user_name
            FROM work_logs w
            INNER JOIN users u ON w.user_id = u.id
            WHERE w.id = ?
            LIMIT 1
        ");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function getUserLogs(int $userId, int $limit = 20, int $offset = 0): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT * FROM work_logs
            WHERE user_id = ?
            ORDER BY created_at DESC
            LIMIT ? OFFSET ?
        ");
        $stmt->execute([$userId, $limit, $offset]);
        return $stmt->fetchAll();
    }

    public static function getUserLogsCount(int $userId): int
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT COUNT(*) FROM work_logs WHERE user_id = ?");
        $stmt->execute([$userId]);
        return (int)$stmt->fetchColumn();
    }

    public static function getAllLogs(array $filters, int $limit = 20, int $offset = 0): array
    {
        $db = Database::getInstance();
        $where = [];
        $params = [];
        if (!empty($filters['admin_status'])) {
            $where[] = "w.admin_status = ?";
            $params[] = $filters['admin_status'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = "w.user_id = ?";
            $params[] = $filters['user_id'];
        }
        if (!empty($filters['date_from'])) {
            $where[] = "w.work_date >= ?";
            $params[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $where[] = "w.work_date <= ?";
            $params[] = $filters['date_to'];
        }
        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $db->prepare("
            SELECT w.*, u.full_name as user_name
            FROM work_logs w
            INNER JOIN users u ON w.user_id = u.id
            {$whereClause}
            ORDER BY w.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $params[] = $limit;
        $params[] = $offset;
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getAllLogsCount(array $filters): int
    {
        $db = Database::getInstance();
        $where = [];
        $params = [];
        if (!empty($filters['admin_status'])) {
            $where[] = "admin_status = ?";
            $params[] = $filters['admin_status'];
        }
        if (!empty($filters['user_id'])) {
            $where[] = "user_id = ?";
            $params[] = $filters['user_id'];
        }
        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $stmt = $db->prepare("SELECT COUNT(*) FROM work_logs {$whereClause}");
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public static function review(int $id, string $adminStatus, ?string $adminRemarks, int $reviewedBy): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            UPDATE work_logs
            SET admin_status = ?, admin_remarks = ?, reviewed_by = ?, reviewed_at = NOW(), updated_at = NOW()
            WHERE id = ?
        ");
        return $stmt->execute([$adminStatus, $adminRemarks, $reviewedBy, $id]);
    }

    public static function getPendingCount(): int
    {
        $db = Database::getInstance();
        $stmt = $db->query("SELECT COUNT(*) FROM work_logs WHERE admin_status = 'pending'");
        return (int)$stmt->fetchColumn();
    }

    public static function belongsToUser(int $id, int $userId): bool
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT COUNT(*) FROM work_logs WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        return $stmt->fetchColumn() > 0;
    }
}
