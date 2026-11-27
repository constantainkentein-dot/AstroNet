<?php

declare(strict_types=1);

use Astronet\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'ASTRONET'),
    'env' => Env::get('APP_ENV', 'local'),
    'debug' => Env::getBool('APP_DEBUG', false),
    'url' => Env::get('APP_URL', 'http://astronet.test'),
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Jakarta'),
    'key' => Env::get('APP_KEY', ''),

    'auth' => [
        'token_ttl_hours' => Env::getInt('AUTH_TOKEN_TTL_HOURS', 24),
        'cookie_name' => Env::get('AUTH_COOKIE_NAME', 'astronet_session'),
        'cookie_secure' => Env::getBool('AUTH_COOKIE_SECURE', false),
    ],

    'otp' => [
        'expiry_minutes' => Env::getInt('OTP_EXPIRY_MINUTES', 10),
        'max_attempts' => Env::getInt('OTP_MAX_ATTEMPTS', 5),
        'resend_cooldown_seconds' => Env::getInt('OTP_RESEND_COOLDOWN_SECONDS', 60),
        'reset_token_expiry_minutes' => Env::getInt('RESET_TOKEN_EXPIRY_MINUTES', 15),
    ],

    'cors' => [
        'allowed_origins' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) Env::get('CORS_ALLOWED_ORIGINS', 'http://astronet.test,http://localhost'))
        ))),
    ],
];
