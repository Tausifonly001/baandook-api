<?php

class BaandookJWT
{
    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/'));
    }

    public static function encode(array $payload, string $secret, string $algo = 'HS256'): string
    {
        $header = ['typ' => 'JWT', 'alg' => $algo];
        $segments = [];
        $segments[] = self::base64UrlEncode(json_encode($header));
        $segments[] = self::base64UrlEncode(json_encode($payload));
        $signingInput = implode('.', $segments);
        $signature = self::sign($signingInput, $secret, $algo);
        $segments[] = self::base64UrlEncode($signature);
        return implode('.', $segments);
    }

    public static function decode(string $token, string $secret, string $algo = 'HS256'): ?object
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$headerB64, $payloadB64, $signatureB64] = $parts;
        $signingInput = "{$headerB64}.{$payloadB64}";
        $signature = self::base64UrlDecode($signatureB64);
        $expectedSignature = self::sign($signingInput, $secret, $algo);
        if (!hash_equals($expectedSignature, $signature)) {
            return null;
        }
        $payload = json_decode(self::base64UrlDecode($payloadB64));
        if (!$payload) {
            return null;
        }
        if (isset($payload->exp) && $payload->exp < time()) {
            return null;
        }
        return $payload;
    }

    private static function sign(string $input, string $secret, string $algo): string
    {
        return match ($algo) {
            'HS256' => hash_hmac('sha256', $input, $secret, true),
            'HS384' => hash_hmac('sha384', $input, $secret, true),
            'HS512' => hash_hmac('sha512', $input, $secret, true),
            default => hash_hmac('sha256', $input, $secret, true),
        };
    }
}
