<?php

namespace App\Services;

use App\Helpers\Database;
use App\Helpers\JwtHelper;
use App\Models\User;
use PDO;

class AuthService
{
    public function login(string $username, string $password, ?string $fcmToken = null, ?string $deviceInfo = null): array
    {
        $user = User::findByUsername($username);
        if (!$user) {
            throw new \RuntimeException('Invalid credentials');
        }
        if ($user['status'] !== 'active') {
            throw new \RuntimeException('Account is inactive');
        }
        if (!password_verify($password, $user['password'])) {
            $this->logLoginAttempt($username, false);
            throw new \RuntimeException('Invalid credentials');
        }

        $this->logLoginAttempt($username, true);

        $accessToken = JwtHelper::generateAccessToken($user['id'], $user['role']);
        $refreshToken = JwtHelper::generateRefreshToken();
        $this->storeRefreshToken($user['id'], $refreshToken, $fcmToken, $deviceInfo);
        $employee = User::findById($user['id']);

        return [
            'access_token'  => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_in'    => 3600,
            'user'          => $this->sanitizeUser($employee ?? $user),
        ];
    }

    public function refreshAccessToken(string $refreshToken): array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            SELECT * FROM mobile_tokens
            WHERE refresh_token = ? AND revoked_at IS NULL AND expires_at > NOW()
            LIMIT 1
        ");
        $stmt->execute([$refreshToken]);
        $tokenData = $stmt->fetch();
        if (!$tokenData) {
            throw new \RuntimeException('Invalid or expired refresh token');
        }
        $user = User::findById($tokenData['user_id']);
        if (!$user || $user['status'] !== 'active') {
            throw new \RuntimeException('User not found or inactive');
        }
        $newAccessToken = JwtHelper::generateAccessToken($user['id'], $user['role']);
        $newRefreshToken = JwtHelper::generateRefreshToken();
        $this->revokeRefreshToken($refreshToken);
        $this->storeRefreshToken($user['id'], $newRefreshToken, $tokenData['fcm_token']);

        return [
            'access_token'  => $newAccessToken,
            'refresh_token' => $newRefreshToken,
            'expires_in'    => 3600,
            'user'          => $this->sanitizeUser($user),
        ];
    }

    public function logout(int $userId, ?string $refreshToken = null): void
    {
        $db = Database::getInstance();
        if ($refreshToken) {
            $this->revokeRefreshToken($refreshToken);
        }
        $stmt = $db->prepare("UPDATE mobile_tokens SET revoked_at = NOW() WHERE user_id = ? AND revoked_at IS NULL");
        $stmt->execute([$userId]);
    }

    private function storeRefreshToken(int $userId, string $refreshToken, ?string $fcmToken = null, ?string $deviceInfo = null): void
    {
        $db = Database::getInstance();
        $config = require __DIR__ . '/../../config/jwt.php';
        $expiresAt = date('Y-m-d H:i:s', time() + $config['refresh_expiry']);
        $stmt = $db->prepare("
            INSERT INTO mobile_tokens (user_id, refresh_token, fcm_token, device_info, expires_at)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $userId,
            $refreshToken,
            $fcmToken,
            $deviceInfo,
            $expiresAt,
        ]);
    }

    private function revokeRefreshToken(string $refreshToken): void
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE mobile_tokens SET revoked_at = NOW() WHERE refresh_token = ?");
        $stmt->execute([$refreshToken]);
    }

    private function logLoginAttempt(string $username, bool $success): void
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            INSERT INTO login_logs (username, ip_address, success, user_agent)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->execute([
            $username,
            $_SERVER['REMOTE_ADDR'] ?? 'unknown',
            $success ? 1 : 0,
            $_SERVER['HTTP_USER_AGENT'] ?? 'mobile-app',
        ]);
    }

    private function sanitizeUser(array $user): array
    {
        unset($user['password']);
        return [
            'id'             => (int)$user['id'],
            'username'       => $user['username'],
            'full_name'      => $user['full_name'],
            'email'          => $user['email'],
            'role'           => $user['role'],
            'status'         => $user['status'],
            'work_model'     => $user['work_model'] ?? 'on_site',
            'department'     => $user['department_name'] ?? $user['department'] ?? null,
            'designation'    => $user['designation_name'] ?? $user['designation'] ?? null,
            'employee_code'  => $user['employee_code'] ?? null,
            'phone'          => $user['phone'] ?? null,
            'profile_photo'  => $user['profile_photo'] ?? null,
            'date_of_joining'=> $user['date_of_joining'] ?? null,
        ];
    }
}
