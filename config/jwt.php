<?php

return [
    'secret'         => $_ENV['JWT_SECRET'] ?? 'baandook_mobile_jwt_secret_change_in_production',
    'access_expiry'  => (int)($_ENV['JWT_ACCESS_EXPIRY'] ?? 3600),
    'refresh_expiry' => (int)($_ENV['JWT_REFRESH_EXPIRY'] ?? 2592000),
    'algorithm'      => 'HS256',
    'issuer'         => 'baandook-api',
];
