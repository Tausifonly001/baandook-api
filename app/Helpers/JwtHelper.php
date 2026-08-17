<?php

namespace App\Helpers;

class JwtHelper
{
    private static function getConfig(): array
    {
        return require __DIR__ . '/../../config/jwt.php';
    }

    public static function generateAccessToken(int $userId, string $role): string
    {
        $config = self::getConfig();
        $now = time();
        $payload = [
            'iss'  => $config['issuer'],
            'iat'  => $now,
            'exp'  => $now + $config['access_expiry'],
            'sub'  => $userId,
            'role' => $role,
            'type' => 'access',
        ];
        return \BaandookJWT::encode($payload, $config['secret'], $config['algorithm']);
    }

    public static function generateRefreshToken(): string
    {
        return bin2hex(random_bytes(32));
    }

    public static function validateAccessToken(string $token): ?object
    {
        $config = self::getConfig();
        $payload = \BaandookJWT::decode($token, $config['secret'], $config['algorithm']);
        if (!$payload || !isset($payload->type) || $payload->type !== 'access') {
            return null;
        }
        return $payload;
    }
}
