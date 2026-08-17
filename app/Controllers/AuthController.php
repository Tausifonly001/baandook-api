<?php

namespace App\Controllers;

use App\Helpers\ResponseHelper;
use App\Middleware\AuthMiddleware;
use App\Services\AuthService;

class AuthController
{
    private AuthService $authService;

    public function __construct()
    {
        $this->authService = new AuthService();
    }

    public function login(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';
        $fcmToken = $input['fcm_token'] ?? null;
        $deviceInfo = $input['device_info'] ?? null;

        if (!$username || !$password) {
            ResponseHelper::validationError(['Username and password are required']);
        }
        try {
            $result = $this->authService->login($username, $password, $fcmToken, $deviceInfo);
            ResponseHelper::success($result, 'Login successful');
        } catch (\RuntimeException $e) {
            ResponseHelper::error($e->getMessage(), 401);
        }
    }

    public function refresh(): void
    {
        $input = json_decode(file_get_contents('php://input'), true);
        $refreshToken = $input['refresh_token'] ?? '';
        if (!$refreshToken) {
            ResponseHelper::validationError(['refresh_token is required']);
        }
        try {
            $result = $this->authService->refreshAccessToken($refreshToken);
            ResponseHelper::success($result, 'Token refreshed');
        } catch (\RuntimeException $e) {
            ResponseHelper::error($e->getMessage(), 401);
        }
    }

    public function logout(): void
    {
        $payload = AuthMiddleware::authenticate();
        $input = json_decode(file_get_contents('php://input'), true);
        $refreshToken = $input['refresh_token'] ?? null;
        $this->authService->logout($payload->sub, $refreshToken);
        ResponseHelper::success(null, 'Logged out successfully');
    }
}
