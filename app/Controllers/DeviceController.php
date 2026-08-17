<?php

namespace App\Controllers;

use App\Helpers\Database;
use App\Helpers\ResponseHelper;
use App\Middleware\AuthMiddleware;

class DeviceController
{
    public function registerToken(): void
    {
        $payload = AuthMiddleware::authenticate();
        $input = json_decode(file_get_contents('php://input'), true);
        $fcmToken = $input['fcm_token'] ?? '';
        $deviceId = $input['device_id'] ?? '';
        if (!$fcmToken) {
            ResponseHelper::validationError(['fcm_token is required']);
        }
        $db = Database::getInstance();
        $stmt = $db->prepare("
            INSERT INTO mobile_push_tokens (user_id, fcm_token, device_id)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE fcm_token = VALUES(fcm_token), is_active = 1, updated_at = NOW()
        ");
        $stmt->execute([$payload->sub, $fcmToken, $deviceId]);
        ResponseHelper::success(null, 'Device registered');
    }

    public function unregisterToken(): void
    {
        $payload = AuthMiddleware::authenticate();
        $input = json_decode(file_get_contents('php://input'), true);
        $fcmToken = $input['fcm_token'] ?? '';
        if (!$fcmToken) {
            ResponseHelper::validationError(['fcm_token is required']);
        }
        $db = Database::getInstance();
        $stmt = $db->prepare("UPDATE mobile_push_tokens SET is_active = 0 WHERE user_id = ? AND fcm_token = ?");
        $stmt->execute([$payload->sub, $fcmToken]);
        ResponseHelper::success(null, 'Device unregistered');
    }
}
