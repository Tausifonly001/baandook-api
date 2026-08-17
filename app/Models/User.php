<?php

namespace App\Models;

use App\Helpers\Database;
use PDO;

class User
{
    public static function findByUsername(string $username): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND deleted_at IS NULL LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        return $user ?: null;
    }

    public static function findById(int $id): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.*, ep.profile_photo, ep.designation as emp_designation,
                   ep.phone, ep.employee_code, ep.date_of_joining, ep.work_model,
                   d.name as department_name
            FROM users u
            LEFT JOIN employee_profiles ep ON u.id = ep.user_id
            LEFT JOIN departments d ON u.department_id = d.id
            WHERE u.id = ? AND u.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findEmployeesByManager(int $managerId): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.id, u.username, u.full_name, u.email, u.role
            FROM users u
            INNER JOIN employee_profiles ep ON u.id = ep.user_id
            WHERE ep.reporting_manager_id = ? AND u.deleted_at IS NULL
            ORDER BY u.full_name ASC
        ");
        $stmt->execute([$managerId]);
        return $stmt->fetchAll();
    }

    public static function getActiveUsers(): array
    {
        $db = Database::getInstance();
        $stmt = $db->query("
            SELECT u.id, u.username, u.full_name, u.email, u.role, u.status,
                   ep.work_model, ep.designation_id, ep.department_id
            FROM users u
            LEFT JOIN employee_profiles ep ON u.id = ep.user_id
            WHERE u.deleted_at IS NULL AND u.status = 'active'
            ORDER BY u.full_name ASC
        ");
        return $stmt->fetchAll();
    }

    public static function getReportingManager(int $userId): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT u.id, u.full_name, u.email
            FROM users u
            INNER JOIN employee_profiles ep ON u.id = ep.reporting_manager_id
            WHERE ep.user_id = ? AND u.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }
}
