<?php

namespace App\Middleware;

use App\Helpers\JwtHelper;
use App\Helpers\ResponseHelper;

class AuthMiddleware
{
    public static function authenticate(): object
    {
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (!preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches)) {
            ResponseHelper::unauthorized('Missing or invalid authorization header');
        }
        $token = $matches[1];
        $payload = JwtHelper::validateAccessToken($token);
        if (!$payload) {
            ResponseHelper::unauthorized('Invalid or expired token');
        }
        return $payload;
    }

    public static function requireRole(string ...$roles): object
    {
        $payload = self::authenticate();
        if (!in_array($payload->role ?? '', $roles)) {
            ResponseHelper::forbidden('Insufficient permissions');
        }
        return $payload;
    }
}
