<?php

declare(strict_types=1);

use Astronet\Core\Env;

return [
    'enabled' => Env::getBool('MAIL_ENABLED', false),
    'host' => Env::get('MAIL_HOST', 'smtp.gmail.com'),
    'port' => Env::getInt('MAIL_PORT', 587),
    'encryption' => Env::get('MAIL_ENCRYPTION', 'tls'),
    'username' => Env::get('MAIL_USERNAME', ''),
    'password' => Env::get('MAIL_PASSWORD', ''),
    'from_address' => Env::get('MAIL_FROM_ADDRESS', 'no-reply@astronet.local'),
    'from_name' => Env::get('MAIL_FROM_NAME', 'ASTRONET E-Learning'),
];
