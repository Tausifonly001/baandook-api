<?php

namespace App\Services;

use App\Helpers\Database;
use App\Models\User;
use PDO;

class ProfileService
{
    public function getProfile(int $userId): ?array
    {
        $user = User::findById($userId);
        if (!$user) {
            return null;
        }
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT * FROM employee_profiles WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $profile = $stmt->fetch();
        $manager = User::getReportingManager($userId);
        unset($user['password']);
        return [
            'user'    => $user,
            'profile' => $profile,
            'manager' => $manager,
        ];
    }

    public function updateProfile(int $userId, array $data): array
    {
        $db = Database::getInstance();
        $allowedFields = ['phone', 'date_of_birth', 'gender', 'blood_group', 'marital_status',
                          'emergency_contact_name', 'emergency_contact_phone',
                          'current_address', 'permanent_address', 'city', 'state',
                          'bank_name', 'bank_account_no', 'ifsc_code', 'pan_number', 'aadhar_number'];
        $updates = [];
        $params = [];
        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $updates[] = "{$field} = ?";
                $params[] = $data[$field];
            }
        }
        if (!empty($updates)) {
            $exists = $db->prepare("SELECT COUNT(*) FROM employee_profiles WHERE user_id = ?");
            $exists->execute([$userId]);
            if ($exists->fetchColumn() > 0) {
                $params[] = $userId;
                $stmt = $db->prepare("UPDATE employee_profiles SET " . implode(', ', $updates) . " WHERE user_id = ?");
                $stmt->execute($params);
            } else {
                $fields = array_keys($data);
                $validFields = array_intersect($fields, $allowedFields);
                if (!empty($validFields)) {
                    $colNames = 'user_id, ' . implode(', ', $validFields);
                    $placeholders = '?, ' . rtrim(str_repeat('?, ', count($validFields)), ', ');
                    $bindParams = [$userId];
                    foreach ($validFields as $f) {
                        $bindParams[] = $data[$f];
                    }
                    $stmt = $db->prepare("INSERT INTO employee_profiles ({$colNames}) VALUES ({$placeholders})");
                    $stmt->execute($bindParams);
                }
            }
        }
        return $this->getProfile($userId);
    }

    public function updatePhoto(int $userId, string $photoPath): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            INSERT INTO employee_profiles (user_id, profile_photo)
            VALUES (?, ?)
            ON DUPLICATE KEY UPDATE profile_photo = ?
        ");
        $stmt->execute([$userId, $photoPath, $photoPath]);
        return $this->getProfile($userId);
    }

    public function updatePassword(int $userId, string $currentPassword, string $newPassword): void
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($currentPassword, $user['password'])) {
            throw new \RuntimeException('Current password is incorrect');
        }
        $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
    }
}
